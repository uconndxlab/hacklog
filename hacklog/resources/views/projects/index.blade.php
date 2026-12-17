@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    @include('projects.partials.projects-toolbar')

    {{-- Projects List --}}
    <div id="projects-list">
        @include('projects.partials.projects-list', [
            'projects' => $projects,
            'favoriteProjectIds' => $favoriteProjectIds,
            'filters' => $filters,
            'hasActiveFilters' => $hasActiveFilters,
        ])
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const search = document.getElementById('search');
    if (!search) return;

    // Esc clears the search input and re-triggers filtering
    search.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            if (search.value !== '') {
                search.value = '';
                htmx.trigger(search, 'search');
            }
        }
    });

    // Re-focus search after HTMX swaps (e.g., after star toggle)
    document.body.addEventListener('htmx:afterSwap', function (e) {
        if (e.detail.target && e.detail.target.id === 'projects-list') {
            const s = document.getElementById('search');
            if (s) s.focus();
        }
    });
})();
</script>
@endpush
