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

#[Name('add_task_comment')]
#[Title('Add Task Comment')]
#[Description('Add a comment to an existing task in an accessible Hacklog project (team and admin users only).')]
class AddTaskCommentTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        if ($user->isClient()) {
            return Response::error('Client accounts have read-only access and cannot comment on tasks.');
        }

        $taskId = (int) $request->get('task_id');
        if ($taskId <= 0) {
            return Response::error('A valid task_id is required.');
        }

        $body = trim((string) $request->get('body', ''));
        if ($body === '') {
            return Response::error('A non-empty comment body is required.');
        }

        if (mb_strlen($body) > 1000) {
            return Response::error('Comment body cannot exceed 1000 characters.');
        }

        $task = Task::withoutGlobalScope('ordered')
            ->with(['column.project'])
            ->find($taskId);

        $project = $task?->column?->project;

        if (! $task || ! $project || ! Project::visibleTo($user)->whereKey($project->id)->exists()) {
            return Response::error("Task #{$taskId} was not found or is not accessible.");
        }

        $comment = TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);

        return Response::json([
            'created' => true,
            'comment' => [
                'id' => $comment->id,
                'task_id' => $task->id,
                'author' => [
                    'id' => $user->id,
                    'name' => $user->name,
                ],
                'body' => $comment->body,
                'created_at' => $comment->created_at?->toIso8601String(),
            ],
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'project' => [
                    'id' => $project->id,
                    'name' => $project->name,
                ],
                'board_url' => route('projects.board', $project),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()
                ->description('The ID of the task to comment on.')
                ->required(),
            'body' => $schema->string()
                ->description('The comment text (required, max 1000 characters).')
                ->required(),
        ];
    }
}
