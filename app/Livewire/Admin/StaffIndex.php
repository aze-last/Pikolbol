<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AvatarService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class StaffIndex extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $role = 'staff';

    public string $password = '';

    public ?int $editingUserId = null;

    public string $editName = '';

    public string $editPhone = '';

    public string $editEmail = '';

    public string $editRole = 'staff';

    /** @var TemporaryUploadedFile|null */
    public $editAvatar = null;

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

        try {
            $normalizedPhone = PhoneNormalizer::normalize($this->phone);
        } catch (InvalidArgumentException $e) {
            $this->addError('phone', $e->getMessage());

            return;
        }

        if (User::query()->where('phone', $normalizedPhone)->exists()) {
            $this->addError('phone', 'Phone number is already registered.');

            return;
        }

        $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255|unique:users,email',
            'role' => 'required|in:staff,admin',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $this->name,
            'phone' => $normalizedPhone,
            'email' => $this->email !== '' ? strtolower(trim($this->email)) : null,
            'role' => UserRole::from($this->role),
            'password' => $this->password,
            'is_active' => true,
        ]);

        $auditLogger->log(auth()->user(), 'staff.created', $user, null, $user->only(['name', 'phone', 'email', 'role', 'is_active']));

        $this->name = '';
        $this->phone = '';
        $this->email = '';
        $this->role = 'staff';
        $this->password = '';

        session()->flash('status', 'Staff account created successfully.');
    }

    public function startEdit(?int $userId): void
    {
        $this->authorizeAdmin();

        if ($userId === null) {
            $this->editingUserId = null;
            $this->editAvatar = null;
            $this->resetValidation(['editName', 'editPhone', 'editEmail', 'editRole', 'editAvatar']);

            return;
        }

        $user = User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->findOrFail($userId);
        Gate::authorize('updateProfile', $user);

        $this->editingUserId = $user->id;
        $this->editName = (string) $user->name;
        $this->editPhone = (string) $user->phone;
        $this->editEmail = (string) ($user->email ?? '');
        $this->editRole = $user->role->value;
        $this->editAvatar = null;
        $this->resetValidation(['editName', 'editPhone', 'editEmail', 'editRole', 'editAvatar']);
    }

    public function saveEdit(AvatarService $avatars, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();
        abort_if($this->editingUserId === null, 404);

        $user = User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->findOrFail($this->editingUserId);
        Gate::authorize('updateProfile', $user);

        $this->validate([
            'editName' => ['required', 'string', 'max:100'],
            'editPhone' => ['required', 'string', 'max:30'],
            'editEmail' => ['nullable', 'email', 'max:255'],
            'editRole' => ['required', 'in:staff,admin'],
            'editAvatar' => ['nullable', 'file', 'max:2048'],
        ]);

        try {
            $normalizedPhone = PhoneNormalizer::normalize($this->editPhone);
        } catch (InvalidArgumentException $e) {
            $this->addError('editPhone', $e->getMessage());

            return;
        }

        if (User::query()->where('phone', $normalizedPhone)->where('id', '!=', $user->id)->exists()) {
            $this->addError('editPhone', 'Phone number is already registered.');

            return;
        }

        $cleanEmail = trim($this->editEmail) !== '' ? strtolower(trim($this->editEmail)) : null;
        if ($cleanEmail !== null && User::query()->where('email', $cleanEmail)->where('id', '!=', $user->id)->exists()) {
            $this->addError('editEmail', 'Email address is already in use.');

            return;
        }

        // Last-admin guard: prevent demoting the last active admin
        if (
            $user->isAdmin()
            && $user->is_active
            && $this->editRole !== 'admin'
            && User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() <= 1
        ) {
            $this->addError('editRole', 'Cannot remove the last active admin.');

            return;
        }

        $before = $user->only(['name', 'phone', 'email', 'role', 'avatar_path']);

        if ($this->editAvatar !== null) {
            try {
                $user->avatar_path = $avatars->store($this->editAvatar, $user->avatar_path);
                $this->editAvatar = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('editAvatar', $e->getMessage());

                return;
            }
        }

        $user->name = trim($this->editName);
        $user->phone = $normalizedPhone;
        $user->email = $cleanEmail;
        $user->role = UserRole::from($this->editRole);
        $user->save();

        $auditLogger->log(
            auth()->user(),
            'staff.updated',
            $user,
            $before,
            $user->fresh()->only(['name', 'phone', 'email', 'role', 'avatar_path'])
        );

        $this->editingUserId = null;
        session()->flash('status', 'Staff profile updated.');
    }

    public function toggleActive(int $userId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        if ($userId === auth()->id()) {
            $this->addError('account', 'You cannot deactivate your own account.');

            return;
        }

        $user = User::findOrFail($userId);

        if ($user->isAdmin() && $user->is_active && User::query()->where('role', UserRole::Admin)->where('is_active', true)->count() <= 1) {
            $this->addError('account', 'Cannot deactivate the last active admin.');

            return;
        }

        $before = $user->only(['name', 'phone', 'email', 'role', 'is_active']);
        $user->is_active = ! $user->is_active;
        $user->save();

        $after = $user->fresh()->only(['name', 'phone', 'email', 'role', 'is_active']);

        $auditLogger->log(auth()->user(), 'staff.toggled', $user, $before, $after);
    }

    public function sendResetLink(int $userId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $user = User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->findOrFail($userId);

        if (! $user->email) {
            $this->addError('account', 'Add an email address to this staff account before sending a reset link.');

            return;
        }

        Password::broker()->sendResetLink(['email' => $user->email]);
        $auditLogger->log(auth()->user(), 'staff.reset_link_sent', $user, null, ['email' => $user->email]);

        session()->flash('status', 'Password reset link sent to '.$user->email.'.');
    }

    public function render(): View
    {
        return view('livewire.admin.staff-index', [
            'users' => User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->orderBy('name')->get(),
        ]);
    }
}
