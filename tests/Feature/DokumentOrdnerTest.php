<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\DokumentOrdner;
use App\Models\Protokoll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DokumentOrdnerTest extends TestCase
{
    use RefreshDatabase;

    private function eintrag(string $titel, string $art): Protokoll
    {
        return Protokoll::create(['titel' => $titel, 'art' => $art, 'datum' => now(), 'datei_pfad' => 'x', 'datei_name' => 'x.pdf', 'datei_sha256' => str_repeat('a', 64)]);
    }

    public function test_trennung_ordner_und_loeschen_behaelt_dokumente(): void
    {
        $this->eintrag('Sitzung Januar', 'vorstand');
        $d = $this->eintrag('Versicherungsschein', 'sonstige');
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]));
        $this->get('/protokolle')->assertSee('Sitzung Januar')->assertDontSee('Versicherungsschein');
        $this->get('/dokumente')->assertSee('Versicherungsschein')->assertDontSee('Sitzung Januar');
        $this->post('/dokumente/ordner', ['name' => 'Verträge'])->assertForbidden();
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::ProtokolleVerwalten->value]]));
        $this->post('/dokumente/ordner', ['name' => 'Verträge']);
        $o = DokumentOrdner::firstOrFail();
        $this->put("/protokolle/{$d->id}", ['titel' => 'Versicherungsschein', 'art' => 'sonstige', 'datum' => '2026-01-01', 'ordner_id' => $o->id])->assertSessionHasNoErrors();
        $this->assertSame($o->id, $d->fresh()->ordner_id);
        $this->delete("/dokumente/ordner/{$o->id}");
        $this->assertNull($d->fresh()->ordner_id);
    }
}
