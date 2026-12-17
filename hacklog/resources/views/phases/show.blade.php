@extends('layouts.app')

@section('title', $phase->name)

@section('content')
<div class="space-y-6">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb">
        <ol class="flex items-center flex-wrap gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li><a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Projects</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $project->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.phases.index', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Phases</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">{{ $phase->name }}</li>
        </ol>
    </nav>

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-2">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">{{ $phase->name }}</h1>
            <div>
                <span class="hl-badge
                    @if($phase->status === 'planned') hl-badge-zinc
                    @elseif($phase->status === 'active') hl-badge-emerald
                    @else hl-badge-indigo
                    @endif">
                    {{ ucfirst($phase->status) }}
                </span>
            </div>
        </div>
        <a href="{{ route('projects.phases.edit', [$project, $phase]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit Phase</a>
    </div>

    {{-- Description --}}
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Description</h2>
        </div>
        <div class="hl-card-body">
            @if($phase->description)
                <div class="trix-content text-sm text-zinc-700 dark:text-zinc-200">
                    {!! $phase->description !!}
                </div>
            @else
                <p class="text-sm text-zinc-400 dark:text-zinc-500 m-0">No description provided.</p>
            @endif
        </div>
    </div>

    {{-- Phase Workload Summary --}}
    @if($workloadSummary['has_weight_data'] || $workloadSummary['open_high_priority'] > 0)
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Workload</h3>
            @if($workloadSummary['weighted_completion_pct'] !== null)
                <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">{{ $workloadSummary['weighted_completion_pct'] }}% weighted complete</span>
            @endif
        </div>
        <div class="hl-card-body space-y-4">
            {{-- Weighted completion progress bar --}}
            @if($workloadSummary['has_weight_data'])
            <div>
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="text-zinc-500 dark:text-zinc-400">Weighted completion</span>
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100 tabular-nums">{{ $workloadSummary['weighted_completion_pct'] ?? 0 }}%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-zinc-200 dark:bg-zinc-800 overflow-hidden"
                     role="progressbar"
                     aria-valuenow="{{ $workloadSummary['weighted_completion_pct'] ?? 0 }}"
                     aria-valuemin="0"
                     aria-valuemax="100">
                    <div class="h-full rounded-full bg-emerald-500 transition-all"
                         style="width: {{ $workloadSummary['weighted_completion_pct'] ?? 0 }}%"></div>
                </div>
                <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 tabular-nums">
                    <span>{{ $workloadSummary['completed_weight'] }} pts done</span>
                    <span>{{ $workloadSummary['remaining_weight'] }} pts remaining</span>
                </div>
            </div>
            @endif

            {{-- Key signals row --}}
            @if($workloadSummary['open_high_priority'] > 0 || $workloadSummary['unassigned_high_priority'] > 0 || $workloadSummary['heavy_task_count'] > 0)
            <div class="flex flex-wrap gap-2">
                @if($workloadSummary['open_high_priority'] > 0)
                    <span class="hl-badge hl-badge-red tabular-nums">
                        ↑ {{ $workloadSummary['open_high_priority'] }} high-priority open
                    </span>
                @endif
                @if($workloadSummary['unassigned_high_priority'] > 0)
                    <span class="hl-badge hl-badge-amber tabular-nums">
                        {{ $workloadSummary['unassigned_high_priority'] }} high-priority unassigned
                    </span>
                @endif
                @if($workloadSummary['heavy_task_count'] > 0)
                    <span class="hl-badge hl-badge-zinc tabular-nums">
                        {{ $workloadSummary['heavy_task_count'] }} L/XL tasks
                    </span>
                @endif
            </div>
            @endif

            {{-- Assignee workload table --}}
            @if($workloadSummary['assignee_load']->isNotEmpty())
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2">Assignee Load</div>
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
                            @foreach($workloadSummary['assignee_load'] as $entry)
                            <tr>
                                <td class="font-medium">{{ $entry['user']->name }}</td>
                                <td class="text-right text-zinc-500 dark:text-zinc-400">{{ $entry['task_count'] }}</td>
                                <td class="text-right font-semibold">{{ $entry['load'] }}</td>
                                <td class="text-right {{ $entry['high_count'] > 0 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-zinc-400 dark:text-zinc-500' }}">
                                    {{ $entry['high_count'] ?: '—' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Tasks Kanban Board --}}
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Kanban Board</h2>
            <div class="flex items-center gap-2">
                @can('admin')
                    <a href="{{ route('admin.phases.tasks.index', [$project, $phase]) }}" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400">Admin: Cleanup Tasks</a>
                @endcan
                <a href="{{ route('projects.phases.tasks.create', [$project, $phase]) }}" class="hl-btn hl-btn-primary hl-btn-sm">Create Task</a>
            </div>
        </div>
        <div class="hl-card-body">
            @if($columns->isEmpty())
                @include('partials.empty-state', [
                    'message' => 'No kanban columns defined for this project. Set up your workflow by creating columns first.',
                    'actionUrl' => route('projects.columns.index', $project),
                    'actionText' => 'Manage columns'
                ])
            @elseif($tasks->isEmpty())
                @include('partials.empty-state', [
                    'message' => 'No tasks yet. Break down this phase into actionable tasks.',
                    'actionUrl' => route('projects.phases.tasks.create', [$project, $phase]),
                    'actionText' => 'Create your first task'
                ])
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                    @foreach($columns as $column)
                        <div>
                            @include('projects.partials.board-column', [
                                'project' => $project,
                                'column' => $column,
                                'columnTasks' => $tasks->get($column->id, collect()),
                                'allColumns' => $columns,
                                'isProjectBoard' => false
                            ])
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Phase Information --}}
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Phase Information</h2>
        </div>
        <div class="hl-card-body">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-3 text-sm m-0">
                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Project</dt>
                <dd class="sm:col-span-2 m-0">
                    <a href="{{ route('projects.show', $project) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $project->name }}</a>
                </dd>

                @if($phase->start_date)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Start Date</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $phase->start_date->format('F j, Y') }}</dd>
                @endif

                @if($phase->end_date)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">End Date</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $phase->end_date->format('F j, Y') }}</dd>
                @endif

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Created</dt>
                <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $phase->created_at->format('F j, Y \a\t g:i A') }}</dd>

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Last Updated</dt>
                <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $phase->updated_at->format('F j, Y \a\t g:i A') }}</dd>
            </dl>
        </div>
    </div>

    <div>
        <a href="{{ route('projects.phases.index', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">← Back to Phases</a>
    </div>
</div>
@endsection
