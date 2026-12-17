@extends('layouts.app')

@section('title', $task->title)

@section('content')
<div class="max-w-4xl space-y-6">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb">
        <ol class="flex items-center flex-wrap gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li><a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Projects</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $project->name }}</a></li>
            @if($phase)
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects.phases.index', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Phases</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $phase->name }}</a></li>
            @else
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('projects.board', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Board</a></li>
            @endif
            <li aria-hidden="true">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">{{ $task->title }}</li>
        </ol>
    </nav>

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-2">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">{{ $task->title }}</h1>
            <div class="flex items-center gap-2">
                <span class="hl-badge
                    @if($task->status === 'planned') hl-badge-zinc
                    @elseif($task->status === 'active') hl-badge-emerald
                    @elseif($task->status === 'awaiting_feedback') hl-badge-amber
                    @else hl-badge-indigo
                    @endif">
                    {{ ucfirst(str_replace('_', ' ', $task->status)) }}
                </span>
                @if($task->color)
                    <span class="task-color-swatch" style="background-color: {{ $task->color }};" title="{{ $task->color }}"></span>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2">
            @if($phase)
                <a href="{{ route('projects.phases.tasks.edit', [$project, $phase, $task]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit Task</a>
            @else
                <a href="{{ route('projects.board.tasks.edit', [$project, $task]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit Task</a>
            @endif
        </div>
    </div>

    {{-- Description --}}
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Description</h2>
        </div>
        <div class="hl-card-body">
            @if($task->description)
                <div class="trix-content text-sm text-zinc-700 dark:text-zinc-200">
                    {!! $task->description !!}
                </div>
            @else
                <p class="text-sm text-zinc-400 dark:text-zinc-500 m-0">No description provided.</p>
            @endif
        </div>
    </div>

    {{-- Details --}}
    <div class="hl-card overflow-hidden">
        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Task Information</h2>
        </div>
        <div class="hl-card-body">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-3 text-sm m-0">
                @if($phase)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Phase</dt>
                    <dd class="sm:col-span-2 m-0">
                        <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $phase->name }}</a>
                    </dd>
                @endif

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Project</dt>
                <dd class="sm:col-span-2 m-0">
                    <a href="{{ route('projects.show', $project) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $project->name }}</a>
                </dd>

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Column</dt>
                <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 m-0">{{ $task->column->name }}</dd>

                @if($task->color)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Color</dt>
                    <dd class="sm:col-span-2 flex items-center gap-1.5 text-zinc-700 dark:text-zinc-300 font-mono text-xs m-0">
                        <span class="task-color-swatch" style="background-color: {{ $task->color }};"></span>
                        {{ $task->color }}
                    </dd>
                @endif

                @if($task->users->isNotEmpty())
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Assigned To</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 m-0">{{ $task->users->pluck('name')->join(', ') }}</dd>
                @endif

                @if($task->start_date)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Start Date</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $task->start_date->format('F j, Y') }}</dd>
                @endif

                @if($task->due_date)
                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Due Date</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $task->due_date->format('F j, Y') }}</dd>
                @endif

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Created</dt>
                <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $task->created_at->format('F j, Y \a\t g:i A') }}</dd>

                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Last Updated</dt>
                <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $task->updated_at->format('F j, Y \a\t g:i A') }}</dd>
            </dl>
        </div>
    </div>

    <div>
        @if($phase)
            <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">← Back to Board</a>
        @else
            <a href="{{ route('projects.board', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">← Back to Board</a>
        @endif
    </div>
</div>
@endsection
