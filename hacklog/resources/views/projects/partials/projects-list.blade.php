@php
    $favoriteProjectIds = $favoriteProjectIds ?? [];
    $filters = $filters ?? [];
    $hasActiveFilters = $hasActiveFilters ?? request()->hasAny(['search', 'scope', 'status', 'time', 'owner', 'lead', 'lane', 'department', 'theme', 'tag']);
    $projectStatusLabels = \App\Models\Project::statusLabels();
    $projectStatusColors = \App\Models\Project::statusColors();

    // Split into favorites and others - preserve controller's sort order unless alphabetical
    $currentSort = ($filters['sort'] ?? '') !== '' ? $filters['sort'] : request('sort', 'alphabetical');

    if ($currentSort === 'alphabetical') {
        $favorites = $projects->filter(fn($p) => in_array($p->id, $favoriteProjectIds))->sortBy('name')->values();
        $others    = $projects->reject(fn($p) => in_array($p->id, $favoriteProjectIds))->sortBy('name')->values();
    } else {
        // Preserve controller's sort order
        $favorites = $projects->filter(fn($p) => in_array($p->id, $favoriteProjectIds))->values();
        $others    = $projects->reject(fn($p) => in_array($p->id, $favoriteProjectIds))->values();
    }
@endphp

@if(!empty($isHtmx))
    <span id="projects-count-badge" hx-swap-oob="true" class="hl-badge hl-badge-zinc tabular-nums">{{ $projects->count() }}</span>
    <a id="projects-reset-filters"
       hx-swap-oob="true"
       href="{{ route('projects.index', ['reset' => 1]) }}"
       class="hl-btn hl-btn-ghost hl-btn-sm {{ $hasActiveFilters ? '' : 'hidden' }}">
        Reset
    </a>
@endif

@if($projects->isEmpty())
    @if($hasActiveFilters)
        <div class="hl-card px-6 py-10 text-center">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">No projects match your filters</h2>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">
                Try adjusting your filters or
                <a href="{{ route('projects.index', ['reset' => 1]) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">view all projects</a>.
            </p>
        </div>
    @else
        @include('partials.empty-state', [
            'message' => 'No projects yet. Projects are top-level containers for organizing your work into phases and tasks.',
            'actionUrl' => route('projects.create'),
            'actionText' => 'Create your first project'
        ])
    @endif
@else
    {{-- Favorites section --}}
    @if($favorites->isNotEmpty())
        <div class="mb-5">
            <div class="flex items-center gap-1.5 mb-2 px-1">
                <span class="text-amber-500 text-xs leading-none">★</span>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 tabular-nums">
                    Favorites ({{ $favorites->count() }})
                </span>
            </div>
            <div class="hl-card overflow-hidden">
                @foreach($favorites as $project)
                    @include('projects.partials.project-list-row', ['project' => $project, 'isFavorited' => true])
                @endforeach
            </div>
        </div>
    @endif

    {{-- All other projects --}}
    @if($others->isNotEmpty())
        <div>
            <div class="flex items-center gap-1.5 mb-2 px-1">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 tabular-nums">
                    @if($favorites->isNotEmpty())
                        All Projects ({{ $others->count() }})
                    @else
                        Projects ({{ $others->count() }})
                    @endif
                </span>
            </div>
            <div class="hl-card overflow-hidden">
                @foreach($others as $project)
                    @include('projects.partials.project-list-row', ['project' => $project, 'isFavorited' => false])
                @endforeach
            </div>
        </div>
    @endif
@endif
