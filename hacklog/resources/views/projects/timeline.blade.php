@extends('layouts.app')

@section('title', $project->name . ' - Timeline')

@section('content')
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'timeline'])

    {{-- Filter Form --}}
    <div class="hl-card p-3 mb-5">
        <form method="GET" action="{{ route('projects.timeline', $project) }}" class="flex items-center gap-2.5 flex-wrap">
            <div class="flex items-center gap-1.5">
                <label for="start" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">From</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs dark:[color-scheme:dark]" id="start" name="start" value="{{ $filterStart }}" onchange="this.form.submit()">
            </div>
            <div class="flex items-center gap-1.5">
                <label for="end" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">To</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs dark:[color-scheme:dark]" id="end" name="end" value="{{ $filterEnd }}" onchange="this.form.submit()">
            </div>
            @if($showCompleted)
                <a href="{{ route('projects.timeline', array_merge(['project' => $project], array_filter(['start' => $filterStart, 'end' => $filterEnd]))) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Hide Completed</a>
            @else
                <a href="{{ route('projects.timeline', array_merge(['project' => $project], array_filter(['start' => $filterStart, 'end' => $filterEnd, 'show_completed' => '1']))) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Show Completed</a>
            @endif
            <a href="{{ route('projects.timeline', $project) }}" class="hl-btn hl-btn-ghost hl-btn-sm">Reset</a>
            <button type="button" class="hl-btn hl-btn-primary hl-btn-sm ml-auto"
                    hx-get="{{ route('projects.phases.create', $project) }}"
                    hx-target="#phaseCreateModalContent"
                    hx-swap="innerHTML"
                    onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('phaseCreateModal')).show()">
                Add Phase
            </button>
        </form>
    </div>

    @if($phases->isEmpty())
        @include('partials.empty-state', [
            'message' => 'No phases with dates yet. Add a phase with start or end dates to visualize your project timeline.'
        ])
    @else
        @if($tooWide)
            <div class="hl-flash hl-flash-warning mb-4" role="status">
                <div class="hl-flash-body">Timeline spans more than 26 weeks. Showing first 26 weeks only.</div>
            </div>
        @endif

        @php
            $visibleEnd = $timelineStart->copy()->addDays($timelineDayCount - 1);
            $weekCountVisible = count($weeks);
            $gridColumns = '240px minmax(850px, 1fr)';
            $today = \Carbon\Carbon::today();
            $todayVisible = $timelineDayCount > 0 && ! $today->lt($timelineStart) && ! $today->gt($visibleEnd);
            $todayLeft = $todayVisible ? (($timelineStart->diffInDays($today) + 0.5) / $timelineDayCount * 100) : null;
        @endphp
        <div class="hl-card overflow-hidden">
            <div class="gantt-scroll overflow-x-auto">
                <div class="gantt-chart">
                    <div class="gantt-row gantt-header" style="grid-template-columns: {{ $gridColumns }};">
                        <div class="gantt-header-label px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wider">Phase / Task</div>
                        <div class="gantt-scale" style="grid-template-columns: repeat({{ $weekCountVisible }}, minmax(0, 1fr));">
                            @foreach($weeks as $week)
                                @php
                                    $isCurrentWeek = $today->between($week['start'], $week['end']);
                                @endphp
                                <div class="text-center py-2.5 text-[11px] font-medium tabular-nums truncate px-1 {{ $isCurrentWeek ? 'gantt-week-current' : '' }}">{{ $week['label'] }}</div>
                            @endforeach
                        </div>
                    </div>

                    @foreach($phases as $phase)
                        @php
                            $phaseStart = $phase->start_date ?? $phase->end_date;
                            $phaseEnd = $phase->end_date ?? $phase->start_date;
                            $phaseVisible = ! $phaseEnd->lt($timelineStart) && ! $phaseStart->gt($visibleEnd);
                            $clippedPhaseStart = $phaseStart->lt($timelineStart) ? $timelineStart : $phaseStart;
                            $clippedPhaseEnd = $phaseEnd->gt($visibleEnd) ? $visibleEnd : $phaseEnd;
                            $phaseStartOffset = $phaseVisible ? $timelineStart->diffInDays($clippedPhaseStart) : 0;
                            $phaseEndOffset = $phaseVisible ? $timelineStart->diffInDays($clippedPhaseEnd) : 0;
                            $phaseBarLeft = $timelineDayCount ? ($phaseStartOffset / $timelineDayCount * 100) : 0;
                            $phaseBarWidth = $timelineDayCount ? (($phaseEndOffset - $phaseStartOffset + 1) / $timelineDayCount * 100) : 0;
                            $phaseDateLabel = $phase->start_date && $phase->end_date
                                ? $phase->start_date->format('M j') . ' – ' . $phase->end_date->format('M j, Y')
                                : ($phase->start_date ? 'Starts ' . $phase->start_date->format('M j, Y') : 'Ends ' . $phase->end_date->format('M j, Y'));
                            $datedTasks = $phase->tasks->filter(function ($task) use ($timelineStart, $visibleEnd) {
                                if (! $task->start_date && ! $task->due_date) return false;
                                $taskStart = $task->start_date ?? $task->due_date;
                                $taskEnd = $task->due_date ?? $task->start_date;
                                return ! $taskEnd->lt($timelineStart) && ! $taskStart->gt($visibleEnd);
                            })->values();
                            $phaseRowHeight = 60 + ($datedTasks->count() * 23);
                            $phaseBadgeClass = match ($phase->status) {
                                'active' => 'hl-badge-emerald',
                                'planned' => 'hl-badge-zinc',
                                'completed' => 'hl-badge-indigo',
                                default => 'hl-badge-zinc',
                            };
                            $totalPhaseTasks = $phase->tasks->count();
                            $completedPhaseTasks = $phase->task_counts['completed'] ?? 0;
                        @endphp
                        <div class="gantt-row gantt-phase-row" style="grid-template-columns: {{ $gridColumns }}; min-height: {{ $phaseRowHeight }}px;">
                            <div class="gantt-label px-3 py-2.5">
                                <div class="flex items-center justify-between gap-2 min-w-0">
                                    <a class="text-[13px] font-semibold text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline truncate" href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" title="{{ $phase->name }}">{{ $phase->name }}</a>
                                    <span class="hl-badge {{ $phaseBadgeClass }} !text-[11px] !py-0 !px-1.5 shrink-0">{{ ucfirst($phase->status) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 mt-1 text-[11px] tabular-nums">
                                    <span class="truncate {{ $phase->isOverdue() ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-zinc-500 dark:text-zinc-400' }}">{{ $phaseDateLabel }}</span>
                                    @if($totalPhaseTasks > 0)
                                        <span class="text-zinc-400 dark:text-zinc-500 shrink-0" title="{{ $completedPhaseTasks }} of {{ $totalPhaseTasks }} tasks completed">{{ $completedPhaseTasks }}/{{ $totalPhaseTasks }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="gantt-track">
                                <div class="gantt-weeks" style="grid-template-columns: repeat({{ $weekCountVisible }}, minmax(0, 1fr));">
                                    @foreach($weeks as $week)
                                        @php
                                            $isCurrentWeek = $today->between($week['start'], $week['end']);
                                        @endphp
                                        <div class="{{ $isCurrentWeek ? 'gantt-week-current-col' : '' }}"></div>
                                    @endforeach
                                </div>
                                @if($todayVisible)
                                    <div class="gantt-today-line" style="left: {{ $todayLeft }}%;" title="Today · {{ $today->format('M j, Y') }}"></div>
                                @endif
                                @if($phaseVisible)
                                    <div class="gantt-bar gantt-phase-bar @if($phase->isOverdue()) gantt-phase-overdue @elseif($phase->status === 'completed') gantt-phase-completed @else gantt-phase-active @endif" style="left: {{ $phaseBarLeft }}%; width: {{ $phaseBarWidth }}%; top: 10px;" title="{{ $phase->name }} · {{ $phaseDateLabel }}"></div>
                                @endif
                                @foreach($datedTasks as $task)
                                    @php
                                        $taskStart = $task->start_date ?? $task->due_date;
                                        $taskEnd = $task->due_date ?? $task->start_date;
                                        $clippedTaskStart = $taskStart->lt($timelineStart) ? $timelineStart : $taskStart;
                                        $clippedTaskEnd = $taskEnd->gt($visibleEnd) ? $visibleEnd : $taskEnd;
                                        $taskStartOffset = $timelineStart->diffInDays($clippedTaskStart);
                                        $taskEndOffset = $timelineStart->diffInDays($clippedTaskEnd);
                                        $taskBarLeft = $taskStartOffset / $timelineDayCount * 100;
                                        $taskBarWidth = ($taskEndOffset - $taskStartOffset + 1) / $timelineDayCount * 100;
                                        $taskDateLabel = $task->start_date && $task->due_date
                                            ? $task->start_date->format('M j') . ' – ' . $task->due_date->format('M j, Y')
                                            : ($task->start_date ? 'Starts ' . $task->start_date->format('M j, Y') : 'Due ' . $task->due_date->format('M j, Y'));
                                        $taskBarClass = match ($task->status) {
                                            'completed' => 'gantt-task-completed',
                                            'active' => 'gantt-task-active',
                                            default => 'gantt-task-planned',
                                        };
                                    @endphp
                                    <div class="gantt-bar gantt-task-bar {{ $taskBarClass }}" style="left: {{ $taskBarLeft }}%; width: {{ $taskBarWidth }}%; top: {{ 34 + ($loop->index * 23) }}px;" title="{{ $task->title }} · {{ $taskDateLabel }}">
                                        <span>{{ $task->title }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums m-0">
                Timeline shows weeks from {{ $timelineStart->format('M j, Y') }} to {{ $timelineEnd->format('M j, Y') }}
                @if($tooWide)
                    (first 26 weeks)
                @endif
            </p>
            <div class="gantt-legend flex items-center gap-4 text-xs text-zinc-600 dark:text-zinc-400 flex-wrap">
                <span class="inline-flex items-center gap-1.5"><span class="inline-block rounded-full gantt-legend-phase"></span>Phase</span>
                <span class="inline-flex items-center gap-1.5"><span class="inline-block rounded-full gantt-legend-overdue"></span>Overdue phase</span>
                <span class="inline-flex items-center gap-1.5"><span class="inline-block rounded-full gantt-legend-active"></span>Active task</span>
                <span class="inline-flex items-center gap-1.5"><span class="inline-block rounded-full gantt-legend-planned"></span>Planned task</span>
                <span class="inline-flex items-center gap-1.5"><span class="inline-block rounded-full gantt-legend-completed"></span>Completed task</span>
            </div>
        </div>
    @endif
@endsection
