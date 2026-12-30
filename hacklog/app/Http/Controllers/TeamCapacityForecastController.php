<?php

namespace App\Http\Controllers;

use App\Models\TimeForecast;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamCapacityForecastController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(
            $request->user()->isAdmin()
            && $request->user()->isActive(),
            403
        );

        $today = CarbonImmutable::today();

        $currentWeek = $today
            ->startOfWeek(CarbonImmutable::MONDAY);

        $weeks = [];

        for ($i = 0; $i <= 4; $i++) {
            $start = $currentWeek->addWeeks($i);

            $weeks[] = [
                'start' => $start,
                'end' => $start->addDays(6),
                'working_end' => $start->addDays(4),
                'label' => $start->format('M j')
                    . ' - ' . $start->addDays(6)->format('M j'),
                'is_current' => $i === 0,
            ];
        }

        $users = User::query()
            ->where('active', true)
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_TEAM])
            ->with(['tasks.column.project', 'tasks.phase.project'])
            ->orderBy('name')
            ->get();

        $rows = [];

        $totals = array_fill(0, 5, [
            'hours' => 0,
            'tasks' => 0,
            'submitted' => 0,
        ]);

        $totalOverdue = 0;

        foreach ($users as $user) {

            $forecasts = $this->getForecasts(
                $user->id,
                $weeks
            );

            $weeklyTasks = array_fill(0, 5, []);
            $overdueTasks = [];

            foreach ($user->tasks as $task) {

                $project = $task->column?->project
                    ?? $task->phase?->project;

                $taskData = [
                    'id' => $task->id,
                    'title' => $task->title,
                    'project' => $project?->name ?? 'Unknown project',
                    'project_id' => $project?->id,
                    'status' => $task->status,
                    'start_date' => $task->start_date?->toDateString(),
                    'due_date' => $task->due_date?->toDateString(),
                    'url' => $project
                        ? route('projects.board.tasks.show', [
                            'project' => $project->id,
                            'task' => $task->id,
                        ])
                        : null,
                ];

                if ($task->status === 'completed') {

                    if (
                        $task->completed_at
                        && $task->completed_at->gte($currentWeek)
                        && $task->completed_at->lt(
                            $currentWeek->addWeek()
                        )
                    ) {
                        $weeklyTasks[0][] = $taskData;
                    }

                    continue;
                }

                if ($task->isOverdue()) {
                    $overdueTasks[] = $taskData;
                    continue;
                }

                $start = $task->start_date
                    ? CarbonImmutable::parse($task->start_date)
                        ->startOfDay()
                    : null;

                $end = $task->due_date
                    ? CarbonImmutable::parse($task->due_date)
                        ->startOfDay()
                    : null;

                // Tasks without dates belong to the current week.
                if (!$start && !$end) {
                    $weeklyTasks[0][] = $taskData;
                    continue;
                }

                // Completion date only: assume work starts today.
                if (!$start) {
                    $start = $today;
                }

                // Start date only: count in the starting week.
                if (!$end) {
                    $end = $start;
                }

                if ($end->lt($start)) {
                    continue;
                }

                // Count the task once in every overlapping workweek.
                foreach ($weeks as $i => $week) {

                    if (
                        $start->lte($week['working_end'])
                        && $end->gte($week['start'])
                    ) {
                        $weeklyTasks[$i][] = $taskData;
                    }
                }
            }

            $cells = [];

            foreach ($weeks as $i => $week) {

                $hours = $forecasts[$i];
                $taskCount = count($weeklyTasks[$i]);

                $color = 'neutral';

                if ($hours !== null) {
                    $color = (
                        $hours > 0 && $taskCount <= 1
                    ) ? 'green' : 'gray';
                }

                $cells[] = [
                    'hours' => $hours,
                    'task_count' => $taskCount,
                    'tasks' => $weeklyTasks[$i],
                    'color' => $color,
                ];

                if ($hours !== null) {
                    $totals[$i]['hours'] += $hours;
                    $totals[$i]['submitted']++;
                }

                $totals[$i]['tasks'] += $taskCount;
            }

            $totalOverdue += count($overdueTasks);

            $rows[] = [
                'user' => $user,
                'weeks' => $cells,
                'overdue_count' => count($overdueTasks),
                'overdue_tasks' => $overdueTasks,
            ];
        }

        $history = TimeForecast::query()
            ->with('user')
            ->whereHas('user', fn ($query) => $query->whereIn(
                'role',
                [User::ROLE_ADMIN, User::ROLE_TEAM]
            ))
            ->whereDate(
                'week_start',
                '<',
                $currentWeek->toDateString()
            )
            ->orderByDesc('week_start')
            ->get();

        return view('reports.capacity-forecast', [
            'weeks' => $weeks,
            'rows' => $rows,
            'totals' => $totals,
            'totalUsers' => $users->count(),
            'totalOverdue' => $totalOverdue,
            'history' => $history,
        ]);
    }

    private function getForecasts(
        int $userId,
        array $weeks
    ): array {
        $previous = TimeForecast::where('user_id', $userId)
            ->whereDate(
                'week_start',
                '<',
                $weeks[0]['start']->toDateString()
            )
            ->orderByDesc('week_start')
            ->first();

        $previousHours = $previous?->forecast_hours;

        $forecasts = [];

        foreach ($weeks as $week) {

            $forecast = TimeForecast::where('user_id', $userId)
                ->whereDate(
                    'week_start',
                    $week['start']->toDateString()
                )
                ->first();

            if (!$forecast) {
                $forecast = TimeForecast::firstOrCreate(
                    [
                        'user_id' => $userId,
                        'week_start' => $week['start']
                            ->toDateTimeString(),
                    ],
                    [
                        'forecast_hours' => $previousHours,
                    ]
                );
            }

            $previousHours = $forecast->forecast_hours;

            $forecasts[] = $previousHours !== null
                ? (float) $previousHours
                : null;
        }

        return $forecasts;
    }
}