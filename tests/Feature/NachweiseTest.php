<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Enums\NachweisArt;
use App\Mail\NachweisBestaetigung;
use App\Mail\NachweisEinladung;
use App\Mail\NachweisKopie;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use App\Services\NachweisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NachweiseTest extends TestCase
{
    use RefreshDatabase;

    private Projekt $projekt;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $this->projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addMonths(3)]);
        foreach (NachweisArt::cases() as $a) {
            NachweisText::create(['art' => $a->value, 'version' => 1, 'titel' => 'Titel '.$a->value, 'text' => 'Text '.$a->value]);
        }
    }

    private function png(bool $mitStrich = true): string
    {
        $b = imagecreatetruecolor(300, 120);
        imagesavealpha($b, true);
        imagealphablending($b, false);
        imagefill($b, 0, 0, imagecolorallocatealpha($b, 0, 0, 0, 127));
        if ($mitStrich) {
            imagesetthickness($b, 4);
            imageline($b, 10, 100, 280, 20, imagecolorallocatealpha($b, 255, 255, 255, 0));
        }
        ob_start();
        imagepng($b);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    private function person(array $a = []): Person
    {
        $p = Person::create($a + ['name' => 'Anna Test', 'email' => 'anna@example.test']);
        $this->projekt->beteiligte()->attach($p);

        return $p;
    }

    private function token(Mail|string $unused = ''): string
    {
        $token = null;
        Mail::assertSent(NachweisEinladung::class, function (NachweisEinladung $m) use (&$token) {
            $r = new \ReflectionProperty($m, 'token');
            $token = $r->getValue($m);

            return true;
        });

        return $token;
    }

    private function verwalter(Funktion ...$f): User
    {
        return User::factory()->mitZweiFaktor()->create(['funktionen' => array_map(fn ($x) => $x->value, $f)]);
    }

    public function test_einladung_link_unterschrift_und_kopie_beim_foto(): void
    {
        $p = $this->person();
        $this->assertSame('gesendet', app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt));
        $token = $this->token();
        $this->get("/u/{$token}")->assertOk()->assertSee('Text foto');
        $this->post("/u/{$token}", ['name' => 'Anna Test', 'gelesen' => 1, 'unterschrift' => $this->png(), 'oeffentlich' => 1])->assertOk()->assertSee('Danke');
        $n = Nachweis::first();
        $this->assertSame('unterschrieben', $n->status());
        $this->assertTrue($n->zustimmung_oeffentlich);
        Storage::disk('local')->assertExists($n->dokument_pfad);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($n->dokument_pfad));
        Mail::assertSent(NachweisKopie::class, fn ($m) => $m->hasTo('anna@example.test'));
        Mail::assertNotSent(NachweisBestaetigung::class);
    }

    public function test_sicherheit_schickt_nur_bestaetigung(): void
    {
        $p = $this->person();
        app(NachweisService::class)->einladen($p, NachweisArt::Sicherheit, $this->projekt);
        $this->post('/u/'.$this->token(), ['name' => 'Anna', 'gelesen' => 1, 'unterschrift' => $this->png()])->assertOk();
        Mail::assertSent(NachweisBestaetigung::class);
        Mail::assertNotSent(NachweisKopie::class);
        $this->assertSame($this->projekt->nachweisJahr(), Nachweis::first()->jahr);
    }

    public function test_link_funktioniert_nur_einmal(): void
    {
        $this->person();
        app(NachweisService::class)->einladen(Person::first(), NachweisArt::Hygiene, $this->projekt);
        $token = $this->token();
        $daten = ['name' => 'Anna', 'gelesen' => 1, 'unterschrift' => $this->png()];
        $this->post("/u/{$token}", $daten)->assertOk();
        $this->get("/u/{$token}")->assertStatus(410);
        $this->post("/u/{$token}", $daten)->assertStatus(410);
        $this->assertSame(1, Nachweis::whereNotNull('unterzeichnet_am')->count());
    }

    public function test_leere_oder_manipulierte_unterschrift_wird_abgelehnt(): void
    {
        $this->person();
        app(NachweisService::class)->einladen(Person::first(), NachweisArt::Foto, $this->projekt);
        $token = $this->token();
        $basis = ['name' => 'Anna', 'gelesen' => 1];
        $this->post("/u/{$token}", $basis + ['unterschrift' => $this->png(false)])->assertSessionHasErrors('unterschrift');
        $this->post("/u/{$token}", $basis + ['unterschrift' => 'data:image/png;base64,AAAA'])->assertSessionHasErrors('unterschrift');
        $this->post("/u/{$token}", $basis + ['unterschrift' => 'data:text/html;base64,PHNjcmlwdD4='])->assertSessionHasErrors('unterschrift');
        $this->post("/u/{$token}", ['name' => 'Anna', 'unterschrift' => $this->png()])->assertSessionHasErrors('gelesen');
        $this->assertNull(Nachweis::first()->unterzeichnet_am);
    }

    public function test_unbekannter_token(): void
    {
        $this->get('/u/gibt-es-nicht')->assertStatus(410);
    }

    public function test_abgelaufener_link(): void
    {
        $this->person();
        app(NachweisService::class)->einladen(Person::first(), NachweisArt::Foto, $this->projekt);
        $token = $this->token();
        $this->travel(31)->days();
        $this->get("/u/{$token}")->assertStatus(410);
    }

    public function test_minderjaehrige_mail_geht_an_eltern_und_sorgeberechtigung_ist_pflicht(): void
    {
        $p = $this->person(['name' => 'Clara', 'geburtsdatum' => now()->subYears(12), 'sorgeberechtigte_email' => 'eltern@example.test']);
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        Mail::assertSent(NachweisEinladung::class, fn ($m) => $m->hasTo('eltern@example.test') && ! $m->hasTo('anna@example.test'));
        $token = $this->token();
        $d = ['name' => 'Mama Test', 'gelesen' => 1, 'unterschrift' => $this->png()];
        $this->post("/u/{$token}", $d)->assertSessionHasErrors('sorgeberechtigt');
        $this->post("/u/{$token}", $d + ['sorgeberechtigt' => 1])->assertOk();
        $this->assertTrue(Nachweis::first()->sorgeberechtigt);
    }

    public function test_ohne_text_oder_adresse(): void
    {
        NachweisText::where('art', 'foto')->delete();
        $p = $this->person();
        $this->expectException(\RuntimeException::class);
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
    }

    public function test_person_ohne_adresse_wird_gemeldet_und_bereits_unterschriebene_nicht_erneut_angeschrieben(): void
    {
        $ohne = $this->person(['name' => 'Ohne Mail', 'email' => null]);
        $this->assertSame('keine_adresse', app(NachweisService::class)->einladen($ohne, NachweisArt::Sicherheit, $this->projekt));
        $mit = $this->person(['name' => 'Mit Mail']);
        app(NachweisService::class)->einladen($mit, NachweisArt::Sicherheit, $this->projekt);
        $this->post('/u/'.$this->token(), ['name' => 'M', 'gelesen' => 1, 'unterschrift' => $this->png()]);
        $this->assertSame('bereits', app(NachweisService::class)->einladen($mit, NachweisArt::Sicherheit, $this->projekt));
    }

    public function test_senden_per_oberflaeche_und_rechte(): void
    {
        $this->person();
        $this->actingAs($this->verwalter())->post("/projekte/{$this->projekt->id}/nachweise/senden", ['art' => 'foto'])->assertForbidden();
        $this->actingAs($this->verwalter(Funktion::NachweiseSenden))->post("/projekte/{$this->projekt->id}/nachweise/senden", ['art' => 'foto'])->assertSessionHas('hinweis');
        Mail::assertSent(NachweisEinladung::class, 1);
        $this->actingAs($this->verwalter(Funktion::NachweiseSenden))->post("/projekte/{$this->projekt->id}/nachweise/senden", ['art' => 'quatsch'])->assertSessionHasErrors('art');
    }

    public function test_vor_ort_unterschrift(): void
    {
        $p = $this->person();
        $this->actingAs($this->verwalter(Funktion::NachweiseSenden))->post('/nachweise/vor-ort', ['person_id' => $p->id, 'art' => 'sicherheit'])->assertForbidden();
        $vorstand = $this->verwalter(Funktion::VorOrtUnterschreiben);
        $r = $this->actingAs($vorstand)->post('/nachweise/vor-ort', ['person_id' => $p->id, 'art' => 'sicherheit']);
        $n = Nachweis::first();
        $r->assertRedirect(route('vorort.formular', $n));
        $this->get(route('vorort.formular', $n))->assertOk();
        $this->post(route('vorort.absenden', $n), ['name' => 'Anna Test', 'gelesen' => 1, 'unterschrift' => $this->png()])->assertRedirect('/nachweise');
        $n->refresh();
        $this->assertSame('vor_ort', $n->weg);
        $this->assertSame($vorstand->id, $n->erfasst_von_user_id);
        Mail::assertNotSent(NachweisEinladung::class);
        Mail::assertSent(NachweisBestaetigung::class);
    }

    public function test_dokument_und_widerruf_nur_mit_funktion(): void
    {
        $p = $this->person();
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        $this->post('/u/'.$this->token(), ['name' => 'A', 'gelesen' => 1, 'unterschrift' => $this->png()]);
        $n = Nachweis::first();
        $this->actingAs($this->verwalter())->get("/nachweise/{$n->id}/dokument")->assertForbidden();
        $this->actingAs($this->verwalter(Funktion::NachweiseSenden))->get("/nachweise/{$n->id}/dokument")->assertOk();
        $this->patch("/nachweise/{$n->id}/widerruf");
        $this->assertSame('widerrufen', $n->fresh()->status());
        $this->assertFalse(app(NachweisService::class)->bereitsUnterschrieben($p, NachweisArt::Foto, $this->projekt, now()->year));
    }

    public function test_neue_textfassung_beruehrt_alte_nachweise_nicht(): void
    {
        $p = $this->person();
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        $alt = Nachweis::first()->text_id;
        $this->actingAs($this->verwalter(Funktion::NachweiseSenden))->post('/nachweise/texte/foto', ['titel' => 'Neu', 'text' => 'Neuer Text'])->assertSessionHasNoErrors();
        $this->assertSame(2, NachweisText::aktuell(NachweisArt::Foto)->version);
        $this->assertSame($alt, Nachweis::first()->text_id);
    }

    public function test_matrix(): void
    {
        $p = $this->person();
        app(NachweisService::class)->einladen($p, NachweisArt::Hygiene, $this->projekt);
        $z = app(NachweisService::class)->matrix($this->projekt, $this->projekt->nachweisJahr());
        $this->assertSame('offen', $z[0]['stand']['hygiene']->status());
        $this->assertNull($z[0]['stand']['foto']);
        $v = $this->verwalter(Funktion::NachweiseSenden);
        $v->update(['ansicht' => 'erweitert']); // die erweiterte Ansicht zeigt jeden Stand, auch wenn die Erklärung nicht nötig ist
        $this->actingAs($v)->get("/projekte/{$this->projekt->id}")->assertOk()->assertSee('Hygiene: offen');
    }
}
