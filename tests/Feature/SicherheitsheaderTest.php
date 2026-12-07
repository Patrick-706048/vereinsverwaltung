<?php

namespace Tests\Feature;

use Tests\TestCase;

class SicherheitsheaderTest extends TestCase
{
    public function test_header_sind_gesetzt(): void
    {
        $r = $this->get('/anmelden');
        $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_einmal_links_werden_nicht_zwischengespeichert(): void
    {
        $this->get('/u/irgendein-token')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/beitritt')->assertHeader('Cache-Control', 'no-store, private');
    }
}
