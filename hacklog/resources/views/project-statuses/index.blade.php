@extends('layouts.app')

@section('title', 'Project Statuses')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Project Statuses</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $statuses->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Configure names, colors, ordering, and which statuses appear in day-to-day views.</p>
        </div>
    </div>

    {{-- Add Status Card --}}
    <div class="hl-card mb-5">
        <div class="hl-card-header">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add project status</h2>
        </div>
        <div class="hl-card-body">
            <form action="{{ route('project-statuses.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="status-name" class="hl-label">Name</label>
                    <input id="status-name" name="name" class="hl-input" value="{{ old('name') }}" placeholder="e.g. In Review" required maxlength="80">
                </div>
                <div class="sm:col-span-2">
                    <label for="status-color" class="hl-label">Color</label>
                    <input id="status-color" name="color" type="color" class="h-[34px] w-full rounded-md border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-1 cursor-pointer" value="{{ old('color', '#6c757d') }}" required>
                </div>
                <div class="sm:col-span-2">
                    <label for="status-position" class="hl-label">Order</label>
                    <input id="status-position" name="position" type="number" class="hl-input tabular-nums" value="{{ old('position', ($statuses->max('position') ?? 0) + 10) }}" min="0" max="9999" required>
                </div>
                <div class="sm:col-span-2 pb-1.5">
                    <label for="status-active-views" class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 dark:bg-zinc-900" id="status-active-views" name="show_in_active_views" value="1" @checked(old('show_in_active_views', true))>
                        <span class="text-xs font-medium text-zinc-700 dark:text-zinc-300 whitespace-nowrap">Active views</span>
                    </label>
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="hl-btn hl-btn-primary w-full">Add</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Statuses Table --}}
    <div class="hl-table-wrap">
        <table class="hl-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Internal key</th>
                    <th>Active views</th>
                    <th>Projects</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($statuses as $status)
                    @php $formId = 'status-'.$status->id; @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <div class="w-32 shrink-0">
                                    <span class="hl-status-pill max-w-full" style="--status-color: {{ $status->color }};" title="{{ $status->name }}">
                                        <span class="hl-status-pill-dot" aria-hidden="true"></span>
                                        <span class="truncate">{{ $status->name }}</span>
                                    </span>
                                </div>
                                <input form="{{ $formId }}" name="name" class="hl-input !py-1 !text-[13px] !w-56 shrink-0" value="{{ $status->name }}" required maxlength="80">
                                <input form="{{ $formId }}" name="color" type="color" class="h-7 w-9 shrink-0 rounded border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-0.5 cursor-pointer" value="{{ $status->color }}" required title="Badge color" oninput="this.closest('td')?.querySelector('.hl-status-pill')?.style.setProperty('--status-color', this.value)">
                                <input form="{{ $formId }}" name="position" type="number" class="hl-input !py-1 !text-[13px] !w-20 shrink-0 tabular-nums" value="{{ $status->position }}" min="0" max="9999" required title="Sort order">
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <code class="font-mono text-xs text-zinc-600 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded">{{ $status->key }}</code>
                            @if($status->is_system)
                                <span class="hl-badge hl-badge-indigo ml-1.5">Core</span>
                            @endif
                        </td>
                        <td>
                            <div class="form-check form-switch m-0">
                                <input form="{{ $formId }}" type="checkbox" class="form-check-input cursor-pointer" name="show_in_active_views" value="1" @checked($status->show_in_active_views) aria-label="Show {{ $status->name }} in dashboards and active views">
                            </div>
                        </td>
                        <td class="tabular-nums text-zinc-600 dark:text-zinc-400">{{ $status->projects_count }}</td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <form id="{{ $formId }}" action="{{ route('project-statuses.update', $status) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Save</button>
                                </form>
                                @unless($status->is_system)
                                    <form action="{{ route('project-statuses.destroy', $status) }}" method="POST" class="inline" onsubmit="return confirm('Delete this project status?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40" @disabled($status->projects_count > 0)>Delete</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-3 mb-0">
        Active views include personal and team dashboards and the default Projects list. Reports always include every status.
    </p>
@endsection
