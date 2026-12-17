<?php

namespace App\Http\Controllers;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectSlackNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /**
     * Display open, unassigned tasks across accessible active projects for team members and admins.
     */
    public function unassigned(Request $request)
    {
        $user = $request->user();
        if ($user->isClient()) {
            abort(403);
        }

        $activeViewStatuses = Project::activeViewStatusValues();
        $openStatuses = array_values(array_diff(Task::STATUSES, ['completed']));

        $search = trim((string) $request->query('search', ''));
        $projectId = $request->query('project_id');
        $priority = (string) $request->query('priority', '');
        $weight = (string) $request->query('weight', '');
        $status = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', 'priority');

        $allowedSorts = ['priority', 'due_date', 'newest', 'updated'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'priority';
        }

        $query = Task::withoutGlobalScope('ordered')
            ->whereDoesntHave('users')
            ->where('status', '!=', 'completed')
            ->whereHas('column.project', function ($projectQuery) use ($user, $activeViewStatuses) {
                $projectQuery->visibleTo($user)
                    ->whereIn('status', $activeViewStatuses);
            })
            ->with(['column.project.statusDefinition', 'phase']);

        if ($search !== '') {
            $numericSearch = ltrim($search, '#');
            $query->where(function ($searchQuery) use ($search, $numericSearch) {
                $searchQuery->where('title', 'like', '%'.$search.'%');
                if ($numericSearch !== '' && ctype_digit($numericSearch)) {
                    $searchQuery->orWhere('id', (int) $numericSearch);
                }
            });
        }

        if ($projectId !== null && $projectId !== '' && ctype_digit((string) $projectId)) {
            $query->whereHas('column', function ($columnQuery) use ($projectId) {
                $columnQuery->where('project_id', (int) $projectId);
            });
        } else {
            $projectId = '';
        }

        if (in_array($priority, Task::PRIORITY_VALUES, true)) {
            $query->where('priority', $priority);
        } else {
            $priority = '';
        }

        if (in_array($weight, Task::WEIGHT_VALUES, true)) {
            $query->where('weight', $weight);
        } else {
            $weight = '';
        }

        if (in_array($status, $openStatuses, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        switch ($sort) {
            case 'due_date':
                $query->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('due_date', 'asc')
                    ->orderByRaw("CASE WHEN priority = 'high' THEN 1 WHEN priority = 'medium' THEN 2 WHEN priority = 'low' THEN 3 ELSE 4 END ASC")
                    ->orderBy('created_at', 'desc');
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
                break;
            case 'updated':
                $query->orderBy('updated_at', 'desc')->orderBy('id', 'desc');
                break;
            case 'priority':
            default:
                $query->orderByRaw("CASE WHEN priority = 'high' THEN 1 WHEN priority = 'medium' THEN 2 WHEN priority = 'low' THEN 3 ELSE 4 END ASC")
                    ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('due_date', 'asc')
                    ->orderBy('created_at', 'desc');
                break;
        }

        $tasks = $query->paginate(50)->withQueryString();

        $projects = Project::visibleTo($user)
            ->whereIn('status', $activeViewStatuses)
            ->orderBy('name')
            ->get(['id', 'name']);

        $filters = [
            'search' => $search,
            'project_id' => $projectId !== '' ? (string) $projectId : '',
            'priority' => $priority,
            'weight' => $weight,
            'status' => $status,
            'sort' => $sort,
        ];

        $hasActiveFilters = $search !== ''
            || $projectId !== ''
            || $priority !== ''
            || $weight !== ''
            || $status !== ''
            || $sort !== 'priority';

        return view('tasks.unassigned', compact(
            'tasks',
            'projects',
            'openStatuses',
            'filters',
            'hasActiveFilters'
        ));
    }

    /**
     * Self-assign an unassigned task to the authenticated team member or admin.
     */
    public function claim(Request $request, Task $task)
    {
        $user = $request->user();
        if ($user->isClient()) {
            abort(403);
        }

        $task->load('column.project');
        $project = $task->column?->project;

        abort_unless($project && Project::visibleTo($user)->whereKey($project->id)->exists(), 403);

        if ($task->users()->syncWithoutDetaching([$user->id])['attached']) {
            $task->updated_by = $user->id;
            $task->save();
            \App\Models\TaskActivity::log($task->id, $user->id, 'assignees_changed', ['added' => [$user->id]]);
            app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);
        }

        if ($request->header('HX-Request')) {
            return response('', 200);
        }

        return redirect()->back()->with('success', "Assigned \"{$task->title}\" to you.");
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Project $project, Phase $phase)
    {
        // Tasks are shown on the Board page, so redirect there with phase filter
        return redirect()->route('projects.board', ['project' => $project, 'phase' => $phase->id]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Project $project, Phase $phase)
    {
        $columns = $project->columns;
        $phases = $project->phases()
            ->orderByRaw('CASE WHEN status = "active" THEN 1 WHEN status = "planned" THEN 2 ELSE 3 END')
            ->orderBy('name')
            ->get();

        // Get users sorted: current user first, then recent assignees on this project, then alphabetically
        $currentUser = auth()->user();
        $users = $this->getSortedUsersForProject($project, $currentUser);

        return view('tasks.create', compact('project', 'phase', 'columns', 'phases', 'users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Project $project, Phase $phase)
    {
        $validated = $request->validate([
            'column_id' => 'required|exists:columns,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(Task::STATUSES)],
            'priority' => ['nullable', Rule::in(Task::PRIORITY_VALUES)],
            'weight' => ['nullable', Rule::in(Task::WEIGHT_VALUES)],
            'color' => Task::COLOR_RULE,
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'assignees' => 'nullable|array',
            'assignees.*' => 'exists:users,id',
        ]);

        // Set position to end of column
        $validated['position'] = Task::getNextPositionInColumn($validated['column_id']);

        // Set creator
        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        // Set completed_at if status is completed
        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        $task = $phase->tasks()->create($validated);

        // Sync assignees
        $newAssignees = $validated['assignees'] ?? [];
        $task->users()->sync($newAssignees);

        // Log initial activities
        if (!empty($newAssignees)) {
            \App\Models\TaskActivity::log($task->id, auth()->id(), 'assignees_changed', [
                'added' => $newAssignees,
            ]);
        }

        app(ProjectSlackNotificationService::class)->queueTaskCreated($task);

        return redirect()->route('projects.board', ['project' => $project, 'phase' => $phase->id])
            ->with('success', 'Task created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project, Phase $phase, Task $task)
    {
        $task->load('users');
        return view('tasks.show', compact('project', 'phase', 'task'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Project $project, Phase $phase, Task $task)
    {
        $columns = $project->columns;

        // Get users sorted: current user first, then recent assignees on this project, then alphabetically
        $currentUser = auth()->user();
        $users = $this->getSortedUsersForProject($project, $currentUser);

        $task->load('users');
        return view('tasks.edit', compact('project', 'phase', 'task', 'columns', 'users'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project, Phase $phase, Task $task)
    {
        $validated = $request->validate([
            'column_id' => 'required|exists:columns,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(Task::STATUSES)],
            'priority' => ['nullable', Rule::in(Task::PRIORITY_VALUES)],
            'weight' => ['nullable', Rule::in(Task::WEIGHT_VALUES)],
            'color' => Task::COLOR_RULE,
            'assignees' => 'nullable|array',
            'assignees.*' => 'exists:users,id',
        ]);

        $oldColumnId = $task->column_id;
        $oldStatus = $task->status;
        $oldAssignees = $task->users->pluck('id')->toArray();

        // Set updater
        $validated['updated_by'] = auth()->id();

        // Handle completed_at timestamp
        if ($validated['status'] === 'completed' && $oldStatus !== 'completed') {
            $validated['completed_at'] = now();
        } elseif ($validated['status'] !== 'completed' && $oldStatus === 'completed') {
            $validated['completed_at'] = null;
        }

        // If column changed, set position to end of new column
        if ($oldColumnId != $validated['column_id']) {
            $validated['position'] = Task::getNextPositionInColumn($validated['column_id']);
        }

        $task->update($validated);

        // Only sync assignees if not a simple column change from board
        $newAssignees = array_map('intval', $validated['assignees'] ?? []);
        sort($oldAssignees);
        sort($newAssignees);
        if (!$request->input('column_change_only')) {
            $task->users()->sync($newAssignees);
        }

        // Log meaningful changes
        $userId = auth()->id();

        // Status changes
        if ($oldStatus !== $validated['status']) {
            if ($validated['status'] === 'completed') {
                \App\Models\TaskActivity::log($task->id, $userId, 'completed', null);
            } elseif ($oldStatus === 'completed') {
                \App\Models\TaskActivity::log($task->id, $userId, 'reopened', null);
            } else {
                \App\Models\TaskActivity::log($task->id, $userId, 'status_changed', [
                    'from' => $oldStatus,
                    'to' => $validated['status'],
                ]);
            }
        }

        // Assignee changes (only if assignees were actually synced and actually changed)
        if (!$request->input('column_change_only') && $oldAssignees !== $newAssignees) {
            \App\Models\TaskActivity::log($task->id, $userId, 'assignees_changed', [
                'added' => array_diff($newAssignees, $oldAssignees),
                'removed' => array_diff($oldAssignees, $newAssignees),
            ]);
        }

        app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);

        // Check if this is from the board view
        $fromBoard = $request->input('from_board');

        // HTMX request
        if (request()->header('HX-Request')) {
            if ($fromBoard && $oldColumnId != $task->column_id) {
                // Board/Phase board context: return updated source column with out-of-band swap for destination
                return $this->handleBoardColumnChange($project, $phase, $oldColumnId, $task->column_id, $fromBoard === '1');
            } elseif ($oldColumnId != $task->column_id) {
                // Legacy phase kanban view: return entire kanban board (for old kanban-board partial if still used)
                $columns = $project->columns()->with('tasks')->get();
                return view('tasks.partials.kanban-board', compact('project', 'phase', 'columns'));
            }
        }

        // Regular form submission
        $redirectRoute = $fromBoard === '1' ? 'projects.board' : 'projects.board';

        // Build redirect parameters
        if ($fromBoard === '1') {
            // Project board: preserve phase and assigned filters
            $redirectParams = ['project' => $project];

            // Preserve phase filter
            if ($request->has('filter_phase_id') || $request->query('phase')) {
                $redirectParams['phase'] = $request->input('filter_phase_id') ?? $request->query('phase');
            }

            // Preserve assigned filter
            if ($request->has('filter_assigned') || $request->query('assigned')) {
                $redirectParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
            }
        } else {
            // Phase-specific board
            $redirectParams = ['project' => $project, 'phase' => $phase->id];

            // Preserve assigned filter if present
            if ($request->has('filter_assigned') || $request->query('assigned')) {
                $redirectParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
            }
        }

        return redirect()->route($redirectRoute, $redirectParams)
            ->with('success', 'Task updated successfully.');
    }

    /**
     * Handle board column change with out-of-band swaps
     * Works for both project board (all tasks) and phase board (phase tasks only)
     */
    protected function handleBoardColumnChange(Project $project, Phase $phase, int $oldColumnId, int $newColumnId, bool $isProjectBoard = true)
    {
        $columns = $project->columns;

        if ($isProjectBoard) {
            // Build task query with same filtering logic as board view
            $tasksQuery = \App\Models\Task::whereHas('phase', function ($query) use ($project) {
                $query->where('project_id', $project->id);
            });

            // Apply phase filter if provided in request
            if (request('phase')) {
                $tasksQuery->where('phase_id', request('phase'));
            }

            // Apply assignment filter if provided in request
            $assigned = request('assigned');
            if ($assigned === 'me') {
                // Filter to tasks assigned to current user
                $tasksQuery->whereHas('users', function ($query) {
                    $query->where('users.id', auth()->id());
                });
            } elseif ($assigned === 'none') {
                // Filter to unassigned tasks
                $tasksQuery->whereDoesntHave('users');
            } elseif ($assigned && is_numeric($assigned)) {
                // Filter to tasks assigned to specific user
                $tasksQuery->whereHas('users', function ($query) use ($assigned) {
                    $query->where('users.id', $assigned);
                });
            }

            // Apply priority/weight filters if provided in request
            if (request('priority') && in_array(request('priority'), \App\Models\Task::PRIORITY_VALUES)) {
                $tasksQuery->where('priority', request('priority'));
            }
            if (request('weight') && in_array(request('weight'), \App\Models\Task::WEIGHT_VALUES)) {
                $tasksQuery->where('weight', request('weight'));
            }

            $tasks = $tasksQuery
                ->with(['phase', 'users'])
                ->withBoardDependencySummary()
                ->get()
                ->groupBy('column_id');
        } else {
            // Load only tasks for this specific phase
            $tasks = $phase->tasks()
                ->with(['phase', 'users'])
                ->withBoardDependencySummary()
                ->get()
                ->groupBy('column_id');
        }

        // Get the source and destination columns
        $sourceColumn = $columns->firstWhere('id', $oldColumnId);
        $destColumn = $columns->firstWhere('id', $newColumnId);

        // Render both column task lists
        $sourceHtml = view('projects.partials.board-column-tasks', [
            'column' => $sourceColumn,
            'columnTasks' => $tasks->get($oldColumnId, collect()),
            'project' => $project,
            'allColumns' => $columns,
            'isProjectBoard' => $isProjectBoard
        ])->render();

        $destHtml = view('projects.partials.board-column-tasks', [
            'column' => $destColumn,
            'columnTasks' => $tasks->get($newColumnId, collect()),
            'project' => $project,
            'allColumns' => $columns,
            'isProjectBoard' => $isProjectBoard,
            'isOob' => true
        ])->render();

        return response($sourceHtml . $destHtml);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project, Phase $phase, Task $task)
    {
        // Check authorization: user owns task or is admin
        // Clients can only delete tasks they created
        $user = auth()->user();
        if ($user->isClient() && $task->created_by !== $user->id) {
            abort(403, 'You are not authorized to delete this task.');
        }

        if (!$user->isClient() && $task->created_by !== $user->id && !$user->isAdmin()) {
            abort(403, 'You are not authorized to delete this task.');
        }

        $task->delete();

        // HTMX request - return empty to remove the task card
        if (request()->header('HX-Request')) {
            return response('', 200);
        }

        return redirect()->route('projects.board', ['project' => $project, 'phase' => $phase->id])
            ->with('success', 'Task deleted successfully.');
    }

    /**
     * Move task up in its column (swap with previous task)
     */
    public function moveUp(Request $request, Project $project, Phase $phase, Task $task)
    {
        $task->moveUp();

        $fromBoard = $request->input('from_board');

        // HTMX request - return the updated column's task list
        if (request()->header('HX-Request')) {
            if ($fromBoard === '1') {
                // Board context: return board-column-tasks partial
                return $this->returnBoardColumnTasks(
                    $project,
                    $task->column_id,
                    $request->input('filter_phase_id'),
                    $request->input('filter_assigned'),
                    $request->input('filter_priority'),
                    $request->input('filter_weight')
                );
            } else {
                // Phase context: return phase column-tasks partial
                $column = $task->column;
                $columnTasks = $phase->tasks()->where('column_id', $column->id)->get();
                return view('tasks.partials.column-tasks', compact('project', 'phase', 'column', 'columnTasks'));
            }
        }

        // Regular request - redirect based on context
        $redirectRoute = $fromBoard === '1' ? 'projects.board' : 'projects.board';
        $redirectParams = $fromBoard === '1' ? [$project] : ['project' => $project, 'phase' => $phase->id];

        return redirect()->route($redirectRoute, $redirectParams)
            ->with('success', 'Task moved up.');
    }

    /**
     * Move task down in its column (swap with next task)
     */
    public function moveDown(Request $request, Project $project, Phase $phase, Task $task)
    {
        $task->moveDown();

        $fromBoard = $request->input('from_board');

        // HTMX request - return the updated column's task list
        if (request()->header('HX-Request')) {
            if ($fromBoard === '1') {
                // Board context: return board-column-tasks partial
                return $this->returnBoardColumnTasks(
                    $project,
                    $task->column_id,
                    $request->input('filter_phase_id'),
                    $request->input('filter_assigned'),
                    $request->input('filter_priority'),
                    $request->input('filter_weight')
                );
            } else {
                // Phase context: return phase column-tasks partial
                $column = $task->column;
                $columnTasks = $phase->tasks()->where('column_id', $column->id)->get();
                return view('tasks.partials.column-tasks', compact('project', 'phase', 'column', 'columnTasks'));
            }
        }

        // Regular request - redirect based on context
        $redirectRoute = $fromBoard === '1' ? 'projects.board' : 'projects.board';
        $redirectParams = $fromBoard === '1' ? [$project] : ['project' => $project, 'phase' => $phase->id];

        return redirect()->route($redirectRoute, $redirectParams)
            ->with('success', 'Task moved down.');
    }

    /**
     * Admin view for managing tasks in a phase
     */
    public function adminIndex(Project $project, Phase $phase)
    {
        $tasks = $phase->tasks()->with(['users', 'column'])->get();

        return view('admin.phases.tasks.index', compact('project', 'phase', 'tasks'));
    }

    /**
     * Bulk delete tasks (admin only)
     */
    public function bulkDelete(Request $request, Project $project, Phase $phase)
    {
        $validated = $request->validate([
            'task_ids' => 'required|array',
            'task_ids.*' => 'exists:tasks,id',
        ]);

        // Ensure all selected tasks belong to this phase
        $tasksToDelete = Task::whereIn('id', $validated['task_ids'])
            ->where('phase_id', $phase->id)
            ->get();

        if ($tasksToDelete->isEmpty()) {
            return back()->with('error', 'No valid tasks selected for deletion.');
        }

        $deletedCount = $tasksToDelete->count();

        // Delete the tasks (this will also handle relationships due to cascade)
        Task::whereIn('id', $tasksToDelete->pluck('id'))->delete();

        return back()->with('success', "Successfully deleted {$deletedCount} task(s).");
    }

    /**
     * Helper method to return board column tasks for HTMX
     */
    protected function returnBoardColumnTasks(Project $project, int $columnId, $filterPhaseId = null, $filterAssigned = null, $filterPriority = null, $filterWeight = null)
    {
        $columns = $project->columns;
        $column = $columns->firstWhere('id', $columnId);

        // Build query with optional filters
        $query = \App\Models\Task::where('column_id', $columnId);

        // Apply phase filter if provided
        if ($filterPhaseId) {
            $query->where('phase_id', $filterPhaseId);
        }

        // Apply assignment filter if provided
        if ($filterAssigned === 'me') {
            $query->whereHas('users', function ($q) {
                $q->where('users.id', auth()->id());
            });
        } elseif ($filterAssigned === 'none') {
            $query->whereDoesntHave('users');
        } elseif ($filterAssigned && is_numeric($filterAssigned)) {
            $query->whereHas('users', function ($q) use ($filterAssigned) {
                $q->where('users.id', $filterAssigned);
            });
        }

        // Apply priority filter if provided
        if ($filterPriority) {
            $query->where('priority', $filterPriority);
        }

        // Apply weight filter if provided
        if ($filterWeight) {
            $query->where('weight', $filterWeight);
        }

        $columnTasks = $query->with(['phase', 'users', 'creator'])->withBoardDependencySummary()->get();

        return view('projects.partials.board-column-tasks', [
            'column' => $column,
            'columnTasks' => $columnTasks,
            'project' => $project,
            'allColumns' => $columns,
            'isProjectBoard' => true,
            'filterPhaseId' => $filterPhaseId,
            'filterPriority' => $filterPriority,
            'filterWeight' => $filterWeight,
        ]);
    }

    /**
     * Get users sorted for assignment: current user first, then recent assignees on this project, then alphabetically
     */
    private function getSortedUsersForProject($project, $currentUser)
    {
        // Get all users assigned to tasks in this project, ordered by most recent assignment
        $recentAssigneeIds = \DB::table('task_user')
            ->join('tasks', 'task_user.task_id', '=', 'tasks.id')
            ->join('columns', 'tasks.column_id', '=', 'columns.id')
            ->where('columns.project_id', $project->id)
            ->select('task_user.user_id', \DB::raw('MAX(task_user.created_at) as last_assigned_at'))
            ->groupBy('task_user.user_id')
            ->orderBy('last_assigned_at', 'desc')
            ->pluck('user_id')
            ->toArray();

        // Get all users
        $allUsers = \App\Models\User::all();

        // Separate current user, recent assignees, and others
        $sortedUsers = collect();

        // 1. Current user first (if exists)
        if ($currentUser) {
            $sortedUsers->push($allUsers->find($currentUser->id));
        }

        // 2. Recent assignees (excluding current user if already added)
        $recentAssignees = $allUsers->whereIn('id', $recentAssigneeIds)
            ->sortBy(function ($user) use ($recentAssigneeIds) {
                return array_search($user->id, $recentAssigneeIds);
            });

        foreach ($recentAssignees as $user) {
            if (!$sortedUsers->contains('id', $user->id)) {
                $sortedUsers->push($user);
            }
        }

        // 3. All other users sorted alphabetically
        $remainingUsers = $allUsers->whereNotIn('id', $sortedUsers->pluck('id'))
            ->sortBy('name');

        foreach ($remainingUsers as $user) {
            $sortedUsers->push($user);
        }

        return $sortedUsers->filter(); // Remove nulls (in case current user doesn't exist)
    }
}
