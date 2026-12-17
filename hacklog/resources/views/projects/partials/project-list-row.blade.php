{{-- Compact project list row with star toggle (keeps .list-group-item hook for global FAB selector) --}}
<div class="list-group-item !flex items-center gap-3 !px-3.5 !py-2.5 !bg-transparent !border-0 !border-b !border-zinc-100 dark:!border-zinc-800/80 last:!border-b-0 hover:!bg-zinc-50 dark:hover:!bg-zinc-800/50 transition-colors">
    {{-- Star toggle --}}
    <form method="POST" action="{{ route('projects.favorites.toggle', $project) }}" class="inline-flex items-center m-0 p-0 shrink-0">
        @csrf
        <button
            type="button"
            class="inline-flex items-center justify-center w-6 h-6 border-0 bg-transparent p-0 text-base leading-none cursor-pointer transition-colors {{ $isFavorited ? 'text-amber-500 hover:text-amber-600' : 'text-zinc-300 dark:text-zinc-600 hover:text-amber-500' }}"
            hx-post="{{ route('projects.favorites.toggle', $project) }}"
            hx-target="#projects-list"
            hx-swap="innerHTML"
            hx-include="[name='search'], [name='sort'], [name='scope'], [name='status'], [name='time'], [name='owner'], [name='tag']"
            title="{{ $isFavorited ? 'Remove from favorites' : 'Add to favorites' }}"
            aria-label="{{ $isFavorited ? 'Remove from favorites' : 'Add to favorites' }}">
            ★
        </button>
    </form>

    {{-- Name --}}
    <a href="{{ route('projects.board', $project) }}"
       class="flex-1 min-w-0 text-sm font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline truncate">
        {{ $project->name }}
    </a>

    {{-- Status badge --}}
    <span class="hidden sm:inline-flex hl-status-pill hl-status-pill-sm shrink-0"
          style="--status-color: {{ $projectStatusColors[$project->status] ?? '#71717a' }};">
        <span class="hl-status-pill-dot" aria-hidden="true"></span>
        <span>{{ $projectStatusLabels[$project->status] ?? ucfirst(str_replace('_', ' ', $project->status)) }}</span>
    </span>

    @if($project->tags->isNotEmpty())
        <div class="hidden md:flex items-center gap-1 shrink-0">
            @foreach($project->tags->take(3) as $tag)
                <span class="hl-badge hl-badge-zinc !text-[11px] !py-0">
                    {{ $tag->name }}
                </span>
            @endforeach
            @if($project->tags->count() > 3)
                <span class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">+{{ $project->tags->count() - 3 }}</span>
            @endif
        </div>
    @endif

    {{-- Arrow --}}
    <span class="text-zinc-300 dark:text-zinc-600 text-sm leading-none shrink-0" aria-hidden="true">›</span>
</div>
