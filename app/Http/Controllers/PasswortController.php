<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class PasswortController extends Controller
{
    public function formular()
    {
        return view('passwort');
    }

    /** Meldet alle anderen Geräte ab (z. B. bei verlorenem Handy), nach Bestätigung mit dem Passwort. */
    public function andereAbmelden(Request $request): RedirectResponse
    {
        $request->validate(['aktuell' => ['required', 'current_password']]);
        Auth::logoutOtherDevices($request->input('aktuell'));

        return back()->with('hinweis', 'Alle anderen Geräte sind abgemeldet.');
    }

    public function aendern(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'aktuell' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers(), 'different:aktuell'],
        ]);
        $request->user()->update(['password' => $d['password'], 'muss_passwort_aendern' => false]);
        // Alle anderen Geräte werden abgemeldet, diese Sitzung bleibt.
        Auth::logoutOtherDevices($d['password']);

        return redirect()->route('start')->with('hinweis', 'Passwort geändert.');
    }
}
