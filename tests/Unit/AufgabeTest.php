<?php

namespace Tests\Unit;

use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Projekt;
use App\Models\Projektreihe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AufgabeTest extends TestCase
{
    use RefreshDatabase;

    private function aufgabe(?int $tage, string $termin = '2027-07-10'): Aufgabe
    {
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Test', 'termin' => $termin]);
        $bereich = Bereich::create(['projekt_id' => $projekt->id, 'name' => 'Technik']);

        return Aufgabe::create(['bereich_id' => $bereich->id, 'titel' => 'A', 'tage_vor_termin' => $tage]);
    }

    public function test_faelligkeit_rechnet_vom_termin(): void
    {
        $this->assertSame('2027-05-15', $this->aufgabe(56)->faelligkeit()->toDateString());
    }

    public function test_verschieben_des_termins_verschiebt_die_faelligkeit(): void
    {
        $a = $this->aufgabe(56);
        $a->bereich->projekt->update(['termin' => '2027-08-10']);
        $this->assertSame('2027-06-15', $a->fresh()->faelligkeit()->toDateString());
    }

    public function test_ohne_abstand_keine_faelligkeit(): void
    {
        $this->assertNull($this->aufgabe(null)->faelligkeit());
        $this->assertSame('offen', $this->aufgabe(null)->status());
    }

    public function test_status(): void
    {
        $this->travelTo('2027-07-01');
        $this->assertSame('ueberfaellig', $this->aufgabe(14)->status());
        $this->assertSame('bald', $this->aufgabe(5)->status());
        $this->assertSame('offen', $this->aufgabe(1)->status());
        $erledigt = $this->aufgabe(14);
        $erledigt->update(['erledigt_am' => now()]);
        $this->assertSame('erledigt', $erledigt->status());
    }
}
