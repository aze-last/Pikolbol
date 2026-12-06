<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingMobileTest extends TestCase
{
    public function test_landing_page_mobile(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // mobile-first viewport meta tag
        $response->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1', false);

        // overflow-x-clip and min-h-12 (48px customer tap target) on primary CTA
        $response->assertSee('overflow-x-clip');
        $response->assertSee('min-h-12');

        // 'Pikolbol' appears on the landing page
        $response->assertSee('Pikolbol');

        // 'badminton' does NOT appear anywhere on the landing page
        $response->assertDontSee('badminton');
    }
}
