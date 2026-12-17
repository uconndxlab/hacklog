@extends('layouts.app')

@section('title', 'Departments')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Departments</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $departments->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Add and remove departments. Each can have nested departments used on projects.</p>
        </div>
    </div>

    {{-- Add Department Card --}}
    <div class="hl-card mb-5">
        <div class="hl-card-header">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add department</h2>
        </div>
        <div class="hl-card-body">
            <form
                action="{{ route('departments.store') }}"
                method="POST"
                class="flex flex-wrap items-end gap-3"
                hx-post="{{ route('departments.store') }}"
                hx-target="#departments-table"
                hx-swap="beforeend"
                hx-on::after-request="if(event.detail.xhr.status >= 200 && event.detail.xhr.status < 300) this.reset()">
                @csrf
                <div class="flex-1 min-w-[240px]">
                    <label for="name" class="hl-label">Name</label>
                    <input
                        type="text"
                        class="hl-input @error('name') !border-red-500 @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="e.g. Information Technology"
                        required>
                    @error('name')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>
                <div class="shrink-0">
                    <button type="submit" class="hl-btn hl-btn-primary">Add Department</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Departments Table Card --}}
    <div class="hl-card overflow-hidden">
        <div class="px-4 py-3 border-b border-zinc-200 dark:border-zinc-800">
            <label for="department-search" class="sr-only">Search departments</label>
            <input
                type="search"
                id="department-search"
                class="hl-input !py-1.5 !text-[13px] max-w-sm"
                placeholder="Search departments…"
                data-inventory-search="#departments-table"
                data-inventory-search-mode="groups"
                autocomplete="off">
        </div>
        <div class="overflow-x-auto">
            <table id="departments-table" class="hl-table inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Department</th>
                        <th scope="col" class="col-projects">Projects</th>
                        <th scope="col" class="col-actions text-right">Actions</th>
                    </tr>
                </thead>
                @foreach($departments as $department)
                    @include('departments.partials.department-group')
                @endforeach
            </table>
            <p class="text-zinc-500 dark:text-zinc-400 text-xs text-center py-6 m-0 d-none" data-inventory-search-empty>No matching departments.</p>
        </div>
    </div>
@endsection

@push('scripts')
    @include('partials.inventory-inline-edit-script')
@endpush
