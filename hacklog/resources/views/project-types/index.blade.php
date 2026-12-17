@extends('layouts.app')

@section('title', 'Project Types')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Project Types</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $types->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Configure the names and ordering used in project forms and reports.</p>
        </div>
    </div>

    {{-- Add Project Type Card --}}
    <div class="hl-card mb-5">
        <div class="hl-card-header">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add project type</h2>
        </div>
        <div class="hl-card-body">
            <form action="{{ route('project-types.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-7">
                    <label for="type-name" class="hl-label">Name</label>
                    <input id="type-name" name="name" class="hl-input" value="{{ old('name') }}" placeholder="e.g. Web Application" required maxlength="80">
                </div>
                <div class="sm:col-span-3">
                    <label for="type-position" class="hl-label">Order</label>
                    <input id="type-position" name="position" type="number" class="hl-input tabular-nums" value="{{ old('position', ($types->max('position') ?? 0) + 10) }}" min="0" max="9999" required>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="hl-btn hl-btn-primary w-full">Add</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Project Types Table --}}
    <div class="hl-table-wrap">
        <table class="hl-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Internal key</th>
                    <th>Projects</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($types as $type)
                    @php $formId = 'type-'.$type->id; @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-2">
                                <input form="{{ $formId }}" name="name" class="hl-input !py-1 !text-[13px] !w-72 shrink-0" value="{{ $type->name }}" required maxlength="80">
                                <input form="{{ $formId }}" name="position" type="number" class="hl-input !py-1 !text-[13px] !w-20 shrink-0 tabular-nums" value="{{ $type->position }}" min="0" max="9999" required title="Sort order">
                            </div>
                        </td>
                        <td>
                            <code class="font-mono text-xs text-zinc-600 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">{{ $type->key }}</code>
                        </td>
                        <td class="tabular-nums text-zinc-600 dark:text-zinc-400">{{ $type->projects_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <form id="{{ $formId }}" action="{{ route('project-types.update', $type) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Save</button>
                                </form>
                                <form action="{{ route('project-types.destroy', $type) }}" method="POST" class="inline" onsubmit="return confirm('Delete this project type?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40" @disabled($type->projects_count > 0)>Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
