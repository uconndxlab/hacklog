@extends('layouts.app')

@section('title', 'Edit Phase - ' . $phase->name)

@section('content')
@include('projects.partials.project-header')
@include('projects.partials.project-nav', ['currentView' => 'settings'])

<div class="max-w-3xl">
    <div class="mb-5">
        <a href="{{ route('projects.phases.index', $project) }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">← Back to Phases</a>
        <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mt-1.5 mb-0">Edit Phase: {{ $phase->name }}</h2>
    </div>

    <div class="hl-card">
        <div class="hl-card-body">
            <form action="{{ route('projects.phases.update', [$project, $phase]) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="hl-label">Phase Name</label>
                    <input
                        type="text"
                        class="hl-input @error('name') !border-red-500 @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name', $phase->name) }}"
                        required>
                    @error('name')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="hl-label">Description</label>
                    <input
                        id="description"
                        type="hidden"
                        name="description"
                        value="{{ old('description', $phase->description) }}">
                    <trix-editor input="description" class="@error('description') is-invalid @enderror"></trix-editor>
                    @error('description')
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
                        <option value="planned" {{ old('status', $phase->status) === 'planned' ? 'selected' : '' }}>Planned</option>
                        <option value="active" {{ old('status', $phase->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="completed" {{ old('status', $phase->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                    @error('status')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="hl-label">Start Date</label>
                        <input
                            type="date"
                            class="hl-input @error('start_date') !border-red-500 @enderror"
                            id="start_date"
                            name="start_date"
                            value="{{ old('start_date', $phase->start_date?->format('Y-m-d')) }}">
                        @error('start_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_date" class="hl-label">End Date</label>
                        <input
                            type="date"
                            class="hl-input @error('end_date') !border-red-500 @enderror"
                            id="end_date"
                            name="end_date"
                            value="{{ old('end_date', $phase->end_date?->format('Y-m-d')) }}">
                        @error('end_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                    <button type="submit" class="hl-btn hl-btn-primary">Update Phase</button>
                    <a href="{{ route('projects.board', ['project' => $project, 'phase' => $phase->id]) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="hl-card mt-6 border-red-200/80 dark:border-red-900/50">
        <div class="hl-card-body flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Delete Phase</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Remove this phase from the project.</p>
            </div>
            <form action="{{ route('projects.phases.destroy', [$project, $phase]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this phase?');" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="hl-btn hl-btn-danger hl-btn-sm">Delete Phase</button>
            </form>
        </div>
    </div>
</div>
@endsection
