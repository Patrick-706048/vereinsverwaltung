<?php

namespace App\Http\Controllers;

use App\Models\Beitrittsantrag;
use App\Models\Kuendigung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnsichtController extends Controller
{
    /** Wechselt zwischen aufgeräumter und erweiterter Ansicht und merkt sich die Wahl je Nutzer. */
    public function umschalten(Request $request): RedirectResponse
    {
        $d = $request->validate(['ansicht' => ['required', Rule::in(['aufgeraeumt', 'erweitert'])]]);
        $request->user()->update(['ansicht' => $d['ansicht']]);

        return back()->with('hinweis', $d['ansicht'] === 'erweitert' ? 'Erweiterte Ansicht: alles ist direkt sichtbar.' : 'Aufgeräumte Ansicht: Selteneres liegt hinter Aufklappern und Fenstern.');
    }

    /** Sammelseite für Selteneres, damit die Menüleiste kurz bleibt. */
    public function mehr(Request $request)
    {
        return view('mehr', ['offeneBeitritte' => $request->user()->can('mitglieder_verwalten') ? Beitrittsantrag::where('status', 'neu')->whereNotNull('bestaetigt_am')->count() : 0,
            'offeneKuendigungen' => $request->user()->can('mitglieder_verwalten') ? Kuendigung::where('status', 'neu')->count() : 0]);
    }
}
