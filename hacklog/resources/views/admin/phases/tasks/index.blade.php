@extends('layouts.app')

@section('title', 'Admin: ' . $phase->name . ' Tasks')

@section('content')
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li>
                <a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">Projects</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li>
                <a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">{{ $project->name }}</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li>
                <a href="{{ route('projects.phases.show', [$project, $phase]) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">{{ $phase->name }}</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Admin: Tasks</li>
        </ol>
    </nav>

    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Admin: Task Cleanup</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $tasks->count() }} task(s)</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Phase: {{ $phase->name }}</p>
        </div>
    </div>

    @if($tasks->isEmpty())
        <div class="hl-flash hl-flash-info">
            <div class="hl-flash-body">
                <div class="font-semibold mb-0.5">No tasks found</div>
                <p class="m-0 text-[13px]">This phase doesn't have any tasks yet.</p>
            </div>
        </div>
    @else
        <div class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Tasks in this Phase</h2>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="selectAll" class="hl-btn hl-btn-secondary hl-btn-sm">Select All</button>
                    <button type="button" id="selectNone" class="hl-btn hl-btn-secondary hl-btn-sm">Select None</button>
                </div>
            </div>

            <form id="bulkDeleteForm" method="POST" action="{{ route('admin.phases.tasks.bulk-delete', [$project, $phase]) }}">
                @csrf
                @method('DELETE')

                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    @foreach($tasks as $task)
                        <label for="task-{{ $task->id }}" class="flex items-start gap-3.5 px-4 py-3.5 hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors cursor-pointer">
                            <input class="task-checkbox mt-0.5 h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900 shrink-0"
                                   type="checkbox"
                                   name="task_ids[]"
                                   value="{{ $task->id }}"
                                   id="task-{{ $task->id }}">

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2 mb-1">
                                    <span class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $task->title }}</span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="hl-badge
                                            @if($task->status === 'planned') hl-badge-zinc
                                            @elseif($task->status === 'active') hl-badge-emerald
                                            @else hl-badge-indigo
                                            @endif">
                                            {{ ucfirst($task->status) }}
                                        </span>
                                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $task->column->name }}</span>
                                    </div>
                                </div>

                                @if($task->description)
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-2 leading-relaxed">{{ Str::limit($task->description, 100) }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                    @if($task->users->isNotEmpty())
                                        <div>
                                            <span class="font-medium text-zinc-700 dark:text-zinc-300">Assigned:</span> {{ $task->users->pluck('name')->join(', ') }}
                                        </div>
                                    @endif

                                    @if($task->due_date)
                                        <div class="inline-flex items-center gap-1.5">
                                            <span><span class="font-medium text-zinc-700 dark:text-zinc-300">Due:</span> {{ $task->due_date->format('M j, Y') }}</span>
                                            @if($task->isOverdue())
                                                <span class="hl-badge hl-badge-red">Overdue</span>
                                            @endif
                                        </div>
                                    @endif

                                    @if($task->start_date)
                                        <div>
                                            <span class="font-medium text-zinc-700 dark:text-zinc-300">Start:</span> {{ $task->start_date->format('M j, Y') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 bg-zinc-50 dark:bg-zinc-900/60 border-t border-zinc-200 dark:border-zinc-800">
                    <div class="text-sm text-zinc-600 dark:text-zinc-400 tabular-nums">
                        <span id="selectedCount" class="font-semibold text-zinc-900 dark:text-zinc-100">0</span> task(s) selected
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" onclick="window.history.back()">Cancel</button>
                        <button type="submit" id="deleteButton" class="hl-btn hl-btn-danger hl-btn-sm" disabled
                                onclick="return confirm('Are you sure you want to delete the selected tasks? This action cannot be undone.')">
                            Delete Selected Tasks
                        </button>
                    </div>
                </div>
            </form>
        </div>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('.task-checkbox');
        const selectAllBtn = document.getElementById('selectAll');
        const selectNoneBtn = document.getElementById('selectNone');
        const selectedCountSpan = document.getElementById('selectedCount');
        const deleteButton = document.getElementById('deleteButton');

        if (!selectAllBtn || !selectNoneBtn || !selectedCountSpan || !deleteButton) {
            return;
        }

        function updateSelectedCount() {
            const checkedCount = document.querySelectorAll('.task-checkbox:checked').length;
            selectedCountSpan.textContent = checkedCount;
            deleteButton.disabled = checkedCount === 0;
        }

        // Individual checkbox listeners
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });

        // Select all button
        selectAllBtn.addEventListener('click', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = true;
            });
            updateSelectedCount();
        });

        // Select none button
        selectNoneBtn.addEventListener('click', function() {
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            updateSelectedCount();
        });

        // Initial count update
        updateSelectedCount();
    });
    </script>
@endsection
