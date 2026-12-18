<?php

namespace App\Livewire\Admin;

use App\Services\AuditLogger;
use App\Services\AvatarService;
use App\Services\SiteSettingService;
use App\Support\PhoneNormalizer;
use App\Support\Totp;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Profile extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** @var TemporaryUploadedFile|null */
    public $avatar = null;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public string $pendingTotpSecret = '';

    public string $totpCode = '';

    protected function authorizeStaffOrAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        $this->name = (string) $user->name;
        $this->phone = (string) $user->phone;
        $this->email = (string) ($user->email ?? '');
    }

    public function saveProfile(AvatarService $avatars, AuditLogger $auditLogger): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        Gate::authorize('updateProfile', $user);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'avatar' => ['nullable', 'file', 'max:2048'],
        ]);

        try {
            $normalizedPhone = PhoneNormalizer::normalize($this->phone);
        } catch (InvalidArgumentException $e) {
            $this->addError('phone', $e->getMessage());

            return;
        }

        if ($user->newQuery()->where('phone', $normalizedPhone)->where('id', '!=', $user->id)->exists()) {
            $this->addError('phone', 'Phone number is already registered.');

            return;
        }

        $cleanEmail = trim($this->email) !== '' ? strtolower(trim($this->email)) : null;
        if ($cleanEmail !== null && $user->newQuery()->where('email', $cleanEmail)->where('id', '!=', $user->id)->exists()) {
            $this->addError('email', 'Email address is already in use.');

            return;
        }

        $before = $user->only(['name', 'phone', 'email', 'avatar_path', 'pending_email']);
        $user->name = trim($this->name);
        $user->phone = $normalizedPhone;

        if ($this->avatar !== null) {
            try {
                $user->avatar_path = $avatars->store($this->avatar, $user->avatar_path);
                $this->avatar = null;
            } catch (InvalidArgumentException $e) {
                $this->addError('avatar', $e->getMessage());

                return;
            }
        }

        $emailChangeRequested = false;
        if ($cleanEmail !== null && $cleanEmail !== strtolower((string) ($user->email ?? ''))) {
            $token = Str::random(64);
            $user->pending_email = $cleanEmail;
            $user->pending_email_token = hash('sha256', $token);
            $user->pending_email_expires_at = CarbonImmutable::now('UTC')->addHours(24);
            $emailChangeRequested = true;

            $confirmUrl = route('admin.profile.confirm-email', ['token' => $token]);
            $venueName = app(SiteSettingService::class)->venueName();
            Mail::raw(
                "Confirm your email change on {$venueName}:\n\n{$confirmUrl}\n\nThis link expires in 24 hours.",
                static function ($message) use ($cleanEmail): void {
                    $message->to($cleanEmail)->subject('Confirm your email address change');
                }
            );
        } elseif ($cleanEmail === null && $user->email !== null) {
            $user->email = null;
            $user->pending_email = null;
            $user->pending_email_token = null;
            $user->pending_email_expires_at = null;
        }

        $user->save();

        $auditLogger->log(
            $user,
            'profile.updated',
            $user,
            $before,
            $user->fresh()->only(['name', 'phone', 'email', 'avatar_path', 'pending_email'])
        );

        $this->phone = $user->phone;
        $this->email = (string) ($user->email ?? '');

        session()->flash(
            'profile_status',
            $emailChangeRequested
                ? 'Profile saved. A confirmation link was sent to '.$user->pending_email.'.'
                : 'Profile updated.'
        );
    }

    public function changePassword(AuditLogger $auditLogger): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        Gate::authorize('updateProfile', $user);

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
        ]);

        if (! Hash::check($this->currentPassword, (string) $user->password)) {
            $this->addError('currentPassword', 'Current password is incorrect.');

            return;
        }

        $user->password = $this->newPassword;
        $user->save();

        // Invalidate all other active sessions for this user.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', session()->getId())
            ->delete();

        $auditLogger->log($user, 'profile.password_changed', $user, null, ['other_sessions_invalidated' => true]);

        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';

        session()->flash('profile_status', 'Password changed and other active sessions signed out.');
    }

    public function beginTwoFactorSetup(): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        Gate::authorize('updateProfile', $user);

        $secret = Totp::generateSecret();
        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = null;
        $user->save();

        $this->pendingTotpSecret = $secret;
        $this->totpCode = '';
    }

    public function confirmTwoFactorSetup(AuditLogger $auditLogger): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        Gate::authorize('updateProfile', $user);

        $this->validate([
            'totpCode' => ['required', 'string', 'size:6'],
        ]);

        $secret = (string) ($user->two_factor_secret ?? '');
        if ($secret === '' || ! Totp::verify($secret, $this->totpCode)) {
            $this->addError('totpCode', 'Invalid 6-digit authenticator code.');

            return;
        }

        $user->two_factor_confirmed_at = CarbonImmutable::now('UTC');
        $user->save();

        $auditLogger->log($user, 'profile.two_factor_enabled', $user, null, ['two_factor_enabled' => true]);

        $this->pendingTotpSecret = '';
        $this->totpCode = '';
        session()->flash('profile_status', 'Two-factor authentication enabled.');
    }

    public function disableTwoFactor(AuditLogger $auditLogger): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();
        Gate::authorize('updateProfile', $user);

        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        $auditLogger->log($user, 'profile.two_factor_disabled', $user, ['two_factor_enabled' => true], ['two_factor_enabled' => false]);

        $this->pendingTotpSecret = '';
        $this->totpCode = '';
        session()->flash('profile_status', 'Two-factor authentication disabled.');
    }

    public function signOutOtherSessions(AuditLogger $auditLogger): void
    {
        $this->authorizeStaffOrAdmin();
        $user = auth()->user();

        $deleted = DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', session()->getId())
            ->delete();

        $auditLogger->log($user, 'profile.other_sessions_revoked', $user, null, ['revoked_count' => $deleted]);
        session()->flash('profile_status', 'Signed out of other sessions.');
    }

    public function render(): View
    {
        $user = auth()->user();
        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($row): array {
                return [
                    'id' => (string) $row->id,
                    'ip_address' => (string) ($row->ip_address ?? 'Unknown'),
                    'user_agent' => Str::limit((string) ($row->user_agent ?? 'Unknown browser'), 72),
                    'last_active' => CarbonImmutable::createFromTimestamp((int) $row->last_activity, 'Asia/Manila')->format('M j, g:i A'),
                    'is_current' => (string) $row->id === session()->getId(),
                ];
            })
            ->all();

        $totpUri = $this->pendingTotpSecret !== ''
            ? Totp::provisioningUri(app(SiteSettingService::class)->venueName(), (string) ($user->email ?: $user->phone), $this->pendingTotpSecret)
            : '';

        return view('livewire.admin.profile', [
            'user' => $user,
            'sessions' => $sessions,
            'totpUri' => $totpUri,
        ]);
    }
}
