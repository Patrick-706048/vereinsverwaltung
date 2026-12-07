<?php

namespace Tests\Feature;

use App\Enums\NachweisArt;
use App\Mail\NachweisEinladung;
use App\Mail\NachweisKopie;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Services\NachweisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnterschriftVerstaendlichTest extends TestCase
{
    use RefreshDatabase;

    private function png(): string
    {
        $b = imagecreatetruecolor(300, 120);
        imagesavealpha($b, true);
        imagealphablending($b, false);
        imagefill($b, 0, 0, imagecolorallocatealpha($b, 0, 0, 0, 127));
        imagesetthickness($b, 4);
        imageline($b, 10, 100, 280, 20, imagecolorallocatealpha($b, 17, 17, 17, 0));
        ob_start();
        imagepng($b);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    private function token(): string
    {
        $t = null;
        Mail::assertSent(NachweisEinladung::class, function ($m) use (&$t) {
            $t = (new \ReflectionProperty($m, 'token'))->getValue($m);

            return true;
        });

        return $t;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        config(['app.verein_kontakt' => 'info@verein.example, Telefon 000 123']);
        $reihe = Projektreihe::create(['name' => 'Theater']);
        $this->projekt = Projekt::create(['projektreihe_id' => $reihe->id, 'name' => 'Stück', 'termin' => now()->addMonths(3)]);
        foreach (NachweisArt::cases() as $a) {
            NachweisText::create(['art' => $a->value, 'version' => 1, 'titel' => 'T', 'text' => 'Text '.$a->value]);
        }
    }

    private Projekt $projekt;

    public function test_mail_an_sorgeberechtigte_spricht_diese_an_und_hat_kontakt_im_fuss(): void
    {
        $p = Person::create(['name' => 'Clara', 'geburtsdatum' => now()->subYears(12), 'sorgeberechtigte_email' => 'eltern@example.test', 'sorgeberechtigte_name' => 'Maria Meier']);
        $this->projekt->beteiligte()->attach($p);
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        Mail::assertSent(NachweisEinladung::class, function ($m) {
            $html = $m->render();
            $this->assertStringContainsString('Guten Tag Maria Meier', $html);
            $this->assertStringContainsString('Clara wirkt im Projekt', $html);
            $this->assertStringNotContainsString('Hallo Clara', $html);
            $this->assertStringContainsString('info@verein.example, Telefon 000 123', $html);
            $this->assertStringContainsString('niemals Passwörter', $html);

            return true;
        });
    }

    public function test_zweiter_aufruf_erklaert_dass_die_unterschrift_schon_da_ist(): void
    {
        $p = Person::create(['name' => 'Anna', 'email' => 'anna@example.test']);
        $this->projekt->beteiligte()->attach($p);
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        $token = $this->token();
        $r = $this->post("/u/{$token}", ['name' => 'Anna Test', 'gelesen' => 1, 'unterschrift' => $this->png()])->assertOk();
        $r->assertSee('Danke, Anna Test!')->assertSee('PDF-Kopie')->assertSee('schließen');
        $this->get("/u/{$token}")->assertStatus(410)->assertSee('bereits abgegeben')->assertSee('Kopie');
        $this->get('/u/gibtsnicht')->assertStatus(410)->assertSee('nicht (mehr) gültig')->assertSee('info@verein.example');
        Mail::assertSent(NachweisKopie::class);
    }

    public function test_formular_zeigt_meldungen_am_formular_und_behaelt_die_unterschrift(): void
    {
        $p = Person::create(['name' => 'Clara', 'geburtsdatum' => now()->subYears(12), 'sorgeberechtigte_email' => 'eltern@example.test']);
        $this->projekt->beteiligte()->attach($p);
        app(NachweisService::class)->einladen($p, NachweisArt::Foto, $this->projekt);
        $token = $this->token();
        $png = $this->png();
        $r = $this->from("/u/{$token}")->followingRedirects()->post("/u/{$token}", ['name' => 'Mama', 'gelesen' => 1, 'unterschrift' => $png]);
        $r->assertSee('id="fehler"', false)->assertSee('sorgeberechtigte Person', false)->assertSee($png, false);
        $this->get("/u/{$token}")->assertOk()->assertSee('Bitte unterschreibe im grauen Feld', false)->assertDontSee('alert(', false);
        $this->assertNotNull(Nachweis::first()->token_hash, 'Der Hash bleibt, damit „bereits abgegeben“ erkannt wird');
    }
}
