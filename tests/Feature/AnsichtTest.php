<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnsichtTest extends TestCase
{
    use RefreshDatabase;

    private function nutzer(): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($f) => $f->value, Funktion::cases())]);
    }

    public function test_aufgeraeumt_ist_voreingestellt_und_zeigt_kurzes_menue(): void
    {
        $u = $this->nutzer();
        $this->assertTrue($u->fresh()->kompakt());
        $this->actingAs($u)->get('/start')->assertOk()->assertSee('data-ansicht="aufgeraeumt"', false)->assertSee('>Mehr<', false)->assertDontSee('>Rückmeldungen<', false);
    }

    public function test_umschalten_wird_gespeichert_und_erweitert_zeigt_alles(): void
    {
        $u = $this->nutzer();
        $this->actingAs($u)->post('/ansicht', ['ansicht' => 'erweitert'])->assertRedirect();
        $this->assertSame('erweitert', $u->fresh()->ansicht);
        $this->get('/start')->assertSee('data-ansicht="erweitert"', false)->assertSee('>Rückmeldungen<', false)->assertSee('>Nutzer<', false);
        $this->post('/ansicht', ['ansicht' => 'aufgeraeumt']);
        $this->assertTrue($u->fresh()->kompakt());
        $this->post('/ansicht', ['ansicht' => 'quatsch'])->assertSessionHasErrors('ansicht');
    }

    public function test_mehr_seite_zeigt_nur_erlaubtes(): void
    {
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get('/mehr')->assertOk()->assertSee('Hilfe')->assertDontSee('Nutzer und Rechte')->assertDontSee('Rückmeldungen');
        $this->actingAs($this->nutzer())->get('/mehr')->assertOk()->assertSee('Nutzer und Rechte')->assertSee('Rückmeldungen')->assertSee('Löschkonzept');
    }

    public function test_alle_seiten_in_beiden_ansichten(): void
    {
        $u = $this->nutzer();
        foreach (['aufgeraeumt', 'erweitert'] as $a) {
            $u->update(['ansicht' => $a]);
            foreach (['/start', '/projekte', '/belege', '/personen', '/protokolle', '/dokumente', '/mehr', '/nachweise', '/nutzer', '/hilfe', '/beitritte', '/kuendigungen'] as $pfad) {
                $this->actingAs($u)->get($pfad)->assertOk();
            }
        }
    }
}
