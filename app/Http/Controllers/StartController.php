<?php

namespace App\Http\Controllers;

use App\Enums\NachweisArt;
use App\Services\NachweisService;
use App\Services\Startseite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class StartController extends Controller
{
    public function index(Request $request, Startseite $start)
    {
        $user = $request->user();
        $projekt = $start->aktivesProjekt($request->integer('projekt') ?: null);
        $aktionen = $start->aktionen($user, $projekt);

        // Wer im aktiven Projekt noch unterschreiben muss (für Vor-Ort-Funktion, Versand und Projektleitung)
        $offenePersonen = collect();
        if ($projekt && Gate::any(['projekt-vor-ort', 'projekt-nachweise-senden'], $projekt) && ! $projekt->abgeschlossen()) {
            $offenePersonen = collect(app(NachweisService::class)->matrix($projekt, $projekt->nachweisJahr()))->map(function ($z) {
                $fehlt = collect(NachweisArt::cases())->filter(fn ($a) => $z['person']->braucht($a) && ! in_array($z['stand'][$a->value]?->status(), $a->value === 'foto' ? ['unterschrieben', 'nicht erteilt', 'widerrufen'] : ['unterschrieben'], true))
                    ->map(fn ($a) => ['sicherheit' => 'Sicherheit', 'foto' => 'Foto', 'hygiene' => 'Hygiene'][$a->value]);

                return ['person' => $z['person'], 'fehlt' => $fehlt->implode(', ')];
            })->filter(fn ($z) => $z['fehlt'] !== '')->values();
        }

        return view('start', [
            'offenePersonen' => $offenePersonen,
            'projekt' => $projekt, 'laufende' => $start->laufendeProjekte(),
            'stand' => $projekt ? $start->projektStand($projekt) : null,
            'nachweise' => $projekt && $user->can('projekt-nachweise-senden', $projekt) ? $start->nachweisStand($projekt) : null,
            'meine' => $start->meineAufgaben($user), 'aktionen' => $aktionen, 'gruppen' => $start->gruppieren($aktionen),
        ]);
    }
}
