<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\SettingsIndex;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_settings_page(): void
    {
        // Guest redirect to login
        $this->get('/admin/settings')->assertRedirect('/admin/login');

        // Staff gets 403
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/settings')->assertStatus(403);

        // Player gets 403
        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/settings')->assertStatus(403);

        // Admin gets 200
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
    }

    public function test_admin_can_view_all_spec_settings_with_mobile_markup(): void
    {
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get('/admin/settings');
        $response->assertSee('min-h-11');
        $response->assertSee('text-base');
        $response->assertSee('Slot minutes');
        $response->assertSee('Overtime policy');
        $response->assertSee('Payment instructions');
    }

    public function test_admin_can_update_all_rule_and_venue_settings_and_writes_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(SettingsIndex::class)
            ->set('slot_minutes', 60)
            ->set('min_booking_minutes', 60)
            ->set('max_booking_minutes', 180)
            ->set('max_active_bookings_per_player', 5)
            ->set('max_advance_days', 14)
            ->set('buffer_minutes', 10)
            ->set('payment_hold_minutes', 20)
            ->set('cancel_cutoff_hours', 4)
            ->set('checkin_grace_minutes', 10)
            ->set('extension_allowed', false)
            ->set('overtime_policy', 'block')
            ->set('rental_grace_minutes', 15)
            ->set('venue_name', 'Manila Pickle')
            ->set('venue_address', 'BGC Taguig')
            ->set('venue_contact', '+639178889999')
            ->set('payment_instructions', 'GCash only')
            ->set('cancellation_policy_text', '4h notice')
            ->call('save')
            ->assertHasNoErrors();

        // Verify DB settings updated for all keys
        $this->assertEquals(60, Setting::query()->where('key', 'slot_minutes')->value('value'));
        $this->assertEquals(60, Setting::query()->where('key', 'min_booking_minutes')->value('value'));
        $this->assertEquals(180, Setting::query()->where('key', 'max_booking_minutes')->value('value'));
        $this->assertEquals(5, Setting::query()->where('key', 'max_active_bookings_per_player')->value('value'));
        $this->assertEquals(14, Setting::query()->where('key', 'max_advance_days')->value('value'));
        $this->assertEquals(10, Setting::query()->where('key', 'buffer_minutes')->value('value'));
        $this->assertEquals(20, Setting::query()->where('key', 'payment_hold_minutes')->value('value'));
        $this->assertEquals(4, Setting::query()->where('key', 'cancel_cutoff_hours')->value('value'));
        $this->assertEquals(10, Setting::query()->where('key', 'checkin_grace_minutes')->value('value'));
        $this->assertEquals('false', Setting::query()->where('key', 'extension_allowed')->value('value'));
        $this->assertEquals('block', Setting::query()->where('key', 'overtime_policy')->value('value'));
        $this->assertEquals(15, Setting::query()->where('key', 'rental_grace_minutes')->value('value'));
        $this->assertEquals('Manila Pickle', Setting::query()->where('key', 'venue_name')->value('value'));
        $this->assertEquals('BGC Taguig', Setting::query()->where('key', 'venue_address')->value('value'));
        $this->assertEquals('+639178889999', Setting::query()->where('key', 'venue_contact')->value('value'));
        $this->assertEquals('GCash only', Setting::query()->where('key', 'payment_instructions')->value('value'));
        $this->assertEquals('4h notice', Setting::query()->where('key', 'cancellation_policy_text')->value('value'));

        // Verify audit logs were written
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->count());
    }

    public function test_admin_can_upload_payment_qr_image_to_private_local_disk(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(SettingsIndex::class)
            ->set('paymentQr', UploadedFile::fake()->image('qr.png', 300, 300))
            ->call('save')
            ->assertHasNoErrors();

        // Verify setting updated with non-empty value
        $this->assertNotNull(Setting::query()->where('key', 'payment_qr_path')->value('value'));

        // Verify storage exists on local disk
        $path = Setting::query()->where('key', 'payment_qr_path')->value('value');
        $this->assertTrue(Storage::disk('local')->exists($path));
    }

    public function test_payment_qr_rejects_oversized_or_non_image_file(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();

        // Oversized file > 5 MB
        Livewire::actingAs($admin)->test(SettingsIndex::class)
            ->set('paymentQr', UploadedFile::fake()->create('huge.png', 5200, 'image/png'))
            ->call('save')
            ->assertHasErrors(['paymentQr']);

        // Non-image file (PDF)
        Livewire::actingAs($admin)->test(SettingsIndex::class)
            ->set('paymentQr', UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasErrors(['paymentQr']);
    }

    public function test_non_admin_cannot_mutate_settings_via_livewire(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)->test(SettingsIndex::class)->assertForbidden();
    }
}
