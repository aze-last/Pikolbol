<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\StaffLogin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_renders_the_login_component(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeLivewire(Login::class);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeLivewire(StaffLogin::class);

        $this->get('/staff/login')
            ->assertOk()
            ->assertSeeLivewire(StaffLogin::class);
    }

    public function test_admins_can_login_with_phone_and_are_redirected_to_the_admin_area(): void
    {
        $admin = User::factory()->admin()->create([
            'phone' => '+639171234567',
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(StaffLogin::class)
            ->set('identifier', '09171234567')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_can_login_with_phone_and_are_redirected_to_the_front_desk(): void
    {
        $staff = User::factory()->staff()->create([
            'phone' => '+639171234567',
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(StaffLogin::class)
            ->set('identifier', '09171234567')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertRedirect('/front-desk');

        $this->assertAuthenticatedAs($staff);
    }

    public function test_staff_and_admin_cannot_login_on_customer_login_and_players_cannot_login_on_staff_portal(): void
    {
        User::factory()->admin()->create([
            'phone' => '+639171234567',
            'password' => bcrypt('correct-password'),
        ]);
        User::factory()->staff()->create([
            'phone' => '+639171234568',
            'password' => bcrypt('correct-password'),
        ]);
        User::factory()->player()->create([
            'phone' => '+639171234569',
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertHasErrors('identifier');
        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('identifier', '09171234568')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertHasErrors('identifier');
        $this->assertGuest();

        Livewire::test(StaffLogin::class)
            ->set('identifier', '09171234569')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_players_can_login_with_phone_and_are_redirected_to_the_home_page(): void
    {
        $player = User::factory()->player()->create([
            'phone' => '+639171234567',
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($player);
    }

    public function test_users_can_login_with_email_and_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', $user->email)
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_a_generic_error_when_the_password_is_wrong(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', $user->email)
            ->set('password', 'wrong-password')
            ->call('submit')
            ->assertHasErrors(['identifier' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_login_and_receive_the_same_generic_error(): void
    {
        $user = User::factory()->inactive()->create([
            'password' => bcrypt('correct-password'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', $user->email)
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertHasErrors(['identifier' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited_after_five_failures(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('correct-password'),
        ]);

        foreach (range(1, 5) as $attempt) {
            Livewire::test(Login::class)
                ->set('identifier', $user->email)
                ->set('password', 'wrong-password')
                ->call('submit')
                ->assertHasErrors(['identifier']);
        }

        Livewire::test(Login::class)
            ->set('identifier', $user->email)
            ->set('password', 'correct-password')
            ->call('submit')
            ->assertHasErrors(['identifier']);

        $this->assertGuest();
    }

    public function test_logout_logs_out_the_user_invalidates_the_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create();

        session(['logout-marker' => 'pikolbol']);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull(session('logout-marker'), 'Logging out must invalidate the session.');
    }
}
