@extends('layouts.app')

@section('title', 'Activity Log')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Organization Activity Log</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0 tabular-nums">
                Showing activities from {{ $filterStart->format('M j, Y') }} to {{ $filterEnd->format('M j, Y') }}
                @if(request('project_id'))
                    for {{ $projects->firstWhere('id', request('project_id'))->name }}
                @endif
                @if(request('user_id'))
                    by {{ $users->firstWhere('id', request('user_id'))->name }}
                @endif
                (up to 200 most recent entries)
            </p>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="hl-card p-3 mb-6">
        <form method="GET" action="{{ route('activity-log.index') }}" class="flex items-center gap-3 flex-wrap">
            <div class="flex items-center gap-1.5">
                <label for="start" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">From</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs" id="start" name="start" value="{{ $filterStart->format('Y-m-d') }}" onchange="this.form.submit()">
            </div>
            <div class="flex items-center gap-1.5">
                <label for="end" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">To</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs" id="end" name="end" value="{{ $filterEnd->format('Y-m-d') }}" onchange="this.form.submit()">
            </div>
            <div class="flex items-center gap-1.5">
                <label for="project_id" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Project</label>
                <select class="hl-select !w-auto !py-1 !px-2 !text-xs" id="project_id" name="project_id" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-1.5">
                <label for="user_id" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">User</label>
                <select class="hl-select !w-auto !py-1 !px-2 !text-xs" id="user_id" name="user_id" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ (string)request('user_id') === (string)$user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-1.5">
                <label for="type" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Type</label>
                <select class="hl-select !w-auto !py-1 !px-2 !text-xs" id="type" name="type" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="project" {{ request('type') === 'project' ? 'selected' : '' }}>Project</option>
                    <option value="task" {{ request('type') === 'task' ? 'selected' : '' }}>Task</option>
                    <option value="comment" {{ request('type') === 'comment' ? 'selected' : '' }}>Comment</option>
                </select>
            </div>
            <a href="{{ route('activity-log.index') }}" class="hl-btn hl-btn-ghost hl-btn-sm ml-auto">Reset</a>
        </form>
    </div>

    <section class="hl-card overflow-hidden">
        @if($allActivities->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">No activity recorded for the selected filters.</p>
            </div>
        @else
            <div class="activity-timeline divide-y divide-zinc-100 dark:divide-zinc-800/80">
                @php
                    $lastDate = null;
                @endphp
                @foreach($allActivities as $activity)
                    @php
                        $currentDate = $activity->created_at->format('Y-m-d');
                        $showDateHeader = $lastDate !== $currentDate;
                        $lastDate = $currentDate;
                    @endphp

                    @if($showDateHeader)
                        <div class="date-header px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                {{ $activity->created_at->format('l, F j, Y') }}
                            </span>
                        </div>
                    @endif

                    <div class="activity-item px-4 py-3 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                                @if($activity->type === 'project')
                                    {{-- Project Activity --}}
                                    <div class="activity-content">
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                        @if($activity->action === 'created')
                                            created project
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted project)</span>
                                            @endif
                                            @if(!$activity->user && $activity->project)
                                                <span class="hl-badge hl-badge-zinc ml-1">New</span>
                                            @endif
                                        @elseif($activity->action === 'updated')
                                            updated project
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted project)</span>
                                            @endif
                                        @elseif($activity->action === 'status_changed')
                                            changed status of
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted project)</span>
                                            @endif
                                            from <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                            to <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                        @else
                                            {{ $activity->action }} on
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted project)</span>
                                            @endif
                                        @endif
                                    </div>
                                @elseif($activity->type === 'task')
                                    {{-- Task Activity --}}
                                    <div class="activity-content">
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                        @if($activity->action === 'status_changed')
                                            changed task status from
                                            <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                            to
                                            <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                        @elseif($activity->action === 'completed')
                                            marked task as completed
                                        @elseif($activity->action === 'reopened')
                                            reopened task
                                        @elseif($activity->action === 'phase_changed')
                                            moved task to phase: <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->metadata['to_name'] ?? 'unknown' }}</span>
                                        @elseif($activity->action === 'column_changed')
                                            moved task to column: <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->metadata['to_name'] ?? 'unknown' }}</span>
                                        @elseif($activity->action === 'assignees_changed')
                                            updated task assignment
                                        @elseif($activity->action === 'due_date_changed')
                                            changed task due date
                                        @else
                                            {{ $activity->action }} on task
                                        @endif

                                        @if($activity->task && $activity->task->column && $activity->task->column->project)
                                            on
                                            @if($activity->task->phase)
                                                <a href="{{ route('projects.board', ['project' => $activity->task->column->project, 'phase' => $activity->task->phase->id]) }}"
                                                   class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    {{ $activity->task->column->project->name }}
                                                </a>
                                            @else
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}"
                                                   class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    {{ $activity->task->column->project->name }}
                                                </a>
                                            @endif
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">&middot; {{ $activity->task->title }}</span>
                                        @else
                                            <span class="text-zinc-400 dark:text-zinc-500">(deleted task)</span>
                                        @endif
                                    </div>
                                @elseif($activity->type === 'comment')
                                    {{-- Comment Activity --}}
                                    <div class="activity-content">
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                        commented on task
                                        @if($activity->task && $activity->task->column && $activity->task->column->project)
                                            on
                                            @if($activity->task->phase)
                                                <a href="{{ route('projects.board', ['project' => $activity->task->column->project, 'phase' => $activity->task->phase->id]) }}"
                                                   class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    {{ $activity->task->column->project->name }}
                                                </a>
                                            @else
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}"
                                                   class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                    {{ $activity->task->column->project->name }}
                                                </a>
                                            @endif
                                            <span class="text-xs text-zinc-500 dark:text-zinc-400">&middot; {{ $activity->task->title }}</span>
                                        @else
                                            <span class="text-zinc-400 dark:text-zinc-500">(deleted task)</span>
                                        @endif
                                        <div class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400 italic border-l-2 border-zinc-200 dark:border-zinc-700 pl-2.5">
                                            "{{ \Illuminate\Support\Str::limit($activity->body, 100) }}"
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="text-xs text-zinc-400 dark:text-zinc-500 whitespace-nowrap tabular-nums shrink-0 pt-0.5">
                                {{ $activity->created_at->format('g:i A') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
