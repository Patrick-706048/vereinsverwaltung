<?php

namespace App\Http\Controllers;

class HilfeController extends Controller
{
    /** Sammelt alle Hilfetexte nach Bereichen. Quelle ist config/hilfe.php, dieselben Texte stehen an den Stellen im Programm. */
    public function index()
    {
        return view('hilfe', ['gruppen' => config('hilfe.gruppen'), 'texte' => config('hilfe.texte')]);
    }
}
