<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StrategicTheme extends Model
{
    protected $fillable = ['name', 'description', 'active'];

    protected $hidden = ['normalized_name'];

    protected $attributes = ['active' => true];

    protected $casts = ['active' => 'boolean'];

    public static function normalizeName(string $name): string
    {
        return mb_convert_case(Str::trim($name), MB_CASE_FOLD, 'UTF-8');
    }

    protected function name(): Attribute
    {
        return Attribute::set(function (?string $value): array {
            $name = Str::trim($value ?? '');

            if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
                throw ValidationException::withMessages([
                    'name' => 'The name must contain between 1 and 255 characters.',
                ]);
            }

            return ['name' => $name, 'normalized_name' => self::normalizeName($name)];
        });
    }

    public static function filterLabels(User $user): array
    {
        $themes = self::query()
            ->when(! $user->canSeeAllProjects(), fn ($query) => $query->whereHas(
                'projects', fn ($projects) => $projects->visibleTo($user)
            ))
            ->orderBy('normalized_name')
            ->get(['id', 'name', 'active']);

        $labels = ['none' => 'No Strategic Theme'];
        foreach ($themes as $theme) {
            $labels[$theme->id] = $theme->name.($theme->active ? '' : ' (inactive)');
        }

        return $labels;
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
