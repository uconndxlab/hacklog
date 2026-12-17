{{--
Task Dependency Picker

@param \Illuminate\Support\Collection $tasks
@param \Illuminate\Support\Collection $projects
@param array $selectedTaskIds
@param int $defaultProjectId
@param string $inputName
@param bool $isEdit
--}}

@php
    $pickerId = 'task-dependency-picker-' . md5(
        $inputName . microtime()
    );
@endphp

<div class="task-dependency-picker space-y-2" id="{{ $pickerId }}">
    {{-- Selected dependency cards --}}
    @include('tasks.partials.dependency-task-cards', [
        'tasks' => $dependencyTasks,
        'selectedTaskIds' => $selectedDependencyIds,
        'isEdit' => $isEdit
    ])

    {{-- Project filter + Search --}}
    <div>
        <label class="hl-label !text-xs !mb-1" for="{{ $pickerId }}-project">
            Filter by Project
        </label>
        <div class="task-dependency-picker-options flex flex-col sm:flex-row gap-2">
            <div class="sm:w-1/2">
                <select
                    id="{{ $pickerId }}-project"
                    class="hl-select !py-1.5 !text-[13px] dependency-picker-project">
                    @foreach($projects as $candidateProject)
                        <option
                            value="{{ $candidateProject->id }}"
                            {{ (string) $candidateProject->id === (string) $defaultProjectId ? 'selected' : '' }}>
                            {{ $candidateProject->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Search input --}}
            <div class="sm:w-1/2">
                <label class="visually-hidden" for="{{ $pickerId }}-search">
                    Search dependency tasks
                </label>

                <input
                    id="{{ $pickerId }}-search"
                    type="text"
                    class="hl-input !py-1.5 !text-[13px] dependency-picker-search"
                    placeholder="Search tasks by title or ID..."
                    autocomplete="off">
            </div>
        </div>
    </div>

    {{-- Candidate task list --}}
    <div
        class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-950 p-1.5 space-y-0.5 user-picker-list"
        style="max-height: 200px; overflow-y: auto">
        @forelse($tasks as $candidateTask)
            <div
                class="flex items-start gap-2 px-2 py-1.5 rounded hover:bg-zinc-100 dark:hover:bg-zinc-800/70 transition-colors dependency-picker-item"
                data-project-id="{{ $candidateTask->column->project_id }}"
                data-search-text="{{ strtolower('#' . $candidateTask->id . ' ' . $candidateTask->title) }}">
                <input
                    class="h-3.5 w-3.5 mt-0.5 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 shrink-0 cursor-pointer"
                    type="checkbox"
                    id="{{ $pickerId }}-task-{{ $candidateTask->id }}"
                    name="{{ $inputName }}"
                    value="{{ $candidateTask->id }}"
                    {{ in_array($candidateTask->id, $selectedTaskIds, true) ? 'checked' : '' }}>

                <label
                    class="w-full text-[13px] text-zinc-700 dark:text-zinc-200 cursor-pointer select-none m-0 leading-snug"
                    for="{{ $pickerId }}-task-{{ $candidateTask->id }}">
                    <span class="font-mono text-[11px] text-zinc-500 dark:text-zinc-400">#{{ $candidateTask->id }}</span>
                    <span class="mx-1 text-zinc-400">—</span>
                    {{ $candidateTask->title }}
                    <span class="text-xs text-zinc-400 dark:text-zinc-500">
                        · {{ $candidateTask->column->project->name }}
                    </span>
                </label>
            </div>
        @empty
            <div class="text-zinc-400 dark:text-zinc-500 text-xs text-center py-3">
                No available dependency tasks.
            </div>
        @endforelse

        <div
            class="dependency-picker-no-results text-zinc-400 dark:text-zinc-500 text-xs text-center py-3"
            style="display: none;">
            No matching tasks.
        </div>
    </div>
</div>

<script>
(() => {
    const picker = document.getElementById(@json($pickerId));
    if (!picker) return;

    const projectFilter = picker.querySelector('.dependency-picker-project');
    const searchInput = picker.querySelector('.dependency-picker-search');
    const items = Array.from(picker.querySelectorAll('.dependency-picker-item'));
    const noResults = picker.querySelector('.dependency-picker-no-results');

    function applyFilters() {
        const projectId = projectFilter.value;
        const searchTerms = searchInput.value
            .toLowerCase()
            .trim()
            .split(/\s+/)
            .filter(term => term.length > 0);

        let visibleCount = 0;

        items.forEach(item => {
            const matchesProject = item.dataset.projectId === projectId;
            const searchText = item.dataset.searchText;
            const matchesSearch = searchTerms.every(term => searchText.includes(term));
            const visible = matchesProject && matchesSearch;

            item.style.display = visible ? '' : 'none';
            if (visible) visibleCount++;
        });

        if (noResults) {
            noResults.style.display = visibleCount === 0 ? '' : 'none';
        }
    }

    projectFilter.addEventListener('change', applyFilters);
    searchInput.addEventListener('input', applyFilters);

    // Apply the current-project default immediately.
    applyFilters();
})();
</script>
