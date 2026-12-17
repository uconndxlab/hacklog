@extends('layouts.app')

@section('title', 'AI Intake — ' . $project->name)

@section('content')
    <div class="max-w-4xl">
        @include('projects.partials.project-header')
        @include('projects.partials.project-nav', ['currentView' => 'intake'])

        {{-- New intake submission form --}}
        <section class="hl-card overflow-hidden mb-6">
            <div class="hl-card-header">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">AI Intake</h2>
            </div>
            <div class="hl-card-body">
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mb-3 leading-relaxed">
                    Paste meeting notes, an email, rough notes, or any project discussion below.
                    Hacklog AI will identify potential tasks for <strong class="text-zinc-800 dark:text-zinc-200">{{ $project->name }}</strong>.
                    Analysis runs in the background — nothing is created until you review and approve each proposal.
                </p>
                <form action="{{ route('projects.intake.store', $project) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <textarea
                            class="hl-textarea @error('input_text') border-red-500 dark:border-red-500 @enderror"
                            id="input_text"
                            name="input_text"
                            rows="10"
                            maxlength="5000"
                            placeholder="Paste meeting notes, email, Slack conversation, or project-related text here..."
                            required>{{ old('input_text') }}</textarea>
                        @error('input_text')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Analyze</button>
                </form>
            </div>
        </section>

        {{-- Recent intakes for this project --}}
        @if($recentIntakes->isNotEmpty())
            <section class="hl-card overflow-hidden">
                <div class="hl-card-header">
                    <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0">Recent Submissions</h2>
                    <span class="hl-badge hl-badge-zinc tabular-nums">{{ $recentIntakes->count() }}</span>
                </div>
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                    @foreach($recentIntakes as $intake)
                        @php
                            $statusBadge = match($intake->status) {
                                'ready'      => 'hl-badge-emerald',
                                'processing' => 'hl-badge-indigo',
                                'queued'     => 'hl-badge-zinc',
                                'failed'     => 'hl-badge-red',
                                default      => 'hl-badge-zinc',
                            };
                            $statusLabel = match($intake->status) {
                                'ready'      => 'Ready',
                                'processing' => 'Analyzing…',
                                'queued'     => 'Queued',
                                'failed'     => 'Failed',
                                default      => ucfirst($intake->status),
                            };
                        @endphp
                        <a href="{{ route('projects.intake.show', [$project, $intake]) }}"
                           class="block px-4 py-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors no-underline">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 mb-1 tabular-nums">
                                        {{ $intake->created_at->diffForHumans() }}
                                        @if($intake->user)
                                            &middot; {{ $intake->user->name }}
                                        @endif
                                    </div>
                                    <div class="text-sm text-zinc-800 dark:text-zinc-200 truncate">
                                        {{ $intake->sourcePreview(100) }}
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="hl-badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                                    @if($intake->status === 'ready')
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1 tabular-nums">
                                            @if($intake->pending_count > 0)
                                                {{ $intake->pending_count }} pending
                                            @endif
                                            @if($intake->approved_count > 0)
                                                &middot; {{ $intake->approved_count }} approved
                                            @endif
                                            @if($intake->dismissed_count > 0)
                                                &middot; {{ $intake->dismissed_count }} dismissed
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
