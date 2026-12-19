<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Services\ProjectSlackNotificationService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('claim_task')]
#[Title('Claim Task')]
#[Description('Self-assign an unassigned task in an accessible Hacklog project (team and admin users only) and record a task activity entry.')]
class ClaimTaskTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        if ($user->isClient()) {
            return Response::error('Client accounts have read-only access and cannot claim tasks.');
        }

        $taskId = (int) $request->get('task_id');
        if ($taskId <= 0) {
            return Response::error('A valid task_id is required.');
        }

        $task = Task::withoutGlobalScope('ordered')
            ->with(['column.project', 'users'])
            ->find($taskId);

        $project = $task?->column?->project;

        if (! $task || ! $project || ! Project::visibleTo($user)->whereKey($project->id)->exists()) {
            return Response::error("Task #{$taskId} was not found or is not accessible.");
        }

        if ($task->users->isNotEmpty()) {
            return Response::error("Task #{$task->id} is already assigned and cannot be claimed.");
        }

        $task->users()->syncWithoutDetaching([$user->id]);
        $task->updated_by = $user->id;
        $task->save();

        TaskActivity::log($task->id, $user->id, 'assignees_changed', ['added' => [$user->id]]);

        app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);

        $task->load('users');

        return Response::json([
            'claimed' => true,
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'project' => [
                    'id' => $project->id,
                    'name' => $project->name,
                ],
                'assignees' => $task->users->map(fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                ])->values()->all(),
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
                ->description('The ID of the unassigned task to claim.')
                ->required(),
        ];
    }
}
