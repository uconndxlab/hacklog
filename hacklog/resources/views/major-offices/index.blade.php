@extends('layouts.app')

@section('title', 'Top Level Schools or Major Offices')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Top Level Schools or Major Offices</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $majorOffices->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Reusable list for classifying projects.</p>
        </div>
    </div>

    {{-- Add Office Card --}}
    <div class="hl-card mb-5">
        <div class="hl-card-header">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Add school or major office</h2>
        </div>
        <div class="hl-card-body">
            <form
                action="{{ route('major-offices.store') }}"
                method="POST"
                class="flex flex-wrap items-end gap-3"
                hx-post="{{ route('major-offices.store') }}"
                hx-target="#major-office-rows"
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
                        placeholder="e.g. College of Engineering"
                        required>
                    @error('name')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                    @enderror
                </div>
                <div class="shrink-0">
                    <button type="submit" class="hl-btn hl-btn-primary">Add Office</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Offices Table Card --}}
    <div class="hl-card overflow-hidden">
        <div class="px-4 py-3 border-b border-zinc-200 dark:border-zinc-800">
            <label for="office-search" class="sr-only">Search offices</label>
            <input
                type="search"
                id="office-search"
                class="hl-input !py-1.5 !text-[13px] max-w-sm"
                placeholder="Search offices…"
                data-inventory-search="#major-offices-table"
                data-inventory-search-mode="rows"
                autocomplete="off">
        </div>
        <div class="overflow-x-auto">
            <table id="major-offices-table" class="hl-table inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col" class="col-projects">Projects</th>
                        <th scope="col" class="col-actions text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="major-office-rows">
                    @foreach($majorOffices as $office)
                        @include('major-offices.partials.office-row')
                    @endforeach
                </tbody>
            </table>
            <p class="text-zinc-500 dark:text-zinc-400 text-xs text-center py-6 m-0 d-none" data-inventory-search-empty>No matching offices.</p>
        </div>
    </div>
@endsection

@push('scripts')
    @include('partials.inventory-inline-edit-script')
@endpush
