@extends('layouts.app')

@section('title', $project->name)

@section('content')
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'home'])

    <div class="space-y-6">
        @if($project->strategicTheme)
            <section class="hl-card">
                <div class="hl-card-body flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-medium text-zinc-500 dark:text-zinc-400 m-0">Strategic Theme</h2>
                    <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $project->strategicTheme->name }}</span>
                    @unless($project->strategicTheme->active)
                        <span class="hl-badge hl-badge-zinc">Inactive</span>
                    @endunless
                </div>
            </section>
        @endif

        @if($project->description)
            <div class="hl-card">
                <div class="hl-card-body">
                    <div class="trix-content text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                        {!! $project->description !!}
                    </div>
                </div>
            </div>
        @endif

        @php
            $hasClassification = $project->project_type
                || $project->department
                || $project->nestedDepartment
                || $project->majorOffice
                || $project->client_pi
                || $project->client_category
                || $project->uconn_affiliation
                || $project->lane
                || $project->has_grant
                || $project->grant_value !== null
                || $project->sponsor;
        @endphp

        @if($hasClassification)
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Inventory Classification</h2>
                    @if(!auth()->user()->isClient())
                        <a href="{{ route('projects.edit', $project) }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">Edit</a>
                    @endif
                </div>
                <div class="hl-card-body">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-4 m-0">
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Project Type</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->projectTypeLabel() ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Home Department</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->department?->name ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Nested Department</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->nestedDepartment?->name ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Top Level School or Major Office</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->majorOffice?->name ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Client / PI</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->client_pi ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Client Category</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->clientCategoryLabel() ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">UConn Affiliation</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->uconnAffiliationLabel() ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Lane</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->laneLabel() ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Grant</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->has_grant ? 'Yes' : 'No' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Grant Value</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0 tabular-nums">
                                @if($project->grant_value !== null)
                                    ${{ number_format((float) $project->grant_value, 2) }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Sponsor</dt>
                            <dd class="text-sm text-zinc-900 dark:text-zinc-100 mt-0.5 mb-0">{{ $project->sponsor ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        @endif

        {{-- Project Health Summary --}}
        <section class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Project Health</h2>
                @if($projectWorkload['weighted_completion_pct'] !== null)
                    <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 tabular-nums">
                        {{ $projectWorkload['weighted_completion_pct'] }}% weighted complete
                    </span>
                @endif
            </div>
            <div class="hl-card-body space-y-4">
                {{-- Weighted completion progress bar --}}
                @if($projectWorkload['has_weight_data'])
                    <div>
                        <div class="w-full h-1.5 bg-zinc-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full transition-all"
                                 role="progressbar"
                                 style="width: {{ $projectWorkload['weighted_completion_pct'] ?? 0 }}%"
                                 aria-valuenow="{{ $projectWorkload['weighted_completion_pct'] ?? 0 }}"
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="flex items-center justify-between mt-1.5 text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                            <span>{{ $projectWorkload['completed_weight'] }} pts done</span>
                            <span>{{ $projectWorkload['remaining_weight'] }} pts remaining</span>
                        </div>
                    </div>
                @endif

                {{-- Stats Grid --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 px-3.5 py-3">
                        <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Active Phases</div>
                        <div class="text-xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 tabular-nums">{{ $activePhasesCount }}</div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 px-3.5 py-3">
                        <div class="text-xs font-medium {{ $overdueTasks > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500 dark:text-zinc-400' }}">Overdue</div>
                        <div class="text-xl font-semibold mt-1 tabular-nums {{ $overdueTasks > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">{{ $overdueTasks }}</div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 px-3.5 py-3">
                        <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">↑ High Priority</div>
                        <div class="text-xl font-semibold mt-1 tabular-nums {{ $projectWorkload['open_high_priority'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100' }}">
                            {{ $projectWorkload['open_high_priority'] }}
                        </div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 px-3.5 py-3">
                        <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Next Due</div>
                        @if($nearestDueDate)
                            <div class="text-xl font-semibold text-zinc-900 dark:text-zinc-100 mt-1 tabular-nums">{{ $nearestDueDate->format('M j') }}</div>
                        @else
                            <div class="text-xl font-semibold text-zinc-400 dark:text-zinc-600 mt-1">—</div>
                        @endif
                    </div>
                </div>

                @if($projectWorkload['unassigned_high_priority'] > 0)
                    <div class="hl-flash hl-flash-warning !mb-0 !py-2 !text-xs">
                        <span>⚠</span>
                        <span>{{ $projectWorkload['unassigned_high_priority'] }} high-priority task{{ $projectWorkload['unassigned_high_priority'] > 1 ? 's' : '' }} with no assignee</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- Workload Breakdown --}}
        @if($projectWorkload['has_weight_data'] && ($phaseWorkloads->isNotEmpty() || $projectWorkload['assignee_load']->isNotEmpty()))
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if($projectWorkload['assignee_load']->isNotEmpty())
                    <section>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-2.5">Workload by Assignee</h2>
                        <div class="hl-table-wrap">
                            <table class="hl-table">
                                <thead>
                                    <tr>
                                        <th>Assignee</th>
                                        <th class="text-right">Tasks</th>
                                        <th class="text-right">Load</th>
                                        <th class="text-right">↑ High</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($projectWorkload['assignee_load'] as $entry)
                                        <tr>
                                            <td class="font-medium text-zinc-900 dark:text-zinc-100">{{ $entry['user']->name }}</td>
                                            <td class="text-right text-zinc-500 dark:text-zinc-400">{{ $entry['task_count'] }}</td>
                                            <td class="text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $entry['load'] }}</td>
                                            <td class="text-right {{ $entry['high_count'] > 0 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-zinc-400 dark:text-zinc-500' }}">
                                                {{ $entry['high_count'] ?: '—' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
                @if($phaseWorkloads->isNotEmpty())
                    <section>
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-2.5">Workload by Phase</h2>
                        <div class="hl-table-wrap">
                            <table class="hl-table">
                                <thead>
                                    <tr>
                                        <th>Phase</th>
                                        <th class="text-right">Remaining</th>
                                        <th class="text-right">Done %</th>
                                        <th class="text-right">↑ High</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($phaseWorkloads as $pw)
                                        <tr>
                                            <td>
                                                @if($pw['phase'])
                                                    <a href="{{ route('projects.board', ['project' => $project, 'phase' => $pw['phase']->id]) }}"
                                                       class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">
                                                        {{ $pw['phase']->name }}
                                                    </a>
                                                @else
                                                    <span class="text-zinc-400 dark:text-zinc-500 italic">No phase</span>
                                                @endif
                                            </td>
                                            <td class="text-right font-semibold text-zinc-900 dark:text-zinc-100">{{ $pw['remaining_weight'] }}</td>
                                            <td class="text-right text-zinc-500 dark:text-zinc-400">
                                                {{ $pw['weighted_completion_pct'] !== null ? $pw['weighted_completion_pct'].'%' : '—' }}
                                            </td>
                                            <td class="text-right {{ $pw['open_high_priority'] > 0 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-zinc-400 dark:text-zinc-500' }}">
                                                {{ $pw['open_high_priority'] ?: '—' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- Team Members --}}
        @if($teamMembers->isNotEmpty())
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Team Members</h2>
                    <span class="hl-badge hl-badge-zinc tabular-nums">{{ $teamMembers->count() }}</span>
                </div>
                <div class="hl-card-body">
                    <div class="flex flex-wrap gap-2">
                        @foreach($teamMembers as $member)
                            <span class="hl-badge {{ $member['user']->isClient() ? 'hl-badge-indigo' : 'hl-badge-zinc' }} !py-1 !px-2.5 !text-xs">
                                {{ $member['user']->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Two-column Lower Section --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            {{-- Left: Upcoming Work --}}
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Upcoming Work</h2>
                    @if($upcomingTasks->count() >= 5)
                        <a href="{{ route('projects.schedule', $project) }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">View Full Schedule</a>
                    @endif
                </div>
                @if($upcomingTasks->isEmpty())
                    <div class="hl-card-body">
                        @include('partials.empty-state', [
                            'message' => 'No upcoming tasks with due dates. Tasks will appear here once they have due dates assigned.',
                        ])
                    </div>
                @else
                    <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                        @foreach($upcomingTasks as $task)
                            <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                <a href="{{ route('projects.board', ['project' => $project, 'task' => $task->id]) }}"
                                   class="text-sm font-medium no-underline block {{ $task->isOverdue() ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400' }}">
                                    {{ $task->title }}
                                </a>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                                    <span>
                                        @if($task->phase)
                                            {{ $task->phase->name }}
                                        @else
                                            <em class="text-zinc-400 dark:text-zinc-500">No Phase</em>
                                        @endif
                                    </span>
                                    <span class="text-zinc-300 dark:text-zinc-600">·</span>
                                    <span class="tabular-nums {{ $task->isOverdue() ? 'text-red-600 dark:text-red-400 font-medium' : '' }}">
                                        {{ $task->due_date->format('M j, Y') }}
                                    </span>
                                    @if($task->isOverdue())
                                        <span class="hl-badge hl-badge-red">Overdue</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Right: Awaiting Feedback, Active Phases, Recent Activity --}}
            <div class="space-y-6">
                @if($awaitingFeedbackTasks->isNotEmpty())
                    <section class="hl-card overflow-hidden border-amber-200 dark:border-amber-900/60">
                        <div class="hl-card-header bg-amber-50/70 dark:bg-amber-950/30 border-amber-200/80 dark:border-amber-900/50">
                            <h2 class="text-sm font-semibold text-amber-900 dark:text-amber-300 m-0">Awaiting Feedback — Review Needed</h2>
                            <span class="hl-badge hl-badge-amber tabular-nums">{{ $awaitingFeedbackTasks->count() }}</span>
                        </div>
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($awaitingFeedbackTasks as $task)
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('projects.board', ['project' => $project, 'task' => $task->id]) }}"
                                               class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline block">
                                                {{ $task->title }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                                @if($task->phase)
                                                    {{ $task->phase->name }}
                                                @else
                                                    <em class="text-zinc-400 dark:text-zinc-500">No Phase</em>
                                                @endif
                                                <span class="mx-1 text-zinc-300 dark:text-zinc-600">·</span>
                                                <span>Updated {{ $task->updated_at->diffForHumans() }}</span>
                                            </div>
                                        </div>
                                        <span class="hl-badge hl-badge-amber shrink-0">{{ $task->status_display }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Phases Snapshot --}}
                <section class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Active Phases</h2>
                        @if($project->phases->isNotEmpty())
                            <span class="hl-badge hl-badge-zinc tabular-nums">{{ $project->phases->count() }}</span>
                        @endif
                    </div>
                    @if($project->phases->isEmpty())
                        <div class="hl-card-body">
                            @include('partials.empty-state', [
                                'message' => 'No active phases. Create a phase to organize your work into larger features or phases.',
                                'actionUrl' => route('projects.phases.create', $project),
                                'actionText' => 'Create your first phase'
                            ])
                        </div>
                    @else
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($project->phases as $phase)
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex items-center justify-between gap-2">
                                        <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}"
                                           class="text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline truncate">
                                            {{ $phase->name }}
                                        </a>
                                        <span class="hl-badge shrink-0
                                            @if($phase->status === 'planned') hl-badge-zinc
                                            @elseif($phase->status === 'active') hl-badge-emerald
                                            @else hl-badge-indigo
                                            @endif">
                                            {{ ucfirst($phase->status) }}
                                        </span>
                                    </div>
                                    @if($phase->start_date || $phase->end_date)
                                        <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                            @if($phase->start_date && $phase->end_date)
                                                {{ $phase->start_date->format('M j') }} → {{ $phase->end_date->format('M j, Y') }}
                                            @elseif($phase->start_date)
                                                Starts {{ $phase->start_date->format('M j, Y') }}
                                            @else
                                                Due {{ $phase->end_date->format('M j, Y') }}
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Recent Activity --}}
                <section class="hl-card overflow-hidden">
                    <div class="hl-card-header">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Recent Activity</h2>
                    </div>
                    @if($recentActivity->isEmpty())
                        <div class="hl-card-body">
                            <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">No recent activity to display.</p>
                        </div>
                    @else
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            @foreach($recentActivity as $item)
                                @php
                                    $activity = $item['activity'];
                                    $isTaskActivity = $item['type'] === 'task';
                                @endphp
                                <div class="px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1 text-xs text-zinc-700 dark:text-zinc-300 leading-relaxed">
                                            @if($isTaskActivity)
                                                <div>
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                                    @if($activity->action === 'status_changed')
                                                        changed task status from
                                                        <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                                        to
                                                        <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                                    @elseif($activity->action === 'completed')
                                                        marked task as completed
                                                    @elseif($activity->action === 'reopened')
                                                        reopened task
                                                    @elseif($activity->action === 'phase_changed')
                                                        moved task to phase: {{ $activity->metadata['to_name'] ?? 'unknown' }}
                                                    @elseif($activity->action === 'project_merged')
                                                        moved task from {{ $activity->metadata['from_project_name'] ?? 'another project' }}
                                                    @elseif($activity->action === 'assignees_changed')
                                                        updated task assignment
                                                    @elseif($activity->action === 'due_date_changed')
                                                        changed due date to {{ $activity->metadata['to'] ?? 'none' }}
                                                    @elseif($activity->action === 'column_changed')
                                                        moved task to column: {{ $activity->metadata['to_name'] ?? 'unknown' }}
                                                    @elseif($activity->action === 'comment_added')
                                                        added a comment
                                                    @else
                                                        {{ $activity->action }}
                                                    @endif
                                                </div>
                                                <div class="mt-0.5 text-zinc-500 dark:text-zinc-400">
                                                    <a href="{{ route('projects.board', ['project' => $project, 'task' => $activity->task->id]) }}"
                                                       class="text-zinc-500 dark:text-zinc-400 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                                        {{ $activity->task->title }}
                                                    </a>
                                                    @if($activity->task->phase)
                                                        <span class="mx-1 text-zinc-300 dark:text-zinc-600">›</span>
                                                        {{ $activity->task->phase->name }}
                                                    @endif
                                                </div>
                                            @else
                                                <div>
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $activity->user ? $activity->user->name : 'System' }}</span>
                                                    @if($activity->action === 'created')
                                                        created this project
                                                    @elseif($activity->action === 'updated')
                                                        updated project details
                                                    @elseif($activity->action === 'status_changed')
                                                        changed project status from
                                                        <span class="hl-badge hl-badge-zinc mx-0.5">{{ $activity->metadata['from'] ?? 'unknown' }}</span>
                                                        to
                                                        <span class="hl-badge hl-badge-indigo mx-0.5">{{ $activity->metadata['to'] ?? 'unknown' }}</span>
                                                    @elseif($activity->action === 'tasks_merged')
                                                        moved {{ $activity->metadata['task_count'] ?? 0 }} tasks from {{ $activity->metadata['from_project_name'] ?? 'another project' }}
                                                    @else
                                                        {{ $activity->action }}
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-zinc-400 dark:text-zinc-500 whitespace-nowrap tabular-nums shrink-0">
                                            {{ $activity->created_at->diffForHumans() }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div>
            <a href="{{ route('projects.index') }}" class="hl-btn hl-btn-secondary hl-btn-sm">← Back to Projects</a>
        </div>
    </div>

    @push('styles')
    <style>
        .trix-content {
            line-height: 1.65;
        }
        .trix-content h1 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-top: 0.75rem;
            margin-bottom: 0.5rem;
        }
        .trix-content p {
            margin-bottom: 0.5rem;
        }
        .trix-content p:last-child {
            margin-bottom: 0;
        }
        .trix-content ul, .trix-content ol {
            margin-bottom: 0.5rem;
            padding-left: 1.5rem;
        }
        .trix-content blockquote {
            border-left: 2px solid #d4d4d8;
            padding-left: 0.75rem;
            margin-left: 0;
            color: #71717a;
        }
        html.theme-dark .trix-content blockquote {
            border-left-color: #3f3f46;
            color: #a1a1aa;
        }
    </style>
    @endpush
@endsection
