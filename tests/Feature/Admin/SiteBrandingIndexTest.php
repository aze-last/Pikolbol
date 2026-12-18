<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\PagesIndex;
use App\Livewire\Admin\SiteBrandingIndex;
use App\Models\AuditLog;
use App\Models\PageSectionVersion;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->get(route('admin.branding'))->assertRedirect('/login');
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
}
