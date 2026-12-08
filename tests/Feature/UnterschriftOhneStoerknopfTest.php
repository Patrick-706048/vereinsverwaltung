<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Enums\NachweisArt;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\User;
use App\Services\NachweisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnterschriftOhneStoerknopfTest extends TestCase
{
    use RefreshDatabase;

    public function test_kein_rueckmeldungsknopf_ueber_dem_unterschriftfeld(): void
    {
        NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 'T', 'text' => 'Text']);
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]));
        $n = app(NachweisService::class)->fuerVorOrt(Person::create(['name' => 'Erika Muster']), NachweisArt::Sicherheit, null);
        $this->get("/nachweise/{$n->id}/vor-ort")->assertOk()->assertDontSee('class="fb"', false);
        $this->get('/nachweise')->assertSee('class="fb"', false);
    }
}
