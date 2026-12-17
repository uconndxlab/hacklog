<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json([
                'projects' => [],
                'users' => [],
            ]);
        }

        $user = $request->user();

        $projects = Project::search($q)
            ->query(fn ($query) => $query
                ->visibleTo($user)
                ->with('statusDefinition')
                ->orderBy('name'))
            ->take(8)
            ->get()
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->statusLabel(),
                'status_color' => $project->statusColor(),
                'url' => route('projects.board', $project),
            ])
            ->values();

        $users = $user->isClient()
            ? collect()
            : User::search($q)
                ->query(fn ($query) => $query
                    ->where('active', true)
                    ->orderBy('name'))
                ->take(6)
                ->get()
                ->map(fn (User $matchedUser): array => [
                    'id' => $matchedUser->id,
                    'name' => $matchedUser->name,
                    'email' => $matchedUser->email,
                    'role' => $matchedUser->role,
                    'url' => route('users.show', $matchedUser),
                ])
                ->values();

        return response()->json([
            'projects' => $projects,
            'users' => $users,
        ]);
    }
}
