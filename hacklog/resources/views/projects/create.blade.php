@extends('layouts.app')

@section('title', 'Create Project')

@section('content')
    <div class="max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('projects.index') }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">← Back to Projects</a>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mt-1.5 mb-0">Create Project</h1>
        </div>

        <div class="hl-card">
            <div class="hl-card-body">
                <form action="{{ route('projects.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="hl-label">Project Name</label>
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

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="status" class="hl-label">Status</label>
                            <select
                                class="hl-select @error('status') !border-red-500 @enderror"
                                id="status"
                                name="status"
                                required>
                                @foreach(\App\Models\Project::statusDefinitions() as $statusOption)
                                    <option value="{{ $statusOption->key }}" @selected(old('status', \App\Models\Project::STATUS_ACTIVE) === $statusOption->key)>{{ $statusOption->name }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="staffing_model" class="hl-label">Staffing Model</label>
                            <select
                                class="hl-select @error('staffing_model') !border-red-500 @enderror"
                                id="staffing_model"
                                name="staffing_model"
                                required>
                                <option value="dedicated" {{ old('staffing_model', 'dedicated') === 'dedicated' ? 'selected' : '' }}>Dedicated Team</option>
                                <option value="shared" {{ old('staffing_model') === 'shared' ? 'selected' : '' }}>Shared</option>
                            </select>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                                Dedicated Team: Tasks remain within the project team. Shared: Unassigned tasks appear in the global task feed.
                            </p>
                            @error('staffing_model')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @include('projects.partials.strategic-theme', ['project' => null])

                    @include('projects.partials.slack-fields', ['project' => null])

                    @if(!auth()->user()->isClient())
                        @php
                            $selectedTagIds = collect(old('tags', []))->map(fn($id) => (int) $id)->all();
                        @endphp
                        <input type="hidden" name="tags_sync" value="1">
                        @include('projects.partials.tag-picker', [
                            'availableTags' => $availableTags,
                            'selectedTagIds' => $selectedTagIds,
                            'newTagsValue' => old('new_tags', ''),
                            'selectId' => 'tags',
                            'newTagsId' => 'new_tags',
                        ])
                    @endif

                    @if(!auth()->user()->isClient())
                        <div class="pt-4 border-t border-zinc-200 dark:border-zinc-800 space-y-4">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Inventory Classification</h2>
                            @include('projects.partials.classification-fields')
                        </div>
                    @endif

                    <div class="pt-4 border-t border-zinc-200 dark:border-zinc-800">
                        <label class="flex items-start gap-2.5 cursor-pointer" for="use_default_columns">
                            <input
                                class="mt-0.5 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500"
                                type="checkbox"
                                id="use_default_columns"
                                name="use_default_columns"
                                value="1"
                                {{ old('use_default_columns', true) ? 'checked' : '' }}>
                            <span>
                                <span class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">Use default columns</span>
                                <span class="block text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                                    Creates standard columns: Backlog, In Progress, On hold, Ready for Testing, Completed
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="hl-btn hl-btn-primary">Create Project</button>
                        <a href="{{ route('projects.index') }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
