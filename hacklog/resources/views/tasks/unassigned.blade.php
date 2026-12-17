@extends('layouts.app')

@section('title', 'Find a Task')

@section('content')
    @php
        $statusLabels = [
            'planned' => 'Planned',
            'active' => 'Active',
            'awaiting_feedback' => 'Awaiting Feedback',
        ];
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Find a Task</h1>
                <span class="hl-badge hl-badge-indigo tabular-nums">{{ $tasks->total() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Unassigned tasks available to pick up</p>
        </div>
    </div>

    {{-- Compact Filter Bar --}}
    <form method="GET" action="{{ route('tasks.unassigned') }}" class="hl-card px-3.5 py-2.5 mb-5">
        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Search --}}
            <div class="flex items-center gap-1.5 flex-1 min-w-[200px] max-w-xs">
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] }}"
                       placeholder="Search title or #ID…"
                       autocomplete="off"
                       class="hl-input !py-1.5 !text-[13px]">
            </div>

            {{-- Project --}}
            <div class="flex items-center gap-1.5">
                <label for="filter-project" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Project</label>
                <select id="filter-project"
                        name="project_id"
                        class="hl-select !w-auto max-w-[200px] !py-1.5 !text-[13px]"
                        onchange="this.form.requestSubmit()">
                    <option value="">All projects</option>
                    @foreach($projects as $projectOption)
                        <option value="{{ $projectOption->id }}" @selected($filters['project_id'] === (string) $projectOption->id)>
                            {{ $projectOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Priority --}}
            <div class="flex items-center gap-1.5">
                <label for="filter-priority" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Priority</label>
                <select id="filter-priority"
                        name="priority"
                        class="hl-select !w-auto !py-1.5 !text-[13px]"
                        onchange="this.form.requestSubmit()">
                    <option value="">Any</option>
                    @foreach(\App\Models\Task::PRIORITY_VALUES as $priorityOption)
                        <option value="{{ $priorityOption }}" @selected($filters['priority'] === $priorityOption)>
                            {{ ucfirst($priorityOption) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Size (Weight) --}}
            <div class="flex items-center gap-1.5">
                <label for="filter-weight" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Size</label>
                <select id="filter-weight"
                        name="weight"
                        class="hl-select !w-auto !py-1.5 !text-[13px]"
                        onchange="this.form.requestSubmit()">
                    <option value="">Any</option>
                    @foreach(\App\Models\Task::WEIGHT_VALUES as $weightOption)
                        <option value="{{ $weightOption }}" @selected($filters['weight'] === $weightOption)>
                            {{ strtoupper($weightOption) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Status --}}
            <div class="flex items-center gap-1.5">
                <label for="filter-status" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Status</label>
                <select id="filter-status"
                        name="status"
                        class="hl-select !w-auto !py-1.5 !text-[13px]"
                        onchange="this.form.requestSubmit()">
                    <option value="">All open</option>
                    @foreach($openStatuses as $statusOption)
                        <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>
                            {{ $statusLabels[$statusOption] ?? ucfirst($statusOption) }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Sort --}}
            <div class="flex items-center gap-1.5">
                <label for="filter-sort" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Sort</label>
                <select id="filter-sort"
                        name="sort"
                        class="hl-select !w-auto !py-1.5 !text-[13px]"
                        onchange="this.form.requestSubmit()">
                    <option value="priority" @selected($filters['sort'] === 'priority')>Priority</option>
                    <option value="due_date" @selected($filters['sort'] === 'due_date')>Due date</option>
                    <option value="newest" @selected($filters['sort'] === 'newest')>Newest</option>
                    <option value="updated" @selected($filters['sort'] === 'updated')>Recently updated</option>
                </select>
            </div>

            <div class="flex items-center gap-1.5 ml-auto">
                <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm">Filter</button>
                @if($hasActiveFilters)
                    <a href="{{ route('tasks.unassigned') }}" class="hl-btn hl-btn-ghost hl-btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </form>

    {{-- Task List --}}
    <section class="hl-card overflow-hidden">
        @if($tasks->isNotEmpty())
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                @foreach($tasks as $task)
                    @php
                        $project = $task->getProject();
                        $effectiveDueDate = $task->getEffectiveDueDate();
                        $isInheritedDue = ! $task->due_date && $effectiveDueDate;
                        $isOverdue = $effectiveDueDate && $effectiveDueDate->isBefore(today());

                        $statusBadgeClass = match ($task->status) {
                            'active' => 'hl-badge-indigo',
                            'awaiting_feedback' => 'hl-badge-amber',
                            default => 'hl-badge-zinc',
                        };
                    @endphp
                    <div id="unassigned-task-{{ $task->id }}"
                         class="px-4 py-3.5 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                {{-- Row 1: ID + Title + Badges --}}
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-mono text-xs text-zinc-400 dark:text-zinc-500 tabular-nums shrink-0">#{{ $task->id }}</span>
                                    <a href="{{ route('projects.board', ['project' => $project, 'task' => $task->id]) }}"
                                       class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                        {{ $task->title }}
                                    </a>

                                    <span class="hl-badge {{ $statusBadgeClass }}">{{ $task->status_display }}</span>

                                    @if($task->priority === 'high')
                                        <span class="hl-badge hl-badge-red" title="High priority">↑ High</span>
                                    @elseif($task->priority === 'medium')
                                        <span class="hl-badge hl-badge-amber" title="Medium priority">~ Med</span>
                                    @elseif($task->priority === 'low')
                                        <span class="hl-badge hl-badge-zinc" title="Low priority">↓ Low</span>
                                    @endif

                                    @if($task->weight)
                                        <span class="font-mono text-[11px] text-zinc-600 dark:text-zinc-300 px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800">
                                            {{ strtoupper($task->weight) }}
                                        </span>
                                    @endif
                                </div>

                                {{-- Row 2: Project + Status Pill + Phase + Due Date --}}
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                                    <a href="{{ route('projects.board', $project) }}"
                                       class="font-medium text-zinc-600 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                        {{ $project->name }}
                                    </a>

                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium leading-none"
                                          style="background-color: {{ $project->statusColor() }}; color: {{ $project->statusTextColor() }};">
                                        {{ $project->statusLabel() }}
                                    </span>

                                    @if($task->phase)
                                        <span class="text-zinc-300 dark:text-zinc-600">›</span>
                                        <span>{{ $task->phase->name }}</span>
                                    @endif

                                    @if($effectiveDueDate)
                                        <span class="text-zinc-300 dark:text-zinc-600">·</span>
                                        <span class="tabular-nums {{ $isOverdue ? 'font-medium text-red-600 dark:text-red-400' : '' }}">
                                            {{ $isOverdue ? 'Overdue' : 'Due' }} {{ $effectiveDueDate->format('M j, Y') }}
                                            @if($isInheritedDue)
                                                <span class="text-zinc-400 dark:text-zinc-500">(from phase)</span>
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Action: Assign to me --}}
                            <div class="shrink-0">
                                <form method="POST"
                                      action="{{ route('tasks.unassigned.claim', $task) }}"
                                      hx-post="{{ route('tasks.unassigned.claim', $task) }}"
                                      hx-target="#unassigned-task-{{ $task->id }}"
                                      hx-swap="outerHTML">
                                    @csrf
                                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="6.5" cy="5.25" r="2.5"/>
                                            <path d="M2.25 13.25a4.25 4.25 0 0 1 8.5 0"/>
                                            <path d="M12.25 5.5v4M10.25 7.5h4"/>
                                        </svg>
                                        <span>Assign to me</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($tasks->hasPages())
                <div class="px-4 py-3 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/40">
                    {{ $tasks->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">
                    {{ $hasActiveFilters ? 'No unassigned tasks match your filters.' : 'No unassigned tasks right now.' }}
                </p>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-4">
                    {{ $hasActiveFilters ? 'Try broadening your search or clearing one of the filters.' : 'Everything across active projects currently has an owner.' }}
                </p>
                @if($hasActiveFilters)
                    <a href="{{ route('tasks.unassigned') }}" class="hl-btn hl-btn-secondary hl-btn-sm">Reset filters</a>
                @endif
            </div>
        @endif
    </section>
@endsection
