<?php

namespace App\Http\Controllers;

use App\Models\WillkommenText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WillkommenController extends Controller
{
    public function zeigen()
    {
        Gate::authorize('mitglieder_verwalten');

        return view('datenschutz.willkommen', ['t' => WillkommenText::aktuell()]);
    }

    public function speichern(Request $request): RedirectResponse
    {
        Gate::authorize('mitglieder_verwalten');
        $d = $request->validate(['titel' => ['required', 'string', 'max:160'], 'text' => ['required', 'string', 'max:20000']]);
        WillkommenText::create($d + ['version' => (WillkommenText::max('version') ?? 0) + 1, 'erstellt_von_user_id' => $request->user()->id]);

        return back()->with('hinweis', 'Neue Fassung gespeichert. Sie geht ab sofort an neu aufgenommene Mitglieder.');
    }
}
