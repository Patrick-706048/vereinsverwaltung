<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\DatenschutzProtokoll;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnterschriftEntfernenTest extends TestCase
{
    use RefreshDatabase;

    public function test_ansehen_und_entfernen(): void
    {
        Storage::fake('local');
        $vorstand = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::NachweiseSenden->value]]);
        $leitung = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]);
        $projekt = Projekt::create(['projektreihe_id' => Projektreihe::create(['name' => 'Theater'])->id, 'name' => 'Stück', 'termin' => now()->addDays(3), 'leitung_user_id' => $leitung->id]);
        $person = Person::create(['name' => 'Falsche Person', 'mitwirkung' => true]);
        $projekt->beteiligte()->attach($person);
        $text = NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 'S', 'text' => 'Beispieltext']);
        Storage::disk('local')->put('u.png', 'x');
        Storage::disk('local')->put('d.pdf', 'x');
        $n = Nachweis::create(['art' => 'sicherheit', 'person_id' => $person->id, 'jahr' => $projekt->nachweisJahr(), 'text_id' => $text->id, 'unterzeichnet_am' => now(),
            'unterzeichner_name' => 'Jemand Anders', 'weg' => 'vor_ort', 'unterschrift_pfad' => 'u.png', 'dokument_pfad' => 'd.pdf']);

        // Projektleitung sieht, entfernt aber nicht
        $this->actingAs($leitung)->get("/projekte/{$projekt->id}")->assertSee("/nachweise/{$n->id}?projekt={$projekt->id}", false);
        $this->get("/nachweise/{$n->id}")->assertOk()->assertSee('Jemand Anders')->assertSee('data:image/png', false)->assertDontSee('Unterschrift entfernen');
        $this->delete("/nachweise/{$n->id}", ['grund' => 'x'])->assertForbidden();

        $this->actingAs(User::factory()->mitZweiFaktor()->create(['funktionen' => []]))->get("/nachweise/{$n->id}")->assertForbidden();

        $this->actingAs($vorstand)->get('/nachweise')->assertSee("/nachweise/{$n->id}", false);
        $this->get("/nachweise/{$n->id}")->assertSee('Unterschrift entfernen');
        $this->delete("/nachweise/{$n->id}", [])->assertSessionHasErrors('grund');
        $this->delete("/nachweise/{$n->id}", ['grund' => 'falsche Person', 'projekt' => $projekt->id])->assertRedirect(route('projekte.show', $projekt));

        $this->assertNull(Nachweis::find($n->id));
        Storage::disk('local')->assertMissing(['u.png', 'd.pdf']);
        $this->assertSame('falsche Person', DatenschutzProtokoll::where('aktion', 'unterschrift_entfernt')->firstOrFail()->details['grund']);
        $this->get('/nachweise/texte')->assertOk();
    }
}
