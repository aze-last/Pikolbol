<div class="space-y-6 min-w-0">

    @if (session('status'))
        <div class="rounded-md bg-green-100 p-2 text-green-800 max-w-md mb-4">{{ session('status') }}</div>
    @endif

    @error('account')
        <div class="rounded-md bg-red-100 p-2 text-red-800 max-w-md mb-4">{{ $message }}</div>
    @enderror

    <!-- Create Account Form -->
    <div class="rounded-md p-4 min-h-11">
        <h3 class="text-base font-semibold mb-4">Create Staff Account</h3>

        <form wire:submit="createAccount">
            <div class="space-y-3">
                <div>
                    <label class="block text-sm font-medium mb-1">Name</label>
                    <input type="text" wire:model.defer="name" class="text-base min-h-11 rounded border block w-full required" maxlength="100">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Phone</label>
                    <input type="text" wire:model.defer="phone" class="text-base min-h-11 rounded border block w-full" placeholder="0917-123-4567">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Email</label>
                    <input type="email" wire:model.defer="email" class="text-base min-h-11 rounded border block w-full" maxlength="255">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Role</label>
                    <select wire:model.defer="role" class="text-base min-h-11 rounded border block w-full">
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Password</label>
                    <input type="password" wire:model.defer="password" class="text-base min-h-11 rounded border block w-full" minlength="8" required>
                </div>
                <div>
                    <button type="submit" class="min-h-11 rounded border px-4 py-2 text-base font-medium w-full">Create Account</button>
                </div>
            </div>
        </form>
    </div>

    <!-- User List -->
    <div class="grid grid-cols-1 gap-2">
        @foreach ($users as $user)
            <div class="rounded-md p-3 min-h-11">
                <div class="flex items-center justify-between">
                    <span class="text-base">{{ $user->name }}</span>
                    <span class="text-xs {{ $user->role->value === 'admin' ? 'text-red-600' : 'text-green-600' }}">{{ $user->role->value }}</span>
                </div>
                <div class="mt-1 flex space-x-1">
                    @if ($user->id !== auth()->id())
                        <button wire:click="toggleActive({{$user->id}})" class="min-h-11 rounded border px-2 py-1 text-xs">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                    @endif
                    @can('admin-access')
                        <button wire:click="startResetPassword({{$user->id}})" class="min-h-11 rounded border px-2 py-1 text-xs text-blue-600">Reset</button>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>

    <!-- Mobile cards: shown on mobile, hidden on md+ -->
    <div class="md:hidden">
        @foreach ($users as $user)
            <div class="rounded-md p-3 mb-2">
                <div class="flex items-center justify-between">
                    <span class="text-base">{{ $user->name }}</span>
                    <span class="text-xs {{ $user->role->value === 'admin' ? 'text-red-600' : 'text-green-600' }}">{{ $user->role->value }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Desktop table: shown on md+, hidden on mobile -->
    <div class="hidden md:block">
        <table class="min-w-full rounded-md">
            <thead>
                <tr class="bg-gray-100 text-base">
                    <th class="p-2">Name</th>
                    <th class="p-2">Role</th>
                    <th class="p-2">Status</th>
                    <th class="p-2 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-b min-h-11 text-base">
                        <td class="p-2">{{ $user->name }}</td>
                        <td class="p-2">{{ $user->role->value }}</td>
                        <td class="p-2">{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                        <td class="p-2 text-center">
                            @if ($user->id !== auth()->id())
                                <button wire:click="toggleActive({{$user->id}})" class="rounded border px-2 py-1 text-xs">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Reset Password Panel -->
    @if ($resettingUserId !== null)
        <div class="fixed inset-0 bg-black/50 backdrop-blur z-50 flex items-center justify-center p-4">
            <div class="rounded-md p-6 max-w-sm w-full bg-white shadow-lg">
                <h2 class="text-xl font-semibold mb-4">Reset Password</h2>
                <p class="text-medium mb-6">Are you sure you want to reset the password for user ID {{ $resettingUserId }}?</p>

                <form wire:submit="resetPassword">
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium mb-1">New Password</label>
                            <input type="password" wire:model.defer="resetPasswordValue" class="text-base min-h-11 rounded border block w-full" minlength="8" required>
                        </div>
                        <div>
                            <button type="submit" class="min-h-11 rounded border px-4 py-2 text-base font-medium w-full">Reset Password</button>
                        </div>
                    </div>
                </form>

                <button class="mt-3 rounded border px-4 py-2 text-base w-full" wire:click="startResetPassword(null)">Cancel</button>
            </div>
        </div>
    @endif

</div>