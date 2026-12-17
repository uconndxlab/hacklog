@extends('layouts.app')

@section('title', 'Organization Schedule')

@section('content')
    <div class="min-w-0 max-w-full overflow-x-clip">
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Organization Schedule</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Upcoming work across all projects</p>
        </div>
    </div>

    {{-- Filter Form --}}
    <div class="hl-card p-3 sm:p-4 mb-6 min-w-0 max-w-full">
        <form method="GET" action="{{ route('schedule.index') }}" id="scheduleFilterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 items-end">
            <div class="min-w-0">
                <label for="start" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">From</label>
                <input type="date" class="hl-input w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="start" name="start"
                    value="{{ $filterStart->format('Y-m-d') }}">
            </div>
            <div class="min-w-0">
                <label for="end" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">To</label>
                <input type="date" class="hl-input w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="end" name="end"
                    value="{{ $filterEnd->format('Y-m-d') }}">
            </div>
            <div class="min-w-0">
                <label for="project_id" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Project</label>
                <select class="hl-select w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="project_id" name="project_id">
                    <option value="">All</option>
                    @foreach($projects as $project)
                        <option value="{{ $project->id }}" {{ request('project_id') == $project->id ? 'selected' : '' }}>
                            {{ $project->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="assignee" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Assignee</label>
                <select class="hl-select w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="assignee" name="assignee">
                    <option value="">All</option>
                    <option value="unassigned" {{ request('assignee') === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ request('assignee') == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="status" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">Status</label>
                <select class="hl-select w-full min-w-0 max-w-full !py-1.5 !px-2.5 !text-xs" id="status" name="status">
                    <option value="">All (not completed)</option>
                    <option value="planned" {{ request('status') === 'planned' ? 'selected' : '' }}>Planned</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="awaiting_feedback" {{ request('status') === 'awaiting_feedback' ? 'selected' : '' }}>Awaiting Feedback</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
            <div class="min-w-0 flex sm:justify-start xl:justify-end">
                <button type="button" id="resetFilters" class="hl-btn hl-btn-ghost hl-btn-sm w-full sm:w-auto justify-center">Reset</button>
            </div>
        </form>
    </div>

    {{-- Summary Statistics and Charts --}}
    <section class="mb-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Summary</h2>
            @if($activeProject || $activeAssignee)
                <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">
                    @if($activeProject) Filtered by project: <strong class="text-zinc-800 dark:text-zinc-200">{{ $activeProject->name }}</strong> @endif
                    @if($activeProject && $activeAssignee) &middot; @endif
                    @if($activeAssignee) Filtered by assignee: <strong class="text-zinc-800 dark:text-zinc-200">{{ is_string($activeAssignee) ? $activeAssignee : $activeAssignee->name }}</strong> @endif
                </p>
            @endif
        </div>

        {{-- KPI Strip --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
            <div class="hl-card p-4 min-w-0">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Tasks</div>
                <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-1">{{ $totalTasks }}</div>
            </div>
            <div class="hl-card p-4 min-w-0">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Overdue</div>
                <div class="text-2xl font-semibold tracking-tight tabular-nums mt-1 {{ $overdueCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">{{ $overdueCount }}</div>
            </div>
            <div class="hl-card p-4 min-w-0">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Unassigned</div>
                <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-1">{{ $unassignedCount }}</div>
            </div>
            <div class="hl-card p-4 min-w-0">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Projects</div>
                <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-1">{{ $distinctProjects }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @if(!request('assignee') && !request('project_id'))
                <div class="space-y-4 min-w-0">
                    <div class="hl-card overflow-hidden min-w-0 max-w-full">
                        <div class="hl-card-header flex-wrap">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Most Tasks</h3>
                        </div>
                        @if($busiestAssignees->isNotEmpty())
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach($busiestAssignees->take(5) as $assignee)
                                    <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-sm min-w-0">
                                        <span class="text-zinc-800 dark:text-zinc-200 truncate min-w-0">{{ $assignee->name }}</span>
                                        <span class="hl-badge hl-badge-indigo tabular-nums shrink-0">{{ $assignee->tasks_count }} tasks</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="px-4 py-4 text-xs text-zinc-500 dark:text-zinc-400">No assignees found.</div>
                        @endif
                    </div>

                    <div class="hl-card overflow-hidden min-w-0 max-w-full">
                        <div class="hl-card-header flex-wrap">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">No Tasks</h3>
                            @if($usersWithoutTasks->count() > 5)
                                <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#usersWithoutTasksModal">
                                    View All ({{ $usersWithoutTasks->count() }})
                                </button>
                            @endif
                        </div>
                        @if($usersWithoutTasks->isNotEmpty())
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach($usersWithoutTasks->take(5) as $user)
                                    <div class="px-4 py-2.5 text-sm text-zinc-700 dark:text-zinc-300 truncate">
                                        {{ $user->name }}
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="px-4 py-4 text-xs text-zinc-500 dark:text-zinc-400">All users have tasks assigned.</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="hl-card p-4 min-w-0 max-w-full overflow-hidden">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-3">Due-Date Pressure</h3>
                <div id="dueDateChart" class="w-full min-w-0" style="height: 210px;"></div>
            </div>

            @if($chartData)
                <div class="hl-card p-4 min-w-0 max-w-full overflow-hidden">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-3">
                        @if(request('assignee')) Tasks by Project @else Tasks by Assignee @endif
                    </h3>
                    <div id="distributionChart" class="w-full min-w-0" style="height: 210px;"></div>
                </div>
            @endif
        </div>
    </section>

    {{-- Overdue Section --}}
    @if($overdueGrouped->isNotEmpty())
        <section class="mb-6 min-w-0">
            <div class="flex items-center gap-2 mb-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-red-600 dark:text-red-400 m-0">Overdue</h2>
                <span class="hl-badge hl-badge-red tabular-nums">{{ $overdueCount }}</span>
            </div>
            <div class="space-y-3">
                @foreach($overdueGrouped as $date => $tasks)
                    <div class="hl-card overflow-hidden min-w-0 max-w-full border-red-200 dark:border-red-900/60">
                        <div class="hl-card-header flex-wrap bg-red-50/70 dark:bg-red-950/30 border-red-200/80 dark:border-red-900/50">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-red-800 dark:text-red-300 m-0">
                                {{ Carbon\Carbon::parse($date)->format('l, F j, Y') }}
                            </h3>
                            <span class="text-xs font-medium text-red-600 dark:text-red-400 tabular-nums shrink-0">
                                {{ Carbon\Carbon::parse($date)->diffForHumans() }}
                            </span>
                        </div>
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($tasks as $task)
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm font-semibold break-words">
                                                @if($task->phase)
                                                    <a href="{{ route('projects.phases.tasks.show', [$task->phase->project, $task->phase, $task]) }}"
                                                        class="schedule-task-title text-red-700 dark:text-red-400 hover:underline no-underline">
                                                        {{ $task->title }}
                                                    </a>
                                                @else
                                                    <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                                        class="schedule-task-title text-red-700 dark:text-red-400 hover:underline no-underline">
                                                        {{ $task->title }}
                                                    </a>
                                                @endif
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                                <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $task->getProject()->name }}</span>
                                                @if($task->phase)
                                                    <span class="text-zinc-300 dark:text-zinc-600">›</span>
                                                    <span class="schedule-phase-name">{{ $task->phase->name }}</span>
                                                @endif
                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                <span>{{ $task->column->name }}</span>
                                                @if($task->users->isNotEmpty())
                                                    <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                    <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="hl-badge hl-badge-red shrink-0 self-start">Overdue</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Upcoming Section --}}
    @if($rangeGrouped->isNotEmpty())
        <section class="mb-6 min-w-0">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-3">Upcoming</h2>
            <div class="space-y-3">
                @foreach($rangeGrouped as $date => $tasks)
                    @php
                        $dateObj = Carbon\Carbon::parse($date);
                        $isToday = $dateObj->isToday();
                        $isTomorrow = $dateObj->isTomorrow();
                    @endphp
                    <div class="hl-card overflow-hidden min-w-0 max-w-full {{ $isToday ? 'border-indigo-300 dark:border-indigo-800' : '' }}">
                        <div class="hl-card-header flex-wrap {{ $isToday ? 'bg-indigo-50/70 dark:bg-indigo-950/30 border-indigo-200/80 dark:border-indigo-900/50' : 'bg-zinc-50/80 dark:bg-zinc-900/60' }}">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <h3 class="text-xs font-semibold uppercase tracking-wider m-0 {{ $isToday ? 'text-indigo-700 dark:text-indigo-300' : 'text-zinc-600 dark:text-zinc-300' }}">
                                    {{ $dateObj->format('l, F j, Y') }}
                                </h3>
                                @if($isToday)
                                    <span class="hl-badge hl-badge-indigo">Today</span>
                                @elseif($isTomorrow)
                                    <span class="hl-badge hl-badge-zinc">Tomorrow</span>
                                @endif
                            </div>
                            <span class="text-xs text-zinc-400 dark:text-zinc-500 tabular-nums shrink-0">{{ $tasks->count() }} {{ Str::plural('task', $tasks->count()) }}</span>
                        </div>
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($tasks as $task)
                                @php
                                    $statusBadge = match($task->status) {
                                        'planned' => 'hl-badge-zinc',
                                        'active' => 'hl-badge-emerald',
                                        'awaiting_feedback' => 'hl-badge-amber',
                                        default => 'hl-badge-indigo',
                                    };
                                @endphp
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors {{ $task->status === 'completed' ? 'bg-zinc-50/60 dark:bg-zinc-900/40' : '' }}">
                                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 sm:gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-sm font-medium break-words">
                                                @if($task->phase)
                                                    <a href="{{ route('projects.phases.tasks.show', [$task->phase->project, $task->phase, $task]) }}"
                                                        class="schedule-task-title no-underline hover:text-indigo-600 dark:hover:text-indigo-400 {{ $task->status === 'completed' ? 'text-zinc-400 dark:text-zinc-500 line-through' : 'text-zinc-900 dark:text-zinc-100' }}">
                                                        {{ $task->title }}
                                                    </a>
                                                @else
                                                    <a href="{{ route('projects.board', ['project' => $task->getProject(), 'task' => $task->id]) }}"
                                                        class="schedule-task-title no-underline hover:text-indigo-600 dark:hover:text-indigo-400 {{ $task->status === 'completed' ? 'text-zinc-400 dark:text-zinc-500 line-through' : 'text-zinc-900 dark:text-zinc-100' }}">
                                                        {{ $task->title }}
                                                    </a>
                                                @endif
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400 min-w-0 break-words">
                                                <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ $task->getProject()->name }}</span>
                                                @if($task->phase)
                                                    <span class="text-zinc-300 dark:text-zinc-600">›</span>
                                                    <span class="schedule-phase-name">{{ $task->phase->name }}</span>
                                                @endif
                                                <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                <span>{{ $task->column->name }}</span>
                                                @if($task->users->isNotEmpty())
                                                    <span class="text-zinc-300 dark:text-zinc-600">&middot;</span>
                                                    <span>{{ $task->users->pluck('name')->join(', ') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="hl-badge {{ $statusBadge }} shrink-0 self-start">
                                            {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Empty State --}}
    @if($overdueGrouped->isEmpty() && $rangeGrouped->isEmpty())
        @include('partials.empty-state', [
            'message' => 'No tasks found in the selected date range. Tasks with due dates will appear here.',
        ])
    @endif
    </div>

    <!-- Modal for Users Without Tasks -->
    <div class="modal fade" id="usersWithoutTasksModal" tabindex="-1" aria-labelledby="usersWithoutTasksModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="usersWithoutTasksModalLabel">
                        Users Without Tasks ({{ $usersWithoutTasks->count() }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    @if($usersWithoutTasks->isNotEmpty())
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($usersWithoutTasks as $user)
                                <div class="px-4 py-2.5 text-sm text-zinc-800 dark:text-zinc-200">
                                    {{ $user->name }}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="p-4 text-sm text-zinc-500 dark:text-zinc-400 m-0">All users have tasks assigned.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

<script>
// Persist schedule filters across sessions using localStorage
(function() {
    const form = document.getElementById('scheduleFilterForm');
    const filterNames = ['start', 'end', 'project_id', 'assignee', 'status'];
    const STORAGE_KEY = 'hacklog_schedule_filters';

    function saveFilters() {
        const filters = {};
        filterNames.forEach(name => {
            const input = form.querySelector(`[name="${name}"]`);
            if (input && input.value) {
                filters[name] = input.value;
            }
        });
        localStorage.setItem(STORAGE_KEY, JSON.stringify(filters));
    }

    function loadAndApplyFilters() {
        const savedFilters = localStorage.getItem(STORAGE_KEY);
        if (!savedFilters) return;

        const filters = JSON.parse(savedFilters);
        const currentParams = new URLSearchParams(window.location.search);
        const hasQueryParams = currentParams.toString().length > 0;

        if (!hasQueryParams) {
            const newParams = new URLSearchParams();
            let hasFilters = false;

            filterNames.forEach(name => {
                if (filters[name]) {
                    newParams.set(name, filters[name]);
                    hasFilters = true;
                }
            });

            if (hasFilters) {
                window.location.search = newParams.toString();
            }
        }
    }

    loadAndApplyFilters();

    filterNames.forEach(name => {
        const input = form.querySelector(`[name="${name}"]`);
        if (input) {
            input.addEventListener('change', function() {
                saveFilters();
                form.submit();
            });
        }
    });

    document.getElementById('resetFilters').addEventListener('click', function() {
        localStorage.removeItem(STORAGE_KEY);
        window.location.href = window.location.pathname;
    });
})();
</script>

<script src="https://www.gstatic.com/charts/loader.js"></script>
<script>
    google.charts.load('current', {'packages':['corechart']});
    google.charts.setOnLoadCallback(drawCharts);

    window.addEventListener('hacklog-theme-change', function() {
        if (document.getElementById('dueDateChart')) drawCharts();
    });

function drawCharts() {
    var isDark = document.documentElement.classList.contains('theme-dark') || document.body.classList.contains('theme-dark');
    var chartBg = isDark ? '#18181b' : '#ffffff';
    var textColor = isDark ? '#a1a1aa' : '#52525b';
    var gridColor = isDark ? '#27272a' : '#e4e4e7';
    var annotationColor = isDark ? '#e4e4e7' : '#18181b';

    var dueData = google.visualization.arrayToDataTable([
        ['Bucket', 'Count', {role: 'annotation'}],
        ['Overdue', {{ $dueDateBuckets['overdue'] }}, '{{ $dueDateBuckets['overdue'] }}'],
        ['Next 7 days', {{ $dueDateBuckets['next7'] }}, '{{ $dueDateBuckets['next7'] }}'],
        ['Next 14 days', {{ $dueDateBuckets['next14'] }}, '{{ $dueDateBuckets['next14'] }}'],
        ['Later', {{ $dueDateBuckets['later'] }}, '{{ $dueDateBuckets['later'] }}']
    ]);
    var dueOptions = {
        backgroundColor: chartBg,
        chartArea: {width: '78%', height: '72%'},
        legend: {position: 'bottom', textStyle: {color: textColor, fontSize: 11}},
        bars: 'horizontal',
        colors: ['#ef4444', '#f97316', '#eab308', '#71717a'],
        hAxis: {textStyle: {color: textColor, fontSize: 11}, baselineColor: gridColor, gridlines: {color: gridColor}},
        vAxis: {textStyle: {color: textColor, fontSize: 11}, baselineColor: gridColor},
        annotations: {
            alwaysOutside: true,
            textStyle: {
                fontSize: 11,
                color: annotationColor
            }
        }
    };
    var dueChart = new google.visualization.BarChart(document.getElementById('dueDateChart'));
    dueChart.draw(dueData, dueOptions);

    @if($chartData)
    var distData = google.visualization.arrayToDataTable([
        ['Category', 'Count', {role: 'annotation'}],
        @foreach($chartData as $key => $value)
        ['{{ addslashes($key) }}', {{ $value }}, '{{ $value }}'],
        @endforeach
    ]);
    var distOptions = {
        backgroundColor: chartBg,
        chartArea: {width: '78%', height: '72%'},
        legend: {position: 'bottom', textStyle: {color: textColor, fontSize: 11}},
        colors: ['#6366f1'],
        hAxis: {textStyle: {color: textColor, fontSize: 11}, baselineColor: gridColor, gridlines: {color: gridColor}},
        vAxis: {textStyle: {color: textColor, fontSize: 11}, baselineColor: gridColor},
        annotations: {
            alwaysOutside: true,
            textStyle: {
                fontSize: 11,
                color: annotationColor
            }
        }
    };
    var distChart = new google.visualization.BarChart(document.getElementById('distributionChart'));
    distChart.draw(distData, distOptions);
    @endif
}
</script>
@endsection
