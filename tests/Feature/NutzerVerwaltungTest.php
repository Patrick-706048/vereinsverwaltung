<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NutzerVerwaltungTest extends TestCase
{
    use RefreshDatabase;

    private function verwalter(): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::RechteVerwalten->value]]);
    }

    public function test_nur_mit_funktion(): void
    {
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get('/nutzer')->assertForbidden();
        $this->actingAs($this->verwalter())->get('/nutzer')->assertOk();
    }

    public function test_anlegen_erzeugt_einmaliges_passwort_und_erzwingt_wechsel(): void
    {
        $admin = $this->verwalter();
        $r = $this->actingAs($admin)->post('/nutzer', ['name' => 'Neu Person', 'email' => 'neu@example.test', 'person_wahl' => 'ohne']);
        $r->assertSessionHas('neues_passwort');
        $pw = session('neues_passwort.passwort');
        $this->assertMatchesRegularExpression('/^[a-hjkmnp-xz2-9]{12}$/', $pw);
        $neu = User::where('email', 'neu@example.test')->first();
        $this->assertTrue($neu->muss_passwort_aendern);
        $this->post('/abmelden');
        $this->post('/anmelden', ['email' => 'neu@example.test', 'password' => $pw])->assertRedirect('/start');
        $this->get('/projekte')->assertRedirect('/passwort');
        $this->put('/passwort', ['aktuell' => $pw, 'password' => 'kurz1', 'password_confirmation' => 'kurz1'])->assertSessionHasErrors('password');
        $this->put('/passwort', ['aktuell' => $pw, 'password' => 'ein-langes-passwort-42', 'password_confirmation' => 'ein-langes-passwort-42'])->assertRedirect('/start');
        $this->assertFalse($neu->fresh()->muss_passwort_aendern);
        $this->get('/projekte')->assertRedirect('/zwei-faktor/einrichten');
    }

    public function test_funktionen_waehlen_und_letzte_rechteverwaltung_schuetzen(): void
    {
        $admin = $this->verwalter();
        $andere = User::factory()->mitZweiFaktor()->create(['funktionen' => []]);
        $this->actingAs($admin)->patch("/nutzer/{$andere->id}/funktionen", ['funktionen' => [Funktion::BelegeErfassen->value]])->assertSessionHasNoErrors();
        $this->assertTrue($andere->fresh()->darf(Funktion::BelegeErfassen));
        $this->actingAs($admin)->patch("/nutzer/{$admin->id}/funktionen", ['funktionen' => []])->assertSessionHasErrors('funktionen');
        $this->assertTrue($admin->fresh()->darf(Funktion::RechteVerwalten));
        $this->actingAs($admin)->patch("/nutzer/{$andere->id}/funktionen", ['funktionen' => ['gibt_es_nicht']])->assertSessionHasErrors();
    }

    public function test_sperren_zuruecksetzen(): void
    {
        $admin = $this->verwalter();
        $andere = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $this->actingAs($admin)->patch("/nutzer/{$admin->id}/aktiv")->assertSessionHasErrors('funktionen');
        $this->actingAs($admin)->patch("/nutzer/{$andere->id}/aktiv");
        $this->assertFalse($andere->fresh()->aktiv);
        $this->post('/abmelden');
        $this->post('/anmelden', ['email' => $andere->email, 'password' => 'geheim-123'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post("/nutzer/{$andere->id}/zuruecksetzen", ['was' => 'zwei-faktor']);
        $this->assertNull($andere->fresh()->totp_bestaetigt_am);
    }
}
