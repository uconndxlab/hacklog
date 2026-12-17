<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ProjectStatus extends Model
{
    protected $fillable = [
        'key',
        'name',
        'color',
        'position',
        'show_in_active_views',
    ];

    protected $casts = [
        'position' => 'integer',
        'show_in_active_views' => 'boolean',
        'is_system' => 'boolean',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'status', 'key');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('name');
    }

    public static function definitions(): Collection
    {
        if (! Schema::hasTable('project_statuses')) {
            return collect(Project::DEFAULT_STATUS_LABELS)->map(function ($name, $key) {
                return new static([
                    'key' => $key,
                    'name' => $name,
                    'color' => Project::DEFAULT_STATUS_COLORS[$key],
                    'show_in_active_views' => in_array($key, [Project::STATUS_PLANNING, Project::STATUS_ACTIVE], true),
                ]);
            })->values();
        }

        return static::query()->ordered()->get();
    }

    public function textColor(): string
    {
        $hex = ltrim($this->color, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (strlen($hex) !== 6) {
            return '#18181b';
        }

        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(
            fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels
        );

        // WCAG 2.1 relative luminance; 0.179 is the equal-contrast crossover between dark and white text.
        $luminance = (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);

        return $luminance > 0.179 ? '#18181b' : '#ffffff';
    }
}
