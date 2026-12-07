<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SitzungTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitzung_dauert_sieben_tage_leerlauf(): void
    {
        $this->assertSame(10080, config('session.lifetime'));
        $this->assertFalse(config('session.expire_on_close'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_cookie_wird_bei_jedem_aufruf_verlaengert(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'geheim-123']);
        $this->post('/zwei-faktor', ['code' => (new Google2FA())->getCurrentOtp($user->totp_secret)]);
        $erst = collect($this->get('/start')->headers->getCookies())->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->travel(3)->days();
        $spaeter = collect($this->get('/start')->assertOk()->headers->getCookies())->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->assertNotNull($erst);
        $this->assertGreaterThan($erst->getExpiresTime() + 2 * 86400, $spaeter->getExpiresTime(), 'Das Ablaufdatum wandert mit');
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $spaeter->getExpiresTime(), 120);
    }

    public function test_harte_obergrenze_seit_der_anmeldung(): void
    {
        $user = User::factory()->mitZweiFaktor()->create();
        $this->actingAs($user)->get('/start')->assertOk();
        $this->travel(29)->days();
        $this->get('/start')->assertOk();
        $this->travel(2)->days();
        $this->get('/start')->assertRedirect('/anmelden');
        $this->assertGuest();
    }

    public function test_harte_obergrenze_laesst_sich_abschalten(): void
    {
        config(['session.absolute_tage' => 0]);
        $user = User::factory()->mitZweiFaktor()->create();
        $this->actingAs($user)->get('/start')->assertOk();
        $this->travel(90)->days();
        $this->get('/start')->assertOk();
    }

    public function test_gesperrtes_konto_wird_trotz_laufender_sitzung_abgemeldet(): void
    {
        $user = User::factory()->mitZweiFaktor()->create();
        $this->actingAs($user)->get('/start')->assertOk();
        $user->update(['aktiv' => false]);
        $this->get('/start')->assertRedirect('/anmelden');
        $this->assertGuest();
    }

    public function test_passwortaenderung_beendet_laufende_sitzungen(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'geheim-123']);
        $this->post('/zwei-faktor', ['code' => (new Google2FA())->getCurrentOtp($user->totp_secret)]);
        $this->get('/start')->assertOk();
        // Ein anderer Zugriff ändert das Passwort (z. B. Rücksetzen durch den Vorstand)
        User::whereKey($user->id)->first()->update(['password' => 'ganz-neues-passwort-9']);
        $this->app['auth']->forgetGuards(); // wie im echten Betrieb: jede Anfrage lädt den Nutzer neu
        $this->get('/start')->assertRedirect('/anmelden');
    }

    public function test_andere_geraete_abmelden_braucht_das_passwort(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $this->actingAs($user)->post('/passwort/andere-abmelden', ['aktuell' => 'falsch'])->assertSessionHasErrors('aktuell');
        $this->post('/passwort/andere-abmelden', ['aktuell' => 'geheim-123'])->assertSessionHasNoErrors();
        $this->get('/start')->assertOk();
    }

    public function test_hinweis_auf_der_anmeldeseite(): void
    {
        $this->get('/anmelden')->assertSee('7 Tage angemeldet');
    }
}
