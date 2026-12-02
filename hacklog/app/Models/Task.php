<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Task extends Model
{
    /**
     * Available status values for tasks
     */
    const STATUSES = [
        'planned',
        'active',
        'awaiting_feedback',
        'completed',
    ];

    /**
     * Available priority values for tasks (business urgency)
     */
    const PRIORITY_VALUES = [
        'high',
        'medium',
        'low',
    ];

    /**
     * Available weight values for tasks (estimated effort)
     */
    const WEIGHT_VALUES = [
        'xs',
        's',
        'm',
        'l',
        'xl',
    ];

    /**
     * Numeric effort scores for weight (used for workload aggregation)
     */
    const WEIGHT_SCORES = [
        'xs' => 1,
        's'  => 2,
        'm'  => 3,
        'l'  => 5,
        'xl' => 8,
    ];

    /**
     * Preset hex colors for task color coordination
     */
    const COLOR_PRESETS = [
        '#dc3545', // red
        '#fd7e14', // orange
        '#ffc107', // yellow
        '#198754', // green
        '#0d6efd', // blue
        '#6f42c1', // purple
        '#6c757d', // gray
    ];

    /**
     * Validation rule for optional #RRGGBB task color
     */
    const COLOR_RULE = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];

    protected $fillable = [
        'phase_id',
        'column_id',
        'title',
        'description',
        'status',
        'priority',
        'weight',
        'color',
        'position',
        'start_date',
        'due_date',
        'created_by',
        'updated_by',
        'completed_at',
    ];

    protected $casts = [
        'status' => 'string',
        'priority' => 'string',
        'weight' => 'string',
        'color' => 'string',
        'position' => 'integer',
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    /**
     * Relationships to touch when this task is updated.
     * This will update the updated_at timestamp on the parent column,
     * which in turn will update the project's timestamp.
     */
    protected $touches = ['column'];

    /**
     * Determine if the task is overdue.
     *
     * A task is overdue if:
     * - due_date exists
     * - AND due_date < today
     * - AND status != completed
     */
    public function isOverdue(): bool
    {
        if (!$this->due_date) {
            return false;
        }

        if ($this->status === 'completed') {
            return false;
        }

        return $this->due_date->isBefore(today());
    }

    /**
     * Get the effective due date for this task.
     *
     * Returns the task's explicit due_date if set, otherwise falls back
     * to the parent phase's due_date. This allows tasks without explicit
     * dates to inherit timing from their phase for visualization and
     * aggregation purposes.
     *
     * @return \Carbon\Carbon|null
     */
    public function getEffectiveDueDate()
    {
        // Explicit task due date takes precedence
        if ($this->due_date) {
            return $this->due_date;
        }

        // Fall back to phase's end_date
        return $this->phase?->end_date;
    }

    /**
     * Boot the model to set default ordering scope
     */
    protected static function booted()
    {
        // Order tasks by position within queries (nulls last)
        static::addGlobalScope('ordered', function ($builder) {
            $builder->orderByRaw('position IS NULL, position ASC');
        });
    }

    /**
     * Scope: Open tasks (not completed)
     */
    public function scopeOpen($query)
    {
        return $query->where('status', '!=', 'completed');
    }

    /**
     * Scope: Active work (active status + column.counts_as_active)
     */
    public function scopeActiveWork($query)
    {
        return $query->where('status', 'active')
            ->whereHas('column', function ($q) {
                $q->where('counts_as_active', true);
            });
    }

    /**
     * Scope: High priority tasks
     */
    public function scopeHighPriority($query)
    {
        return $query->where('priority', 'high');
    }

    /**
     * Get formatted priority display name
     */
    public function getPriorityDisplayAttribute(): ?string
    {
        return $this->priority ? ucfirst($this->priority) : null;
    }

    /**
     * Get formatted weight display name
     */
    public function getWeightDisplayAttribute(): ?string
    {
        return $this->weight ? strtoupper($this->weight) : null;
    }

    /**
     * Get the numeric effort score for this task's weight.
     */
    public function getWeightScoreAttribute(): int
    {
        return self::WEIGHT_SCORES[$this->weight] ?? 0;
    }

    /**
     * Get formatted status display name
     */
    public function getStatusDisplayAttribute(): string
    {
        return match ($this->status) {
            'awaiting_feedback' => 'Awaiting Feedback',
            'in_progress' => 'In Progress',
            default => ucfirst($this->status)
        };
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class)->orderBy('created_at', 'desc');
    }

    public function activities()
    {
        return $this->hasMany(TaskActivity::class)->orderBy('created_at', 'desc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function attachments()
    {
        return $this->hasMany(TaskAttachment::class)->orderBy('created_at', 'desc');
    }

    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(
            Task::class,
            'task_dependencies',
            'task_id',
            'dependency_id'
        );
    }

    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(
            Task::class,
            'task_dependencies',
            'dependency_id',
            'task_id'
        );
    }

    public function scopeWithBoardDependencySummary(Builder $query): Builder
    {
        return $query
            ->with([
                'dependencies' => fn (BelongsToMany $dependencyQuery) => $dependencyQuery
                    ->select('tasks.id', 'tasks.title'),
            ])
            ->withCount('dependencies');
    }

    /**
     * Get the project this task belongs to.
     * Uses the column relationship as the source of truth since tasks
     * can exist without a phase but must have a column.
     */
    public function getProject()
    {
        return $this->column->project;
    }

    /**
     * Get the next position for a new task in a column
     */
    public static function getNextPositionInColumn(int $columnId): int
    {
        $maxPosition = static::withoutGlobalScope('ordered')
            ->where('column_id', $columnId)
            ->max('position');
        return $maxPosition !== null ? $maxPosition + 1 : 0;
    }

    /**
     * Move this task up (swap with previous task)
     */
    public function moveUp(): bool
    {
        if ($this->position === null) {
            return false; // Task has no position
        }

        $previousTask = static::where('column_id', $this->column_id)
            ->where('position', '<', $this->position)
            ->orderBy('position', 'desc')
            ->first();

        if (!$previousTask) {
            return false; // Already at top
        }

        // Swap positions
        $tempPosition = $this->position;
        $this->position = $previousTask->position;
        $previousTask->position = $tempPosition;

        $this->save();
        $previousTask->save();

        return true;
    }

    /**
     * Move this task down (swap with next task)
     */
    public function moveDown(): bool
    {
        if ($this->position === null) {
            return false; // Task has no position
        }

        $nextTask = static::where('column_id', $this->column_id)
            ->where('position', '>', $this->position)
            ->orderBy('position', 'asc')
            ->first();

        if (!$nextTask) {
            return false; // Already at bottom
        }

        // Swap positions
        $tempPosition = $this->position;
        $this->position = $nextTask->position;
        $nextTask->position = $tempPosition;

        $this->save();
        $nextTask->save();

        return true;
    }

    /**
     * Check if this task can move up
     *
     * @param int|null $filterPhaseId Optional phase ID to check within that phase only
     */
    public function canMoveUp(?int $filterPhaseId = null): bool
    {
        if ($this->position === null) {
            return false;
        }

        $query = static::where('column_id', $this->column_id)
            ->where('position', '<', $this->position);

        // If filtering by phase, only check within that phase
        if ($filterPhaseId !== null) {
            $query->where('phase_id', $filterPhaseId);
        }

        return $query->exists();
    }

    /**
     * Check if this task can move down
     *
     * @param int|null $filterPhaseId Optional phase ID to check within that phase only
     */
    public function canMoveDown(?int $filterPhaseId = null): bool
    {
        if ($this->position === null) {
            return false;
        }

        $query = static::where('column_id', $this->column_id)
            ->where('position', '>', $this->position);

        // If filtering by phase, only check within that phase
        if ($filterPhaseId !== null) {
            $query->where('phase_id', $filterPhaseId);
        }

        return $query->exists();
    }
}
