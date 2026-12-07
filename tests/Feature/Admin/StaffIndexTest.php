<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Livewire\Admin\StaffIndex;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StaffIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_staff_page(): void
    {
        // Guest redirect to login
        $this->get('/admin/staff')->assertRedirect('/login');

        // Staff gets 403
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/staff')->assertStatus(403);

        // Player gets 403
        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/staff')->assertStatus(403);

        // Admin gets 200
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/staff')->assertOk();
    }

    public function test_admin_can_view_staff_accounts_with_mobile_markup(): void
    {
        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get('/admin/staff');
        $response->assertSee('min-h-11');
        $response->assertSee('text-base');
        $response->assertSee('md:hidden');
        $response->assertSee('md:block');
    }

    public function test_admin_can_create_staff_with_normalized_phone_and_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(StaffIndex::class)
            ->set('name', 'Front Desk Ana')
            ->set('phone', '09171234567')
            ->set('email', 'ana@pikolbol.test')
            ->set('role', 'staff')
            ->set('password', 'Secret123!')
            ->call('createAccount')
            ->assertHasNoErrors();

        $created = User::query()->where('phone', '+639171234567')->first();
        $this->assertNotNull($created);
        $this->assertEquals(UserRole::Staff, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('Secret123!', $created->password));
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->count());
    }

    public function test_create_staff_rejects_invalid_or_duplicate_normalized_phone(): void
    {
        // Invalid phone '123' rejects
        Livewire::actingAs(User::factory()->admin()->create())->test(StaffIndex::class)
            ->set('phone', '123')
            ->call('createAccount')
            ->assertHasErrors(['phone']);

        // Duplicate phone rejects
        User::factory()->staff()->create(['phone' => '+639175551111']);

        Livewire::actingAs(User::factory()->admin()->create())->test(StaffIndex::class)
            ->set('phone', '09175551111')
            ->call('createAccount')
            ->assertHasErrors(['phone']);
    }

    public function test_admin_can_toggle_other_staff_active_and_cannot_deactivate_self(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        // Admin can toggle other staff active/inactive
        Livewire::actingAs($admin)->test(StaffIndex::class)
            ->call('toggleActive', $staff->id)
            ->assertHasNoErrors();
        $this->assertFalse($staff->fresh()->is_active);

        // Admin cannot deactivate self
        Livewire::actingAs($admin)->test(StaffIndex::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_reset_staff_password_without_leaking_plaintext_in_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($admin)->test(StaffIndex::class)
            ->set('resettingUserId', $staff->id)
            ->set('resetPasswordValue', 'NewPass123!')
            ->call('resetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NewPass123!', $staff->fresh()->password));
        $this->assertStringNotContainsString(
            'NewPass123!',
            json_encode(AuditLog::query()->latest('id')->first()->toArray())
        );
    }

    public function test_non_admin_cannot_mutate_staff_via_livewire(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)->test(StaffIndex::class)->assertForbidden();
    }
}
