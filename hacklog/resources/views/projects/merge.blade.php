@extends('layouts.app')

@section('title', 'Move Tasks from ' . $project->name)

@section('content')
    <div class="max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('projects.edit', $project) }}" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 no-underline">&larr; Project settings</a>
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 mt-1.5 mb-1">Move tasks to another project</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 m-0">
                Move every task from <strong class="font-medium text-zinc-800 dark:text-zinc-200">{{ $project->name }}</strong> into another project's board. The source project remains unless you choose to delete it below.
            </p>
        </div>

        <div class="hl-card">
            <div class="hl-card-body space-y-5">
                <p class="text-sm text-zinc-700 dark:text-zinc-300 m-0 tabular-nums">
                    <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $taskCount }}</strong> {{ \Illuminate\Support\Str::plural('task', $taskCount) }} will be moved.
                </p>

                @if($targets->isEmpty())
                    <div class="hl-flash hl-flash-info !mb-0">There are no other projects available as a destination.</div>
                @else
                    <form id="mergeTasksForm" method="POST" action="{{ route('projects.merge.store', $project) }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="target_project_id" class="hl-label">Destination project</label>
                            <select class="hl-select @error('target_project_id') !border-red-500 @enderror" id="target_project_id" name="target_project_id" required>
                                <option value="">Choose a project...</option>
                                @foreach($targets as $target)
                                    <option value="{{ $target->id }}" @selected(old('target_project_id') == $target->id)>{{ $target->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="target_phase_id" class="hl-label">
                                Put all moved tasks in this phase <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span>
                            </label>
                            <select class="hl-select disabled:opacity-50 disabled:cursor-not-allowed @error('target_phase_id') !border-red-500 @enderror" id="target_phase_id" name="target_phase_id" disabled>
                                <option value="">No phase (leave tasks unassigned)</option>
                            </select>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">
                                When a phase is selected, every moved task will be assigned to it. Board columns with the same name are preserved; other tasks use the destination project's default column.
                            </p>
                        </div>

                        <div class="rounded-lg border border-red-200 dark:border-red-900/60 overflow-hidden">
                            <div class="px-4 py-2.5 bg-red-50/70 dark:bg-red-950/30 border-b border-red-200/80 dark:border-red-900/50">
                                <span class="text-xs font-semibold uppercase tracking-wider text-red-700 dark:text-red-300">Danger zone</span>
                            </div>
                            <div class="p-4">
                                <label class="flex items-start gap-2.5 cursor-pointer" for="delete_source_project">
                                    <input class="mt-0.5 rounded border-red-400 text-red-600 focus:ring-red-500"
                                           type="checkbox"
                                           value="1"
                                           id="delete_source_project"
                                           name="delete_source_project"
                                           @checked(old('delete_source_project'))>
                                    <span class="text-sm font-semibold text-red-700 dark:text-red-300">
                                        Delete “{{ $project->name }}” after moving its tasks
                                    </span>
                                </label>
                                <p class="text-xs text-red-600/90 dark:text-red-400/90 mt-2 mb-0">
                                    This permanently deletes the source project and its remaining project data, including phases, resources, shares, and project history. Moved tasks and their task history and attachments are kept.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <button id="moveTasksSubmit" type="submit" class="hl-btn hl-btn-primary" @disabled($taskCount === 0 && !old('delete_source_project'))>
                                Move {{ $taskCount }} {{ \Illuminate\Support\Str::plural('task', $taskCount) }}
                            </button>
                            <a href="{{ route('projects.edit', $project) }}" class="hl-btn hl-btn-secondary">Cancel</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const projectSelect = document.getElementById('target_project_id');
    const phaseSelect = document.getElementById('target_phase_id');
    const deleteSourceCheckbox = document.getElementById('delete_source_project');
    const submitButton = document.getElementById('moveTasksSubmit');
    if (!projectSelect || !phaseSelect) return;

    const oldPhaseId = @json(old('target_phase_id'));
    const taskCount = @json($taskCount);
    const taskLabel = @json(\Illuminate\Support\Str::plural('task', $taskCount));
    const phaseUrlTemplate = @json(route('projects.merge-target-phases', ['project' => $project->id, 'target' => '__TARGET__']));
    const sourceName = @json($project->name);
    const loadPhases = async (projectId, selectedPhase = '') => {
        phaseSelect.innerHTML = '<option value="">No phase (leave tasks unassigned)</option>';
        phaseSelect.disabled = !projectId;
        if (!projectId) return;

        try {
            const response = await fetch(phaseUrlTemplate.replace('__TARGET__', encodeURIComponent(projectId)), {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Unable to load phases');
            const phases = await response.json();
            phases.forEach(phase => {
                const option = document.createElement('option');
                option.value = phase.id;
                option.textContent = phase.name;
                option.selected = String(phase.id) === String(selectedPhase);
                phaseSelect.appendChild(option);
            });
            phaseSelect.disabled = false;
        } catch (error) {
            phaseSelect.innerHTML = '<option value="">Could not load phases</option>';
            phaseSelect.disabled = true;
        }
    };

    projectSelect.addEventListener('change', () => loadPhases(projectSelect.value));
    if (projectSelect.value) loadPhases(projectSelect.value, oldPhaseId);

    const updateSubmitButton = () => {
        submitButton.disabled = taskCount === 0 && !deleteSourceCheckbox.checked;
        if (taskCount === 0) {
            submitButton.textContent = deleteSourceCheckbox.checked ? 'Delete source project' : 'No tasks to move';
        } else {
            submitButton.textContent = deleteSourceCheckbox.checked
                ? `Move ${taskCount} ${taskLabel} and delete source project`
                : `Move ${taskCount} ${taskLabel}`;
        }
    };
    deleteSourceCheckbox.addEventListener('change', updateSubmitButton);
    updateSubmitButton();

    document.getElementById('mergeTasksForm').addEventListener('submit', event => {
        const targetName = projectSelect.options[projectSelect.selectedIndex]?.text;
        const confirmation = deleteSourceCheckbox.checked
            ? `Move all ${taskCount} tasks from “${sourceName}” to “${targetName}” and permanently delete the source project and its remaining data?`
            : `Move all ${taskCount} tasks from “${sourceName}” to “${targetName}”? The source project will remain.`;
        if (!confirm(confirmation)) {
            event.preventDefault();
        }
    });
});
</script>
@endpush
