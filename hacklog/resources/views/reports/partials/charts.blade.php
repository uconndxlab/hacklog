<div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-4 gap-4 mb-5">
    <div class="hl-card h-full p-4">
        <h2 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2 m-0">All Projects by Status</h2>
        @if($statusCounts->isEmpty())
            <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">No projects to chart.</p>
        @else
            <div id="status-chart" style="min-height: 220px;"></div>
        @endif
    </div>
    <div class="hl-card h-full p-4">
        <h2 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2 m-0">All Projects by Type</h2>
        @if($typeCounts->isEmpty())
            <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">No project types to chart.</p>
        @else
            <div id="type-chart" style="min-height: 220px;"></div>
        @endif
    </div>
    <div class="hl-card h-full p-4">
        <h2 class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-2 m-0">All Projects by Strategic Theme</h2>
        @if($themeCounts->isEmpty())
            <p class="text-xs text-zinc-500 dark:text-zinc-400 m-0">No projects to chart.</p>
        @else
            <div id="theme-chart" style="min-height: 220px;"></div>
        @endif
    </div>
    <div>
        @include('reports.partials.summary')
    </div>
</div>

@if($statusCounts->isNotEmpty() || $typeCounts->isNotEmpty() || $themeCounts->isNotEmpty())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3/dist/apexcharts.min.js"></script>
<script>
(function () {
    const otherFiltersFor = function (exceptKey) {
        const raw = @json(request()->except(['page']));
        delete raw[exceptKey];
        return Object.fromEntries(Object.entries(raw).filter(([, value]) => value !== null && value !== ''));
    };

    const buildUrl = function (exceptKey, value) {
        const params = new URLSearchParams(otherFiltersFor(exceptKey));
        if (value !== null) {
            params.set(exceptKey, value);
        }
        const qs = params.toString();
        return @json(route('reports.index')) + (qs ? '?' + qs : '');
    };

    const isDark = document.documentElement.classList.contains('theme-dark');

    const pieOptions = function (el, slices, colors, activeValue, filterKey) {
        let suppressNext = false;
        const chart = new ApexCharts(el, {
            chart: {
                type: 'pie',
                height: 220,
                background: 'transparent',
                toolbar: { show: false },
                animations: { enabled: true, speed: 300 },
                events: {
                    dataPointSelection: function (event, ctx, config) {
                        if (suppressNext) { suppressNext = false; return; }
                        const clicked = slices[config.dataPointIndex].value;
                        window.location.href = (clicked === activeValue)
                            ? buildUrl(filterKey, null)
                            : buildUrl(filterKey, clicked);
                    },
                },
            },
            series: slices.map(function (s) { return s.projects_count; }),
            labels: slices.map(function (s) { return s.label; }),
            colors: colors,
            legend: {
                position: 'right',
                fontSize: '12px',
                labels: {
                    colors: isDark ? '#a1a1aa' : '#52525b',
                },
                formatter: function (label, opts) {
                    return label + ' (' + opts.w.globals.series[opts.seriesIndex] + ')';
                },
            },
            dataLabels: { enabled: false },
            stroke: {
                width: 2,
                colors: [isDark ? '#18181b' : '#ffffff'],
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                y: {
                    formatter: function (val) { return val + (val === 1 ? ' project' : ' projects'); },
                },
            },
            plotOptions: { pie: { expandOnClick: false } },
        });

        chart.render().then(function () {
            if (activeValue !== null) {
                const idx = slices.findIndex(function (s) { return s.value === activeValue; });
                if (idx >= 0) {
                    requestAnimationFrame(function () {
                        suppressNext = true;
                        chart.toggleDataPointSelection(idx);
                    });
                }
            }
        });
    };

    const statusEl = document.getElementById('status-chart');
    const statusSlices = @json($statusCounts);
    const statusColors = @json($statusColors);
    if (statusEl && statusSlices.length) {
        pieOptions(
            statusEl,
            statusSlices,
            statusSlices.map(function (s) { return statusColors[s.value] || '#9ca3af'; }),
            @json(request('status') ?: null),
            'status'
        );
    }

    const typeEl = document.getElementById('type-chart');
    const typeSlices = @json($typeCounts);
    const typePalette = ['#4f46e5', '#7c3aed', '#10b981', '#f59e0b', '#f97316'];
    if (typeEl && typeSlices.length) {
        pieOptions(
            typeEl,
            typeSlices,
            typeSlices.map(function (_, i) { return typePalette[i % typePalette.length]; }),
            @json(request('type') ?: null),
            'type'
        );
    }

    const themeEl = document.getElementById('theme-chart');
    const themeSlices = @json($themeCounts);
    if (themeEl && themeSlices.length) {
        // ApexCharts renders legend and tooltip labels as HTML.
        const text = document.createElement('span');
        themeSlices.forEach(function (slice) {
            text.textContent = slice.label;
            slice.label = text.innerHTML;
        });
        const palette = themeSlices.map(function (slice, i) {
            return slice.value === 'none' ? '#71717a' : typePalette[i % typePalette.length];
        });
        pieOptions(themeEl, themeSlices, palette, @json(request('theme') ?: null), 'theme');
    }
}());
</script>
@endpush
@endif
