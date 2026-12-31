@extends('layouts.app')

@section('title', $project->name . ' - Settings')

@section('content')
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'settings'])

    <div class="max-w-4xl space-y-6">
        {{-- Project Details Section --}}
        <section class="hl-card overflow-hidden">
            <div class="hl-card-header">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Project Details</h2>
            </div>
            <div class="hl-card-body">
                <form action="{{ route('projects.update', $project) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="hl-label">Project Name</label>
                        <input
                            type="text"
                            class="hl-input @error('name') !border-red-500 @enderror"
                            id="name"
                            name="name"
                            value="{{ old('name', $project->name) }}"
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
                            value="{{ old('description', $project->description) }}">
                        <trix-editor input="description" class="@error('description') is-invalid @enderror"></trix-editor>
                        @error('description')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="status" class="hl-label">Status</label>
                            <select
                                class="hl-select @error('status') !border-red-500 @enderror"
                                id="status"
                                name="status"
                                required>
                                @foreach(\App\Models\Project::statusDefinitions() as $statusOption)
                                    <option value="{{ $statusOption->key }}" @selected(old('status', $project->status) === $statusOption->key)>{{ $statusOption->name }}</option>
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
                                <option value="dedicated" {{ old('staffing_model', $project->staffing_model) === 'dedicated' ? 'selected' : '' }}>Dedicated Team</option>
                                <option value="shared" {{ old('staffing_model', $project->staffing_model) === 'shared' ? 'selected' : '' }}>Shared</option>
                            </select>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                                Dedicated Team: Tasks remain within the project team. Shared: Unassigned tasks appear in the global task feed.
                            </p>
                            @error('staffing_model')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="launch_date" class="hl-label">
                                Launch Date <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span>
                            </label>
                            <input
                                type="date"
                                class="hl-input tabular-nums @error('launch_date') !border-red-500 @enderror"
                                id="launch_date"
                                name="launch_date"
                                value="{{ old('launch_date', $project->launch_date?->format('Y-m-d')) }}">
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                                Planned or actual launch date. Displayed in the admin table view.
                            </p>
                            @error('launch_date')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @include('projects.partials.strategic-theme', ['project' => $project])

                    @include('projects.partials.slack-fields', ['project' => $project])

                    @if(!auth()->user()->isClient())
                        @php
                            $selectedTagIds = collect(old('tags', $project->tags->pluck('id')->all()))->map(fn($id) => (int) $id)->all();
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
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 m-0">Inventory Classification</h3>
                            @include('projects.partials.classification-fields')
                        </div>
                    @endif

                    <div class="pt-2">
                        <button type="submit" class="hl-btn hl-btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Phases & Board Columns Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Phases</h2>
                </div>
                <div class="hl-card-body">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">Organize work into major features or initiatives.</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('projects.phases.create', $project) }}" class="hl-btn hl-btn-primary hl-btn-sm">Create Phase</a>
                        <a href="{{ route('projects.phases.index', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Manage Phases</a>
                    </div>
                </div>
            </section>

            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Board Columns</h2>
                </div>
                <div class="hl-card-body">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">Configure workflow stages for your kanban board.</p>
                    <a href="{{ route('projects.columns.index', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Manage Columns</a>
                </div>
            </section>
        </div>

        {{-- Move Tasks Section --}}
        <section class="hl-card overflow-hidden border-indigo-200 dark:border-indigo-900/60">
            <div class="hl-card-header bg-indigo-50/50 dark:bg-indigo-950/20 border-indigo-200/70 dark:border-indigo-900/50">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Move Tasks to Another Project</h2>
            </div>
            <div class="hl-card-body">
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-4">
                    Move all tasks from this project into a destination project's board and optionally assign them to one of its phases.
                </p>
                <a href="{{ route('projects.merge', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Move Project Tasks</a>
            </div>
        </section>

        {{-- Danger Zone Section --}}
        <section class="hl-card overflow-hidden border-red-200 dark:border-red-900/60">
            <div class="hl-card-header bg-red-50/70 dark:bg-red-950/30 border-red-200/80 dark:border-red-900/50">
                <h2 class="text-sm font-semibold text-red-700 dark:text-red-300 m-0">Danger Zone</h2>
            </div>
            <div class="hl-card-body">
                <p class="text-sm text-zinc-600 dark:text-zinc-400 mb-4">
                    Deleting this project will permanently remove all phases, tasks, and associated data. This action cannot be undone.
                </p>
                <form action="{{ route('projects.destroy', $project) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this project? All phases and tasks will be permanently deleted.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="hl-btn hl-btn-danger hl-btn-sm">Delete Project</button>
                </form>
            </div>
        </section>
    </div>
@endsection
