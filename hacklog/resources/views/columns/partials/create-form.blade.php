<div class="hl-card">
    <div class="hl-card-body">
        <h5 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mb-3 mt-0">Create Column</h5>
        <form
            hx-post="{{ route('projects.columns.store', $project) }}"
            hx-target="#columns-list"
            hx-swap="beforeend"
            hx-on::after-request="if(event.detail.successful) { this.closest('#create-form-container').innerHTML = ''; document.getElementById('empty-state')?.remove(); }"
            class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                <div class="md:col-span-3">
                    <label for="position" class="hl-label !text-xs">Position</label>
                    <input
                        type="number"
                        class="hl-input !py-1.5 !text-[13px]"
                        id="position"
                        name="position"
                        value="{{ $project->columns->max('position') + 1 ?? 0 }}"
                        required
                        min="0">
                    <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-1 mb-0">Lower numbers appear first</p>
                </div>

                <div class="md:col-span-6">
                    <label for="name" class="hl-label !text-xs">Name</label>
                    <input
                        type="text"
                        class="hl-input !py-1.5 !text-[13px]"
                        id="name"
                        name="name"
                        required>
                </div>

                <div class="md:col-span-3 md:pt-7">
                    <div class="flex items-center gap-2">
                        <input
                            type="checkbox"
                            class="h-4 w-4 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                            id="is_default"
                            name="is_default"
                            value="1">
                        <label class="text-[13px] text-zinc-700 dark:text-zinc-200 cursor-pointer select-none m-0" for="is_default">
                            Default
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm">Create</button>
                <button
                    type="button"
                    class="hl-btn hl-btn-secondary hl-btn-sm"
                    onclick="this.closest('#create-form-container').innerHTML = ''">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>
