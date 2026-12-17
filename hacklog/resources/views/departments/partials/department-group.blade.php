<tbody id="department-group-{{ $department->id }}" data-department-group @class(['is-expanded' => !empty($expanded)])>
    @php
        $homeFormId = 'edit-department-'.$department->id;
        $nestedCount = $department->children_count ?? $department->children->count();
    @endphp
    <tr data-inline-edit data-department-home-row data-search-name="{{ mb_strtolower($department->name) }}" aria-expanded="{{ !empty($expanded) ? 'true' : 'false' }}">
        <td>
            <div class="flex items-center gap-2">
                <div class="inventory-inline-name">
                    <span data-inline-display class="font-medium text-zinc-900 dark:text-zinc-100">{{ $department->name }}</span>
                    <input
                        form="{{ $homeFormId }}"
                        type="text"
                        class="hl-input !py-1 !text-[13px]"
                        data-inline-input
                        name="name"
                        value="{{ $department->name }}"
                        required>
                </div>
                <span
                    class="text-xs text-zinc-400 dark:text-zinc-500 department-nested-toggle tabular-nums"
                    data-nested-toggle
                    aria-hidden="true">
                    ({{ $nestedCount }})
                </span>
            </div>
        </td>
        <td class="col-projects tabular-nums text-zinc-600 dark:text-zinc-400">{{ $department->projects_count }}</td>
        <td class="col-actions text-right whitespace-nowrap">
            <form
                id="{{ $homeFormId }}"
                action="{{ route('departments.update', $department) }}"
                method="POST"
                class="d-none"
                hx-put="{{ route('departments.update', $department) }}"
                hx-target="closest tbody"
                hx-swap="outerHTML">
                @csrf
                @method('PUT')
            </form>
            <span class="inventory-inline-toggle">
                <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-inline-start aria-label="Edit" title="Edit">
                    @include('partials.pencil-icon')
                </button>
                <button type="submit" form="{{ $homeFormId }}" class="hl-btn hl-btn-primary hl-btn-sm" data-inline-save>Save</button>
            </span>
            <form
                action="{{ route('departments.destroy', $department) }}"
                method="POST"
                class="inline"
                hx-delete="{{ route('departments.destroy', $department) }}"
                hx-target="closest tbody"
                hx-swap="delete"
                hx-confirm="Delete this department and its nested departments?">
                @csrf
                @method('DELETE')
                <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">Delete</button>
            </form>
        </td>
    </tr>

    @foreach($department->children as $nested)
        @php $nestedFormId = 'edit-nested-'.$nested->id; @endphp
        <tr class="bg-zinc-50/70 dark:bg-zinc-900/50" data-inline-edit data-nested-row data-search-name="{{ mb_strtolower($nested->name) }}">
            <td class="!pl-10">
                <div class="flex items-center gap-2">
                    <span class="text-zinc-400 dark:text-zinc-500">↳</span>
                    <div class="inventory-inline-name">
                        <span data-inline-display class="text-zinc-700 dark:text-zinc-300">{{ $nested->name }}</span>
                        <input
                            form="{{ $nestedFormId }}"
                            type="text"
                            class="hl-input !py-1 !text-[13px]"
                            data-inline-input
                            name="name"
                            value="{{ $nested->name }}"
                            required>
                    </div>
                </div>
            </td>
            <td class="col-projects tabular-nums text-zinc-600 dark:text-zinc-400">{{ $nested->nested_projects_count }}</td>
            <td class="col-actions text-right whitespace-nowrap">
                <form
                    id="{{ $nestedFormId }}"
                    action="{{ route('departments.nested.update', [$department, $nested]) }}"
                    method="POST"
                    class="d-none"
                    hx-put="{{ route('departments.nested.update', [$department, $nested]) }}"
                    hx-target="closest tbody"
                    hx-swap="outerHTML">
                    @csrf
                    @method('PUT')
                </form>
                <span class="inventory-inline-toggle">
                    <button type="button" class="hl-btn hl-btn-secondary hl-btn-sm" data-inline-start aria-label="Edit" title="Edit">
                        @include('partials.pencil-icon')
                    </button>
                    <button type="submit" form="{{ $nestedFormId }}" class="hl-btn hl-btn-primary hl-btn-sm" data-inline-save>Save</button>
                </span>
                <form
                    action="{{ route('departments.nested.destroy', [$department, $nested]) }}"
                    method="POST"
                    class="inline"
                    hx-delete="{{ route('departments.nested.destroy', [$department, $nested]) }}"
                    hx-target="closest tr"
                    hx-swap="delete"
                    hx-confirm="Delete this nested department?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="hl-btn hl-btn-ghost hl-btn-sm !text-red-600 dark:!text-red-400 hover:!bg-red-50 dark:hover:!bg-red-950/40">Delete</button>
                </form>
            </td>
        </tr>
    @endforeach

    <tr class="bg-zinc-50/70 dark:bg-zinc-900/50" data-nested-add>
        <td colspan="3" class="!pl-10 !pb-3.5">
            <form
                action="{{ route('departments.nested.store', $department) }}"
                method="POST"
                class="flex items-center gap-2 max-w-md"
                hx-post="{{ route('departments.nested.store', $department) }}"
                hx-target="closest tbody"
                hx-swap="outerHTML">
                @csrf
                <input
                    type="text"
                    class="hl-input !py-1 !text-[13px] flex-1"
                    name="name"
                    placeholder="Add nested department under {{ $department->name }}"
                    required>
                <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm shrink-0">Add nested</button>
            </form>
        </td>
    </tr>
</tbody>
