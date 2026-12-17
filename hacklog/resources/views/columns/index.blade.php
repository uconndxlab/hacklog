@extends('layouts.app')

@section('title', 'Kanban Columns - ' . $project->name)

@section('content')
@include('projects.partials.project-header')
@include('projects.partials.project-nav', ['currentView' => 'settings'])

<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100 m-0">Board Columns</h2>
    <button
        type="button"
        class="hl-btn hl-btn-primary hl-btn-sm"
        hx-get="{{ route('projects.columns.create', $project) }}"
        hx-target="#create-form-container"
        hx-swap="innerHTML">
        Create Column
    </button>
</div>

<div id="create-form-container" class="mb-5"></div>

<div class="hl-table-wrap">
    <table class="hl-table">
        <thead>
            <tr>
                <th>Position</th>
                <th>Name</th>
                <th>Default</th>
                <th class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody id="columns-list">
            @forelse($columns as $column)
                @include('columns.partials.column-row', ['project' => $project, 'column' => $column])
            @empty
                <tr id="empty-state">
                    <td colspan="4" class="text-center py-8">
                        <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">No columns defined yet. Create columns like "To Do", "In Progress", and "Done" to set up your workflow.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
