<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sitzungen dauern 7 Tage Leerlauf (gleitend). Zusätzlich:
 * - gesperrte Konten werden sofort abgemeldet, auch wenn die Sitzung noch läuft
 * - harte Obergrenze seit der Anmeldung (session.absolute_tage), danach wieder Anmeldung mit Zwei-Faktor
 */
class SitzungPruefen
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user) {
            $grund = null;
            if ($user->aktiv === false) {
                $grund = 'Dein Konto ist gesperrt.';
            } else {
                $seit = $request->session()->get('angemeldet_seit');
                if ($seit === null) {
                    $request->session()->put('angemeldet_seit', now()->timestamp);
                } elseif (config('session.absolute_tage') > 0 && now()->timestamp - (int) $seit > config('session.absolute_tage') * 86400) {
                    $grund = 'Aus Sicherheitsgründen bitte neu anmelden.';
                }
            }
            if ($grund) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => $grund]);
            }
        }

        return $next($request);
    }
}
