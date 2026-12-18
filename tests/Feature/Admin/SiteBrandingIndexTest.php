<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\RedirectToCanonicalHost;
use App\Livewire\Admin\PagesIndex;
use App\Livewire\Admin\SiteBrandingIndex;
use App\Models\AuditLog;
use App\Models\PageSectionVersion;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SiteBrandingIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_access_site_branding_and_pages_editor(): void
    {
        $this->seed(VenueSeeder::class);

        $this->assertSame('Pikolbol Club', SiteSetting::query()->where('key', 'venue_name')->value('value'));
        $this->assertSame('#0B192C', SiteSetting::query()->where('key', 'primary_color')->value('value'));
        $this->assertSame('#D6F23A', SiteSetting::query()->where('key', 'accent_color')->value('value'));

        $player = User::factory()->player()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.branding'))->assertRedirect('/admin/login');
        $this->actingAs($player)->get(route('admin.branding'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.branding'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.pages'))->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.branding'))
            ->assertOk()
            ->assertSeeLivewire(SiteBrandingIndex::class)
            ->assertSee('Site & Branding');

        $this->actingAs($admin)
            ->get(route('admin.pages'))
            ->assertOk()
            ->assertSeeLivewire(PagesIndex::class)
            ->assertSee('Pages Editor');
    }

    public function test_admin_can_update_identity_branding_with_webp_reencoding(): void
    {
        Storage::fake('public');
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();

        $logo = UploadedFile::fake()->image('club-logo.png', 200, 200);
        $favicon = UploadedFile::fake()->image('favicon.png', 64, 64);

        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'Pikolbol BGC')
            ->set('primaryColor', '#0B192C')
            ->set('accentColor', '#D6F23A')
            ->set('phone', '+63 917 555 0199')
            ->set('address', 'BGC, Taguig')
            ->set('logo', $logo)
            ->set('favicon', $favicon)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Pikolbol BGC', SiteSetting::query()->where('key', 'venue_name')->value('value'));
        $logoPath = SiteSetting::query()->where('key', 'logo_path')->value('value');
        $faviconPath = SiteSetting::query()->where('key', 'favicon_path')->value('value');

        $this->assertStringEndsWith('.webp', (string) $logoPath);
        $this->assertStringEndsWith('.webp', (string) $faviconPath);
        Storage::disk('public')->assertExists($logoPath);
        Storage::disk('public')->assertExists($faviconPath);

        $this->assertTrue(AuditLog::query()->where('action', 'site_branding.updated')->exists());
    }

    public function test_low_contrast_colors_and_non_image_uploads_are_blocked(): void
    {
        Storage::fake('public');
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();
        $badFile = UploadedFile::fake()->create('payload.php', 64, 'application/x-httpd-php');

        // Light yellow primary fails 4.5:1 contrast with white text
        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'Pikolbol Club')
            ->set('primaryColor', '#D6F23A')
            ->set('accentColor', '#0B192C')
            ->call('save')
            ->assertHasErrors('primaryColor');

        // Non-image MIME rejected server-side
        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'Pikolbol Club')
            ->set('primaryColor', '#0B192C')
            ->set('accentColor', '#D6F23A')
            ->set('logo', $badFile)
            ->call('save')
            ->assertHasErrors('logo');
    }

    public function test_pages_editor_publishes_responsive_webp_variants_audits_and_restores_versions(): void
    {
        Storage::fake('public');
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();
        $heroImg = UploadedFile::fake()->image('court-action.jpg', 1600, 900);

        $component = Livewire::actingAs($admin)->test(PagesIndex::class)
            ->set('draft.headline', 'Book Courts in Seconds')
            ->set('draft.subtitle', 'Zero account walls, instant QR check-in.')
            ->set('sectionImage', $heroImg)
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertTrue(AuditLog::query()->where('action', 'page_section.published')->exists());
        $this->assertSame(1, PageSectionVersion::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Book Courts in Seconds')
            ->assertSee('800w', false)
            ->assertSee('1600w', false)
            ->assertSee('2400w', false);

        // Publish a second version and restore the first
        $component->set('draft.headline', 'Second Headline')->call('publish');
        $firstVersionId = PageSectionVersion::query()->orderBy('id')->first()->id;
        $component->call('restoreVersion', $firstVersionId)->assertSet('draft.headline', 'Book Courts in Seconds');
    }

    public function test_configurable_venue_name_and_product_name_replace_hardcoded_branding(): void
    {
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'SmashCourt Davao')
            ->set('productName', 'CourtOS')
            ->set('primaryColor', '#0B192C')
            ->set('accentColor', '#D6F23A')
            ->set('address', 'Lanang, Davao City')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('SmashCourt Davao')
            ->assertSee('Powered by CourtOS')
            ->assertDontSee('Pikolbol')
            ->assertDontSee('Makati')
            ->assertDontSee('DinkClub');

        $this->get(route('customer.book'))
            ->assertOk()
            ->assertSee('<title>Book a Court | SmashCourt Davao</title>', false)
            ->assertSee('Powered by CourtOS')
            ->assertDontSee('Pikolbol');

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to SmashCourt Davao')
            ->assertDontSee('CourtOS')
            ->assertDontSee('Pikolbol');

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Sign in to CourtOS')
            ->assertDontSee('Pikolbol');
    }

    public function test_canonical_host_middleware_redirects_mismatched_host_in_production(): void
    {
        config(['app.url' => 'https://courts.example.com']);

        $middleware = new RedirectToCanonicalHost;
        $request = Request::create('https://old-host.example.com/book?date=2026-12-20', 'GET');

        // Simulate production HTTP request via direct middleware call with mocked environment
        $app = $this->app;
        $originalEnv = $app['env'];
        $app['env'] = 'production';

        try {
            $response = $middleware->handle($request, fn ($req) => response('OK', 200));
            $this->assertSame(301, $response->getStatusCode());
            $this->assertSame('https://courts.example.com/book?date=2026-12-20', $response->headers->get('Location'));

            $matchingRequest = Request::create('https://courts.example.com/book', 'GET');
            $okResponse = $middleware->handle($matchingRequest, fn ($req) => response('OK', 200));
            $this->assertSame(200, $okResponse->getStatusCode());
        } finally {
            $app['env'] = $originalEnv;
        }
    }

    public function test_pages_hero_announcement_syncs_landing_and_booking_and_can_be_cleared(): void
    {
        $this->seed(VenueSeeder::class);

        SiteSetting::query()->updateOrCreate(
            ['key' => 'announcement_banner'],
            ['value' => 'Stale banner']
        );

        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(PagesIndex::class)
            ->set('draft.announcement', 'Weekend Mixer at 6 PM')
            ->call('publish')
            ->assertHasNoErrors();

        $this->get('/')->assertOk()->assertSee('Weekend Mixer at 6 PM');
        $this->get(route('customer.book'))->assertOk()->assertSee('Weekend Mixer at 6 PM');

        Livewire::actingAs($admin)->test(PagesIndex::class)
            ->set('draft.announcement', '')
            ->call('publish')
            ->assertHasNoErrors();

        $this->get('/')->assertOk()->assertDontSee('Weekend Mixer at 6 PM')->assertDontSee('Stale banner');
        $this->get(route('customer.book'))->assertOk()->assertDontSee('Weekend Mixer at 6 PM')->assertDontSee('Stale banner');
    }

    public function test_pages_editor_full_preview_and_editable_features_why_choose_and_stories(): void
    {
        $this->seed(VenueSeeder::class);
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(PagesIndex::class)
            ->assertSet('previewScope', 'full')
            ->assertSee('Full Site')
            ->assertSee('Click any section below to edit it on the left.');

        $component->call('selectSection', 'features')
            ->set('draft.heading', 'Built for every game')
            ->set('draft.items.0.title', 'Pro Indoor Courts')
            ->call('publish')
            ->assertHasNoErrors();

        $component->call('selectSection', 'why_choose')
            ->set('draft.heading', 'Why Davao Loves Us')
            ->set('draft.items.0.title', 'Zero Waiting')
            ->call('publish')
            ->assertHasNoErrors();

        $component->call('selectSection', 'stories')
            ->set('draft.heading', 'Community Voices')
            ->call('addStoryItem')
            ->set('draft.items.3.quote', 'Best indoor lighting in town.')
            ->set('draft.items.3.author', 'Marco Reyes')
            ->set('draft.items.3.meta', '4.2 DUPR')
            ->call('publish')
            ->assertHasNoErrors();

        $this->get('/')
            ->assertOk()
            ->assertSee('Built for every game')
            ->assertSee('Pro Indoor Courts')
            ->assertSee('Why Davao Loves Us')
            ->assertSee('Zero Waiting')
            ->assertSee('Community Voices')
            ->assertSee('Best indoor lighting in town.')
            ->assertSee('Marco Reyes');
    }
}
