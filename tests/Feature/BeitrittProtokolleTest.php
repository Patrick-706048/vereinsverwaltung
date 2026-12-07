<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Mail\BeitrittBestaetigen;
use App\Mail\BeitrittEntscheidung;
use App\Models\Beitrittsantrag;
use App\Models\Person;
use App\Models\Protokoll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeitrittProtokolleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
    }

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    private function antrag(array $a = [], int $alterSekunden = 10)
    {
        return $this->post('/beitritt', $a + ['zeit' => Crypt::encryptString((string) (now()->timestamp - $alterSekunden)), 'name' => 'Max Beispiel', 'email' => 'max@example.test',
            'geburtsdatum' => '1990-05-01', 'datenschutz' => 1, 'website' => '']);
    }

    public function test_formular_ist_oeffentlich(): void
    {
        $this->get('/beitritt')->assertOk()->assertSee('Mitglied werden');
    }

    public function test_antrag_bestaetigung_und_aufnahme(): void
    {
        $this->antrag()->assertOk()->assertSee('Danke');
        $a = Beitrittsantrag::firstOrFail();
        $this->assertNull($a->bestaetigt_am);
        $link = null;
        Mail::assertSent(BeitrittBestaetigen::class, function ($m) use (&$link) {
            $link = $m->link;

            return $m->hasTo('max@example.test');
        });
        $this->get($link)->assertOk()->assertSee('liegt jetzt dem Vorstand');
        $this->assertNotNull($a->fresh()->bestaetigt_am);
        $this->get($link)->assertStatus(410);

        $this->actingAs($this->nutzer(Funktion::BelegeErfassen))->get('/beitritte')->assertForbidden();
        $vorstand = $this->nutzer(Funktion::MitgliederVerwalten);
        $this->actingAs($vorstand)->get('/beitritte')->assertOk()->assertSee('Max Beispiel');
        $this->actingAs($vorstand)->post("/beitritte/{$a->id}", ['entscheidung' => 'angenommen']);
        $this->assertTrue(Person::where('name', 'Max Beispiel')->firstOrFail()->ist_mitglied);
        Mail::assertSent(BeitrittEntscheidung::class, fn ($m) => $m->angenommen && $m->hasTo('max@example.test'));
        $this->actingAs($vorstand)->post("/beitritte/{$a->id}", ['entscheidung' => 'abgelehnt'])->assertStatus(422);
    }

    public function test_unbestaetigter_antrag_kann_nicht_entschieden_werden(): void
    {
        $this->antrag();
        $a = Beitrittsantrag::first();
        $this->actingAs($this->nutzer(Funktion::MitgliederVerwalten))->post("/beitritte/{$a->id}", ['entscheidung' => 'angenommen'])->assertStatus(422);
        $this->assertSame(0, Person::count());
    }

    public function test_spamschutz(): void
    {
        $this->antrag(['website' => 'http://spam.example'])->assertOk();
        $this->antrag([], 1)->assertOk();
        $this->antrag(['zeit' => 'kaputt'])->assertOk();
        $this->antrag([], 99999)->assertOk();
        $this->assertSame(0, Beitrittsantrag::count());
        Mail::assertNothingSent();
    }

    public function test_pflichtfelder_und_minderjaehrige(): void
    {
        $this->antrag(['email' => 'keine-mail'])->assertSessionHasErrors('email');
        $this->antrag(['datenschutz' => null])->assertSessionHasErrors('datenschutz');
        $this->antrag(['geburtsdatum' => now()->subYears(12)->toDateString()])->assertSessionHasErrors('sorgeberechtigte_name');
        $this->antrag(['geburtsdatum' => now()->subYears(12)->toDateString(), 'sorgeberechtigte_name' => 'Mama', 'sorgeberechtigte_email' => 'mama@example.test'])->assertOk();
        Mail::assertSent(BeitrittBestaetigen::class, fn ($m) => $m->hasTo('mama@example.test') && ! $m->hasTo('max@example.test'));
    }

    public function test_gleiche_antwort_bei_doppeltem_antrag_und_neue_mail_mit_frischem_link(): void
    {
        $this->antrag();
        $erster = null;
        Mail::assertSent(BeitrittBestaetigen::class, function ($m) use (&$erster) {
            $erster = $m->link;

            return true;
        });
        $this->antrag()->assertOk()->assertSee('Fast geschafft')->assertSee('max@example.test');
        $this->assertSame(1, Beitrittsantrag::count());
        Mail::assertSent(BeitrittBestaetigen::class, 2);
        $zweiter = null;
        Mail::assertSent(BeitrittBestaetigen::class, function ($m) use (&$zweiter, $erster) {
            if ($m->link !== $erster) {
                $zweiter = $m->link;
            }

            return true;
        });
        $this->get($erster)->assertStatus(410);
        $this->get($zweiter)->assertOk()->assertSee('liegt jetzt dem Vorstand vor');
        Mail::assertSent(\App\Mail\BeitrittEingang::class, fn ($m) => $m->hasTo('max@example.test'));
        // Nach der Bestätigung gibt es keine weitere Mail mehr, die Antwort bleibt gleich
        $this->antrag()->assertOk()->assertSee('Fast geschafft');
        Mail::assertSent(BeitrittBestaetigen::class, 2);
    }

    public function test_unbestaetigte_antraege_werden_nach_sechs_wochen_geloescht(): void
    {
        $this->antrag();
        $this->travel(30)->days();
        $this->antrag(['email' => 'zwischen@example.test']);
        $this->assertSame(2, Beitrittsantrag::count(), 'nach 30 Tagen noch da');
        $this->travel(13)->days();
        $this->antrag(['email' => 'andere@example.test']);
        $mails = Beitrittsantrag::pluck('email')->all();
        $this->assertNotContains('max@example.test', $mails, 'nach 43 Tagen gelöscht');
        $this->assertContains('zwischen@example.test', $mails);
        $this->assertContains('andere@example.test', $mails);
    }

    public function test_protokolle_nicht_oeffentlich_und_verwaltung_mit_funktion(): void
    {
        $this->get('/protokolle')->assertRedirect('/anmelden');
        $lesen = $this->nutzer();
        $schreiben = $this->nutzer(Funktion::ProtokolleVerwalten);
        $daten = ['titel' => 'Sitzung 12/2026', 'art' => 'vorstand', 'datum' => '2026-12-01', 'datei' => UploadedFile::fake()->createWithContent('p.pdf', "%PDF-1.4\n%%EOF")];
        $this->actingAs($lesen)->post('/protokolle', $daten)->assertForbidden();
        $this->actingAs($schreiben)->post('/protokolle', $daten)->assertSessionHasNoErrors();
        $p = Protokoll::firstOrFail();
        Storage::disk('local')->assertExists($p->datei_pfad);
        $this->actingAs($lesen)->get('/protokolle')->assertOk()->assertSee('Sitzung 12/2026');
        $this->actingAs($lesen)->get("/protokolle/{$p->id}/datei")->assertOk();
        $this->actingAs($lesen)->delete("/protokolle/{$p->id}")->assertForbidden();
        $this->actingAs($schreiben)->delete("/protokolle/{$p->id}");
        $this->assertSoftDeleted($p);
        Storage::disk('local')->assertExists($p->datei_pfad);
        $this->actingAs($schreiben)->post('/protokolle', ['datei' => UploadedFile::fake()->create('x.exe', 5)] + $daten)->assertSessionHasErrors('datei');
    }
}
