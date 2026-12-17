@php
    $colorValue = old('color', $colorValue ?? '');
    $colorValue = is_string($colorValue) ? $colorValue : '';
    $isPreset = in_array($colorValue, \App\Models\Task::COLOR_PRESETS, true);
    $pickerId = $pickerId ?? 'task-color';
@endphp
<div class="task-color-picker" data-task-color-picker>
    <label class="hl-label">Color <span class="text-zinc-400 dark:text-zinc-500 font-normal">(optional)</span></label>
    <div class="flex items-center flex-wrap gap-2">
        <label class="task-color-option m-0" title="No color">
            <input type="radio"
                   name="color"
                   value=""
                   class="visually-hidden"
                   {{ $colorValue === '' ? 'checked' : '' }}>
            <span class="task-color-clear text-xs font-medium px-2 h-6 rounded-md border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">None</span>
        </label>

        @foreach(\App\Models\Task::COLOR_PRESETS as $hex)
            <label class="task-color-option m-0" title="{{ $hex }}">
                <input type="radio"
                       name="color"
                       value="{{ $hex }}"
                       class="visually-hidden"
                       {{ $colorValue === $hex ? 'checked' : '' }}>
                <span class="task-color-swatch task-color-swatch--picker hover:scale-110 transition-transform" style="background-color: {{ $hex }};"></span>
            </label>
        @endforeach

        <label class="task-color-option m-0" title="Custom color">
            <input type="radio"
                   name="color"
                   id="{{ $pickerId }}-custom-radio"
                   value="{{ ($colorValue !== '' && ! $isPreset) ? $colorValue : '' }}"
                   class="visually-hidden"
                   data-task-color-custom-radio
                   {{ ($colorValue !== '' && ! $isPreset) ? 'checked' : '' }}
                   {{ ($colorValue === '' || $isPreset) ? 'disabled' : '' }}>
            <span class="task-color-swatch task-color-swatch--picker {{ ($colorValue !== '' && ! $isPreset) ? '' : 'd-none' }}"
                  data-task-color-custom-swatch
                  style="background-color: {{ ($colorValue !== '' && ! $isPreset) ? $colorValue : '#6c757d' }};"></span>
        </label>

        <input type="color"
               id="{{ $pickerId }}-picker"
               class="h-7 w-9 rounded-md border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-0.5 cursor-pointer @error('color') !border-red-500 @enderror"
               value="{{ $colorValue !== '' ? $colorValue : '#6c757d' }}"
               title="Custom color"
               data-task-color-custom-picker
               aria-label="Custom color">
    </div>
    @error('color')
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 mb-0">{{ $message }}</p>
    @enderror
</div>
<script>
(function () {
    var roots = document.querySelectorAll('[data-task-color-picker]');
    var root = roots[roots.length - 1];
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    var customRadio = root.querySelector('[data-task-color-custom-radio]');
    var customSwatch = root.querySelector('[data-task-color-custom-swatch]');
    var picker = root.querySelector('[data-task-color-custom-picker]');
    if (!customRadio || !picker) return;

    function enableCustom(hex) {
        customRadio.disabled = false;
        customRadio.value = hex;
        customRadio.checked = true;
        if (customSwatch) {
            customSwatch.classList.remove('d-none');
            customSwatch.style.backgroundColor = hex;
        }
        picker.value = hex;
    }

    picker.addEventListener('input', function () {
        enableCustom(picker.value);
    });
})();
</script>
