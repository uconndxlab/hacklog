@extends('layouts.app')

@section('title', 'Projects — Table')

@section('content')
    @include('projects.partials.projects-toolbar')

    @if($projects->isEmpty())
        @if($hasActiveFilters)
            <div class="hl-card px-6 py-10 text-center">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-1">No projects match your filters</h2>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">
                    Try adjusting your filters or
                    <a href="{{ route('projects.table', ['reset' => 1]) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">view all projects</a>.
                </p>
            </div>
        @else
            @include('partials.empty-state', ['message' => 'No projects found.'])
        @endif
    @else
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2 px-0.5">
            <p class="m-0 text-xs text-zinc-500 dark:text-zinc-400 flex items-center gap-1.5">
                <span>Tip: Hold</span>
                <kbd class="px-1.5 py-0.5 text-[11px] font-mono leading-none text-zinc-700 dark:text-zinc-300 bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded">Shift</kbd>
                <span>+ scroll to pan horizontally</span>
            </p>
            <div class="inline-flex items-center gap-1.5" role="group" aria-label="Scroll table horizontally">
                <button type="button"
                        id="projects-table-scroll-left"
                        class="hl-btn hl-btn-secondary hl-btn-sm !px-2"
                        aria-label="Scroll table left"
                        title="Scroll left">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12.5 8h-9M7 4.5 3.5 8 7 11.5"/>
                    </svg>
                </button>
                <button type="button"
                        id="projects-table-scroll-right"
                        class="hl-btn hl-btn-secondary hl-btn-sm !px-2"
                        aria-label="Scroll table right"
                        title="Scroll right">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3.5 8h9M9 4.5 12.5 8 9 11.5"/>
                    </svg>
                </button>
            </div>
        </div>

        <div id="projects-table-wrap" class="hl-table-wrap w-full overflow-x-auto">
            <table class="hl-table table-auto w-full">
                <thead>
                    <tr>
                        <th class="min-w-[140px] whitespace-nowrap">Status</th>
                        <th class="min-w-[260px] whitespace-nowrap">Project</th>
                        <th class="min-w-[140px] whitespace-nowrap">Type</th>
                        <th class="min-w-[220px] whitespace-nowrap">Department</th>
                        <th class="min-w-[180px] whitespace-nowrap">Office</th>
                        <th class="min-w-[140px] whitespace-nowrap">Affiliation</th>
                        <th class="min-w-[120px] text-right whitespace-nowrap">Grant</th>
                        <th class="min-w-[170px] whitespace-nowrap">
                            Team <span class="font-normal normal-case tracking-normal text-zinc-400 dark:text-zinc-500">explicit</span>
                        </th>
                        <th class="min-w-[180px] whitespace-nowrap">
                            Contributors <span class="font-normal normal-case tracking-normal text-zinc-400 dark:text-zinc-500">by tasks</span>
                        </th>
                        <th class="min-w-[220px] whitespace-nowrap">Tags</th>
                        <th class="min-w-[130px] whitespace-nowrap">Launch Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($projects as $project)
                        @php
                            $teamSharesByUser = $project->shares
                                ->where('shareable_type', 'user')
                                ->keyBy('shareable_id');

                            $team = $teamSharesByUser
                                ->map(fn($s) => $sharedUsers->get($s->shareable_id))
                                ->filter(fn($u) => $u && !$u->isClient())
                                ->unique('id')
                                ->sortBy(function ($member) use ($teamSharesByUser) {
                                    $share = $teamSharesByUser->get((string) $member->id);
                                    return [$share && $share->is_leader ? 0 : 1, $member->name];
                                });

                            $contributors = $project->columns
                                ->flatMap(fn($col) => $col->tasks)
                                ->flatMap(fn($task) => $task->users)
                                ->unique('id')
                                ->sortBy('name');
                        @endphp
                        <tr>
                            <td class="min-w-[140px] whitespace-nowrap">
                                <span class="hl-status-pill hl-status-pill-sm"
                                      style="--status-color: {{ $project->statusColor() }};">
                                    <span class="hl-status-pill-dot" aria-hidden="true"></span>
                                    <span>{{ $project->statusLabel() }}</span>
                                </span>
                            </td>
                            <td class="min-w-[260px]">
                                <a href="{{ route('projects.show', $project) }}"
                                   class="font-medium text-zinc-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 no-underline">
                                    {{ $project->name }}
                                </a>
                            </td>
                            <td class="min-w-[140px] text-xs whitespace-nowrap">
                                @if($project->projectTypeLabel())
                                    <span>{{ $project->projectTypeLabel() }}</span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="min-w-[220px] text-xs">
                                @if($project->department)
                                    <div class="text-zinc-800 dark:text-zinc-200">{{ $project->department->name }}</div>
                                    @if($project->nestedDepartment)
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $project->nestedDepartment->name }}</div>
                                    @endif
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="min-w-[180px] text-xs">
                                @if($project->majorOffice)
                                    <span>{{ $project->majorOffice->name }}</span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="min-w-[140px] text-xs whitespace-nowrap">
                                @if($project->uconnAffiliationLabel())
                                    <span>{{ $project->uconnAffiliationLabel() }}</span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="min-w-[120px] text-right text-xs tabular-nums whitespace-nowrap">
                                @if($project->grant_value !== null)
                                    <span class="font-medium">${{ number_format((float) $project->grant_value, 2) }}</span>
                                @elseif($project->has_grant)
                                    <span>Yes</span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                            <td class="min-w-[170px]">
                                @if($team->isEmpty())
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($team as $member)
                                            @php
                                                $parts = explode(' ', $member->name);
                                                $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                                                $share = $teamSharesByUser->get((string) $member->id);
                                                $isLeader = $share && $share->is_leader;
                                            @endphp
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-[11px] font-semibold {{ $isLeader ? 'bg-indigo-600 text-white' : 'bg-zinc-200 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-200' }}"
                                                  title="{{ $member->name }}{{ $isLeader ? ' (Project Leader)' : '' }}">
                                                {{ $initials }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="min-w-[180px]">
                                @if($contributors->isEmpty())
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($contributors as $member)
                                            @php
                                                $parts = explode(' ', $member->name);
                                                $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
                                            @endphp
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-[11px] font-medium bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300"
                                                  title="{{ $member->name }}">
                                                {{ $initials }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="min-w-[220px]">
                                @if($project->tags->isEmpty())
                                    <span class="text-xs text-zinc-400 dark:text-zinc-500">—</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($project->tags as $tag)
                                            <span class="hl-badge hl-badge-zinc !text-[11px] !py-0">{{ $tag->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="min-w-[130px] text-xs tabular-nums whitespace-nowrap">
                                @if($project->launch_date)
                                    <span class="{{ $project->launch_date->isPast() && !in_array($project->status, ['completed', 'archived']) ? 'text-red-600 dark:text-red-400 font-medium' : 'text-zinc-700 dark:text-zinc-300' }}">
                                        {{ $project->launch_date->format('M j, Y') }}
                                    </span>
                                @else
                                    <span class="text-zinc-400 dark:text-zinc-500">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const wrap = document.getElementById('projects-table-wrap');
        const btnLeft = document.getElementById('projects-table-scroll-left');
        const btnRight = document.getElementById('projects-table-scroll-right');
        if (!wrap || !btnLeft || !btnRight) return;

        const SCROLL_STEP = 360;

        const updateScrollButtons = () => {
            const maxScroll = Math.max(0, wrap.scrollWidth - wrap.clientWidth);
            btnLeft.disabled = wrap.scrollLeft <= 1;
            btnRight.disabled = wrap.scrollLeft >= maxScroll - 1;
        };

        btnLeft.addEventListener('click', () => {
            wrap.scrollBy({ left: -SCROLL_STEP, behavior: 'smooth' });
        });

        btnRight.addEventListener('click', () => {
            wrap.scrollBy({ left: SCROLL_STEP, behavior: 'smooth' });
        });

        wrap.addEventListener('scroll', updateScrollButtons, { passive: true });
        window.addEventListener('resize', updateScrollButtons, { passive: true });

        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(updateScrollButtons).observe(wrap);
        }

        updateScrollButtons();
    });
</script>
@endpush
