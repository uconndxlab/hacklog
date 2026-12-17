{{-- Single column's task list (used for HTMX swaps) --}}
<div class="p-2.5 space-y-2 flex-1" id="column-{{ $column->id }}-tasks">
    @if($columnTasks->isEmpty())
        <p class="text-zinc-400 dark:text-zinc-500 text-center py-6 text-xs m-0">No tasks</p>
    @else
        @foreach($columnTasks as $task)
            @include('tasks.partials.task-card', ['project' => $project, 'phase' => $phase, 'task' => $task, 'filterPhaseId' => $phase->id])
        @endforeach
    @endif
</div>
