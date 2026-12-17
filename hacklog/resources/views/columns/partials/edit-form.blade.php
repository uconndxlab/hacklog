<tr id="column-{{ $column->id }}">
    <td colspan="4" class="!bg-zinc-50/80 dark:!bg-zinc-900/60">
        <form
            hx-put="{{ route('projects.columns.update', [$project, $column]) }}"
            hx-target="#column-{{ $column->id }}"
            hx-swap="outerHTML"
            class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            @csrf
            @method('PUT')

            <div class="md:col-span-2">
                <label for="position-{{ $column->id }}" class="hl-label !text-xs !mb-1">Position</label>
                <input
                    type="number"
                    class="hl-input !py-1.5 !text-[13px]"
                    id="position-{{ $column->id }}"
                    name="position"
                    value="{{ $column->position }}"
                    required
                    min="0">
            </div>

            <div class="md:col-span-5">
                <label for="name-{{ $column->id }}" class="hl-label !text-xs !mb-1">Name</label>
                <input
                    type="text"
                    class="hl-input !py-1.5 !text-[13px]"
                    id="name-{{ $column->id }}"
                    name="name"
                    value="{{ $column->name }}"
                    required>
            </div>

            <div class="md:col-span-2 pb-1.5">
                <div class="flex items-center gap-2">
                    <input
                        type="checkbox"
                        class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                        id="is_default-{{ $column->id }}"
                        name="is_default"
                        value="1"
                        {{ $column->is_default ? 'checked' : '' }}>
                    <label class="text-[13px] text-zinc-700 dark:text-zinc-200 cursor-pointer select-none m-0" for="is_default-{{ $column->id }}">
                        Default
                    </label>
                </div>
            </div>

            <div class="md:col-span-3 flex items-center md:justify-end gap-1.5">
                <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Save</button>
                <button
                    type="button"
                    class="hl-btn hl-btn-secondary hl-btn-sm"
                    hx-get="{{ route('projects.columns.index', $project) }}"
                    hx-target="#column-{{ $column->id }}"
                    hx-swap="outerHTML"
                    hx-select="#column-{{ $column->id }}">
                    Cancel
                </button>
            </div>
        </form>
    </td>
</tr>
