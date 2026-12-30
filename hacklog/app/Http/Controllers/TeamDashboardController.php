<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TeamDashboardController extends Controller
{
    public function index(Request $request)
    {
        // Parse date range from request or set defaults
        // Default start date is 90 days ago to capture overdue tasks
        $startDate = $request->input('start_date') 
            ? Carbon::parse($request->input('start_date'))->startOfDay() 
            : Carbon::today()->subDays(90)->startOfDay();
        
        $endDate = $request->input('end_date') 
            ? Carbon::parse($request->input('end_date'))->endOfDay() 
            : Carbon::today()->addDays(30)->endOfDay();

        // Parse sort option (default: alphabetical by name)
        $allowedSorts = [
            'name',
            'total_tasks_desc',
            'total_tasks_asc',
            'overdue_tasks_desc',
            'overdue_tasks_asc',
        ];
        $sort = $request->input('sort', 'name');
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        // Get all active team members (always exclude clients)
        $users = User::where('active', true)
            ->where('role', '!=', User::ROLE_CLIENT)
            ->orderBy('name')
            ->get();

        // Build metrics for each user
        $teamMetrics = $users->map(function ($user) use ($startDate, $endDate) {
            return $this->buildUserMetrics($user, $startDate, $endDate);
        });

        if ($sort === 'total_tasks_desc' || $sort === 'total_tasks_asc') {
            $direction = $sort === 'total_tasks_desc' ? -1 : 1;
            $teamMetrics = $teamMetrics->sort(function ($a, $b) use ($direction) {
                $cmp = ($a['summary']['total_tasks'] <=> $b['summary']['total_tasks']) * $direction;
                if ($cmp !== 0) {
                    return $cmp;
                }

                return strcasecmp($a['user']->name, $b['user']->name);
            })->values();
        } elseif ($sort === 'overdue_tasks_desc' || $sort === 'overdue_tasks_asc') {
            $direction = $sort === 'overdue_tasks_desc' ? -1 : 1;
            $teamMetrics = $teamMetrics->sort(function ($a, $b) use ($direction) {
                $cmp = ($a['due_pressure']['overdue'] <=> $b['due_pressure']['overdue']) * $direction;
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = ($a['summary']['total_tasks'] <=> $b['summary']['total_tasks']) * $direction;
                if ($cmp !== 0) {
                    return $cmp;
                }

                return strcasecmp($a['user']->name, $b['user']->name);
            })->values();
        }

        return view('team.dashboard', [
            'teamMetrics' => $teamMetrics,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
            'sort' => $sort,
        ]);
    }

    /**
     * Build comprehensive metrics for a single user within the date range.
     * 
     * Date range logic:
     * - Overdue tasks (not completed) are ALWAYS included regardless of date range
     * - Tasks are included if their due_date (or phase end_date fallback) falls within the range
     * - OR if they have activity (created, updated, completed) within the range
     */
    private function buildUserMetrics(User $user, Carbon $startDate, Carbon $endDate)
    {
        // Get all tasks assigned to this user
        $allUserTasks = $user->tasks()
            ->whereHas('column.project', function ($query) {
                $query->whereIn('status', Project::activeViewStatusValues());
            })
            ->with(['phase', 'column'])
            ->get();

        // Filter tasks to those relevant to the date range
        $tasksInRange = $allUserTasks->filter(function ($task) use ($startDate, $endDate) {
            // Always include overdue tasks that are not completed
            $effectiveDueDate = $task->getEffectiveDueDate();
            if ($effectiveDueDate && $task->status !== 'completed') {
                $dueDate = Carbon::parse($effectiveDueDate);
                if ($dueDate->lt(Carbon::now())) {
                    return true; // Overdue task - always include
                }
            }
            
            // Include if due date is within range
            if ($effectiveDueDate) {
                $dueDate = Carbon::parse($effectiveDueDate);
                if ($dueDate->between($startDate, $endDate)) {
                    return true;
                }
            }

            // Include if completed within range
            if ($task->completed_at) {
                $completedAt = Carbon::parse($task->completed_at);
                if ($completedAt->between($startDate, $endDate)) {
                    return true;
                }
            }

            // Include if created within range
            if ($task->created_at) {
                $createdAt = Carbon::parse($task->created_at);
                if ($createdAt->between($startDate, $endDate)) {
                    return true;
                }
            }

            return false;
        });

        // Basic summary numbers
        $totalTasks = $tasksInRange->count();
        $openTasks = $tasksInRange->where('status', 'planned')->count();
        $inProgressTasks = $tasksInRange->where('status', 'active')->count();
        $completedTasks = $tasksInRange->where('status', 'completed')->count();

        // Priority breakdown (open/active tasks only)
        $openActiveTasks = $tasksInRange->whereIn('status', ['planned', 'active']);
        $highPriorityCount = $openActiveTasks->where('priority', 'high')->count();
        $mediumPriorityCount = $openActiveTasks->where('priority', 'medium')->count();
        $lowPriorityCount = $openActiveTasks->where('priority', 'low')->count();

        // Weighted workload score for open/active tasks
        $weightedLoad = $openActiveTasks->sum(function ($task) {
            return \App\Models\Task::WEIGHT_SCORES[$task->weight] ?? 0;
        });

        // Weighted completion percentage for tasks in range
        $rangeWeightTotal = $tasksInRange->sum(fn($t) => \App\Models\Task::WEIGHT_SCORES[$t->weight] ?? 0);
        $rangeWeightDone  = $tasksInRange->where('status', 'completed')
            ->sum(fn($t) => \App\Models\Task::WEIGHT_SCORES[$t->weight] ?? 0);
        $weightedCompletionPct = $rangeWeightTotal > 0
            ? round(($rangeWeightDone / $rangeWeightTotal) * 100)
            : null;

        // Distinct projects (via phase -> project relationship)
        $distinctProjects = $tasksInRange
            ->pluck('phase.project_id')
            ->filter()
            ->unique()
            ->count();

        // Get detailed project information for tasks in range
        $projectDetails = $tasksInRange
            ->filter(fn($task) => $task->phase && $task->phase->project)
            ->groupBy('phase.project_id')
            ->map(function ($tasks) {
                $firstTask = $tasks->first();
                return [
                    'id' => $firstTask->phase->project->id,
                    'name' => $firstTask->phase->project->name,
                    'active_task_count' => $tasks->whereIn('status', ['planned', 'active'])->count(),
                    'total_task_count' => $tasks->count(),
                ];
            })
            ->filter(fn($project) => $project['active_task_count'] > 0)
            ->sortByDesc('active_task_count')
            ->values();

        // Due-date pressure metrics
        $now = Carbon::now();
        $next7Days = $now->copy()->addDays(7);
        $next14Days = $now->copy()->addDays(14);

        $overdueTasks = $tasksInRange->filter(function ($task) use ($now) {
            if ($task->status === 'completed') {
                return false;
            }
            $effectiveDueDate = $task->getEffectiveDueDate();
            return $effectiveDueDate && Carbon::parse($effectiveDueDate)->lt($now);
        })->count();

        $dueNext7Days = $tasksInRange->filter(function ($task) use ($now, $next7Days) {
            if ($task->status === 'completed') {
                return false;
            }
            $effectiveDueDate = $task->getEffectiveDueDate();
            return $effectiveDueDate && Carbon::parse($effectiveDueDate)->between($now, $next7Days);
        })->count();

        $dueNext14Days = $tasksInRange->filter(function ($task) use ($next7Days, $next14Days) {
            if ($task->status === 'completed') {
                return false;
            }
            $effectiveDueDate = $task->getEffectiveDueDate();
            return $effectiveDueDate && Carbon::parse($effectiveDueDate)->between($next7Days, $next14Days);
        })->count();

        $dueLater = $tasksInRange->filter(function ($task) use ($next14Days) {
            if ($task->status === 'completed') {
                return false;
            }
            $effectiveDueDate = $task->getEffectiveDueDate();
            return $effectiveDueDate && Carbon::parse($effectiveDueDate)->gt($next14Days);
        })->count();

        // Completion adherence (for completed tasks only)
        $completedTasksList = $tasksInRange->where('status', 'completed');
        $completedOnTime = 0;
        $completedLate = 0;

        foreach ($completedTasksList as $task) {
            $effectiveDueDate = $task->getEffectiveDueDate();
            if ($effectiveDueDate) {
                $dueDate = Carbon::parse($effectiveDueDate);
                
                // Use completed_at if available, otherwise fall back to updated_at
                $completedAt = $task->completed_at 
                    ? Carbon::parse($task->completed_at) 
                    : Carbon::parse($task->updated_at);
                
                if ($completedAt->lte($dueDate)) {
                    $completedOnTime++;
                } else {
                    $completedLate++;
                }
            }
        }

        $totalCompletedWithDueDate = $completedOnTime + $completedLate;
        $percentOnTime = $totalCompletedWithDueDate > 0 
            ? round(($completedOnTime / $totalCompletedWithDueDate) * 100) 
            : null;
        $percentLate = $totalCompletedWithDueDate > 0 
            ? round(($completedLate / $totalCompletedWithDueDate) * 100) 
            : null;

        return [
            'user' => $user,
            'summary' => [
                'total_tasks' => $totalTasks,
                'open_tasks' => $openTasks,
                'in_progress_tasks' => $inProgressTasks,
                'completed_tasks' => $completedTasks,
                'distinct_projects' => $distinctProjects,
            ],
            'priority' => [
                'high' => $highPriorityCount,
                'medium' => $mediumPriorityCount,
                'low' => $lowPriorityCount,
            ],
            'weighted_load' => $weightedLoad,
            'weighted_completion_pct' => $weightedCompletionPct ?? null,
            'projects' => $projectDetails,
            'due_pressure' => [
                'overdue' => $overdueTasks,
                'next_7_days' => $dueNext7Days,
                'next_14_days' => $dueNext14Days,
                'later' => $dueLater,
            ],
            'adherence' => [
                'percent_on_time' => $percentOnTime,
                'percent_late' => $percentLate,
                'completed_on_time' => $completedOnTime,
                'completed_late' => $completedLate,
            ],
        ];
    }
}
