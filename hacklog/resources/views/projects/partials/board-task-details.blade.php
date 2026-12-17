{{-- Task details for board modal --}}
<div class="flex flex-col flex-1 min-h-0 overflow-hidden">
    <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4 space-y-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap mb-2">
                <span class="font-mono text-xs font-medium px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300">#{{ $task->id }}</span>
                <h5 class="text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0">{{ $task->title }}</h5>
            </div>
            <span class="hl-badge
                @if($task->status === 'planned') hl-badge-zinc
                @elseif($task->status === 'active') hl-badge-emerald
                @elseif($task->status === 'awaiting_feedback') hl-badge-amber
                @else hl-badge-indigo
                @endif">
                {{ ucfirst(str_replace('_', ' ', $task->status)) }}
            </span>
        </div>

        @if($task->description)
            <div class="hl-card overflow-hidden">
                <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60 !py-2">
                    <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Description</h6>
                </div>
                <div class="hl-card-body">
                    <div class="trix-content text-sm text-zinc-700 dark:text-zinc-200">
                        {!! $task->description !!}
                    </div>
                </div>
            </div>
        @endif

        <div class="hl-card overflow-hidden">
            <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60 !py-2">
                <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Task Information</h6>
            </div>
            <div class="hl-card-body">
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-2.5 text-sm m-0">
                    @if($task->phase)
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Phase</dt>
                        <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 m-0">{{ $task->phase->name }}</dd>
                    @endif

                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Column</dt>
                    <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 m-0">{{ $task->column->name }}</dd>

                    @if($task->users->isNotEmpty())
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Assigned To</dt>
                        <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 m-0">{{ $task->users->pluck('name')->join(', ') }}</dd>
                    @endif

                    @if($task->start_date)
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Start Date</dt>
                        <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $task->start_date->format('F j, Y') }}</dd>
                    @endif

                    @if($task->due_date)
                        <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Due Date</dt>
                        <dd class="sm:col-span-2 text-zinc-900 dark:text-zinc-100 tabular-nums m-0">{{ $task->due_date->format('F j, Y') }}</dd>
                    @endif

                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Created</dt>
                    <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $task->created_at->format('F j, Y \a\t g:i A') }}</dd>

                    <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Last Updated</dt>
                    <dd class="sm:col-span-2 text-zinc-700 dark:text-zinc-300 tabular-nums m-0">{{ $task->updated_at->format('F j, Y \a\t g:i A') }}</dd>
                </dl>

                {{-- Task Metadata Section --}}
                @if($task->creator || $task->updater || $task->completed_at)
                    <div class="mt-3 pt-3 border-t border-zinc-200 dark:border-zinc-800">
                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-1.5 text-xs text-zinc-500 dark:text-zinc-400 m-0">
                            @if($task->creator)
                                <dt class="font-medium">Created By</dt>
                                <dd class="sm:col-span-2 m-0">{{ $task->creator->name }}</dd>
                            @endif

                            @if($task->updater)
                                <dt class="font-medium">Last Updated By</dt>
                                <dd class="sm:col-span-2 m-0">{{ $task->updater->name }}</dd>
                            @endif

                            @if($task->completed_at)
                                <dt class="font-medium">Completed</dt>
                                <dd class="sm:col-span-2 tabular-nums m-0">{{ $task->completed_at->format('F j, Y \a\t g:i A') }}</dd>
                            @endif
                        </dl>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="shrink-0 bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 px-5 py-3 flex items-center gap-2">
        @if($task->phase)
            <a href="{{ route('projects.phases.tasks.show', [$project, $task->phase, $task]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">
                View Full Page
            </a>
        @endif
        <button
            type="button"
            class="hl-btn hl-btn-primary hl-btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#taskModal"
            data-bs-dismiss="modal"
            data-task-modal-load
            hx-get="{{ route('projects.board.tasks.edit', [$project, $task]) }}"
            hx-target="#taskModalContent"
            hx-sync="#taskModal:replace">
            Edit Task
        </button>
        <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm ml-auto" data-bs-dismiss="modal">Close</button>
    </div>
</div>
