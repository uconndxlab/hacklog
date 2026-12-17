@extends('layouts.app')

@section('title', 'Create Task')

@section('content')
<div class="max-w-3xl">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center flex-wrap gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li><a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Projects</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $project->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Create Task</li>
        </ol>
    </nav>

    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Create Task</h1>
    </div>

    @if($columns->isEmpty())
        @include('partials.empty-state', [
            'message' => 'No kanban columns defined for this project. Set up your workflow by creating columns first.',
            'actionUrl' => route('projects.columns.index', $project),
            'actionText' => 'Manage columns'
        ])
    @else
        <div class="hl-card">
            <div class="hl-card-body">
                <form action="{{ route('projects.tasks.store', $project) }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="phase_id" class="hl-label">Phase</label>
                        <select
                            class="hl-select @error('phase_id') !border-red-500 @enderror"
                            id="phase_id"
                            name="phase_id"
                            required>
                            <option value="">Choose a phase...</option>
                            @php
                                $defaultPhaseId = old('phase_id', $phase->id);
                            @endphp
                            @foreach($phases as $phaseOption)
                                <option value="{{ $phaseOption->id }}"
                                    {{ $defaultPhaseId == $phaseOption->id ? 'selected' : '' }}>
                                    {{ $phaseOption->name }}
                                    @if($phaseOption->status === 'active')
                                        (Active)
                                    @elseif($phaseOption->status === 'planned')
                                        (Planned)
                                    @elseif($phaseOption->status === 'completed')
                                        (Completed)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('phase_id')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="title" class="hl-label">Task Title</label>
                        <input
                            type="text"
                            class="hl-input @error('title') !border-red-500 @enderror"
                            id="title"
                            name="title"
                            value="{{ old('title') }}"
                            required>
                        @error('title')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="hl-label">Description</label>
                        <input
                            id="description"
                            type="hidden"
                            name="description"
                            value="{{ old('description') }}">
                        <trix-editor input="description" class="@error('description') is-invalid @enderror"></trix-editor>
                        @error('description')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="column_id" class="hl-label">Status Column</label>
                            <select
                                class="hl-select @error('column_id') !border-red-500 @enderror"
                                id="column_id"
                                name="column_id"
                                required>
                                <option value="">Choose a status...</option>
                                @foreach($columns as $column)
                                    <option value="{{ $column->id }}"
                                        {{ old('column_id', $column->is_default ? $column->id : '') == $column->id ? 'selected' : '' }}>
                                        {{ $column->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('column_id')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="status" class="hl-label">Status</label>
                            <select
                                class="hl-select @error('status') !border-red-500 @enderror"
                                id="status"
                                name="status"
                                required>
                                <option value="planned" {{ old('status', 'planned') === 'planned' ? 'selected' : '' }}>Planned</option>
                                <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="awaiting_feedback" {{ old('status') === 'awaiting_feedback' ? 'selected' : '' }}>Awaiting Feedback</option>
                                <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                            @error('status')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="start_date" class="hl-label">Start Date</label>
                            <input
                                type="date"
                                class="hl-input @error('start_date') !border-red-500 @enderror"
                                id="start_date"
                                name="start_date"
                                value="{{ old('start_date') }}">
                            @error('start_date')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="due_date" class="hl-label">Due Date</label>
                            <input
                                type="date"
                                class="hl-input @error('due_date') !border-red-500 @enderror"
                                id="due_date"
                                name="due_date"
                                value="{{ old('due_date') }}">
                            @error('due_date')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        @include('partials.task-color-picker', [
                            'colorValue' => '',
                            'pickerId' => 'create-task-color',
                        ])
                    </div>

                    <div>
                        <label class="hl-label">Assign To</label>
                        @include('partials.user-picker', [
                            'users' => $users,
                            'selectedUserIds' => old('assignees', []),
                            'inputName' => 'assignees[]'
                        ])
                        @error('assignees')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                        <button type="submit" class="hl-btn hl-btn-primary">Create Task</button>
                        <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
