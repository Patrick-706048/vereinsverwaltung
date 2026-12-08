<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Beleg;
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

class ProjektleitungTest extends TestCase
{
    use RefreshDatabase;

    private User $leitung;
    private Projekt $eigenes;
    private Projekt $fremdes;
    private Person $dabei;
    private Person $anderswo;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        $this->leitung = User::factory()->mitZweiFaktor()->create(['funktionen' => []]);
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $this->eigenes = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Eigenes', 'termin' => now()->addDays(30), 'leitung_user_id' => $this->leitung->id]);
        $this->fremdes = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Fremdes', 'termin' => now()->addDays(60)]);
        $this->dabei = Person::create(['name' => 'Dora Dabei', 'mitwirkung' => true]);
        $this->anderswo = Person::create(['name' => 'Anton Anderswo', 'mitwirkung' => true]);
        $this->eigenes->beteiligte()->attach($this->dabei);
        $this->fremdes->beteiligte()->attach($this->anderswo);
        foreach (['sicherheit', 'foto'] as $art) {
            NachweisText::create(['art' => $art, 'version' => 1, 'titel' => $art, 'text' => 'Beispieltext']);
        }
        $this->actingAs($this->leitung);
    }

    public function test_pflegt_nur_das_eigene_projekt(): void
    {
        $this->get("/projekte/{$this->eigenes->id}")->assertOk()->assertSee('Termin verschieben')->assertSee('Nachweise der Beteiligten')->assertDontSee('name="leitung_user_id"', false);
        $this->get("/projekte/{$this->fremdes->id}")->assertOk()->assertDontSee('Termin verschieben')->assertDontSee('Nachweise der Beteiligten');

        foreach ([[$this->eigenes, 302], [$this->fremdes, 403]] as [$p, $code]) {
            $this->patch("/projekte/{$p->id}/termin", ['termin' => now()->addDays(40)->toDateString()])->assertStatus($code);
            $this->patch("/projekte/{$p->id}/details", ['beschreibung' => 'x'])->assertStatus($code);
            $this->post("/projekte/{$p->id}/bereiche", ['name' => 'Neu'])->assertStatus($code);
            $this->post("/projekte/{$p->id}/beteiligte", ['person_id' => $this->dabei->id])->assertStatus($code);
            $this->post("/projekte/{$p->id}/nachweise/senden", ['art' => 'foto'])->assertStatus($code);
            $bereich = $p->bereiche()->create(['name' => 'B']);
            $this->patch(route('bereiche.verantwortlich', $bereich), ['verantwortlich_user_id' => $this->leitung->id])->assertStatus($code);
            $this->post(route('aufgaben.anlegen', $bereich), ['titel' => 'A'])->assertStatus($code);
            $aufgabe = $bereich->aufgaben()->create(['titel' => 'B']);
            $this->patch(route('aufgaben.erledigt', $aufgabe))->assertStatus($code);
        }
        $this->delete("/projekte/{$this->fremdes->id}/beteiligte/{$this->anderswo->id}")->assertForbidden();
        $this->patch("/projekte/{$this->fremdes->id}/beteiligte/{$this->anderswo->id}", [])->assertForbidden();
    }

    public function test_keine_allgemeinen_rechte(): void
    {
        $this->patch("/projekte/{$this->eigenes->id}/leitung", ['leitung_user_id' => null])->assertForbidden();
        foreach (['/projekte/neu', '/nachweise', '/nachweise/texte', '/personen', '/nutzer', '/belege/export'] as $seite) {
            $this->get($seite)->assertForbidden();
        }
    }

    public function test_nur_projekte_verwalten_bestimmt_die_leitung(): void
    {
        $vorstand = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::ProjekteVerwalten->value]]);
        $gesperrt = User::factory()->create(['aktiv' => false]);
        $this->actingAs($vorstand)->patch("/projekte/{$this->fremdes->id}/leitung", ['leitung_user_id' => $gesperrt->id])->assertSessionHasErrors('leitung_user_id');
        $this->patch("/projekte/{$this->fremdes->id}/leitung", ['leitung_user_id' => $this->leitung->id])->assertRedirect();
        $this->assertTrue($this->leitung->leitet($this->fremdes->id));
    }

    public function test_vor_ort_nur_fuer_beteiligte_des_eigenen_projekts(): void
    {
        $anlegen = fn ($person, $projekt, $art) => $this->post('/nachweise/vor-ort', ['person_id' => $person->id, 'projekt_id' => $projekt?->id, 'art' => $art]);
        $anlegen($this->anderswo, $this->eigenes, 'sicherheit')->assertForbidden();
        $anlegen($this->anderswo, $this->fremdes, 'foto')->assertForbidden();
        $anlegen($this->dabei, $this->fremdes, 'foto')->assertForbidden();
        $anlegen($this->dabei, null, 'sicherheit')->assertForbidden();
        foreach (['sicherheit', 'foto'] as $art) {
            $anlegen($this->dabei, $this->eigenes, $art)->assertRedirect();
            $n = Nachweis::where('art', $art)->where('person_id', $this->dabei->id)->firstOrFail();
            $this->get(route('vorort.formular', $n))->assertOk();
        }
    }

    public function test_dokumente_anderer_projekte_bleiben_verschlossen(): void
    {
        $text = NachweisText::where('art', 'foto')->first();
        Storage::disk('local')->put('d.pdf', 'x');
        $neu = fn ($person, $projekt) => Nachweis::create(['art' => 'foto', 'person_id' => $person->id, 'projekt_id' => $projekt->id, 'text_id' => $text->id, 'dokument_pfad' => 'd.pdf']);
        $this->get(route('nachweise.dokument', $neu($this->dabei, $this->eigenes)))->assertOk();
        // dieselbe Person, aber eine Erklärung zu einem anderen Projekt
        $this->get(route('nachweise.dokument', $neu($this->dabei, $this->fremdes)))->assertForbidden();
        $this->get(route('nachweise.dokument', $neu($this->anderswo, $this->fremdes)))->assertForbidden();
    }

    public function test_belege_sehen_aber_nicht_bezahlen(): void
    {
        $andere = User::factory()->create();
        $neu = fn ($projekt, $titel) => Beleg::create(['titel' => $titel, 'betrag_cent' => 100, 'rechnungsdatum' => now(), 'status' => 'unbezahlt', 'projekt_id' => $projekt?->id,
            'eingereicht_von_user_id' => $andere->id, 'datei_pfad' => 'b.pdf', 'datei_name' => 'b.pdf', 'datei_mime' => 'application/pdf', 'datei_sha256' => str_repeat('a', 64)]);
        $mein = $neu($this->eigenes, 'Kulissenholz');
        $fremd = $neu($this->fremdes, 'Fremdrechnung');
        $ohne = $neu(null, 'Vereinsrechnung');

        $this->get('/belege')->assertOk()->assertSee('Kulissenholz')->assertDontSee('Fremdrechnung')->assertDontSee('Vereinsrechnung');
        $this->get('/belege?status=unbezahlt')->assertDontSee('Fremdrechnung');
        $this->get("/belege/{$mein->id}")->assertOk()->assertDontSee('Status ändern');
        $this->get("/belege/{$fremd->id}")->assertForbidden();
        $this->get("/belege/{$ohne->id}")->assertForbidden();
        foreach (['privat_gezahlt', 'vom_verein_bezahlt', 'erstattet'] as $aktion) {
            $this->patch("/belege/{$mein->id}/status", ['aktion' => $aktion])->assertForbidden();
        }
        $this->post("/belege/{$mein->id}/storno", ['grund' => 'x'])->assertForbidden();
        $this->get('/belege/neu')->assertOk()->assertSee('Eigenes')->assertDontSee('Fremdes');
        $this->post('/belege', ['projekt_id' => $this->fremdes->id])->assertForbidden();
        $this->post('/belege', [])->assertForbidden();
        $this->post('/belege', ['projekt_id' => $this->eigenes->id])->assertSessionHasErrors('datei');
    }

    public function test_rechte_enden_mit_der_leitung(): void
    {
        $this->eigenes->update(['leitung_user_id' => null]);
        $this->patch("/projekte/{$this->eigenes->id}/details", ['beschreibung' => 'x'])->assertForbidden();
        $this->get('/belege')->assertForbidden();
    }
}
