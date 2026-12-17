{{--
    User Picker Component

    @param \Illuminate\Database\Eloquent\Collection $users - Collection of users to display
    @param array $selectedUserIds - Array of selected user IDs
    @param string $inputName - Name attribute for the checkboxes (e.g. 'assignees[]')
--}}

@php
    $pickerId = 'user-picker-' . md5($inputName . microtime());
@endphp

<div class="user-picker space-y-2" id="{{ $pickerId }}">
    {{-- Search input --}}
    <div>
        <input
            type="text"
            class="hl-input !py-1.5 !text-[13px] user-picker-search"
            placeholder="Search to assign..."
            autocomplete="off">
    </div>

    {{-- User list --}}
    <div class="rounded-md border border-zinc-200 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-950 p-1.5 space-y-0.5 user-picker-list" style="max-height: 200px; overflow-y: auto;">
        @foreach($users as $user)
            <div class="flex items-center gap-2 px-2 py-1.5 rounded hover:bg-zinc-100 dark:hover:bg-zinc-800/70 transition-colors user-picker-item" data-user-name="{{ $user->searchText() }}">
                <input
                    class="h-3.5 w-3.5 rounded border-zinc-300 dark:border-zinc-700 text-indigo-600 focus:ring-indigo-500 shrink-0 cursor-pointer"
                    type="checkbox"
                    id="{{ $inputName }}_{{ $user->id }}"
                    name="{{ $inputName }}"
                    value="{{ $user->id }}"
                    {{ in_array($user->id, $selectedUserIds) ? 'checked' : '' }}>
                <label class="w-full text-[13px] text-zinc-700 dark:text-zinc-200 cursor-pointer select-none m-0" for="{{ $inputName }}_{{ $user->id }}">
                    {{ $user->name }}
                    @if(!empty($user->nicknames))
                        <span class="text-zinc-400 dark:text-zinc-500 text-xs">({{ $user->nicknamesAsString() }})</span>
                    @endif
                </label>
            </div>
        @endforeach
    </div>
</div>

<script>
(function() {
    const picker = document.getElementById('{{ $pickerId }}');
    const searchInput = picker.querySelector('.user-picker-search');
    const userItems = picker.querySelectorAll('.user-picker-item');

    searchInput.addEventListener('input', function() {
        const searchTerms = this.value.toLowerCase().trim().split(/\s+/).filter(term => term.length > 0);
        
        userItems.forEach(function(item) {
            const userName = item.getAttribute('data-user-name');
            
            if (searchTerms.length === 0) {
                // No search terms - show all
                item.style.display = '';
            } else {
                // Check if all search terms are found in the user name
                const allTermsMatch = searchTerms.every(term => userName.includes(term));
                item.style.display = allTermsMatch ? '' : 'none';
            }
        });
    });
})();
</script>
