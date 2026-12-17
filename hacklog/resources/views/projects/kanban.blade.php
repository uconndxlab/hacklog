@extends('layouts.app')

@section('title', 'Projects — Board')

@section('content')
    @include('projects.partials.projects-toolbar')

    <div class="board-container flex gap-4 overflow-x-auto pb-4 items-start" id="project-kanban" aria-label="Projects by status">
        @foreach($statuses as $status)
            @php($cards = $projectsByStatus->get($status->key, collect()))
            <div class="board-column-wrapper shrink-0 w-72 sm:w-80">
                <section class="hl-card h-full board-column overflow-hidden flex flex-col" data-status="{{ $status->key }}" aria-label="{{ $status->name }} projects">
                    <header class="hl-card-header bg-zinc-50/80 dark:bg-zinc-900/60">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $status->color }}"></span>
                            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 m-0 truncate">{{ $status->name }}</h2>
                        </div>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums shrink-0 project-kanban-count">{{ $cards->count() }} {{ Str::plural('project', $cards->count()) }}</span>
                    </header>
                    <div class="p-2.5 space-y-2 min-h-[120px] project-kanban-cards" @if($canMoveProjects) data-drop-status="{{ $status->key }}" @endif>
                        @forelse($cards as $project)
                            <article class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-3 hover:border-zinc-300 dark:hover:border-zinc-700 transition-colors project-kanban-card {{ $canMoveProjects ? 'cursor-grab active:cursor-grabbing' : '' }}"
                                     data-project-id="{{ $project->id }}"
                                     @if($canMoveProjects) draggable="true" @endif>
                                <h3 class="text-sm font-semibold m-0 mb-1.5 leading-snug">
                                    <a class="text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline" href="{{ route('projects.show', $project) }}">{{ $project->name }}</a>
                                </h3>
                                <div class="space-y-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                    @if($project->department)
                                        <div>{{ $project->department->name }}@if($project->nestedDepartment) / {{ $project->nestedDepartment->name }}@endif</div>
                                    @endif
                                    @if($project->laneLabel())<div>Lane: {{ $project->laneLabel() }}</div>@endif
                                    @php($lead = $project->shares->first(fn ($share) => $share->is_leader && $share->shareable_type === 'user')?->user)
                                    @if($lead)<div>Lead: {{ $lead->name }}</div>@endif
                                    @if($project->projectTypeLabel())<div>{{ $project->projectTypeLabel() }}</div>@endif
                                    @if($project->launch_date)<div class="tabular-nums">Launch {{ $project->launch_date->format('M j, Y') }}</div>@endif
                                </div>
                                @if($project->tags->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 mt-2">
                                        @foreach($project->tags as $tag)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium text-white"
                                                  style="background-color: {{ $tag->color ?? '#52525b' }}">{{ $tag->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @empty
                            <div class="text-zinc-400 dark:text-zinc-500 text-center py-8 text-xs project-kanban-empty">No projects in this column</div>
                        @endforelse
                    </div>
                </section>
            </div>
        @endforeach
    </div>

    @if($canMoveProjects)
    <div id="project-kanban-feedback" class="sr-only" role="status" aria-live="polite"></div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const board = document.getElementById('project-kanban');
        let dragged = null;
        board.querySelectorAll('.project-kanban-card[draggable="true"]').forEach(card => {
            card.addEventListener('dragstart', event => {
                dragged = card;
                card.classList.add('dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', card.dataset.projectId);
            });
            card.addEventListener('dragend', () => {
                card.classList.remove('dragging');
                dragged = null;
                board.querySelectorAll('.board-column.drop-target').forEach(column => column.classList.remove('drop-target'));
            });
        });

        board.querySelectorAll('[data-drop-status]').forEach(target => {
            target.addEventListener('dragover', event => {
                event.preventDefault();
                target.closest('.board-column').classList.add('drop-target');
            });
            target.addEventListener('dragleave', event => {
                if (!target.contains(event.relatedTarget)) target.closest('.board-column').classList.remove('drop-target');
            });
            target.addEventListener('drop', async event => {
                event.preventDefault();
                target.closest('.board-column').classList.remove('drop-target');
                if (!dragged || dragged.closest('[data-drop-status]') === target) return;

                const card = dragged;
                const previous = card.parentElement;
                const previousEmpty = previous.querySelector('.project-kanban-empty');
                const destinationEmpty = target.querySelector('.project-kanban-empty');
                card.remove();
                if (previousEmpty && previous.querySelectorAll('.project-kanban-card').length === 0) previousEmpty.hidden = false;
                if (destinationEmpty) destinationEmpty.hidden = true;
                target.appendChild(card);
                updateCounts();

                try {
                    const response = await fetch(@json(url('/projects')) + '/' + card.dataset.projectId + '/status', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ status: target.dataset.dropStatus })
                    });
                    if (!response.ok) throw new Error('Could not update project status.');
                    const result = await response.json();
                    document.getElementById('project-kanban-feedback').textContent = 'Project moved to ' + result.status + '.';
                } catch (error) {
                    card.remove();
                    if (destinationEmpty) destinationEmpty.hidden = false;
                    previous.appendChild(card);
                    if (previousEmpty) previousEmpty.hidden = true;
                    updateCounts();
                    document.getElementById('project-kanban-feedback').textContent = error.message;
                }
            });
        });

        function updateCounts() {
            board.querySelectorAll('.board-column').forEach(column => {
                const count = column.querySelectorAll('.project-kanban-card').length;
                column.querySelector('.project-kanban-count').textContent = count + ' ' + (count === 1 ? 'project' : 'projects');
            });
        }
    });
    </script>
    @endif
@endsection
