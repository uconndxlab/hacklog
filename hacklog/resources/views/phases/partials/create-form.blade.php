<form action="{{ route('projects.phases.store', $project) }}" method="POST" class="space-y-4">
    @csrf
    <div>
        <label for="phase-name" class="hl-label">Phase Name</label>
        <input type="text" class="hl-input" id="phase-name" name="name" value="{{ old('name') }}" required>
    </div>
    <div>
        <label for="phase-description" class="hl-label">Description</label>
        <input id="phase-description" type="hidden" name="description" value="{{ old('description') }}">
        <trix-editor input="phase-description"></trix-editor>
    </div>
    <div>
        <label for="phase-status" class="hl-label">Status</label>
        <select class="hl-select" id="phase-status" name="status" required>
            <option value="planned" {{ old('status', 'planned') === 'planned' ? 'selected' : '' }}>Planned</option>
            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
        </select>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div>
            <label for="phase-start-date" class="hl-label">Start Date</label>
            <input type="date" class="hl-input" id="phase-start-date" name="start_date" value="{{ old('start_date') }}">
        </div>
        <div>
            <label for="phase-end-date" class="hl-label">End Date</label>
            <input type="date" class="hl-input" id="phase-end-date" name="end_date" value="{{ old('end_date') }}">
        </div>
    </div>
    <div class="flex items-center justify-end gap-2 pt-2 border-t border-zinc-200 dark:border-zinc-800">
        <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Create Phase</button>
    </div>
</form>
