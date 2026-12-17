@php
    $hasTagErrors = $errors->has('tags') || $errors->has('tags.*') || $errors->has('new_tags');
@endphp

<div class="js-tag-picker" data-tag-picker>
    <label for="{{ $selectId }}" class="hl-label">Tags</label>

    <div class="hl-tag-picker d-none" data-tag-enhanced>
        <div class="hl-tag-picker-shell hl-input {{ $hasTagErrors ? '!border-red-500' : '' }}" data-tag-shell>
            <div class="hl-tag-chip-list" data-tag-chip-list></div>
            <input
                type="text"
                class="hl-tag-picker-input"
                data-tag-search-input
                placeholder="Type to search existing tags or create new"
                autocomplete="off"
                aria-label="Add tags">
        </div>
        <div class="hl-tag-suggestions list-group" data-tag-suggestions role="listbox" hidden></div>
        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Type to search existing tags. Press Enter or comma to add new tags.</p>
    </div>

    <select
        class="hl-select @error('tags') !border-red-500 @enderror"
        id="{{ $selectId }}"
        name="tags[]"
        multiple
        size="6"
        data-tag-select>
        @foreach($availableTags as $tag)
            <option value="{{ $tag->id }}" {{ in_array($tag->id, $selectedTagIds, true) ? 'selected' : '' }}>
                {{ $tag->name }}
            </option>
        @endforeach
    </select>

    <input
        type="text"
        class="hl-input mt-2 @error('new_tags') !border-red-500 @enderror"
        id="{{ $newTagsId }}"
        name="new_tags"
        value="{{ $newTagsValue }}"
        placeholder="Comma-separated, e.g. Security, Frontend"
        data-tag-new-input>

    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 mb-0">New tags are created automatically when you save.</p>

    @error('tags')
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
    @enderror
    @error('tags.*')
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
    @enderror
    @error('new_tags')
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
    @enderror
</div>
