<?php

namespace App\Actions;

use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Projekt;
use App\Models\Projektreihe;
use Illuminate\Support\Facades\DB;

class ProjektAnlegen
{
    /** Legt ein Projekt an und kopiert die Vorlage der Reihe. Spätere Änderungen der Vorlage berühren es nicht mehr. */
    public function __invoke(Projektreihe $reihe, string $name, string $termin): Projekt
    {
        return DB::transaction(function () use ($reihe, $name, $termin) {
            $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => $name, 'termin' => $termin]);
            foreach ($reihe->vorlageBereiche as $vb) {
                $bereich = Bereich::create(['projekt_id' => $projekt->id, 'name' => $vb->name]);
                foreach ($vb->aufgaben as $va) {
                    Aufgabe::create(['bereich_id' => $bereich->id, 'titel' => $va->titel, 'tage_vor_termin' => $va->tage_vor_termin]);
                }
            }

            return $projekt;
        });
    }
}
