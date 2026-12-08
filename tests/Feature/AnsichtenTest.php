<?php

namespace Tests\Feature;

use App\Enums\Funktion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnsichtenTest extends TestCase
{
    use RefreshDatabase;

    public function test_alle_ansichten_lassen_sich_uebersetzen(): void
    {
        $this->artisan('view:cache')->assertSuccessful();
        $this->artisan('view:clear');
    }

    public function test_alle_seiten_fuer_einen_nutzer_mit_allen_funktionen(): void
    {
        $this->seed();
        $user = User::where('email', 'anna@example.test')->firstOrFail();
        foreach (['/start', '/projekte', '/projekte/1', '/projekte/neu', '/reihen/1/vorlage', '/nutzer', '/personen', '/personen/1', '/personen/1/datenschutz', '/nachweise', '/nachweise/texte',
            '/belege', '/belege/neu', '/beitritte', '/kuendigungen', '/protokolle', '/dokumente', '/willkommen', '/datenschutz', '/passwort'] as $pfad) {
            $this->actingAs($user)->get($pfad)->assertOk();
        }
        foreach (['/anmelden', '/beitritt', '/kuendigung'] as $oeffentlich) {
            $this->app['auth']->forgetGuards();
            $this->get($oeffentlich)->assertOk();
        }
    }
}
