{{-- Column task list for board view (supports out-of-band swaps) --}}
<div
    id="board-column-{{ $column->id }}-tasks"
    class="p-2 space-y-2 flex-1 min-h-[120px]"
    @if(isset($isOob) && $isOob) hx-swap-oob="true" @endif>
    @forelse($columnTasks as $task)
        @include('projects.partials.board-task-card', [
            'project' => $project,
            'task' => $task,
            'allColumns' => $allColumns,
            'isProjectBoard' => $isProjectBoard ?? true,
            'filterPhaseId' => $filterPhaseId ?? null
        ])
    @empty
        <div class="text-zinc-400 dark:text-zinc-500 text-center py-8 text-xs board-column-empty">
            No tasks in this column
        </div>
    @endforelse
</div>
