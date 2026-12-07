<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_startseite_leitet_auf_projekte(): void
    {
        $this->get('/')->assertRedirect('/start');
    }

    public function test_gesundheitsabfrage(): void
    {
        $this->get('/up')->assertOk();
    }
}
