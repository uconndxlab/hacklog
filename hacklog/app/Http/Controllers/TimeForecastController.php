<?php

namespace App\Http\Controllers;

use App\Models\TimeForecast;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TimeForecastController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user->isActive() && ! $user->isClient(), 403);

        $currentWeek = CarbonImmutable::today()
            ->startOfWeek(CarbonImmutable::MONDAY);

        $weeks = $this->forecastWeeks($user->id);

        $history = TimeForecast::where('user_id', $user->id)
            ->whereDate('week_start', '<', $currentWeek->toDateString())
            ->orderByDesc('week_start')
            ->get();

        return view('time-forecast.index', [
            'user' => $user,
            'weeks' => $weeks,
            'history' => $history,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        abort_unless($user->isActive() && ! $user->isClient(), 403);

        $currentWeek = CarbonImmutable::today()
            ->startOfWeek(CarbonImmutable::MONDAY);

        $allowedWeeks = [];

        for ($i = 0; $i <= 4; $i++) {
            $allowedWeeks[] = $currentWeek
                ->addWeeks($i)
                ->toDateString();
        }

        $validated = $request->validate([
            'week_start' => [
                'required',
                'date_format:Y-m-d',
                'in:' . implode(',', $allowedWeeks),
            ],
            'forecast_hours' => [
                'present',
                'nullable',
                'numeric',
                'min:0',
                'max:40',
                'multiple_of:0.5',
            ],
        ]);

        $this->forecastWeeks($user->id);

        $forecast = TimeForecast::where('user_id', $user->id)
            ->whereDate('week_start', $validated['week_start'])
            ->firstOrFail();

        $forecast->forecast_hours = $validated['forecast_hours'];
        $forecast->save();

        return response()->json([
            'success' => true,
            'forecast_hours' => $forecast->forecast_hours,
            'message' => 'Saved',
        ]);
    }

    private function forecastWeeks(int $userId): array
    {
        $currentWeek = CarbonImmutable::today()
            ->startOfWeek(CarbonImmutable::MONDAY);

        $previous = TimeForecast::where('user_id', $userId)
            ->whereDate('week_start', '<', $currentWeek->toDateString())
            ->orderByDesc('week_start')
            ->first();

        $previousHours = $previous?->forecast_hours;

        $weeks = [];

        for ($i = 0; $i <= 4; $i++) {
            $start = $currentWeek->addWeeks($i);
            $end = $start->addDays(6);

            $forecast = TimeForecast::where('user_id', $userId)
                ->whereDate('week_start', $start->toDateString())
                ->first();

            if (!$forecast) {
                $forecast = TimeForecast::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'week_start' => $start->toDateTimeString(),
                    ],
                    [
                        'forecast_hours' => $previousHours,
                    ]
                );
            }

            $weeks[] = [
                'week_start' => $start->toDateString(),
                'week_end' => $end->toDateString(),
                'label' => $start->format('M j')
                    . ' - ' . $end->format('M j'),
                'is_current' => $i === 0,
                'forecast_hours' => $forecast->forecast_hours,
            ];

            $previousHours = $forecast->forecast_hours;
        }

        return $weeks;
    }
}