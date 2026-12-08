<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\Nachweis;
use App\Models\NachweisText;
use App\Models\Person;
use App\Models\Projekt;
use App\Models\Projektreihe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VorOrtZurueckTest extends TestCase
{
    use RefreshDatabase;

    public function test_zurueck_nach_der_unterschrift_ist_kein_fehler(): void
    {
        $user = User::factory()->mitZweiFaktor()->create(['funktionen' => [Funktion::VorOrtUnterschreiben->value]]);
        $projekt = Projekt::create(['projektreihe_id' => Projektreihe::create(['name' => 'Theater'])->id, 'name' => 'Stück', 'termin' => now()->addDays(3)]);
        $person = Person::create(['name' => 'Erika Beispiel', 'mitwirkung' => true]);
        NachweisText::create(['art' => 'sicherheit', 'version' => 1, 'titel' => 'S', 'text' => 'Beispieltext']);
        $this->actingAs($user)->post('/nachweise/vor-ort', ['person_id' => $person->id, 'art' => 'sicherheit', 'projekt_id' => $projekt->id]);
        $n = Nachweis::firstOrFail();
        $this->get(route('vorort.formular', $n))->assertOk();
        $n->update(['unterzeichnet_am' => now()]);
        $this->get(route('vorort.formular', $n))->assertRedirect(route('projekte.show', $projekt));
    }
}
