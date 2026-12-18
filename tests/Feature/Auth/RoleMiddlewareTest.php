<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_when_hitting_staff_or_admin_areas(): void
    {
        $this->get('/front-desk')->assertRedirect('/staff/login');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_players_cannot_access_staff_or_admin_areas(): void
    {
        $player = User::factory()->player()->create();

        $this->actingAs($player);

        $this->get('/front-desk')->assertForbidden();
        $this->get('/admin')->assertForbidden();
    }

    public function test_staff_can_access_the_front_desk_but_not_the_admin_area(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff);

        $this->get('/front-desk')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_admins_can_access_both_the_front_desk_and_the_admin_area(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->get('/front-desk')->assertOk();
        $this->get('/admin')->assertOk();
    }

    public function test_the_admin_access_gate_only_allows_active_admins(): void
    {
        $this->assertFalse(
            Gate::forUser(User::factory()->player()->create())->allows('admin-access'),
            'Players must not pass the admin-access gate.'
        );

        $this->assertFalse(
            Gate::forUser(User::factory()->staff()->create())->allows('admin-access'),
            'Staff must not pass the admin-access gate.'
        );

        $this->assertFalse(
            Gate::forUser(User::factory()->admin()->inactive()->create())->allows('admin-access'),
            'Inactive admins must not pass the admin-access gate.'
        );

        $this->assertTrue(
            Gate::forUser(User::factory()->admin()->create())->allows('admin-access'),
            'Active admins must pass the admin-access gate.'
        );
    }
}
