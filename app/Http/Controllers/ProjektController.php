<?php

namespace App\Http\Controllers;

use App\Actions\ProjektAnlegen;
use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjektController extends Controller
{
    public function index()
    {
        return view('projekte.index', ['reihen' => Projektreihe::with('projekte')->orderBy('name')->get()]);
    }

    public function neu()
    {
        Gate::authorize('projekte_verwalten');

        return view('projekte.neu', ['reihen' => Projektreihe::orderBy('name')->get()]);
    }

    public function speichern(Request $request, ProjektAnlegen $anlegen): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $d = $request->validate(['projektreihe_id' => ['required', 'exists:projektreihen,id'], 'name' => ['required', 'string', 'max:120'], 'termin' => ['required', 'date']]);
        $projekt = $anlegen(Projektreihe::findOrFail($d['projektreihe_id']), $d['name'], $d['termin']);

        return redirect()->route('projekte.show', $projekt);
    }

    public function show(Projekt $projekt)
    {
        $projekt->load('reihe', 'bereiche.verantwortlich', 'bereiche.aufgaben.bereich.projekt', 'beteiligte', 'anhaenge');
        $aufgaben = $projekt->bereiche->flatMap->aufgaben;

        $matrix = Gate::any(['projekt-nachweise-senden', 'projekt-vor-ort'], $projekt) ? app(\App\Services\NachweisService::class)->matrix($projekt, $projekt->nachweisJahr()) : null;

        return view('projekte.show', [
            // wer keine Fotoerlaubnis erteilt oder sie widerrufen hat
            'ohneErlaubnis' => collect($matrix ?? [])->filter(fn ($z) => in_array($z['stand']['foto']?->status(), ['nicht erteilt', 'widerrufen'], true))->map(fn ($z) => $z['person']->name)->values()->all(),
            'projekt' => $projekt,
            'gesamt' => $aufgaben->count(),
            'erledigt' => $aufgaben->filter->erledigt()->count(),
            'nutzer' => User::orderBy('name')->get(['id', 'name']),
            'personen' => \App\Models\Person::whereNull('anonymisiert_am')->orderBy('name')->get(['id', 'name']),
            'matrix' => $matrix,
        ]);
    }

    /** Die Leitung bestimmt nur, wer Projekte allgemein verwaltet, nie die Leitung selbst. */
    public function leitung(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        abort_if($projekt->abgeschlossen(), 403);
        $d = $request->validate(['leitung_user_id' => ['nullable', Rule::exists('users', 'id')->where('aktiv', true)]]);
        $projekt->update(['leitung_user_id' => $d['leitung_user_id'] ?? null]);

        return back()->with('hinweis', 'Projektleitung gespeichert.');
    }

    public function termin(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        $projekt->update($request->validate(['termin' => ['required', 'date']]));

        return back()->with('hinweis', 'Termin gespeichert, die Fälligkeiten wurden neu berechnet.');
    }

    public function details(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        $projekt->update($request->validate(['beschreibung' => ['nullable', 'string', 'max:500']]));

        return back()->with('hinweis', 'Details gespeichert.');
    }

    public function bereichAnlegen(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $projekt);
        $d = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $projekt->bereiche()->create($d);

        return back()->with('hinweis', 'Bereich angelegt.');
    }

    public function verantwortlich(Request $request, Bereich $bereich): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $bereich->projekt);
        $d = $request->validate(['verantwortlich_user_id' => ['nullable', 'exists:users,id']]);
        $bereich->update($d);

        return back()->with('hinweis', 'Verantwortliche Person gespeichert.');
    }

    public function aufgabeAnlegen(Request $request, Bereich $bereich): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $bereich->projekt);
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'tage_vor_termin' => ['nullable', 'integer', 'between:-3650,3650']]);
        $bereich->aufgaben()->create($d);

        return back();
    }

    public function aufgabeAendern(Request $request, Aufgabe $aufgabe): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $aufgabe->bereich->projekt);
        $aufgabe->update($request->validate(['titel' => ['required', 'string', 'max:200'], 'tage_vor_termin' => ['nullable', 'integer', 'between:-3650,3650']]));

        return back()->with('hinweis', 'Aufgabe gespeichert.');
    }

    public function aufgabeLoeschen(Aufgabe $aufgabe): RedirectResponse
    {
        Gate::authorize('projekt-pflegen', $aufgabe->bereich->projekt);
        $aufgabe->delete();

        return back()->with('hinweis', 'Aufgabe entfernt.');
    }

    /** Abhaken darf, wer Aufgaben bearbeiten darf und für den Bereich verantwortlich ist, oder alles verwalten darf. */
    public function erledigt(Request $request, Aufgabe $aufgabe): RedirectResponse
    {
        $user = $request->user();
        $darf = $user->can('projekt-pflegen', $aufgabe->bereich->projekt)
            || ($user->can('aufgaben_bearbeiten') && $aufgabe->bereich->verantwortlich_user_id === $user->id);
        abort_unless($darf && ! $aufgabe->bereich->projekt->abgeschlossen(), 403);
        $aufgabe->update(['erledigt_am' => $aufgabe->erledigt() ? null : now()]);

        // zurück an dieselbe Stelle, der Bereich bleibt offen
        return redirect(url()->previous().'#bereich-'.$aufgabe->bereich_id)->with('offen_bereich', $aufgabe->bereich_id);
    }
}
