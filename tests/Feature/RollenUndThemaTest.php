<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RollenUndThemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_rollen_sind_beschrieben_und_nur_vorlagen(): void
    {
        $rollen = config('rollen');
        $this->assertSame(['vorstand1', 'vorstand2', 'schrift', 'kasse', 'beisitz', 'beteiligte'], array_keys($rollen));
        foreach ($rollen as $r) {
            $this->assertNotEmpty($r['name']);
            $this->assertGreaterThan(40, strlen($r['kurz']));
            $this->assertNotEmpty($r['aufgaben']);
            foreach ($r['funktionen'] as $f) {
                $this->assertInstanceOf(Funktion::class, $f);
            }
        }
        $this->assertSame([], $rollen['beteiligte']['funktionen'], 'Beteiligte ohne Vorstandsrolle haben keine Funktionen');
        $this->assertContains(Funktion::BelegeErstatten, $rollen['kasse']['funktionen']);
        $this->assertNotContains(Funktion::BelegeErstatten, $rollen['vorstand1']['funktionen'], 'Erstatten bleibt bei der Kasse (Vier-Augen-Prinzip)');
    }

    public function test_rolle_als_vorlage_uebernimmt_funktionen(): void
    {
        $admin = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::RechteVerwalten->value]]);
        $person = User::factory()->mitZweiFaktor()->create(['funktionen' => []]);
        $this->actingAs($admin)->post("/nutzer/{$person->id}/rolle", ['rolle' => 'kasse'])->assertSessionHasNoErrors();
        $this->assertTrue($person->fresh()->darf(Funktion::BelegeErstatten));
        $this->assertFalse($person->fresh()->darf(Funktion::RechteVerwalten));
        $this->actingAs($admin)->post("/nutzer/{$person->id}/rolle", ['rolle' => 'gibtsnicht'])->assertSessionHasErrors('rolle');
        $this->actingAs($admin)->post("/nutzer/{$admin->id}/rolle", ['rolle' => 'kasse'])->assertSessionHasErrors('funktionen');
        $this->assertTrue($admin->fresh()->darf(Funktion::RechteVerwalten));
        $this->actingAs($person)->post("/nutzer/{$admin->id}/rolle", ['rolle' => 'vorstand1'])->assertForbidden();
        $this->actingAs($admin)->get('/nutzer')->assertOk()->assertSee('Rolle als Vorlage')->assertSee('Schriftführung');
    }

    public function test_umschalter_fuer_hell_und_dunkel(): void
    {
        $this->get('/anmelden')->assertOk()->assertSee('id="thema"', false)->assertSee('localStorage', false);
        $css = file_get_contents(public_path('css/design.css'));
        $this->assertStringContainsString('html[data-theme="light"]', $css);
        $this->assertStringContainsString('prefers-color-scheme: light', $css);
        $this->assertStringNotContainsString('color:#121316', $css, 'Knopftext darf nicht fest dunkel sein');
    }

    public function test_unterschriftsfeld_nutzt_dunkle_tinte_auf_hellem_grund(): void
    {
        $f = file_get_contents(resource_path('views/unterschrift/formular.blade.php'));
        $this->assertStringContainsString("strokeStyle='#111111'", $f, 'Weiße Tinte wäre im PDF unsichtbar');
    }
}
