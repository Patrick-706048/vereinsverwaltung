<?php

namespace App\Http\Controllers;

use App\Services\Startseite;
use Illuminate\Http\Request;

class StartController extends Controller
{
    public function index(Request $request, Startseite $start)
    {
        $user = $request->user();
        $projekt = $start->aktivesProjekt($request->integer('projekt') ?: null);
        $aktionen = $start->aktionen($user, $projekt);

        return view('start', [
            'projekt' => $projekt, 'laufende' => $start->laufendeProjekte(),
            'stand' => $projekt ? $start->projektStand($projekt) : null,
            'nachweise' => $projekt && $user->can('projekt-nachweise-senden', $projekt) ? $start->nachweisStand($projekt) : null,
            'meine' => $start->meineAufgaben($user), 'aktionen' => $aktionen, 'gruppen' => $start->gruppieren($aktionen),
        ]);
    }
}
