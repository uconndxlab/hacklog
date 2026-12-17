{{-- Task creation/edit form for board modal --}}
@php
    $isEdit = isset($task);
    // Description moved into Details; keep old description deep-links working.
    if (($activeTab ?? 'details') === 'description') {
        $activeTab = 'details';
    }
    $isGlobalModal = request()->query('global_modal') === '1';
    // Board + FAB modals can both be in the DOM; Trix binds by input id.
    $descriptionInputId = $isGlobalModal ? 'task-description-global' : 'task-description';
    $formAction = $isEdit
        ? route('projects.board.tasks.update', [$project, $task])
        : route('projects.board.tasks.store', $project);
    $formMethod = $isEdit ? 'PUT' : 'POST';
    $htmxMethod = $isEdit ? 'hx-put' : 'hx-post';

    if ($isGlobalModal) {
        $htmxTarget = '#taskCreationModalContent';
        $htmxSwap = 'innerHTML';
        $htmxSuccess = 'closeModal()';
    } else {
        $targetColumnId = $isEdit ? $task->column_id : ($columnId ?? null);
        $htmxTarget = $targetColumnId ? "#board-column-{$targetColumnId}-tasks" : '#taskModalContent';
        $htmxSwap = 'outerHTML';
        $htmxSuccess = '';
    }

    // Determine current phase from request or task
    $currentPhaseId = old('phase_id', $isEdit ? $task->phase_id : request()->query('phase'));

    // Get current phase for date display
    $currentPhase = $phases->firstWhere('id', $currentPhaseId);

    // Determine default status from column name
    $defaultStatus = 'planned';
    if (!$isEdit && isset($columnId)) {
        $column = $project->columns->firstWhere('id', $columnId);
        if ($column) {
            $columnName = strtolower($column->name);
            if (str_contains($columnName, 'progress') || str_contains($columnName, 'doing')) {
                $defaultStatus = 'active';
            } elseif (str_contains($columnName, 'hold')) {
                $defaultStatus = 'awaiting_feedback';
            } elseif (str_contains($columnName, 'done') || str_contains($columnName, 'complete')) {
                $defaultStatus = 'completed';
            }
        }
    }
@endphp

<form
    action="{{ $formAction }}"
    method="POST"
    {{ $htmxMethod }}="{{ $formAction }}"
    hx-target="{{ $htmxTarget }}"
    hx-swap="{{ $htmxSwap }}"
    @if($htmxSuccess) hx-on:htmx:after-request="{{ $htmxSuccess }}" @endif
    id="taskForm"
    class="flex flex-col flex-1 min-h-0 overflow-hidden">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <input type="hidden" name="column_id" value="{{ $isEdit ? $task->column_id : $columnId }}">
    <input type="hidden" name="from_board_modal" value="1">
    @if($isGlobalModal)
        <input type="hidden" name="global_modal" value="1">
    @endif

    {{-- Preserve filters for redirect --}}
    @if(request('phase'))
        <input type="hidden" name="filter_phase_id" value="{{ request('phase') }}">
    @endif
    @if(request('assigned'))
        <input type="hidden" name="filter_assigned" value="{{ request('assigned') }}">
    @endif

    {{-- Header placeholders (out-of-band swaps) --}}
    <h5 id="taskModalLabel" class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" hx-swap-oob="true">
        @if($isEdit)
            {{ Str::length($task->title) > 25
                ? Str::substr($task->title, 0, 22) . '...'
                : $task->title }}
        @else
            Create a Task
        @endif
    </h5>

    <div id="taskModalIdentifier" hx-swap-oob="true" style="{{ $isEdit ? '' : 'display: none;' }}">
        @if($isEdit)
            <span class="font-mono text-xs text-zinc-400 dark:text-zinc-500">#{{ $task->id }}</span>
        @endif
    </div>

    <div id="taskModalProject" hx-swap-oob="true" style="{{ $isGlobalModal ? '' : 'display: none;' }}">
        @if($isGlobalModal)
            <span class="text-xs text-zinc-500 dark:text-zinc-400">Project: <strong class="font-medium text-zinc-700 dark:text-zinc-200">{{ $project->name }}</strong></span>
        @endif
    </div>

    <div id="taskModalActions" hx-swap-oob="true" style="{{ $isEdit ? '' : 'display: none;' }}">
        @if($isEdit)
            <div class="dropdown">
                <button class="hl-btn hl-btn-secondary hl-btn-sm dropdown-toggle" type="button" id="taskActionsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="taskActionsDropdown">
                    <li>
                        <a class="dropdown-item" href="{{ $task->phase ? route('projects.phases.tasks.show', [$project, $task->phase, $task]) : route('projects.board.tasks.show', [$project, $task]) }}">
                            View Details
                        </a>
                    </li>
                    @if(!Auth::user()->isClient() || $task->created_by === Auth::id())
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button"
                                class="dropdown-item !text-red-600 dark:!text-red-400"
                                onclick="if(confirm('Are you sure you want to delete this task? This action cannot be undone.')) {
                                    htmx.ajax('DELETE', '{{ route('projects.board.tasks.destroy', [$project, $task]) }}', {
                                        target: '#board-column-{{ $task->column_id }}-tasks',
                                        swap: 'outerHTML'
                                    });
                                }">
                            <i class="bi bi-trash"></i> Delete Task
                        </button>
                    </li>
                    @endif
                </ul>
            </div>
        @endif
    </div>

    {{-- Tabs - pinned flush to top --}}
    @if($isEdit)
    <div class="shrink-0 bg-white dark:bg-zinc-900 border-b border-zinc-200 dark:border-zinc-800 px-5 pt-2 overflow-x-auto">
        <ul class="nav nav-tabs flex-nowrap" id="taskModalTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'details') === 'details' ? 'active' : '' }}"
                        id="details-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#details"
                        type="button"
                        role="tab"
                        aria-controls="details"
                        aria-selected="{{ ($activeTab ?? 'details') === 'details' ? 'true' : 'false' }}">
                    Details
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'details') === 'discussion' ? 'active' : '' }}"
                        id="discussion-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#discussion"
                        type="button"
                        role="tab"
                        aria-controls="discussion"
                        aria-selected="{{ ($activeTab ?? 'details') === 'discussion' ? 'true' : 'false' }}">
                    Discussion
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'details') === 'attachments' ? 'active' : '' }}"
                        id="attachments-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#attachments"
                        type="button"
                        role="tab"
                        aria-controls="attachments"
                        aria-selected="{{ ($activeTab ?? 'details') === 'attachments' ? 'true' : 'false' }}">
                    Attachments
                </button>
            </li>
        </ul>
    </div>
    @endif

    {{-- Scrollable middle body --}}
    <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4">
        @if($isEdit)
        <div class="tab-content" id="taskModalTabContent">
            {{-- Details Tab --}}
            <div class="tab-pane fade {{ ($activeTab ?? 'details') === 'details' ? 'show active' : '' }}"
                 id="details"
                 role="tabpanel"
                 aria-labelledby="details-tab">
        @else
        <div>
        @endif

        <div class="space-y-4">
            {{-- Phase selector --}}
            <div>
                <label for="phase_id" class="hl-label">Phase <span class="text-zinc-400 dark:text-zinc-500 font-normal">(optional)</span></label>
                <select
                    class="hl-select @error('phase_id') !border-red-500 @enderror"
                    id="phase_id"
                    name="phase_id">
                    <option value="">None</option>
                    @foreach($phases as $phase)
                        <option value="{{ $phase->id }}"
                            data-start="{{ $phase->start_date?->format('M j, Y') }}"
                            data-end="{{ $phase->end_date?->format('M j, Y') }}"
                            data-start-value="{{ $phase->start_date?->format('Y-m-d') }}"
                            data-end-value="{{ $phase->end_date?->format('Y-m-d') }}"
                            {{ $currentPhaseId == $phase->id ? 'selected' : '' }}>
                            {{ $phase->name }}
                            @if($phase->status === 'active') • Active @endif
                        </option>
                    @endforeach
                </select>
                @if($currentPhase && ($currentPhase->start_date || $currentPhase->end_date))
                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 tabular-nums" id="phaseDateRange">
                        @if($currentPhase->start_date && $currentPhase->end_date)
                            {{ $currentPhase->start_date->format('M j') }} – {{ $currentPhase->end_date->format('M j, Y') }}
                        @elseif($currentPhase->start_date)
                            Starts {{ $currentPhase->start_date->format('M j, Y') }}
                        @elseif($currentPhase->end_date)
                            Due {{ $currentPhase->end_date->format('M j, Y') }}
                        @endif
                    </div>
                @endif
                @error('phase_id')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>

            {{-- Task title --}}
            <div>
                <label for="title" class="hl-label">Title</label>
                <input
                    type="text"
                    class="hl-input @error('title') !border-red-500 @enderror"
                    id="title"
                    name="title"
                    value="{{ old('title', $isEdit ? $task->title : '') }}"
                    placeholder="e.g., Update user profile endpoint"
                    required>
                @error('title')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>

            {{-- Priority and Weight --}}
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="priority" class="hl-label">Priority <span class="text-zinc-400 dark:text-zinc-500 font-normal">(optional)</span></label>
                    <select class="hl-select !py-1.5 !text-[13px] @error('priority') !border-red-500 @enderror" id="priority" name="priority">
                        <option value="">— none</option>
                        <option value="high"   {{ old('priority', $isEdit ? $task->priority : '') === 'high'   ? 'selected' : '' }}>↑ High</option>
                        <option value="medium" {{ old('priority', $isEdit ? $task->priority : '') === 'medium' ? 'selected' : '' }}>~ Medium</option>
                        <option value="low"    {{ old('priority', $isEdit ? $task->priority : '') === 'low'    ? 'selected' : '' }}>↓ Low</option>
                    </select>
                    @error('priority') <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="weight" class="hl-label">Weight <span class="text-zinc-400 dark:text-zinc-500 font-normal">(optional)</span></label>
                    <select class="hl-select !py-1.5 !text-[13px] @error('weight') !border-red-500 @enderror" id="weight" name="weight">
                        <option value="">— none</option>
                        <option value="xs" {{ old('weight', $isEdit ? $task->weight : '') === 'xs' ? 'selected' : '' }}>XS – trivial</option>
                        <option value="s"  {{ old('weight', $isEdit ? $task->weight : '') === 's'  ? 'selected' : '' }}>S – small</option>
                        <option value="m"  {{ old('weight', $isEdit ? $task->weight : '') === 'm'  ? 'selected' : '' }}>M – medium</option>
                        <option value="l"  {{ old('weight', $isEdit ? $task->weight : '') === 'l'  ? 'selected' : '' }}>L – large</option>
                        <option value="xl" {{ old('weight', $isEdit ? $task->weight : '') === 'xl' ? 'selected' : '' }}>XL – heavy</option>
                    </select>
                    @error('weight') <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Description --}}
            <div>
                <label for="{{ $descriptionInputId }}" class="hl-label">Description</label>
                <input
                    id="{{ $descriptionInputId }}"
                    type="hidden"
                    name="description"
                    value="{{ old('description', $isEdit ? $task->description : '') }}">
                <trix-editor
                    input="{{ $descriptionInputId }}"
                    class="@error('description') is-invalid @enderror"
                    style="min-height: 120px;"></trix-editor>
                @error('description')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>

            {{-- Color picker --}}
            <div>
                @include('partials.task-color-picker', [
                    'colorValue' => $isEdit ? ($task->color ?? '') : '',
                    'pickerId' => 'board-task-color',
                ])
            </div>

            {{-- Dates --}}
            <div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @if(!Auth::user()->isClient())
                    <div>
                        <label for="start_date" class="hl-label">Start Date</label>
                        <input
                            type="date"
                            class="hl-input @error('start_date') !border-red-500 @enderror"
                            id="start_date"
                            name="start_date"
                            value="{{ old('start_date', $isEdit && $task->start_date ? $task->start_date->format('Y-m-d') : ($currentPhase?->start_date?->format('Y-m-d') ?? '')) }}">
                        @error('start_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                    <div>
                        <label for="due_date" class="hl-label">Due Date</label>
                        <input
                            type="date"
                            class="hl-input @error('due_date') !border-red-500 @enderror"
                            id="due_date"
                            name="due_date"
                            value="{{ old('due_date', $isEdit && $task->due_date ? $task->due_date->format('Y-m-d') : ($currentPhase?->end_date?->format('Y-m-d') ?? '')) }}">
                        @error('due_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if(!$isEdit || (!$task->start_date && !$task->due_date))
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">
                        If no dates are set, this task will inherit the phase's date range.
                    </p>
                @endif
            </div>

            {{-- Status and Column --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label for="status" class="hl-label">Status</label>
                    <select
                        class="hl-select @error('status') !border-red-500 @enderror"
                        id="status"
                        name="status"
                        required>
                        <option value="planned" {{ old('status', $isEdit ? $task->status : $defaultStatus) === 'planned' ? 'selected' : '' }}>Planned</option>
                        <option value="active" {{ old('status', $isEdit ? $task->status : $defaultStatus) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="awaiting_feedback" {{ old('status', $isEdit ? $task->status : $defaultStatus) === 'awaiting_feedback' ? 'selected' : '' }}>Awaiting Feedback</option>
                        <option value="completed" {{ old('status', $isEdit ? $task->status : $defaultStatus) === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                    @error('status')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                @if($isEdit)
                    <div>
                        <label for="column_id_select" class="hl-label">Column</label>
                        <select
                            class="hl-select @error('column_id') !border-red-500 @enderror"
                            id="column_id_select"
                            name="column_id"
                            required>
                            @foreach($columns as $col)
                                <option value="{{ $col->id }}" {{ $task->column_id == $col->id ? 'selected' : '' }}>
                                    {{ $col->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('column_id')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            {{-- Assignment & Dependencies (hidden for clients) --}}
            @if(!Auth::user()->isClient())
            <div>
                <label class="hl-label">Assign To</label>

                {{-- Assigned users as pills --}}
                @php
                    $selectedUserIds = old('assignees', $isEdit ? $task->users->pluck('id')->toArray() : []);
                    $selectedUsers = $users->whereIn('id', $selectedUserIds);
                @endphp

                @if($selectedUsers->isNotEmpty())
                    <div class="mb-2 flex flex-wrap gap-1.5" id="assignedUserPills">
                        @foreach($selectedUsers as $user)
                            <span class="hl-badge hl-badge-zinc">
                                {{ $user->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @include('partials.user-picker', [
                    'users' => $users,
                    'selectedUserIds' => $selectedUserIds,
                    'inputName' => 'assignees[]'
                ])
                @if($users->contains('id', Auth::id()))
                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm mt-2"
                        onclick="const cb = this.closest('form').querySelector('input[name^=assignees][value=\'{{ Auth::id() }}\']'); cb.checked = true; cb.dispatchEvent(new Event('change', { bubbles: true }));">
                        Assign to me
                    </button>
                @endif
                @error('assignees')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>

            {{-- Dependencies --}}
            <div>
                <label class="hl-label">Prerequisites
                @if(!empty($dependencyIds))
                    ⚠️
                @endif
                </label>

                @php
                    $selectedDependencyIds = array_map(
                        'intval',
                        old('dependencies', $dependencyIds) ?? []
                    );
                @endphp

                @include('partials.task-dependency-picker', [
                    'tasks' => $dependencyTasks,
                    'projects' => $dependencyProjects,
                    'selectedTaskIds' => $selectedDependencyIds,
                    'defaultProjectId' => $project->id,
                    'inputName' => 'dependencies[]',
                ])

                @error('dependencies')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror

                @error('dependencies.*')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>
            @endif

            {{-- Task Metadata (only for edit mode) --}}
            @if($isEdit)
                <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-950/60 p-3.5">
                    <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2.5 mt-0">Task Metadata</h6>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        @if($task->creator)
                            <div>
                                <div class="text-zinc-400 dark:text-zinc-500">Created By</div>
                                <div class="text-zinc-700 dark:text-zinc-200 font-medium mt-0.5">{{ $task->creator->name }}</div>
                            </div>
                        @endif
                        @if($task->updater)
                            <div>
                                <div class="text-zinc-400 dark:text-zinc-500">Last Updated By</div>
                                <div class="text-zinc-700 dark:text-zinc-200 font-medium mt-0.5">{{ $task->updater->name }}</div>
                            </div>
                        @endif
                        @if($task->completed_at)
                            <div>
                                <div class="text-zinc-400 dark:text-zinc-500">Completed</div>
                                <div class="text-zinc-700 dark:text-zinc-200 font-medium tabular-nums mt-0.5">{{ $task->completed_at->format('M j, Y g:i A') }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        @if($isEdit)
            </div>

            {{-- Discussion Tab --}}
            <div class="tab-pane fade {{ ($activeTab ?? 'details') === 'discussion' ? 'show active' : '' }}"
                 id="discussion"
                 role="tabpanel"
                 aria-labelledby="discussion-tab">

                {{-- Comment form --}}
                <div class="border-b border-zinc-200 dark:border-zinc-800 pb-4 mb-4">
                    <div id="commentFormContainer" class="space-y-2">
                        <div>
                            <textarea
                                id="commentBody"
                                name="body"
                                class="hl-textarea"
                                rows="1"
                                placeholder="Add a comment... (Ctrl+Enter to submit)"
                                style="resize: none; min-height: 38px;"></textarea>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-zinc-400 dark:text-zinc-500">Press Ctrl+Enter to submit</span>
                            <button type="button"
                                    id="postCommentBtn"
                                    class="hl-btn hl-btn-primary hl-btn-sm"
                                    data-comment-url="{{ route('projects.board.tasks.comments.store', [$project, $task]) }}">
                                Post comment
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Comments list --}}
                <div class="space-y-4">
                    @forelse($task->comments as $comment)
                        <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-950/40 p-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="text-[13px] font-semibold text-zinc-900 dark:text-zinc-100">{{ $comment->user->name }}</strong>
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                @php
                                    $canDelete = auth()->id() === $comment->user_id || (auth()->user() && auth()->user()->isAdmin());
                                @endphp
                                @if($canDelete)
                                    <button type="button"
                                            class="hl-btn hl-btn-ghost hl-btn-sm !px-1.5 !py-0.5 !text-red-600 dark:!text-red-400"
                                            hx-delete="{{ route('projects.board.tasks.comments.destroy', [$project, $task, $comment]) }}"
                                            hx-target="#taskModalContent"
                                            hx-swap="innerHTML"
                                            hx-confirm="Are you sure you want to delete this comment?"
                                            title="Delete comment">
                                        ×
                                    </button>
                                @endif
                            </div>
                            <div class="text-sm text-zinc-700 dark:text-zinc-200 mt-1.5 leading-relaxed">{!! nl2br(e($comment->body)) !!}</div>
                        </div>
                    @empty
                        <div class="text-zinc-400 dark:text-zinc-500 text-center py-6 text-xs">
                            No comments yet. Start the discussion!
                        </div>
                    @endforelse

                    {{-- Activity Log Section --}}
                    @if($task->activities->isNotEmpty())
                        <div class="pt-4 border-t border-zinc-200 dark:border-zinc-800">
                            <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-3 mt-0">Activity</h6>
                            <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @foreach($task->activities as $activity)
                                    <div class="py-2 flex items-start justify-between gap-3">
                                        <span class="text-xs text-zinc-600 dark:text-zinc-400">
                                            {{ $activity->getSummary() }}
                                        </span>
                                        <span class="text-xs text-zinc-400 dark:text-zinc-500 whitespace-nowrap shrink-0 tabular-nums">{{ $activity->created_at->diffForHumans() }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Attachments Tab --}}
            <div class="tab-pane fade {{ ($activeTab ?? 'details') === 'attachments' ? 'show active' : '' }}"
                 id="attachments"
                 role="tabpanel"
                 aria-labelledby="attachments-tab">

                {{-- Upload form --}}
                <div class="border-b border-zinc-200 dark:border-zinc-800 pb-4 mb-4">
                    <div id="attachmentUploadStatus" class="hl-flash hl-flash-success mb-3" role="alert" style="display: none;">
                        <span id="attachmentUploadMessage" class="hl-flash-body"></span>
                        <button type="button" class="hl-flash-dismiss" onclick="document.getElementById('attachmentUploadStatus').style.display='none'" aria-label="Dismiss">×</button>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2 sm:items-end">
                        <div class="flex-1 min-w-0">
                            <label for="attachment_file" class="hl-label !text-xs !mb-1">Upload File</label>
                            <input type="file"
                                   class="hl-input !py-1.5 !text-xs"
                                   id="attachment_file"
                                   accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.txt,.csv,.xlsx,.xls"
                                   data-upload-url="{{ route('projects.board.tasks.attachments.upload', [$project, $task]) }}">
                            <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-1 mb-0">Max 10MB. Images, PDFs, documents, and spreadsheets.</p>
                        </div>
                        <button type="button" class="hl-btn hl-btn-primary hl-btn-sm shrink-0" onclick="uploadAttachment()">Upload</button>
                    </div>
                </div>

                {{-- Attachments list --}}
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80" id="attachmentsList">
                    @forelse($task->attachments as $attachment)
                        <div class="py-3 first:pt-0" data-attachment-id="{{ $attachment->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                        <a href="{{ route('projects.board.tasks.attachments.download', [$project, $task, $attachment]) }}"
                                           class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline truncate">
                                            {{ $attachment->original_name }}
                                        </a>
                                        <span class="hl-badge hl-badge-zinc !text-[11px] tabular-nums">
                                            {{ number_format($attachment->size / 1024, 1) }} KB
                                        </span>
                                    </div>
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">
                                        Uploaded by {{ $attachment->user->name }} • {{ $attachment->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                @if($attachment->user_id === auth()->id() || auth()->user()->isAdmin())
                                    <button type="button"
                                            class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 shrink-0"
                                            onclick="deleteAttachment('{{ route('projects.board.tasks.attachments.destroy', [$project, $task, $attachment]) }}', {{ $attachment->id }})"
                                            title="Delete attachment">
                                        Delete
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-zinc-400 dark:text-zinc-500 text-center py-6 text-xs" id="noAttachmentsMessage">
                            No attachments yet. Upload a file to get started.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
        @else
        </div>
        @endif
    </div>

    {{-- Pinned bottom action bar --}}
    <div class="shrink-0 bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 px-5 py-3">
        <div class="flex items-center justify-between w-full">
            <button type="button" class="hl-btn hl-btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="hl-btn hl-btn-primary">
                {{ $isEdit ? 'Save Task' : 'Create Task' }}
            </button>
        </div>
    </div>
</form>

<script>
// Show status message for attachments
function showAttachmentStatus(message, isError = false) {
    const statusDiv = document.getElementById('attachmentUploadStatus');
    const messageSpan = document.getElementById('attachmentUploadMessage');

    statusDiv.className = 'hl-flash mb-3 ' + (isError ? 'hl-flash-error' : 'hl-flash-success');
    messageSpan.textContent = message;
    statusDiv.style.display = 'flex';

    // Auto-hide success messages after 3 seconds
    if (!isError) {
        setTimeout(() => {
            statusDiv.style.display = 'none';
        }, 3000);
    }
}

// Handle attachment upload without closing modal
function uploadAttachment() {
    const fileInput = document.getElementById('attachment_file');
    const file = fileInput.files[0];

    if (!file) {
        showAttachmentStatus('Please select a file to upload.', true);
        return;
    }

    // Check file size (10MB max)
    if (file.size > 10 * 1024 * 1024) {
        showAttachmentStatus('File size must be less than 10MB.', true);
        return;
    }

    const formData = new FormData();
    formData.append('file', file);
    formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

    const uploadUrl = fileInput.getAttribute('data-upload-url');
    const uploadBtn = event.target;
    uploadBtn.disabled = true;
    uploadBtn.textContent = 'Uploading...';

    fetch(uploadUrl, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(data => {
                throw new Error(data.message || 'Upload failed');
            });
        }
        return response.json();
    })
    .then(data => {
        showAttachmentStatus('File uploaded successfully!');
        fileInput.value = ''; // Clear the file input

        // Add the new attachment to the list
        const attachmentsList = document.getElementById('attachmentsList');
        const noMessage = document.getElementById('noAttachmentsMessage');
        if (noMessage) {
            noMessage.remove();
        }

        // Insert new attachment at the top
        const newItem = document.createElement('div');
        newItem.className = 'py-3 first:pt-0';
        newItem.setAttribute('data-attachment-id', data.id);
        newItem.innerHTML = `
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap mb-0.5">
                        <a href="${data.download_url}" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline truncate">
                            ${data.original_name}
                        </a>
                        <span class="hl-badge hl-badge-zinc !text-[11px] tabular-nums">
                            ${(data.size / 1024).toFixed(1)} KB
                        </span>
                    </div>
                    <span class="text-xs text-zinc-400 dark:text-zinc-500">
                        Uploaded by ${data.user_name} • just now
                    </span>
                </div>
                <button type="button"
                        class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 shrink-0"
                        onclick="deleteAttachment('${data.delete_url}', ${data.id})"
                        title="Delete attachment">
                    Delete
                </button>
            </div>
        `;
        attachmentsList.insertBefore(newItem, attachmentsList.firstChild);
    })
    .catch(error => {
        console.error('Upload error:', error);
        showAttachmentStatus(error.message || 'Failed to upload file.', true);
    })
    .finally(() => {
        uploadBtn.disabled = false;
        uploadBtn.textContent = 'Upload';
    });
}

// Handle attachment delete without closing modal
function deleteAttachment(deleteUrl, attachmentId) {
    if (!confirm('Are you sure you want to delete this attachment?')) {
        return;
    }

    const formData = new FormData();
    formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
    formData.append('_method', 'DELETE');

    fetch(deleteUrl, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            return response.json().then(data => {
                throw new Error(data.message || 'Delete failed');
            });
        }
        return response.json();
    })
    .then(data => {
        showAttachmentStatus('Attachment deleted successfully!');

        // Remove the attachment from the list
        const attachmentItem = document.querySelector(`[data-attachment-id="${attachmentId}"]`);
        if (attachmentItem) {
            attachmentItem.remove();
        }

        // Show "no attachments" message if list is empty
        const attachmentsList = document.getElementById('attachmentsList');
        if (attachmentsList.children.length === 0) {
            attachmentsList.innerHTML = '<div class="text-zinc-400 dark:text-zinc-500 text-center py-6 text-xs" id="noAttachmentsMessage">No attachments yet. Upload a file to get started.</div>';
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        showAttachmentStatus(error.message || 'Failed to delete attachment.', true);
    });
}

// Phase selector date range display
(function() {
    const phaseSelect = document.getElementById('phase_id');
    const dateRangeDiv = document.getElementById('phaseDateRange');
    const startDateInput = document.getElementById('start_date');
    const dueDateInput = document.getElementById('due_date');

    if (phaseSelect) {
        phaseSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const startDate = selectedOption.getAttribute('data-start');
            const endDate = selectedOption.getAttribute('data-end');
            const startDateValue = selectedOption.getAttribute('data-start-value');
            const endDateValue = selectedOption.getAttribute('data-end-value');

            if (startDateInput && !startDateInput.value && startDateValue) {
                startDateInput.value = startDateValue;
            }
            if (dueDateInput && !dueDateInput.value && endDateValue) {
                dueDateInput.value = endDateValue;
            }

            if (!dateRangeDiv) return;
            if (startDate && endDate) {
                dateRangeDiv.textContent = startDate + ' – ' + endDate;
                dateRangeDiv.style.display = 'block';
            } else if (startDate) {
                dateRangeDiv.textContent = 'Starts ' + startDate;
                dateRangeDiv.style.display = 'block';
            } else if (endDate) {
                dateRangeDiv.textContent = 'Due ' + endDate;
                dateRangeDiv.style.display = 'block';
            } else {
                dateRangeDiv.style.display = 'none';
            }
        });
    }
})();

// Keyboard shortcuts
(function() {
    const form = document.getElementById('taskForm');
    if (!form) return;

    // Cmd/Ctrl + Enter to submit
    form.addEventListener('keydown', function(e) {
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            e.preventDefault();
            form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        }
    });
})();

// Update assigned user pills when checkboxes change
(function() {
    const form = document.getElementById('taskForm');
    if (!form) return;

    // Use event delegation to avoid duplicate event listeners
    form.addEventListener('change', function(e) {
        if (e.target.matches('input[name="assignees[]"]')) {
            updatePills();
        }
    });

    function updatePills() {
        const checkboxes = form.querySelectorAll('input[name="assignees[]"]');
        const checkedBoxes = Array.from(checkboxes).filter(cb => cb.checked);
        let pillsContainer = document.getElementById('assignedUserPills');

        if (checkedBoxes.length === 0) {
            if (pillsContainer) pillsContainer.style.display = 'none';
            return;
        }

        if (!pillsContainer) {
            // Create pills container if it doesn't exist
            const label = form.querySelector('label:has(+ #assignedUserPills), label:has(+ .user-picker)');
            if (!label) return;

            const newContainer = document.createElement('div');
            newContainer.id = 'assignedUserPills';
            newContainer.className = 'mb-2 flex flex-wrap gap-1.5';
            label.parentNode.insertBefore(newContainer, label.nextSibling);
            pillsContainer = newContainer;
        }

        pillsContainer.innerHTML = '';
        pillsContainer.style.display = 'flex';

        checkedBoxes.forEach(checkbox => {
            const label = form.querySelector(`label[for="${checkbox.id}"]`);
            if (!label) return;

            const pill = document.createElement('span');
            pill.className = 'hl-badge hl-badge-zinc inline-flex items-center gap-1';

            // Add user name text
            const textNode = document.createTextNode(label.textContent.trim());
            pill.appendChild(textNode);

            // Add remove icon (only this is clickable)
            const removeIcon = document.createElement('span');
            removeIcon.textContent = '×';
            removeIcon.style.fontSize = '1.05em';
            removeIcon.style.fontWeight = '600';
            removeIcon.style.opacity = '0.65';
            removeIcon.style.marginLeft = '0.15rem';
            removeIcon.style.cursor = 'pointer';
            removeIcon.title = 'Remove assignment';

            // Add click handler to the remove icon only
            removeIcon.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent event bubbling
                checkbox.checked = false;
                // Remove this pill directly
                pill.remove();
                // Update the pills display (hide container if no pills left)
                const pillsContainer = document.getElementById('assignedUserPills');
                if (pillsContainer && pillsContainer.children.length === 0) {
                    pillsContainer.style.display = 'none';
                }
            });

            pill.appendChild(removeIcon);
            pillsContainer.appendChild(pill);
        });
    }

    // Initialize pills on page load
    updatePills();
})();

// Comment form handling
(function() {
    const commentBtn = document.getElementById('postCommentBtn');
    const textarea = document.getElementById('commentBody');

    if (!commentBtn || !textarea) return;

    // Expand textarea on focus
    textarea.addEventListener('focus', function() {
        this.rows = 3;
    });

    // Auto-resize textarea
    textarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = this.scrollHeight + 'px';
    });

    // Keyboard shortcuts
    textarea.addEventListener('keydown', function(e) {
        // Cmd/Ctrl + Enter to submit
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            if (textarea.value.trim()) {
                commentBtn.click();
            }
        }
        // Esc to blur (don't close modal)
        else if (e.key === 'Escape') {
            e.preventDefault();
            this.blur();
        }
    });

    // Handle comment submission manually
    commentBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const body = textarea.value.trim();
        if (!body) return;

        const url = commentBtn.getAttribute('data-comment-url');

        htmx.ajax('POST', url, {
            target: '#taskModalContent',
            swap: 'innerHTML',
            values: { body: body }
        });
    });
})();

// Trix inline attachment handling
(function() {
    const trixEditor = document.querySelector('trix-editor[input="{{ $descriptionInputId }}"]');
    if (!trixEditor) {
        console.error('Trix editor not found');
        return;
    }

    @if(isset($task))
    const uploadUrl = '{{ route("projects.board.tasks.attachments.trix", [$project, $task]) }}';
    const mode = 'edit';
    @else
    const uploadUrl = '{{ route("projects.board.tasks.attachments.trix-temp", $project) }}';
    const mode = 'create';
    @endif

    console.log('Trix attachment handler initialized for ' + mode + ' mode. Upload URL:', uploadUrl);

    // Handle attachment addition
    trixEditor.addEventListener('trix-attachment-add', function(event) {
        const attachment = event.attachment;
        if (!attachment.file) return;

        console.log('Uploading file to:', uploadUrl);

        // Upload the file
        const formData = new FormData();
        formData.append('file', attachment.file);

        fetch(uploadUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Upload failed: ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            if (data.url && data.href) {
                attachment.setAttributes({
                    url: data.url,
                    href: data.href
                });
            } else {
                throw new Error('Invalid response from server');
            }
        })
        .catch(error => {
            console.error('Trix upload error:', error);
            attachment.remove();
            alert('Failed to upload file: ' + error.message);
        });
    });
})();

// Check for unsaved comments before task save
(function() {
    const taskForm = document.getElementById('taskForm');
    const commentTextarea = document.getElementById('commentBody');

    if (!taskForm || !commentTextarea) return;

    let confirmPending = false;
    let htmxEvent = null;

    // Intercept HTMX confirm event
    taskForm.addEventListener('htmx:confirm', function(e) {
        // If we're already handling confirmation, let it through
        if (confirmPending) {
            confirmPending = false;
            return;
        }

        // Check if there's unsaved comment text
        const commentText = commentTextarea.value.trim();
        if (commentText.length > 0) {
            // Prevent the default HTMX submission
            e.preventDefault();

            // Store the event so we can re-issue it after confirmation
            htmxEvent = e;

            // Show our custom confirmation modal
            const confirmModal = new bootstrap.Modal(document.getElementById('unsavedCommentModal'));
            confirmModal.show();
        }
    });

    // Handle confirmation modal buttons
    document.getElementById('confirmSaveWithoutComment')?.addEventListener('click', function() {
        confirmPending = true;

        // Hide the modal
        const confirmModal = bootstrap.Modal.getInstance(document.getElementById('unsavedCommentModal'));
        confirmModal.hide();

        // Re-trigger the form submission
        if (htmxEvent) {
            // Issue the request that was prevented
            htmxEvent.detail.issueRequest(true);
            htmxEvent = null;
        }
    });

    // Cancel button just closes modal (no action needed)
})();
</script>

{{-- Confirmation modal for unsaved comments --}}
<div class="modal fade" id="unsavedCommentModal" tabindex="-1" aria-labelledby="unsavedCommentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="unsavedCommentModalLabel">Unsaved Comment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-sm text-zinc-700 dark:text-zinc-300 space-y-2">
                <p class="m-0">You have an unsaved comment in the Discussion tab.</p>
                <p class="m-0 text-zinc-500 dark:text-zinc-400">Do you want to save the task without posting your comment? Your comment will be lost.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="hl-btn hl-btn-primary hl-btn-sm" id="confirmSaveWithoutComment">Save Without Comment</button>
            </div>
        </div>
    </div>
</div>

@if($isGlobalModal)
<script>
    // Update modal title for global modal
    document.addEventListener('DOMContentLoaded', function() {
        const modalTitle = document.getElementById('taskCreationModalLabel');
        if (modalTitle) {
            @if(isset($task))
            modalTitle.textContent = 'Edit Task in {{ addslashes($project->name) }}';
            @else
            modalTitle.textContent = 'Create Task in {{ addslashes($project->name) }}';
            @endif
        }
    });
</script>
@endif
