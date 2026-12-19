<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Services\ProjectSlackNotificationService;
use Carbon\Carbon;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('update_task')]
#[Title('Update Task')]
#[Description('Update an existing task in an accessible Hacklog project (team and admin users only). Supports updating title, description, status, priority, weight, due_date, column_id, phase_id, and assignee_ids.')]
class UpdateTaskTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        if ($user->isClient()) {
            return Response::error('Client accounts have read-only access and cannot update tasks.');
        }

        $taskId = (int) $request->get('task_id');
        if ($taskId <= 0) {
            return Response::error('A valid task_id is required.');
        }

        $task = Task::withoutGlobalScope('ordered')
            ->with(['column.project.columns', 'column.project.phases', 'phase', 'users'])
            ->find($taskId);

        $project = $task?->column?->project;

        if (! $task || ! $project || ! Project::visibleTo($user)->whereKey($project->id)->exists()) {
            return Response::error("Task #{$taskId} was not found or is not accessible.");
        }

        $args = $request->all();

        $oldStatus = $task->status;
        $oldColumnId = $task->column_id;
        $oldPhaseId = $task->phase_id;
        $oldDueDate = $task->due_date?->toDateString();

        if (array_key_exists('title', $args)) {
            $title = trim((string) $args['title']);
            if ($title === '') {
                return Response::error('Task title cannot be empty.');
            }
            if (mb_strlen($title) > 255) {
                return Response::error('Task title must not exceed 255 characters.');
            }
            $task->title = $title;
        }

        if (array_key_exists('description', $args)) {
            $task->description = $args['description'] !== null ? (string) $args['description'] : null;
        }

        if (array_key_exists('status', $args) && $args['status'] !== null && $args['status'] !== '') {
            $status = trim((string) $args['status']);
            if (! in_array($status, Task::STATUSES, true)) {
                return Response::error('Invalid status. Allowed values: '.implode(', ', Task::STATUSES).'.');
            }
            $task->status = $status;
            if ($status === 'completed' && $oldStatus !== 'completed') {
                $task->completed_at = now();
            } elseif ($status !== 'completed' && $oldStatus === 'completed') {
                $task->completed_at = null;
            }
        }

        if (array_key_exists('priority', $args)) {
            $priority = $args['priority'];
            if ($priority === null || $priority === '') {
                $task->priority = null;
            } else {
                $priority = trim((string) $priority);
                if (! in_array($priority, Task::PRIORITY_VALUES, true)) {
                    return Response::error('Invalid priority. Allowed values: '.implode(', ', Task::PRIORITY_VALUES).'.');
                }
                $task->priority = $priority;
            }
        }

        if (array_key_exists('weight', $args)) {
            $weight = $args['weight'];
            if ($weight === null || $weight === '') {
                $task->weight = null;
            } else {
                $weight = strtolower(trim((string) $weight));
                if (! in_array($weight, Task::WEIGHT_VALUES, true)) {
                    return Response::error('Invalid weight. Allowed values: '.implode(', ', Task::WEIGHT_VALUES).'.');
                }
                $task->weight = $weight;
            }
        }

        if (array_key_exists('due_date', $args)) {
            $dueDate = $args['due_date'];
            if ($dueDate === null || $dueDate === '') {
                $task->due_date = null;
            } else {
                try {
                    $task->due_date = Carbon::parse((string) $dueDate)->toDateString();
                } catch (\Throwable) {
                    return Response::error('Invalid due_date format. Use YYYY-MM-DD.');
                }
            }
        }

        $newColumn = null;
        if (array_key_exists('column_id', $args) && $args['column_id'] !== null && $args['column_id'] !== '') {
            $newColumn = $project->columns->firstWhere('id', (int) $args['column_id']);
            if (! $newColumn) {
                return Response::error("Column #{$args['column_id']} does not belong to project #{$project->id}.");
            }
            if ($newColumn->id !== $oldColumnId) {
                $task->column_id = $newColumn->id;
                $task->position = Task::getNextPositionInColumn($newColumn->id);
            }
        }

        $newPhase = null;
        if (array_key_exists('phase_id', $args)) {
            $phaseId = $args['phase_id'];
            if ($phaseId === null || $phaseId === '' || (int) $phaseId === 0) {
                $task->phase_id = null;
            } else {
                $newPhase = $project->phases->firstWhere('id', (int) $phaseId);
                if (! $newPhase) {
                    return Response::error("Phase #{$phaseId} does not belong to project #{$project->id}.");
                }
                $task->phase_id = $newPhase->id;
            }
        }

        $task->updated_by = $user->id;
        $task->save();

        if ($task->status !== $oldStatus) {
            if ($task->status === 'completed') {
                TaskActivity::log($task->id, $user->id, 'completed');
            } elseif ($oldStatus === 'completed') {
                TaskActivity::log($task->id, $user->id, 'reopened');
            } else {
                TaskActivity::log($task->id, $user->id, 'status_changed', [
                    'from' => $oldStatus,
                    'to' => $task->status,
                ]);
            }
        }

        if ($newColumn && $newColumn->id !== $oldColumnId) {
            TaskActivity::log($task->id, $user->id, 'column_changed', [
                'from' => $oldColumnId,
                'to' => $newColumn->id,
                'to_name' => $newColumn->name,
            ]);
        }

        if ($task->phase_id !== $oldPhaseId) {
            TaskActivity::log($task->id, $user->id, 'phase_changed', [
                'from' => $oldPhaseId,
                'to' => $task->phase_id,
                'to_name' => $newPhase?->name ?? 'None',
            ]);
        }

        $newDueDate = $task->due_date?->toDateString();
        if ($newDueDate !== $oldDueDate) {
            TaskActivity::log($task->id, $user->id, 'due_date_changed', [
                'from' => $oldDueDate,
                'to' => $newDueDate,
            ]);
        }

        if (array_key_exists('assignee_ids', $args) && is_array($args['assignee_ids'])) {
            $requestedIds = array_values(array_unique(array_map('intval', $args['assignee_ids'])));
            $validAssigneeIds = $requestedIds !== []
                ? User::whereIn('id', $requestedIds)->pluck('id')->all()
                : [];
            $changes = $task->users()->sync($validAssigneeIds);
            if ($changes['attached'] !== [] || $changes['detached'] !== []) {
                TaskActivity::log($task->id, $user->id, 'assignees_changed', [
                    'added' => $changes['attached'],
                    'removed' => $changes['detached'],
                ]);
            }
        }

        app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);

        $task->load(['column', 'phase', 'users']);

        return Response::json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'weight' => $task->weight,
            'due_date' => $task->due_date?->toDateString(),
            'is_overdue' => $task->isOverdue(),
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'column' => [
                'id' => $task->column->id,
                'name' => $task->column->name,
            ],
            'phase' => $task->phase ? [
                'id' => $task->phase->id,
                'name' => $task->phase->name,
            ] : null,
            'assignees' => $task->users->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
            ])->values()->all(),
            'board_url' => route('projects.board', $project),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()
                ->description('The ID of the task to update.')
                ->required(),
            'title' => $schema->string()
                ->description('Updated task title.'),
            'description' => $schema->string()
                ->description('Updated task description.'),
            'status' => $schema->string()
                ->enum(Task::STATUSES)
                ->description('Updated task status.'),
            'priority' => $schema->string()
                ->enum(Task::PRIORITY_VALUES)
                ->description('Updated priority (high, medium, low).'),
            'weight' => $schema->string()
                ->enum(Task::WEIGHT_VALUES)
                ->description('Updated effort weight (xs, s, m, l, xl).'),
            'due_date' => $schema->string()
                ->description('Updated due date in YYYY-MM-DD format (or empty string to clear).'),
            'column_id' => $schema->integer()
                ->description('Updated board column ID within the same project.'),
            'phase_id' => $schema->integer()
                ->description('Updated phase ID within the same project (or 0 to clear).'),
            'assignee_ids' => $schema->array()
                ->items($schema->integer())
                ->description('Complete list of user IDs to assign to the task (replaces existing assignees).'),
        ];
    }
}
