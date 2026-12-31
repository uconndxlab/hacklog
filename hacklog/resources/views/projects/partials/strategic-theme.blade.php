@if($strategicThemes !== null)
    @php
        $originalTheme = $project?->strategic_theme_id;
        $selectedTheme = old('strategic_theme_id', $originalTheme);
        $unavailable = $selectedTheme !== null && $selectedTheme !== ''
            && ! $strategicThemes->contains(fn ($theme) => is_scalar($selectedTheme) && (string) $theme->id === (string) $selectedTheme);
        if ($unavailable) {
            $selectedTheme = $originalTheme;
        }
    @endphp
    <div>
        <label for="strategic_theme_id" class="hl-label">
            Strategic Theme <span class="font-normal text-zinc-400 dark:text-zinc-500">(optional)</span>
        </label>
        <select id="strategic_theme_id" name="strategic_theme_id" class="hl-select @error('strategic_theme_id') !border-red-500 @enderror">
            <option value="" @selected($selectedTheme === null)>No Strategic Theme</option>
            @foreach($strategicThemes as $theme)
                <option value="{{ $theme->id }}" @selected(is_scalar($selectedTheme) && (string) $selectedTheme === (string) $theme->id)>{{ $theme->name }}{{ $theme->active ? '' : ' (inactive)' }}</option>
            @endforeach
        </select>
        @if($strategicThemes->contains('active', false))
            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">This project can keep its inactive theme. Once removed, it cannot be reassigned until reactivated.</p>
        @endif
        @if($unavailable)
            <p role="alert" class="mt-1 text-sm text-red-600 dark:text-red-400">
                The selected theme is no longer available.
                {{ $originalTheme ? 'Your current assignment is still selected.' : 'No theme is selected.' }}
            </p>
        @endif
        @error('strategic_theme_id')
            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>
@endif
