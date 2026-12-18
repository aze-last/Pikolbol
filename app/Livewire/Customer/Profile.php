<?php

namespace App\Livewire\Customer;

use App\Models\User;
use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class Profile extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $skill_level = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $this->name = (string) $user->name;
        $this->phone = (string) ($user->phone ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->skill_level = $user->skill_level !== null ? (string) $user->skill_level : '';
    }

    public function saveProfile(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'skill_level' => ['nullable', 'numeric', 'min:1', 'max:6'],
        ]);

        try {
            $normalizedPhone = (new PhoneNormalizer)->normalize($validated['phone']);
        } catch (\InvalidArgumentException) {
            $this->addError('phone', 'Please enter a valid Philippine mobile number.');

            return;
        }

        if (User::query()->where('phone', $normalizedPhone)->where('id', '!=', $user->id)->exists()) {
            $this->addError('phone', 'That mobile number is already used by another account.');

            return;
        }

        $user->update([
            'name' => trim($validated['name']),
            'phone' => $normalizedPhone,
            'email' => trim((string) ($validated['email'] ?? '')) !== '' ? strtolower(trim((string) $validated['email'])) : null,
            'skill_level' => ($validated['skill_level'] ?? '') !== '' ? (float) $validated['skill_level'] : null,
        ]);

        session()->flash('profile_saved', 'Profile details updated.');
    }

    public function updatePassword(): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $validated = $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        session()->flash('password_saved', 'Password updated.');
    }

    public function render(): View
    {
        return view('livewire.customer.profile')
            ->title(app(SiteSettingService::class)->pageTitle('My Profile'));
    }
}
