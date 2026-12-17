{{--
Compact Task Card for info form

@param \Illuminate\Support\Collection $tasks
@param array $selectedTaskIds
@param boolean $isEdit
--}}

@php
    $selectedTasks = $tasks
        ->whereIn('id', $selectedTaskIds)
        ->map(fn ($task) => [
            'name' => $task->title,
            'project_name' => $task->column->project->name,
            'task_id' => $task->id,
            'project_id' => $task->column->project->id,
        ])
        ->values()
        ->all();
@endphp
@if(is_array($selectedTasks) && count($selectedTasks) > 0)
    <div class="w-full flex flex-wrap gap-1.5 mb-2">
        @foreach ($selectedTasks as $taskObject)
            @php
                $taskUrl = route('projects.board.tasks.edit', [
                    $taskObject['project_id'],
                    $taskObject['task_id'],
                ]);
            @endphp

            <a
                class="inline-flex flex-col items-start gap-0.5 max-w-[250px] overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-900 px-2.5 py-1.5 hover:border-indigo-300 dark:hover:border-indigo-500/50 hover:bg-indigo-50/40 dark:hover:bg-indigo-500/10 transition-colors no-underline"
                href="{{ $taskUrl }}"
            >
                <span class="text-xs font-medium text-zinc-900 dark:text-zinc-100 truncate w-full">{{ $taskObject['name'] }}</span>
                <span class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate w-full">{{ $taskObject['project_name'] }}</span>
            </a>
        @endforeach
    </div>
@endif
