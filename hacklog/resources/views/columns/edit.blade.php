@extends('layouts.app')

@section('title', 'Edit Column - ' . $column->name)

@section('content')
<div class="max-w-xl">
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center flex-wrap gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li><a href="{{ route('projects.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Projects</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.show', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">{{ $project->name }}</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.edit', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Settings</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('projects.columns.index', $project) }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline">Manage Columns</a></li>
            <li aria-hidden="true">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">Edit {{ $column->name }}</li>
        </ol>
    </nav>

    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Edit Column</h1>
    </div>

    <div class="hl-card">
        <div class="hl-card-body">
            <form action="{{ route('projects.columns.update', [$project, $column]) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="position" class="hl-label">Position</label>
                    <input
                        type="number"
                        class="hl-input @error('position') !border-red-500 @enderror"
                        id="position"
                        name="position"
                        value="{{ old('position', $column->position) }}"
                        required
                        min="0">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Lower numbers appear first in the workflow.</p>
                    @error('position')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="hl-label">Column Name</label>
                    <input
                        type="text"
                        class="hl-input @error('name') !border-red-500 @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name', $column->name) }}"
                        required>
                    @error('name')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                        id="is_default"
                        name="is_default"
                        value="1"
                        {{ old('is_default', $column->is_default) ? 'checked' : '' }}>
                    <label class="text-sm text-zinc-700 dark:text-zinc-200 cursor-pointer select-none m-0" for="is_default">
                        Set as default column
                    </label>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                    <button type="submit" class="hl-btn hl-btn-primary">Update Column</button>
                    <a href="{{ route('projects.columns.index', $project) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="hl-card mt-6 border-red-200/80 dark:border-red-900/50">
        <div class="hl-card-body flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Delete Column</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 mb-0">Remove this column from the board.</p>
            </div>
            <form action="{{ route('projects.columns.destroy', [$project, $column]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this column?');" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="hl-btn hl-btn-danger hl-btn-sm">Delete Column</button>
            </form>
        </div>
    </div>
</div>
@endsection
