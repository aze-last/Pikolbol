<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_hitting_front_desk_or_admin_redirects_to_login(): void
    {
        $response = $this->get('/front-desk');
        $response->assertRedirect('/login');
        $response = $this->get('/admin');
        $response->assertRedirect('/login');
    }

    public function test_player_hitting_front_desk_returns_403(): void
    {
        $user = User::factory()->create(['role' => 'player']);
        $this->actingAs($user);
        $response = $this->get('/front-desk');
        $response->assertStatus(403);
    }

    public function test_player_hitting_admin_returns_403(): void
    {
        $user = User::factory()->create(['role' => 'player']);
        $this->actingAs($user);
        $response = $this->get('/admin');
        $response->assertStatus(403);
    }

    public function test_staff_hitting_front_desk_returns_200_staff_hitting_admin_returns_403(): void
    {
        $user = User::factory()->create(['role' => 'staff']);
        $this->actingAs($user);
        $response = $this->get('/front-desk');
        $response->assertStatus(200);
        $response = $this->get('/admin');
        $response->assertStatus(403);
    }

    public function test_admin_hitting_front_desk_returns_200_admin_hitting_admin_returns_200(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);
        $response = $this->get('/front-desk');
        $response->assertStatus(200);
        $response = $this->get('/admin');
        $response->assertStatus(200);
    }

    public function test_gate_for_user_allows_admin_access_false_for_player_and_staff_true_for_admin_false_for_inactive_admin(): void
    {
        $player = User::factory()->create(['role' => 'player']);
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $inactiveAdmin = User::factory()->inactive()->create(['role' => 'admin']);

        $this->assertFalse(Gate::forUser($player)->allows('admin-access'));
        $this->assertFalse(Gate::forUser($staff)->allows('admin-access'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin-access'));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('admin-access'));
    }
}
