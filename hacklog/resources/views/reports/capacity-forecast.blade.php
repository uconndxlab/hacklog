@extends('layouts.app')

@section('title', 'Reports - Capacity Forecast')

@section('content')

@php
    $segBase = 'px-3 py-1.5 rounded-md text-xs font-medium transition-colors no-underline';
    $segActive = 'bg-white dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 shadow-xs';
    $segInactive = 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100';
@endphp

@include('reports.partials.nav', [
    'title' => 'Staff Workload',
    'subtitle' => 'Team capacity forecasts and weekly task assignments',
])

<div class="space-y-5">

    {{-- Workload navigation --}}
    <nav class="inline-flex flex-wrap items-center p-1 rounded-lg bg-zinc-100 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">

        <a class="{{ $segBase }} {{ $segInactive }}"
           href="{{ route('reports.workload') }}">
            By task assignment
        </a>

        <a class="{{ $segBase }} {{ $segInactive }}"
           href="{{ route('reports.workload', ['by' => \App\Http\Controllers\ReportController::WORKLOAD_BY_TEAM]) }}">
            By project team
        </a>

        <a class="{{ $segBase }} {{ $segInactive }}"
           href="{{ route('reports.workload', ['by' => \App\Http\Controllers\ReportController::WORKLOAD_BY_LEADER]) }}">
            By project leader
        </a>

        <a class="{{ $segBase }} {{ $segActive }}"
           href="{{ route('reports.workload', ['by' => 'forecast']) }}">
            By capacity forecast
        </a>

    </nav>

    {{-- Summary metrics --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="hl-card p-4">
            <div class="text-xs text-zinc-500">
                Current week forecast
            </div>
            <div class="text-3xl font-semibold mt-2">
                {{ $totals[0]['hours'] }}h
            </div>
            <div class="text-xs text-zinc-500 mt-1">
                Available project hours
            </div>
        </div>

        <div class="hl-card p-4">
            <div class="text-xs text-zinc-500">
                Forecast coverage
            </div>
            <div class="text-3xl font-semibold mt-2">
                {{ $totals[0]['submitted'] }} / {{ $totalUsers }}
            </div>
            <div class="text-xs text-zinc-500 mt-1">
                Active team members and admins with forecasts
            </div>
        </div>

        <div class="hl-card p-4">
            <div class="text-xs text-zinc-500">
                Overdue assignments
            </div>
            <div class="text-3xl font-semibold mt-2 {{ $totalOverdue > 0 ? 'text-red-600 dark:text-red-400' : '' }}">
                {{ $totalOverdue }}
            </div>
            <div class="text-xs text-zinc-500 mt-1">
                Excluded from weekly task counts
            </div>
        </div>

    </div>

    {{-- Legend and filter --}}
    <div class="flex flex-wrap items-center justify-between gap-3">

        <div class="flex flex-wrap items-center gap-4 text-xs">

            <span class="flex items-center gap-2">
                <span class="w-3 h-3 rounded bg-green-200"></span>
                Low workload (0-1 tasks)
            </span>

            <span class="flex items-center gap-2">
                <span class="w-3 h-3 rounded bg-zinc-300"></span>
                Other workload
            </span>

            <span class="text-zinc-500">
                &mdash; No forecast
            </span>

        </div>

        <select id="capacity-filter"
                class="hl-select !w-auto !text-xs">
            <option value="all">All team members and admins</option>
            <option value="low">Low workload this week</option>
            <option value="missing">Missing current forecast</option>
            <option value="overdue">Has overdue tasks</option>
        </select>

    </div>

    {{-- Weekly capacity table --}}
    <div class="hl-card overflow-x-auto">

        <table class="w-full text-sm">

            <thead class="bg-zinc-50 dark:bg-zinc-800">

                <tr>

                    <th class="px-4 py-3 text-left">
                        Staff member
                    </th>

                    @foreach($weeks as $week)

                        <th class="px-3 py-3 text-center whitespace-nowrap">

                            <div class="font-semibold">
                                {{ $week['label'] }}
                            </div>

                            @if($week['is_current'])
                                <div class="text-xs text-indigo-600 dark:text-indigo-400">
                                    Current week
                                </div>
                            @endif

                        </th>

                    @endforeach

                    <th class="px-4 py-3 text-center">
                        Overdue
                    </th>

                </tr>

            </thead>

            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                @foreach($rows as $row)

                    <tr class="capacity-row"
                        data-low="{{ $row['weeks'][0]['color'] === 'green' ? '1' : '0' }}"
                        data-missing="{{ $row['weeks'][0]['hours'] === null ? '1' : '0' }}"
                        data-overdue="{{ $row['overdue_count'] > 0 ? '1' : '0' }}">

                        <td class="px-4 py-3 whitespace-nowrap">

                            <a href="{{ route('users.show', $row['user']) }}"
                               class="font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 no-underline">
                                {{ $row['user']->name }}
                            </a>

                        </td>

                        @foreach($row['weeks'] as $i => $cell)

                            @php
                                $cellClass = match($cell['color']) {
                                    'green' => 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300',
                                    'gray' => 'bg-zinc-100 text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200',
                                    default => 'bg-transparent text-zinc-500',
                                };
                            @endphp

                            <td class="relative p-0 text-center h-20">

                                <button type="button"
                                        class="capacity-cell absolute inset-0 w-full h-full rounded-lg px-3 py-2 {{ $cellClass }} cursor-pointer transition-all hover:brightness-95 dark:hover:brightness-125 focus-visible:ring-2 focus-visible:ring-indigo-400"
                                        data-user="{{ $row['user']->name }}"
                                        data-week="{{ $weeks[$i]['label'] }}"
                                        data-hours="{{ $cell['hours'] === null ? 'Not forecasted' : $cell['hours'].' hours' }}"
                                        data-tasks="{{ json_encode($cell['tasks'], JSON_INVALID_UTF8_SUBSTITUTE) }}"
                                        aria-label="View tasks for {{ $row['user']->name }}, {{ $weeks[$i]['label'] }}">

                                    <div class="text-lg font-semibold tabular-nums">
                                        {{ $cell['hours'] === null ? '—' : $cell['hours'].'h' }}
                                    </div>

                                    <div class="text-xs mt-1">
                                        {{ $cell['task_count'] }}
                                        {{ $cell['task_count'] === 1 ? 'task' : 'tasks' }}
                                    </div>

                                </button>

                            </td>

                        @endforeach

                        <td class="relative px-4 py-3 text-center">

                            @if($row['overdue_count'] > 0)

                                <button type="button"
                                        class="capacity-cell absolute inset-0 w-full h-full rounded-lg bg-red-50 hover:bg-red-100 dark:bg-red-950/30 dark:hover:bg-red-900/50 text-red-600 dark:text-red-400 font-semibold cursor-pointer transition-colors focus-visible:ring-2 focus-visible:ring-red-400"
                                        data-user="{{ $row['user']->name }}"
                                        data-week="Overdue tasks"
                                        data-hours="Excluded from weekly workload"
                                        data-tasks="{{ json_encode($row['overdue_tasks'], JSON_INVALID_UTF8_SUBSTITUTE) }}">

                                    {{ $row['overdue_count'] }}

                                </button>

                            @else

                                <span class="text-zinc-400">
                                    &mdash;
                                </span>

                            @endif

                        </td>

                    </tr>

                @endforeach

            </tbody>

            {{-- Team totals --}}
            <tfoot class="bg-zinc-50 dark:bg-zinc-800 border-t border-zinc-200 dark:border-zinc-700">

                <tr>

                    <td class="px-4 py-4 font-semibold">
                        Team total
                    </td>

                    @foreach($totals as $total)

                        <td class="px-3 py-4 text-center">

                            <div class="font-semibold text-lg">
                                {{ $total['hours'] }}h
                            </div>

                            <div class="text-xs text-zinc-500">
                                {{ $total['tasks'] }} tasks
                            </div>

                            <div class="text-xs text-zinc-500">
                                {{ $total['submitted'] }}/{{ $totalUsers }} forecasted
                            </div>

                        </td>

                    @endforeach

                    <td class="text-center font-semibold">
                        {{ $totalOverdue }}
                    </td>

                </tr>

            </tfoot>

        </table>

    </div>

    <p class="text-xs text-zinc-500">
        Green indicates a positive forecast with zero or one assigned task.
        Task counts do not measure estimated effort.
        Tasks spanning multiple weeks are counted in each applicable week.
        Team totals include shared task assignments.
        Summary metrics and totals represent all active team members and admins, regardless of the staff filter.
    </p>

    {{-- Historical forecasts --}}
    <details class="hl-card">

        <summary class="cursor-pointer p-4 font-medium">
            Historical Forecasts
        </summary>

        <div class="overflow-x-auto border-t border-zinc-200 dark:border-zinc-700">

            @if($history->isEmpty())

                <p class="p-4 text-sm text-zinc-500">
                    No historical forecasts yet.
                </p>

            @else

                <table class="w-full text-sm">

                    <thead class="bg-zinc-50 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-3 text-left">Staff member</th>
                            <th class="px-4 py-3 text-left">Week</th>
                            <th class="px-4 py-3 text-right">Forecast hours</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">

                        @foreach($history as $forecast)

                            <tr>
                                <td class="px-4 py-3">
                                    {{ $forecast->user?->name ?? 'Unknown user' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $forecast->week_start->format('M j, Y') }}
                                    -
                                    {{ $forecast->week_start->copy()->addDays(6)->format('M j, Y') }}
                                </td>

                                <td class="px-4 py-3 text-right">
                                    {{ $forecast->forecast_hours ?? '—' }}
                                </td>
                            </tr>

                        @endforeach

                    </tbody>

                </table>

            @endif

        </div>

    </details>

</div>

{{-- Task details popup --}}
<div class="modal fade"
     id="capacityTaskModal"
     tabindex="-1"
     aria-labelledby="capacity-modal-title"
     aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="capacity-modal-title">
                    Assigned tasks
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                </button>

            </div>

            <div class="modal-body">

                <p id="capacity-modal-summary"
                   class="text-sm text-zinc-500 mb-4">
                </p>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead>
                            <tr>
                                <th class="p-2 text-left">Task</th>
                                <th class="p-2 text-left">Project</th>
                                <th class="p-2 text-left">Due date</th>
                                <th class="p-2 text-left">Status</th>
                            </tr>
                        </thead>

                        <tbody id="capacity-modal-tasks"></tbody>

                    </table>

                </div>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="hl-btn hl-btn-secondary"
                        data-bs-dismiss="modal">
                    Close
                </button>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const filter = document.getElementById('capacity-filter');

    filter.addEventListener('change', function () {

        document.querySelectorAll('.capacity-row').forEach(function (row) {

            const visible =
                filter.value === 'all'
                || (filter.value === 'low' && row.dataset.low === '1')
                || (filter.value === 'missing' && row.dataset.missing === '1')
                || (filter.value === 'overdue' && row.dataset.overdue === '1');

            row.hidden = !visible;

        });

    });

    const modalElement = document.getElementById('capacityTaskModal');

    document.querySelectorAll('.capacity-cell').forEach(function (button) {

        button.addEventListener('click', function () {

            const tasks = JSON.parse(button.dataset.tasks || '[]');

            document.getElementById('capacity-modal-title').textContent =
                button.dataset.user + ' - ' + button.dataset.week;

            document.getElementById('capacity-modal-summary').textContent =
                button.dataset.hours + ' | ' + tasks.length + ' task(s)';

            const tbody = document.getElementById('capacity-modal-tasks');

            tbody.replaceChildren();

            if (tasks.length === 0) {

                const row = document.createElement('tr');
                const cell = document.createElement('td');

                cell.colSpan = 4;
                cell.className = 'p-4 text-center text-zinc-500';
                cell.textContent = 'No tasks assigned for this period.';

                row.appendChild(cell);
                tbody.appendChild(row);

            }

            tasks.forEach(function (task) {

                const row = document.createElement('tr');
                row.className = 'border-t border-zinc-200 dark:border-zinc-700';

                const taskCell = document.createElement('td');
                taskCell.className = 'p-2';

                if (task.url) {

                    const link = document.createElement('a');

                    link.href = task.url;
                    link.textContent = task.title;
                    link.className = 'text-indigo-600 dark:text-indigo-400';
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';

                    taskCell.appendChild(link);

                } else {

                    taskCell.textContent = task.title;

                }

                row.appendChild(taskCell);

                [
                    task.project,
                    task.due_date || 'No due date',
                    task.status.replace(/_/g, ' ')
                ].forEach(function (value) {

                    const cell = document.createElement('td');

                    cell.className = 'p-2';
                    cell.textContent = value;

                    row.appendChild(cell);

                });

                tbody.appendChild(row);

            });

            bootstrap.Modal.getOrCreateInstance(modalElement).show();

        });

    });

});
</script>
@endpush