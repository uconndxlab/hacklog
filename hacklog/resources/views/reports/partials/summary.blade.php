<div class="hl-card h-full p-4">
    <h2 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-3 m-0">Filtered Summary</h2>
    <div class="grid grid-cols-2 gap-3.5">
        <div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Total Projects</div>
            <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-0.5">{{ number_format($summary->total) }}</div>
        </div>
        <div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Grant Funding</div>
            @if($summary->grant_total > 0)
                <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-0.5">${{ number_format($summary->grant_total) }}</div>
            @else
                <div class="text-2xl font-semibold tracking-tight text-zinc-400 dark:text-zinc-600 tabular-nums mt-0.5">—</div>
            @endif
        </div>
        <div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Grant Funded</div>
            <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-0.5">{{ number_format($summary->grant_count) }}</div>
            <div class="text-[11px] text-zinc-400 dark:text-zinc-500 tabular-nums">{{ number_format($summary->total - $summary->grant_count) }} without</div>
        </div>
        <div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Departments</div>
            <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-0.5">{{ number_format($summary->dept_count) }}</div>
        </div>
        <div>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">Offices</div>
            <div class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 tabular-nums mt-0.5">{{ number_format($summary->office_count) }}</div>
        </div>
    </div>
</div>
