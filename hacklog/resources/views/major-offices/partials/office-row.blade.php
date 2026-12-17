@php $officeFormId = 'edit-office-'.$office->id; @endphp
<tr data-inline-edit data-search-name="{{ mb_strtolower($office->name) }}">
    <td>
        <div class="inventory-inline-name">
            <span data-inline-display class="font-medium text-zinc-900 dark:text-zinc-100">{{ $office->name }}</span>
            <input
                form="{{ $officeFormId }}"
                type="text"
                class="hl-input !py-1 !text-[13px]"
                data-inline-input
                name="name"
                value="{{ $office->name }}"
                required>
        </div>
    </td>
    <td class="col-projects tabular-nums text-zinc-600 dark:text-zinc-400">{{ $office->projects_count }}</td>
    <td class="col-actions text-right whitespace-nowrap">
        <form
            id="{{ $officeFormId }}"
            action="{{ route('major-offices.update', $office) }}"
            method="POST"
            class="d-none"
            hx-put="{{ route('major-offices.update', $office) }}"
            hx-target="closest tr"
            hx-swap="outerHTML">
            @csrf
            @method('PUT')
        </form>
        <span class="inventory-inline-toggle">
            <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-inline-start aria-label="Edit" title="Edit">
                @include('partials.pencil-icon')
            </button>
            <button type="submit" form="{{ $officeFormId }}" class="hl-btn hl-btn-primary hl-btn-sm" data-inline-save>Save</button>
        </span>
        <form
            action="{{ route('major-offices.destroy', $office) }}"
            method="POST"
            class="inline"
            hx-delete="{{ route('major-offices.destroy', $office) }}"
            hx-target="closest tr"
            hx-swap="delete"
            hx-confirm="Delete this school or major office?">
            @csrf
            @method('DELETE')
            <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">Delete</button>
        </form>
    </td>
</tr>
