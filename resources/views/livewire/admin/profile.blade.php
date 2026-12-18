<div class="max-w-4xl space-y-6 min-w-0">
    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 flex items-center gap-4">
        @if ($user->avatarUrl())
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-14 w-14 rounded-full object-cover border border-[var(--line)] shrink-0">
        @else
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-[var(--court)] text-[var(--ball)] text-lg font-extrabold shrink-0">
                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>
        @endif
        <div class="min-w-0">
            <h1 class="font-[family-name:var(--font-display)] text-xl font-extrabold tracking-[-0.02em] text-[var(--ink)] truncate">My Profile</h1>
            <p class="text-sm text-[var(--ink-soft)] truncate">{{ ucfirst($user->role->value) }} &bull; {{ $user->phone }}</p>
        </div>
    </div>

    @if (session('profile_status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('profile_status') }}
        </div>
    @endif

    {{-- Profile Details + Avatar + Email Confirmation --}}
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Account Details</h2>
            <button type="submit" form="admin-profile-form" class="min-h-11 rounded-full bg-[var(--court)] px-6 text-sm font-bold text-white hover:bg-[var(--court-dark)]">
                Save Profile
            </button>
        </div>

        <form id="admin-profile-form" wire:submit="saveProfile" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="profName" class="block text-sm font-medium text-[var(--ink)] mb-1">Full name</label>
                <input id="profName" type="text" wire:model.defer="name" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" required>
                @error('name') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profPhone" class="block text-sm font-medium text-[var(--ink)] mb-1">Mobile phone</label>
                <input id="profPhone" type="tel" wire:model.defer="phone" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" required>
                @error('phone') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profEmail" class="block text-sm font-medium text-[var(--ink)] mb-1">Email address</label>
                <input id="profEmail" type="email" wire:model.defer="email" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                @if ($user->pending_email)
                    <p class="mt-1 text-xs text-[var(--amber-ink)]">Pending confirmation: {{ $user->pending_email }}</p>
                @endif
                @error('email') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profAvatar" class="block text-sm font-medium text-[var(--ink)] mb-1">Avatar (JPEG/PNG/WebP, max 2 MB)</label>
                <input id="profAvatar" type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 py-2 text-sm text-[var(--ink)]">
                @error('avatar') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>
        </form>
    </section>

    {{-- Change Password --}}
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <h2 class="text-base font-bold text-[var(--ink)]">Change Password</h2>
        <p class="text-xs text-[var(--ink-soft)]">Changing your password signs out all other active sessions.</p>

        <form wire:submit="changePassword" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="curPass" class="block text-sm font-medium text-[var(--ink)] mb-1">Current password</label>
                <input id="curPass" type="password" wire:model.defer="currentPassword" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" required>
                @error('currentPassword') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPass" class="block text-sm font-medium text-[var(--ink)] mb-1">New password</label>
                <input id="newPass" type="password" wire:model.defer="newPassword" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" minlength="8" required>
                @error('newPassword') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPassConf" class="block text-sm font-medium text-[var(--ink)] mb-1">Confirm new password</label>
                <input id="newPassConf" type="password" wire:model.defer="newPasswordConfirmation" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" minlength="8" required>
            </div>

            <div class="sm:col-span-3 flex justify-end">
                <button type="submit" class="min-h-11 rounded-full border border-[var(--court)] bg-[var(--paper)] px-6 text-sm font-bold text-[var(--court)] hover:bg-[var(--mist)]">
                    Update Password
                </button>
            </div>
        </form>
    </section>

    {{-- Optional TOTP 2FA --}}
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-[var(--ink)]">Two-Factor Authentication (TOTP)</h2>
                <p class="text-xs text-[var(--ink-soft)]">Optional authenticator app protection for your account.</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->hasTwoFactorEnabled() ? 'bg-[var(--ball-tint)] text-[var(--ink)]' : 'bg-[var(--mist)] text-[var(--ink-soft)]' }}">
                {{ $user->hasTwoFactorEnabled() ? 'Enabled' : 'Off' }}
            </span>
        </div>

        @if ($user->hasTwoFactorEnabled())
            <button type="button" wire:click="disableTwoFactor" class="min-h-11 rounded-full border border-[var(--clay)] px-5 text-sm font-bold text-[var(--clay-ink)] hover:bg-[var(--clay-tint)]">
                Disable 2FA
            </button>
        @elseif ($pendingTotpSecret !== '')
            <div class="rounded-xl border border-[var(--line)] bg-[var(--paper)] p-4 space-y-3">
                <p class="text-xs text-[var(--ink-soft)]">Add this secret key to Google Authenticator, 1Password, or Authy, then enter the 6-digit code:</p>
                <p class="font-mono text-sm font-bold text-[var(--ink)] select-all break-all">{{ $pendingTotpSecret }}</p>
                <p class="text-[11px] font-mono text-[var(--ink-soft)] break-all">{{ $totpUri }}</p>
                <form wire:submit="confirmTwoFactorSetup" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="totpCode" class="block text-xs font-medium text-[var(--ink)] mb-1">6-digit code</label>
                        <input id="totpCode" type="text" inputmode="numeric" maxlength="6" wire:model.defer="totpCode" class="min-h-11 w-40 rounded-xl border border-[var(--line)] bg-[var(--card)] px-3 font-mono text-base text-[var(--ink)]" required>
                        @error('totpCode') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="min-h-11 rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white">
                        Confirm 2FA
                    </button>
                </form>
            </div>
        @else
            <button type="button" wire:click="beginTwoFactorSetup" class="min-h-11 rounded-full bg-[var(--court)] px-5 text-sm font-bold text-white hover:bg-[var(--court-dark)]">
                Set Up Authenticator 2FA
            </button>
        @endif
    </section>

    {{-- Active Sessions --}}
    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-[var(--ink)]">Active Sessions</h2>
                <p class="text-xs text-[var(--ink-soft)]">Devices currently signed in to your account.</p>
            </div>
            <button type="button" wire:click="signOutOtherSessions" class="min-h-11 rounded-full border border-[var(--line)] bg-[var(--paper)] px-4 text-xs font-bold text-[var(--ink)] hover:border-[var(--court)]">
                Sign out other sessions
            </button>
        </div>

        <div class="divide-y divide-[var(--line)]">
            @forelse ($sessions as $sess)
                <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <p class="font-semibold text-[var(--ink)] truncate">
                            {{ $sess['ip_address'] }}
                            @if ($sess['is_current'])
                                <span class="ml-1.5 rounded-full bg-[var(--ball-tint)] px-2 py-0.5 text-[10px] font-bold text-[var(--ink)]">Current</span>
                            @endif
                        </p>
                        <p class="text-[var(--ink-soft)] truncate">{{ $sess['user_agent'] }}</p>
                    </div>
                    <span class="shrink-0 tabular-nums text-[var(--ink-soft)]">{{ $sess['last_active'] }}</span>
                </div>
            @empty
                <p class="py-3 text-xs text-[var(--ink-soft)]">No database sessions recorded.</p>
            @endforelse
        </div>
    </section>
</div>
