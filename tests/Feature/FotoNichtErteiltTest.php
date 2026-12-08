<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Enums\NachweisArt;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use App\Services\NachweisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FotoNichtErteiltTest extends TestCase
{
    use RefreshDatabase;

    private function aufbau(): array
    {
        Mail::fake();
        foreach (['foto', 'sicherheit'] as $art) {
            NachweisText::create(['art' => $art, 'version' => 1, 'titel' => 'T', 'text' => 'Text']);
        }
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()]);
        $p = Person::create(['name' => 'Erika Muster', 'email' => 'erika@example.test', 'geburtsdatum' => now()->subYears(30)]);
        $projekt->beteiligte()->attach($p);
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]));

        return [$p, $projekt];
    }

    public function test_nein_wird_festgehalten_nicht_erneut_gesendet_und_nicht_aufgeraeumt(): void
    {
        [$p, $projekt] = $this->aufbau();
        $dienst = app(NachweisService::class);
        $n = $dienst->fuerVorOrt($p, NachweisArt::Foto, $projekt);
        $this->post("/nachweise/{$n->id}/vor-ort", ['ablehnen' => 1])->assertSessionHasNoErrors();
        $this->assertSame('nicht erteilt', $n->fresh()->status());
        $this->assertSame('abgelehnt', $dienst->einladen($p, NachweisArt::Foto, $projekt));
        Mail::assertNothingSent();
        $this->travel(2)->years();
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNotNull($n->fresh());
    }

    public function test_nur_bei_foto(): void
    {
        [$p] = $this->aufbau();
        $n = app(NachweisService::class)->fuerVorOrt($p, NachweisArt::Sicherheit, null);
        $this->post("/nachweise/{$n->id}/vor-ort", ['ablehnen' => 1])->assertSessionHasErrors('unterschrift');
        $this->assertSame('offen', Nachweis::first()->status());
    }
}
