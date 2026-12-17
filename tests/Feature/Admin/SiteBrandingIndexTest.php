<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\SiteBrandingIndex;
use App\Models\AuditLog;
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

    public function test_only_active_admins_can_access_site_branding_and_seeder_populates_defaults(): void
    {
        $this->seed(VenueSeeder::class);
        $this->seed(VenueSeeder::class);

        $this->assertSame('Pikolbol Club', SiteSetting::query()->where('key', 'venue_name')->value('value'));
        $this->assertSame('#1B7F4E', SiteSetting::query()->where('key', 'primary_color')->value('value'));
        $this->assertSame('#DDF227', SiteSetting::query()->where('key', 'accent_color')->value('value'));

        $player = User::factory()->player()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.branding'))->assertRedirect('/login');
        $this->actingAs($player)->get(route('admin.branding'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.branding'))->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('admin.branding'))
            ->assertOk()
            ->assertSeeLivewire(SiteBrandingIndex::class)
            ->assertSee('Site & Branding')
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false);
    }

    public function test_admin_can_update_site_branding_and_upload_safe_images(): void
    {
        Storage::fake('public');
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();

        $logo = UploadedFile::fake()->image('club-logo.png', 200, 200)->size(256);
        $hero = UploadedFile::fake()->image('court-hero.jpg', 1200, 600)->size(512);

        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'Pikolbol BGC')
            ->set('heroHeadline', 'Book Courts in Seconds')
            ->set('heroSubtitle', 'Reserve indoor or outdoor courts anytime with instant QR check-in.')
            ->set('announcementBanner', 'Night lights now open until 11 PM!')
            ->set('faqText', 'Bring your own paddle or rent one at the desk.')
            ->set('houseRules', 'Non-marking court shoes required.')
            ->set('primaryColor', '#135E3A')
            ->set('accentColor', '#DDF227')
            ->set('logo', $logo)
            ->set('heroImage', $hero)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Pikolbol BGC', SiteSetting::query()->where('key', 'venue_name')->value('value'));
        $this->assertSame('Book Courts in Seconds', SiteSetting::query()->where('key', 'hero_headline')->value('value'));
        $this->assertSame('Reserve indoor or outdoor courts anytime with instant QR check-in.', SiteSetting::query()->where('key', 'hero_subtitle')->value('value'));
        $this->assertSame('#135E3A', SiteSetting::query()->where('key', 'primary_color')->value('value'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Book Courts in Seconds')
            ->assertSee('Reserve indoor or outdoor courts anytime with instant QR check-in.');

        $logoPath = SiteSetting::query()->where('key', 'logo_path')->value('value');
        $heroPath = SiteSetting::query()->where('key', 'hero_image_path')->value('value');

        $this->assertNotEmpty($logoPath);
        $this->assertNotEmpty($heroPath);
        Storage::disk('public')->assertExists($logoPath);
        Storage::disk('public')->assertExists($heroPath);

        $this->assertTrue(
            AuditLog::query()->where('action', 'site_branding.updated')->exists()
        );
    }

    public function test_invalid_colors_and_non_image_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $this->seed(VenueSeeder::class);

        $admin = User::factory()->admin()->create();
        $badFile = UploadedFile::fake()->create('payload.php', 64, 'application/x-httpd-php');

        Livewire::actingAs($admin)->test(SiteBrandingIndex::class)
            ->set('venueName', 'Pikolbol Club')
            ->set('primaryColor', 'javascript:alert(1)')
            ->set('accentColor', '#12')
            ->set('logo', $badFile)
            ->call('save')
            ->assertHasErrors(['primaryColor', 'accentColor', 'logo']);
    }
}
