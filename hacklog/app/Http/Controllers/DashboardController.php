<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public const TABS_TEAM = ['activity', 'assigned', 'overdue', 'feedback', 'unassigned'];

    public const TABS_CLIENT = ['activity', 'feedback', 'overdue', 'assigned'];

    /**
     * Allowed dashboard tab keys for the given user.
     *
     * @return list<string>
     */
    public static function allowedTabsFor(User $user): array
    {
        return $user->isClient() ? self::TABS_CLIENT : self::TABS_TEAM;
    }

    /**
     * Resolve the active dashboard tab from query param, saved user preference, or default.
     */
    protected function resolvedActiveTab(Request $request, User $user): string
    {
        $allowedTabs = self::allowedTabsFor($user);

        $requested = $request->query('tab');
        if (is_string($requested) && in_array($requested, $allowedTabs, true)) {
            return $requested;
        }

        $saved = $user->dashboard_tab;
        if (is_string($saved) && in_array($saved, $allowedTabs, true)) {
            return $saved;
        }

        return $allowedTabs[0];
    }

    /**
     * Persist the user's preferred default dashboard tab.
     */
    public function savePreference(Request $request): JsonResponse
    {
        $user = $request->user();
        $allowedTabs = self::allowedTabsFor($user);

        $validated = $request->validate([
            'tab' => ['required', 'string', Rule::in($allowedTabs)],
        ]);

        if ($user->dashboard_tab !== $validated['tab']) {
            $user->forceFill(['dashboard_tab' => $validated['tab']])->saveQuietly();
        }

        return response()->json([
            'ok' => true,
            'tab' => $validated['tab'],
        ]);
    }

    /**
     * Show the user dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $today = today();
        $activeViewStatuses = Project::activeViewStatusValues();

        // Get all assigned tasks with relationships
        // Clients see awaiting_feedback tasks (they need to provide feedback)
        // Team/Admin don't see awaiting_feedback in their upcoming work
        $excludedStatuses = $user->isClient() ? ['completed'] : ['completed', 'awaiting_feedback'];
        
        $allAssignedTasks = Task::whereHas('users', function ($query) use ($user) {
            $query->where('users.id', $user->id);
        })
        ->whereHas('column.project', function ($query) use ($activeViewStatuses) {
            $query->whereIn('status', $activeViewStatuses);
        })
        ->whereNotIn('status', $excludedStatuses)
        ->with(['phase.project', 'column.project'])
        ->get();

        // Group assigned tasks by priority
        $overdueTasks = $allAssignedTasks->filter(function($task) use ($today) {
            $effectiveDueDate = $task->getEffectiveDueDate();
            return $effectiveDueDate && $effectiveDueDate->isBefore($today);
        })->sortBy(function($task) {
            return $task->getEffectiveDueDate();
        });

        $dueThisWeek = $allAssignedTasks->filter(function($task) use ($today) {
            $effectiveDueDate = $task->getEffectiveDueDate();
            $weekEnd = $today->copy()->endOfWeek();
            return $effectiveDueDate && 
                   $effectiveDueDate->gte($today) && 
                   $effectiveDueDate->lte($weekEnd);
        })->sortBy(function($task) {
            return $task->getEffectiveDueDate();
        });

        $dueNext = $allAssignedTasks->filter(function($task) use ($today) {
            $effectiveDueDate = $task->getEffectiveDueDate();
            $weekEnd = $today->copy()->endOfWeek();
            return $effectiveDueDate && $effectiveDueDate->gt($weekEnd);
        })->sortBy(function($task) {
            return $task->getEffectiveDueDate();
        })->take(10);

        $noDueDate = $allAssignedTasks->filter(function($task) {
            return !$task->getEffectiveDueDate();
        })->take(5);

        // For clients: get awaiting_feedback tasks from their projects (not necessarily assigned)
        // For admins/team: get all awaiting_feedback tasks across the org
        $awaitingFeedbackTasks = collect();
        if ($user->isClient()) {
            $awaitingFeedbackTasks = Task::where('status', 'awaiting_feedback')
                ->whereHas('phase.project', function($query) use ($user, $activeViewStatuses) {
                    $query->whereIn('status', $activeViewStatuses)
                    ->where(function ($query) use ($user) {
                        $query->whereHas('shares', function($shareQuery) use ($user) {
                        $shareQuery->where('shareable_type', 'user')
                                   ->where('shareable_id', (string)$user->id);
                    })
                    ->orWhereHas('resources', function($resourceQuery) use ($user) {
                        $resourceQuery->where('user_id', $user->id);
                    });
                    });
                })
                ->with(['phase.project', 'column'])
                ->orderBy('updated_at', 'desc')
                ->get();
        } else {
            // Admins and team members see all awaiting_feedback tasks across the org
            $awaitingFeedbackTasks = Task::where('status', 'awaiting_feedback')
                ->whereHas('column.project', function ($query) use ($activeViewStatuses) {
                    $query->whereIn('status', $activeViewStatuses);
                })
                ->with(['phase.project', 'column', 'users'])
                ->orderBy('updated_at', 'desc')
                ->get();
        }

        // Projects for dashboard
        // Clients: Show ALL their shared projects (they only have a few)
        // Team/Admin: Show favorited projects only to reduce noise
        if ($user->isClient()) {
            $activeProjects = Project::visibleTo($user)
                ->whereIn('status', $activeViewStatuses)
                ->with(['phases' => function($q) {
                    $q->where('status', '!=', 'completed');
                }])
                ->orderBy('name')
                ->get()
                ->map(function($project) use ($user, $excludedStatuses) {
                    // Count all active tasks in project (tasks belong to columns, columns belong to projects)
                    $totalTaskCount = Task::whereHas('column', function($q) use ($project) {
                        $q->where('project_id', $project->id);
                    })
                    ->whereNotIn('status', $excludedStatuses)
                    ->count();
                    
                    // Count awaiting feedback tasks
                    $feedbackCount = Task::whereHas('column', function($q) use ($project) {
                        $q->where('project_id', $project->id);
                    })
                    ->where('status', 'awaiting_feedback')
                    ->count();
                    
                    // Find next phase date
                    $nextEpicDate = $project->phases
                        ->filter(fn($phase) => $phase->end_date && $phase->end_date->gte(today()))
                        ->sortBy('end_date')
                        ->first()?->end_date;
                    
                    $project->user_task_count = $totalTaskCount;
                    $project->feedback_task_count = $feedbackCount;
                    $project->next_epic_date = $nextEpicDate;
                    
                    return $project;
                });
        } else {
            $activeProjects = $user->favoriteProjects()
                ->whereIn('status', $activeViewStatuses)
                ->with(['phases' => function($q) {
                    $q->where('status', '!=', 'completed');
                }])
                ->orderBy('name')
                ->get()
                ->map(function($project) use ($user, $excludedStatuses) {
                    // Count active tasks assigned to user
                    $taskCount = Task::whereHas('column', function($q) use ($project) {
                        $q->where('project_id', $project->id);
                    })
                    ->whereHas('users', function($q) use ($user) {
                        $q->where('users.id', $user->id);
                    })
                    ->whereNotIn('status', $excludedStatuses)
                    ->count();
                    
                    // Find next phase date
                    $nextEpicDate = $project->phases
                        ->filter(fn($phase) => $phase->end_date && $phase->end_date->gte(today()))
                        ->sortBy('end_date')
                        ->first()?->end_date;
                    
                    $project->user_task_count = $taskCount;
                    $project->next_epic_date = $nextEpicDate;
                    
                    return $project;
                });
        }

        // Recent activities - show for all users from their visible projects
        $recentActivities = collect();
        
        // For clients: Use their shared projects
        // For team/admin: Use their favorited projects only
        $visibleProjectIds = $user->isClient() 
            ? $activeProjects->pluck('id')->toArray()
            : $activeProjects->pluck('id')->toArray();
        
        if (!empty($visibleProjectIds)) {
            // Get recent project activities
            $projectActivities = \App\Models\ProjectActivity::whereIn('project_id', $visibleProjectIds)
                ->with(['project', 'user'])
                ->orderBy('created_at', 'desc')
                ->limit(15)
                ->get()
                ->map(function($activity) {
                    return [
                        'type' => 'project',
                        'activity' => $activity,
                        'created_at' => $activity->created_at,
                    ];
                });
            
            // Get task activities for tasks in these projects
            $taskActivities = \App\Models\TaskActivity::whereHas('task.column', function($query) use ($visibleProjectIds) {
                    $query->whereIn('project_id', $visibleProjectIds);
                })
                ->with(['task.column.project', 'task.phase', 'user'])
                ->orderBy('created_at', 'desc')
                ->limit(15)
                ->get()
                ->map(function($activity) {
                    return [
                        'type' => 'task',
                        'activity' => $activity,
                        'created_at' => $activity->created_at,
                    ];
                });
            
            // Get task comments from these projects
            $taskComments = \App\Models\TaskComment::whereHas('task.column', function($query) use ($visibleProjectIds) {
                    $query->whereIn('project_id', $visibleProjectIds);
                })
                ->with(['task.column.project', 'task.phase', 'user'])
                ->orderBy('created_at', 'desc')
                ->limit(15)
                ->get()
                ->map(function($comment) {
                    return [
                        'type' => 'comment',
                        'activity' => $comment,
                        'created_at' => $comment->created_at,
                    ];
                });
            
            // Merge and sort by created_at, take most recent 15
            $recentActivities = collect($projectActivities)
                ->concat($taskActivities)
                ->concat($taskComments)
                ->sortByDesc('created_at')
                ->take(15);
        }

        // Unassigned tasks from active projects with shared staffing model (team/admin only)
        // Prioritize high-priority tasks first
        $unassignedTasks = $user->isClient()
            ? collect()
            : Task::whereDoesntHave('users')
                ->where('status', '!=', 'completed')
                ->whereHas('phase', function($query) use ($activeViewStatuses) {
                    $query->whereHas('project', function($projectQuery) use ($activeViewStatuses) {
                        $projectQuery->whereIn('status', $activeViewStatuses)
                                     ->where('staffing_model', 'shared');
                    });
                })
                ->with(['phase.project', 'column'])
                ->orderByRaw("CASE WHEN priority = 'high' THEN 1 WHEN priority = 'medium' THEN 2 WHEN priority = 'low' THEN 3 ELSE 4 END")
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

        $activeTab = $this->resolvedActiveTab($request, $user);

        return view('dashboard', compact(
            'overdueTasks',
            'dueThisWeek',
            'dueNext',
            'noDueDate',
            'awaitingFeedbackTasks',
            'recentActivities',
            'unassignedTasks',
            'activeProjects',
            'activeTab'
        ));
    }
}
