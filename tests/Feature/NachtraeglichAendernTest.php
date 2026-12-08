<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Beleg;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NachtraeglichAendernTest extends TestCase
{
    use RefreshDatabase;

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    public function test_vorlage_aendern_und_entfernen(): void
    {
        $bereich = Projektreihe::create(['name' => 'Theater'])->vorlageBereiche()->create(['name' => 'Alt']);
        $a = $bereich->aufgaben()->create(['titel' => 'Plakate', 'tage_vor_termin' => 10]);
        $this->actingAs($this->nutzer())->put("/vorlage/aufgaben/{$a->id}", ['titel' => 'x'])->assertForbidden();
        $this->actingAs($this->nutzer(Funktion::ProjekteVerwalten));
        $this->put("/vorlage/aufgaben/{$a->id}", ['titel' => 'Plakate drucken', 'tage_vor_termin' => 20]);
        $this->assertSame(20, (int) $a->fresh()->tage_vor_termin);
        $this->put("/vorlage/bereiche/{$bereich->id}", ['name' => 'Neu']);
        $this->assertSame('Neu', $bereich->fresh()->name);
        $this->get("/reihen/{$bereich->projektreihe_id}/vorlage")->assertOk()->assertSee('Plakate drucken');
        $this->delete("/vorlage/bereiche/{$bereich->id}");
        $this->assertNull($bereich->fresh());
        $this->assertNull($a->fresh());
    }

    public function test_beleg_korrigieren_mit_verlauf_und_grenzen(): void
    {
        $ich = $this->nutzer(Funktion::BelegeErfassen);
        $b = Beleg::create(['titel' => 'Farbe', 'betrag_cent' => 1000, 'rechnungsdatum' => now(), 'status' => 'privat_gezahlt', 'eingereicht_von_user_id' => $ich->id,
            'datei_pfad' => 'x', 'datei_name' => 'x.pdf', 'datei_mime' => 'application/pdf', 'datei_sha256' => str_repeat('a', 64)]);
        $this->actingAs($ich)->put("/belege/{$b->id}", ['titel' => 'Farbe und Pinsel', 'betrag' => '12,50'])->assertSessionHasNoErrors();
        $this->assertSame(1250, (int) $b->fresh()->betrag_cent);
        $this->get("/belege/{$b->id}")->assertOk()->assertSee('Vorher: Zweck');
        $b->update(['status' => 'erstattet']);
        $this->put("/belege/{$b->id}", ['titel' => 'x'])->assertForbidden();
        $this->actingAs($this->nutzer(Funktion::BelegeErstatten))->put("/belege/{$b->id}", ['titel' => 'Farbe', 'betrag' => '99,00']);
        $this->assertSame(1250, (int) $b->fresh()->betrag_cent);
    }
}
