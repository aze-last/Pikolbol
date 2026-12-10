<?php

namespace App\Livewire\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Register extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $key = 'register|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', 'Too many registration attempts. Please try again later.');

            return;
        }
        RateLimiter::hit($key, 60);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        try {
            $normalizedPhone = (new PhoneNormalizer)->normalize($validated['phone']);
        } catch (\InvalidArgumentException) {
            $this->addError('phone', 'Please enter a valid Philippine mobile number.');

            return;
        }

        if (User::query()->where('phone', $normalizedPhone)->exists()) {
            $this->addError('phone', 'That mobile number is already registered.');

            return;
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'phone' => $normalizedPhone,
            'email' => trim((string) ($validated['email'] ?? '')) !== '' ? strtolower(trim((string) $validated['email'])) : null,
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Player,
            'is_active' => true,
        ]);

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute(
            session()->has('resume_booking') ? 'customer.book' : 'home',
            navigate: false,
        );
    }

    public function render(): View
    {
        return view('livewire.auth.register');
    }
}
