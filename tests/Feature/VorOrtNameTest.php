<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Enums\NachweisArt;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\User;
use App\Services\NachweisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VorOrtNameTest extends TestCase
{
    use RefreshDatabase;

    private function offen(array $person)
    {
        Storage::fake('local');
        Mail::fake();
        NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 'Test', 'text' => 'Text']);
        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]));

        return app(NachweisService::class)->fuerVorOrt(Person::create($person + ['name' => 'Erika Muster']), NachweisArt::Sicherheit, null);
    }

    private function daten(array $d = []): array
    {
        $b = imagecreatetruecolor(300, 100);
        imagefill($b, 0, 0, imagecolorallocate($b, 255, 255, 255));
        imageline($b, 10, 10, 290, 90, imagecolorallocate($b, 0, 0, 0));
        ob_start();
        imagepng($b);

        return $d + ['gelesen' => '1', 'unterschrift' => 'data:image/png;base64,'.base64_encode(ob_get_clean())];
    }

    public function test_volljaehrige_ohne_namensfeld(): void
    {
        $n = $this->offen(['geburtsdatum' => now()->subYears(30)]);
        $this->get("/nachweise/{$n->id}/vor-ort")->assertOk()->assertDontSee('name="name"', false);
        $this->post("/nachweise/{$n->id}/vor-ort", $this->daten(['name' => 'Jemand anderes']))->assertSessionHasNoErrors();
        $this->assertSame('Erika Muster', $n->fresh()->unterzeichner_name);
    }

    public function test_minderjaehrige_brauchen_den_namen(): void
    {
        $n = $this->offen(['geburtsdatum' => now()->subYears(10)]);
        $this->get("/nachweise/{$n->id}/vor-ort")->assertSee('name="name"', false)->assertDontSee('value="Erika Muster"', false);
        $this->post("/nachweise/{$n->id}/vor-ort", $this->daten(['sorgeberechtigt' => '1']))->assertSessionHasErrors('name');
    }

    public function test_ohne_geburtsdatum_ist_der_name_vorausgefuellt_und_aenderbar(): void
    {
        $n = $this->offen([]);
        $this->get("/nachweise/{$n->id}/vor-ort")->assertSee('value="Erika Muster"', false);
        $this->post("/nachweise/{$n->id}/vor-ort", $this->daten(['name' => 'Vater Muster']))->assertSessionHasNoErrors();
        $this->assertSame('Vater Muster', $n->fresh()->unterzeichner_name);
    }
}
