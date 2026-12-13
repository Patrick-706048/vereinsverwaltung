<?php

namespace Tests\Feature;

use App\Mail\KuendigungEingang;
use App\Models\Kuendigung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OeffentlicheSeitenTest extends TestCase
{
    use RefreshDatabase;

    private function zeit(): string
    {
        return Crypt::encryptString((string) (now()->timestamp - 10));
    }

    public function test_fehlermeldungen_sind_deutsch_und_stehen_am_feld(): void
    {
        $r = $this->from('/beitritt')->followingRedirects()->post('/beitritt', ['zeit' => $this->zeit(), 'name' => 'A', 'email' => 'ohne-at', 'geburtsdatum' => now()->addDay()->toDateString(), 'website' => '']);
        $r->assertSee('Bitte gib bei „E-Mail“ eine gültige E-Mail-Adresse ein', false)->assertDontSee('validation.', false);
        $r->assertSee('Mitglied werden kann man ab 7 Jahren', false)->assertSee('Bitte bestätige, dass du die Datenschutzhinweise gelesen hast', false);
        $this->assertStringContainsString('novalidate', $this->get('/beitritt')->getContent());
        $k = $this->from('/kuendigung')->followingRedirects()->post('/kuendigung', ['zeit' => $this->zeit(), 'name' => 'A', 'email' => 'a@example.test', 'wunschdatum' => '2020-01-01', 'website' => '']);
        $k->assertSee('Das Wunschdatum darf nicht in der Vergangenheit liegen', false)->assertDontSee('validation.', false);
    }

    public function test_haeckchen_bleibt_nach_fehler_erhalten(): void
    {
        $r = $this->from('/beitritt')->followingRedirects()->post('/beitritt', ['zeit' => $this->zeit(), 'name' => 'A', 'email' => 'kaputt', 'geburtsdatum' => '1990-01-01', 'datenschutz' => 1, 'website' => '']);
        $this->assertMatchesRegularExpression('/name="datenschutz" value="1"\s+checked/', $r->getContent());
    }

    public function test_eingangsmail_der_kuendigung_nennt_das_voraussichtliche_datum(): void
    {
        Mail::fake();
        $k = Kuendigung::create(['name' => 'Dieter', 'email' => 'd@example.test', 'status' => 'neu', 'token_hash' => hash('sha256', 'tok')]);
        $this->get('/kuendigung/bestaetigen/tok')->assertOk()->assertSee('frühestens zum')->assertSee($k->fresh()->vorschlagAustritt()->format('d.m.Y'));
        Mail::assertSent(KuendigungEingang::class, fn ($m) => str_contains($m->render(), $k->fresh()->vorschlagAustritt()->format('d.m.Y')) && str_contains($m->render(), 'Vorstand bestätigt'));
    }

    public function test_fusszeile_mit_kontakt_und_links(): void
    {
        config(['app.verein_kontakt' => 'info@verein.example', 'app.verein_impressum_url' => 'https://verein.example/impressum/', 'app.beitritt_datenschutz_url' => 'https://verein.example/datenschutz/']);
        $this->get('/beitritt')->assertOk()->assertSee('Kontakt: info@verein.example')->assertSee('Impressum')->assertSee('Datenschutz');
    }

    public function test_freundliche_fehlerseiten(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()->assertSee('Seite nicht gefunden')->assertSee('Zur Startseite');
    }

    public function test_vor_ort_funktion_sieht_nachweise_ohne_senden_zu_duerfen(): void
    {
        $reihe = \App\Models\Projektreihe::create(['name' => 'Theater']);
        $projekt = \App\Models\Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addDays(60)]);
        $projekt->beteiligte()->attach(\App\Models\Person::create(['name' => 'Gast Person']));
        $beisitz = \App\Models\User::factory()->mitZweiFaktor()->create(['funktionen' => ['aufgaben_bearbeiten', 'belege_erfassen', 'vor_ort_unterschreiben']]);
        $this->actingAs($beisitz)->get("/projekte/{$projekt->id}")->assertOk()->assertSee('Nachweise der Beteiligten')->assertSee('Vor Ort')->assertDontSee('Fotoerlaubnis senden', false)->assertDontSee('Foto- und Videoerlaubnis senden');
        $this->actingAs($beisitz)->get('/nachweise?jahr='.$projekt->nachweisJahr())->assertOk()->assertSee('Gast Person')->assertDontSee('Texte bearbeiten');
        $this->actingAs($beisitz)->get('/nachweise/texte')->assertForbidden();
        $this->actingAs($beisitz)->get('/start')->assertOk()->assertSee('Noch zu unterschreiben')->assertSee('Gast Person');
    }

    public function test_beleg_formular_behaelt_zahlungsart_und_zeigt_meldungen_am_feld(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $u = \App\Models\User::factory()->mitZweiFaktor()->create(['funktionen' => ['belege_erfassen']]);
        $r = $this->actingAs($u)->from('/belege/neu')->followingRedirects()->post('/belege', ['datei' => [\Illuminate\Http\UploadedFile::fake()->image('quittung.jpg')], 'status' => 'privat_gezahlt', 'titel' => 'Farbe', 'betrag' => '23,40']);
        $r->assertSee('Bitte trage das Rechnungsdatum ein.', false)->assertSee('Bitte wähle die Datei noch einmal aus', false);
        $this->assertMatchesRegularExpression('/value="privat_gezahlt"\s+selected/', $r->getContent());
        $this->assertStringContainsString('value="Farbe"', $r->getContent());
    }

    public function test_verlauf_in_alltagssprache(): void
    {
        $u = \App\Models\User::factory()->mitZweiFaktor()->create(['funktionen' => ['belege_erfassen', 'belege_erstatten']]);
        $b = \App\Models\Beleg::create(['titel' => 'X', 'betrag_cent' => 100, 'rechnungsdatum' => now(), 'status' => 'privat_gezahlt', 'eingereicht_von_user_id' => $u->id, 'datei_pfad' => 'x', 'datei_name' => 'x', 'datei_mime' => 'x', 'datei_sha256' => str_repeat('a', 64)]);
        $b->protokoll()->create(['user_id' => $u->id, 'aktion' => 'status', 'details' => ['von' => 'unbezahlt', 'nach' => 'privat_gezahlt']]);
        $this->actingAs($u)->get("/belege/{$b->id}")->assertOk()->assertSee('Status geändert von „unbezahlt“ auf „privat gezahlt“')->assertDontSee('privat_gezahlt', false);
    }
}
