<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class ZweiFaktorTest extends TestCase
{
    use RefreshDatabase;

    private function anmelden(User $user): void
    {
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'geheim-123'])->assertRedirect('/zwei-faktor');
    }

    public function test_ohne_einrichtung_wird_zur_einrichtung_geleitet(): void
    {
        $user = User::factory()->create(['password' => 'geheim-123']);
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'geheim-123'])->assertRedirect('/start');
        $this->get('/projekte')->assertRedirect('/zwei-faktor/einrichten');
    }

    public function test_einrichtung_zeigt_qr_und_erzeugt_wiederherstellungscodes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/zwei-faktor/einrichten')->assertOk()->assertSee('<svg', false);
        $user->refresh();
        $this->actingAs($user)->post('/zwei-faktor/einrichten', ['code' => '000000'])->assertSessionHasErrors('code');
        $code = (new Google2FA())->getCurrentOtp($user->totp_secret);
        $this->actingAs($user)->post('/zwei-faktor/einrichten', ['code' => $code])->assertOk()->assertSee('Wiederherstellungscodes');
        $this->assertNotNull($user->fresh()->totp_bestaetigt_am);
        $this->assertCount(8, $user->fresh()->totp_wiederherstellung);
    }

    public function test_anmeldung_mit_code(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $this->anmelden($user);
        $this->post('/zwei-faktor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/zwei-faktor', ['code' => (new Google2FA())->getCurrentOtp($user->totp_secret)])->assertRedirect('/start');
        $this->assertAuthenticatedAs($user);
    }

    public function test_code_laesst_sich_nicht_zweimal_verwenden(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123']);
        $code = (new Google2FA())->getCurrentOtp($user->totp_secret);
        $this->anmelden($user);
        $this->post('/zwei-faktor', ['code' => $code])->assertRedirect('/start');
        $this->post('/abmelden');
        $this->anmelden($user);
        $this->post('/zwei-faktor', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wiederherstellungscode_gilt_einmal(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['password' => 'geheim-123',
            'totp_wiederherstellung' => [\Illuminate\Support\Facades\Hash::make('abcde-fghij')]]);
        $this->anmelden($user);
        $this->post('/zwei-faktor', ['code' => 'abcde-fghij'])->assertRedirect('/start');
        $this->assertCount(0, $user->fresh()->totp_wiederherstellung);
        $this->post('/abmelden');
        $this->anmelden($user);
        $this->post('/zwei-faktor', ['code' => 'abcde-fghij'])->assertSessionHasErrors('code');
    }

    public function test_ohne_erste_anmeldestufe_kein_zugang_zur_codeseite(): void
    {
        $this->get('/zwei-faktor')->assertRedirect('/anmelden');
        $this->post('/zwei-faktor', ['code' => '123456'])->assertRedirect('/anmelden');
    }
}
