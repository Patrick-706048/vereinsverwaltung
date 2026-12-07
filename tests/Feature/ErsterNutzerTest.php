<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErsterNutzerTest extends TestCase
{
    use RefreshDatabase;

    public function test_legt_nutzer_mit_vorlage_und_pflichtwechsel_an(): void
    {
        $this->artisan('verwaltung:erster-nutzer', ['name' => 'Erika Muster', 'email' => 'erika@example.test', '--rolle' => 'vorstand1'])
            ->expectsOutputToContain('Einmalpasswort')->assertSuccessful();
        $u = User::where('email', 'erika@example.test')->firstOrFail();
        $this->assertTrue($u->muss_passwort_aendern);
        $this->assertContains('rechte_verwalten', $u->funktionen);
    }

    public function test_verweigert_wenn_schon_nutzer_existieren_oder_rolle_unbekannt(): void
    {
        User::factory()->create();
        $this->artisan('verwaltung:erster-nutzer', ['name' => 'X', 'email' => 'x@example.test'])->assertFailed();
        $this->artisan('verwaltung:erster-nutzer', ['name' => 'X', 'email' => 'x@example.test', '--rolle' => 'gibtsnicht', '--noch-einer' => true])->assertFailed();
        $this->assertSame(1, User::count());
    }
}
