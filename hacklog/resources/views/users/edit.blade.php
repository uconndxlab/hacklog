@extends('layouts.app')

@section('title', 'Edit User - ' . $user->name)

@section('content')
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li>
                <a href="{{ route('users.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">Users</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li>
                <a href="{{ route('users.show', $user) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">{{ $user->name }}</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Edit</li>
        </ol>
    </nav>

    <div class="max-w-2xl">
        {{-- Page Header --}}
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Edit User</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Update user nicknames, role, and status</p>
        </div>

        {{-- Form Card --}}
        <div class="hl-card">
            <div class="hl-card-body p-5">
                <form action="{{ route('users.update', $user) }}" method="POST" autocomplete="off" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @if(config('hacklog_auth.driver') === 'entra')
                        {{-- Entra Authentication: Show NetID --}}
                        <div>
                            <label class="hl-label">NetID</label>
                            <input
                                type="text"
                                class="hl-input font-mono bg-zinc-50 dark:bg-zinc-900/60"
                                value="{{ $user->netid }}"
                                readonly>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">NetID cannot be changed</p>
                        </div>

                        <div>
                            <label class="hl-label">Name</label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    class="hl-input flex-1 bg-zinc-50 dark:bg-zinc-900/60"
                                    value="{{ $user->name }}"
                                    readonly>
                                <button type="submit" name="refresh_ldap" value="1" class="hl-btn hl-btn-secondary shrink-0">
                                    Refresh from Directory
                                </button>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Name is managed via directory lookup</p>
                        </div>

                        <div>
                            <label class="hl-label">Email</label>
                            <input
                                type="email"
                                class="hl-input bg-zinc-50 dark:bg-zinc-900/60"
                                value="{{ $user->email }}"
                                readonly>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Email is managed via directory lookup</p>
                        </div>
                    @else
                        {{-- Local Authentication: Editable fields --}}
                        <div>
                            <label for="name" class="hl-label">Name</label>
                            <input
                                type="text"
                                class="hl-input @error('name') !border-red-500 @enderror"
                                id="name"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                autocomplete="off"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                required>
                            @error('name')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="hl-label">Email</label>
                            <input
                                type="email"
                                class="hl-input @error('email') !border-red-500 @enderror"
                                id="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                autocomplete="off"
                                data-lpignore="true"
                                data-1p-ignore="true"
                                required>
                            @error('email')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="hl-label">New Password</label>
                                <input
                                    type="password"
                                    class="hl-input @error('password') !border-red-500 @enderror"
                                    id="password"
                                    name="password"
                                    autocomplete="new-password"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    readonly
                                    onfocus="this.removeAttribute('readonly');">
                                @error('password')
                                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                                @enderror
                                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Leave blank to keep current password. Minimum 8 characters if changing.</p>
                            </div>

                            <div>
                                <label for="password_confirmation" class="hl-label">Confirm New Password</label>
                                <input
                                    type="password"
                                    class="hl-input"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    data-lpignore="true"
                                    data-1p-ignore="true"
                                    readonly
                                    onfocus="this.removeAttribute('readonly');">
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="nicknames" class="hl-label">Nicknames</label>
                        <input
                            type="text"
                            class="hl-input @error('nicknames') !border-red-500 @enderror"
                            id="nicknames"
                            name="nicknames"
                            value="{{ old('nicknames', $user->nicknamesAsString()) }}"
                            autocomplete="off"
                            data-lpignore="true"
                            data-1p-ignore="true">
                        @error('nicknames')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Optional. Comma-separated. Used when searching for this user.</p>
                    </div>

                    <div>
                        <label for="role" class="hl-label">Role</label>
                        <select
                            class="hl-select @error('role') !border-red-500 @enderror"
                            id="role"
                            name="role"
                            required>
                            <option value="team" {{ old('role', $user->role) == 'team' ? 'selected' : '' }}>Team (Internal staff, sees all projects)</option>
                            <option value="client" {{ old('role', $user->role) == 'client' ? 'selected' : '' }}>Client (External user, sees only shared projects)</option>
                            <option value="admin" {{ old('role', $user->role) == 'admin' ? 'selected' : '' }}>Admin (Full system access)</option>
                        </select>
                        @error('role')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Role determines default project visibility</p>
                    </div>

                    <div class="pt-1">
                        <label for="active" class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900"
                                id="active"
                                name="active"
                                {{ old('active', $user->active) ? 'checked' : '' }}>
                            <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">Active</span>
                        </label>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Inactive users cannot log in</p>
                    </div>

                    @error('refresh_ldap')
                        <div class="hl-flash hl-flash-warning !mb-0">
                            <div class="hl-flash-body">{{ $message }}</div>
                        </div>
                    @enderror

                    <div class="flex items-center gap-2 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="submit" class="hl-btn hl-btn-primary">
                            Update User
                        </button>
                        <a href="{{ route('users.index') }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Info Card --}}
        <div class="hl-card mt-4">
            <div class="hl-card-body">
                @if(config('hacklog_auth.driver') === 'entra')
                    <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-1.5">Directory Integration</h6>
                    <p class="text-[13px] text-zinc-600 dark:text-zinc-400 m-0 leading-relaxed">
                        Name and email are automatically managed through the University directory.
                        Click "Refresh from Directory" to update these fields with the latest information.
                        Nicknames, role, and active status can be changed manually.
                    </p>
                @else
                    <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-1.5">User Management</h6>
                    <p class="text-[13px] text-zinc-600 dark:text-zinc-400 m-0 leading-relaxed">
                        Update the user's information, role, and active status.
                        Leave the password fields blank to keep the current password.
                    </p>
                @endif
            </div>
        </div>
    </div>
@endsection
