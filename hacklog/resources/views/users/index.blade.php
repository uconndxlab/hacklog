@extends('layouts.app')

@section('title', 'Users')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Users</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $users->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Manage team members, roles, and access</p>
        </div>
        <a href="{{ route('users.create') }}" class="hl-btn hl-btn-primary hl-btn-sm">
            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M8 3v10M3 8h10"/>
            </svg>
            Create User
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="hl-card px-3.5 py-2.5 mb-5">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-2 flex-1 min-w-[220px] max-w-sm">
                <label for="search" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Search</label>
                <input
                    type="text"
                    class="hl-input !py-1.5 !text-[13px]"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Name, nickname, NetID, or email">
            </div>

            <div class="flex items-center gap-1.5">
                <label for="role" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Role</label>
                <select class="hl-select !w-auto !py-1.5 !text-[13px]" id="role" name="role" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="team" {{ request('role') === 'team' ? 'selected' : '' }}>Team</option>
                    <option value="client" {{ request('role') === 'client' ? 'selected' : '' }}>Client</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5">
                <label for="status" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Status</label>
                <select class="hl-select !w-auto !py-1.5 !text-[13px]" id="status" name="status" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5 ml-auto">
                <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm">Apply</button>
                <a href="{{ route('users.index') }}" class="hl-btn hl-btn-ghost hl-btn-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Users Table --}}
    <div class="hl-table-wrap">
        <table class="hl-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>NetID</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Activity</th>
                    <th>Joined</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <a href="{{ route('users.show', $user) }}" class="font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                {{ $user->name }}
                            </a>
                            @if(!empty($user->nicknames))
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $user->nicknamesAsString() }}</div>
                            @endif
                        </td>
                        <td>
                            @if($user->netid)
                                <span class="font-mono text-xs text-zinc-600 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">{{ $user->netid }}</span>
                            @else
                                <span class="text-zinc-400 dark:text-zinc-600">—</span>
                            @endif
                        </td>
                        <td class="text-zinc-600 dark:text-zinc-300">{{ $user->email }}</td>
                        <td>
                            <span class="hl-badge
                                @if($user->isAdmin()) hl-badge-red
                                @elseif($user->isClient()) hl-badge-indigo
                                @else hl-badge-zinc
                                @endif">
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td>
                            @if($user->isActive())
                                <span class="hl-badge hl-badge-emerald">Active</span>
                            @else
                                <span class="hl-badge hl-badge-amber">Inactive</span>
                            @endif
                        </td>
                        <td>
                            @if($user->most_recent_activity)
                                <span class="text-zinc-500 dark:text-zinc-400 text-[13px]" title="{{ $user->most_recent_activity->format('M j, Y g:i A') }}">
                                    {{ $user->most_recent_activity->diffForHumans() }}
                                </span>
                            @else
                                <span class="text-zinc-400 dark:text-zinc-500 italic text-[13px]">Never</span>
                            @endif
                        </td>
                        <td class="text-zinc-500 dark:text-zinc-400 text-[13px] tabular-nums whitespace-nowrap">
                            {{ $user->created_at->format('M j, Y') }}
                        </td>
                        <td class="text-right">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <a href="{{ route('users.edit', $user) }}" class="hl-btn hl-btn-secondary hl-btn-sm">
                                    Edit
                                </a>
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete {{ $user->name }} ({{ $user->netid }})? This action cannot be undone and will remove all task assignments.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-zinc-500 dark:text-zinc-400 py-10">
                            No users found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
