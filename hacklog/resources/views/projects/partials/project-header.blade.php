{{--
    Project Header Component
    Displays project identity consistently across all project pages
    @param \App\Models\Project $project
--}}
<div class="mb-4">
    <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mb-2">{{ $project->name }}</h1>
    <div class="flex items-center gap-2 flex-wrap">
        @php
            $canChangeProjectStatus = auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isTeam());
            $headerStatusDefinitions = \App\Models\Project::statusDefinitions();
        @endphp
        @if($canChangeProjectStatus)
            <div class="relative inline-block" data-project-status-picker
                 data-status-url="{{ route('projects.status.move', $project) }}"
                 data-csrf="{{ csrf_token() }}">
                <button type="button"
                        class="hl-status-pill"
                        style="--status-color: {{ $project->statusColor() }};"
                        aria-haspopup="true" aria-expanded="false" data-status-toggle>
                    <span class="hl-status-pill-dot" aria-hidden="true"></span>
                    <span data-status-label>{{ $project->statusLabel() }}</span>
                    <svg class="w-3 h-3 opacity-60 shrink-0" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 4.5l3 3 3-3" />
                    </svg>
                </button>
                <div class="absolute top-full left-0 mt-1.5 p-1 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-lg shadow-lg min-w-[10.5rem]"
                     style="display:none; z-index:1050;" data-status-menu>
                    @foreach($headerStatusDefinitions as $statusDefinition)
                        <button type="button"
                                class="flex items-center gap-2 w-full text-left px-2.5 py-1.5 rounded-md text-xs font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 border-0 bg-transparent cursor-pointer transition-colors"
                                data-status-option
                                data-status="{{ $statusDefinition->key }}"
                                data-label="{{ $statusDefinition->name }}"
                                data-color="{{ $statusDefinition->color }}">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $statusDefinition->color }}"></span>
                            <span>{{ $statusDefinition->name }}</span>
                        </button>
                    @endforeach
                </div>
                <span class="sr-only" role="status" aria-live="polite" data-status-feedback></span>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-project-status-picker]').forEach(picker => {
                    const toggle = picker.querySelector('[data-status-toggle]');
                    const menu = picker.querySelector('[data-status-menu]');
                    const feedback = picker.querySelector('[data-status-feedback]');
                    const closeMenu = () => {
                        menu.style.display = 'none';
                        toggle.setAttribute('aria-expanded', 'false');
                    };

                    toggle.addEventListener('click', () => {
                        const isOpen = menu.style.display !== 'none';
                        menu.style.display = isOpen ? 'none' : 'block';
                        toggle.setAttribute('aria-expanded', String(!isOpen));
                    });

                    picker.querySelectorAll('[data-status-option]').forEach(option => {
                        option.addEventListener('click', async () => {
                            closeMenu();
                            toggle.disabled = true;
                            feedback.textContent = 'Saving project status';
                            try {
                                const response = await fetch(picker.dataset.statusUrl, {
                                    method: 'PATCH',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': picker.dataset.csrf,
                                    },
                                    body: JSON.stringify({ status: option.dataset.status }),
                                });
                                if (!response.ok) throw new Error('Unable to update status');
                                const labelEl = toggle.querySelector('[data-status-label]');
                                if (labelEl) {
                                    labelEl.textContent = option.dataset.label;
                                } else {
                                    toggle.textContent = option.dataset.label;
                                }
                                toggle.style.setProperty('--status-color', option.dataset.color);
                                feedback.textContent = 'Project status saved';
                            } catch (error) {
                                feedback.textContent = 'Could not save project status';
                            } finally {
                                toggle.disabled = false;
                            }
                        });
                    });

                    document.addEventListener('click', event => {
                        if (!picker.contains(event.target)) closeMenu();
                    });
                    document.addEventListener('keydown', event => {
                        if (event.key === 'Escape') closeMenu();
                    });
                });
            });
            </script>
        @else
            <span class="hl-status-pill" style="--status-color: {{ $project->statusColor() }};">
                <span class="hl-status-pill-dot" aria-hidden="true"></span>
                <span>{{ $project->statusLabel() }}</span>
            </span>
        @endif

        <span class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
            Created {{ $project->created_at->format('M j, Y') }}
        </span>

        @foreach($project->tags as $tag)
            <span class="hl-badge hl-badge-zinc">
                {{ $tag->name }}
            </span>
        @endforeach

        @if($project->projectTypeLabel())
            <span class="hl-badge hl-badge-indigo">{{ $project->projectTypeLabel() }}</span>
        @endif
    </div>
</div>
