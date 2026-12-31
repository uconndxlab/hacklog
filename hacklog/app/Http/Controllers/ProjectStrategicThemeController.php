<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectThemeAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;


class ProjectStrategicThemeController extends Controller
{
    public function show(Request $request, Project $project): JsonResponse
    {
        abort_unless($project->isSharedWith($request->user()), 404);

        return response()->json([
            'strategic_theme' => $project->strategicTheme?->only(['id', 'name', 'description', 'active']),
        ]);
    }

    public function update(Request $request, Project $project): Response
    {
        $data = $request->validate(ProjectThemeAssignment::rules($request, $project, required: true));
        ProjectThemeAssignment::save($request->user(), $project, [], $data);

        return response()->noContent();
    }
}
