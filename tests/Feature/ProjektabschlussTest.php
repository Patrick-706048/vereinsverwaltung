<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\ProjektAbschluss;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjektabschlussTest extends TestCase
{
    use RefreshDatabase;

    public function test_begruendung_bericht_sperre_und_oeffnen(): void
    {
        Storage::fake('local');
        $leitung = User::factory()->mitZweiFaktor()->create(['funktionen' => []]);
        $projekt = Projekt::create(['projektreihe_id' => Projektreihe::create(['name' => 'Theater'])->id, 'name' => 'Stück', 'termin' => now()->subDay(), 'leitung_user_id' => $leitung->id]);
        $projekt->beteiligte()->attach(Person::create(['name' => 'Erika Muster']));

        $this->actingAs($leitung)->get("/projekte/{$projekt->id}/abschluss")->assertOk()->assertSee('Erika Muster');
        $this->post("/projekte/{$projekt->id}/abschluss")->assertForbidden();

        $vorstand = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::ProjekteVerwalten->value]]);
        $this->actingAs($vorstand)->post("/projekte/{$projekt->id}/abschluss")->assertSessionHasErrors(['gruende.sicherheit', 'gruende.foto']);
        $this->assertFalse($projekt->abgeschlossen());
        $this->post("/projekte/{$projekt->id}/abschluss", ['gruende' => ['sicherheit' => 'liegt auf Papier vor', 'foto' => 'kein Foto gemacht']])->assertSessionHasNoErrors();
        $this->assertTrue($projekt->abgeschlossen());
        $a = ProjektAbschluss::firstOrFail();
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($a->bericht_pfad));
        $this->get("/abschluesse/{$a->id}/bericht")->assertOk();
        $this->actingAs($leitung)->get("/abschluesse/{$a->id}/bericht")->assertForbidden();

        $this->actingAs($vorstand)->patch("/projekte/{$projekt->id}/termin", ['termin' => '2027-01-01'])->assertForbidden();
        $this->post("/projekte/{$projekt->id}/oeffnen", ['grund' => 'Nachtrag'])->assertSessionHasNoErrors();
        $this->assertFalse($projekt->abgeschlossen());
        $this->patch("/projekte/{$projekt->id}/termin", ['termin' => '2027-01-01'])->assertRedirect();
    }
}
