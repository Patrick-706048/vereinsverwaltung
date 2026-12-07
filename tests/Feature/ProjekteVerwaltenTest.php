<?php

namespace Tests\Feature;

use App\Actions\ProjektAnlegen;
use App\Enums\Funktion;
use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjekteVerwaltenTest extends TestCase
{
    use RefreshDatabase;

    private function nutzer(array $funktionen): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn (Funktion $f) => $f->value, $funktionen)]);
    }

    private function reiheMitVorlage(): Projektreihe
    {
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $b = $reihe->vorlageBereiche()->create(['name' => 'Technik']);
        $b->aufgaben()->create(['titel' => 'Unterweisung', 'tage_vor_termin' => 56]);
        $b->aufgaben()->create(['titel' => 'Abrechnung', 'tage_vor_termin' => -14]);

        return $reihe;
    }

    public function test_neues_projekt_kopiert_die_vorlage(): void
    {
        $reihe = $this->reiheMitVorlage();
        $projekt = (new ProjektAnlegen())($reihe, 'Stück 2027', '2027-07-10');
        $this->assertSame(1, $projekt->bereiche()->count());
        $this->assertSame(2, Aufgabe::count());
        $reihe->vorlageBereiche->first()->aufgaben()->create(['titel' => 'Neu in Vorlage', 'tage_vor_termin' => 1]);
        $this->assertSame(2, Aufgabe::count(), 'Spätere Vorlagenänderung darf bestehende Projekte nicht ändern');
        $zweites = (new ProjektAnlegen())($reihe->fresh(), 'Stück 2028', '2028-07-08');
        $this->assertSame(3, $zweites->bereiche->first()->aufgaben()->count());
    }

    public function test_projekt_anlegen_nur_mit_funktion(): void
    {
        $reihe = $this->reiheMitVorlage();
        $daten = ['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => '2027-07-10'];
        $this->actingAs($this->nutzer([Funktion::AufgabenBearbeiten]))->post('/projekte', $daten)->assertForbidden();
        $this->actingAs($this->nutzer([Funktion::ProjekteVerwalten]))->post('/projekte', $daten)->assertRedirect();
        $this->assertSame(1, Projekt::count());
    }

    public function test_termin_verschieben_aendert_faelligkeit(): void
    {
        $projekt = (new ProjektAnlegen())($this->reiheMitVorlage(), 'Stück', '2027-07-10');
        $this->actingAs($this->nutzer([Funktion::ProjekteVerwalten]))->patch("/projekte/{$projekt->id}/termin", ['termin' => '2027-08-10'])->assertRedirect();
        $a = Aufgabe::where('titel', 'Unterweisung')->first();
        $this->assertSame('2027-06-15', $a->faelligkeit()->toDateString());
    }

    public function test_abhaken_nur_durch_verantwortliche_oder_verwalter(): void
    {
        $projekt = (new ProjektAnlegen())($this->reiheMitVorlage(), 'Stück', '2027-07-10');
        $bereich = $projekt->bereiche->first();
        $aufgabe = $bereich->aufgaben()->first();
        $verantwortlich = $this->nutzer([Funktion::AufgabenBearbeiten]);
        $fremd = $this->nutzer([Funktion::AufgabenBearbeiten]);
        $bereich->update(['verantwortlich_user_id' => $verantwortlich->id]);

        $this->actingAs($fremd)->patch("/aufgaben/{$aufgabe->id}/erledigt")->assertForbidden();
        $this->actingAs($verantwortlich)->patch("/aufgaben/{$aufgabe->id}/erledigt")->assertRedirect();
        $this->assertTrue($aufgabe->fresh()->erledigt());
        $this->actingAs($verantwortlich)->patch("/aufgaben/{$aufgabe->id}/erledigt");
        $this->assertFalse($aufgabe->fresh()->erledigt(), 'zweites Umschalten nimmt es zurück');
        $this->actingAs($this->nutzer([Funktion::ProjekteVerwalten]))->patch("/aufgaben/{$aufgabe->id}/erledigt")->assertRedirect();
        $this->assertTrue($aufgabe->fresh()->erledigt());
    }

    public function test_verantwortliche_ohne_funktion_darf_nicht_abhaken(): void
    {
        $projekt = (new ProjektAnlegen())($this->reiheMitVorlage(), 'Stück', '2027-07-10');
        $bereich = $projekt->bereiche->first();
        $user = $this->nutzer([]);
        $bereich->update(['verantwortlich_user_id' => $user->id]);
        $this->actingAs($user)->patch('/aufgaben/'.$bereich->aufgaben()->first()->id.'/erledigt')->assertForbidden();
    }

    public function test_vorlage_und_reihen_nur_mit_funktion(): void
    {
        $this->actingAs($this->nutzer([]))->post('/reihen', ['name' => 'Sommerfest'])->assertForbidden();
        $this->actingAs($this->nutzer([Funktion::ProjekteVerwalten]))->post('/reihen', ['name' => 'Sommerfest'])->assertRedirect();
        $reihe = Projektreihe::where('name', 'Sommerfest')->firstOrFail();
        $this->get("/reihen/{$reihe->id}/vorlage")->assertOk();
    }

    public function test_eingaben_werden_geprueft(): void
    {
        $user = $this->nutzer([Funktion::ProjekteVerwalten]);
        $reihe = $this->reiheMitVorlage();
        $this->actingAs($user)->post('/projekte', ['projektreihe_id' => 999, 'name' => '', 'termin' => 'gestern'])
            ->assertSessionHasErrors(['projektreihe_id', 'name', 'termin']);
    }
}
