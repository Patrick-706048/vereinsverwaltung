<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Beitrittsantrag;
use App\Models\Beleg;
use App\Models\Kuendigung;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartseiteTest extends TestCase
{
    use RefreshDatabase;

    private function nutzer(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['name' => 'Anna Beispiel', 'funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    private function projekt(string $name, string $termin): Projekt
    {
        $reihe = Projektreihe::firstOrCreate(['name' => 'Theater']);

        return Projekt::create(['projektreihe_id' => $reihe->id, 'name' => $name, 'termin' => $termin]);
    }

    public function test_ohne_projekt_freundlicher_hinweis(): void
    {
        $this->actingAs($this->nutzer())->get('/start')->assertOk()->assertSee('Guten')->assertSee('noch kein Projekt');
    }

    public function test_zeigt_das_naechste_anstehende_projekt_und_den_stand(): void
    {
        $this->projekt('Altes Stück', now()->subYear()->toDateString());
        $fern = $this->projekt('Fernes Stück', now()->addDays(200)->toDateString());
        $nah = $this->projekt('Nahes Stück', now()->addDays(30)->toDateString());
        $b = Bereich::create(['projekt_id' => $nah->id, 'name' => 'Technik']);
        Aufgabe::create(['bereich_id' => $b->id, 'titel' => 'Fertige Sache', 'tage_vor_termin' => 20, 'erledigt_am' => now()]);
        Aufgabe::create(['bereich_id' => $b->id, 'titel' => 'Überfällige Sache', 'tage_vor_termin' => 40]);
        $r = $this->actingAs($this->nutzer())->get('/start')->assertOk();
        $r->assertSee('Nahes Stück')->assertSee('1 von 2 Aufgaben erledigt')->assertSee('1 überfällig')->assertSee('ohne Verantwortliche');
        $this->actingAs($this->nutzer())->get('/start?projekt='.$fern->id)->assertOk()->assertSee('Fernes Stück');
    }

    public function test_meine_aufgaben_nur_aus_eigenen_bereichen(): void
    {
        $ich = $this->nutzer(Funktion::AufgabenBearbeiten);
        $andere = $this->nutzer();
        $p = $this->projekt('Stück', now()->addDays(60)->toDateString());
        $mein = Bereich::create(['projekt_id' => $p->id, 'name' => 'Mein Bereich', 'verantwortlich_user_id' => $ich->id]);
        $fremd = Bereich::create(['projekt_id' => $p->id, 'name' => 'Fremder Bereich', 'verantwortlich_user_id' => $andere->id]);
        Aufgabe::create(['bereich_id' => $mein->id, 'titel' => 'Meine Aufgabe', 'tage_vor_termin' => 10]);
        Aufgabe::create(['bereich_id' => $mein->id, 'titel' => 'Meine erledigte', 'tage_vor_termin' => 10, 'erledigt_am' => now()]);
        Aufgabe::create(['bereich_id' => $fremd->id, 'titel' => 'Fremde Aufgabe', 'tage_vor_termin' => 10]);
        $seite = $this->actingAs($ich)->get('/start')->assertOk();
        $seite->assertSee('1 offen');
        $html = $seite->getContent();
        $this->assertStringContainsString('Meine Aufgabe', explode('Als Nächstes im Projekt', $html)[0]);
        $this->assertStringNotContainsString('Meine erledigte', explode('Als Nächstes im Projekt', $html)[0]);
        $this->assertStringNotContainsString('Fremde Aufgabe', explode('Als Nächstes im Projekt', $html)[0]);
    }

    public function test_aktionen_richten_sich_nach_den_funktionen(): void
    {
        Beitrittsantrag::create(['name' => 'Neu', 'email' => 'n@example.test', 'geburtsdatum' => '1990-01-01', 'datenschutz_gelesen_am' => now(), 'bestaetigt_am' => now(), 'status' => 'neu']);
        Kuendigung::create(['name' => 'K', 'email' => 'k@example.test', 'status' => 'neu']);
        $u = User::factory()->create();
        Beleg::create(['titel' => 'Offen', 'betrag_cent' => 5000, 'rechnungsdatum' => now(), 'status' => 'privat_gezahlt', 'eingereicht_von_user_id' => $u->id,
            'datei_pfad' => 'x', 'datei_name' => 'x', 'datei_mime' => 'x', 'datei_sha256' => str_repeat('a', 64)]);

        $nichts = $this->actingAs($this->nutzer())->get('/start')->assertOk();
        $nichts->assertSee('keine weiteren Funktionen')->assertDontSee('Beitrittsanträge zur Entscheidung')->assertDontSee('Auslagen zu erstatten');

        $mitglieder = $this->actingAs($this->nutzer(Funktion::MitgliederVerwalten))->get('/start')->assertOk();
        $mitglieder->assertSee('Beitrittsanträge zur Entscheidung')->assertSee('Kündigungen zur Bearbeitung')->assertSee('ohne bestätigte E-Mail')->assertDontSee('Auslagen zu erstatten');

        $kasse = $this->actingAs($this->nutzer(Funktion::BelegeErstatten))->get('/start')->assertOk();
        $kasse->assertSee('Auslagen zu erstatten')->assertSee('50,00')->assertDontSee('Beitrittsanträge zur Entscheidung');

        $alles = $this->actingAs($this->nutzer(...Funktion::cases()))->get('/start')->assertOk();
        $alles->assertSee('Zugänge')->assertSee('Protokolle')->assertSee('Nachweise')->assertSee('Projekte');
    }

    public function test_nachweisstand_im_projekt(): void
    {
        $p = $this->projekt('Stück', now()->addDays(60)->toDateString());
        $a = Person::create(['name' => 'A', 'email' => 'a@example.test']);
        $p->beteiligte()->attach($a);
        $this->actingAs($this->nutzer(Funktion::NachweiseSenden))->get('/start')->assertOk()->assertSee('SICHERHEITSUNTERWEISUNG')->assertSee('0')->assertSee('von 1');
    }
}
