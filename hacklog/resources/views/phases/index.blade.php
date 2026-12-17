@extends('layouts.app')

@section('title', 'Phases - ' . $project->name)

@section('content')
@include('projects.partials.project-header')
@include('projects.partials.project-nav', ['currentView' => 'settings'])

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0">Phases</h2>
    <a href="{{ route('projects.phases.create', $project) }}" class="hl-btn hl-btn-primary hl-btn-sm">Create Phase</a>
</div>

@if($phases->isEmpty())
    @include('partials.empty-state', [
        'message' => 'No phases yet. Phases are large features or milestones that contain multiple related tasks.',
        'actionUrl' => route('projects.phases.create', $project),
        'actionText' => 'Create your first phase'
    ])
@else
    <div class="hl-card divide-y divide-zinc-200 dark:divide-zinc-800 overflow-hidden">
        @foreach($phases as $phase)
            <div class="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30 transition-colors">
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex items-center flex-wrap gap-2">
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">
                            <a href="{{ route('projects.phases.show', [$project, $phase]) }}" class="text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                {{ $phase->name }}
                            </a>
                        </h3>
                        <span class="hl-badge
                            @if($phase->status === 'planned') hl-badge-zinc
                            @elseif($phase->status === 'active') hl-badge-emerald
                            @else hl-badge-indigo
                            @endif">
                            {{ ucfirst($phase->status) }}
                        </span>
                        @if($phase->start_date || $phase->end_date)
                            <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                @if($phase->start_date)
                                    {{ $phase->start_date->format('M j, Y') }}
                                @endif
                                @if($phase->start_date && $phase->end_date)
                                    →
                                @endif
                                @if($phase->end_date)
                                    {{ $phase->end_date->format('M j, Y') }}
                                @endif
                            </span>
                        @endif
                    </div>
                    @if($phase->description)
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0 leading-relaxed">
                            {{ Str::limit(strip_tags($phase->description), 150) }}
                        </p>
                    @endif
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('projects.phases.show', [$project, $phase]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">View</a>
                    <a href="{{ route('projects.phases.edit', [$project, $phase]) }}" class="hl-btn hl-btn-ghost hl-btn-sm">Edit</a>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
