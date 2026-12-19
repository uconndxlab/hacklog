<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('search_projects')]
#[Title('Search Projects')]
#[Description('Search accessible Hacklog projects by keyword and optional status filter. Returns project ID, name, status, and board URL.')]
class SearchProjectsTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        $query = trim((string) $request->get('query', ''));
        $status = $request->get('status');
        $status = is_string($status) && trim($status) !== '' ? trim($status) : null;
        $limit = max(1, min(100, (int) $request->get('limit', 25)));

        if ($query !== '') {
            $projects = Project::search($query)
                ->query(function ($builder) use ($user, $status) {
                    $builder->visibleTo($user)->with('statusDefinition');

                    if ($status !== null) {
                        $builder->where('status', $status);
                    }

                    $builder->orderBy('name');
                })
                ->take($limit)
                ->get();
        } else {
            $builder = Project::visibleTo($user)->with('statusDefinition');

            if ($status !== null) {
                $builder->where('status', $status);
            }

            $projects = $builder->orderBy('name')->limit($limit)->get();
        }

        return Response::json([
            'count' => $projects->count(),
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'status_label' => $project->statusLabel(),
                'board_url' => route('projects.board', $project),
            ])->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Optional search query to match against project names and descriptions.'),
            'status' => $schema->string()
                ->description('Optional project status key filter (e.g. planning, active, on_hold, completed, archived).'),
            'limit' => $schema->integer()
                ->description('Maximum number of projects to return (default 25, max 100).'),
        ];
    }
}
