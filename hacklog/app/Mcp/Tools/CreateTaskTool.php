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

#[Name('create_task')]
#[Title('Create Task')]
#[Description('Create a new task in an accessible Hacklog project (team and admin users only). Defaults to the project\'s first column if column_id is omitted.')]
class CreateTaskTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        if ($user->isClient()) {
            return Response::error('Client accounts have read-only access and cannot create tasks.');
        }

        $projectId = (int) $request->get('project_id');
        if ($projectId <= 0) {
            return Response::error('A valid project_id is required.');
        }

        $project = Project::visibleTo($user)->with(['columns', 'phases'])->find($projectId);
        if (! $project) {
            return Response::error("Project #{$projectId} was not found or is not accessible.");
        }

        $title = trim((string) $request->get('title', ''));
        if ($title === '') {
            return Response::error('Task title is required.');
        }
        if (mb_strlen($title) > 255) {
            return Response::error('Task title must not exceed 255 characters.');
        }

        $columnId = $request->get('column_id');
        if ($columnId !== null && $columnId !== '') {
            $column = $project->columns->firstWhere('id', (int) $columnId);
            if (! $column) {
                return Response::error("Column #{$columnId} does not belong to project #{$project->id}.");
            }
        } else {
            $column = $project->columns->first();
            if (! $column) {
                return Response::error("Project #{$project->id} has no board columns. Create columns before adding tasks.");
            }
        }

        $phaseId = $request->get('phase_id');
        $resolvedPhaseId = null;
        if ($phaseId !== null && $phaseId !== '') {
            $phase = $project->phases->firstWhere('id', (int) $phaseId);
            if (! $phase) {
                return Response::error("Phase #{$phaseId} does not belong to project #{$project->id}.");
            }
            $resolvedPhaseId = $phase->id;
        }

        $status = $request->get('status', 'planned');
        $status = is_string($status) && trim($status) !== '' ? trim($status) : 'planned';
        if (! in_array($status, Task::STATUSES, true)) {
            return Response::error('Invalid status. Allowed values: '.implode(', ', Task::STATUSES).'.');
        }

        $priority = $request->get('priority');
        if ($priority !== null && $priority !== '') {
            $priority = trim((string) $priority);
            if (! in_array($priority, Task::PRIORITY_VALUES, true)) {
                return Response::error('Invalid priority. Allowed values: '.implode(', ', Task::PRIORITY_VALUES).'.');
            }
        } else {
            $priority = null;
        }

        $weight = $request->get('weight');
        if ($weight !== null && $weight !== '') {
            $weight = strtolower(trim((string) $weight));
            if (! in_array($weight, Task::WEIGHT_VALUES, true)) {
                return Response::error('Invalid weight. Allowed values: '.implode(', ', Task::WEIGHT_VALUES).'.');
            }
        } else {
            $weight = null;
        }

        $dueDate = $request->get('due_date');
        $resolvedDueDate = null;
        if ($dueDate !== null && $dueDate !== '') {
            try {
                $resolvedDueDate = Carbon::parse((string) $dueDate)->toDateString();
            } catch (\Throwable) {
                return Response::error('Invalid due_date format. Use YYYY-MM-DD.');
            }
        }

        $assigneeIds = $request->get('assignee_ids');
        $validAssigneeIds = [];
        if (is_array($assigneeIds) && $assigneeIds !== []) {
            $requestedIds = array_values(array_unique(array_map('intval', $assigneeIds)));
            $validAssigneeIds = User::whereIn('id', $requestedIds)->pluck('id')->all();
        }

        $description = $request->get('description');
        $description = is_string($description) ? $description : null;

        $task = Task::create([
            'column_id' => $column->id,
            'phase_id' => $resolvedPhaseId,
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'weight' => $weight,
            'due_date' => $resolvedDueDate,
            'position' => Task::getNextPositionInColumn($column->id),
            'created_by' => $user->id,
            'updated_by' => $user->id,
            'completed_at' => $status === 'completed' ? now() : null,
        ]);

        if ($validAssigneeIds !== []) {
            $task->users()->sync($validAssigneeIds);
            TaskActivity::log($task->id, $user->id, 'assignees_changed', ['added' => $validAssigneeIds]);
        }

        app(ProjectSlackNotificationService::class)->queueTaskCreated($task);

        $task->load(['column', 'phase', 'users']);

        return Response::json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'weight' => $task->weight,
            'due_date' => $task->due_date?->toDateString(),
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'column' => [
                'id' => $column->id,
                'name' => $column->name,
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
            'project_id' => $schema->integer()
                ->description('The ID of the project to create the task in.')
                ->required(),
            'title' => $schema->string()
                ->description('The title of the task.')
                ->required(),
            'description' => $schema->string()
                ->description('Optional detailed description for the task.'),
            'column_id' => $schema->integer()
                ->description('Optional board column ID (defaults to the project\'s first column).'),
            'phase_id' => $schema->integer()
                ->description('Optional phase ID within the project.'),
            'status' => $schema->string()
                ->enum(Task::STATUSES)
                ->description('Task status (defaults to "planned").'),
            'priority' => $schema->string()
                ->enum(Task::PRIORITY_VALUES)
                ->description('Optional priority level (high, medium, low).'),
            'weight' => $schema->string()
                ->enum(Task::WEIGHT_VALUES)
                ->description('Optional effort weight (xs, s, m, l, xl).'),
            'due_date' => $schema->string()
                ->description('Optional due date in YYYY-MM-DD format.'),
            'assignee_ids' => $schema->array()
                ->items($schema->integer())
                ->description('Optional list of user IDs to assign to the task.'),
        ];
    }
}
