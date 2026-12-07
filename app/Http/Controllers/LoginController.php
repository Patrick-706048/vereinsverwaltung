<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function formular()
    {
        return view('login');
    }

    public function anmelden(Request $request): RedirectResponse
    {
        $daten = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $user = User::where('email', $daten['email'])->first();
        // Immer einen Hash prüfen, damit die Antwortzeit nichts über vorhandene Adressen verrät.
        $passt = Hash::check($daten['password'], $user->password ?? Hash::make('kein-nutzer'));
        if (! $user || ! $passt || ! $user->aktiv) {
            return back()->withErrors(['email' => 'E-Mail oder Passwort stimmt nicht.'])->onlyInput('email');
        }
        if ($user->totp_bestaetigt_am !== null) {
            $request->session()->put(['zf_offen' => $user->id, 'zf_zeit' => now()->timestamp]);

            return redirect()->route('zf.code');
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('start'));
    }

    public function abmelden(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
