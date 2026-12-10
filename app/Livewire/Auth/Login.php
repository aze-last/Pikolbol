<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Login extends Component
{
    public string $identifier = '';

    public string $password = '';

    public bool $remember = false;

    public function submit(): void
    {
        $this->authenticate();
    }

    public function authenticate(): void
    {
        $this->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ]);

        $key = strtolower(trim($this->identifier)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('identifier', 'Too many login attempts. Please try again in ... seconds.');

            return;
        }

        $normalized = '';
        $user = null;

        try {
            $normalized = PhoneNormalizer::normalize($this->identifier);
            $user = User::query()->where('phone', $normalized)->first();
        } catch (\InvalidArgumentException) {
            $user = User::query()->where('email', strtolower(trim($this->identifier)))->first();
        }

        if (! $user || ! $user->is_active || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 60);

            $this->addError('identifier', 'These credentials do not match our records.');

            return;
        }

        RateLimiter::clear($key);

        Auth::login($user, $this->remember);

        session()->regenerate();

        if ($user->isAdmin()) {
            $this->redirect(route('admin.dashboard', absolute: false), navigate: false);
        } elseif ($user->isStaffOrAdmin()) {
            $this->redirect(route('front-desk', absolute: false), navigate: false);
        } else {
            $this->redirect(
                session()->has('resume_booking') ? route('customer.book', absolute: false) : route('home', absolute: false),
                navigate: false,
            );
        }
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }
}
