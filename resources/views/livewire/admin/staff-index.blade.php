<div
    class="space-y-6 min-w-0"
    x-effect="document.body.style.overflow = @json($resettingUserId !== null) ? 'hidden' : ''"
>
    @if (session('status'))
        <div role="status" class="rounded-xl border border-[var(--court)]/30 bg-[var(--court)]/10 px-4 py-3 text-sm font-medium text-[var(--court-dark)]">
            {{ session('status') }}
        </div>
    @endif

    @error('account')
        <div role="alert" class="rounded-xl border border-[var(--clay)]/40 bg-[var(--clay)]/10 px-4 py-3 text-sm font-medium text-[var(--clay-ink)]">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4">
        <h1 class="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight text-[var(--ink)]">Staff &amp; Admin Accounts</h1>
        <p class="text-sm text-[var(--ink-soft)]">Create counter staff or admin logins, deactivate access, or reset passwords.</p>
    </div>

    <section class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 sm:p-5 space-y-4">
        <h2 class="text-base font-bold text-[var(--ink)]">Create Staff Account</h2>

        <form wire:submit="createAccount" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div>
                <label for="staffName" class="block text-sm font-medium text-[var(--ink)] mb-1">Name</label>
                <input id="staffName" type="text" wire:model.defer="name" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="100" required>
                @error('name') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="staffPhone" class="block text-sm font-medium text-[var(--ink)] mb-1">Phone</label>
                <input id="staffPhone" type="tel" inputmode="tel" wire:model.defer="phone" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" placeholder="09171234567" required>
                @error('phone') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="staffEmail" class="block text-sm font-medium text-[var(--ink)] mb-1">Email</label>
                <input id="staffEmail" type="email" wire:model.defer="email" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" maxlength="255">
                @error('email') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="staffRole" class="block text-sm font-medium text-[var(--ink)] mb-1">Role</label>
                <select id="staffRole" wire:model.defer="role" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]">
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
                @error('role') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="staffPassword" class="block text-sm font-medium text-[var(--ink)] mb-1">Password</label>
                <input id="staffPassword" type="password" wire:model.defer="password" class="min-h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-base text-[var(--ink)]" minlength="8" required>
                @error('password') <p class="mt-1 text-xs text-[var(--clay-ink)]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-end">
                <button type="submit" class="min-h-11 w-full rounded-full bg-[var(--court)] px-5 text-sm font-semibold text-white sm:hover:bg-[var(--court-dark)]">
                    Create Account
                </button>
            </div>
        </form>
    </section>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        @foreach ($users as $user)
            <article class="rounded-2xl border border-[var(--line)] bg-[var(--card)] p-4 space-y-2.5 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-base font-bold text-[var(--ink)] truncate">{{ $user->name }}</p>
                        <p class="text-xs text-[var(--ink-soft)] tabular-nums truncate">{{ $user->phone }} &middot; {{ $user->is_active ? 'Active' : 'Inactive' }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->role->value === 'admin' ? 'bg-[var(--clay)]/15 text-[var(--clay-ink)]' : 'bg-[var(--court)]/15 text-[var(--court-dark)]' }}">
                        {{ ucfirst($user->role->value) }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($user->id !== auth()->id())
                        <button type="button" wire:click="toggleActive({{ $user->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--ink)]">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                    @endif
                    @can('admin-access')
                        <button type="button" wire:click="startResetPassword({{ $user->id }})" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 text-xs font-semibold text-[var(--sky-ink)]">Reset password</button>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--card)]">
        <table class="w-full border-collapse text-left text-sm">
            <thead class="border-b border-[var(--line)] bg-[var(--paper)] text-xs font-semibold uppercase tracking-[0.06em] text-[var(--ink-soft)]">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line)]">
                @foreach ($users as $user)
                    <tr class="sm:hover:bg-[var(--paper)]">
                        <td class="px-4 py-3 font-medium text-[var(--ink)]">{{ $user->name }}</td>
                        <td class="px-4 py-3 tabular-nums text-[var(--ink-soft)]">{{ $user->phone }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $user->role->value === 'admin' ? 'bg-[var(--clay)]/15 text-[var(--clay-ink)]' : 'bg-[var(--court)]/15 text-[var(--court-dark)]' }}">
                                {{ ucfirst($user->role->value) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-[var(--ink)]">{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex gap-1.5">
                                @if ($user->id !== auth()->id())
                                    <button type="button" wire:click="toggleActive({{ $user->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--ink)]">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                @endif
                                @can('admin-access')
                                    <button type="button" wire:click="startResetPassword({{ $user->id }})" class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-semibold text-[var(--sky-ink)]">Reset password</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($resettingUserId !== null)
        <div class="fixed inset-0 bg-black/50 backdrop-blur z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="max-h-[90dvh] overflow-y-auto rounded-2xl border border-[var(--line)] p-6 max-w-sm w-full bg-[var(--card)] shadow-xl space-y-4">
                <h2 class="text-lg font-bold text-[var(--ink)]">Reset Password</h2>
                <p class="text-sm text-[var(--ink-soft)]">Set a new temporary password for account #{{ $resettingUserId }}.</p>

                <form wire:submit="resetPassword" class="space-y-3">
                    <div>
                        <label for="newStaffPassword" class="block text-sm font-medium text-[var(--ink)] mb-1">New Password</label>
                        <input id="newStaffPassword" type="password" wire:model.defer="resetPasswordValue" class="text-base min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-3 block w-full" minlength="8" required>
                    </div>
                    <button type="submit" class="min-h-11 rounded-xl bg-[var(--court)] px-4 text-sm font-semibold text-white w-full">Reset Password</button>
                </form>

                <button type="button" class="min-h-11 rounded-xl border border-[var(--line)] bg-[var(--paper)] px-4 text-sm font-semibold text-[var(--ink)] w-full" wire:click="startResetPassword(null)">Cancel</button>
            </div>
        </div>
    @endif
</div>
