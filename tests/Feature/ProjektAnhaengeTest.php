<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\ProjektAbschluss;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjektAnhaengeTest extends TestCase
{
    use RefreshDatabase;

    private function projekt(): Projekt
    {
        Storage::fake('local');

        return Projekt::create(['projektreihe_id' => Projektreihe::create(['name' => 'Theater'])->id, 'name' => 'Stück', 'termin' => now()->subDay()]);
    }

    private function nutzer(array $f = []): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => $f]);
    }

    public function test_links_nur_webadressen_und_nur_mit_recht(): void
    {
        $p = $this->projekt();
        $this->actingAs($this->nutzer())->post("/projekte/{$p->id}/links", ['titel' => 'Fotos', 'url' => 'https://example.test/album'])->assertForbidden();
        $this->actingAs($this->nutzer([Funktion::ProjekteVerwalten->value]));
        foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://example.test/x', 'example.test/album', 'https://'] as $schlecht) {
            $this->post("/projekte/{$p->id}/links", ['titel' => 'X', 'url' => $schlecht])->assertSessionHasErrors('url');
        }
        $this->post("/projekte/{$p->id}/links", ['titel' => 'Fotos Premiere', 'url' => 'https://example.test/album?x=1'])->assertSessionHasNoErrors();
        $this->get("/projekte/{$p->id}")->assertOk()->assertSee('Fotos Premiere')->assertSee('example.test', false)->assertSee('noopener noreferrer', false);
    }

    public function test_datei_hochladen_laden_entfernen_und_nach_abschluss_ergaenzen(): void
    {
        $p = $this->projekt();
        $leitung = $this->nutzer();
        $p->update(['leitung_user_id' => $leitung->id]);
        $this->actingAs($leitung);
        $this->post("/projekte/{$p->id}/anhaenge", ['titel' => 'Programmheft', 'datei' => UploadedFile::fake()->create('heft.exe', 5)])->assertSessionHasErrors('datei');
        $this->post("/projekte/{$p->id}/anhaenge", ['titel' => 'Programmheft', 'datei' => UploadedFile::fake()->create('heft.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();
        $a = $p->anhaenge()->firstOrFail();
        Storage::disk('local')->assertExists($a->datei_pfad);
        $this->actingAs($this->nutzer())->get("/anhaenge/{$a->id}")->assertOk();
        $this->delete("/anhaenge/{$a->id}")->assertForbidden();

        ProjektAbschluss::create(['projekt_id' => $p->id, 'bericht_sha256' => str_repeat('a', 64)]);
        $this->assertTrue($p->abgeschlossen());
        $this->actingAs($leitung)->post("/projekte/{$p->id}/links", ['titel' => 'Fotos', 'url' => 'https://example.test/a'])->assertSessionHasNoErrors();
        $this->delete("/anhaenge/{$a->id}");
        $this->assertSoftDeleted($a);
        Storage::disk('local')->assertExists($a->datei_pfad);
    }

    public function test_warnung_bei_fehlender_fotoerlaubnis(): void
    {
        $p = $this->projekt();
        $person = Person::create(['name' => 'Erika Muster']);
        $p->beteiligte()->attach($person);
        \App\Models\NachweisText::create(['art' => 'foto', 'version' => 1, 'titel' => 'T', 'text' => 'Text']);
        $n = app(\App\Services\NachweisService::class)->fuerVorOrt($person, \App\Enums\NachweisArt::Foto, $p);
        app(\App\Services\NachweisService::class)->ablehnen($n, 'Erika Muster', false, 'vor_ort');
        $this->actingAs($this->nutzer([Funktion::VorOrtUnterschreiben->value]))->get("/projekte/{$p->id}")->assertSee('Keine Foto- und Videoerlaubnis von: Erika Muster');
    }
}
