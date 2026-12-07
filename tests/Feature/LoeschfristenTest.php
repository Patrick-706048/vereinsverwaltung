<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Mail\WartungsBericht;
use App\Models\Beleg;
use App\Models\DatenschutzProtokoll;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoeschfristenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
    }

    private function nachweis(Person $p, string $art, $unterschrieben, ?string $widerruf = null): Nachweis
    {
        $t = NachweisText::firstOrCreate(['art' => $art, 'version' => 1], ['titel' => 't', 'text' => 'x']);
        Storage::disk('local')->put("nachweise/dokumente/{$art}-{$p->id}.pdf", '%PDF');

        return Nachweis::create(['art' => $art, 'person_id' => $p->id, 'jahr' => 2026, 'text_id' => $t->id, 'unterzeichnet_am' => $unterschrieben,
            'dokument_pfad' => "nachweise/dokumente/{$art}-{$p->id}.pdf", 'widerrufen_am' => $widerruf]);
    }

    public function test_fristen_je_art(): void
    {
        $p = Person::create(['name' => 'A']);
        $s = $this->nachweis($p, 'sicherheit', '2026-01-10');
        $f = $this->nachweis($p, 'foto', '2026-01-10');
        $w = $this->nachweis($p, 'foto', '2026-01-10', '2026-06-01');
        $this->assertSame('2036-01-10', $s->aufbewahrungBis()->toDateString(), 'Sicherheitsunterweisung wie Foto: 10 Jahre');
        $this->assertSame('2036-01-10', $f->aufbewahrungBis()->toDateString());
        $this->assertSame('2029-06-01', $w->aufbewahrungBis()->toDateString());
    }

    public function test_abgelaufene_nachweise_werden_samt_dateien_geloescht(): void
    {
        $p = Person::create(['name' => 'A', 'ist_mitglied' => true]);
        $alt = $this->nachweis($p, 'hygiene', now()->subYears(4));
        $neu = $this->nachweis($p, 'sicherheit', now()->subYears(4));
        $foto = $this->nachweis($p, 'foto', now()->subYears(4));
        $this->artisan('datenschutz:aufraeumen --trocken')->assertSuccessful();
        $this->assertSame(3, Nachweis::count(), 'Probelauf ändert nichts');
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNull(Nachweis::find($alt->id));
        $this->assertNotNull(Nachweis::find($neu->id));
        $this->assertNotNull(Nachweis::find($foto->id), 'Foto-Einwilligung bleibt 10 Jahre');
        Storage::disk('local')->assertMissing($alt->dokument_pfad);
        Storage::disk('local')->assertExists($neu->dokument_pfad);
    }

    public function test_inaktive_personen_werden_automatisch_anonymisiert_aber_nicht_vorher(): void
    {
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $altesProjekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Alt', 'termin' => now()->subYears(5)]);
        $neuesProjekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Neu', 'termin' => now()->subMonths(6)]);
        $inaktiv = Person::create(['name' => 'Inaktiv Person', 'email' => 'i@example.test']);
        $inaktiv->projekte()->attach($altesProjekt);
        $aktiv = Person::create(['name' => 'Aktiv Person', 'email' => 'a@example.test']);
        $aktiv->projekte()->attach($neuesProjekt);
        $mitglied = Person::create(['name' => 'Mitglied', 'ist_mitglied' => true]);
        $mitglied->projekte()->attach($altesProjekt);
        Person::whereKey([$inaktiv->id, $aktiv->id, $mitglied->id])->toBase()->update(['created_at' => now()->subYears(6)]);
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNotNull($inaktiv->fresh()->anonymisiert_am);
        $this->assertNull($aktiv->fresh()->anonymisiert_am);
        $this->assertNull($mitglied->fresh()->anonymisiert_am);
        $this->assertSame(1, DatenschutzProtokoll::where('aktion', 'auto_anonymisiert')->count());
        $this->assertSame(1, DatenschutzProtokoll::where('aktion', 'wartung')->count());
    }

    public function test_person_mit_foto_nachweis_wird_nicht_anonymisiert(): void
    {
        $p = Person::create(['name' => 'Mit Foto']);
        Person::whereKey($p->id)->toBase()->update(['created_at' => now()->subYears(6)]);
        $this->nachweis($p, 'foto', now()->subYears(5));
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNull($p->fresh()->anonymisiert_am);
    }

    public function test_belege_werden_nur_gemeldet_solange_die_automatik_aus_ist(): void
    {
        $u = User::factory()->create();
        Storage::disk('local')->put('belege/alt.pdf', '%PDF');
        $b = Beleg::create(['titel' => 'Alt', 'betrag_cent' => 100, 'rechnungsdatum' => now()->subYears(10), 'status' => 'erstattet', 'eingereicht_von_user_id' => $u->id,
            'datei_pfad' => 'belege/alt.pdf', 'datei_name' => 'alt.pdf', 'datei_mime' => 'application/pdf', 'datei_sha256' => str_repeat('a', 64)]);
        $this->artisan('datenschutz:aufraeumen')->expectsOutputToContain('nur gemeldet): 1')->assertSuccessful();
        $this->assertNotNull(Beleg::find($b->id));
        config(['datenschutz.belege_automatisch_loeschen' => true]);
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        $this->assertNull(Beleg::find($b->id));
        Storage::disk('local')->assertMissing('belege/alt.pdf');
    }

    public function test_bericht_an_vorstand_ohne_namen(): void
    {
        config(['datenschutz.vorstand_benachrichtigung' => 'vorstand@example.test']);
        $p = Person::create(['name' => 'Geheimer Name']);
        Person::whereKey($p->id)->toBase()->update(['created_at' => now()->subYears(6)]);
        $this->artisan('datenschutz:aufraeumen')->assertSuccessful();
        Mail::assertSent(WartungsBericht::class, fn ($m) => $m->hasTo('vorstand@example.test') && ! str_contains($m->render(), 'Geheimer Name') && str_contains($m->render(), 'Personen anonymisiert: 1'));
    }

    public function test_uebersichtsseite(): void
    {
        $u = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::MitgliederVerwalten->value]]);
        $this->actingAs($u)->get('/datenschutz')->assertOk()->assertSee('Löschkonzept')->assertSee('3 Jahre nach Unterschrift')->assertSee('10 Jahre nach Unterschrift');
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get('/datenschutz')->assertForbidden();
    }
}
