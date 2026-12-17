@extends('layouts.app')

@section('title', $project->name . ' - Schedule')

@section('content')
    <div class="min-w-0 max-w-full overflow-x-clip">
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'schedule'])

    {{-- Filter Form --}}
    <div class="hl-card p-3 sm:p-4 mb-6 min-w-0 max-w-full">
        <form method="GET" action="{{ route('projects.schedule', $project) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div class="min-w-0 sm:col-span-2 lg:col-span-2">
                <label for="assignee" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Assignee</label>
                <select class="hl-select w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="assignee" name="assignee" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="unassigned" {{ request('assignee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('assignee') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }} ({{ $user->tasks_count }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0 sm:col-span-2 lg:col-span-2 flex flex-wrap items-center gap-2 lg:justify-end">
                @if($showCompleted)
                    <a href="{{ route('projects.schedule', array_merge(['project' => $project], array_filter(array_merge(request()->query(), ['show_completed' => null])))) }}" class="hl-btn hl-btn-secondary hl-btn-sm flex-1 sm:flex-initial justify-center">Hide Completed</a>
                @else
                    <a href="{{ route('projects.schedule', array_merge(['project' => $project], array_merge(request()->query(), ['show_completed' => '1']))) }}" class="hl-btn hl-btn-secondary hl-btn-sm flex-1 sm:flex-initial justify-center">Show Completed</a>
                @endif
                <a href="{{ route('projects.schedule', $project) }}" class="hl-btn hl-btn-ghost hl-btn-sm justify-center">Reset</a>
            </div>
        </form>
    </div>

    @if($project->phases->isEmpty() && (!isset($standaloneTasks) || $standaloneTasks->isEmpty()) && (!isset($standaloneTasksNoDates) || $standaloneTasksNoDates->isEmpty()))
        @include('partials.empty-state', [
            'message' => 'No phases or tasks yet. Create a phase to organize your work, or add tasks to see them on the schedule.',
            'actionUrl' => route('projects.phases.create', $project),
            'actionText' => 'Create your first phase'
        ])
    @else
        @php
            $today = \Carbon\Carbon::today();
        @endphp

        <div class="space-y-5">
            @foreach($project->phases as $phase)
                @php
                    $phaseBadge = match($phase->status) {
                        'planned' => 'hl-badge-zinc',
                        'active' => 'hl-badge-emerald',
                        default => 'hl-badge-indigo',
                    };
                    $tasksWithDates = $phase->tasks->filter(fn ($task) => $task->getEffectiveDueDate() !== null);
                    $tasksWithoutDates = $phase->tasks->filter(fn ($task) => $task->getEffectiveDueDate() === null);
                @endphp
                <section class="hl-card overflow-hidden min-w-0 max-w-full {{ $phase->status === 'completed' ? 'opacity-85' : '' }}">
                    <div class="hl-card-header flex-wrap bg-zinc-50/80 dark:bg-zinc-900/60">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold m-0 break-words {{ $phase->status === 'completed' ? 'text-zinc-500 dark:text-zinc-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                                    {{ $phase->name }}
                                </h3>
                                <span class="hl-badge {{ $phaseBadge }}">{{ ucfirst($phase->status) }}</span>
                            </div>
                            @if($phase->start_date || $phase->end_date)
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums mt-1">
                                    @if($phase->start_date)
                                        {{ $phase->start_date->format('M j, Y') }}
                                    @endif
                                    @if($phase->start_date && $phase->end_date)
                                        →
                                    @endif
                                    @if($phase->end_date)
                                        {{ $phase->end_date->format('M j, Y') }}
                                    @endif
                                </div>
                            @endif
                        </div>
                        <span class="text-xs text-zinc-400 dark:text-zinc-500 tabular-nums shrink-0">
                            {{ $phase->tasks->count() }} {{ Str::plural('task', $phase->tasks->count()) }}
                        </span>
                    </div>

                    @if($tasksWithDates->isNotEmpty())
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($tasksWithDates as $task)
                                @php
                                    $effectiveDueDate = $task->getEffectiveDueDate();
                                    $isInheritedDate = !$task->due_date && $effectiveDueDate;
                                    $isEffectivelyOverdue = $effectiveDueDate && $effectiveDueDate->isBefore($today) && $task->status !== 'completed';
                                @endphp
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors {{ $isEffectivelyOverdue ? 'border-l-2 border-red-500 dark:border-red-500' : '' }}">
                                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm font-medium break-words">
                                                <a href="{{ route('projects.phases.tasks.show', [$project, $phase, $task]) }}"
                                                   class="no-underline hover:underline {{ $isEffectivelyOverdue ? 'text-red-700 dark:text-red-400 font-semibold' : 'text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400' }}">
                                                    {{ $task->title }}
                                                </a>
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                                <span>{{ $task->column->name }}</span>

                                                @if($task->users->isNotEmpty())
                                                    <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                    <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                                @endif

                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                @if($task->start_date && $task->due_date)
                                                    <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                        {{ $task->start_date->format('M j') }} → {{ $task->due_date->format('M j, Y') }}
                                                    </span>
                                                @elseif($task->start_date && !$task->due_date && $effectiveDueDate)
                                                    <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                        {{ $task->start_date->format('M j') }} → {{ $effectiveDueDate->format('M j, Y') }} (from phase)
                                                    </span>
                                                @elseif($task->start_date && !$effectiveDueDate)
                                                    <span class="tabular-nums">
                                                        Starts: {{ $task->start_date->format('M j, Y') }}
                                                    </span>
                                                @elseif($task->due_date)
                                                    <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                        Due: {{ $task->due_date->format('M j, Y') }}
                                                    </span>
                                                @elseif($isInheritedDate)
                                                    <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                        Due: {{ $effectiveDueDate->format('M j, Y') }} (from phase)
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @if($isEffectivelyOverdue)
                                            <span class="hl-badge hl-badge-red shrink-0 self-start">Overdue</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($tasksWithoutDates->isNotEmpty())
                        <div class="{{ $tasksWithDates->isNotEmpty() ? 'border-t border-zinc-200 dark:border-zinc-800' : '' }}">
                            <div class="px-4 py-2 bg-zinc-50/60 dark:bg-zinc-900/40">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Tasks without due dates</span>
                            </div>
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach($tasksWithoutDates as $task)
                                    <div class="px-4 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors">
                                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-sm font-medium break-words">
                                                    <a href="{{ route('projects.phases.tasks.show', [$project, $phase, $task]) }}"
                                                       class="text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                                        {{ $task->title }}
                                                    </a>
                                                </div>
                                                <div class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                                    <span>{{ $task->column->name }}</span>
                                                    @if($task->users->isNotEmpty())
                                                        <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                        <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                                    @endif
                                                    @if($task->start_date)
                                                        <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                        <span class="tabular-nums">Starts: {{ $task->start_date->format('M j, Y') }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if($task->status === 'completed')
                                                <span class="hl-badge hl-badge-emerald shrink-0 self-start">Completed</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($tasksWithDates->isEmpty() && $tasksWithoutDates->isEmpty())
                        <div class="px-4 py-5 text-xs text-zinc-500 dark:text-zinc-400">No tasks in this phase.</div>
                    @endif
                </section>
            @endforeach

            {{-- Standalone Tasks (not attached to phases) --}}
            @if(isset($standaloneTasks) && $standaloneTasks->isNotEmpty())
                <section class="hl-card overflow-hidden min-w-0 max-w-full">
                    <div class="hl-card-header flex-wrap bg-zinc-50/80 dark:bg-zinc-900/60">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Standalone Tasks</h3>
                                <span class="hl-badge hl-badge-indigo">No Phase</span>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Tasks not organized into phases</p>
                        </div>
                    </div>
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($standaloneTasks as $task)
                            @php
                                $effectiveDueDate = $task->getEffectiveDueDate();
                                $isEffectivelyOverdue = $effectiveDueDate && $effectiveDueDate->isBefore($today) && $task->status !== 'completed';
                            @endphp
                            <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors {{ $isEffectivelyOverdue ? 'border-l-2 border-red-500 dark:border-red-500' : '' }}">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-medium break-words">
                                            <a href="{{ route('projects.board', ['project' => $project, 'task' => $task->id]) }}"
                                               class="no-underline hover:underline {{ $isEffectivelyOverdue ? 'text-red-700 dark:text-red-400 font-semibold' : 'text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400' }}">
                                                {{ $task->title }}
                                            </a>
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                            <span>{{ $task->column->name }}</span>
                                            @if($task->users->isNotEmpty())
                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                            @endif
                                            <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                            @if($task->start_date && $task->due_date)
                                                <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                    {{ $task->start_date->format('M j') }} → {{ $task->due_date->format('M j, Y') }}
                                                </span>
                                            @elseif($task->start_date && !$task->due_date)
                                                <span class="tabular-nums">Starts: {{ $task->start_date->format('M j, Y') }}</span>
                                            @elseif($task->due_date)
                                                <span class="tabular-nums {{ $isEffectivelyOverdue ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                                    Due: {{ $task->due_date->format('M j, Y') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    @if($isEffectivelyOverdue)
                                        <span class="hl-badge hl-badge-red shrink-0 self-start">Overdue</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Standalone Tasks without Due Dates --}}
            @if(isset($standaloneTasksNoDates) && $standaloneTasksNoDates->isNotEmpty())
                <section class="hl-card overflow-hidden min-w-0 max-w-full">
                    <div class="hl-card-header flex-wrap bg-zinc-50/80 dark:bg-zinc-900/60">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Tasks without Due Dates</h3>
                                <span class="hl-badge hl-badge-amber">No Deadline</span>
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Tasks that need scheduling</p>
                        </div>
                    </div>
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($standaloneTasksNoDates as $task)
                            <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/40 transition-colors">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-medium break-words">
                                            <a href="{{ route('projects.board', ['project' => $project, 'task' => $task->id]) }}"
                                               class="text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                                {{ $task->title }}
                                            </a>
                                        </div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                            <span>{{ $task->column->name }}</span>
                                            @if($task->users->isNotEmpty())
                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                            @endif
                                            @if($task->start_date)
                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                <span class="tabular-nums">Starts: {{ $task->start_date->format('M j, Y') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    @if($task->status === 'completed')
                                        <span class="hl-badge hl-badge-emerald shrink-0 self-start">Completed</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
    </div>
@endsection
