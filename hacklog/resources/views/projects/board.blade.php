@extends('layouts.app')

@section('title', $project->name . ' - Board')

@section('content')
@include('projects.partials.project-header')
@include('projects.partials.project-nav', ['currentView' => 'board'])

{{-- Page Actions / Filter Bar --}}
<div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div class="flex flex-wrap items-center gap-2">
        {{-- Phase filter --}}
        <div class="dropdown">
            @php
                $filteredPhase = request('phase') ? $phases->firstWhere('id', request('phase')) : null;
            @endphp
            <button class="hl-btn hl-btn-sm dropdown-toggle {{ $filteredPhase ? 'hl-btn-primary' : 'hl-btn-secondary' }}" type="button" data-bs-toggle="dropdown" aria-label="Filter by Phase">
                @if($filteredPhase)
                    {{ $filteredPhase->name }}
                @else
                    All Phases
                @endif
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item {{ !request('phase') ? 'active' : '' }}" href="{{ route('projects.board', $project) }}">All Phases</a></li>
                <li><hr class="dropdown-divider"></li>
                @foreach($phases as $phase)
                    <li>
                        <a class="dropdown-item {{ request('phase') == $phase->id ? 'active' : '' }}"
                           href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}">
                            {{ $phase->name }}
                        </a>
                    </li>
                @endforeach
                <li><hr class="dropdown-divider"></li>
                <li>
                    <button class="dropdown-item" type="button"
                            hx-get="{{ route('projects.phases.create', $project) }}"
                            hx-target="#phaseCreateModalContent"
                            hx-swap="innerHTML"
                            onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('phaseCreateModal')).show()">
                        + Add a Phase
                    </button>
                </li>
            </ul>
        </div>

        {{-- Assignee filter --}}
        <div class="dropdown">
            @php
                $assigned = request('assigned');
                $assignedLabel = 'All Assignments';
                if ($assigned === 'me') {
                    $assignedLabel = 'Assigned to Me';
                } elseif ($assigned === 'none') {
                    $assignedLabel = 'Unassigned';
                } elseif ($assigned && is_numeric($assigned)) {
                    $assignedUser = \App\Models\User::find($assigned);
                    if ($assignedUser) {
                        $assignedLabel = 'Assigned to ' . $assignedUser->name;
                    }
                }
            @endphp
            <button class="hl-btn hl-btn-sm dropdown-toggle {{ $assigned ? 'hl-btn-primary' : 'hl-btn-secondary' }}" type="button" data-bs-toggle="dropdown" aria-label="Filter by assignee">
                {{ $assignedLabel }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item {{ !request('assigned') ? 'active' : '' }}"
                       href="{{ request()->fullUrlWithQuery(['assigned' => null]) }}">All Tasks</a></li>
                <li><a class="dropdown-item {{ request('assigned') === 'me' ? 'active' : '' }}"
                       href="{{ request()->fullUrlWithQuery(['assigned' => 'me']) }}">Assigned to Me</a></li>
                <li><a class="dropdown-item {{ request('assigned') === 'none' ? 'active' : '' }}"
                       href="{{ request()->fullUrlWithQuery(['assigned' => 'none']) }}">Unassigned</a></li>
                <li><hr class="dropdown-divider"></li>
                @foreach($usersWithTasks as $user)
                    <li>
                        <a class="dropdown-item {{ request('assigned') == $user->id ? 'active' : '' }}"
                           href="{{ request()->fullUrlWithQuery(['assigned' => $user->id]) }}">
                            {{ $user->name }} ({{ $user->tasks_count }})
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Priority filter --}}
        <div class="dropdown">
            <button class="hl-btn hl-btn-sm dropdown-toggle {{ request('priority') ? 'hl-btn-primary active' : 'hl-btn-secondary' }}" type="button" data-bs-toggle="dropdown" aria-label="Filter by priority">
                @if(request('priority') === 'high') ↑ High
                @elseif(request('priority') === 'medium') ~ Medium
                @elseif(request('priority') === 'low') ↓ Low
                @else Priority
                @endif
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item {{ !request('priority') ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['priority' => null]) }}">All Priorities</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item {{ request('priority') === 'high'   ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['priority' => 'high']) }}">↑ High</a></li>
                <li><a class="dropdown-item {{ request('priority') === 'medium' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['priority' => 'medium']) }}">~ Medium</a></li>
                <li><a class="dropdown-item {{ request('priority') === 'low'    ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['priority' => 'low']) }}">↓ Low</a></li>
            </ul>
        </div>

        {{-- Weight filter --}}
        <div class="dropdown">
            <button class="hl-btn hl-btn-sm dropdown-toggle {{ request('weight') ? 'hl-btn-primary active' : 'hl-btn-secondary' }}" type="button" data-bs-toggle="dropdown" aria-label="Filter by weight">
                {{ request('weight') ? strtoupper(request('weight')) : 'Weight' }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item {{ !request('weight') ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['weight' => null]) }}">All Weights</a></li>
                <li><hr class="dropdown-divider"></li>
                @foreach(['xs' => 'XS – trivial', 's' => 'S – small', 'm' => 'M – medium', 'l' => 'L – large', 'xl' => 'XL – heavy'] as $val => $label)
                    <li><a class="dropdown-item {{ request('weight') === $val ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['weight' => $val]) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>

        @if(!auth()->user()->isClient() && $assignableUsers->isNotEmpty())
            <button type="button" class="hl-btn hl-btn-primary hl-btn-sm" id="board-assign-open" data-bs-toggle="modal" data-bs-target="#boardAssignModal" hidden>
                Add assignees
            </button>
        @endif
    </div>
</div>

{{-- Phase Synopsis --}}
@if($phaseSynopsis)
    @php
        $completionPercentage = $phaseSynopsis->tasks_count > 0
            ? round(($phaseSynopsis->completed_tasks_count / $phaseSynopsis->tasks_count) * 100)
            : 0;
    @endphp
    <div class="hl-card mb-4">
        <div class="hl-card-body flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h5 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">{{ $phaseSynopsis->name }}</h5>
                <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 tabular-nums">
                    @if($phaseSynopsis->start_date && $phaseSynopsis->end_date)
                        {{ $phaseSynopsis->start_date->format('M j, Y') }} – {{ $phaseSynopsis->end_date->format('M j, Y') }}
                    @elseif($phaseSynopsis->start_date)
                        Starts: {{ $phaseSynopsis->start_date->format('M j, Y') }}
                    @elseif($phaseSynopsis->end_date)
                        Ends: {{ $phaseSynopsis->end_date->format('M j, Y') }}
                    @else
                        No dates set
                    @endif
                </div>
            </div>
            <div class="md:w-64 shrink-0">
                <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400 mb-1.5 tabular-nums">
                    <span>{{ $phaseSynopsis->completed_tasks_count }} of {{ $phaseSynopsis->tasks_count }} tasks completed</span>
                    <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $completionPercentage }}%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-zinc-200 dark:bg-zinc-800 overflow-hidden" role="progressbar" aria-valuenow="{{ $completionPercentage }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full transition-all {{ $completionPercentage == 100 ? 'bg-emerald-500' : ($completionPercentage > 50 ? 'bg-indigo-500' : 'bg-amber-500') }}"
                         style="width: {{ $completionPercentage }}%"></div>
                </div>
            </div>
        </div>
    </div>
@endif

@if($columns->isEmpty())
    <div class="hl-card p-8 text-center">
        <h5 class="text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0">This project has no columns yet.</h5>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1.5 mb-4">Get started quickly with a standard kanban workflow or create custom columns.</p>
        <div class="flex flex-wrap justify-center gap-2">
            <form method="POST" action="{{ route('projects.board.create-default-columns', $project) }}" class="inline">
                @csrf
                <button type="submit" class="hl-btn hl-btn-primary">Use default columns</button>
            </form>
            <a href="{{ route('projects.columns.create', $project) }}" class="hl-btn hl-btn-secondary">Create custom column</a>
        </div>
        <div class="mt-3 text-xs text-zinc-400 dark:text-zinc-500">
            Default columns: Backlog → In Progress → On hold → Ready for Testing → Completed
        </div>
    </div>
@else
    <span id="board-selection-count" class="visually-hidden" role="status" aria-live="polite"></span>
    <div id="board-move-error" class="hl-flash hl-flash-error" role="alert" hidden></div>
    <div class="board-container" id="board-container">
        @foreach($columns as $column)
            <div class="board-column-wrapper">
                @include('projects.partials.board-column', [
                    'project' => $project,
                    'column' => $column,
                    'columnTasks' => $tasks->get($column->id, collect()),
                    'allColumns' => $columns,
                    'isProjectBoard' => true,
                    'filterPhaseId' => request('phase')
                ])
            </div>
        @endforeach
    </div>
@endif

{{-- Task Creation/Edit Modal --}}
<div class="modal fade" id="taskModal" tabindex="-1" aria-labelledby="taskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;">
            <div class="modal-header py-2.5" style="flex-shrink: 0;">
                <div class="flex flex-col min-w-0">
                    <div class="flex items-baseline gap-2">
                        <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="taskModalLabel">Task</h5>
                        <div id="taskModalIdentifier" style="display: none;"></div>
                    </div>
                    <div id="taskModalProject" style="display: none;"></div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div id="taskModalActions" style="display: none;"></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body !p-0 flex-1 min-h-0 flex flex-col overflow-hidden" id="taskModalContent">
                {{-- Content loaded via HTMX --}}
                <div class="text-center py-8" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                    <div class="spinner-border text-indigo-600 dark:text-indigo-400" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if(!auth()->user()->isClient() && $assignableUsers->isNotEmpty())
<div class="modal fade" id="boardAssignModal" tabindex="-1" aria-labelledby="boardAssignModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="boardAssignModalLabel">Add assignees</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-3">Selected people are added to every selected task. Existing assignees are kept.</p>
                @include('partials.user-picker', [
                    'users' => $assignableUsers,
                    'selectedUserIds' => [],
                    'inputName' => 'bulk_assignees[]'
                ])
            </div>
            <div class="modal-footer">
                <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="hl-btn hl-btn-primary hl-btn-sm" id="board-assign-submit">Add to selected</button>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Task Details Modal --}}
<div class="modal fade" id="taskDetailsModal" tabindex="-1" aria-labelledby="taskDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="taskDetailsModalLabel">Task Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body !p-0 flex-1 min-h-0 flex flex-col overflow-hidden" id="taskDetailsModalContent">
                {{-- Content loaded via HTMX --}}
                <div class="text-center py-8" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                    <div class="spinner-border text-indigo-600 dark:text-indigo-400" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Phase Information Modal --}}
@if(request('phase') && isset($filteredPhase))
<div class="modal fade" id="phaseInfoModal" tabindex="-1" aria-labelledby="phaseInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0" id="phaseInfoModalLabel">{{ $filteredPhase->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body space-y-4">
                <div>
                    <span class="hl-badge
                        @if($filteredPhase->status === 'planned') hl-badge-zinc
                        @elseif($filteredPhase->status === 'active') hl-badge-emerald
                        @else hl-badge-indigo
                        @endif">
                        {{ ucfirst($filteredPhase->status) }}
                    </span>
                </div>

                @if($filteredPhase->description)
                    <div class="hl-card overflow-hidden">
                        <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60 !py-2">
                            <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Description</h6>
                        </div>
                        <div class="hl-card-body">
                            <div class="trix-content text-sm text-zinc-700 dark:text-zinc-200">
                                {!! $filteredPhase->description !!}
                            </div>
                        </div>
                    </div>
                @endif

                <div class="hl-card overflow-hidden">
                    <div class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60 !py-2">
                        <h6 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Details</h6>
                    </div>
                    <div class="hl-card-body">
                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-2 text-sm m-0">
                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Project</dt>
                            <dd class="sm:col-span-2 m-0">
                                <a href="{{ route('projects.show', $project) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $project->name }}</a>
                            </dd>

                            @if($filteredPhase->start_date)
                                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Start Date</dt>
                                <dd class="sm:col-span-2 tabular-nums m-0">{{ $filteredPhase->start_date->format('F j, Y') }}</dd>
                            @endif

                            @if($filteredPhase->end_date)
                                <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">End Date</dt>
                                <dd class="sm:col-span-2 tabular-nums m-0">{{ $filteredPhase->end_date->format('F j, Y') }}</dd>
                            @endif

                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Created</dt>
                            <dd class="sm:col-span-2 tabular-nums m-0">{{ $filteredPhase->created_at->format('F j, Y \a\t g:i A') }}</dd>

                            <dt class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Last Updated</dt>
                            <dd class="sm:col-span-2 tabular-nums m-0">{{ $filteredPhase->updated_at->format('F j, Y \a\t g:i A') }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="{{ route('projects.phases.edit', [$project, $filteredPhase]) }}" class="hl-btn hl-btn-primary hl-btn-sm">Edit Phase</a>
                <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Auto-open task modal if task parameter is present in URL --}}
{{-- This enables deep linking from Dashboard or other views --}}
@if(request()->has('task'))
    @php
        // Tasks belong to columns, so we need to find the task through the project's columns
        $targetTask = \App\Models\Task::whereHas('column', function($query) use ($project) {
            $query->where('project_id', $project->id);
        })->find(request()->get('task'));
    @endphp

    @if($targetTask)
        {{-- Hidden trigger that loads and opens the task modal on page load --}}
        <div
            hx-get="{{ route('projects.board.tasks.edit', [$project, $targetTask]) }}"
            hx-target="#taskModalContent"
            data-task-modal-load
            hx-sync="#taskModal:replace"
            hx-trigger="load"
            hx-on::after-request="
                const modal = new bootstrap.Modal(document.getElementById('taskModal'));
                modal.show();
                const url = new URL(window.location);
                url.searchParams.delete('task');
                window.history.replaceState({}, '', url);
            "
            style="display: none;">
        </div>
    @endif
@endif

@include('projects.partials.task-modal-loading-script')

<script>
// Board filter state captured at page render time.
// Using PHP-rendered values avoids losing filters when hx-push-url changes the
// browser URL (e.g. when a task title is clicked to open the detail modal).
const boardFilterPhase    = '{{ request('phase') }}';
const boardFilterAssigned = '{{ request('assigned') }}';

// Restore the board URL (with filters) whenever the task modal closes, undoing
// any URL change caused by hx-push-url on task title links.
(function () {
    const boardBaseUrl = '{{ route('projects.board', $project) }}';
    const filterParts  = [];
    if (boardFilterPhase)    filterParts.push('phase='    + encodeURIComponent(boardFilterPhase));
    if (boardFilterAssigned) filterParts.push('assigned=' + encodeURIComponent(boardFilterAssigned));
    @if(request('priority'))
    filterParts.push('priority=' + encodeURIComponent('{{ request('priority') }}'));
    @endif
    @if(request('weight'))
    filterParts.push('weight=' + encodeURIComponent('{{ request('weight') }}'));
    @endif
    const boardUrl = boardBaseUrl + (filterParts.length ? '?' + filterParts.join('&') : '');

    document.getElementById('taskModal').addEventListener('hidden.bs.modal', function () {
        history.replaceState(null, '', boardUrl);
    });
})();

// Add current filter parameters and CSRF token to HTMX requests
document.body.addEventListener('htmx:configRequest', function(evt) {
    // Use the PHP-rendered filter variables instead of window.location.search so
    // that filters are preserved even when the URL has changed (e.g. after opening
    // a task detail modal which pushes its own URL via hx-push-url).
    if (boardFilterPhase) {
        evt.detail.parameters['phase'] = boardFilterPhase;
    }

    if (boardFilterAssigned) {
        evt.detail.parameters['assigned'] = boardFilterAssigned;
    }

    // Add CSRF token to all HTMX requests
    const token = document.querySelector('meta[name="csrf-token"]');
    if (token) {
        evt.detail.headers['X-CSRF-TOKEN'] = token.getAttribute('content');
    }
});

// Auto-focus title input when task form loads in modal
document.body.addEventListener('htmx:afterSwap', function(evt) {
    // Check if we're swapping into the task modal
    if (evt.detail.target.id === 'taskModalContent') {
        // Wait for modal to be fully shown before focusing
        const modal = document.getElementById('taskModal');
        if (modal) {
            const handleShown = function() {
                const titleInput = document.getElementById('title');
                if (titleInput) {
                    titleInput.focus();
                }
                modal.removeEventListener('shown.bs.modal', handleShown);
            };
            modal.addEventListener('shown.bs.modal', handleShown);
        }
    }
});

// Esc key closes modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const taskModal = bootstrap.Modal.getInstance(document.getElementById('taskModal'));
        if (taskModal) {
            taskModal.hide();
        }
        const detailsModal = bootstrap.Modal.getInstance(document.getElementById('taskDetailsModal'));
        if (detailsModal) {
            detailsModal.hide();
        }
    }
});
</script>

<script>
function updateBoardColumnCount(column) {
    if (!column) return;
    const countEl = column.querySelector('.board-column-count');
    if (!countEl) return;
    const count = column.querySelectorAll('.task-card').length;
    countEl.textContent = String(count);
    countEl.setAttribute('aria-label', count + ' ' + (count === 1 ? 'task' : 'tasks'));
}

function updateBoardColumnCountById(columnId) {
    if (!columnId) return;
    updateBoardColumnCount(document.querySelector('.board-column[data-column-id="' + columnId + '"]'));
}

document.body.addEventListener('htmx:afterSwap', function(evt) {
    const target = evt.detail && evt.detail.target;
    if (!target || !target.id) return;
    if (target.id.indexOf('board-column-') === 0 && target.id.indexOf('-tasks') === target.id.length - 6) {
        updateBoardColumnCount(target.closest('.board-column'));
    }
});

// Drag & Drop functionality for task reordering and moving
(function() {
    let draggedTask = null;
    let placeholder = null;
    let draggedTasks = [];
    let saving = false;
    const board = document.getElementById('board-container');
    if (!board) return;
    const selectedIds = new Set();

    function syncSelection() {
        const cards = Array.from(board.querySelectorAll('.task-card'));
        const visibleIds = new Set(cards.map(card => card.dataset.taskId));
        selectedIds.forEach(id => { if (!visibleIds.has(id)) selectedIds.delete(id); });
        cards.forEach(card => card.classList.toggle('task-selected', selectedIds.has(card.dataset.taskId)));
        document.getElementById('board-selection-count').textContent = selectedIds.size ? `${selectedIds.size} selected` : '';
        const assignBtn = document.getElementById('board-assign-open');
        if (assignBtn) assignBtn.hidden = selectedIds.size === 0;
    }

    function clearSelection() {
        selectedIds.clear();
        syncSelection();
    }

    function applyCardAssignees(card, assignees) {
        const el = card.querySelector('.task-assignees');
        if (!el) return;
        const names = assignees.map(a => a.name).join(', ');
        el.dataset.assigneeIds = assignees.map(a => a.id).join(',');
        el.textContent = names;
        el.title = names || 'Unassigned';
        el.classList.toggle('hidden', names === '');
        if (names !== '' && el.parentElement) {
            el.parentElement.classList.remove('hidden');
        }
    }

    document.getElementById('board-assign-submit')?.addEventListener('click', function() {
        if (saving || selectedIds.size === 0) return;
        const modal = document.getElementById('boardAssignModal');
        const checked = Array.from(modal.querySelectorAll('input[name="bulk_assignees[]"]:checked'));
        const assigneeIds = checked.map(input => Number(input.value));
        if (assigneeIds.length === 0) return;

        const cards = Array.from(board.querySelectorAll('.task-card')).filter(c => selectedIds.has(c.dataset.taskId));
        const error = document.getElementById('board-move-error');
        error.hidden = true;
        saving = true;
        const submitBtn = document.getElementById('board-assign-submit');
        submitBtn.disabled = true;

        fetch(@json(route('projects.board.tasks.assignees-batch', $project)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                task_ids: cards.map(c => Number(c.dataset.taskId)),
                assignee_ids: assigneeIds
            })
        })
        .then(response => {
            if (!response.ok) throw new Error('Assign failed');
            return response.json();
        })
        .then(data => {
            if (!data.success) throw new Error('Assign failed');
            (data.tasks || []).forEach(task => {
                const card = board.querySelector(`.task-card[data-task-id="${task.id}"]`);
                if (card) applyCardAssignees(card, task.assignees || []);
            });
            checked.forEach(input => { input.checked = false; });
            const search = modal.querySelector('.user-picker-search');
            if (search) {
                search.value = '';
                search.dispatchEvent(new Event('input'));
            }
            bootstrap.Modal.getInstance(modal)?.hide();
        })
        .catch(() => {
            error.textContent = 'Could not add assignees to the selected tasks. Please reload the board before trying again.';
            error.hidden = false;
        })
        .finally(() => {
            saving = false;
            submitBtn.disabled = false;
        });
    });

    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        if (document.getElementById('boardAssignModal')?.classList.contains('show')) return;
        clearSelection();
    });
    document.body.addEventListener('htmx:afterSettle', syncSelection);
    // Capture before HTMX and Bootstrap handle task-title links.
    document.addEventListener('click', function(e) {
        const card = e.target.closest('#board-container .task-card');
        if (!card || !e.shiftKey || e.target.closest('select, input, button, textarea, label')) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        if (saving) return;
        const id = card.dataset.taskId;
        if (selectedIds.has(id)) selectedIds.delete(id);
        else selectedIds.add(id);
        syncSelection();
    }, true);

    const statusStyles = {
        planned: { border: '#6c757d', badge: 'bg-secondary' },
        active: { border: '#198754', badge: 'bg-success' },
        awaiting_feedback: { border: '#ffc107', badge: 'bg-warning text-dark' },
        completed: { border: '#0d6efd', badge: 'bg-primary' },
    };
    const statusBadgeClasses = 'bg-secondary bg-success bg-warning text-dark bg-primary';

    function applyCardStatus(card, status) {
        const style = statusStyles[status];
        if (!style) return;
        // Left strip only when a task color was chosen; do not fall back to status color.
        const taskColor = card.getAttribute('data-task-color');
        if (taskColor) {
            card.style.borderLeft = '4px solid ' + taskColor;
        } else {
            card.style.borderLeft = '';
        }
        const select = card.querySelector('select[name="status"]');
        if (!select) return;
        select.value = status;
        select.className = select.className
            .split(/\s+/)
            .filter(cls => cls && !statusBadgeClasses.split(/\s+/).includes(cls))
            .join(' ');
        style.badge.split(/\s+/).forEach(cls => select.classList.add(cls));
    }

    document.addEventListener('focusin', function(e) {
        const select = e.target.closest('#board-container .task-card select[name="status"]');
        if (select) select.dataset.previousStatus = select.value;
    });

    // When multiple cards are selected, status changes apply to the whole selection.
    document.addEventListener('change', function(e) {
        const select = e.target.closest('#board-container .task-card select[name="status"]');
        if (!select) return;
        const card = select.closest('.task-card');
        if (!card || !selectedIds.has(card.dataset.taskId) || selectedIds.size < 2) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        if (saving) {
            if (select.dataset.previousStatus) select.value = select.dataset.previousStatus;
            return;
        }

        const status = select.value;
        const cards = Array.from(board.querySelectorAll('.task-card')).filter(c => selectedIds.has(c.dataset.taskId));
        const snapshots = cards.map(c => {
            const statusSelect = c.querySelector('select[name="status"]');
            const previous = c === card
                ? (select.dataset.previousStatus || statusSelect?.value)
                : statusSelect?.value;
            return { card: c, status: previous };
        });
        const error = document.getElementById('board-move-error');
        error.hidden = true;
        saving = true;
        cards.forEach(c => applyCardStatus(c, status));

        fetch(@json(route('projects.board.tasks.status-batch', $project)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                task_ids: cards.map(c => Number(c.dataset.taskId)),
                status: status
            })
        })
        .then(response => {
            if (!response.ok) throw new Error('Status update failed');
            return response.json();
        })
        .then(data => {
            if (!data.success) throw new Error('Status update failed');
        })
        .catch(() => {
            snapshots.forEach(({ card: c, status: previous }) => {
                if (previous) applyCardStatus(c, previous);
            });
            error.textContent = 'Could not update status for the selected tasks. Please reload the board before trying again.';
            error.hidden = false;
        })
        .finally(() => { saving = false; });
    }, true);
    let lastDropColumn = null;
    let lastDropPosition = -1;

    function reindexColumnPositions(container) {
        if (!container) return;
        container.querySelectorAll('.task-card').forEach(function(card, index) {
            card.dataset.position = index;
        });
    }

    function ensureEmptyState(container) {
        if (!container) return;
        if (container.querySelectorAll('.task-card').length > 0) return;
        if (container.querySelector('.board-column-empty')) return;
        container.innerHTML = '<div class="text-zinc-400 dark:text-zinc-500 text-center py-8 text-xs board-column-empty">No tasks in this column</div>';
    }

    function syncMovedCardColumn(card, newColumnId) {
        card.dataset.columnId = newColumnId;
        card.querySelectorAll('input[name="column_id"]').forEach(function(input) {
            input.value = newColumnId;
        });
        card.querySelectorAll('input[name="old_column_id"]').forEach(function(input) {
            input.value = newColumnId;
        });
        const columnSelect = card.querySelector('select[name="column_id"]');
        if (columnSelect) {
            columnSelect.value = newColumnId;
            columnSelect.setAttribute('hx-target', '#board-column-' + newColumnId + '-tasks');
            if (typeof htmx !== 'undefined') {
                htmx.process(columnSelect);
            }
        }
    }

    // Create insertion indicator
    function createInsertionIndicator() {
        const indicator = document.createElement('div');
        indicator.className = 'insertion-indicator';
        indicator.style.cssText = `
            height: 2px;
            background-color: #4f46e5;
            margin: 4px 0;
            border-radius: 9999px;
            pointer-events: none;
        `;
        return indicator;
    }

    // Show insertion indicator at position (skip DOM work if already there)
    function showInsertionIndicator(container, beforeElement) {
        if (placeholder && placeholder.parentNode === container) {
            if (beforeElement) {
                if (placeholder.nextSibling === beforeElement) return;
            } else if (!placeholder.nextSibling) {
                return;
            }
        }
        if (!placeholder) {
            placeholder = createInsertionIndicator();
        }
        if (beforeElement) {
            container.insertBefore(placeholder, beforeElement);
        } else {
            container.appendChild(placeholder);
        }
    }

    // Hide insertion indicator
    function hideInsertionIndicator() {
        if (placeholder) {
            placeholder.remove();
            placeholder = null;
        }
    }

    // Get drop position based on mouse Y coordinate
    function getDropPosition(container, clientY) {
        const taskCards = container.querySelectorAll('.task-card:not(.dragging)');
        const length = taskCards.length;
        if (length === 0) return 0;

        let low = 0;
        let high = length;
        while (low < high) {
            const mid = (low + high) >> 1;
            const rect = taskCards[mid].getBoundingClientRect();
            if (clientY < rect.top + rect.height / 2) {
                high = mid;
            } else {
                low = mid + 1;
            }
        }
        return low;
    }

    function cardAtPosition(container, position) {
        return container.querySelectorAll('.task-card:not(.dragging)')[position] || null;
    }

    // Drag start
    document.addEventListener('dragstart', function(e) {
        const card = e.target.closest('#board-container .task-card');
        if (!card) return;

        draggedTask = card;
        if (saving || !board.contains(draggedTask)) {
            e.preventDefault();
            draggedTask = null;
            return;
        }
        if (!selectedIds.has(draggedTask.dataset.taskId)) {
            if (!e.shiftKey) selectedIds.clear();
            selectedIds.add(draggedTask.dataset.taskId);
            syncSelection();
        }
        draggedTasks = Array.from(board.querySelectorAll('.task-selected'));
        lastDropColumn = null;
        lastDropPosition = -1;
        draggedTasks.forEach(card => {
            card.style.opacity = '0.5';
            card.classList.add('dragging');
        });

        // Set drag data
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', draggedTask.dataset.taskId);
    });

    // Drag over
    document.addEventListener('dragover', function(e) {
        if (!draggedTask) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';

        const column = e.target.closest('.board-column');
        if (!column) return;

        const taskContainer = column.querySelector('[id^="board-column-"][id$="-tasks"]');
        if (!taskContainer) return;

        const position = getDropPosition(taskContainer, e.clientY);
        if (column === lastDropColumn && position === lastDropPosition) {
            return;
        }
        lastDropColumn = column;
        lastDropPosition = position;

        if (!column.classList.contains('drop-target')) {
            document.querySelectorAll('.board-column.drop-target').forEach(function(col) {
                col.classList.remove('drop-target');
            });
            column.classList.add('drop-target');
        }

        showInsertionIndicator(taskContainer, cardAtPosition(taskContainer, position));
    });

    // Drag leave
    document.addEventListener('dragleave', function(e) {
        // Only hide if leaving the column entirely
        const column = e.target.closest('.board-column');
        const relatedColumn = e.relatedTarget ? e.relatedTarget.closest('.board-column') : null;
        if (column && !relatedColumn) {
            column.classList.remove('drop-target');
            hideInsertionIndicator();
            lastDropColumn = null;
            lastDropPosition = -1;
        }
    });

    // Drop
    document.addEventListener('drop', function(e) {
        e.preventDefault();

        if (!draggedTask) return;

        const column = e.target.closest('.board-column');
        if (!column) return;

        const taskContainer = column.querySelector('[id^="board-column-"][id$="-tasks"]');
        if (!taskContainer) return;

        const newColumnId = column.dataset.columnId;
        const position = getDropPosition(taskContainer, e.clientY);
        const beforeElement = cardAtPosition(taskContainer, position);
        const moving = [...draggedTasks];
        const containers = new Set(moving.map(card => card.parentElement));
        containers.add(taskContainer);
        const snapshots = new Map([...containers].map(container => [container, Array.from(container.querySelectorAll('.task-card'))]));
        const originalColumns = new Map(moving.map(card => [card, card.dataset.columnId]));
        const error = document.getElementById('board-move-error');
        error.hidden = true;

        taskContainer.querySelector('.board-column-empty')?.remove();
        moving.forEach(card => {
            taskContainer.insertBefore(card, beforeElement);
            syncMovedCardColumn(card, newColumnId);
        });
        resetDragState();

        const orderChanged = [...snapshots].some(([container, cards]) => {
            const nextCards = Array.from(container.querySelectorAll('.task-card'));
            return cards.length !== nextCards.length || cards.some((card, index) => card !== nextCards[index]);
        });
        const columnChanged = [...originalColumns.values()].some(columnId => columnId !== newColumnId);
        if (!orderChanged && !columnChanged) return;

        saving = true;
        containers.forEach(container => {
            reindexColumnPositions(container);
            ensureEmptyState(container);
            updateBoardColumnCount(container.closest('.board-column'));
        });

        fetch(@json(route('projects.board.tasks.move-batch', $project)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                task_ids: moving.map(card => Number(card.dataset.taskId)),
                column_id: Number(newColumnId),
                before_task_id: beforeElement ? Number(beforeElement.dataset.taskId) : null
            })
        })
        .then(response => {
            if (!response.ok) throw new Error('Move failed');
            return response.json();
        })
        .then(data => {
            if (!data.success) throw new Error('Move failed');
            moving.forEach(card => {
                const status = data.statuses?.[card.dataset.taskId];
                if (status) applyCardStatus(card, status);
            });
        })
        .catch(() => {
            snapshots.forEach((cards, container) => {
                container.querySelector('.board-column-empty')?.remove();
                cards.forEach(card => container.appendChild(card));
            });
            originalColumns.forEach((columnId, card) => syncMovedCardColumn(card, columnId));
            containers.forEach(container => {
                reindexColumnPositions(container);
                ensureEmptyState(container);
                updateBoardColumnCount(container.closest('.board-column'));
            });
            error.textContent = 'Could not save the move. Please reload the board before trying again.';
            error.hidden = false;
        })
        .finally(() => { saving = false; });
    });

    // Drag end
    document.addEventListener('dragend', function(e) {
        resetDragState();
    });

    function resetDragState() {
        const clearAfterDrag = draggedTasks.length === 1;
        draggedTasks.forEach(card => {
            card.style.opacity = '';
            card.classList.remove('dragging');
        });
        draggedTasks = [];
        document.querySelectorAll('.board-column').forEach(col => col.classList.remove('drop-target'));
        hideInsertionIndicator();
        draggedTask = null;
        lastDropColumn = null;
        lastDropPosition = -1;
        if (clearAfterDrag) clearSelection();
    }
})();

// Highlight newly created task
(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightTaskId = urlParams.get('highlight');

    if (highlightTaskId) {
        // Wait for DOM to be fully loaded
        setTimeout(function() {
            const taskCard = document.querySelector(`[data-task-id="${highlightTaskId}"]`);
            if (taskCard) {
                const cardBody = taskCard.querySelector('.card-body');

                // Store original background colors
                const originalBg = taskCard.style.backgroundColor;
                const originalBodyBg = cardBody ? cardBody.style.backgroundColor : '';

                // Add highlight with indigo accent
                taskCard.style.transition = 'box-shadow 0.3s ease, transform 0.3s ease, background-color 0.3s ease';
                taskCard.style.boxShadow = '0 0 0 3px rgba(79, 70, 229, 0.45)';
                taskCard.style.transform = 'scale(1.02)';
                taskCard.style.backgroundColor = 'rgba(79, 70, 229, 0.1)';

                if (cardBody) {
                    cardBody.style.transition = 'background-color 0.3s ease';
                    cardBody.style.backgroundColor = 'rgba(79, 70, 229, 0.06)';
                }

                // Scroll to the task card
                taskCard.scrollIntoView({ behavior: 'smooth', block: 'center' });

                // Fade out after 1 second
                setTimeout(function() {
                    taskCard.style.transition = 'box-shadow 1s ease, transform 1s ease, background-color 1s ease';
                    taskCard.style.boxShadow = '';
                    taskCard.style.transform = '';
                    taskCard.style.backgroundColor = originalBg;

                    if (cardBody) {
                        cardBody.style.transition = 'background-color 1s ease';
                        cardBody.style.backgroundColor = originalBodyBg;
                    }

                    // Clean up the URL parameter after highlight starts fading
                    const url = new URL(window.location);
                    url.searchParams.delete('highlight');
                    window.history.replaceState({}, '', url);
                }, 1000);
            }
        }, 100);
    }
})();
</script>

@if(session('open_task_id'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    var editUrl = '{{ route('projects.board.tasks.edit', [$project, session('open_task_id', 0)]) }}';
    var boardUrl = '{{ route('projects.board', $project) }}';
    var modalEl = document.getElementById('taskModal');
    var modal = new bootstrap.Modal(modalEl);
    modal.show();
    history.replaceState(null, '', editUrl);
    modalEl.addEventListener('shown.bs.modal', function () {
        htmx.ajax('GET', editUrl, {
            target: '#taskModalContent',
            swap: 'innerHTML'
        });
    }, { once: true });
    modalEl.addEventListener('hidden.bs.modal', function () {
        history.replaceState(null, '', boardUrl);
    }, { once: true });
});
</script>
@endif
@endsection
