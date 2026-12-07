<?php

namespace Tests\Feature;

use App\Models\Aufgabe;
use App\Models\Bereich;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeschriftungTest extends TestCase
{
    use RefreshDatabase;

    public function test_aufgaben_haben_beschriftete_knoepfe_und_klare_meldungen(): void
    {
        $u = User::factory()->mitZweiFaktor()->create(['funktionen' => ['aufgaben_bearbeiten', 'mitglieder_verwalten', 'protokolle_verwalten']]);
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $p = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addDays(60)]);
        $b = Bereich::create(['projekt_id' => $p->id, 'name' => 'Bühne', 'verantwortlich_user_id' => $u->id]);
        Aufgabe::create(['bereich_id' => $b->id, 'titel' => 'Kulissen bauen', 'tage_vor_termin' => 20]);
        Bereich::create(['projekt_id' => $p->id, 'name' => 'Kostüm']);
        $s = $this->actingAs($u)->get('/start')->assertOk();
        $s->assertSee('>Erledigt</button>', false)->assertDontSee('☐')->assertSee('1 Bereich ohne Verantwortliche')->assertSee('Noch kein Protokoll hochgeladen');
        $this->get('/start')->assertDontSee('Bereich(e)');
        $this->post('/personen', ['name' => 'Lena Probe', 'email' => 'lena@example.test'])->assertRedirect()->assertSessionHas('hinweis');
        $this->get('/personen/'.Person::first()->id)->assertSee('Person bearbeiten')->assertSee('wurde angelegt');
        $this->get('/personen')->assertSee('nicht ankreuzen bei Gästen', false);
    }

    public function test_doppelte_antraege_und_rueckfragen_vor_mailversand(): void
    {
        $u = User::factory()->mitZweiFaktor()->create(['funktionen' => ['mitglieder_verwalten', 'projekte_verwalten', 'nachweise_senden']]);
        $a = ['geburtsdatum' => '1960-01-01', 'datenschutz_gelesen_am' => now(), 'bestaetigt_am' => now(), 'status' => 'neu'];
        \App\Models\Beitrittsantrag::create($a + ['name' => 'Dieter Neu', 'email' => 'd1@example.test']);
        \App\Models\Beitrittsantrag::create($a + ['name' => 'Dieter Neu', 'email' => 'd2@example.test']);
        Person::create(['name' => 'Bekannt Person', 'email' => 'd1@example.test']);
        $r = $this->actingAs($u)->get('/beitritte')->assertOk();
        $r->assertSee('Es liegen 2 Anträge mit gleichem Namen', false)->assertSee('Es gibt schon eine Person mit dieser E-Mail: Bekannt Person', false)->assertSee('onsubmit="return confirm(', false)->assertSee('d2@example.test');
        $reihe = Projektreihe::create(['name' => 'T']);
        $p = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addDays(60)]);
        $this->get("/projekte/{$p->id}")->assertOk()->assertSee('jetzt per E-Mail an alle Beteiligten senden', false);
    }

    public function test_kuendigung_erklaert_abweichendes_datum(): void
    {
        $u = User::factory()->mitZweiFaktor()->create(['funktionen' => ['mitglieder_verwalten']]);
        \App\Models\Kuendigung::create(['name' => 'E', 'email' => 'e@example.test', 'status' => 'neu', 'bestaetigt_am' => now(), 'wunschdatum' => now()->addMonths(5)->startOfMonth()->addDays(5)]);
        $this->actingAs($u)->get('/kuendigungen')->assertOk()->assertSee('Welche Person kündigt?')->assertSee('Austritt zum')->assertSee('Gewünscht war der');
    }
}
