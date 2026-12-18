<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Livewire\Admin\Overview;
use App\Livewire\Admin\Profile;
use App\Livewire\Admin\StaffIndex;
use App\Livewire\FrontDesk\CustomersIndex;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Court;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\CustomerService;
use App\Support\Totp;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_overview_renders_dashboard_hides_frontdesk_controls_and_uses_brand_title(): void
    {
        $this->seed(VenueSeeder::class);
        SiteSetting::query()->updateOrCreate(['key' => 'venue_name'], ['value' => 'DInkClub']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('DInkClub — Admin & Front Desk')
            ->assertSee('Needs attention')
            ->assertSee('30-Day Verified Revenue')
            ->assertSee('Occupancy Heatmap (30d)')
            ->assertSee('Setup Health')
            ->assertSee('Recent Audit Log')
            ->assertDontSee('Search customer, phone, ref...');

        Livewire::actingAs($admin)
            ->test(Overview::class)
            ->call('setPeriod', '30d')
            ->assertSet('period', '30d')
            ->assertSee('Key Metrics (30D)');
    }

    public function test_last_admin_cannot_be_deactivated_or_demoted(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $secondAdmin = User::factory()->admin()->create(['is_active' => false]);

        Livewire::actingAs($admin)
            ->test(StaffIndex::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors('account')
            ->call('startEdit', $admin->id)
            ->set('editName', $admin->name)
            ->set('editPhone', $admin->phone)
            ->set('editEmail', (string) $admin->email)
            ->set('editRole', 'staff')
            ->call('saveEdit')
            ->assertHasErrors('editRole');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertFalse($secondAdmin->fresh()->is_active);
    }

    public function test_email_change_requires_confirmation_link_and_audits(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'old@pikolbol.test']);

        Livewire::actingAs($admin)
            ->test(Profile::class)
            ->set('name', $admin->name)
            ->set('phone', $admin->phone)
            ->set('email', 'new@pikolbol.test')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $fresh = $admin->fresh();
        $this->assertSame('old@pikolbol.test', $fresh->email);
        $this->assertSame('new@pikolbol.test', $fresh->pending_email);
        $this->assertNotNull($fresh->pending_email_token);

        // Simulate confirming with a known token
        $rawToken = Str::random(64);
        $fresh->forceFill(['pending_email_token' => hash('sha256', $rawToken)])->save();

        $this->actingAs($fresh)
            ->get(route('admin.profile.confirm-email', ['token' => $rawToken]))
            ->assertRedirect(route('admin.profile'));

        $confirmed = $admin->fresh();
        $this->assertSame('new@pikolbol.test', $confirmed->email);
        $this->assertNull($confirmed->pending_email);
        $this->assertTrue(AuditLog::query()->where('action', 'profile.email_confirmed')->where('subject_id', $admin->id)->exists());
    }

    public function test_unauthorized_profile_edits_are_blocked_by_policy(): void
    {
        $staff = User::factory()->staff()->create();
        $player = User::factory()->player()->create();

        // Players cannot access /admin/profile
        $this->actingAs($player)
            ->get(route('admin.profile'))
            ->assertStatus(403);

        // Staff cannot access /admin/staff
        $this->actingAs($staff)
            ->get(route('admin.staff'))
            ->assertStatus(403);

        // Staff cannot edit another user's profile on CustomersIndex (policy-gated)
        Livewire::actingAs($staff)
            ->test(CustomersIndex::class)
            ->call('selectCustomer', $player->id)
            ->set('editName', 'Hacked Name')
            ->set('editPhone', $player->phone)
            ->call('saveCustomerProfile')
            ->assertStatus(403);
    }

    public function test_password_change_invalidates_other_sessions_and_totp_works(): void
    {
        $staff = User::factory()->staff()->create([
            'password' => Hash::make('old-password-123'),
        ]);

        DB::table('sessions')->insert([
            'id' => 'other-session-xyz',
            'user_id' => $staff->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'OtherDevice',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $component = Livewire::actingAs($staff)
            ->test(Profile::class)
            ->set('currentPassword', 'old-password-123')
            ->set('newPassword', 'new-password-456')
            ->set('newPasswordConfirmation', 'new-password-456')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-xyz']);

        // Optional TOTP 2FA setup + verify
        $component->call('beginTwoFactorSetup');
        $secret = $staff->fresh()->two_factor_secret;
        $this->assertNotEmpty($secret);

        $code = Totp::codeAt(
            $this->decodeBase32ForTest($secret),
            (int) floor(time() / 30)
        );

        $component
            ->set('totpCode', $code)
            ->call('confirmTwoFactorSetup')
            ->assertHasNoErrors();

        $this->assertTrue($staff->fresh()->hasTwoFactorEnabled());
    }

    public function test_avatar_service_reencodes_to_webp_and_customer_merge_audits(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $primary = User::factory()->player()->create(['phone' => '+639171112233']);
        $duplicate = User::factory()->player()->create(['phone' => '+639179998877']);
        $court = Court::factory()->create();

        Booking::factory()->create([
            'user_id' => $duplicate->id,
            'court_id' => $court->id,
        ]);

        $img = UploadedFile::fake()->image('my-selfie.jpg', 800, 800);
        $avatars = app(AvatarService::class);
        $path = $avatars->store($img);

        $this->assertStringEndsWith('.webp', $path);
        $this->assertStringNotContainsString('my-selfie', $path);
        Storage::disk('public')->assertExists($path);

        $merged = app(CustomerService::class)->merge($primary, $duplicate, $admin);
        $this->assertSame(1, $merged->bookings()->count());
        $this->assertFalse($duplicate->fresh()->is_active);
        $this->assertTrue(AuditLog::query()->where('action', 'customer.merged')->exists());
    }

    private function decodeBase32ForTest(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binary = '';
        for ($i = 0; $i < strlen($secret); $i++) {
            $pos = strpos($alphabet, $secret[$i]);
            if ($pos !== false) {
                $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }
        $out = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr((int) bindec($byte));
            }
        }

        return $out;
    }
}
