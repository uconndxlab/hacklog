{{-- Kanban Board: All columns with their tasks --}}
<div id="kanban-board" class="grid grid-cols-1 md:grid-cols-3 gap-4">
    @foreach($columns as $column)
        @php
            $columnTasks = $phase->tasks->where('column_id', $column->id);
        @endphp
        <section class="hl-card overflow-hidden flex flex-col !bg-zinc-50/80 dark:!bg-zinc-900/50">
            <header class="hl-card-header !py-2 !px-3 bg-white/80 dark:bg-zinc-900/80">
                <div class="flex items-center gap-2 min-w-0">
                    <h5 class="text-[13px] font-semibold text-zinc-900 dark:text-zinc-100 m-0 truncate" title="{{ $column->name }}">{{ $column->name }}</h5>
                    <span class="inline-flex items-center justify-center min-w-[20px] px-1.5 py-0.5 rounded-md text-[11px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400 tabular-nums shrink-0"
                          aria-label="{{ $columnTasks->count() }} {{ Str::plural('task', $columnTasks->count()) }}">{{ $columnTasks->count() }}</span>
                </div>
            </header>
            @include('tasks.partials.column-tasks', ['project' => $project, 'phase' => $phase, 'column' => $column, 'columnTasks' => $columnTasks])
        </section>
    @endforeach
</div>
