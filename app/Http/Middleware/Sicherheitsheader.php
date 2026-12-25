<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class Sicherheitsheader
{
    public function handle(Request $request, Closure $next)
    {
        // Zufallswert je Anfrage: erlaubt eingebettete <script>-Bloecke gezielt, ohne 'unsafe-inline' fuer alle Skripte zu oeffnen.
        $nonce = Str::random(24);
        View::share('cspNonce', $nonce);
        $antwort = $next($request);
        $h = $antwort->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'no-referrer'); // Einmal-Links dürfen nicht in Verweisköpfen landen
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-$nonce'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=15552000');
        }
        if ($request->user() || $request->is('u/*', 'beitritt*')) {
            $h->set('Cache-Control', 'no-store, private');
        }
        $h->remove('X-Powered-By');

        return $antwort;
    }
}
