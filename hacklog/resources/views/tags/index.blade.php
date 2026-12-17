@extends('layouts.app')

@section('title', 'Tags')

@section('content')
    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Tags</h1>
                <span class="hl-badge hl-badge-zinc tabular-nums">{{ $tags->count() }}</span>
            </div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Manage reusable tags for projects.</p>
        </div>
        <a href="{{ route('tags.create') }}" class="hl-btn hl-btn-primary hl-btn-sm">
            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M8 3v10M3 8h10"/>
            </svg>
            New Tag
        </a>
    </div>

    {{-- Tags Table --}}
    @if($tags->isEmpty())
        <div class="hl-card">
            <div class="py-12 text-center">
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mb-3">No tags yet.</p>
                <a href="{{ route('tags.create') }}" class="hl-btn hl-btn-primary hl-btn-sm">Create your first tag</a>
            </div>
        </div>
    @else
        <div class="hl-table-wrap">
            <table class="hl-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Color</th>
                        <th scope="col">Projects</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tags as $tag)
                        <tr>
                            <td>
                                <span class="hl-badge hl-badge-zinc">
                                    @if($tag->color)
                                        <span class="inline-block w-2 h-2 rounded-full shrink-0" style="background-color: {{ $tag->color }};"></span>
                                    @endif
                                    {{ $tag->name }}
                                </span>
                            </td>
                            <td>
                                @if($tag->color)
                                    <span class="inline-flex items-center gap-1.5 font-mono text-xs text-zinc-600 dark:text-zinc-300">
                                        <span class="inline-block w-3.5 h-3.5 rounded border border-zinc-300 dark:border-zinc-700 shrink-0" style="background-color: {{ $tag->color }};"></span>
                                        {{ $tag->color }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-600">—</span>
                                @endif
                            </td>
                            <td class="tabular-nums text-zinc-600 dark:text-zinc-400">{{ $tag->projects_count }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('tags.edit', $tag) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit</a>
                                    <form action="{{ route('tags.destroy', $tag) }}" method="POST" class="inline" onsubmit="return confirm('Delete this tag?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
