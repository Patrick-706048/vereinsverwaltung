<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RechteUndProjekteTest extends TestCase
{
    use RefreshDatabase;

    public function test_gaeste_werden_zur_anmeldung_geleitet(): void
    {
        $this->get('/projekte')->assertRedirect('/anmelden');
    }

    public function test_anmeldung_und_projektuebersicht(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['email' => 'a@example.test', 'password' => 'geheim-123']);
        $this->post('/anmelden', ['email' => 'a@example.test', 'password' => 'falsch'])->assertSessionHasErrors('email');
        $this->post('/anmelden', ['email' => 'a@example.test', 'password' => 'geheim-123'])->assertRedirect('/zwei-faktor');
        $this->assertGuest();
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Beispielstück', 'termin' => now()->addDays(30)]);
        $this->actingAs($user)->get('/projekte')->assertOk()->assertSee('Beispielstück');
        $this->actingAs($user)->get("/projekte/{$projekt->id}")->assertOk()->assertSee('noch 30 Tage');
    }

    public function test_funktionen_sind_einzeln_waehlbar(): void
    {
        $user = User::factory()->create(['funktionen' => [Funktion::BelegeErfassen->value]]);
        $this->assertTrue(Gate::forUser($user)->allows(Funktion::BelegeErfassen->value));
        $this->assertFalse(Gate::forUser($user)->allows(Funktion::BelegeErstatten->value));
        $user->update(['funktionen' => []]);
        $this->assertFalse(Gate::forUser($user->fresh())->allows(Funktion::BelegeErfassen->value));
    }

    public function test_letzte_rechteverwaltung_wird_erkannt(): void
    {
        $eine = User::factory()->create(['funktionen' => [Funktion::RechteVerwalten->value]]);
        $this->assertTrue(User::letzteRechteverwaltung($eine));
        User::factory()->create(['funktionen' => [Funktion::RechteVerwalten->value]]);
        $this->assertFalse(User::letzteRechteverwaltung($eine));
    }
}
