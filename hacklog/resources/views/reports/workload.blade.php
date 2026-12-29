@extends('layouts.app')

@section('title', 'Reports — Workload')

@section('content')
@php
    $totalAssignments = $rows->sum('visible_count');
    $legendStatuses = collect($statusLabels)
        ->filter(fn ($label, $status) => in_array($status, $presentStatuses, true));
    $byTeam = $by === \App\Http\Controllers\ReportController::WORKLOAD_BY_TEAM;
    $byLeader = $by === \App\Http\Controllers\ReportController::WORKLOAD_BY_LEADER;
    $byParam = $by !== \App\Http\Controllers\ReportController::WORKLOAD_BY_ASSIGNMENTS
        ? ['by' => $by]
        : [];
    $workloadQuery = function (array $overrides = []) use ($hiddenStatuses, $launchFilter) {
        $params = [];
        if (request()->has('hide')) {
            $params['hide'] = implode(',', $hiddenStatuses);
        }
        if ($launchFilter !== \App\Http\Controllers\ReportController::WORKLOAD_LAUNCH_ALL) {
            $params['launch'] = $launchFilter;
        }

        return array_merge($params, $overrides);
    };
    $subtitle = $byLeader
        ? $rows->count().' staff member'.($rows->count() === 1 ? '' : 's').', '.$totalAssignments.' project'.($totalAssignments === 1 ? '' : 's').' led'
        : ($byTeam
            ? $rows->count().' staff member'.($rows->count() === 1 ? '' : 's').', '.$totalAssignments.' project team assignment'.($totalAssignments === 1 ? '' : 's')
            : $rows->count().' staff member'.($rows->count() === 1 ? '' : 's').', '.$totalAssignments.' assignment'.($totalAssignments === 1 ? '' : 's').' from open work and completions in the last 20 days');
    $segBase = 'px-3 py-1.5 rounded-md text-xs font-medium transition-colors no-underline';
    $segActive = 'bg-white dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 shadow-xs';
    $segInactive = 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100';
@endphp

@include('reports.partials.nav', [
    'title' => 'Staff Workload',
    'subtitle' => $subtitle,
])

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <nav class="inline-flex flex-wrap items-center p-1 rounded-lg bg-zinc-100 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800" aria-label="Workload grouping">
        <a class="{{ $segBase }} {{ ! $byTeam && ! $byLeader ? $segActive : $segInactive }}"
           href="{{ route('reports.workload', $workloadQuery()) }}">
            By task assignment
        </a>
        <a class="{{ $segBase }} {{ $byTeam ? $segActive : $segInactive }}"
           href="{{ route('reports.workload', $workloadQuery(['by' => \App\Http\Controllers\ReportController::WORKLOAD_BY_TEAM])) }}">
            By project team
        </a>
        <a class="{{ $segBase }} {{ $byLeader ? $segActive : $segInactive }}"
           href="{{ route('reports.workload', $workloadQuery(['by' => \App\Http\Controllers\ReportController::WORKLOAD_BY_LEADER])) }}">
                       By project leader
        </a>
        <a class="{{ $segBase }} {{ $segInactive }}"
           href="{{ route('reports.workload', ['by' => 'forecast']) }}">
            By capacity forecast
        </a>
    </nav>

    <form method="GET" action="{{ route('reports.workload') }}" id="workload-launch-form" class="flex flex-wrap items-center gap-2">
        @foreach($byParam as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        @if(request()->has('hide'))
            <input type="hidden" name="hide" value="{{ implode(',', $hiddenStatuses) }}">
        @endif
        <label for="workload-launch-filter" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 m-0">Launch date</label>
        <select id="workload-launch-filter" name="launch" class="hl-select !w-auto !py-1.5 !text-xs" style="min-width: 11rem;">
            @foreach(\App\Http\Controllers\ReportController::WORKLOAD_LAUNCH_OPTIONS as $value => $label)
                <option value="{{ $value }}" @selected((string) $launchFilter === (string) $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </form>
</div>

@if($legendStatuses->isNotEmpty())
    <div class="flex flex-wrap items-center gap-2 mb-5">
        @foreach($legendStatuses as $status => $label)
            @php
                $isHidden = in_array($status, $hiddenStatuses, true);
                $newList = $isHidden
                    ? array_values(array_diff($hiddenStatuses, [$status]))
                    : array_values(array_merge($hiddenStatuses, [$status]));
                $toggleUrl = route('reports.workload', $workloadQuery(array_merge($byParam, [
                    'hide' => count($newList) ? implode(',', $newList) : '',
                ])));
            @endphp
            <a href="{{ $toggleUrl }}"
               class="hl-badge hl-badge-zinc no-underline report-status-toggle transition-opacity {{ $isHidden ? 'opacity-50' : '' }}">
                <span class="report-status-swatch" style="background-color: {{ $statusColors[$status] ?? '#9ca3af' }};"></span>
                <span class="{{ $isHidden ? 'line-through' : '' }}">{{ $label }}</span>
            </a>
        @endforeach

        @if(count($hiddenStatuses) > 0)
            <a href="{{ route('reports.workload', $workloadQuery(array_merge($byParam, ['hide' => '']))) }}" class="text-xs text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 ml-1 no-underline">Show all</a>
        @endif
    </div>
@endif

@if($rows->isEmpty())
    @include('partials.empty-state', [
        'message' => $byLeader ? 'No project leadership assignments found.' : ($byTeam ? 'No project team assignments found.' : 'No current task assignments found.')
    ])
@else
    <div class="hl-card overflow-hidden">
        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
            @foreach($rows as $row)
                @php $byStatus = $row->projects->groupBy('status'); @endphp
                <div class="px-4 py-3 flex items-center gap-4 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                    <div class="report-workload-name">
                        <a href="{{ route('users.show', $row->user) }}" class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                            {{ $row->user->name }}
                        </a>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="report-workload-track">
                            @foreach(array_keys($statusLabels) as $status)
                                @php
                                    $group = $byStatus->get($status, collect());
                                    $count = $group->count();
                                    $pct = round($count / $maxCount * 100, 4);
                                    $tooltipProjects = $group->map(function ($project) {
                                        $label = $project->name;
                                        if ($project->launch_date) {
                                            $label .= ' ('.$project->launch_date->format('M j, Y').')';
                                        }

                                        return $label;
                                    })->join('|');
                                @endphp
                                @if($count > 0 && ! in_array($status, $hiddenStatuses, true))
                                    <div class="report-workload-segment"
                                         style="width: {{ $pct }}%; background-color: {{ $statusColors[$status] ?? '#9ca3af' }};"
                                         data-tooltip-status="{{ $statusLabels[$status] ?? $status }}"
                                         data-tooltip-projects="{{ $tooltipProjects }}"></div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    <div class="report-workload-count text-sm font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $row->visible_count }}</div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div id="workload-tooltip" class="report-workload-tooltip">
    <div id="tt-status" class="font-semibold text-xs mb-1"></div>
    <ul id="tt-projects" class="m-0 pl-4 text-xs space-y-0.5"></ul>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const launchFilter = document.getElementById('workload-launch-filter');
    const launchForm = document.getElementById('workload-launch-form');
    if (launchFilter && launchForm) {
        launchFilter.addEventListener('change', function () {
            launchForm.submit();
        });
    }

    const tooltip = document.getElementById('workload-tooltip');
    const statusEl = document.getElementById('tt-status');
    const projectsEl = document.getElementById('tt-projects');
    if (!tooltip) { return; }

    function escapeHtml(str) {
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function positionTooltip(e) {
        const pad = 8;
        tooltip.style.left = Math.min(e.clientX + 14, window.innerWidth - tooltip.offsetWidth - pad) + 'px';
        tooltip.style.top = Math.min(e.clientY + 14, window.innerHeight - tooltip.offsetHeight - pad) + 'px';
    }

    document.querySelectorAll('[data-tooltip-status]').forEach(function (seg) {
        seg.addEventListener('mouseenter', function (e) {
            statusEl.textContent = seg.dataset.tooltipStatus;
            const names = (seg.dataset.tooltipProjects || '').split('|').filter(Boolean);
            projectsEl.innerHTML = names.map(function (n) { return '<li>' + escapeHtml(n) + '</li>'; }).join('');
            tooltip.style.display = 'block';
            positionTooltip(e);
        });
        seg.addEventListener('mousemove', positionTooltip);
        seg.addEventListener('mouseleave', function () {
            tooltip.style.display = 'none';
        });
    });
}());
</script>
@endpush
