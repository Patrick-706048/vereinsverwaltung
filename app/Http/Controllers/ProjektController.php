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
        $projekt->load('reihe', 'bereiche.verantwortlich', 'bereiche.aufgaben.bereich.projekt', 'beteiligte');
        $aufgaben = $projekt->bereiche->flatMap->aufgaben;

        return view('projekte.show', [
            'projekt' => $projekt,
            'gesamt' => $aufgaben->count(),
            'erledigt' => $aufgaben->filter->erledigt()->count(),
            'nutzer' => User::orderBy('name')->get(['id', 'name']),
            'personen' => \App\Models\Person::orderBy('name')->get(['id', 'name']),
            'matrix' => Gate::any(['nachweise_senden', 'vor_ort_unterschreiben']) ? app(\App\Services\NachweisService::class)->matrix($projekt, (int) now()->year) : null,
        ]);
    }

    public function termin(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $projekt->update($request->validate(['termin' => ['required', 'date']]));

        return back()->with('hinweis', 'Termin gespeichert, die Fälligkeiten wurden neu berechnet.');
    }

    public function details(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $projekt->update($request->validate(['beschreibung' => ['nullable', 'string', 'max:500']]));

        return back()->with('hinweis', 'Details gespeichert.');
    }

    public function bereichAnlegen(Request $request, Projekt $projekt): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $d = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $projekt->bereiche()->create($d);

        return back()->with('hinweis', 'Bereich angelegt.');
    }

    public function verantwortlich(Request $request, Bereich $bereich): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $d = $request->validate(['verantwortlich_user_id' => ['nullable', 'exists:users,id']]);
        $bereich->update($d);

        return back()->with('hinweis', 'Verantwortliche Person gespeichert.');
    }

    public function aufgabeAnlegen(Request $request, Bereich $bereich): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $d = $request->validate(['titel' => ['required', 'string', 'max:200'], 'tage_vor_termin' => ['nullable', 'integer', 'between:-3650,3650']]);
        $bereich->aufgaben()->create($d);

        return back();
    }

    /** Abhaken darf, wer Aufgaben bearbeiten darf und für den Bereich verantwortlich ist, oder alles verwalten darf. */
    public function erledigt(Request $request, Aufgabe $aufgabe): RedirectResponse
    {
        $user = $request->user();
        $darf = $user->can('projekte_verwalten')
            || ($user->can('aufgaben_bearbeiten') && $aufgabe->bereich->verantwortlich_user_id === $user->id);
        abort_unless($darf, 403);
        $aufgabe->update(['erledigt_am' => $aufgabe->erledigt() ? null : now()]);

        return back();
    }
}
