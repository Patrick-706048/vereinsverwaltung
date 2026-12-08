<?php

namespace App\Http\Controllers;

use App\Models\Projektreihe;
use App\Models\VorlageAufgabe;
use App\Models\VorlageBereich;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VorlageController extends Controller
{
    public function reiheAnlegen(Request $request): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $reihe = Projektreihe::create($request->validate(['name' => ['required', 'string', 'max:120']]));

        return redirect()->route('vorlage.show', $reihe);
    }

    public function show(Projektreihe $reihe)
    {
        Gate::authorize('projekte_verwalten');

        return view('projekte.vorlage', ['reihe' => $reihe->load('vorlageBereiche')]);
    }

    public function bereichAnlegen(Request $request, Projektreihe $reihe): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $reihe->vorlageBereiche()->create($request->validate(['name' => ['required', 'string', 'max:120']]));

        return back();
    }

    public function bereichAendern(Request $request, VorlageBereich $bereich): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $bereich->update($request->validate(['name' => ['required', 'string', 'max:120']]));

        return back()->with('hinweis', 'Gespeichert.');
    }

    public function bereichLoeschen(VorlageBereich $bereich): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $bereich->aufgaben()->delete();
        $bereich->delete();

        return back()->with('hinweis', 'Bereich aus der Vorlage entfernt. Bestehende Projekte bleiben unverändert.');
    }

    public function aufgabeAendern(Request $request, VorlageAufgabe $aufgabe): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $aufgabe->update($request->validate(['titel' => ['required', 'string', 'max:200'], 'tage_vor_termin' => ['nullable', 'integer', 'between:-3650,3650']]));

        return back()->with('hinweis', 'Gespeichert.');
    }

    public function aufgabeLoeschen(VorlageAufgabe $aufgabe): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $aufgabe->delete();

        return back()->with('hinweis', 'Aufgabe aus der Vorlage entfernt.');
    }

    public function aufgabeAnlegen(Request $request, VorlageBereich $bereich): RedirectResponse
    {
        Gate::authorize('projekte_verwalten');
        $bereich->aufgaben()->create($request->validate(['titel' => ['required', 'string', 'max:200'], 'tage_vor_termin' => ['nullable', 'integer', 'between:-3650,3650']]));

        return back();
    }
}
