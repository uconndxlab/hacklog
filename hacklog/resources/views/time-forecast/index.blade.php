
@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <div>
        <h1 class="text-2xl font-semibold text-zinc-900 dark:text-zinc-100">
            My Time Forecast
        </h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            Estimate the hours you expect to have available for project work.
        </p>
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 overflow-hidden">

        <div class="p-5 border-b border-zinc-200 dark:border-zinc-700">
            <h2 class="text-lg font-semibold">
                {{ $user->name }}
            </h2>
            <p class="text-sm text-zinc-500">
                Current week and next four weeks
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-800">
                    <tr>
                        <th class="px-5 py-3 text-left">Week</th>
                        <th class="px-5 py-3 text-left">Forecast Hours</th>
                        <th class="px-5 py-3 text-left">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @foreach($weeks as $week)
                        <tr class="{{ $week['is_current'] ? 'bg-indigo-50 dark:bg-indigo-950/30' : '' }}">

                            <td class="px-5 py-4">
                                <div class="font-medium">
                                    {{ $week['label'] }}
                                </div>

                                @if($week['is_current'])
                                    <span class="text-xs text-indigo-600 dark:text-indigo-400">
                                        Current week
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="number"
                                        min="0"
                                        max="40"
                                        step="0.5"
                                        placeholder="--"
                                        aria-label="Forecast hours for {{ $week['label'] }}"
                                        value="{{ $week['forecast_hours'] ?? '' }}"
                                        data-week="{{ $week['week_start'] }}"
                                        class="forecast-input w-24 rounded-md border border-zinc-300 dark:border-zinc-600 bg-white dark:bg-zinc-800 px-3 py-2"
                                    >
                                    <span class="text-zinc-500">hrs</span>
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span
                                    id="status-{{ $week['week_start'] }}"
                                    role="status"
                                    aria-live="polite"
                                    class="text-xs text-zinc-500"
                                >
                                    {{ $week['forecast_hours'] !== null ? 'Saved' : 'Not forecasted' }}
                                </span>
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 bg-zinc-50 dark:bg-zinc-800 text-xs text-zinc-500">
            Forecasts save automatically. Enter between 0 and 40 hours
            in half-hour increments. New weeks inherit the previous
            week's forecast.
        </div>

    </div>

    <details class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">

        <summary class="cursor-pointer px-5 py-4 font-medium">
            Historical Forecasts
        </summary>

        <div class="border-t border-zinc-200 dark:border-zinc-700 overflow-x-auto">

            @if($history->isEmpty())

                <p class="p-5 text-sm text-zinc-500">
                    No historical forecasts yet.
                </p>

            @else

                <table class="w-full text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-800">
                        <tr>
                            <th class="px-5 py-3 text-left">Week</th>
                            <th class="px-5 py-3 text-left">Forecast Hours</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach($history as $forecast)
                            <tr>
                                <td class="px-5 py-3">
                                    {{ $forecast->week_start->format('M j, Y') }}
                                    -
                                    {{ $forecast->week_start->copy()->addDays(6)->format('M j, Y') }}
                                </td>

                                <td class="px-5 py-3">
                                    {{ $forecast->forecast_hours !== null
                                        ? $forecast->forecast_hours . ' hrs'
                                        : 'Not forecasted' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @endif

        </div>

    </details>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const inputs = document.querySelectorAll('.forecast-input');
    const saveUrl = @json(route('time-forecast.update'));
    const csrfToken = @json(csrf_token());

    inputs.forEach(function (input) {

        let saving = false;
        let queued = false;

        const status = document.getElementById(
            'status-' + input.dataset.week
        );

        function setStatus(message, color) {
            status.textContent = message;
            status.className = 'text-xs ' + color;
        }

        async function saveForecast() {

            if (saving) {
                queued = true;
                return;
            }

            if (!input.checkValidity()) {
                setStatus(
                    'Enter 0-40 in half-hour increments',
                    'text-red-600'
                );
                return;
            }

            const value = input.value === ''
                ? null
                : Number(input.value);

            saving = true;

            setStatus('Saving...', 'text-zinc-500');

            try {

                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        week_start: input.dataset.week,
                        forecast_hours: value
                    })
                });

                if (!response.ok) {
                    throw new Error('Unable to save forecast');
                }

                const result = await response.json();

                if (!result.success) {
                    throw new Error('Save failed');
                }

                setStatus(
                    value === null ? 'Saved (blank)' : 'Saved',
                    'text-green-600 dark:text-green-400'
                );

            } catch (error) {

                setStatus(
                    'Not saved - edit to retry',
                    'text-red-600'
                );

                console.error(error);

            } finally {

                saving = false;

                if (queued) {
                    queued = false;
                    saveForecast();
                }

            }

        }

        input.addEventListener('change', saveForecast);

    });

});
</script>
@endpush
