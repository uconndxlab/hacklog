<tr id="column-{{ $column->id }}">
    <td class="tabular-nums text-zinc-500 dark:text-zinc-400">{{ $column->position }}</td>
    <td class="font-medium text-zinc-900 dark:text-zinc-100">{{ $column->name }}</td>
    <td>
        @if($column->is_default)
            <span class="hl-badge hl-badge-indigo">Default</span>
        @endif
    </td>
    <td class="text-right whitespace-nowrap">
        <div class="inline-flex items-center gap-1.5">
            <button
                type="button"
                class="hl-btn hl-btn-secondary hl-btn-sm"
                hx-get="{{ route('projects.columns.edit', [$project, $column]) }}"
                hx-target="#column-{{ $column->id }}"
                hx-swap="outerHTML">
                Edit
            </button>
            <button
                type="button"
                class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400"
                hx-delete="{{ route('projects.columns.destroy', [$project, $column]) }}"
                hx-target="#column-{{ $column->id }}"
                hx-swap="delete"
                hx-confirm="Are you sure you want to delete this column?">
                Delete
            </button>
        </div>
    </td>
</tr>
