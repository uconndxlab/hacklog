<div class="d-flex flex-wrap items-end justify-between gap-4 mb-6 pb-4 border-b border-zinc-200 dark:border-zinc-800">
    <div>
        <h1 class="text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 m-0">{{ $title }}</h1>
        @if(!empty($subtitle))
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-0 tabular-nums">{{ $subtitle }}</p>
        @endif
    </div>
    <nav class="inline-flex items-center p-1 rounded-lg bg-zinc-100 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800" aria-label="Reports navigation">
        @php
            $pillBase = 'px-3 py-1 rounded-md text-xs font-medium transition-colors no-underline';
            $pillActive = 'bg-white dark:bg-zinc-800 text-zinc-900 dark:text-zinc-100 shadow-xs';
            $pillInactive = 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100';
        @endphp
        <a class="{{ $pillBase }} {{ request()->routeIs('reports.index') ? $pillActive : $pillInactive }}" href="{{ route('reports.index') }}">Inventory</a>
        <a class="{{ $pillBase }} {{ request()->routeIs('reports.editor') ? $pillActive : $pillInactive }}" href="{{ route('reports.editor') }}">Editor</a>
        <a class="{{ $pillBase }} {{ request()->routeIs('reports.workload') ? $pillActive : $pillInactive }}" href="{{ route('reports.workload') }}">Workload</a>
    </nav>
</div>
