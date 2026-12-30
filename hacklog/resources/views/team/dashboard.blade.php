@extends('layouts.app')

@section('title', 'Team Dashboard')

@push('styles')
<style>
    .hl-team-tabs.nav-tabs {
        border-bottom: 1px solid #e4e4e7;
        gap: 0.25rem;
    }
    html.theme-dark .hl-team-tabs.nav-tabs {
        border-bottom-color: #27272a;
    }
    .hl-team-tabs .nav-link {
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        padding: 0.5rem 0.75rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #71717a;
        background: transparent;
    }
    .hl-team-tabs .nav-link:hover {
        color: #18181b;
        border-bottom-color: #d4d4d8;
    }
    .hl-team-tabs .nav-link.active {
        color: #4f46e5;
        border-bottom-color: #4f46e5;
        font-weight: 600;
        background: transparent;
    }
    html.theme-dark .hl-team-tabs .nav-link {
        color: #a1a1aa;
    }
    html.theme-dark .hl-team-tabs .nav-link:hover {
        color: #f4f4f5;
        border-bottom-color: #3f3f46;
    }
    html.theme-dark .hl-team-tabs .nav-link.active {
        color: #818cf8;
        border-bottom-color: #818cf8;
    }
</style>
@endpush

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Team Dashboard</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Situational awareness of team workload and schedule pressure</p>
        </div>
    </div>

    <!-- Filters & Sorting -->
    <div class="hl-card p-4 mb-6">
        <form method="GET" action="{{ url('/team') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="start_date" class="hl-label !text-xs">Start Date</label>
                <input type="date" class="hl-input !py-1.5 !text-xs" id="start_date" name="start_date" value="{{ $startDate }}">
            </div>
            <div>
                <label for="end_date" class="hl-label !text-xs">End Date</label>
                <input type="date" class="hl-input !py-1.5 !text-xs" id="end_date" name="end_date" value="{{ $endDate }}">
            </div>
            <div>
                <label for="sort" class="hl-label !text-xs">Sort By</label>
                <select class="hl-select !py-1.5 !text-xs" id="sort" name="sort" onchange="this.form.submit()">
                    <option value="name" @selected($sort === 'name')>Name (A–Z)</option>
                    <option value="total_tasks" @selected($sort === 'total_tasks')>Total Tasks</option>
                    <option value="overdue_tasks" @selected($sort === 'overdue_tasks')>Overdue Tasks</option>
                </select>
            </div>
            <div class="flex items-center gap-2 pb-1.5">
                <input type="checkbox"
                       class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900"
                       id="include_clients"
                       name="include_clients"
                       value="1"
                       @checked($includeClients)
                       onchange="this.form.submit()">
                <label for="include_clients" class="text-xs font-medium text-zinc-700 dark:text-zinc-300 m-0 cursor-pointer select-none">Include clients</label>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Apply Filter</button>
                <a href="{{ url('/team') }}" class="hl-btn hl-btn-secondary hl-btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <!-- Team Member Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ($teamMetrics as $metrics)
            @php
                $nameParts = preg_split('/\s+/', trim((string) $metrics['user']->name));
                $initials = strtoupper(substr($nameParts[0] ?? '', 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
            @endphp
            <div class="hl-card overflow-hidden flex flex-col">
                <div class="hl-card-header">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="hl-user-avatar">{{ $initials }}</span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 min-w-0">
                                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0 truncate">{{ $metrics['user']->name }}</h2>
                                @if ($metrics['user']->isClient())
                                    <span class="hl-badge hl-badge-zinc shrink-0">Client</span>
                                @endif
                            </div>
                            <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $metrics['user']->email }}</div>
                        </div>
                    </div>
                </div>
                <div class="hl-card-body flex-1">
                    @if ($metrics['summary']['total_tasks'] === 0)
                        <p class="text-sm text-zinc-500 dark:text-zinc-400 text-center py-8 m-0">No tasks in selected date range</p>
                    @else
                        <!-- Tabs -->
                        <ul class="nav nav-tabs hl-team-tabs mb-4" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="overview-tab-{{ $metrics['user']->id }}"
                                    data-bs-toggle="tab" data-bs-target="#overview-{{ $metrics['user']->id }}"
                                    type="button" role="tab">Overview</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="projects-tab-{{ $metrics['user']->id }}"
                                    data-bs-toggle="tab" data-bs-target="#projects-{{ $metrics['user']->id }}"
                                    type="button" role="tab">Projects ({{ $metrics['projects']->count() }})</button>
                            </li>
                        </ul>

                        <!-- Tab Content -->
                        <div class="tab-content">
                            <!-- Overview Tab -->
                            <div class="tab-pane fade show active space-y-5" id="overview-{{ $metrics['user']->id }}" role="tabpanel">
                                <!-- Basic Summary -->
                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2.5 m-0">Summary</h3>
                                    <div class="grid grid-cols-2 gap-2 mb-2">
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2.5 text-center">
                                            <div class="text-xl font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['summary']['total_tasks'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Total Tasks</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2.5 text-center">
                                            <div class="text-xl font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['summary']['distinct_projects'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Projects</div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2">
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['summary']['open_tasks'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Planned</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['summary']['in_progress_tasks'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Active</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['summary']['completed_tasks'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Completed</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Priority & Workload -->
                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2.5 m-0">Open Work</h3>
                                    <div class="grid grid-cols-3 gap-2 mb-2">
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-red-600 dark:text-red-400 tabular-nums">{{ $metrics['priority']['high'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">↑ High</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-amber-600 dark:text-amber-400 tabular-nums">{{ $metrics['priority']['medium'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">~ Medium</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-600 dark:text-zinc-400 tabular-nums">{{ $metrics['priority']['low'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">↓ Low</div>
                                        </div>
                                    </div>
                                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2.5 text-center mb-2">
                                        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['weighted_load'] ?: '—' }}</div>
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Weighted Load <span class="text-zinc-400 dark:text-zinc-500">(XS=1 S=2 M=3 L=5 XL=8)</span></div>
                                    </div>
                                    @if(($metrics['weighted_completion_pct'] ?? null) !== null)
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2.5">
                                            <div class="flex justify-between items-center mb-1.5 text-xs">
                                                <span class="text-zinc-500 dark:text-zinc-400">Weighted completion</span>
                                                <span class="font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['weighted_completion_pct'] }}%</span>
                                            </div>
                                            <div class="h-1.5 rounded-full bg-zinc-200 dark:bg-zinc-800 overflow-hidden">
                                                <div class="h-full bg-emerald-500 rounded-full" role="progressbar"
                                                     style="width: {{ $metrics['weighted_completion_pct'] }}%"></div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Status Breakdown Chart -->
                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2 m-0">Status Breakdown</h3>
                                    <div id="status_chart_{{ $metrics['user']->id }}" style="height: 200px;"></div>
                                    @if (config('app.debug'))
                                        <div class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums mt-1">
                                            Debug: P={{ $metrics['summary']['open_tasks'] }},
                                            A={{ $metrics['summary']['in_progress_tasks'] }},
                                            C={{ $metrics['summary']['completed_tasks'] }}
                                        </div>
                                    @endif
                                </div>

                                <!-- Due Pressure -->
                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2.5 m-0">Due Date Pressure</h3>
                                    <div class="grid grid-cols-2 gap-2 mb-3">
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold tabular-nums {{ $metrics['due_pressure']['overdue'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                                                {{ $metrics['due_pressure']['overdue'] }}
                                            </div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Overdue</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['due_pressure']['next_7_days'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Next 7 Days</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['due_pressure']['next_14_days'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Next 14 Days</div>
                                        </div>
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/50 p-2 text-center">
                                            <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $metrics['due_pressure']['later'] }}</div>
                                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Later</div>
                                        </div>
                                    </div>
                                    <div id="due_pressure_chart_{{ $metrics['user']->id }}" style="height: 200px;"></div>
                                </div>
                            </div>

                            <!-- Projects Tab -->
                            <div class="tab-pane fade" id="projects-{{ $metrics['user']->id }}" role="tabpanel">
                                @if ($metrics['projects']->count() > 0)
                                    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                        @foreach ($metrics['projects'] as $project)
                                            <a href="{{ route('projects.show', $project['id']) }}"
                                               class="block px-3.5 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors no-underline">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100 truncate">{{ $project['name'] }}</span>
                                                    <span class="hl-badge hl-badge-indigo tabular-nums shrink-0">{{ $project['active_task_count'] }} active</span>
                                                </div>
                                                <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums mt-0.5">{{ $project['total_task_count'] }} total tasks in range</div>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400 text-center py-6 m-0">No projects with active tasks</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endsection

@push('scripts')
    <script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
    <script>
        google.charts.load('current', {
            'packages': ['corechart']
        });
        google.charts.setOnLoadCallback(drawCharts);

        window.addEventListener('hacklog-theme-change', function() {
            drawCharts();
        });

        function drawCharts() {
            var isDark = document.documentElement.classList.contains('theme-dark') || document.body.classList.contains('theme-dark');
            var chartBg = isDark ? '#18181b' : '#ffffff';
            var textColor = isDark ? '#a1a1aa' : '#52525b';
            var gridColor = isDark ? '#27272a' : '#e4e4e7';

            @foreach ($teamMetrics as $metrics)
                @if ($metrics['summary']['total_tasks'] > 0)
                    // Status Breakdown Donut Chart
                    var statusData{{ $metrics['user']->id }} = google.visualization.arrayToDataTable([
                        ['Status', 'Count'],
                        ['Planned', {{ $metrics['summary']['open_tasks'] }}],
                        ['Active', {{ $metrics['summary']['in_progress_tasks'] }}],
                        ['Completed', {{ $metrics['summary']['completed_tasks'] }}]
                    ]);

                    var statusOptions{{ $metrics['user']->id }} = {
                        pieHole: 0.45,
                        colors: ['#71717a', '#6366f1', '#10b981'],
                        backgroundColor: chartBg,
                        pieSliceBorderColor: chartBg,
                        legend: {
                            position: 'bottom',
                            textStyle: { fontSize: 11, color: textColor }
                        },
                        chartArea: { width: '90%', height: '72%' },
                        pieSliceText: 'value',
                        tooltip: { textStyle: { fontSize: 12, color: '#18181b' } }
                    };

                    var statusChart{{ $metrics['user']->id }} = new google.visualization.PieChart(
                        document.getElementById('status_chart_{{ $metrics['user']->id }}')
                    );
                    statusChart{{ $metrics['user']->id }}.draw(statusData{{ $metrics['user']->id }},
                        statusOptions{{ $metrics['user']->id }});

                    // Due Pressure Bar Chart
                    var duePressureData{{ $metrics['user']->id }} = google.visualization.arrayToDataTable([
                        ['Category', 'Tasks', { role: 'style' }],
                        ['Overdue', {{ $metrics['due_pressure']['overdue'] }}, '#ef4444'],
                        ['Next 7 Days', {{ $metrics['due_pressure']['next_7_days'] }}, '#f59e0b'],
                        ['Next 14 Days', {{ $metrics['due_pressure']['next_14_days'] }}, '#6366f1'],
                        ['Later', {{ $metrics['due_pressure']['later'] }}, '#71717a']
                    ]);

                    var duePressureOptions{{ $metrics['user']->id }} = {
                        legend: 'none',
                        backgroundColor: chartBg,
                        chartArea: { width: '74%', height: '72%' },
                        hAxis: { minValue: 0, textStyle: { fontSize: 11, color: textColor }, baselineColor: gridColor, gridlines: { color: gridColor } },
                        vAxis: { textStyle: { fontSize: 11, color: textColor }, baselineColor: gridColor }
                    };

                    var duePressureChart{{ $metrics['user']->id }} = new google.visualization.BarChart(
                        document.getElementById('due_pressure_chart_{{ $metrics['user']->id }}')
                    );
                    duePressureChart{{ $metrics['user']->id }}.draw(duePressureData{{ $metrics['user']->id }},
                        duePressureOptions{{ $metrics['user']->id }});
                @endif
            @endforeach
        }

        window.addEventListener('resize', function() {
            drawCharts();
        });
    </script>
@endpush
