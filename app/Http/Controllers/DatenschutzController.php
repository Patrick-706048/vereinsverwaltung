<?php

namespace App\Http\Controllers;

use App\Models\DatenschutzProtokoll;
use App\Mail\LoeschungBestaetigt;
use App\Services\Anonymisierung;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;
use App\Models\Kuendigung;
use App\Models\Nachweis;
use App\Models\Beitrittsantrag;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** Betroffenenrechte: Auskunft (Export) und Löschung (Anonymisierung) je Person. */
class DatenschutzController extends Controller
{
    public function uebersicht()
    {
        Gate::authorize('mitglieder_verwalten');

        return view('datenschutz.uebersicht', ['f' => config('datenschutz'), 'faellig' => app(Anonymisierung::class)->faellig(),
            'wartung' => DatenschutzProtokoll::where('aktion', 'wartung')->latest('id')->limit(10)->get(), 'auto' => DatenschutzProtokoll::where('aktion', 'auto_anonymisiert')->count()]);
    }

    public function seite(Person $person)
    {
        Gate::authorize('mitglieder_verwalten');

        return view('datenschutz.person', ['person' => $person, 'hindernisse' => app(Anonymisierung::class)->hindernisse($person)]);
    }

    public function export(Request $request, Person $person)
    {
        Gate::authorize('mitglieder_verwalten');
        $mail = $person->email ? mb_strtolower($person->email) : null;
        $daten = [
            'erstellt_am' => now()->toIso8601String(),
            'verein' => config('app.verein_name'),
            'person' => $person->only(['id', 'name', 'email', 'ist_mitglied', 'mitwirkung', 'bewirtung', 'geburtsdatum', 'sorgeberechtigte_email', 'austritt_zum', 'created_at']),
            'login' => User::where('person_id', $person->id)->first()?->only(['name', 'email', 'created_at']),
            'projekte' => $person->projekte()->get(['projekte.id', 'name', 'termin'])->map->only(['name', 'termin'])->all(),
            'nachweise' => Nachweis::with('projekt:id,name')->where('person_id', $person->id)->get()->map(fn ($n) => [
                'art' => $n->art, 'projekt' => $n->projekt?->name, 'jahr' => $n->jahr, 'status' => $n->status(), 'unterzeichnet_am' => $n->unterzeichnet_am?->toIso8601String(),
                'unterzeichner' => $n->unterzeichner_name, 'weg' => $n->weg, 'widerrufen_am' => $n->widerrufen_am?->toIso8601String(), 'nicht_erteilt_am' => $n->abgelehnt_am?->toIso8601String()])->all(),
            'beitrittsantraege' => $mail ? Beitrittsantrag::whereRaw('lower(email) = ?', [$mail])->get(['name', 'email', 'strasse', 'plz', 'ort', 'geburtsdatum', 'status', 'created_at'])->all() : [],
            'kuendigungen' => $mail ? Kuendigung::whereRaw('lower(email) = ?', [$mail])->get(['name', 'email', 'grund', 'status', 'austritt_zum', 'bestaetigt_am'])->all() : [],
        ];
        DatenschutzProtokoll::eintragen($request->user(), $person->id, 'auskunft_export');

        return response(json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="auskunft-'.$person->id.'.json"']);
    }

    /** Löschen nach Art. 17 DSGVO: sofort, wenn nichts aufzubewahren ist, sonst Sperre bis zum Fristende und danach automatisch. */
    public function anonymisieren(Request $request, Person $person): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        $request->validate(['bestaetigung' => ['accepted'], 'identitaet' => ['accepted']]);
        $dienst = app(Anonymisierung::class);
        $adresse = $person->email;
        $hindernisse = $dienst->hindernisse($person);
        if ($person->ist_mitglied) {
            return back()->withErrors(['bestaetigung' => 'Die Person ist noch Mitglied. Zuerst die Mitgliedschaft beenden (Kündigung oder Ausschluss), dann löschen.']);
        }
        if ($person->anonymisiert_am) {
            return back()->withErrors(['bestaetigung' => 'Die Person ist bereits anonymisiert.']);
        }
        if ($hindernisse) {
            $dienst->sperren($person, $request->user());
            $bis = $dienst->loeschenFruehestens($person)?->format('d.m.Y');
            $meldung = 'Die Person wurde gesperrt (keine Mails, keine neuen Nachweise). Aufbewahrungspflichten laufen noch bis '.($bis ?? 'unbekannt').'. Danach wird sie automatisch gelöscht.';
        } else {
            $dienst->anonymisieren($person, $request->user());
            $bis = null;
            $meldung = 'Die Person wurde anonymisiert, Unterschriften, Dokumente und Anträge sind gelöscht.';
        }
        if ($adresse) {
            try {
                Mail::to($adresse)->send(new LoeschungBestaetigt(! $hindernisse, $bis));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('personen.index')->with('hinweis', $meldung.' Prüfe außerdem die Fotos auf der Website, den Newsletter und Protokolle.');
    }
}
