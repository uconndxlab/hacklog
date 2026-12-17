@extends('layouts.app')

@section('title', 'Edit Tag')

@section('content')
    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 list-none p-0 m-0">
            <li>
                <a href="{{ route('tags.index') }}" class="hover:text-zinc-900 dark:hover:text-zinc-100 no-underline text-inherit">Tags</a>
            </li>
            <li aria-hidden="true" class="text-zinc-300 dark:text-zinc-600">/</li>
            <li class="text-zinc-900 dark:text-zinc-100 font-medium" aria-current="page">{{ $tag->name }}</li>
        </ol>
    </nav>

    <div class="max-w-lg">
        <div class="mb-6">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Edit Tag</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Update tag name or badge color.</p>
        </div>

        <div class="hl-card">
            <div class="hl-card-body p-5">
                <form action="{{ route('tags.update', $tag) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="hl-label">Tag Name</label>
                        <input
                            type="text"
                            class="hl-input @error('name') !border-red-500 @enderror"
                            id="name"
                            name="name"
                            value="{{ old('name', $tag->name) }}"
                            required>
                        @error('name')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="color" class="hl-label">Color (optional)</label>
                        <input
                            type="text"
                            class="hl-input font-mono @error('color') !border-red-500 @enderror"
                            id="color"
                            name="color"
                            value="{{ old('color', $tag->color) }}"
                            placeholder="#3366CC">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1.5 mb-0">Use hex format like #3366CC.</p>
                        @error('color')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="submit" class="hl-btn hl-btn-primary">Save Changes</button>
                        <a href="{{ route('tags.index') }}" class="hl-btn hl-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
