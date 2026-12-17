@extends('layouts.app')

@section('title', 'Edit Task - ' . $task->title)

@section('content')
<div class="max-w-3xl">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center flex-wrap gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li><a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Projects</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $project->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.phases.index', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Phases</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $phase->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.phases.tasks.show', [$project, $phase, $task]) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $task->title }}</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Edit</li>
        </ol>
    </nav>

    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Edit Task</h1>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">{{ $phase->name }}</p>
    </div>

    <div class="hl-card">
        <div class="hl-card-body">
            <form
                action="{{ route('projects.phases.tasks.update', [$project, $phase, $task]) }}"
                method="POST"
                class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="title" class="hl-label">Task Title</label>
                    <input
                        type="text"
                        class="hl-input @error('title') !border-red-500 @enderror"
                        id="title"
                        name="title"
                        value="{{ old('title', $task->title) }}"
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
                        value="{{ old('description', $task->description) }}">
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
                            @foreach($columns as $column)
                                <option value="{{ $column->id }}"
                                    {{ old('column_id', $task->column_id) == $column->id ? 'selected' : '' }}>
                                    {{ $column->name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Changing the column will move the task.</p>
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
                            <option value="planned" {{ old('status', $task->status) === 'planned' ? 'selected' : '' }}>Planned</option>
                            <option value="active" {{ old('status', $task->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="awaiting_feedback" {{ old('status', $task->status) === 'awaiting_feedback' ? 'selected' : '' }}>Awaiting Feedback</option>
                            <option value="completed" {{ old('status', $task->status) === 'completed' ? 'selected' : '' }}>Completed</option>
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
                            value="{{ old('start_date', $task->start_date?->format('Y-m-d')) }}">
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
                            value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}">
                        @error('due_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    @include('partials.task-color-picker', [
                        'colorValue' => $task->color ?? '',
                        'pickerId' => 'edit-task-color',
                    ])
                </div>

                <div>
                    <label class="hl-label">Assign To</label>
                    @include('partials.user-picker', [
                        'users' => $users,
                        'selectedUserIds' => old('assignees', $task->users->pluck('id')->toArray()),
                        'inputName' => 'assignees[]'
                    ])
                    @error('assignees')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                    <button type="submit" class="hl-btn hl-btn-primary">Update Task</button>
                    <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    @if(!Auth::user()->isClient() || $task->created_by === Auth::id())
        <div class="hl-card mt-6 border-red-200/80 dark:border-red-900/50">
            <div class="hl-card-body flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Delete Task</h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Permanently remove this task from the project.</p>
                </div>
                <form action="{{ route('projects.phases.tasks.destroy', [$project, $phase, $task]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this task?');" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="hl-btn hl-btn-danger hl-btn-sm">Delete Task</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
