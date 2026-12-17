@extends('layouts.app')

@section('title', $project->name . ' - Team & Sharing')

@section('content')
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'sharing'])

    <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-5">
        Assign team members responsible for this project and add external clients for collaboration.
    </p>

    @php
        $teamShares   = $shares->filter(fn($s) => $s->isUserShare() && $s->user && !$s->user->isClient());
        $clientShares = $shares->filter(fn($s) => $s->isUserShare() && $s->user && $s->user->isClient());
        $roleShares   = $shares->filter(fn($s) => $s->isRoleShare());

        $availableTeam    = $availableUsers->filter(fn($u) => !$u->isClient())->values();
        $availableClients = $availableUsers->filter(fn($u) => $u->isClient())->values();
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
            {{-- Explanation --}}
            <div class="hl-card bg-zinc-50/70 dark:bg-zinc-900/60">
                <div class="hl-card-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h2 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 m-0">Project Team</h2>
                                <span class="hl-badge hl-badge-zinc !text-[11px]">Admin / Team</span>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed m-0">
                                Team members and admins you assign here are explicitly responsible for the outcomes of this project.
                                Designate one person as project leader. Admins and team members already have system-wide access — adding them here designates ownership and surfaces them in the portfolio table view.
                            </p>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <h2 class="text-xs font-semibold text-zinc-900 dark:text-zinc-100 m-0">External Clients</h2>
                                <span class="hl-badge hl-badge-indigo !text-[11px]">Client</span>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed m-0">
                                Clients are external collaborators added for visibility into project progress.
                                They only see projects explicitly shared with them, and cannot access sharing settings, manage assignments, or view start dates.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Project Team --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Project Team</h2>
                    @if($teamShares->isNotEmpty())
                        <span class="hl-badge hl-badge-zinc tabular-nums">{{ $teamShares->count() }}</span>
                    @endif
                </div>
                @if($teamShares->isEmpty())
                    <div class="hl-card-body">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">
                            No team members explicitly assigned yet.
                            Admins and team members already have access — add them here to designate explicit responsibility for this project.
                        </p>
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($teamShares->sortByDesc('is_leader') as $share)
                            <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $share->user->name }}</span>
                                    @if($share->is_leader)
                                        <span class="hl-badge hl-badge-indigo !text-[11px]">Project Leader</span>
                                    @endif
                                    @if($share->user->isAdmin())
                                        <span class="hl-badge hl-badge-red !text-[11px]">Admin</span>
                                    @else
                                        <span class="hl-badge hl-badge-zinc !text-[11px]">Team</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('projects.shares.update', [$project, $share->id]) }}" class="m-0">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_leader" value="{{ $share->is_leader ? '0' : '1' }}">
                                        <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm">
                                            {{ $share->is_leader ? 'Remove Leader' : 'Set as Leader' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('projects.shares.destroy', [$project, $share->id]) }}" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40"
                                                onclick="return confirm('Remove {{ addslashes($share->user->name) }} from the project team?')">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- External Clients --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">External Clients</h2>
                    @if($clientShares->isNotEmpty())
                        <span class="hl-badge hl-badge-indigo tabular-nums">{{ $clientShares->count() }}</span>
                    @endif
                </div>
                @if($clientShares->isEmpty())
                    <div class="hl-card-body">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">No clients added yet.</p>
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($clientShares as $share)
                            <div class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $share->user->name }}</span>
                                        <span class="hl-badge hl-badge-indigo !text-[11px]">Client</span>
                                    </div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">{{ $share->user->email }}</div>
                                </div>
                                <form method="POST" action="{{ route('projects.shares.destroy', [$project, $share->id]) }}" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40"
                                            onclick="return confirm('Remove {{ addslashes($share->user->name) }} from this project?')">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Role-based shares --}}
            @if($roleShares->isNotEmpty())
                <section class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Role-based Access</h2>
                    </div>
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($roleShares as $share)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100">All {{ ucfirst($share->getRoleName()) }} users</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">Shared with entire role</div>
                                </div>
                                <form method="POST" action="{{ route('projects.shares.destroy', [$project, $share->id]) }}" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40"
                                            onclick="return confirm('Remove role-based access for all {{ $share->getRoleName() }} users?')">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Right Sidebar: Add forms --}}
        <div class="lg:col-span-4 space-y-5">
            {{-- Add Team Member --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add Team Member</h3>
                </div>
                <div class="hl-card-body">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-3">Assign an admin or team member as explicitly responsible for this project's outcomes.</p>
                    @if($availableTeam->isEmpty())
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">All team members and admins have already been added.</p>
                    @else
                        <form method="POST" action="{{ route('projects.shares.store', $project) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="shareable_type" value="user">
                            <div>
                                <label for="team_member_id" class="hl-label">Select person</label>
                                <select name="shareable_id" id="team_member_id"
                                        class="hl-select @error('shareable_id') !border-red-500 @enderror" required>
                                    <option value="">Choose a team member…</option>
                                    @php
                                        $optAdmins = $availableTeam->filter(fn($u) => $u->isAdmin());
                                        $optTeam   = $availableTeam->filter(fn($u) => !$u->isAdmin());
                                    @endphp
                                    @if($optAdmins->isNotEmpty())
                                        <optgroup label="Admins">
                                            @foreach($optAdmins as $u)
                                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if($optTeam->isNotEmpty())
                                        <optgroup label="Team Members">
                                            @foreach($optTeam as $u)
                                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                                @error('shareable_id')
                                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="hl-btn hl-btn-primary w-full">Add to Team</button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Add Client --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add External Client</h3>
                </div>
                <div class="hl-card-body">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-3">Grant a client visibility into this project for collaboration.</p>
                    @if($availableClients->isEmpty())
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">All clients have already been added, or no client accounts exist.</p>
                    @else
                        <form method="POST" action="{{ route('projects.shares.store', $project) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="shareable_type" value="user">
                            <div>
                                <label for="client_id" class="hl-label">Select client</label>
                                <select name="shareable_id" id="client_id" class="hl-select" required>
                                    <option value="">Choose a client…</option>
                                    @foreach($availableClients as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="hl-btn hl-btn-secondary w-full">Add Client</button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Share with Role --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Share with a Role</h3>
                </div>
                <div class="hl-card-body">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-3">
                        Share with all current and future users of a given role.
                    </p>
                    @php
                        $availableRoles = [];
                        if (!in_array('client', $sharedRoles)) {
                            $availableRoles[] = ['value' => 'client', 'label' => 'All Clients'];
                        }
                        if (!in_array('team', $sharedRoles)) {
                            $availableRoles[] = ['value' => 'team', 'label' => 'All Team Members'];
                        }
                    @endphp
                    @if(empty($availableRoles))
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">All roles have been shared with.</p>
                    @else
                        <form method="POST" action="{{ route('projects.shares.store', $project) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="shareable_type" value="role">
                            <div>
                                <label for="role_id" class="hl-label">Select role</label>
                                <select name="shareable_id" id="role_id" class="hl-select" required>
                                    <option value="">Choose a role…</option>
                                    @foreach($availableRoles as $role)
                                        <option value="{{ $role['value'] }}">{{ $role['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="hl-btn hl-btn-secondary w-full">Share with Role</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
