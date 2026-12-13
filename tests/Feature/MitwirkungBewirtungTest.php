<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Enums\NachweisArt;
use App\Mail\NachweisEinladung;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use App\Services\Startseite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MitwirkungBewirtungTest extends TestCase
{
    use RefreshDatabase;

    private Projekt $projekt;

    private Person $person;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $this->projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addMonths(3)]);
        foreach (NachweisArt::cases() as $a) {
            NachweisText::create(['art' => $a->value, 'version' => 1, 'titel' => 'Titel', 'text' => 'Text']);
        }
        $this->person = Person::create(['name' => 'Anna Test', 'email' => 'anna@example.test']);
        $this->projekt->beteiligte()->attach($this->person);
    }

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    public function test_voreinstellung_mitwirkung_an_bewirtung_aus(): void
    {
        $p = $this->person->fresh();
        $this->assertTrue($p->mitwirkung);
        $this->assertFalse($p->bewirtung);
        $stand = app(Startseite::class)->nachweisStand($this->projekt);
        $this->assertSame(1, $stand['sicherheit']['gesamt']);
        $this->assertSame(0, $stand['hygiene']['gesamt']);
        $this->assertSame(1, $stand['foto']['gesamt']);
    }

    public function test_hygiene_wird_nur_bei_bewirtung_verschickt(): void
    {
        $u = $this->nutzer(Funktion::NachweiseSenden);
        $this->actingAs($u)->post("/projekte/{$this->projekt->id}/nachweise/senden", ['art' => 'hygiene']);
        Mail::assertNothingSent();
        $this->person->update(['bewirtung' => true]);
        $this->actingAs($u)->post("/projekte/{$this->projekt->id}/nachweise/senden", ['art' => 'hygiene']);
        Mail::assertSent(NachweisEinladung::class, 1);
    }

    public function test_haken_in_der_beteiligtenliste(): void
    {
        $url = "/projekte/{$this->projekt->id}/beteiligte/{$this->person->id}";
        $this->actingAs($this->nutzer())->patch($url, ['bewirtung' => 1])->assertForbidden();
        $this->actingAs($this->nutzer(Funktion::ProjekteVerwalten, Funktion::NachweiseSenden))->patch($url, ['bewirtung' => 1])->assertRedirect();
        $p = $this->person->fresh();
        $this->assertFalse($p->mitwirkung);
        $this->assertTrue($p->bewirtung);
        $this->get("/projekte/{$this->projekt->id}")->assertOk()->assertSee('Hygiene: fehlt')->assertDontSee('Sicherheit: fehlt');
        auth()->user()->update(['ansicht' => 'erweitert']);  // die erweiterte Ansicht nennt auch, was nicht nötig ist
        $this->get("/projekte/{$this->projekt->id}")->assertOk()->assertSee('Sicherheit: nicht nötig');
    }
}
