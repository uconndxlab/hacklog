@extends('layouts.app')

@section('title', 'AI Intake — ' . $project->name)

@section('content')
    <div class="max-w-4xl">
        @include('projects.partials.project-header')
        @include('projects.partials.project-nav', ['currentView' => 'intake'])

        {{-- Back link --}}
        <div class="mb-4">
            <a href="{{ route('projects.intake.index', $project) }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">
                ← All intakes
            </a>
        </div>

        {{-- Status banner --}}
        @php
            $statusBannerClass = match($intake->status) {
                'ready'      => 'hl-flash-success',
                'processing' => 'hl-flash-info',
                'queued'     => 'hl-flash-info',
                'failed'     => 'hl-flash-error',
                default      => 'hl-flash-info',
            };
        @endphp
        <div class="hl-flash {{ $statusBannerClass }} items-center mb-4" id="status-banner" role="status">
            @if($intake->status === 'processing')
                <span class="spinner-border spinner-border-sm shrink-0" role="status" aria-hidden="true"></span>
                <div class="hl-flash-body"><strong>Analyzing…</strong> Hacklog AI is reviewing your notes.</div>
            @elseif($intake->status === 'queued')
                <div class="hl-flash-body"><strong>Queued.</strong> Analysis will begin shortly.</div>
            @elseif($intake->status === 'ready')
                <div class="hl-flash-body">
                    <strong>Ready.</strong>
                    {{ $intake->proposals->where('status', 'pending')->count() }} proposal(s) to review.
                    @if($intake->processing_completed_at)
                        Completed {{ $intake->processing_completed_at->diffForHumans() }}.
                    @endif
                </div>
            @elseif($intake->status === 'failed')
                <div class="hl-flash-body">
                    <strong>Analysis failed.</strong>
                    {{ $intake->error_message ?? 'An unknown error occurred.' }}
                </div>
            @endif
        </div>

        {{-- Source text disclosure --}}
        <div class="hl-card overflow-hidden mb-5">
            <div class="hl-card-header">
                <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                    Source text
                    @if($intake->user)
                        &middot; submitted by {{ $intake->user->name }}
                        &middot; {{ $intake->created_at->format('M j, Y g:i a') }}
                    @endif
                </span>
                <button
                    class="hl-btn hl-btn-secondary hl-btn-sm"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#source-area"
                    aria-expanded="false"
                    aria-controls="source-area">
                    View source
                </button>
            </div>
            <div class="collapse" id="source-area">
                <div class="hl-card-body bg-zinc-50/70 dark:bg-zinc-950/40">
                    <pre class="m-0 text-xs text-zinc-600 dark:text-zinc-300 font-mono whitespace-pre-wrap break-words">{{ $intake->source_content }}</pre>
                </div>
            </div>
        </div>

        {{-- Proposals — only shown when ready --}}
        @if($intake->status === 'ready')
            @php
                $pendingProposals   = $intake->proposals->where('status', 'pending')->values();
                $approvedProposals  = $intake->proposals->where('status', 'approved')->values();
                $dismissedProposals = $intake->proposals->where('status', 'dismissed')->values();
            @endphp

            {{-- Pending proposals --}}
            @if($pendingProposals->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Proposed Tasks</h2>
                        <span class="hl-badge hl-badge-zinc tabular-nums" id="proposals-count">{{ $pendingProposals->count() }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" onclick="selectAllProposals()">
                            Select all
                        </button>
                        <button
                            type="button"
                            class="hl-btn hl-btn-primary hl-btn-sm"
                            id="approve-selected-btn"
                            onclick="approveSelected()"
                            disabled>
                            Approve selected
                        </button>
                    </div>
                </div>

                <ul class="hl-card overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800/80 list-none p-0 mb-6" id="proposals-list">
                    @foreach($pendingProposals as $proposal)
                        @php
                            $phaseName    = $proposal->suggestedPhase?->name;
                            $assigneeName = $proposal->suggestedAssignee?->name;
                            $dueDateDisplay = $proposal->due_date
                                ? $proposal->due_date->format('M j')
                                : null;
                            $conf      = $proposal->confidence;
                            $confBadge = $conf === null ? 'hl-badge-zinc'
                                : ($conf >= 0.8 ? 'hl-badge-emerald' : ($conf >= 0.5 ? 'hl-badge-amber' : 'hl-badge-zinc'));
                        @endphp

                        <li class="px-4 py-3 proposal-card" id="proposal-{{ $proposal->id }}">
                            <div class="flex items-start gap-3">
                                {{-- Checkbox --}}
                                <div class="pt-0.5 shrink-0">
                                    <input
                                        type="checkbox"
                                        class="form-check-input proposal-check"
                                        data-proposal-id="{{ $proposal->id }}"
                                        onchange="updateApproveButton()">
                                </div>

                                {{-- Content --}}
                                <div class="min-w-0 flex-1">
                                    {{-- Title + badges row --}}
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <span class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $proposal->title }}</span>
                                            @if(!empty($proposal->possible_duplicate_of))
                                                <span
                                                    class="hl-badge hl-badge-amber ml-1.5"
                                                    title="May be similar to: {{ $proposal->possible_duplicate_of }}">⚠ dup</span>
                                            @endif
                                        </div>
                                        {{-- Confidence + actions --}}
                                        <div class="flex items-center gap-2.5 shrink-0">
                                            @if($conf !== null)
                                                <span
                                                    class="hl-badge {{ $confBadge }} tabular-nums"
                                                    title="Model confidence: {{ round($conf * 100) }}%">{{ round($conf * 100) }}%</span>
                                            @endif
                                            <button
                                                type="button"
                                                class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline bg-transparent border-0 p-0 cursor-pointer"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#edit-panel-{{ $proposal->id }}"
                                                aria-expanded="false">Edit</button>

                                            {{-- Dismiss split button --}}
                                            <div class="btn-group items-center" role="group">
                                                <form
                                                    id="dismiss-form-{{ $proposal->id }}"
                                                    action="{{ route('projects.intake.proposals.dismiss', [$project, $intake, $proposal]) }}"
                                                    method="POST"
                                                    class="inline">
                                                    @csrf
                                                    <input type="hidden" name="reason" id="dismiss-reason-{{ $proposal->id }}" value="">
                                                    <button type="submit" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 bg-transparent border-0 p-0 cursor-pointer">Dismiss</button>
                                                </form>
                                                <button
                                                    type="button"
                                                    class="text-xs text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 bg-transparent border-0 p-0 pl-1 cursor-pointer dropdown-toggle dropdown-toggle-split"
                                                    data-bs-toggle="dropdown"
                                                    aria-label="Dismiss with reason">
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end" style="min-width: 10rem;">
                                                    @foreach(\App\Models\ProjectIntakeProposal::DISMISSAL_REASONS as $value => $label)
                                                        <li>
                                                            <button
                                                                type="button"
                                                                class="dropdown-item"
                                                                onclick="submitDismiss({{ $proposal->id }}, '{{ $value }}')">
                                                                {{ $label }}
                                                            </button>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Metadata --}}
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 tabular-nums">
                                        {{ $phaseName ?? '—' }} &middot;
                                        {{ $assigneeName ?? 'Unassigned' }}
                                        @if($dueDateDisplay) &middot; {{ $dueDateDisplay }} @endif
                                    </div>

                                    {{-- Optional disclosures --}}
                                    @if(!empty($proposal->description))
                                        <details class="mt-1.5 text-xs">
                                            <summary class="text-zinc-500 dark:text-zinc-400 cursor-pointer hover:text-zinc-700 dark:hover:text-zinc-200">Description</summary>
                                            <div class="mt-1 pl-2.5 border-l-2 border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300">{{ $proposal->description }}</div>
                                        </details>
                                    @endif

                                    @if(!empty($proposal->source_excerpt))
                                        <details class="mt-1.5 text-xs">
                                            <summary class="text-zinc-500 dark:text-zinc-400 cursor-pointer hover:text-zinc-700 dark:hover:text-zinc-200">Source</summary>
                                            <div class="mt-1 pl-2.5 border-l-2 border-zinc-200 dark:border-zinc-700 italic text-zinc-500 dark:text-zinc-400">&ldquo;{{ $proposal->source_excerpt }}&rdquo;</div>
                                        </details>
                                    @endif

                                    @if(!empty($proposal->possible_duplicate_of))
                                        <details class="mt-1.5 text-xs">
                                            <summary class="text-amber-600 dark:text-amber-400 cursor-pointer">&#9888; Possible duplicate</summary>
                                            <div class="mt-1 pl-2.5 border-l-2 border-amber-300 dark:border-amber-700 text-zinc-600 dark:text-zinc-300">
                                                Similar to existing task:
                                                @if(isset($duplicateTasks[$proposal->possible_duplicate_of]))
                                                    @php $dupTask = $duplicateTasks[$proposal->possible_duplicate_of]; @endphp
                                                    <a href="{{ route('projects.board.tasks.edit', [$project, $dupTask]) }}"
                                                       data-bs-toggle="modal"
                                                       data-bs-target="#taskModal"
                                                       data-task-modal-load
                                                       hx-get="{{ route('projects.board.tasks.edit', [$project, $dupTask]) }}"
                                                       hx-target="#taskModalContent"
                                                       hx-sync="#taskModal:replace"
                                                       class="italic font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                                                        {{ $proposal->possible_duplicate_of }}
                                                    </a>
                                                @else
                                                    <em>{{ $proposal->possible_duplicate_of }}</em>
                                                @endif
                                            </div>
                                        </details>
                                    @endif

                                    {{-- Edit panel (Bootstrap collapse) --}}
                                    <div class="collapse mt-3" id="edit-panel-{{ $proposal->id }}">
                                        <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/80 dark:bg-zinc-900/60 p-3">
                                            <form
                                                action="{{ route('projects.intake.proposals.approve', [$project, $intake, $proposal]) }}"
                                                method="POST"
                                                id="proposal-form-{{ $proposal->id }}">
                                                @csrf
                                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                                    <div class="md:col-span-3">
                                                        <input
                                                            type="text"
                                                            class="hl-input !py-1.5 !text-xs"
                                                            name="title"
                                                            value="{{ $proposal->title }}"
                                                            placeholder="Title"
                                                            required>
                                                    </div>
                                                    <div class="md:col-span-3">
                                                        <textarea
                                                            class="hl-textarea !py-1.5 !text-xs"
                                                            name="description"
                                                            rows="2"
                                                            placeholder="Description (optional)">{{ $proposal->description ?? '' }}</textarea>
                                                    </div>
                                                    <div>
                                                        <select class="hl-select !py-1.5 !text-xs" name="phase_id">
                                                            <option value="">— No phase —</option>
                                                            @foreach($phases as $phase)
                                                                <option value="{{ $phase->id }}"
                                                                    @selected($proposal->suggested_phase_id == $phase->id)>
                                                                    {{ $phase->name }}@if($phase->status === 'active') (active)@endif
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <select class="hl-select !py-1.5 !text-xs" name="assignee_id">
                                                            <option value="">— Unassigned —</option>
                                                            @foreach($users as $user)
                                                                <option value="{{ $user->id }}"
                                                                    @selected($defaultAssigneeId == $user->id)>
                                                                    {{ $user->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <input
                                                            type="date"
                                                            class="hl-input !py-1.5 !text-xs"
                                                            name="due_date"
                                                            value="{{ $proposal->due_date?->format('Y-m-d') ?? '' }}">
                                                    </div>
                                                </div>
                                                <div class="mt-3 flex items-center gap-2">
                                                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Add to Project</button>
                                                    <button
                                                        type="button"
                                                        class="hl-btn hl-btn-secondary hl-btn-sm"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#edit-panel-{{ $proposal->id }}">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @elseif($intake->status === 'ready' && $intake->proposals->isEmpty())
                <div class="hl-flash hl-flash-info mb-5">
                    <div class="hl-flash-body">No actionable tasks were identified in the submitted content.</div>
                </div>
            @elseif($intake->status === 'ready')
                <div class="hl-flash hl-flash-success mb-5">
                    <div class="hl-flash-body">All proposals have been reviewed.</div>
                </div>
            @endif

            {{-- Approved proposals (read-only, collapsible) --}}
            @if($approvedProposals->isNotEmpty())
                <details class="mb-4">
                    <summary class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 cursor-pointer hover:text-zinc-800 dark:hover:text-zinc-200 select-none">
                        Approved ({{ $approvedProposals->count() }})
                    </summary>
                    <ul class="hl-card overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800/80 list-none p-0 mt-2 mb-0">
                        @foreach($approvedProposals as $proposal)
                            <li class="px-4 py-2.5 flex items-center justify-between gap-3">
                                <span class="text-sm text-zinc-800 dark:text-zinc-200">{{ $proposal->title }}</span>
                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span class="hl-badge hl-badge-emerald">Approved</span>
                                    @if($proposal->createdTask)
                                        <a href="{{ route('projects.board', $project) }}"
                                           class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline no-underline">View task</a>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            {{-- Dismissed proposals (read-only, collapsible) --}}
            @if($dismissedProposals->isNotEmpty())
                <details class="mb-4">
                    <summary class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 cursor-pointer hover:text-zinc-800 dark:hover:text-zinc-200 select-none">
                        Dismissed ({{ $dismissedProposals->count() }})
                    </summary>
                    <ul class="hl-card overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800/80 list-none p-0 mt-2 mb-0">
                        @foreach($dismissedProposals as $proposal)
                            <li class="px-4 py-2.5 flex items-center justify-between gap-3">
                                <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $proposal->title }}</span>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="hl-badge hl-badge-zinc">Dismissed</span>
                                    @if($proposal->dispositionLabel())
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $proposal->dispositionLabel() }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endif {{-- end status === ready --}}
    </div>

    {{-- Task modal shell — same structure as board.blade.php, loaded via HTMX --}}
    <div class="modal fade" id="taskModal" tabindex="-1" aria-labelledby="taskModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content" style="max-height: 90vh; display: flex; flex-direction: column; overflow: hidden;">
                <div class="modal-header py-2" style="flex-shrink: 0;">
                    <h5 class="modal-title text-base font-semibold text-zinc-900 dark:text-zinc-100 mb-0" id="taskModalLabel">Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body !p-0 flex-1 min-h-0 flex flex-col overflow-hidden" id="taskModalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('projects.partials.task-modal-loading-script')
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    {{-- Polling: only active while status is queued or processing --}}
    @if(!$intake->isTerminal())
    (function poll() {
        const url = {{ Js::from(route('projects.intake.status', [$project, $intake])) }};
        let attempts = 0;

        const interval = setInterval(async () => {
            attempts++;
            if (attempts > 120) { clearInterval(interval); return; } // stop after ~6 min

            try {
                const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status === 'ready' || data.status === 'failed') {
                    clearInterval(interval);
                    window.location.reload();
                }
            } catch (_) {}
        }, 3000);
    }());
    @endif

    {{-- Proposal review helpers (only needed when there are pending proposals) --}}
    @if($intake->status === 'ready' && $pendingProposals->isNotEmpty())

    function updateApproveButton() {
        const any = document.querySelectorAll('.proposal-check:checked').length > 0;
        const btn = document.getElementById('approve-selected-btn');
        if (btn) btn.disabled = !any;
    }

    function selectAllProposals() {
        document.querySelectorAll('.proposal-check').forEach(cb => { cb.checked = true; });
        updateApproveButton();
    }

    function submitDismiss(proposalId, reason) {
        const reasonInput = document.getElementById('dismiss-reason-' + proposalId);
        if (reasonInput) reasonInput.value = reason;
        const form = document.getElementById('dismiss-form-' + proposalId);
        if (form) form.submit();
    }

    function approveSelected() {
        const checked = document.querySelectorAll('.proposal-check:checked');
        if (!checked.length) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = {{ Js::from(route('projects.intake.proposals.bulk-approve', [$project, $intake])) }};

        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        form.appendChild(csrf);

        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'proposal_ids[]';
            input.value = cb.dataset.proposalId;
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    }

    // Expose to inline onclick handlers
    window.updateApproveButton = updateApproveButton;
    window.selectAllProposals  = selectAllProposals;
    window.submitDismiss       = submitDismiss;
    window.approveSelected     = approveSelected;

    @endif

}());
</script>
@endpush
