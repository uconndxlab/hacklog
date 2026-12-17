<div id="timeline-page">
    @php
        $selectedProjectNames = collect($filters['project_ids'])->map(fn ($id) => $filterOptions['projects']->firstWhere('id', $id)?->name)->filter()->values();
        $selectedTagNames = collect($filters['tag_ids'])->map(fn ($id) => $filterOptions['tags']->firstWhere('id', $id)?->name)->filter()->values();
        $selectedAssigneeNames = collect($filters['assignee_ids'])->map(fn ($id) => $filterOptions['assignees']->firstWhere('id', $id)?->name)->filter()->values();
        $projectStatusLabels = \App\Models\Project::statusLabels();
        $projectStatusColors = \App\Models\Project::statusColors();

        $activeChips = collect();
        if ($filters['has_start'] && $filters['start']) {
            $activeChips->push('From: ' . \Carbon\Carbon::parse($filters['start'])->format('M j, Y'));
        }
        if ($filters['has_end'] && $filters['end']) {
            $activeChips->push('To: ' . \Carbon\Carbon::parse($filters['end'])->format('M j, Y'));
        }
        if ($filters['has_project_ids'] && $selectedProjectNames->isNotEmpty()) {
            $activeChips->push('Projects: ' . $selectedProjectNames->take(2)->implode(', ') . ($selectedProjectNames->count() > 2 ? ' +' . ($selectedProjectNames->count() - 2) : ''));
        }
        if ($filters['has_project_statuses']) {
            $activeChips->push('Project status: ' . collect($filters['project_statuses'])->map(fn ($status) => $projectStatusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)))->implode(', '));
        }
        if ($filters['has_phase_statuses']) {
            $activeChips->push('Phase status: ' . collect($filters['phase_statuses'])->map(fn ($status) => ucfirst(str_replace('_', ' ', $status)))->implode(', '));
        }
        if ($filters['has_task_statuses']) {
            $activeChips->push('Task status: ' . collect($filters['task_statuses'])->map(fn ($status) => ucfirst(str_replace('_', ' ', $status)))->implode(', '));
        }
        if ($filters['has_assignee_ids'] && $selectedAssigneeNames->isNotEmpty()) {
            $activeChips->push('Assignees: ' . $selectedAssigneeNames->take(2)->implode(', ') . ($selectedAssigneeNames->count() > 2 ? ' +' . ($selectedAssigneeNames->count() - 2) : ''));
        }
        if ($filters['has_tag_ids'] && $selectedTagNames->isNotEmpty()) {
            $activeChips->push('Tags: ' . $selectedTagNames->take(2)->implode(', ') . ($selectedTagNames->count() > 2 ? ' +' . ($selectedTagNames->count() - 2) : ''));
        }
        if ($filters['has_staffing_models']) {
            $activeChips->push('Staffing: ' . collect($filters['staffing_models'])->map(fn ($model) => ucfirst($model))->implode(', '));
        }
        if ($filters['show_completed']) {
            $activeChips->push('Including completed work');
        }
        if ($filters['overdue_only']) {
            $activeChips->push('Overdue only');
        }
    @endphp

    <div class="hl-card p-3 mb-5">
        <form
            id="timeline-filters"
            method="GET"
            action="{{ route('timeline.index') }}"
            class="timeline-filter-bar flex items-center gap-2 flex-wrap"
            hx-get="{{ route('timeline.index') }}"
            hx-target="#timeline-page"
            hx-swap="outerHTML"
            hx-push-url="true"
            hx-trigger="change delay:120ms, submit">
            <div class="flex items-center gap-1.5">
                <label for="timeline-start" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">From</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs" id="timeline-start" name="start" value="{{ $filters['start'] }}">
            </div>

            <div class="flex items-center gap-1.5">
                <label for="timeline-end" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">To</label>
                <input type="date" class="hl-input !w-auto !py-1 !px-2 !text-xs" id="timeline-end" name="end" value="{{ $filters['end'] }}">
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Projects @if(!empty($filters['project_ids'])) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['project_ids']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['projects'] as $projectOption)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="project-filter-{{ $projectOption->id }}" name="project_ids[]" value="{{ $projectOption->id }}" {{ in_array($projectOption->id, $filters['project_ids'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="project-filter-{{ $projectOption->id }}">{{ $projectOption->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Project Status @if($filters['has_project_statuses']) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['project_statuses']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['project_statuses'] as $status)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="project-status-filter-{{ $status }}" name="project_statuses[]" value="{{ $status }}" {{ in_array($status, $filters['project_statuses'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="project-status-filter-{{ $status }}">{{ $projectStatusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Phase Status @if($filters['has_phase_statuses']) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['phase_statuses']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['phase_statuses'] as $status)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="phase-status-filter-{{ $status }}" name="phase_statuses[]" value="{{ $status }}" {{ in_array($status, $filters['phase_statuses'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="phase-status-filter-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Task Status @if($filters['has_task_statuses']) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['task_statuses']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['task_statuses'] as $status)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="task-status-filter-{{ $status }}" name="task_statuses[]" value="{{ $status }}" {{ in_array($status, $filters['task_statuses'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="task-status-filter-{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Assignees @if(!empty($filters['assignee_ids'])) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['assignee_ids']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['assignees'] as $assigneeOption)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="assignee-filter-{{ $assigneeOption->id }}" name="assignee_ids[]" value="{{ $assigneeOption->id }}" {{ in_array($assigneeOption->id, $filters['assignee_ids'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="assignee-filter-{{ $assigneeOption->id }}">{{ $assigneeOption->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Tags @if(!empty($filters['tag_ids'])) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['tag_ids']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['tags'] as $tagOption)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="tag-filter-{{ $tagOption->id }}" name="tag_ids[]" value="{{ $tagOption->id }}" {{ in_array($tagOption->id, $filters['tag_ids'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="tag-filter-{{ $tagOption->id }}">{{ $tagOption->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    Staffing @if($filters['has_staffing_models']) <span class="tabular-nums text-indigo-600 dark:text-indigo-400">({{ count($filters['staffing_models']) }})</span> @endif
                </button>
                <div class="dropdown-menu p-3 timeline-filter-menu">
                    @foreach($filterOptions['staffing_models'] as $model)
                        <div class="form-check mb-1.5">
                            <input class="form-check-input" type="checkbox" id="staffing-filter-{{ $model }}" name="staffing_models[]" value="{{ $model }}" {{ in_array($model, $filters['staffing_models'], true) ? 'checked' : '' }}>
                            <label class="form-check-label text-xs text-zinc-700 dark:text-zinc-200" for="staffing-filter-{{ $model }}">{{ ucfirst($model) }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="form-check form-switch mb-0 ml-1">
                <input class="form-check-input" type="checkbox" id="timeline-show-completed" name="show_completed" value="1" {{ $filters['show_completed'] ? 'checked' : '' }}>
                <label class="form-check-label text-xs text-zinc-600 dark:text-zinc-300" for="timeline-show-completed">Completed</label>
            </div>

            <div class="form-check form-switch mb-0 ml-1">
                <input class="form-check-input" type="checkbox" id="timeline-overdue-only" name="overdue_only" value="1" {{ $filters['overdue_only'] ? 'checked' : '' }}>
                <label class="form-check-label text-xs text-zinc-600 dark:text-zinc-300" for="timeline-overdue-only">Overdue Only</label>
            </div>

            <div class="flex items-center gap-1.5 ml-auto">
                <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Apply</button>
                <a href="{{ route('timeline.index') }}" class="hl-btn hl-btn-ghost hl-btn-sm">Reset</a>
            </div>
        </form>

        @if($activeChips->isNotEmpty())
            <div class="timeline-filter-chips mt-2.5 pt-2.5 border-t border-zinc-100 dark:border-zinc-800 flex items-center gap-1.5 flex-wrap">
                @foreach($activeChips as $chip)
                    <span class="hl-badge hl-badge-zinc">{{ $chip }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @if($phases->isEmpty())
        @if($filters['has_start'] || $filters['has_end'])
            @include('partials.empty-state', [
                'message' => 'No phases found in the selected filters. Try adjusting your filters or clearing them to see all phases.'
            ])
        @else
            @include('partials.empty-state', [
                'message' => 'No phases with dates yet. Create phases in your projects and add start or end dates to see them here.',
                'actionUrl' => route('projects.index'),
                'actionText' => 'View projects'
            ])
        @endif
    @else
        @if($tooWide)
            <div class="hl-flash hl-flash-warning mb-4" role="status">
                <div class="hl-flash-body">
                    Timeline spans more than 26 weeks. Showing first 26 weeks only. Use date filters to narrow the range.
                </div>
            </div>
        @endif

        <div class="hl-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table mb-0 timeline-table">
                    <thead>
                        <tr>
                            <th style="width: 140px;" class="timeline-header text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Project</th>
                            <th style="width: 180px;" class="timeline-header text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Phase</th>
                            @foreach($weeks as $week)
                                @php
                                    $dueCount = $week['due_count'];
                                    $heatClass = '';
                                    if ($dueCount >= 4) {
                                        $heatClass = 'timeline-heat-high';
                                    } elseif ($dueCount >= 2) {
                                        $heatClass = 'timeline-heat-medium';
                                    } elseif ($dueCount >= 1) {
                                        $heatClass = 'timeline-heat-low';
                                    }
                                @endphp
                                <th class="text-center timeline-header {{ $heatClass }}" style="width: 95px;" title="{{ $dueCount }} {{ Str::plural('due date', $dueCount) }} this week">
                                    <span class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400 tabular-nums">{{ $week['label'] }}</span>
                                    @if($dueCount > 0)
                                        <div class="mt-0.5">
                                            <span class="hl-badge hl-badge-zinc !text-[10px] !py-0 !px-1.5 tabular-nums">{{ $dueCount }}</span>
                                        </div>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $lastProjectId = null;
                        @endphp
                        @foreach($projects as $projectGroup)
                            @php
                                $project = $projectGroup['project'];
                                $projectPhases = $projectGroup['phases'];
                            @endphp
                            @foreach($projectPhases as $phase)
                                @php
                                    $phaseStart = $phase->start_date ?: $phase->end_date;
                                    $phaseEnd = $phase->end_date ?: $phase->start_date;

                                    $cellStates = [];
                                    foreach ($weeks as $index => $week) {
                                        $weekEnd = $week['start']->copy()->endOfWeek();

                                        if ($phaseStart->lte($weekEnd) && $phaseEnd->gte($week['start'])) {
                                            $cellStates[$index] = 'filled';
                                        } else {
                                            $cellStates[$index] = 'empty';
                                        }
                                    }

                                    $showProjectName = $lastProjectId !== $project->id;
                                    $lastProjectId = $project->id;
                                @endphp
                                <tr class="@if($phase->status === 'completed') bg-zinc-50/70 dark:bg-zinc-900/50 @endif">
                                    <td class="@if($phase->status === 'completed') bg-zinc-50/70 dark:bg-zinc-900/50 @endif">
                                        @if($showProjectName)
                                            <div class="flex flex-col gap-1">
                                                <a href="{{ route('projects.show', $project) }}"
                                                   class="text-sm font-medium no-underline hover:text-indigo-600 dark:hover:text-indigo-400 @if($phase->status === 'completed') text-zinc-500 dark:text-zinc-400 @else text-zinc-900 dark:text-zinc-100 @endif">
                                                    {{ $project->name }}
                                                </a>
                                                <div>
                                                    <span class="hl-status-pill hl-status-pill-sm" style="--status-color: {{ $projectStatusColors[$project->status] ?? '#71717a' }};">
                                                        <span class="hl-status-pill-dot" aria-hidden="true"></span>
                                                        <span>{{ $projectStatusLabels[$project->status] ?? ucfirst(str_replace('_', ' ', $project->status)) }}</span>
                                                    </span>
                                                </div>
                                                @if($projectGroup['assignees']['count'] > 0)
                                                    <div class="flex flex-wrap gap-1 mt-0.5">
                                                        @foreach($projectGroup['assignees']['data'] as $assignee)
                                                            <span class="inline-flex items-center justify-center rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/70 px-1.5 py-0.5 text-[10px] font-semibold cursor-pointer" title="{{ $assignee['user']->name }}">
                                                                {{ $assignee['initials'] }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="timeline-phase-label @if($phase->isOverdue()) timeline-phase-overdue @elseif($phase->status === 'completed') bg-zinc-50/70 dark:bg-zinc-900/50 @endif">
                                        <div class="flex flex-col gap-1">
                                            <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}"
                                               class="text-[13px] font-medium no-underline hover:underline @if($phase->isOverdue()) timeline-phase-overdue-text @elseif($phase->status === 'completed') text-zinc-500 dark:text-zinc-400 @else text-zinc-900 dark:text-zinc-100 @endif">
                                                {{ $phase->name }}
                                            </a>
                                            <div class="flex flex-col gap-1">
                                                <div>
                                                    <span class="hl-badge hl-badge-zinc !text-[10px] !py-0">
                                                        {{ ucfirst(str_replace('_', ' ', $phase->status)) }}
                                                    </span>
                                                </div>
                                                @if(($phase->task_counts['planned'] ?? 0) > 0 || ($phase->task_counts['active'] ?? 0) > 0 || ($phase->task_counts['awaiting_feedback'] ?? 0) > 0 || ($phase->task_counts['completed'] ?? 0) > 0)
                                                    <div class="flex flex-wrap gap-1 mt-0.5">
                                                        @if(($phase->task_counts['planned'] ?? 0) > 0)
                                                            <span class="hl-badge hl-badge-zinc !text-[10px] !py-0 tabular-nums">{{ $phase->task_counts['planned'] }} Planned</span>
                                                        @endif
                                                        @if(($phase->task_counts['active'] ?? 0) > 0)
                                                            <span class="hl-badge hl-badge-emerald !text-[10px] !py-0 tabular-nums">{{ $phase->task_counts['active'] }} Active</span>
                                                        @endif
                                                        @if(($phase->task_counts['awaiting_feedback'] ?? 0) > 0)
                                                            <span class="hl-badge hl-badge-amber !text-[10px] !py-0 tabular-nums">{{ $phase->task_counts['awaiting_feedback'] }} Awaiting Feedback</span>
                                                        @endif
                                                        @if(($phase->task_counts['completed'] ?? 0) > 0)
                                                            <span class="hl-badge hl-badge-indigo !text-[10px] !py-0 tabular-nums">{{ $phase->task_counts['completed'] }} Completed</span>
                                                        @endif
                                                    </div>
                                                @endif
                                                <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums leading-snug">
                                                    @if($phase->start_date && $phase->end_date)
                                                        {{ $phase->start_date->format('M j') }} – {{ $phase->end_date->format('M j, Y') }}
                                                    @elseif($phase->start_date)
                                                        Start: {{ $phase->start_date->format('M j, Y') }}
                                                    @else
                                                        End: {{ $phase->end_date->format('M j, Y') }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    @foreach($cellStates as $state)
                                        <td class="timeline-cell @if($state === 'filled') @if($phase->isOverdue()) timeline-bar-overdue @elseif($phase->status === 'completed') timeline-bar-completed @else timeline-bar-active @endif @endif" style="width: 95px;">
                                            @if($state === 'filled')
                                                &nbsp;
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            <p class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums m-0">
                Timeline shows weeks from {{ $timelineStart->format('M j, Y') }} to {{ $timelineEnd->format('M j, Y') }}
                @if($tooWide)
                    (first 26 weeks)
                @endif
                @if($filters['has_start'] || $filters['has_end'])
                    · filtered view
                @endif
            </p>
        </div>
    @endif
</div>
