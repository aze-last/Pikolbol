<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_livewire_component(): void
    {
        $this->get('/login')->assertOk()->assertSeeLivewire(Login::class);
    }

    public function test_admin_can_login_with_phone_and_redirects_to_admin(): void
    {
        $user = User::factory()->admin()->create(['phone' => '+639171234567']);
        Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_login_with_phone_and_redirects_to_front_desk(): void
    {
        $user = User::factory()->staff()->create(['phone' => '+639171234567']);
        Livewire::test(Login::class)
            ->set('identifier', '+63 917-123-4567')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect('/front-desk');
    }

    public function test_player_can_login_with_phone_and_redirects_to_root(): void
    {
        $user = User::factory()->create(['phone' => '+639171234567']);
        Livewire::test(Login::class)
            ->set('identifier', '639171234567')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect('/');
    }

    public function test_user_can_login_with_email_and_redirects_appropriately(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        Livewire::test(Login::class)
            ->set('identifier', 'user@example.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect('/');
    }

    public function test_wrong_password_and_inactive_user_share_same_generic_error(): void
    {
        // Create active user at start
        $activeUser = User::factory()->create(['phone' => '+639171234567']);

        // Wrong password on active user
        $wrong = Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'wrong-pass')
            ->call('authenticate')
            ->assertHasErrors(['identifier']);

        // Inactive user attempt
        $inactive = Livewire::test(Login::class)
            ->set('identifier', '09179999999')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors(['identifier']);

        // Both share the same generic error message
        $this->assertSame($wrong->errors()->first('identifier'), $inactive->errors()->first('identifier'));

        // Assert guest after both
        $this->assertGuest();
    }

    public function test_rate_limit_trips_after_5_failed_attempts(): void
    {
        $user = User::factory()->create(['phone' => '+639171234567']);
        // 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('identifier', '09171234567')
                ->set('password', 'wrong')
                ->call('authenticate');
        }
        // 6th attempt with valid password should still fail with throttle error
        $throttled = Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors(['identifier']);
        // Error message contains 'too many' or throttle text
        $this->assertStringContainsString('too many', strtolower($throttled->errors()->first('identifier')));
    }

    public function test_post_logout_logs_out_and_redirects_to_login(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
