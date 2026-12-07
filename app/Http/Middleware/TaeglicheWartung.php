<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Führt die Löschfristen höchstens einmal am Tag aus, nach dem Absenden der Antwort. So braucht der Webspace keinen Cronjob.
 * Gibt es einen Cronjob, kann `php artisan datenschutz:aufraeumen` zusätzlich dort laufen.
 */
class TaeglicheWartung
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        if (app()->runningUnitTests() || ! Cache::add('wartung:'.now()->toDateString(), 1, 86400)) {
            return;
        }
        try {
            Artisan::call('datenschutz:aufraeumen');
        } catch (Throwable $e) {
            report($e);
        }
    }
}
