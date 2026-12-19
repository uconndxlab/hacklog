<?php

namespace App\Mcp\Tools;

use App\Models\Column;
use App\Models\Phase;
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

#[Name('get_project')]
#[Title('Get Project')]
#[Description('Get detailed information for an accessible project, including its phases, board columns, and task counts.')]
class GetProjectTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        $projectId = (int) $request->get('project_id');
        if ($projectId <= 0) {
            return Response::error('A valid project_id is required.');
        }

        $project = Project::visibleTo($user)
            ->with([
                'statusDefinition',
                'phases' => fn ($q) => $q->withCount('tasks')->orderBy('start_date')->orderBy('name'),
                'columns' => fn ($q) => $q->withCount('tasks'),
            ])
            ->find($projectId);

        if (! $project) {
            return Response::error("Project #{$projectId} was not found or is not accessible.");
        }

        $tasksQuery = Task::withoutGlobalScope('ordered')
            ->whereHas('column', fn ($q) => $q->where('project_id', $project->id));

        $statusCounts = (clone $tasksQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count) => (int) $count)
            ->all();

        $totalTasks = array_sum($statusCounts);
        $completedTasks = $statusCounts['completed'] ?? 0;
        $overdueTasks = (clone $tasksQuery)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->count();
        $unassignedTasks = (clone $tasksQuery)
            ->where('status', '!=', 'completed')
            ->whereDoesntHave('users')
            ->count();

        return Response::json([
            'id' => $project->id,
            'name' => $project->name,
            'description' => $project->description,
            'status' => $project->status,
            'status_label' => $project->statusLabel(),
            'launch_date' => $project->launch_date?->toDateString(),
            'board_url' => route('projects.board', $project),
            'task_counts' => [
                'total' => $totalTasks,
                'open' => $totalTasks - $completedTasks,
                'planned' => $statusCounts['planned'] ?? 0,
                'active' => $statusCounts['active'] ?? 0,
                'awaiting_feedback' => $statusCounts['awaiting_feedback'] ?? 0,
                'completed' => $completedTasks,
                'overdue' => $overdueTasks,
                'unassigned' => $unassignedTasks,
            ],
            'columns' => $project->columns->map(fn (Column $column): array => [
                'id' => $column->id,
                'name' => $column->name,
                'position' => $column->position,
                'is_default' => (bool) $column->is_default,
                'tasks_count' => (int) $column->tasks_count,
            ])->values()->all(),
            'phases' => $project->phases->map(fn (Phase $phase): array => [
                'id' => $phase->id,
                'name' => $phase->name,
                'status' => $phase->status,
                'start_date' => $phase->start_date?->toDateString(),
                'end_date' => $phase->end_date?->toDateString(),
                'tasks_count' => (int) $phase->tasks_count,
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()
                ->description('The ID of the project to retrieve.')
                ->required(),
        ];
    }
}
