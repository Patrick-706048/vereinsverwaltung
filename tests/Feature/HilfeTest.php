<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HilfeTest extends TestCase
{
    use RefreshDatabase;

    public function test_jeder_verwendete_hilfeschluessel_hat_einen_text(): void
    {
        $verwendet = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $datei) {
            if ($datei->isFile() && str_ends_with($datei->getFilename(), '.blade.php')) {
                preg_match_all('/<x-hilfe k="([a-z_]+)"/', file_get_contents($datei->getPathname()), $m);
                $verwendet = array_merge($verwendet, $m[1]);
            }
        }
        $this->assertNotEmpty($verwendet);
        foreach (array_unique($verwendet) as $k) {
            $this->assertNotEmpty(config('hilfe.texte.'.$k), "Hilfetext fehlt: $k");
        }
    }

    public function test_jeder_text_steht_in_der_sammlung_und_ist_kurz(): void
    {
        $inGruppen = collect(config('hilfe.gruppen'))->flatten()->all();
        foreach (config('hilfe.texte') as $k => $text) {
            $this->assertContains($k, $inGruppen, "Nicht in der Hilfeseite: $k");
            $this->assertLessThan(520, mb_strlen($text), "Zu lang für einen Hinweis: $k");
            $this->assertGreaterThan(30, mb_strlen($text));
        }
    }

    public function test_hilfeseite_und_ausblenden(): void
    {
        $u = User::factory()->mitZweiFaktor()->create(['funktionen' => []]);
        $this->get('/hilfe')->assertRedirect('/anmelden');
        $this->actingAs($u)->get('/hilfe')->assertOk()->assertSee('Kein Handbuch')->assertSee('Belege und Kasse')->assertSee('Vier-Augen-Prinzip')->assertSee('hilfetoggle', false);
        $this->get('/start')->assertOk()->assertSee('class="hilfe"', false);
        $this->get('/start')->assertSee('data-hilfe', false);
    }
}
