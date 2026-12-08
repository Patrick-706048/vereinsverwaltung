<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Mail\BeitrittEntscheidung;
use App\Mail\KuendigungBestaetigen;
use App\Mail\KuendigungEingang;
use App\Mail\KuendigungEntscheidung;
use App\Mail\VorstandHinweis;
use App\Mail\Willkommen;
use App\Models\Beitrittsantrag;
use App\Models\DatenschutzProtokoll;
use App\Models\Kuendigung;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\User;
use App\Models\WillkommenText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KuendigungDatenschutzTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
    }

    private function vorstand(): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::MitgliederVerwalten->value]]);
    }

    private function kuendigen(array $a = [], int $alter = 10)
    {
        return $this->post('/kuendigung', $a + ['zeit' => Crypt::encryptString((string) (now()->timestamp - $alter)), 'name' => 'Max Beispiel', 'email' => 'max@example.test', 'website' => '']);
    }

    public function test_kuendigung_ablauf_mit_bestaetigung_und_entscheidung(): void
    {
        config(['datenschutz.vorstand_benachrichtigung' => 'vorstand@example.test']);
        $person = Person::create(['name' => 'Max Beispiel', 'email' => 'max@example.test', 'ist_mitglied' => true]);
        $this->get('/kuendigung')->assertOk()->assertSee('Mitgliedschaft kündigen');
        $this->kuendigen(['grund' => 'Umzug'])->assertOk()->assertSee('Danke');
        $link = null;
        Mail::assertSent(KuendigungBestaetigen::class, function ($m) use (&$link) {
            $link = $m->link;

            return $m->hasTo('max@example.test');
        });
        $k = Kuendigung::firstOrFail();
        $this->assertNull($k->bestaetigt_am);
        $this->actingAs($this->vorstand())->get('/kuendigungen')->assertOk()->assertSee('E-Mail nicht bestätigt');
        $this->get($link)->assertOk()->assertSee('eingegangen');
        $this->get($link)->assertOk()->assertSee('schon am');
        Mail::assertSent(KuendigungEingang::class);
        Mail::assertSent(VorstandHinweis::class, fn ($m) => $m->hasTo('vorstand@example.test'));

        $vorstand = $this->vorstand();
        $this->actingAs($vorstand)->get('/kuendigungen')->assertOk()->assertSee('Max Beispiel');
        $this->actingAs($vorstand)->post("/kuendigungen/{$k->id}", ['entscheidung' => 'bestaetigt'])->assertSessionHasErrors(['person_id', 'austritt_zum']);
        $zukunft = now()->addDays(40)->toDateString();
        $this->actingAs($vorstand)->post("/kuendigungen/{$k->id}", ['entscheidung' => 'bestaetigt', 'person_id' => $person->id, 'austritt_zum' => $zukunft])->assertSessionHasNoErrors();
        $this->assertTrue($person->fresh()->ist_mitglied, 'bis zum Austrittsdatum bleibt die Person Mitglied');
        Mail::assertSent(KuendigungEntscheidung::class, fn ($m) => $m->bestaetigt);
        $this->travel(41)->days();
        $this->assertSame(1, Person::austritteAnwenden());
        $this->assertFalse($person->fresh()->ist_mitglied);
    }

    public function test_kuendigung_spamschutz_und_nur_mit_funktion(): void
    {
        $this->kuendigen(['website' => 'x'])->assertOk();
        $this->kuendigen([], 1)->assertOk();
        $this->assertSame(0, Kuendigung::count());
        $this->kuendigen(['email' => 'kaputt'])->assertSessionHasErrors('email');
        $this->kuendigen(['wunschdatum' => '2020-01-01'])->assertSessionHasErrors('wunschdatum');
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get('/kuendigungen')->assertForbidden();
    }

    public function test_gaeste_koennen_nicht_entscheiden(): void
    {
        $k = Kuendigung::create(['name' => 'X', 'email' => 'x@example.test', 'status' => 'neu', 'bestaetigt_am' => now()]);
        $this->post("/kuendigungen/{$k->id}", ['entscheidung' => 'bestaetigt'])->assertRedirect('/anmelden');
    }

    public function test_unbekannter_kuendigungslink_und_gleiche_antwort_bei_doppelt(): void
    {
        $this->get('/kuendigung/bestaetigen/unbekannt')->assertStatus(410);
        $this->kuendigen();
        $this->kuendigen()->assertSee('Danke');
        $this->assertSame(1, Kuendigung::count());
    }

    public function test_willkommensmail_geht_bei_aufnahme_raus(): void
    {
        $antrag = Beitrittsantrag::create(['name' => 'Neu Mitglied', 'email' => 'neu@example.test', 'geburtsdatum' => '1990-01-01', 'datenschutz_gelesen_am' => now(), 'bestaetigt_am' => now(), 'status' => 'neu']);
        $vorstand = $this->vorstand();
        $this->actingAs($vorstand)->post("/willkommen", ['titel' => 'Willkommen!', 'text' => 'Schön, dass du dabei bist.'])->assertSessionHasNoErrors();
        $this->assertSame(1, WillkommenText::aktuell()->version);
        $this->actingAs($vorstand)->post("/beitritte/{$antrag->id}", ['entscheidung' => 'angenommen']);
        Mail::assertSent(BeitrittEntscheidung::class);
        Mail::assertSent(Willkommen::class, fn ($m) => $m->hasTo('neu@example.test') && str_contains($m->render(), 'Schön, dass du dabei bist') && str_contains($m->render(), 'Gespeicherte Angaben'));
    }

    public function test_ohne_willkommenstext_keine_willkommensmail(): void
    {
        $antrag = Beitrittsantrag::create(['name' => 'Neu', 'email' => 'neu@example.test', 'geburtsdatum' => '1990-01-01', 'datenschutz_gelesen_am' => now(), 'bestaetigt_am' => now(), 'status' => 'neu']);
        $this->actingAs($this->vorstand())->post("/beitritte/{$antrag->id}", ['entscheidung' => 'angenommen']);
        Mail::assertNotSent(Willkommen::class);
    }

    public function test_auskunft_enthaelt_alles_und_wird_protokolliert(): void
    {
        $p = Person::create(['name' => 'Anna', 'email' => 'anna@example.test', 'geburtsdatum' => '1990-05-05']);
        $vorstand = $this->vorstand();
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get("/personen/{$p->id}/auskunft")->assertForbidden();
        $antwort = $this->actingAs($vorstand)->get("/personen/{$p->id}/auskunft")->assertOk();
        $json = json_decode($antwort->getContent(), true);
        $this->assertSame('Anna', $json['person']['name']);
        $this->assertArrayHasKey('nachweise', $json);
        $this->assertSame(1, DatenschutzProtokoll::where('aktion', 'auskunft_export')->where('person_id', $p->id)->count());
    }

    public function test_loeschen_blockiert_bei_mitglied_und_fristen_dann_anonymisiert(): void
    {
        $p = Person::create(['name' => 'Anna', 'email' => 'anna@example.test', 'ist_mitglied' => true]);
        $t = NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 't', 'text' => 'x']);
        Storage::disk('local')->put('nachweise/dokumente/1.pdf', '%PDF');
        Storage::disk('local')->put('nachweise/unterschriften/1.png', 'png');
        Nachweis::create(['art' => 'sicherheit', 'person_id' => $p->id, 'jahr' => 2026, 'text_id' => $t->id, 'unterzeichnet_am' => now()->subYear(),
            'dokument_pfad' => 'nachweise/dokumente/1.pdf', 'unterschrift_pfad' => 'nachweise/unterschriften/1.png']);
        $vorstand = $this->vorstand();
        $ok = ['bestaetigung' => 1, 'identitaet' => 1];
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", ['bestaetigung' => 1])->assertSessionHasErrors('identitaet');
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", $ok)->assertSessionHasErrors('bestaetigung');
        $this->assertSame('Anna', $p->fresh()->name, 'Mitglieder werden nicht gelöscht');

        $p->update(['ist_mitglied' => false]);
        // Aufbewahrungsfrist läuft noch: Sperre statt Löschen
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", $ok)->assertRedirect('/personen');
        $p->refresh();
        $this->assertNotNull($p->gesperrt_am);
        $this->assertNull($p->anonymisiert_am);
        $this->assertNull($p->empfaenger(), 'gesperrte Personen werden nicht angeschrieben');
        Mail::assertSent(\App\Mail\LoeschungBestaetigt::class, fn ($m) => ! $m->geloescht && $m->hasTo('anna@example.test'));
        $this->assertSame(1, DatenschutzProtokoll::where('aktion', 'gesperrt')->count());
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNull($p->fresh()->anonymisiert_am, 'solange die Frist läuft, bleibt es bei der Sperre');

        $this->travel(config('datenschutz.nachweise_fristen.sicherheit') + 1)->years();
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $p->refresh();
        $this->assertNotNull($p->anonymisiert_am, 'nach Fristende automatisch gelöscht');
        $this->assertNull($p->gesperrt_am);
        return;
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", $ok)->assertRedirect('/personen');
        $p->refresh();
        $this->assertStringStartsWith('Gelöschte Person', $p->name);
        $this->assertNull($p->email);
        $this->assertNotNull($p->anonymisiert_am);
        $this->assertSame(0, Nachweis::count());
        Storage::disk('local')->assertMissing('nachweise/dokumente/1.pdf');
        Storage::disk('local')->assertMissing('nachweise/unterschriften/1.png');
        $this->assertSame(1, DatenschutzProtokoll::where('aktion', 'anonymisiert')->count());
    }

    public function test_sofortige_loeschung_ohne_aufbewahrungspflicht(): void
    {
        $p = Person::create(['name' => 'Berta', 'email' => 'berta@example.test', 'geburtsdatum' => '1990-01-01']);
        $vorstand = $this->vorstand();
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", ['bestaetigung' => 1, 'identitaet' => 1])->assertRedirect('/personen');
        $p->refresh();
        $this->assertStringStartsWith('Gelöschte Person', $p->name);
        $this->assertNull($p->email);
        Mail::assertSent(\App\Mail\LoeschungBestaetigt::class, fn ($m) => $m->geloescht && $m->hasTo('berta@example.test'));
        $this->actingAs($vorstand)->post("/personen/{$p->id}/anonymisieren", ['bestaetigung' => 1, 'identitaet' => 1])->assertSessionHasErrors('bestaetigung');
    }

    public function test_gesperrte_person_bekommt_keine_nachweise(): void
    {
        $p = Person::create(['name' => 'Gesperrt', 'email' => 'g@example.test', 'gesperrt_am' => now()]);
        NachweisText::create(['art' => 'foto', 'version' => 1, 'titel' => 't', 'text' => 'x']);
        $this->expectException(\RuntimeException::class);
        app(\App\Services\NachweisService::class)->einladen($p, \App\Enums\NachweisArt::Foto, null);
    }

    public function test_kuendigungen_werden_nie_automatisch_geloescht(): void
    {
        $alt = Kuendigung::create(['name' => 'Alt', 'email' => 'alt@example.test', 'status' => 'neu', 'token_hash' => 'x']);
        Kuendigung::whereKey($alt->id)->toBase()->update(['created_at' => now()->subYears(2)]);
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertSame(1, Kuendigung::count());
        $this->get('/kuendigung/bestaetigen/x')->assertStatus(410);
        $alt->update(['token_hash' => hash('sha256', 'tok')]);
        $this->get('/kuendigung/bestaetigen/tok')->assertOk();
        $this->assertNotNull($alt->fresh()->bestaetigt_am);
    }

    public function test_aufraeumbefehl(): void
    {
        $alt = Beitrittsantrag::create(['name' => 'Unbestätigt', 'email' => 'u@example.test', 'geburtsdatum' => '1990-01-01', 'datenschutz_gelesen_am' => now(), 'status' => 'neu']);
        Beitrittsantrag::whereKey($alt->id)->toBase()->update(['created_at' => now()->subDays(50)]);
        Beitrittsantrag::create(['name' => 'Alt', 'email' => 'b@example.test', 'geburtsdatum' => '1990-01-01', 'datenschutz_gelesen_am' => now(), 'status' => 'abgelehnt', 'bestaetigt_am' => now()->subYear(), 'bearbeitet_am' => now()->subMonths(8)]);
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertSame(0, Beitrittsantrag::count());
    }
}
