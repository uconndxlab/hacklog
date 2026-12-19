<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('get_task')]
#[Title('Get Task')]
#[Description('Get full details for a single task in an accessible project, including description, status, priority, weight, due date, assignees, phase, column, and recent comments.')]
class GetTaskTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        $taskId = (int) $request->get('task_id');
        if ($taskId <= 0) {
            return Response::error('A valid task_id is required.');
        }

        $task = Task::withoutGlobalScope('ordered')
            ->with([
                'column.project',
                'phase',
                'users',
                'creator',
                'updater',
                'comments' => fn ($q) => $q->with('user')->limit(10),
            ])
            ->find($taskId);

        $project = $task?->column?->project;

        if (! $task || ! $project || ! Project::visibleTo($user)->whereKey($project->id)->exists()) {
            return Response::error("Task #{$taskId} was not found or is not accessible.");
        }

        return Response::json([
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'priority' => $task->priority,
            'weight' => $task->weight,
            'start_date' => $task->start_date?->toDateString(),
            'due_date' => $task->due_date?->toDateString(),
            'is_overdue' => $task->isOverdue(),
            'completed_at' => $task->completed_at?->toIso8601String(),
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'board_url' => route('projects.board', $project),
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
            'created_by' => $task->creator ? [
                'id' => $task->creator->id,
                'name' => $task->creator->name,
            ] : null,
            'updated_by' => $task->updater ? [
                'id' => $task->updater->id,
                'name' => $task->updater->name,
            ] : null,
            'recent_comments' => $task->comments->map(fn (TaskComment $comment): array => [
                'id' => $comment->id,
                'author' => $comment->user?->name ?? 'Unknown',
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()
                ->description('The ID of the task to retrieve.')
                ->required(),
        ];
    }
}
