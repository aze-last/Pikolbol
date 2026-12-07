<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PhoneNormalizer;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class StaffIndex extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $role = 'staff';

    public string $password = '';

    public ?int $resettingUserId = null;

    public string $resetPasswordValue = '';

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function createAccount(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        // Normalize phone
        try {
            $normalizedPhone = PhoneNormalizer::normalize($this->phone);
        } catch (\InvalidArgumentException $e) {
            $this->addError('phone', $e->getMessage());

            return;
        }

        // Check uniqueness
        if (User::query()->where('phone', $normalizedPhone)->exists()) {
            $this->addError('phone', 'Phone number is already registered.');

            return;
        }

        // Validate fields
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255|unique:users,email',
            'role' => 'required|in:staff,admin',
            'password' => 'required|string|min:8',
        ]);

        // Create user
        $user = User::create([
            'name' => $this->name,
            'phone' => $normalizedPhone,
            'email' => $this->email !== '' ? $this->email : null,
            'role' => UserRole::from($this->role),
            'password' => $this->password,
            'is_active' => true,
        ]);

        // Log audit (NEVER log password!)
        $auditLogger->log(auth()->user(), 'staff.created', $user, null, $user->only(['name', 'phone', 'email', 'role', 'is_active']));

        // Reset form
        $this->name = '';
        $this->phone = '';
        $this->email = '';
        $this->role = 'staff';
        $this->password = '';

        // Flash status
        session()->flash('status', 'Staff account created successfully.');
    }

    public function toggleActive(int $userId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        // Prevent self-deactivation
        if ($userId === auth()->id()) {
            $this->addError('account', 'You cannot deactivate your own account.');

            return;
        }

        $user = User::findOrFail($userId);

        // Prevent deactivating last active admin
        if ($user->isAdmin() && $user->is_active && User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() <= 1) {
            $this->addError('account', 'Cannot deactivate the last active admin.');

            return;
        }

        // Capture before and flip is_active
        $before = $user->only(['name', 'phone', 'email', 'role', 'is_active']);
        $user->is_active = ! $user->is_active;
        $user->save();

        $after = $user->fresh()->only(['name', 'phone', 'email', 'role', 'is_active']);

        // Log audit
        $auditLogger->log(auth()->user(), 'staff.toggled', $user, $before, $after);
    }

    public function startResetPassword(int $userId): void
    {
        $this->authorizeAdmin();

        $this->resettingUserId = $userId;
        $this->resetPasswordValue = '';
    }

    public function resetPassword(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        // Validate
        $this->validate([
            'resettingUserId' => 'required|integer|exists:users,id',
            'resetPasswordValue' => 'required|string|min:8',
        ]);

        $user = User::findOrFail($this->resettingUserId);

        // Update password
        $user->password = $this->resetPasswordValue;
        $user->save();

        // Log audit (NO plaintext password in after data!)
        $auditLogger->log(auth()->user(), 'staff.password_reset', $user, null, ['password_reset' => true]);

        // Reset form state
        $this->resettingUserId = null;
        $this->resetPasswordValue = '';

        // Flash status
        session()->flash('status', 'Staff password reset successfully.');
    }

    public function render(): View
    {
        return view('livewire.admin.staff-index', [
            'users' => User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->orderBy('name')->get(),
        ]);
    }
}
