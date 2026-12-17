@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $isClient = Auth::user()->isClient();
        $assignedOpenCount = $dueThisWeek->count() + $dueNext->count() + $noDueDate->count();

        $dashboardTabs = $isClient
            ? [
                'activity' => ['label' => 'Recent Activity', 'count' => $recentActivities->count(), 'tone' => 'zinc'],
                'feedback' => ['label' => 'Awaiting Feedback', 'count' => $awaitingFeedbackTasks->count(), 'tone' => 'amber'],
                'overdue' => ['label' => 'Needs Attention', 'count' => $overdueTasks->count(), 'tone' => 'red'],
                'assigned' => ['label' => 'Assigned to You', 'count' => $assignedOpenCount, 'tone' => 'zinc'],
            ]
            : [
                'activity' => ['label' => 'Recent Activity', 'count' => $recentActivities->count(), 'tone' => 'zinc'],
                'assigned' => ['label' => 'Assigned to You', 'count' => $assignedOpenCount, 'tone' => 'zinc'],
                'overdue' => ['label' => 'Needs Attention', 'count' => $overdueTasks->count(), 'tone' => 'red'],
                'feedback' => ['label' => 'Awaiting Feedback', 'count' => $awaitingFeedbackTasks->count(), 'tone' => 'amber'],
                'unassigned' => ['label' => 'Unassigned', 'count' => $unassignedTasks->count(), 'tone' => 'indigo'],
            ];

        $tabBase = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors cursor-pointer whitespace-nowrap';
        $tabActive = 'bg-white dark:bg-zinc-900 text-zinc-900 dark:text-zinc-100 shadow-xs';
        $tabInactive = 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100';
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Dashboard</h1>
                @if($isClient)
                    <span class="hl-badge hl-badge-indigo">Client Access</span>
                @endif
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Here's what you've got on your plate.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('projects.index') }}" class="hl-btn hl-btn-secondary hl-btn-sm">All Projects</a>
            @if(!$isClient)
                <a href="{{ route('projects.create') }}" class="hl-btn hl-btn-primary hl-btn-sm">New Project</a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Main Column --}}
        <div class="lg:col-span-8 space-y-4 min-w-0">
            {{-- Segmented Pill / Tab Switcher --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div id="dashboard-tablist"
                     role="tablist"
                     aria-label="Dashboard sections"
                     data-preferences-url="{{ route('dashboard.preferences') }}"
                     class="inline-flex flex-wrap items-center gap-0.5 rounded-lg bg-zinc-100 dark:bg-zinc-800/80 p-1 border border-zinc-200/80 dark:border-zinc-700/60">
                    @foreach($dashboardTabs as $tabKey => $tab)
                        @php
                            $isActive = $activeTab === $tabKey;
                            $count = $tab['count'];
                            $badgeClasses = match ($tab['tone']) {
                                'red' => 'bg-red-100 text-red-700 dark:bg-red-950/80 dark:text-red-300',
                                'amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300',
                                'indigo' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/80 dark:text-indigo-300',
                                default => 'bg-zinc-200/80 text-zinc-700 dark:bg-zinc-700/70 dark:text-zinc-300',
                            };
                        @endphp
                        <button type="button"
                                role="tab"
                                id="dashboard-tab-{{ $tabKey }}"
                                aria-controls="dashboard-panel-{{ $tabKey }}"
                                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                                data-dashboard-tab="{{ $tabKey }}"
                                class="{{ $tabBase }} {{ $isActive ? $tabActive : $tabInactive }}">
                            <span>{{ $tab['label'] }}</span>
                            @if($count > 0)
                                <span class="inline-flex items-center justify-center rounded-full px-1.5 text-[11px] font-semibold leading-4 tabular-nums {{ $badgeClasses }}">
                                    {{ $count }}
                                </span>
                            @else
                                <span class="text-[11px] font-medium tabular-nums text-zinc-400 dark:text-zinc-500">0</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Tab Panel: Recent Activity --}}
            <div role="tabpanel"
                 id="dashboard-panel-activity"
                 aria-labelledby="dashboard-tab-activity"
                 data-dashboard-panel="activity"
                 class="{{ $activeTab === 'activity' ? '' : 'hidden' }}">
                <section class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Recent Activity</h2>
                        @if($recentActivities->isNotEmpty())
                            <span class="hl-badge hl-badge-zinc tabular-nums">{{ $recentActivities->count() }}</span>
                        @endif
                    </div>

                    @if($recentActivities->isNotEmpty())
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @php
                                $lastDate = null;
                            @endphp
                            @foreach($recentActivities as $activity)
                                @php
                                    $currentDate = $activity['activity']->created_at->format('Y-m-d');
                                    $showDateHeader = $lastDate !== $currentDate;
                                    $lastDate = $currentDate;
                                @endphp

                                @if($showDateHeader)
                                    <div class="px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60">
                                        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                            {{ $activity['activity']->created_at->format('l, F j, Y') }}
                                        </span>
                                    </div>
                                @endif

                                <div class="px-4 py-3 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1 text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                                            @if($activity['type'] === 'project')
                                                <div>
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity['activity']->user ? $activity['activity']->user->name : 'System' }}</span>
                                                    @if($activity['activity']->action === 'created')
                                                        created project
                                                    @elseif($activity['activity']->action === 'updated')
                                                        updated project
                                                    @elseif($activity['activity']->action === 'status_changed')
                                                        changed status of
                                                    @else
                                                        {{ $activity['activity']->action }} on
                                                    @endif
                                                    @if($activity['activity']->project)
                                                        <a href="{{ route('projects.show', $activity['activity']->project) }}"
                                                           class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                            {{ $activity['activity']->project->name }}
                                                        </a>
                                                    @endif
                                                    @if($activity['activity']->action === 'status_changed' && isset($activity['activity']->metadata['from']) && isset($activity['activity']->metadata['to']))
                                                        from <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity['activity']->metadata['from'] }}</span>
                                                        to <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity['activity']->metadata['to'] }}</span>
                                                    @endif
                                                </div>
                                            @elseif($activity['type'] === 'task')
                                                <div>
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity['activity']->user ? $activity['activity']->user->name : 'System' }}</span>
                                                    @if($activity['activity']->action === 'created')
                                                        created task
                                                    @elseif($activity['activity']->action === 'status_changed')
                                                        changed task status
                                                        @if(isset($activity['activity']->metadata['from']) && isset($activity['activity']->metadata['to']))
                                                            from <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity['activity']->metadata['from'] }}</span>
                                                            to <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity['activity']->metadata['to'] }}</span>
                                                        @endif
                                                    @elseif($activity['activity']->action === 'completed')
                                                        marked task as completed
                                                    @elseif($activity['activity']->action === 'phase_changed')
                                                        moved task to phase: <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity['activity']->metadata['to_name'] ?? 'unknown' }}</span>
                                                    @elseif($activity['activity']->action === 'column_changed')
                                                        moved task to column: <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity['activity']->metadata['to_name'] ?? 'unknown' }}</span>
                                                    @elseif($activity['activity']->action === 'assignees_changed')
                                                        updated task assignment
                                                    @else
                                                        {{ $activity['activity']->action }} on task
                                                    @endif
                                                    @if($activity['activity']->task)
                                                        on <a href="{{ route('projects.board', ['project' => $activity['activity']->task->column->project, 'task' => $activity['activity']->task->id]) }}"
                                                              class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                            {{ $activity['activity']->task->column->project->name }}
                                                        </a>
                                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">· {{ $activity['activity']->task->title }}</span>
                                                    @endif
                                                </div>
                                            @elseif($activity['type'] === 'comment')
                                                <div>
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity['activity']->user ? $activity['activity']->user->name : 'System' }}</span>
                                                    commented on task
                                                    @if($activity['activity']->task)
                                                        on <a href="{{ route('projects.board', ['project' => $activity['activity']->task->column->project, 'task' => $activity['activity']->task->id]) }}"
                                                              class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                            {{ $activity['activity']->task->column->project->name }}
                                                        </a>
                                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">· {{ $activity['activity']->task->title }}</span>
                                                    @endif
                                                    <div class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400 italic border-l-2 border-zinc-200 dark:border-zinc-700 pl-2.5">
                                                        "{{ Str::limit($activity['activity']->body, 100) }}"
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="text-xs text-zinc-400 dark:text-zinc-500 whitespace-nowrap tabular-nums shrink-0 pt-0.5">
                                            {{ $activity['activity']->created_at->format('g:i A') }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-1.5">No recent activity to display.</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-500 m-0">
                                @if($isClient)
                                    Updates from your shared projects will appear here.
                                @else
                                    Browse <a href="{{ route('projects.index') }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">projects</a> to add favorites and see activity here.
                                @endif
                            </p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Tab Panel: Assigned to You --}}
            <div role="tabpanel"
                 id="dashboard-panel-assigned"
                 aria-labelledby="dashboard-tab-assigned"
                 data-dashboard-panel="assigned"
                 class="{{ $activeTab === 'assigned' ? '' : 'hidden' }}">
                <section class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Your Assigned Work</h2>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                            {{ $assignedOpenCount }} open
                        </span>
                    </div>

                    @if($dueThisWeek->isEmpty() && $dueNext->isEmpty() && $noDueDate->isEmpty())
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-1">No assigned tasks right now.</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-500 m-0">Tasks will appear here once you're assigned to them.</p>
                        </div>
                    @else
                        <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            {{-- Due This Week --}}
                            <div>
                                <div class="px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60 flex items-center justify-between">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Due this week</h3>
                                    <span class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">{{ $dueThisWeek->count() }}</span>
                                </div>
                                @if($dueThisWeek->isNotEmpty())
                                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                        @foreach($dueThisWeek->take(5) as $task)
                                            @php
                                                $effectiveDueDate = $task->getEffectiveDueDate();
                                                $isInherited = !$task->due_date && $effectiveDueDate;
                                            @endphp
                                            <div class="px-4 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="min-w-0 flex-1">
                                                        <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                                           class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block">
                                                            {{ $task->title }}
                                                        </a>
                                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                                            <span>
                                                                <a href="{{ route('projects.board', $task->getProject()) }}"
                                                                   class="text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">
                                                                    {{ $task->getProject()->name }}
                                                                </a>
                                                                @if($task->phase)
                                                                    <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                                    {{ $task->phase->name }}
                                                                @endif
                                                            </span>
                                                            <span class="hl-badge hl-badge-amber tabular-nums">
                                                                Due {{ $effectiveDueDate->format('M j') }}
                                                                @if($isInherited)
                                                                    (from phase)
                                                                @endif
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <span class="hl-badge hl-badge-zinc shrink-0">{{ $task->status_display }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="px-4 py-3 text-xs text-zinc-500 dark:text-zinc-400">No tasks due this week</div>
                                @endif
                            </div>

                            {{-- Coming Up --}}
                            @if($dueNext->isNotEmpty())
                                <div>
                                    <div class="px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60 flex items-center justify-between">
                                        <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Coming up</h3>
                                        <span class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">{{ $dueNext->count() }}</span>
                                    </div>
                                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                        @foreach($dueNext->take(5) as $task)
                                            @php
                                                $effectiveDueDate = $task->getEffectiveDueDate();
                                                $isInherited = !$task->due_date && $effectiveDueDate;
                                            @endphp
                                            <div class="px-4 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="min-w-0 flex-1">
                                                        <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                                           class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block">
                                                            {{ $task->title }}
                                                        </a>
                                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                                            <span>
                                                                <a href="{{ route('projects.board', $task->getProject()) }}"
                                                                   class="text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">
                                                                    {{ $task->getProject()->name }}
                                                                </a>
                                                                @if($task->phase)
                                                                    <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                                    {{ $task->phase->name }}
                                                                @endif
                                                            </span>
                                                            <span class="hl-badge hl-badge-zinc tabular-nums">
                                                                Due {{ $effectiveDueDate->format('M j, Y') }}
                                                                @if($isInherited)
                                                                    (from phase)
                                                                @endif
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <span class="hl-badge hl-badge-zinc shrink-0">{{ $task->status_display }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- No Due Date --}}
                            @if($noDueDate->isNotEmpty())
                                <div>
                                    <div class="px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60 flex items-center justify-between">
                                        <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">No due date</h3>
                                        <span class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">{{ $noDueDate->count() }}</span>
                                    </div>
                                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                        @foreach($noDueDate->take(5) as $task)
                                            <div class="px-4 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="min-w-0 flex-1">
                                                        <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                                           class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block">
                                                            {{ $task->title }}
                                                        </a>
                                                        <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                                            {{ $task->getProject()->name }}
                                                            @if($task->phase)
                                                                <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                                {{ $task->phase->name }}
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <span class="hl-badge hl-badge-zinc shrink-0">{{ $task->status_display }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>
            </div>

            {{-- Tab Panel: Needs Attention (Overdue Tasks) --}}
            <div role="tabpanel"
                 id="dashboard-panel-overdue"
                 aria-labelledby="dashboard-tab-overdue"
                 data-dashboard-panel="overdue"
                 class="{{ $activeTab === 'overdue' ? '' : 'hidden' }}">
                <section class="hl-card overflow-hidden {{ $overdueTasks->isNotEmpty() ? 'border-red-200 dark:border-red-900/60' : '' }}">
                    <div class="hl-card-header {{ $overdueTasks->isNotEmpty() ? 'bg-red-50/60 dark:bg-red-950/30 border-red-200/80 dark:border-red-900/50' : '' }}">
                        <h2 class="text-sm font-semibold {{ $overdueTasks->isNotEmpty() ? 'text-red-900 dark:text-red-300' : 'text-zinc-900 dark:text-zinc-100' }} m-0">Needs Attention</h2>
                        @if($overdueTasks->isNotEmpty())
                            <span class="hl-badge hl-badge-red tabular-nums">{{ $overdueTasks->count() }} overdue</span>
                        @endif
                    </div>

                    @if($overdueTasks->isNotEmpty())
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($overdueTasks as $task)
                                @php
                                    $effectiveDueDate = $task->getEffectiveDueDate();
                                    $isInherited = !$task->due_date && $effectiveDueDate;
                                @endphp
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                               class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block">
                                                {{ $task->title }}
                                            </a>
                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                                <span>
                                                    <a href="{{ route('projects.board', $task->getProject()) }}"
                                                       class="text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">
                                                        {{ $task->getProject()->name }}
                                                    </a>
                                                    @if($task->phase)
                                                        <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                        {{ $task->phase->name }}
                                                    @endif
                                                </span>
                                                <span class="hl-badge hl-badge-red tabular-nums">
                                                    Overdue: {{ $effectiveDueDate->format('M j, Y') }}
                                                    @if($isInherited)
                                                        (from phase)
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        <span class="hl-badge hl-badge-zinc shrink-0">{{ $task->status_display }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-1">All caught up.</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-500 m-0">You have no overdue tasks right now.</p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Tab Panel: Awaiting Feedback --}}
            <div role="tabpanel"
                 id="dashboard-panel-feedback"
                 aria-labelledby="dashboard-tab-feedback"
                 data-dashboard-panel="feedback"
                 class="{{ $activeTab === 'feedback' ? '' : 'hidden' }}">
                <section class="hl-card overflow-hidden {{ $awaitingFeedbackTasks->isNotEmpty() ? 'border-amber-200 dark:border-amber-900/60' : '' }}">
                    <div class="hl-card-header {{ $awaitingFeedbackTasks->isNotEmpty() ? 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200/80 dark:border-amber-900/50' : '' }}">
                        <div>
                            <h2 class="text-sm font-semibold {{ $awaitingFeedbackTasks->isNotEmpty() ? 'text-amber-900 dark:text-amber-300' : 'text-zinc-900 dark:text-zinc-100' }} m-0">
                                {{ $isClient ? 'Awaiting Your Feedback' : 'Awaiting Feedback' }}
                            </h2>
                            <p class="text-xs {{ $awaitingFeedbackTasks->isNotEmpty() ? 'text-amber-700/80 dark:text-amber-400/80' : 'text-zinc-500 dark:text-zinc-400' }} mt-0.5 mb-0">
                                {{ $isClient ? 'Tasks that need your review or input' : 'Tasks waiting for feedback across the organization' }}
                            </p>
                        </div>
                        @if($awaitingFeedbackTasks->isNotEmpty())
                            <span class="hl-badge hl-badge-amber tabular-nums">{{ $awaitingFeedbackTasks->count() }}</span>
                        @endif
                    </div>

                    @if($awaitingFeedbackTasks->isNotEmpty())
                        @php
                            $visibleFeedbackTasks = $isClient ? $awaitingFeedbackTasks : $awaitingFeedbackTasks->take(15);
                        @endphp
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($visibleFeedbackTasks as $task)
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                               class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block {{ $isClient ? 'truncate' : '' }}">
                                                {{ $task->title }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                                <a href="{{ route('projects.board', $task->getProject()) }}"
                                                   class="text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">
                                                    {{ $task->getProject()->name }}
                                                </a>
                                                @if($task->phase)
                                                    <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                    <span>{{ $task->phase->name }}</span>
                                                @endif
                                            </div>
                                            @if(!$isClient && $task->users->isNotEmpty())
                                                <div class="mt-1 text-xs text-zinc-400 dark:text-zinc-500">
                                                    Assigned to: {{ $task->users->pluck('name')->join(', ') }}
                                                </div>
                                            @endif
                                        </div>
                                        <span class="text-xs text-zinc-400 dark:text-zinc-500 whitespace-nowrap tabular-nums shrink-0">
                                            {{ $isClient ? 'Updated ' : '' }}{{ $task->updated_at->diffForHumans() }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if(!$isClient && $awaitingFeedbackTasks->count() > 15)
                            <div class="px-4 py-2 text-center border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50/60 dark:bg-zinc-900/40">
                                <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">Showing 15 of {{ $awaitingFeedbackTasks->count() }}</span>
                            </div>
                        @endif
                    @else
                        <div class="px-6 py-10 text-center">
                            <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-1">Nothing awaiting feedback.</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-500 m-0">
                                {{ $isClient ? 'Tasks ready for your review will appear here.' : 'No tasks are currently waiting for feedback.' }}
                            </p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Tab Panel: Unassigned Tasks (Team/Admin only) --}}
            @if(!$isClient)
                <div role="tabpanel"
                     id="dashboard-panel-unassigned"
                     aria-labelledby="dashboard-tab-unassigned"
                     data-dashboard-panel="unassigned"
                     class="{{ $activeTab === 'unassigned' ? '' : 'hidden' }}">
                    <section class="hl-card overflow-hidden {{ $unassignedTasks->isNotEmpty() ? 'border-indigo-200 dark:border-indigo-900/60' : '' }}">
                        <div class="hl-card-header {{ $unassignedTasks->isNotEmpty() ? 'bg-indigo-50/60 dark:bg-indigo-950/30 border-indigo-200/80 dark:border-indigo-900/50' : '' }}">
                            <div>
                                <h2 class="text-sm font-semibold {{ $unassignedTasks->isNotEmpty() ? 'text-indigo-950 dark:text-indigo-200' : 'text-zinc-900 dark:text-zinc-100' }} m-0">Tasks Without Anyone Assigned</h2>
                                <p class="text-xs {{ $unassignedTasks->isNotEmpty() ? 'text-indigo-700/80 dark:text-indigo-300/80' : 'text-zinc-500 dark:text-zinc-400' }} mt-0.5 mb-0">Available tasks from shared projects that need an owner</p>
                            </div>
                            @if($unassignedTasks->isNotEmpty())
                                <span class="hl-badge hl-badge-indigo tabular-nums">{{ $unassignedTasks->count() }}</span>
                            @endif
                        </div>

                        @if($unassignedTasks->isNotEmpty())
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach($unassignedTasks as $task)
                                    @php
                                        $effectiveDueDate = $task->getEffectiveDueDate();
                                        $isInherited = !$task->due_date && $effectiveDueDate;
                                    @endphp
                                    <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                               class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                                {{ $task->title }}
                                            </a>
                                            @if($task->priority === 'high')
                                                <span class="hl-badge hl-badge-red" title="High priority">↑ High</span>
                                            @elseif($task->priority === 'medium')
                                                <span class="hl-badge hl-badge-amber" title="Medium priority">~ Med</span>
                                            @endif
                                            @if($task->weight)
                                                <span class="font-mono text-[11px] text-zinc-500 dark:text-zinc-400 px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800">{{ strtoupper($task->weight) }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-zinc-500 dark:text-zinc-400">
                                            <a href="{{ route('projects.board', $task->getProject()) }}"
                                               class="text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">
                                                {{ $task->getProject()->name }}
                                            </a>
                                            @if($effectiveDueDate)
                                                <span class="tabular-nums">
                                                    · Due {{ $effectiveDueDate->format('M j') }}
                                                    @if($isInherited)
                                                        (from phase)
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="px-6 py-10 text-center">
                                <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-1">No unassigned tasks right now.</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-500 m-0">Unassigned tasks from shared projects will appear here.</p>
                            </div>
                        @endif
                    </section>
                </div>
            @endif
        </div>

        {{-- Sidebar Column --}}
        <div class="lg:col-span-4 space-y-6 min-w-0">
            {{-- Projects Section --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">
                        {{ $isClient ? 'My Projects' : 'My Favorited Projects' }}
                    </h2>
                    @if($activeProjects->isNotEmpty())
                        <span class="hl-badge hl-badge-zinc tabular-nums">{{ $activeProjects->count() }}</span>
                    @endif
                </div>

                @if($activeProjects->isEmpty())
                    <div class="px-4 py-6 text-sm text-zinc-500 dark:text-zinc-400">
                        @if($isClient)
                            No projects shared with you yet.
                        @else
                            No favorited projects yet.
                            <a href="{{ route('projects.index') }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">Browse projects</a> to add favorites.
                        @endif
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($activeProjects as $project)
                            <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('projects.board', $project) }}"
                                           class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block truncate">
                                            {{ $project->name }}
                                        </a>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                            @if($isClient)
                                                <span>{{ $project->user_task_count }} active task{{ $project->user_task_count === 1 ? '' : 's' }}</span>
                                                @if(isset($project->feedback_task_count) && $project->feedback_task_count > 0)
                                                    <span class="text-amber-600 dark:text-amber-400 font-medium">· {{ $project->feedback_task_count }} awaiting feedback</span>
                                                @endif
                                            @else
                                                <span>{{ $project->user_task_count }} task{{ $project->user_task_count === 1 ? '' : 's' }}</span>
                                            @endif
                                            @if($project->next_epic_date)
                                                @if($project->next_epic_date->isPast())
                                                    <span class="text-red-600 dark:text-red-400 font-medium">· Overdue</span>
                                                @elseif($project->next_epic_date->isToday())
                                                    <span class="text-amber-600 dark:text-amber-400 font-medium">· Due today</span>
                                                @elseif($project->next_epic_date->diffInDays() <= 7)
                                                    <span class="text-amber-600 dark:text-amber-400 font-medium">· Due soon</span>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('projects.board', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm shrink-0">View</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tablist = document.getElementById('dashboard-tablist');
    if (!tablist) return;

    const tabs = Array.from(tablist.querySelectorAll('[data-dashboard-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-dashboard-panel]'));
    const prefsUrl = tablist.dataset.preferencesUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const activeClasses = ['bg-white', 'dark:bg-zinc-900', 'text-zinc-900', 'dark:text-zinc-100', 'shadow-xs'];
    const inactiveClasses = ['text-zinc-600', 'dark:text-zinc-400', 'hover:text-zinc-900', 'dark:hover:text-zinc-100'];

    function activateTab(tabKey, persist = true) {
        tabs.forEach((btn) => {
            const isMatch = btn.dataset.dashboardTab === tabKey;
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            activeClasses.forEach((cls) => btn.classList.toggle(cls, isMatch));
            inactiveClasses.forEach((cls) => btn.classList.toggle(cls, !isMatch));
        });

        panels.forEach((panel) => {
            const isMatch = panel.dataset.dashboardPanel === tabKey;
            panel.classList.toggle('hidden', !isMatch);
        });

        try {
            const url = new URL(window.location.href);
            if (url.searchParams.has('tab')) {
                url.searchParams.set('tab', tabKey);
                window.history.replaceState(null, '', url.toString());
            }
        } catch (_) {}

        if (persist && prefsUrl) {
            fetch(prefsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ tab: tabKey }),
            }).catch(() => {});
        }
    }

    tabs.forEach((btn, idx) => {
        btn.addEventListener('click', () => {
            activateTab(btn.dataset.dashboardTab, true);
        });

        btn.addEventListener('keydown', (e) => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            const nextIdx = e.key === 'ArrowRight'
                ? (idx + 1) % tabs.length
                : (idx - 1 + tabs.length) % tabs.length;
            tabs[nextIdx].focus();
            activateTab(tabs[nextIdx].dataset.dashboardTab, true);
        });
    });
});
</script>
@endpush
