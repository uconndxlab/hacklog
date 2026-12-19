<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('list_tasks')]
#[Title('List Tasks')]
#[Description('List tasks across accessible projects with optional filters for project, status, assignee (me, unassigned, or user ID), overdue, and due this week.')]
class ListTasksTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        $projectId = $request->get('project_id');
        $status = $request->get('status');
        $assignee = $request->get('assignee');
        $overdue = filter_var($request->get('overdue', false), FILTER_VALIDATE_BOOLEAN);
        $dueThisWeek = filter_var($request->get('due_this_week', false), FILTER_VALIDATE_BOOLEAN);
        $limit = max(1, min(100, (int) $request->get('limit', 25)));

        $query = Task::withoutGlobalScope('ordered')
            ->whereHas('column.project', fn ($q) => $q->visibleTo($user))
            ->with(['column.project', 'phase', 'users']);

        if ($projectId !== null && $projectId !== '') {
            $projectIdInt = (int) $projectId;
            if (! Project::visibleTo($user)->whereKey($projectIdInt)->exists()) {
                return Response::error("Project #{$projectIdInt} was not found or is not accessible.");
            }
            $query->whereHas('column', fn ($q) => $q->where('project_id', $projectIdInt));
        }

        if (is_string($status) && trim($status) !== '') {
            $status = trim($status);
            if (! in_array($status, Task::STATUSES, true)) {
                return Response::error('Invalid status. Allowed values: '.implode(', ', Task::STATUSES).'.');
            }
            $query->where('status', $status);
        }

        if ($assignee !== null && $assignee !== '') {
            $assigneeStr = strtolower(trim((string) $assignee));
            if ($assigneeStr === 'me') {
                $query->whereHas('users', fn ($q) => $q->where('users.id', $user->id));
            } elseif ($assigneeStr === 'unassigned') {
                $query->whereDoesntHave('users');
            } elseif (ctype_digit($assigneeStr)) {
                $assigneeId = (int) $assigneeStr;
                $query->whereHas('users', fn ($q) => $q->where('users.id', $assigneeId));
            } else {
                return Response::error('Invalid assignee filter. Use "me", "unassigned", or a numeric user ID.');
            }
        }

        if ($overdue) {
            $query->where('status', '!=', 'completed')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', today());
        }

        if ($dueThisWeek) {
            $query->where('status', '!=', 'completed')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '>=', today())
                ->whereDate('due_date', '<=', today()->endOfWeek());
        }

        $tasks = $query
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('due_date', 'asc')
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();

        return Response::json([
            'count' => $tasks->count(),
            'tasks' => $tasks->map(function (Task $task): array {
                $project = $task->column?->project;

                return [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'weight' => $task->weight,
                    'due_date' => $task->due_date?->toDateString(),
                    'is_overdue' => $task->isOverdue(),
                    'project' => $project ? [
                        'id' => $project->id,
                        'name' => $project->name,
                    ] : null,
                    'column' => $task->column ? [
                        'id' => $task->column->id,
                        'name' => $task->column->name,
                    ] : null,
                    'phase' => $task->phase ? [
                        'id' => $task->phase->id,
                        'name' => $task->phase->name,
                    ] : null,
                    'assignees' => $task->users->map(fn (User $u): array => [
                        'id' => $u->id,
                        'name' => $u->name,
                    ])->values()->all(),
                    'board_url' => $project ? route('projects.board', $project) : null,
                ];
            })->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()
                ->description('Optional project ID to filter tasks by.'),
            'status' => $schema->string()
                ->enum(Task::STATUSES)
                ->description('Optional task status filter.'),
            'assignee' => $schema->string()
                ->description('Filter by assignee: "me", "unassigned", or a numeric user ID.'),
            'overdue' => $schema->boolean()
                ->description('If true, return only incomplete tasks whose due date is in the past.'),
            'due_this_week' => $schema->boolean()
                ->description('If true, return only incomplete tasks due between today and the end of this week.'),
            'limit' => $schema->integer()
                ->description('Maximum number of tasks to return (default 25, max 100).'),
        ];
    }
}
