<div class="kanban-task-card rounded-lg border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-3 space-y-2 hover:border-zinc-300 dark:hover:border-zinc-700 transition-colors" id="task-{{ $task->id }}">
    <div class="flex items-center justify-between gap-2">
        <span class="font-mono text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">#{{ $task->id }}</span>
        <span class="hl-badge !text-[11px] !py-0 !px-2
            @if($task->status === 'planned') hl-badge-zinc
            @elseif($task->status === 'active') hl-badge-emerald
            @elseif($task->status === 'awaiting_feedback') hl-badge-amber
            @else hl-badge-indigo
            @endif">
            {{ ucfirst(str_replace('_', ' ', $task->status)) }}
        </span>
    </div>

    <div class="flex items-start justify-between gap-2 mb-2.5">
        <h6 class="text-[13px] font-medium leading-snug m-0 min-w-0">
            <a href="{{ route('projects.phases.tasks.show', [$project, $phase, $task]) }}"
               class="task-title-link text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium no-underline leading-snug transition-colors">
                {{ $task->title }}
            </a>
        </h6>

        {{-- Move up/down buttons --}}
        @if($task->canMoveUp($filterPhaseId ?? null) || $task->canMoveDown($filterPhaseId ?? null))
            <div class="inline-flex items-center gap-1 shrink-0" role="group">
                @if($task->canMoveUp($filterPhaseId ?? null))
                    <form action="{{ route('projects.phases.tasks.move-up', [$project, $phase, $task]) }}" method="POST" class="inline m-0">
                        @csrf
                        <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm !px-1.5 !py-0.5" title="Move up">↑</button>
                    </form>
                @else
                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm !px-1.5 !py-0.5" disabled title="Move up">↑</button>
                @endif

                @if($task->canMoveDown($filterPhaseId ?? null))
                    <form action="{{ route('projects.phases.tasks.move-down', [$project, $phase, $task]) }}" method="POST" class="inline m-0">
                        @csrf
                        <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm !px-1.5 !py-0.5" title="Move down">↓</button>
                    </form>
                @else
                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm !px-1.5 !py-0.5" disabled title="Move down">↓</button>
                @endif
            </div>
        @endif
    </div>

    <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-zinc-100 dark:border-zinc-800/70">
        <a href="{{ route('projects.phases.tasks.edit', [$project, $phase, $task]) }}"
           class="hl-btn hl-btn-secondary hl-btn-sm">Edit</a>

        @if(!Auth::user()->isClient() || $task->created_by === Auth::id())
            <form
                action="{{ route('projects.phases.tasks.destroy', [$project, $phase, $task]) }}"
                method="POST"
                class="inline m-0"
                hx-delete="{{ route('projects.phases.tasks.destroy', [$project, $phase, $task]) }}"
                hx-target="#task-{{ $task->id }}"
                hx-swap="outerHTML"
                hx-confirm="Are you sure you want to delete this task?">
                @csrf
                @method('DELETE')
                <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400">Delete</button>
            </form>
        @endif
    </div>
</div>
