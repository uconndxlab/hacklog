@extends('layouts.app')

@section('title', 'Strategic Themes')

@push('styles')
    <style>
        @media (min-width: 40rem) {
            .theme-form-fields {
                grid-template-columns: minmax(0, 3fr) minmax(8rem, 1fr);
            }
        }
    </style>
@endpush

@section('content')
    <div class="mb-5">
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Strategic Themes</h1>
            <span class="hl-badge hl-badge-zinc tabular-nums">{{ $themes->count() }}</span>
        </div>
        <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Inactive themes stay on their current projects and cannot be assigned to new ones.</p>
    </div>

    @foreach([null, ...$themes] as $theme)
        @php
            $key = (string) ($theme?->id ?? 'new');
            $retry = old('form_key') === $key;
            $active = $retry ? old('active') : ($theme?->active ?? true);
        @endphp
        <div class="hl-card mb-5">
            <div class="hl-card-header">
                <h2 class="min-w-0 break-words text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">
                    {{ $theme?->name ?? 'Add strategic theme' }}
                </h2>
                @if($theme)
                    <span class="hl-badge hl-badge-zinc shrink-0 tabular-nums">{{ $theme->projects_count }} {{ Str::plural('project', $theme->projects_count) }}</span>
                @endif
            </div>
            <div class="hl-card-body">
                <form method="POST" action="{{ $theme ? route('strategic-themes.update', $theme) : route('strategic-themes.store') }}"
                      class="space-y-4">
                    @csrf
                    @if($theme)
                        @method('PUT')
                    @endif
                    <input type="hidden" name="form_key" value="{{ $key }}">
                    <div class="theme-form-fields grid grid-cols-1 items-start gap-4">
                        <div class="min-w-0">
                            <label class="hl-label" for="name-{{ $key }}">Name</label>
                            <input id="name-{{ $key }}" class="hl-input" name="name" required maxlength="255"
                                   placeholder="e.g. Student Success"
                                   value="{{ $retry && is_string(old('name')) ? old('name') : $theme?->name }}">
                            @if($retry)
                                @error('name')
                                    <p class="text-sm text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                        <div class="min-w-0">
                            <label class="hl-label" for="active-{{ $key }}">Status</label>
                            <select id="active-{{ $key }}" name="active" class="hl-select">
                                <option value="1" @selected($active)>Active</option>
                                <option value="0" @selected(!$active)>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="hl-label" for="description-{{ $key }}">Description <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span></label>
                        <textarea id="description-{{ $key }}" class="hl-textarea" name="description" rows="3" maxlength="16000"
                                  placeholder="Describe the goal and which projects belong to this theme.">{{ $retry ? (is_string(old('description')) ? old('description') : '') : $theme?->description }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">{{ $theme ? 'Save changes' : 'Add strategic theme' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
