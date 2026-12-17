@extends('layouts.app')

@section('title', $project->name . ' - Resources')

@section('content')
    @include('projects.partials.project-header')
    @include('projects.partials.project-nav', ['currentView' => 'resources'])

    {{-- Page Actions --}}
    <div class="flex items-center justify-between gap-4 mb-5">
        <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 tabular-nums">
            {{ $resources->count() }} {{ Str::plural('resource', $resources->count()) }}
        </span>
        <a href="{{ route('projects.resources.create', $project) }}" class="hl-btn hl-btn-primary hl-btn-sm">Add Resource</a>
    </div>

    @if($resources->isEmpty())
        @include('partials.empty-state', [
            'message' => 'No resources yet. Add curated links and notes to create a knowledge hub for this project.',
            'actionUrl' => route('projects.resources.create', $project),
            'actionText' => 'Add your first resource'
        ])
    @else
        <div class="hl-card overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800/80">
            @foreach($resources as $resource)
                <div class="p-4 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30 transition-colors">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 mb-1.5">
                                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">{{ $resource->title }}</h2>
                                <span class="hl-badge {{ $resource->type === 'link' ? 'hl-badge-indigo' : 'hl-badge-zinc' }} !text-[11px]">
                                    {{ ucfirst($resource->type) }}
                                </span>
                            </div>

                            @if($resource->type === 'link')
                                <div>
                                    <a href="{{ $resource->url }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline break-all"
                                       title="{{ $resource->url }}">
                                        <span>{{ $resource->url }}</span>
                                        <svg class="w-3 h-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M6.5 3.5H3.5a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1v-3"/>
                                            <path d="M9.5 2.5h4v4M13.5 2.5 7.5 8.5"/>
                                        </svg>
                                    </a>
                                </div>
                            @else
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed">
                                    {{ $resource->getExcerpt(150) }}
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <div class="inline-flex items-center gap-1">
                                @if($resource->canMoveUp())
                                    <form action="{{ route('projects.resources.move-up', [$project, $resource]) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm !px-2" title="Move up" aria-label="Move up">↑</button>
                                    </form>
                                @else
                                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm !px-2" disabled aria-label="Move up">↑</button>
                                @endif

                                @if($resource->canMoveDown())
                                    <form action="{{ route('projects.resources.move-down', [$project, $resource]) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm !px-2" title="Move down" aria-label="Move down">↓</button>
                                    </form>
                                @else
                                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm !px-2" disabled aria-label="Move down">↓</button>
                                @endif
                            </div>

                            <a href="{{ route('projects.resources.edit', [$project, $resource]) }}" class="hl-btn hl-btn-secondary hl-btn-sm">Edit</a>

                            <form action="{{ route('projects.resources.destroy', [$project, $resource]) }}" method="POST" class="m-0" onsubmit="return confirm('Are you sure you want to delete this resource?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">Delete</button>
                            </form>
                        </div>
                    </div>

                    @if($resource->type === 'note' && $resource->content)
                        <details class="mt-3">
                            <summary class="text-xs font-medium text-indigo-600 dark:text-indigo-400 cursor-pointer select-none">View full content</summary>
                            <div class="mt-2 p-3.5 rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/70 text-sm text-zinc-700 dark:text-zinc-300 trix-content">
                                {!! $resource->content !!}
                            </div>
                        </details>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-5">
        <a href="{{ route('projects.show', $project) }}" class="hl-btn hl-btn-secondary hl-btn-sm">← Back to Project</a>
    </div>

    @push('styles')
    <style>
        .trix-content {
            line-height: 1.65;
        }
        .trix-content h1 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-top: 0.75rem;
            margin-bottom: 0.5rem;
        }
        .trix-content p {
            margin-bottom: 0.5rem;
        }
        .trix-content ul, .trix-content ol {
            margin-bottom: 0.5rem;
            padding-left: 1.5rem;
        }
        .trix-content blockquote {
            border-left: 2px solid #d4d4d8;
            padding-left: 0.75rem;
            margin-left: 0;
            color: #71717a;
        }
        html.theme-dark .trix-content blockquote {
            border-left-color: #3f3f46;
            color: #a1a1aa;
        }
    </style>
    @endpush
@endsection
