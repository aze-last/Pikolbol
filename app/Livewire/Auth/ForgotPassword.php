<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ForgotPassword extends Component
{
    public string $identifier = '';

    public ?string $statusMessage = null;

    public function sendResetLink(): void
    {
        $this->validate([
            'identifier' => 'required|string',
        ]);

        $normalized = '';
        $user = null;

        try {
            $normalized = PhoneNormalizer::normalize($this->identifier);
            $user = User::query()->where('phone', $normalized)->first();
        } catch (\InvalidArgumentException) {
            $user = User::query()->where('email', strtolower(trim($this->identifier)))->first();
        }

        if ($user && filled($user->email)) {
            $token = Password::createToken($user);
            $user->sendPasswordResetNotification($token);
        }

        $this->statusMessage = 'If an account matches that identifier, a password reset link has been sent.';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
