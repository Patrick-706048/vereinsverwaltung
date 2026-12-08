<?php

namespace App\Http\Controllers;

use App\Enums\NachweisArt;
use App\Models\User;
use App\Models\DatenschutzProtokoll;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Services\NachweisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class NachweisController extends Controller
{
    public function uebersicht(Request $request)
    {
        abort_unless(Gate::any(['nachweise_senden', 'vor_ort_unterschreiben']), 403);
        $jahr = (int) $request->query('jahr', app(\App\Services\Startseite::class)->aktivesProjekt(null)?->nachweisJahr() ?? now()->year);
        $nachweise = Nachweis::where('jahr', $jahr)->whereIn('art', ['sicherheit', 'hygiene'])->get()->groupBy('person_id');
        // Aktiv im Jahr: an einem Projekt des Jahres beteiligt. Wer schon einen Nachweis hat, bleibt sichtbar.
        $alle = $request->boolean('alle');
        $personen = Person::whereNull('anonymisiert_am')->when(! $alle, fn ($q) => $q->where(fn ($w) => $w
            ->whereHas('projekte', fn ($p) => $p->whereYear('termin', $jahr))
            ->orWhereIn('id', $nachweise->keys())))->orderBy('name')->get();

        return view('nachweise.uebersicht', ['jahr' => $jahr, 'personen' => $personen, 'nachweise' => $nachweise, 'alle' => $alle]);
    }

    /** Alle Nachweise einer Person auf einer Seite, zum Einsammeln vor Ort. Projektleitung sieht nur die eigenen Projekte. */
    public function person(Request $request, Person $person)
    {
        $user = $request->user();
        $allgemein = Gate::any(['vor_ort_unterschreiben', 'nachweise_senden', 'mitglieder_verwalten']);
        $projekte = $person->projekte()->orderByDesc('termin')->get()->filter(fn (Projekt $p) => $allgemein || $user->leitet($p->id));
        abort_unless($allgemein || $projekte->isNotEmpty(), 403);

        $nachweise = Nachweis::where('person_id', $person->id)->orderByDesc('id')->get();
        $jahre = $projekte->toBase()->map->nachweisJahr()->push((int) now()->year)->unique()->filter(fn ($j) => $j >= now()->year)->sort();
        $zeilen = [];
        $zeile = function (NachweisArt $art, string $titel, ?Nachweis $n, ?Projekt $projekt, ?int $jahr, bool $offen) use ($person, $user, $allgemein) {
            $status = $n?->status() ?? ($person->braucht($art) ? 'fehlt' : 'nicht nötig');

            return ['art' => $art, 'titel' => $titel, 'n' => $n, 'status' => $status, 'projekt' => $projekt, 'jahr' => $jahr,
                'vorOrt' => $offen && $status !== 'unterschrieben' && $person->braucht($art)
                    && ($user->can('vor_ort_unterschreiben') || ($projekt && $user->leitet($projekt->id))),
                'ansehen' => $n?->unterzeichnet_am && ($user->can('nachweise_senden') || ($projekt && $user->leitet($projekt->id)))];
        };
        foreach ($jahre as $jahr) {
            // Projektleitung unterschreibt Jahresnachweise über ein eigenes Projekt dieses Jahres
            $bezug = $user->can('vor_ort_unterschreiben') ? null : $projekte->first(fn (Projekt $p) => $p->nachweisJahr() === $jahr && $user->leitet($p->id));
            if (! $allgemein && ! $bezug) {
                continue;
            }
            foreach ([NachweisArt::Sicherheit, NachweisArt::Hygiene] as $art) {
                $zeilen[] = $zeile($art, $art->bezeichnung().' '.$jahr, $nachweise->first(fn ($n) => $n->art === $art->value && (int) $n->jahr === $jahr), $bezug, $jahr, true);
            }
        }
        foreach ($projekte as $p) {
            $zeilen[] = $zeile(NachweisArt::Foto, NachweisArt::Foto->bezeichnung().': '.$p->name,
                $nachweise->first(fn ($n) => $n->art === 'foto' && $n->projekt_id === $p->id), $p, null, $p->nachweisJahr() >= now()->year && ! $p->abgeschlossen());
        }

        return view('nachweise.person', ['person' => $person, 'zeilen' => $zeilen]);
    }

    public function senden(Request $request, Projekt $projekt, NachweisService $dienst): RedirectResponse
    {
        Gate::authorize('projekt-nachweise-senden', $projekt);
        if ($projekt->abgeschlossen()) {
            return back()->withErrors(['nachweis' => 'Das Projekt ist abgeschlossen.']);
        }
        $d = $request->validate(['art' => ['required', Rule::enum(NachweisArt::class)], 'personen' => ['array'], 'personen.*' => ['integer']]);
        $art = NachweisArt::from($d['art']);
        $ids = $d['personen'] ?? $projekt->beteiligte()->pluck('personen.id')->all();
        $personen = $projekt->beteiligte()->whereIn('personen.id', $ids)->get()->filter(fn (Person $p) => $p->braucht($art));
        $zaehler = ['gesendet' => 0, 'bereits' => 0, 'abgelehnt' => 0];
        $ohne = [];
        foreach ($personen as $p) {
            try {
                $r = $dienst->einladen($p, $art, $projekt, $projekt->nachweisJahr());
            } catch (RuntimeException $e) {
                return back()->withErrors(['nachweis' => $e->getMessage()]);
            } catch (Throwable $e) {
                report($e);
                $ohne[] = $p->name.' (Versand fehlgeschlagen)';

                continue;
            }
            $r === 'keine_adresse' ? $ohne[] = $p->name.' (keine Adresse)' : $zaehler[$r]++;
        }
        $text = "{$art->bezeichnung()}: {$zaehler['gesendet']} gesendet, {$zaehler['bereits']} schon unterschrieben.".($zaehler['abgelehnt'] ? " {$zaehler['abgelehnt']} nicht erteilt." : '').($ohne ? ' Nicht erreicht: '.implode(', ', $ohne).'.' : '');

        return back()->with('hinweis', $text);
    }

    /** Projektleitung: nur Nachweise des eigenen Projekts, Jahresnachweise nur für dessen Beteiligte. */
    private function darfBeiNachweis(Nachweis $n, string $funktion): bool
    {
        $user = request()->user();
        if ($user->can($funktion)) {
            return true;
        }

        return $n->projekt_id !== null ? $user->leitet($n->projekt_id) : $user->leitetProjektMit($n->person_id) !== null;
    }

    /** Zurück ins Projekt, aus dem unterschrieben wurde, sonst in die Übersicht. */
    private function nachVorOrt(Nachweis $n): string
    {
        if (session('vorort_person') === (int) $n->person_id) {
            return route('nachweise.person', $n->person_id); // vom Personenblatt aus: gleich die nächste Unterschrift
        }
        $id = $n->projekt_id ?? session('vorort_projekt');
        if (! $id && ! request()->user()->can('vor_ort_unterschreiben')) {
            $id = request()->user()->leitetProjektMit($n->person_id)?->id;
        }

        return $id ? route('projekte.show', $id) : route('nachweise.uebersicht');
    }

    /** Nur mit bekanntem Geburtsdatum: ohne Datum könnte die Person minderjährig sein. */
    private function volljaehrig(Person $p): bool
    {
        return $p->geburtsdatum !== null && ! $p->minderjaehrig();
    }

    public function vorOrtAnlegen(Request $request, NachweisService $dienst): RedirectResponse
    {
        $d = $request->validate(['person_id' => ['required', 'exists:personen,id'], 'art' => ['required', Rule::enum(NachweisArt::class)], 'projekt_id' => ['nullable', 'exists:projekte,id'],
            'jahr' => ['nullable', 'integer', 'between:'.now()->year.','.(now()->year + 1)]]);
        if (! $request->user()->can('vor_ort_unterschreiben')) {
            $projekt = Projekt::find($d['projekt_id'] ?? null);
            abort_unless($projekt && $request->user()->leitet($projekt->id) && $projekt->beteiligte()->whereKey($d['person_id'])->exists(), 403);
        }
        try {
            $projekt = isset($d['projekt_id']) ? Projekt::find($d['projekt_id']) : null;
            if ($projekt && $d['art'] === 'foto' && $projekt->abgeschlossen()) {
                return back()->withErrors(['nachweis' => 'Das Projekt ist abgeschlossen.']);
            }
            // Aus dem Projekt zählt dessen Jahr, aus der Übersicht das angezeigte Jahr
            $n = $dienst->fuerVorOrt(Person::findOrFail($d['person_id']), NachweisArt::from($d['art']), $projekt, $projekt?->nachweisJahr() ?? (isset($d['jahr']) ? (int) $d['jahr'] : null));
        } catch (RuntimeException $e) {
            return back()->withErrors(['nachweis' => $e->getMessage()]);
        }

        $request->session()->put('vorort_projekt', $d['projekt_id'] ?? null); // dorthin geht es nach der Unterschrift zurück
        $request->session()->put('vorort_person', $request->boolean('vom_blatt') ? (int) $d['person_id'] : null);

        return redirect()->route('vorort.formular', $n);
    }

    public function vorOrtFormular(Nachweis $nachweis)
    {
        abort_unless($this->darfBeiNachweis($nachweis, 'vor_ort_unterschreiben'), 403);
        // Zurück-Taste oder erneutes Öffnen nach der Unterschrift: kein Fehler, sondern zurück zur Liste.
        if (! in_array($nachweis->status(), ['offen', 'nicht erteilt'], true)) {
            return redirect($this->nachVorOrt($nachweis))->with('hinweis', $nachweis->unterzeichnet_am
                ? 'Für '.$nachweis->person->name.' ist die Unterschrift schon gespeichert.'
                : 'Diese Seite ist abgelaufen. Bitte noch einmal auf „Vor Ort“ tippen.');
        }

        return view('unterschrift.formular', ['n' => $nachweis->load('person', 'projekt', 'text'), 'aktion' => route('vorort.absenden', $nachweis),
            'nameFest' => $this->volljaehrig($nachweis->person), 'nameVorschlag' => $nachweis->person->geburtsdatum ? null : $nachweis->person->name]);
    }

    public function vorOrtAbsenden(Request $request, Nachweis $nachweis, NachweisService $dienst)
    {
        abort_unless($this->darfBeiNachweis($nachweis, 'vor_ort_unterschreiben'), 403);
        // Volljährige unterschreiben nur selbst: der Name steht fest und muss nicht eingetippt werden.
        if ($this->volljaehrig($nachweis->person)) {
            $request->merge(['name' => $nachweis->person->name]);
        }
        if ($request->boolean('ablehnen')) {
            $a = $request->validate(['name' => ['required', 'string', 'max:120']]);
            if ($nachweis->person->minderjaehrig() && ! $request->boolean('sorgeberechtigt')) {
                return back()->withErrors(['sorgeberechtigt' => 'Bei Minderjährigen entscheidet eine sorgeberechtigte Person.'])->withInput();
            }
            try {
                $dienst->ablehnen($nachweis, $a['name'], $request->boolean('sorgeberechtigt'), 'vor_ort', $request->user());
            } catch (RuntimeException $e) {
                return back()->withErrors(['unterschrift' => $e->getMessage()])->withInput();
            }

            return redirect($this->nachVorOrt($nachweis))->with('hinweis', 'Gespeichert: '.$nachweis->person->name.' hat die Erlaubnis nicht erteilt.');
        }
        $d = $request->validate(UnterschriftController::regeln());
        if ($nachweis->person->minderjaehrig() && ! $request->boolean('sorgeberechtigt')) {
            return back()->withErrors(['sorgeberechtigt' => 'Bei Minderjährigen unterschreibt eine sorgeberechtigte Person.'])->withInput();
        }
        try {
            $dienst->unterzeichnen($nachweis, $d['name'], $d['unterschrift'], $request->boolean('sorgeberechtigt'),
                $nachweis->artEnum()->value === 'foto' ? $request->boolean('oeffentlich') : null, 'vor_ort', $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['unterschrift' => $e->getMessage()])->withInput();
        }

        return redirect($this->nachVorOrt($nachweis))->with('hinweis', 'Unterschrift von '.$nachweis->person->name.' gespeichert.');
    }

    /** Ansicht einer Unterschrift: wer, wann, auf welchem Weg und wie sie aussieht. */
    public function show(Request $request, Nachweis $nachweis)
    {
        abort_unless($this->darfBeiNachweis($nachweis, 'nachweise_senden'), 403);
        abort_unless($nachweis->unterzeichnet_am, 404);
        $bild = $nachweis->unterschrift_pfad && Storage::disk('local')->exists($nachweis->unterschrift_pfad)
            ? 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($nachweis->unterschrift_pfad)) : null;

        return view('nachweise.show', ['n' => $nachweis->load('person', 'projekt', 'text'), 'bild' => $bild,
            'erfasstVon' => $nachweis->erfasst_von_user_id ? User::find($nachweis->erfasst_von_user_id)?->name : null,
            'zurueck' => Projekt::find($request->integer('projekt') ?: $nachweis->projekt_id)]);
    }

    /**
     * Falsch erfasste Unterschrift entfernen (z. B. für die falsche Person unterschrieben). Nur Vorstand, nicht die Projektleitung.
     * Unterschrift und Dokument werden gelöscht, im Datenschutzprotokoll bleibt, wer wann warum entfernt hat.
     */
    public function entfernen(Request $request, Nachweis $nachweis): RedirectResponse
    {
        Gate::authorize('nachweise_senden');
        abort_unless($nachweis->unterzeichnet_am, 422);
        $d = $request->validate(['grund' => ['required', 'string', 'max:200'], 'projekt' => ['nullable', 'integer']], ['grund.required' => 'Bitte gib kurz den Grund an.']);
        $projekt = Projekt::find($d['projekt'] ?? $nachweis->projekt_id);
        $name = $nachweis->person->name;
        DatenschutzProtokoll::eintragen($request->user(), $nachweis->person_id, 'unterschrift_entfernt', [
            'art' => $nachweis->art, 'projekt_id' => $nachweis->projekt_id, 'jahr' => $nachweis->jahr,
            'unterzeichnet_am' => $nachweis->unterzeichnet_am->toDateTimeString(), 'grund' => $d['grund']]);
        $dateien = array_filter([$nachweis->unterschrift_pfad, $nachweis->dokument_pfad]);
        $nachweis->delete();
        Storage::disk('local')->delete($dateien);

        return redirect($projekt ? route('projekte.show', $projekt) : route('nachweise.uebersicht'))
            ->with('hinweis', 'Unterschrift bei '.$name.' entfernt. Der Nachweis gilt wieder als fehlend.');
    }

    public function dokument(Nachweis $nachweis)
    {
        abort_unless($this->darfBeiNachweis($nachweis, 'nachweise_senden'), 403);
        abort_unless($nachweis->dokument_pfad && Storage::disk('local')->exists($nachweis->dokument_pfad), 404);

        return Storage::disk('local')->download($nachweis->dokument_pfad, Str::slug($nachweis->person->name).'-'.$nachweis->art.'.pdf');
    }

    public function widerruf(Nachweis $nachweis): RedirectResponse
    {
        Gate::authorize('nachweise_senden');
        abort_unless($nachweis->unterzeichnet_am, 422);
        $nachweis->update(['widerrufen_am' => $nachweis->widerrufen_am ? null : now()]);

        return back()->with('hinweis', $nachweis->widerrufen_am ? 'Erlaubnis als widerrufen markiert.' : 'Widerruf zurückgenommen.');
    }

    public function texte()
    {
        Gate::authorize('nachweise_senden');

        return view('nachweise.texte', ['arten' => NachweisArt::cases(), 'aktuell' => collect(NachweisArt::cases())->mapWithKeys(fn ($a) => [$a->value => NachweisText::aktuell($a)])]);
    }

    public function texteSpeichern(Request $request, string $art): RedirectResponse
    {
        Gate::authorize('nachweise_senden');
        $artEnum = NachweisArt::tryFrom($art) ?? abort(404);
        $d = $request->validate(['titel' => ['required', 'string', 'max:160'], 'text' => ['required', 'string', 'max:20000'], 'hinweise' => ['nullable', 'string', 'max:40000'], 'zusatzfrage' => ['nullable', 'string', 'max:300'], 'anhang' => ['nullable', 'file', 'mimes:pdf', 'max:5120']]);
        $alt = NachweisText::aktuell($artEnum);
        $pfad = $alt?->anhang_pfad;
        $name = $alt?->anhang_name;
        if ($artEnum->mitAnhang() && $request->hasFile('anhang')) {
            $pfad = $request->file('anhang')->storeAs('nachweise/anhaenge', Str::uuid().'.pdf', 'local');
            $name = Str::limit(preg_replace('/[^A-Za-z0-9._ -]/', '_', $request->file('anhang')->getClientOriginalName()), 80, '');
        }
        NachweisText::create(['art' => $artEnum->value, 'version' => ($alt?->version ?? 0) + 1, 'titel' => $d['titel'], 'text' => $d['text'], 'hinweise' => $d['hinweise'] ?? null, 'zusatzfrage' => $d['zusatzfrage'] ?? null,
            'anhang_pfad' => $pfad, 'anhang_name' => $name, 'erstellt_von_user_id' => $request->user()->id]);

        return back()->with('hinweis', $artEnum->bezeichnung().': neue Fassung gespeichert. Bereits versandte Links behalten ihre Fassung.');
    }
}
