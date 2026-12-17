@extends('layouts.app')

@section('title', 'Organization Timeline')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Organization Timeline</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Phase schedules across all projects</p>
        </div>
        <div class="dropdown">
            <button class="hl-btn hl-btn-primary hl-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Add Phase
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="max-height: 60vh; overflow-y: auto;">
                @foreach($filterOptions['projects'] as $projectOption)
                    <li>
                        <button class="dropdown-item" type="button"
                                hx-get="{{ route('projects.phases.create', $projectOption) }}"
                                hx-target="#phaseCreateModalContent"
                                hx-swap="innerHTML"
                                onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('phaseCreateModal')).show()">
                            {{ $projectOption->name }}
                        </button>
                    </li>
                @endforeach
                @if($filterOptions['projects']->isEmpty())
                    <li><span class="dropdown-item-text text-xs text-zinc-500 dark:text-zinc-400">No projects available</span></li>
                @endif
            </ul>
        </div>
    </div>

    @include('timeline.partials.page')
@endsection
