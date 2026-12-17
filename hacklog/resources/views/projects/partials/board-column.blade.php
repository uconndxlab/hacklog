{{-- Kanban column for project board view --}}
<section class="hl-card h-full board-column overflow-hidden flex flex-col !bg-zinc-50/80 dark:!bg-zinc-900/50" data-column-id="{{ $column->id }}">
    <header class="hl-card-header !py-2 !px-3 bg-white/80 dark:bg-zinc-900/80">
        <div class="flex items-center gap-2 min-w-0">
            <h5 class="text-[13px] font-semibold text-zinc-900 dark:text-zinc-100 m-0 truncate" title="{{ $column->name }}">{{ $column->name }}</h5>
            <span class="inline-flex items-center justify-center min-w-[20px] px-1.5 py-0.5 rounded-md text-[11px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 tabular-nums shrink-0 board-column-count"
                  aria-label="{{ $columnTasks->count() }} {{ Str::plural('task', $columnTasks->count()) }}">{{ $columnTasks->count() }}</span>
        </div>
        @if(isset($isProjectBoard) && $isProjectBoard)
            <button
                type="button"
                class="inline-flex items-center justify-center w-6 h-6 rounded-md text-zinc-400 dark:text-zinc-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/15 border-0 bg-transparent transition-colors cursor-pointer shrink-0"
                title="Add task"
                aria-label="Add task to {{ $column->name }}"
                data-bs-toggle="modal"
                data-bs-target="#taskModal"
                data-task-modal-load
                hx-get="{{ route('projects.board.task-form', array_merge(['project' => $project, 'column' => $column->id], request()->has('phase') ? ['phase' => request('phase')] : [])) }}"
                hx-target="#taskModalContent"
                hx-sync="#taskModal:replace"
                hx-swap="innerHTML">
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <path d="M10 4.5v11M4.5 10h11"/>
                </svg>
            </button>
        @endif
    </header>
    @include('projects.partials.board-column-tasks', [
        'column' => $column,
        'columnTasks' => $columnTasks,
        'project' => $project,
        'allColumns' => $allColumns,
        'isProjectBoard' => $isProjectBoard ?? true,
        'filterPhaseId' => $filterPhaseId ?? null
    ])
</section>
