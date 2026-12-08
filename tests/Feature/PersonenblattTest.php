<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonenblattTest extends TestCase
{
    use RefreshDatabase;

    private function aufbau(): array
    {
        foreach (['sicherheit', 'foto'] as $art) {
            NachweisText::create(['art' => $art, 'version' => 1, 'titel' => 'T', 'text' => 'Text']);
        }
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Eigenes Stück', 'termin' => now()]);
        $fremd = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Fremdes Stück', 'termin' => now()]);
        $p = Person::create(['name' => 'Erika Muster', 'email' => 'erika@example.test']);
        $p->projekte()->attach([$projekt->id, $fremd->id]);

        return [$p, $projekt];
    }

    private function nutzer(array $f = []): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => $f]);
    }

    public function test_ohne_rechte_gesperrt_und_angaben_nur_mit_mitgliederrecht(): void
    {
        [$p] = $this->aufbau();
        $this->actingAs($this->nutzer())->get("/nachweise/person/{$p->id}")->assertForbidden();
        $this->actingAs($this->nutzer([Funktion::VorOrtUnterschreiben->value]))->get("/nachweise/person/{$p->id}")
            ->assertOk()->assertSee('Vor Ort')->assertSee('Fremdes Stück')->assertDontSee('erika@example.test');
        $this->actingAs($this->nutzer([Funktion::MitgliederVerwalten->value]))->get("/nachweise/person/{$p->id}")
            ->assertOk()->assertSee('erika@example.test')->assertDontSee('name="vom_blatt"', false);
    }

    public function test_person_ohne_projekt(): void
    {
        $p = Person::create(['name' => 'Ohne Projekt']);
        $this->actingAs($this->nutzer([Funktion::VorOrtUnterschreiben->value]))->get("/nachweise/person/{$p->id}")->assertOk()->assertSee('Sicherheitsunterweisung');
    }

    public function test_projektleitung_sieht_nur_das_eigene_projekt(): void
    {
        [$p, $projekt] = $this->aufbau();
        $leitung = $this->nutzer();
        $projekt->update(['leitung_user_id' => $leitung->id]);
        $this->actingAs($leitung)->get("/nachweise/person/{$p->id}")->assertOk()->assertSee('Eigenes Stück')->assertDontSee('Fremdes Stück')->assertDontSee('erika@example.test');
    }

    public function test_nach_dem_anlegen_geht_es_zurueck_zum_blatt(): void
    {
        [$p] = $this->aufbau();
        $this->actingAs($this->nutzer([Funktion::VorOrtUnterschreiben->value]))
            ->post('/nachweise/vor-ort', ['person_id' => $p->id, 'art' => 'sicherheit', 'jahr' => now()->year, 'vom_blatt' => 1])
            ->assertRedirect()->assertSessionHas('vorort_person', $p->id);
    }
}
