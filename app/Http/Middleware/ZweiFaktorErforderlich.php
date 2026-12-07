<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Wer angemeldet ist, muss Zwei-Faktor eingerichtet haben, sonst geht es nur dorthin. */
class ZweiFaktorErforderlich
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->muss_passwort_aendern) {
            return redirect()->route('passwort.aendern');
        }
        if ($user && $user->totp_bestaetigt_am === null) {
            return redirect()->route('zf.einrichten');
        }

        return $next($request);
    }
}
