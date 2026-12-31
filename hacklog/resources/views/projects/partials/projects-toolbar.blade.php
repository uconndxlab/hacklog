@php
    $activeView = $activeView ?? 'list';
    $filters = $filters ?? [];
    $activeViewStatusFilter = implode(',', $activeViewStatuses);

    $currentSearch = $filters['search'] ?? '';
    $currentSort = ($filters['sort'] ?? '') !== '' ? $filters['sort'] : 'alphabetical';
    $currentScope = ($filters['scope'] ?? '') !== '' ? $filters['scope'] : 'all';
    $currentStatus = array_key_exists('status', $filters) ? $filters['status'] : $activeViewStatusFilter;
    $currentTime = $filters['time'] ?? '';
    $currentOwner = $filters['owner'] ?? '';
    $currentLead = $filters['lead'] ?? '';
    $currentLane = $filters['lane'] ?? '';
    $currentDepartment = $filters['department'] ?? '';
    $currentTag = $filters['tag'] ?? '';

    $isHtmxList = $activeView === 'list';

    $formAction = match ($activeView) {
        'board' => route('projects.kanban'),
        'table' => route('projects.table'),
        default => route('projects.index'),
    };

    $resetUrl = match ($activeView) {
        'board' => route('projects.kanban', ['reset' => 1]),
        'table' => route('projects.table', ['reset' => 1]),
        default => route('projects.index', ['reset' => 1]),
    };

    $tabBase = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors no-underline';
    $tabActive = 'bg-white dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 shadow-xs';
    $tabInactive = 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100';
@endphp

{{-- Row 1: Unified Page Header + Segmented View Switcher + Primary Action --}}
<div class="flex flex-wrap items-start justify-between gap-4 mb-5">
    <div>
        <div class="flex items-center gap-2.5">
            <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">Projects</h1>
            <span id="projects-count-badge" class="hl-badge hl-badge-zinc tabular-nums">{{ $projectsCount }}</span>
            @if(Auth::user()->isClient())
                <span class="hl-badge hl-badge-indigo">Client Access</span>
            @endif
        </div>
        @if(Auth::user()->isClient())
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0">Showing projects shared with you</p>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <nav aria-label="Project views"
             class="inline-flex items-center rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-100/80 dark:bg-zinc-900 p-0.5">
            <a href="{{ route('projects.index', ['view' => 'list']) }}"
               class="{{ $tabBase }} {{ $activeView === 'list' ? $tabActive : $tabInactive }}"
               @if($activeView === 'list') aria-current="page" @endif>
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5.5 4h8M5.5 8h8M5.5 12h8"/>
                    <circle cx="2.75" cy="4" r="0.75" fill="currentColor" stroke="none"/>
                    <circle cx="2.75" cy="8" r="0.75" fill="currentColor" stroke="none"/>
                    <circle cx="2.75" cy="12" r="0.75" fill="currentColor" stroke="none"/>
                </svg>
                <span>List</span>
            </a>

            <a href="{{ route('projects.kanban', ['view' => 'board']) }}"
               class="{{ $tabBase }} {{ $activeView === 'board' ? $tabActive : $tabInactive }}"
               @if($activeView === 'board') aria-current="page" @endif>
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="2.5" width="3.25" height="11" rx="0.75"/>
                    <rect x="6.375" y="2.5" width="3.25" height="7.5" rx="0.75"/>
                    <rect x="10.75" y="2.5" width="3.25" height="9.5" rx="0.75"/>
                </svg>
                <span>Board</span>
            </a>

            @if(Auth::user()->isAdmin())
                <a href="{{ route('projects.table', ['view' => 'table']) }}"
                   class="{{ $tabBase }} {{ $activeView === 'table' ? $tabActive : $tabInactive }}"
                   @if($activeView === 'table') aria-current="page" @endif>
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="2.5" width="12" height="11" rx="1.25"/>
                        <path d="M2 6.25h12M2 9.75h12M6.25 6.25v7.25"/>
                    </svg>
                    <span>Table</span>
                </a>
            @endif
        </nav>

        <a href="{{ route('projects.create') }}" class="hl-btn hl-btn-primary hl-btn-sm">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <path d="M8 3.25v9.5M3.25 8h9.5"/>
            </svg>
            <span>New Project</span>
        </a>
    </div>
</div>

{{-- Row 2: Unified Linear-Style Filter Bar --}}
<form id="projects-filter-form" method="GET" action="{{ $formAction }}" class="hl-card px-3.5 py-2.5 mb-5">
    <div class="flex flex-wrap items-center gap-2.5">
        {{-- Search --}}
        <div class="flex items-center gap-1.5 flex-1 min-w-[200px] max-w-xs">
            <input type="text"
                   class="hl-input !py-1.5 !text-[13px]"
                   id="search"
                   name="search"
                   placeholder="Filter projects…"
                   autocomplete="off"
                   @if($isHtmxList) autofocus @endif
                   value="{{ $currentSearch }}"
                   @if($isHtmxList)
                       hx-get="{{ route('projects.index') }}"
                       hx-trigger="keyup changed delay:200ms, search"
                       hx-target="#projects-list"
                       hx-include="#projects-filter-form"
                       hx-push-url="true"
                   @endif>
            @if(!$isHtmxList)
                <button type="submit" class="hl-btn hl-btn-secondary hl-btn-sm !px-2.5 shrink-0">Go</button>
            @endif
        </div>

        {{-- Status --}}
        <div class="flex items-center gap-1.5">
            <label for="filter-status" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Status</label>
            <select id="filter-status" class="hl-select !w-auto !py-1.5 !text-[13px]" name="status"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="{{ $activeViewStatusFilter }}" @selected($currentStatus === $activeViewStatusFilter)>Active views</option>
                <option value="" @selected($currentStatus === '')>All statuses</option>
                @foreach($statusDefinitions as $statusOption)
                    <option value="{{ $statusOption->key }}" @selected($currentStatus === $statusOption->key)>{{ $statusOption->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Scope --}}
        <div class="flex items-center gap-1.5">
            <label for="filter-scope" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Scope</label>
            <select id="filter-scope" class="hl-select !w-auto !py-1.5 !text-[13px]" name="scope"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="all" @selected($currentScope === 'all')>All</option>
                <option value="assigned" @selected($currentScope === 'assigned')>Assigned to me</option>
                <option value="member" @selected($currentScope === 'member')>Projects I'm on</option>
                <option value="contributor" @selected($currentScope === 'contributor')>I'm a contributor</option>
            </select>
        </div>

        {{-- Department --}}
        @if($departments->isNotEmpty())
            <div class="flex items-center gap-1.5">
                <label for="filter-department" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Dept</label>
                <select id="filter-department" class="hl-select !w-auto !py-1.5 !text-[13px]" name="department"
                        @if($isHtmxList)
                            hx-get="{{ route('projects.index') }}"
                            hx-trigger="change"
                            hx-target="#projects-list"
                            hx-include="#projects-filter-form"
                            hx-push-url="true"
                        @else
                            onchange="this.form.requestSubmit()"
                        @endif>
                    <option value="" @selected($currentDepartment === '')>All</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) $currentDepartment === (string) $department->id)>
                            {{ $department->parent_id ? '— ' : '' }}{{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="flex items-center gap-1.5">
            <label for="filter-theme" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Strategic Theme</label>
            <select id="filter-theme" name="theme" class="hl-select !w-auto max-w-xs !py-1.5 !text-[13px]"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="">All Themes</option>
                @if(($filters['theme'] ?? '') !== '' && !isset($themeLabels[$filters['theme']]))
                    <option value="{{ $filters['theme'] }}" selected>Unavailable theme</option>
                @endif
                @foreach($themeLabels as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['theme'] ?? '') === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Lane --}}
        <div class="flex items-center gap-1.5">
            <label for="filter-lane" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Lane</label>
            <select id="filter-lane" class="hl-select !w-auto !py-1.5 !text-[13px]" name="lane"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="" @selected($currentLane === '')>All</option>
                @foreach(\App\Models\Project::LANE_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($currentLane === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        {{-- Tag --}}
        @if($tagOptions->isNotEmpty())
            <div class="flex items-center gap-1.5">
                <label for="filter-tag" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Tag</label>
                <select id="filter-tag" class="hl-select !w-auto !py-1.5 !text-[13px]" name="tag"
                        @if($isHtmxList)
                            hx-get="{{ route('projects.index') }}"
                            hx-trigger="change"
                            hx-target="#projects-list"
                            hx-include="#projects-filter-form"
                            hx-push-url="true"
                        @else
                            onchange="this.form.requestSubmit()"
                        @endif>
                    <option value="" @selected($currentTag === '')>All</option>
                    @foreach($tagOptions as $tagOption)
                        <option value="{{ $tagOption->id }}" @selected((string) $currentTag === (string) $tagOption->id)>
                            {{ $tagOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Timeline --}}
        <div class="flex items-center gap-1.5">
            <label for="filter-time" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Timeline</label>
            <select id="filter-time" class="hl-select !w-auto !py-1.5 !text-[13px]" name="time"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="" @selected($currentTime === '')>All</option>
                <option value="overdue" @selected($currentTime === 'overdue')>Overdue</option>
                <option value="7" @selected($currentTime === '7')>Due in 7 days</option>
                <option value="14" @selected($currentTime === '14')>Due in 14 days</option>
                <option value="30" @selected($currentTime === '30')>Due in 30 days</option>
            </select>
        </div>

        {{-- Project Lead --}}
        @if($projectLeads->isNotEmpty())
            <div class="flex items-center gap-1.5">
                <label for="filter-lead" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Lead</label>
                <select id="filter-lead" class="hl-select !w-auto !py-1.5 !text-[13px]" name="lead"
                        @if($isHtmxList)
                            hx-get="{{ route('projects.index') }}"
                            hx-trigger="change"
                            hx-target="#projects-list"
                            hx-include="#projects-filter-form"
                            hx-push-url="true"
                        @else
                            onchange="this.form.requestSubmit()"
                        @endif>
                    <option value="" @selected($currentLead === '')>All</option>
                    @foreach($projectLeads as $lead)
                        <option value="{{ $lead->id }}" @selected((string) $currentLead === (string) $lead->id)>
                            {{ $lead->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Admin: Owner --}}
        @if(Auth::user()->isAdmin())
            <div class="flex items-center gap-1.5">
                <label for="filter-owner" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Owner</label>
                <select id="filter-owner" class="hl-select !w-auto !py-1.5 !text-[13px]" name="owner"
                        @if($isHtmxList)
                            hx-get="{{ route('projects.index') }}"
                            hx-trigger="change"
                            hx-target="#projects-list"
                            hx-include="#projects-filter-form"
                            hx-push-url="true"
                        @else
                            onchange="this.form.requestSubmit()"
                        @endif>
                    <option value="" @selected($currentOwner === '')>All</option>
                    @foreach($ownerOptions as $ownerOption)
                        <option value="{{ $ownerOption->id }}" @selected((string) $currentOwner === (string) $ownerOption->id)>
                            {{ $ownerOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- Sort --}}
        <div class="flex items-center gap-1.5">
            <label for="filter-sort" class="text-xs font-medium text-zinc-500 dark:text-zinc-400 whitespace-nowrap m-0">Sort</label>
            <select id="filter-sort" class="hl-select !w-auto !py-1.5 !text-[13px]" name="sort"
                    @if($isHtmxList)
                        hx-get="{{ route('projects.index') }}"
                        hx-trigger="change"
                        hx-target="#projects-list"
                        hx-include="#projects-filter-form"
                        hx-push-url="true"
                    @else
                        onchange="this.form.requestSubmit()"
                    @endif>
                <option value="alphabetical" @selected($currentSort === 'alphabetical')>Alphabetical</option>
                <option value="recent_activity" @selected($currentSort === 'recent_activity')>Recent Activity</option>
                <option value="status" @selected($currentSort === 'status')>By Status</option>
            </select>
        </div>

        {{-- Reset Filters --}}
        <a id="projects-reset-filters"
           href="{{ $resetUrl }}"
           class="hl-btn hl-btn-ghost hl-btn-sm {{ $hasActiveFilters ? '' : 'hidden' }}">
            Reset
        </a>
    </div>
</form>
