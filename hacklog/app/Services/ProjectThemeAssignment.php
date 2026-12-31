<?php

namespace App\Services;

use App\Models\Project;
use App\Models\StrategicTheme;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectThemeAssignment
{
    private static function allowed(User $user, ?Project $project): bool
    {
        return ($user->isAdmin() || $user->isTeam()) && (! $project || $project->isSharedWith($user));
    }

    public static function options(User $user, ?Project $project = null)
    {
        if (! self::allowed($user, $project)) {
            return null;
        }

        return StrategicTheme::where('active', true)
            ->when($project?->strategic_theme_id, fn ($query, $id) => $query->orWhere('id', $id))
            ->orderBy('normalized_name')->get(['id', 'name', 'active']);
    }

    public static function rules(Request $request, ?Project $project = null, bool $required = false): array
    {
        if ($required || $request->has('strategic_theme_id')) {
            abort_unless(self::allowed($request->user(), $project), 403);
        }

        return ['strategic_theme_id' => [$required ? 'present' : 'sometimes', 'nullable', 'integer', 'min:1']];
    }

    public static function save(User $actor, ?Project $project, array $attributes, array $validated): Project
    {
        // Only accept assignments through the validated field, never via a general fill.
        abort_if(array_key_exists('strategic_theme_id', $attributes) || $project?->isDirty('strategic_theme_id'), 403);

        // Unrelated settings updates must leave the current assignment untouched.
        if (! array_key_exists('strategic_theme_id', $validated)) {
            if (! $project) {
                return Project::create($attributes);
            }

            $project->update($attributes);

            return $project;
        }

        abort_unless(self::allowed($actor, $project), 403);
        $id = $validated['strategic_theme_id'];

        return DB::transaction(function () use ($project, $attributes, $id) {
            $current = $project ? Project::lockForUpdate()->findOrFail($project->id) : new Project;
            $changed = (string) $current->strategic_theme_id !== (string) $id;

            if ($changed && $id !== null && ! StrategicTheme::where('active', true)->lockForUpdate()->find($id)) {
                throw ValidationException::withMessages([
                    'strategic_theme_id' => 'Choose an active strategic theme or clear the assignment.',
                ]);
            }

            $current->fill($attributes);
            if ($changed) {
                $current->strategic_theme_id = $id;
            }
            if (! $current->exists || $current->isDirty()) {
                $current->save();
            }

            return $current;
        }, 3);
    }
}
