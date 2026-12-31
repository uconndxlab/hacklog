@php
    $filterQuery = function (array $except = []) {
        return array_filter(
            request()->except(array_merge(['page'], $except)),
            fn ($value) => $value !== null && $value !== ''
        );
    };

    $chips = [];
    $themeFilter = request()->query('theme');
    if (is_string($themeFilter) && $themeFilter !== '') {
        $chips[] = ['label' => $themeLabels[$themeFilter] ?? 'Unknown theme', 'url' => route('reports.index', $filterQuery(['theme']))];
    }
    if (request()->filled('status') && isset($statusLabels[request('status')])) {
        $chips[] = ['label' => $statusLabels[request('status')], 'url' => route('reports.index', $filterQuery(['status']))];
    }
    if (request()->filled('type') && isset($typeLabels[request('type')])) {
        $chips[] = ['label' => $typeLabels[request('type')], 'url' => route('reports.index', $filterQuery(['type']))];
    }
    if (request()->filled('department')) {
        $deptName = $departments->firstWhere('id', (int) request('department'))?->name ?? 'Department';
        $chips[] = ['label' => $deptName, 'url' => route('reports.index', $filterQuery(['department']))];
    }
    if (request()->filled('office')) {
        $officeName = $offices->firstWhere('id', (int) request('office'))?->name ?? 'Office';
        $chips[] = ['label' => $officeName, 'url' => route('reports.index', $filterQuery(['office']))];
    }
    if (request()->filled('affiliation') && isset(\App\Models\Project::AFFILIATION_LABELS[request('affiliation')])) {
        $chips[] = ['label' => \App\Models\Project::AFFILIATION_LABELS[request('affiliation')], 'url' => route('reports.index', $filterQuery(['affiliation']))];
    }
    if (request('grant') === '1') {
        $chips[] = ['label' => 'Grant funded', 'url' => route('reports.index', $filterQuery(['grant']))];
    } elseif (request('grant') === '0') {
        $chips[] = ['label' => 'No grant', 'url' => route('reports.index', $filterQuery(['grant']))];
    }
    if (request()->filled('search')) {
        $chips[] = ['label' => 'Search: '.request('search'), 'url' => route('reports.index', $filterQuery(['search']))];
    }
@endphp

<div class="hl-card p-3.5 mb-5">
    <form method="GET" action="{{ route('reports.index') }}" id="report-filter-form">
        <input type="hidden" name="sort" value="{{ request('sort', 'name') }}">
        <input type="hidden" name="direction" value="{{ request('direction', 'asc') }}">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-9 gap-2.5 items-end">
            <div>
                <label for="status" class="hl-label !text-xs !mb-1">Status</label>
                <select id="status" name="status" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type" class="hl-label !text-xs !mb-1">Type</label>
                <select id="type" name="type" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All types</option>
                    @foreach($typeLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="department" class="hl-label !text-xs !mb-1">Department</label>
                <select id="department" name="department" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="office" class="hl-label !text-xs !mb-1">Office</label>
                <select id="office" name="office" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All offices</option>
                    @foreach($offices as $office)
                        <option value="{{ $office->id }}" @selected((string) request('office') === (string) $office->id)>{{ $office->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="affiliation" class="hl-label !text-xs !mb-1">Affiliation</label>
                <select id="affiliation" name="affiliation" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach(\App\Models\Project::AFFILIATION_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(request('affiliation') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="grant" class="hl-label !text-xs !mb-1">Grant</label>
                <select id="grant" name="grant" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="1" @selected(request('grant') === '1')>Funded</option>
                    <option value="0" @selected(request('grant') === '0')>No grant</option>
                </select>
            </div>
            <div>
                <label for="theme" class="hl-label !text-xs !mb-1">Strategic Theme</label>
                <select id="theme" name="theme" class="hl-select !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">All Themes</option>
                    @foreach($themeLabels as $value => $label)
                        <option value="{{ $value }}" @selected($themeFilter === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-2">
                <label for="search" class="hl-label !text-xs !mb-1">Search</label>
                <div class="flex items-center gap-1.5">
                    <input type="text" id="search" name="search" value="{{ request('search') }}" class="hl-input !py-1.5 !text-xs" placeholder="Project name">
                    <button type="submit" class="hl-btn hl-btn-primary hl-btn-sm shrink-0">Filter</button>
                </div>
            </div>
        </div>
    </form>

    @if(count($chips) > 0)
        <div class="flex flex-wrap items-center gap-1.5 mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
            @foreach($chips as $chip)
                <a href="{{ $chip['url'] }}" class="hl-badge hl-badge-indigo hover:opacity-80 no-underline transition-opacity">
                    {{ $chip['label'] }}
                    <span aria-hidden="true" class="ml-0.5">&times;</span>
                </a>
            @endforeach
            <a href="{{ route('reports.index') }}" class="text-xs text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 ml-1 no-underline">Clear all</a>
        </div>
    @endif
</div>
