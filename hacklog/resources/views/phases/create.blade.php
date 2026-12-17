@extends('layouts.app')

@section('title', 'Create Phase - ' . $project->name)

@section('content')
@include('projects.partials.project-header')
@include('projects.partials.project-nav', ['currentView' => 'settings'])

<div class="max-w-3xl">
    <div class="mb-5">
        <a href="{{ route('projects.phases.index', $project) }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">← Back to Phases</a>
        <h2 class="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mt-1.5 mb-0">Create Phase</h2>
    </div>

    <div class="hl-card">
        <div class="hl-card-body">
            <form action="{{ route('projects.phases.store', $project) }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="hl-label">Phase Name</label>
                    <input
                        type="text"
                        class="hl-input @error('name') !border-red-500 @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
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
                        value="{{ old('description') }}">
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
                        <option value="planned" {{ old('status', 'planned') === 'planned' ? 'selected' : '' }}>Planned</option>
                        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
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
                            value="{{ old('start_date') }}">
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
                            value="{{ old('end_date') }}">
                        @error('end_date')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                    <button type="submit" class="hl-btn hl-btn-primary">Create Phase</button>
                    <a href="{{ route('projects.phases.index', $project) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
