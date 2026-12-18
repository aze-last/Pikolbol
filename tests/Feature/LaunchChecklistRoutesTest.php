<?php

namespace Tests\Feature;

use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchChecklistRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_pages_and_sitemap_render(): void
    {
        $this->seed(VenueSeeder::class);

        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Privacy Policy');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Terms & House Rules');

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false)
            ->assertSee('/book', false)
            ->assertSee('/privacy', false)
            ->assertSee('/terms', false);
    }

    public function test_landing_and_book_include_seo_social_and_favicon_tags(): void
    {
        $this->seed(VenueSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('og:image', false)
            ->assertSee('hero-courts.webp', false)
            ->assertSee('name="description"', false);

        $this->get('/book')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('og:image', false)
            ->assertSee('name="description"', false);
    }

    public function test_missing_page_renders_custom_404(): void
    {
        $this->get('/this-page-does-not-exist-123')
            ->assertNotFound()
            ->assertSee('Out of bounds');
    }
}
