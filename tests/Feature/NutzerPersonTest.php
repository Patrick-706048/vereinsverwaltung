<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Person;
use App\Models\User;
use App\Services\Anonymisierung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NutzerPersonTest extends TestCase
{
    use RefreshDatabase;

    private function verwalter(): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::RechteVerwalten->value]]);
    }

    private function anlegen(array $d)
    {
        return $this->actingAs($this->verwalter())->from('/nutzer')->post('/nutzer', $d + ['name' => 'Jörg Muster', 'email' => 'joerg@example.test']);
    }

    private function neuer(): ?User
    {
        return User::where('email', 'joerg@example.test')->first();
    }

    public function test_eindeutiger_treffer_wird_automatisch_verknuepft(): void
    {
        $p = Person::create(['name' => 'JÖRG Muster', 'email' => 'Joerg@example.test']);
        $this->anlegen([])->assertSessionHas('neues_passwort');
        $this->assertSame($p->id, $this->neuer()->person_id);
        $this->assertSame([], $this->neuer()->funktionen);
    }

    public function test_nur_teilweise_oder_mehrfach_passend_fragt_nach(): void
    {
        $a = Person::create(['name' => 'Jörg Muster']);
        $this->anlegen([])->assertSessionHas('person_abfrage', [$a->id]);
        $b = Person::create(['name' => 'Kind Muster', 'email' => 'joerg@example.test']);
        $this->anlegen([])->assertSessionHas('person_abfrage', [$a->id, $b->id]);
        $this->assertNull($this->neuer());
        $this->get('/nutzer')->assertSee('Noch nicht angelegt');
    }

    public function test_ohne_treffer_fragt_nach_und_legt_auf_wunsch_person_an(): void
    {
        $this->anlegen([])->assertSessionHas('person_abfrage', []);
        $this->assertNull($this->neuer());
        $this->anlegen(['person_wahl' => 'neu'])->assertSessionHas('neues_passwort');
        $this->assertSame('Jörg Muster', $this->neuer()->person->name);
    }

    public function test_person_hat_hoechstens_einen_login(): void
    {
        $p = Person::create(['name' => 'Jörg Muster']);
        User::factory()->create(['person_id' => $p->id]);
        $this->anlegen(['person_wahl' => (string) $p->id])->assertSessionHasErrors('person_wahl');
        $this->assertNull($this->neuer());
    }

    public function test_nachtraeglich_verknuepfen_und_loesen_nur_mit_rechteverwaltung(): void
    {
        $p = Person::create(['name' => 'Jörg Muster']);
        $u = User::factory()->create();
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->patch("/nutzer/{$u->id}/person", ['person_wahl' => (string) $p->id])->assertForbidden();
        $this->actingAs($this->verwalter())->patch("/nutzer/{$u->id}/person", ['person_wahl' => (string) $p->id]);
        $this->assertSame($p->id, $u->fresh()->person_id);
        $this->patch("/nutzer/{$u->id}/person", ['person_wahl' => 'ohne']);
        $this->assertNull($u->fresh()->person_id);
        $this->assertNotNull($p->fresh());
    }

    public function test_anonymisieren_loest_die_verknuepfung(): void
    {
        $p = Person::create(['name' => 'Jörg Muster']);
        $u = User::factory()->create(['person_id' => $p->id]);
        app(Anonymisierung::class)->anonymisieren($p, null);
        $this->assertNull($u->fresh()->person_id);
    }
}
