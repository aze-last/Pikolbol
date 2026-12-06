<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders_forgot_password_component(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSeeLivewire(ForgotPassword::class);
    }

    public function test_submitting_email_sends_reset_password_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'test@example.com']);
        Livewire::test(ForgotPassword::class)
            ->set('identifier', 'test@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors();
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_submitting_phone_resolves_user_and_sends_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['phone' => '+639171234567', 'email' => 'test@example.com']);
        Livewire::test(ForgotPassword::class)
            ->set('identifier', '09171234567')
            ->call('sendResetLink')
            ->assertHasNoErrors();
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_submitting_unknown_identifier_shows_generic_message(): void
    {
        Notification::fake();
        Livewire::test(ForgotPassword::class)
            ->set('identifier', '09999999999')
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('statusMessage', fn (?string $msg): bool => filled($msg));
        Notification::assertNothingSent();
    }

    public function test_reset_password_page_renders_with_token(): void
    {
        $this->get('/reset-password/'.Str::random(40).'?email=test@example.com')->assertOk()->assertSeeLivewire(ResetPassword::class);
    }

    public function test_valid_token_resets_password_and_invalidates_token(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $token = Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token, 'email' => 'test@example.com'])
            ->set('password', 'newpassword123')
            ->set('password_confirmation', 'newpassword123')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect('/login');

        // Assert password is actually updated
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));

        // Calling ResetPassword again with the same $token adds an error and does not update password
        Livewire::test(ResetPassword::class, ['token' => $token, 'email' => 'test@example.com'])
            ->set('password', 'anothervalidpassword')
            ->set('password_confirmation', 'anothervalidpassword')
            ->call('resetPassword')
            ->assertHasErrors(['email']);
    }

    public function test_mismatched_password_confirmation_fails_validation(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com']);
        $token = Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token, 'email' => 'test@example.com'])
            ->set('password', 'newpassword123')
            ->set('password_confirmation', 'mismatch123')
            ->call('resetPassword')
            ->assertHasErrors(['password']);
    }
}
