<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonenTest extends TestCase
{
    use RefreshDatabase;

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    public function test_nur_mit_funktion(): void
    {
        $this->actingAs($this->nutzer())->get('/personen')->assertForbidden();
        $this->actingAs($this->nutzer(Funktion::MitgliederVerwalten))->get('/personen')->assertOk();
    }

    public function test_anlegen_und_minderjaehrige_gehen_an_sorgeberechtigte(): void
    {
        $this->actingAs($this->nutzer(Funktion::MitgliederVerwalten))->post('/personen', [
            'name' => 'Clara Test', 'email' => 'clara@example.test', 'geburtsdatum' => now()->subYears(12)->toDateString(),
            'sorgeberechtigte_email' => 'eltern@example.test'])->assertRedirect();
        $p = Person::first();
        $this->assertTrue($p->minderjaehrig());
        $this->assertSame('eltern@example.test', $p->empfaenger());
        $p->update(['geburtsdatum' => now()->subYears(30)]);
        $this->assertSame('clara@example.test', $p->fresh()->empfaenger());
    }

    public function test_suche_maskiert_platzhalter(): void
    {
        Person::create(['name' => 'Anna']);
        Person::create(['name' => 'Ben']);
        $this->actingAs($this->nutzer(Funktion::MitgliederVerwalten))->get('/personen?q=%25')->assertDontSee('Anna');
    }

    public function test_beteiligte_hinzufuegen_und_entfernen(): void
    {
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => '2027-07-10']);
        $person = Person::create(['name' => 'Gast Person']);
        $admin = $this->nutzer(Funktion::ProjekteVerwalten);
        $this->actingAs($this->nutzer())->post("/projekte/{$projekt->id}/beteiligte", ['person_id' => $person->id])->assertForbidden();
        $this->actingAs($admin)->post("/projekte/{$projekt->id}/beteiligte", ['person_id' => $person->id]);
        $this->assertSame(1, $projekt->beteiligte()->count());
        $this->actingAs($admin)->get("/projekte/{$projekt->id}")->assertOk()->assertSee('Gast Person');
        $this->actingAs($admin)->delete("/projekte/{$projekt->id}/beteiligte/{$person->id}");
        $this->assertSame(0, $projekt->beteiligte()->count());
    }
}
