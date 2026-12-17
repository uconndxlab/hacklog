{{-- Task card for project board view --}}
{{-- Left strip: Jira-style card color when set --}}
@php
    $taskCardColor = $task->color;
    $assigneeIds = $task->users->pluck('id')->all();
    $assigneeNames = $task->users->pluck('name')->join(', ');
    $canAssignMe = !auth()->user()->isClient() && !in_array(auth()->id(), $assigneeIds);
    $hasMetadata = $task->phase || $task->due_date || $task->priority || $task->weight || $assigneeNames !== '' || $canAssignMe;
@endphp
<div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 hover:border-zinc-300 dark:hover:border-zinc-700 transition-colors task-card{{ $taskCardColor ? ' task-card--colored' : '' }}"
     data-task-id="{{ $task->id }}"
     data-column-id="{{ $task->column_id }}"
     data-position="{{ $task->position }}"
     @if($taskCardColor) data-task-color="{{ $taskCardColor }}" @endif
     draggable="true"
     style="cursor: grab;@if($taskCardColor) border-left: 4px solid {{ $taskCardColor }};@endif">

    <div class="card-body p-3 space-y-2">
        {{-- Row 1: Task ID + Status Pill --}}
        <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">#{{ $task->id }}</span>

            {{-- Interactive status dropdown --}}
            <form
                action="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                method="POST"
                class="inline-flex shrink-0 m-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="from_board_modal" value="1">
                <input type="hidden" name="status_change_only" value="1">
                @if(isset($filterPhaseId) && $filterPhaseId)
                    <input type="hidden" name="filter_phase_id" value="{{ $filterPhaseId }}">
                @endif
                @if(isset($filterAssigned) && $filterAssigned)
                    <input type="hidden" name="filter_assigned" value="{{ $filterAssigned }}">
                @endif

                <select
                    name="status"
                    class="hl-status-select
                    @if($task->status === 'planned') bg-secondary
                    @elseif($task->status === 'active') bg-success
                    @elseif($task->status === 'awaiting_feedback') bg-warning text-dark
                    @else bg-primary
                    @endif"
                    hx-trigger="change"
                    hx-put="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                    hx-target="[data-task-id='{{ $task->id }}']"
                    hx-swap="outerHTML"
                    hx-include="closest form"
                    title="Click to change status"
                    aria-label="Task status">
                    <option value="planned" {{ $task->status === 'planned' ? 'selected' : '' }}>Planned</option>
                    <option value="active" {{ $task->status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="awaiting_feedback" {{ $task->status === 'awaiting_feedback' ? 'selected' : '' }}>Awaiting Feedback</option>
                    <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </form>
        </div>

        {{-- Row 2: Task Title --}}
        <h6 class="text-[13px] font-medium leading-snug mt-0 mb-2.5">
            <a href="{{ route('projects.board.tasks.edit', [$project, $task]) }}"
               class="task-title-link block text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 font-medium no-underline leading-snug transition-colors"
               data-bs-toggle="modal"
               data-bs-target="#taskModal"
               data-task-modal-load
               hx-get="{{ route('projects.board.tasks.edit', [$project, $task]) }}"
               hx-target="#taskModalContent"
               hx-sync="#taskModal:replace"
               hx-push-url="{{ route('projects.board.tasks.edit', [$project, $task]) }}">
                {{ $task->title }}
            </a>
        </h6>

        {{-- Row 3: Non-empty Metadata Pills & Assignee --}}
        <div class="flex flex-wrap items-center gap-1.5{{ $hasMetadata ? '' : ' hidden' }}">
            {{-- Due Date Badge --}}
            @if($task->due_date)
                <span class="hl-badge {{ $task->isOverdue() ? 'hl-badge-red' : 'hl-badge-zinc' }} !text-[11px] !py-0 !px-1.5 !rounded tabular-nums">
                    @if($task->isOverdue())
                        Overdue {{ $task->due_date->format('M j') }}
                    @else
                        Due {{ $task->due_date->format('M j') }}
                    @endif
                </span>
            @endif

            {{-- Phase Badge --}}
            @if($task->phase)
                <span class="hl-badge hl-badge-zinc !text-[11px] !py-0 !px-1.5 !rounded max-w-[140px] truncate" title="{{ $task->phase->name }}">
                    {{ $task->phase->name }}
                </span>
            @endif

            {{-- Priority chip (only when set; inline editable) --}}
            @if($task->priority)
                <form class="inline-flex m-0"
                      hx-put="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                      hx-target="[data-task-id='{{ $task->id }}']"
                      hx-swap="outerHTML"
                      hx-trigger="change from:select[name='priority']">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="from_board_modal" value="1">
                    <input type="hidden" name="priority_change_only" value="1">
                    @if(isset($filterPhaseId) && $filterPhaseId)
                        <input type="hidden" name="filter_phase_id" value="{{ $filterPhaseId }}">
                    @endif
                    @if(isset($filterAssigned) && $filterAssigned)
                        <input type="hidden" name="filter_assigned" value="{{ $filterAssigned }}">
                    @endif
                    <select name="priority"
                            class="task-chip-select rounded border border-zinc-200 dark:border-zinc-700/80 bg-zinc-50/70 dark:bg-zinc-800/40 hover:border-zinc-400 dark:hover:border-zinc-500 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/80 text-[11px] font-medium cursor-pointer focus:outline-none {{ $task->priority === 'high' ? 'text-red-600 dark:text-red-400' : ($task->priority === 'medium' ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-600 dark:text-zinc-300') }}"
                            title="Change priority"
                            aria-label="Task priority">
                        <option value="">No priority</option>
                        <option value="high"   {{ $task->priority === 'high'   ? 'selected' : '' }}>↑ High</option>
                        <option value="medium" {{ $task->priority === 'medium' ? 'selected' : '' }}>~ Medium</option>
                        <option value="low"    {{ $task->priority === 'low'    ? 'selected' : '' }}>↓ Low</option>
                    </select>
                </form>
            @endif

            {{-- Weight chip (only when set; inline editable) --}}
            @if($task->weight)
                <form class="inline-flex m-0"
                      hx-put="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                      hx-target="[data-task-id='{{ $task->id }}']"
                      hx-swap="outerHTML"
                      hx-trigger="change from:select[name='weight']">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="from_board_modal" value="1">
                    <input type="hidden" name="weight_change_only" value="1">
                    @if(isset($filterPhaseId) && $filterPhaseId)
                        <input type="hidden" name="filter_phase_id" value="{{ $filterPhaseId }}">
                    @endif
                    @if(isset($filterAssigned) && $filterAssigned)
                        <input type="hidden" name="filter_assigned" value="{{ $filterAssigned }}">
                    @endif
                    <select name="weight"
                            class="task-chip-select rounded border border-zinc-200 dark:border-zinc-700/80 bg-zinc-50/70 dark:bg-zinc-800/40 hover:border-zinc-400 dark:hover:border-zinc-500 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/80 text-[11px] font-mono font-semibold text-zinc-600 dark:text-zinc-300 cursor-pointer focus:outline-none"
                            title="Change effort weight"
                            aria-label="Task effort weight">
                        <option value="">No weight</option>
                        <option value="xs" {{ $task->weight === 'xs' ? 'selected' : '' }}>XS</option>
                        <option value="s"  {{ $task->weight === 's'  ? 'selected' : '' }}>S</option>
                        <option value="m"  {{ $task->weight === 'm'  ? 'selected' : '' }}>M</option>
                        <option value="l"  {{ $task->weight === 'l'  ? 'selected' : '' }}>L</option>
                        <option value="xl" {{ $task->weight === 'xl' ? 'selected' : '' }}>XL</option>
                    </select>
                </form>
            @endif

            {{-- Assignees (always present in DOM for bulk-assign JS; hidden when empty) --}}
            <span class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate max-w-[160px] task-assignees{{ $assigneeNames === '' ? ' hidden' : '' }}"
                  data-assignee-ids="{{ implode(',', $assigneeIds) }}"
                  title="{{ $assigneeNames !== '' ? $assigneeNames : 'Unassigned' }}">
                {{ $assigneeNames }}
            </span>

            @if($canAssignMe)
                <button type="button"
                        class="text-[11px] text-zinc-400 dark:text-zinc-500 hover:text-indigo-600 dark:hover:text-indigo-400 bg-transparent border-0 p-0 whitespace-nowrap cursor-pointer transition-colors"
                        hx-post="{{ route('projects.board.tasks.assign-me', [$project, $task]) }}"
                        hx-target="[data-task-id='{{ $task->id }}']"
                        hx-swap="outerHTML">
                    Assign to me
                </button>
            @endif
        </div>

        @if($task->dependencies_count > 0)
            @php
                $firstDepName = $task->dependencies->first()->title;

                if(\Illuminate\Support\Str::length($firstDepName) > 25){
                    $depNamePruned = \Illuminate\Support\Str::limit($firstDepName, 22);
                } else {
                    $depNamePruned = $firstDepName;
                }

                if($task->dependencies_count > 1) {
                    $depText = $depNamePruned . ' and ' . ($task->dependencies_count - 1) . ' more';
                } else {
                    $depText = $depNamePruned;
                }
            @endphp
            <div class="rounded border border-amber-200 dark:border-amber-500/30 bg-amber-50/70 dark:bg-amber-500/10 px-2 py-1 text-[11px] text-amber-800 dark:text-amber-300 leading-tight">
                <span class="font-medium">Prerequisites ⚠️</span>
                <div class="truncate text-amber-700/90 dark:text-amber-300/80">{{ $depText }}</div>
            </div>
        @endif

        {{-- Footer: Slim Single-Line Updated + Compact Move Select --}}
        <div class="pt-2 border-t border-zinc-100 dark:border-zinc-800/70 flex items-center justify-between gap-2">
            <span class="text-[11px] text-zinc-400 dark:text-zinc-500 truncate min-w-0"
                  title="Updated {{ $task->updated_at->diffForHumans() }}@if($task->creator) • Created by {{ $task->creator->name }}@endif">
                Updated {{ $task->updated_at->diffForHumans() }}
            </span>

            <form
                action="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                method="POST"
                class="inline-flex items-center shrink-0 m-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="from_board_modal" value="1">
                <input type="hidden" name="column_change_only" value="1">
                @if(isset($filterPhaseId) && $filterPhaseId)
                    <input type="hidden" name="filter_phase_id" value="{{ $filterPhaseId }}">
                @endif
                @if(isset($filterAssigned) && $filterAssigned)
                    <input type="hidden" name="filter_assigned" value="{{ $filterAssigned }}">
                @endif

                <select
                    id="columnSelect-{{ $task->id }}"
                    name="column_id"
                    class="task-move-select"
                    aria-label="Move task to column"
                    title="Move to column"
                    hx-trigger="change"
                    hx-put="{{ route('projects.board.tasks.update', [$project, $task]) }}"
                    hx-target="#board-column-{{ $task->column_id }}-tasks"
                    hx-swap="outerHTML"
                    hx-include="closest form">
                    @foreach($allColumns as $col)
                        <option value="{{ $col->id }}" {{ $task->column_id == $col->id ? 'selected' : '' }}>
                            {{ $col->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
</div>
