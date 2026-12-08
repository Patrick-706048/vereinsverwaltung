<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NachweisJahrTest extends TestCase
{
    use RefreshDatabase;

    private function projektNaechstesJahr(): Projekt
    {
        NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 'Test', 'text' => 'Text']);
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]));
        $reihe = Projektreihe::create(['name' => 'Theater']);

        return Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addYear()->startOfYear()->addDays(20)]);
    }

    public function test_vor_ort_aus_dem_projekt_zaehlt_fuer_das_projektjahr(): void
    {
        $projekt = $this->projektNaechstesJahr();
        $p = Person::create(['name' => 'Erika Muster']);
        $projekt->beteiligte()->attach($p);
        $this->post('/nachweise/vor-ort', ['person_id' => $p->id, 'art' => 'sicherheit', 'projekt_id' => $projekt->id])->assertRedirect();
        $this->assertSame(now()->year + 1, (int) Nachweis::firstOrFail()->jahr);
    }

    public function test_uebersicht_zeigt_standardmaessig_nur_beteiligte_des_jahres(): void
    {
        $projekt = $this->projektNaechstesJahr();
        $projekt->beteiligte()->attach(Person::create(['name' => 'Aktive Anna']));
        Person::create(['name' => 'Ruhender Rudi']);
        $j = now()->year + 1;
        $this->get("/nachweise?jahr=$j")->assertSee('Aktive Anna')->assertDontSee('Ruhender Rudi');
        $this->get("/nachweise?jahr=$j&alle=1")->assertSee('Ruhender Rudi');
        $this->get('/nachweise?jahr='.now()->year)->assertDontSee('Aktive Anna');
    }
}
