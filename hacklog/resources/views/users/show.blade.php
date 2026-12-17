@extends('layouts.app')

@section('title', $user->name . ' - User Profile')

@section('content')
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li>
                <a href="{{ route('users.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">Users</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">{{ $user->name }}</li>
        </ol>
    </nav>

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">{{ $user->name }}</h1>
                <span class="hl-badge
                    @if($user->isAdmin()) hl-badge-red
                    @elseif($user->isClient()) hl-badge-indigo
                    @else hl-badge-zinc
                    @endif">
                    {{ ucfirst($user->role) }}
                </span>
                @if($user->isActive())
                    <span class="hl-badge hl-badge-emerald">Active</span>
                @else
                    <span class="hl-badge hl-badge-amber">Inactive</span>
                @endif
            </div>
            @if(!empty($user->nicknames))
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">{{ $user->nicknamesAsString() }}</p>
            @endif
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0 tabular-nums">
                Joined {{ $user->created_at->format('F j, Y') }}
                @if($user->most_recent_activity)
                    <span class="mx-1.5 text-zinc-300 dark:text-zinc-700">·</span>
                    Last activity {{ $user->most_recent_activity->diffForHumans() }}
                @endif
            </p>
        </div>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('users.edit', $user) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit User</a>
        @endif
    </div>

    <div class="space-y-6">
        {{-- Current Workload Snapshot --}}
        <section class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Current Workload</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Active tasks in the next 30 days</p>
                </div>
            </div>
            <div class="hl-card-body">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $totalActiveTasks }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Active Tasks</div>
                    </div>
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-sky-600 dark:text-sky-400 tabular-nums">{{ $inProgressTasks }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">In Progress</div>
                    </div>
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-red-600 dark:text-red-400 tabular-nums">{{ $overdueTasks }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Overdue</div>
                    </div>
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-amber-600 dark:text-amber-400 tabular-nums">{{ $dueNext7Days }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Due Next 7 Days</div>
                    </div>
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-zinc-800 dark:text-zinc-200 tabular-nums">{{ $distinctActiveProjects }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Active Projects</div>
                    </div>
                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 p-3 text-center">
                        <div class="text-2xl font-semibold text-zinc-500 dark:text-zinc-400 tabular-nums">{{ $tasksWithoutDueDates }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">No Due Date</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Footprint & Activity Snapshot --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Activity Footprint --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Footprint</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">All-time task involvement</p>
                    </div>
                </div>
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Total Tasks Assigned</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $totalTasksAssigned }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Planned</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksPlanned }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Active</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksActive }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Completed</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksCompleted }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Distinct Projects</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $distinctProjectsLifetime }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Tasks Created</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $totalTasksCreated }}</span>
                    </div>
                </div>
            </section>

            {{-- Activity Snapshot --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Activity Snapshot</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Engagement in the last 30 days</p>
                    </div>
                </div>
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Tasks Created</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksCreatedLast30 }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Tasks Updated</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksUpdatedLast30 }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Comments Posted</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $commentsPostedLast30 }}</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span class="text-zinc-500 dark:text-zinc-400">Tasks Completed</span>
                        <span class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $tasksCompletedLast30 }}</span>
                    </div>
                </div>
            </section>
        </div>

        {{-- Charts Row --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Status Breakdown</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">All currently assigned tasks</p>
                    </div>
                </div>
                <div class="hl-card-body">
                    <div id="status-chart" style="height: 280px;"></div>
                </div>
            </section>

            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Due Pressure</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Timeline of active task due dates</p>
                    </div>
                </div>
                <div class="hl-card-body">
                    <div id="due-pressure-chart" style="height: 280px;"></div>
                </div>
            </section>
        </div>

        {{-- Active Projects List --}}
        <section class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Active Projects</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Projects with open or in-progress tasks</p>
                </div>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $activeProjectsData->count() }}</span>
            </div>
            @if($activeProjectsData->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="hl-table">
                        <thead>
                            <tr>
                                <th>Project</th>
                                <th class="text-right">Active Tasks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeProjectsData as $projectData)
                                <tr>
                                    <td>
                                        <a href="{{ route('projects.board', $projectData['project']) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">
                                            {{ $projectData['project']->name }}
                                        </a>
                                    </td>
                                    <td class="text-right">
                                        <span class="hl-badge hl-badge-zinc tabular-nums">{{ $projectData['active_task_count'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                    No active projects at this time
                </div>
            @endif
        </section>

        {{-- Recent Activity --}}
        <section class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Recent Activity</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Last 30 days (up to 50 items)</p>
                </div>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $recentActivities->count() }}</span>
            </div>

            @if($recentActivities->isEmpty())
                <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                    No recent activity
                </div>
            @else
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    @php
                        $lastDate = null;
                    @endphp
                    @foreach($recentActivities as $activity)
                        @php
                            $currentDate = $activity->created_at->format('Y-m-d');
                            $showDateHeader = $lastDate !== $currentDate;
                            $lastDate = $currentDate;
                        @endphp

                        @if($showDateHeader)
                            <div class="px-4 py-2 bg-zinc-50/80 dark:bg-zinc-900/60">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                                    {{ $activity->created_at->format('l, F j') }}
                                </span>
                            </div>
                        @endif

                        <div class="px-4 py-3 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 text-[13px] text-zinc-700 dark:text-zinc-300 leading-relaxed">
                                    @if($activity->type === 'project')
                                        {{-- Project Activity --}}
                                        @if($activity->action === 'created')
                                            Created project
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @elseif($activity->action === 'updated')
                                            Updated project
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @elseif($activity->action === 'status_changed')
                                            Changed status of
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                            from <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                            to <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                        @else
                                            {{ $activity->action }} on project
                                            @if($activity->project)
                                                <a href="{{ route('projects.show', $activity->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ $activity->project->name }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @endif
                                    @elseif($activity->type === 'task')
                                        {{-- Task Activity --}}
                                        @if($activity->action === 'created')
                                            Created task
                                            @if(isset($activity->task))
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                                <span class="text-zinc-500 dark:text-zinc-400">in {{ $activity->task->column->project->name }}</span>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @elseif($activity->action === 'status_changed')
                                            Changed status from
                                            <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                            to
                                            <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                            on task
                                            @if($activity->task)
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @elseif($activity->action === 'assigned')
                                            Was assigned to task
                                            @if($activity->task)
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @elseif($activity->action === 'unassigned')
                                            Was unassigned from task
                                            @if($activity->task)
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @else
                                            {{ $activity->action }} on task
                                            @if($activity->task)
                                                <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                            @else
                                                <span class="text-zinc-400 dark:text-zinc-500">(deleted)</span>
                                            @endif
                                        @endif
                                    @elseif($activity->type === 'comment')
                                        {{-- Task Comment --}}
                                        Commented on task
                                        @if($activity->task)
                                            <a href="{{ route('projects.board', $activity->task->column->project) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">{{ Str::limit($activity->task->title, 50) }}</a>
                                            <span class="text-zinc-500 dark:text-zinc-400">in {{ $activity->task->column->project->name }}</span>
                                        @else
                                            <span class="text-zinc-400 dark:text-zinc-500">(deleted task)</span>
                                        @endif
                                        @if($activity->body)
                                            <div class="text-xs text-zinc-500 dark:text-zinc-400 italic mt-1">{{ Str::limit(strip_tags($activity->body), 100) }}</div>
                                        @endif
                                    @endif
                                </div>
                                <div class="text-xs text-zinc-400 dark:text-zinc-500 whitespace-nowrap tabular-nums shrink-0">
                                    {{ $activity->created_at->format('g:i A') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Google Charts --}}
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
    <script type="text/javascript">
        google.charts.load('current', {'packages':['corechart']});
        google.charts.setOnLoadCallback(drawCharts);

        function drawCharts() {
            var isDark = document.documentElement.classList.contains('theme-dark');
            var textColor = isDark ? '#a1a1aa' : '#52525b';
            var gridColor = isDark ? '#27272a' : '#e4e4e7';

            // Status Breakdown Donut Chart
            var statusData = google.visualization.arrayToDataTable([
                ['Status', 'Count'],
                ['Open', {{ $statusBreakdown['open'] }}],
                ['In Progress', {{ $statusBreakdown['in_progress'] }}],
                ['Done', {{ $statusBreakdown['done'] }}]
            ]);

            var statusOptions = {
                pieHole: 0.45,
                colors: ['#71717a', '#6366f1', '#10b981'],
                legend: { position: 'bottom', textStyle: { color: textColor, fontSize: 12 } },
                chartArea: { width: '90%', height: '72%' },
                backgroundColor: 'transparent',
                pieSliceText: 'value',
                pieSliceBorderColor: isDark ? '#18181b' : '#ffffff'
            };

            var statusChart = new google.visualization.PieChart(document.getElementById('status-chart'));
            statusChart.draw(statusData, statusOptions);

            // Due Pressure Bar Chart
            var duePressureData = google.visualization.arrayToDataTable([
                ['Period', 'Tasks', { role: 'style' }],
                ['Overdue', {{ $duePressure['overdue'] }}, '#ef4444'],
                ['Next 7 Days', {{ $duePressure['next_7_days'] }}, '#f59e0b'],
                ['Next 14 Days', {{ $duePressure['next_14_days'] }}, '#6366f1'],
                ['Later', {{ $duePressure['later'] }}, '#71717a']
            ]);

            var duePressureOptions = {
                legend: { position: 'none' },
                chartArea: { width: '78%', height: '72%' },
                backgroundColor: 'transparent',
                hAxis: {
                    minValue: 0,
                    format: '0',
                    textStyle: { color: textColor, fontSize: 12 },
                    gridlines: { color: gridColor },
                    baselineColor: gridColor
                },
                vAxis: {
                    textStyle: { color: textColor, fontSize: 12 }
                }
            };

            var duePressureChart = new google.visualization.BarChart(document.getElementById('due-pressure-chart'));
            duePressureChart.draw(duePressureData, duePressureOptions);
        }

        // Redraw charts on window resize and theme change
        window.addEventListener('resize', function() {
            if (typeof google !== 'undefined' && google.visualization) {
                drawCharts();
            }
        });
        window.addEventListener('hacklog-theme-change', function() {
            if (typeof google !== 'undefined' && google.visualization) {
                drawCharts();
            }
        });
    </script>
@endsection
