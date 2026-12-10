<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingMobileTest extends TestCase
{
    public function test_landing_page_mobile(): void
    {
        $landingResponse = $this->get('/');

        $landingResponse->assertStatus(200);
        $landingResponse->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1', false);
        $landingResponse->assertSee('overflow-x-clip');
        $landingResponse->assertSee('min-h-12');
        $landingResponse->assertSee('Pikolbol');
        $landingResponse->assertSee('href="/book"', false);
        $landingResponse->assertSee('data-reveal');
        $landingResponse->assertSee('aria-roledescription="carousel"', false);
        $landingResponse->assertDontSee('badminton');

        $bookResponse = $this->get('/book');

        $bookResponse->assertStatus(200);
        $bookResponse->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1', false);
        $bookResponse->assertSee('overflow-x-clip');
        $bookResponse->assertSee('min-h-12');
        $bookResponse->assertSee('Pikolbol');
        $bookResponse->assertDontSee('badminton');
    }
}
