<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\MajorOffice;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectStatus;
use App\Models\StrategicTheme;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use App\Services\ProjectSlackNotificationService;
use App\Services\ProjectThemeAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    private const PROJECT_VIEWS = ['list', 'board', 'table'];

    private const PROJECT_FILTER_KEYS = [
        'search',
        'sort',
        'scope',
        'status',
        'time',
        'owner',
        'lead',
        'lane',
        'department',
        'theme',
        'tag',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isModalLookup = $request->ajax() || $request->filled('limit');

        if (! $isModalLookup) {
            if ($request->boolean('reset')) {
                $this->resetProjectFilterPreferences($user, 'list');

                return redirect()->route('projects.index');
            }

            if ($request->filled('view')) {
                $requestedView = (string) $request->query('view');
                if ($requestedView === 'board') {
                    $this->savePreferredProjectsView($user, 'board');

                    return redirect()->route('projects.kanban');
                }
                if ($requestedView === 'table' && $user->isAdmin()) {
                    $this->savePreferredProjectsView($user, 'table');

                    return redirect()->route('projects.table');
                }
            } elseif (! $request->header('HX-Request') && ! $this->hasExplicitProjectFilterParams($request)) {
                $preferredView = $this->resolvedPreferredProjectsView($user);
                if ($preferredView === 'board') {
                    return redirect()->route('projects.kanban');
                }
                if ($preferredView === 'table' && $user->isAdmin()) {
                    return redirect()->route('projects.table');
                }
            }
        }

        // Load current user's favorited project IDs
        $favoriteProjectIds = $user->favoriteProjects()->pluck('project_id')->toArray();

        $filters = $isModalLookup
            ? $this->extractProjectFiltersFromRequest($request)
            : $this->resolveAndPersistProjectPreferences($request, $user, 'list');

        $query = $this->buildFilteredProjectsQuery(
            $user,
            $filters,
            ['phases.tasks.users', 'columns.tasks.users', 'tags']
        );

        // Limit for modal
        $limit = $request->input('limit');
        if ($limit && is_numeric($limit)) {
            $query = $query->limit((int) $limit);
        }

        $projects = $this->sortFilteredProjects($query, $user, $filters);
        $activeViewStatuses = Project::activeViewStatusValues();
        $hasActiveFilters = $this->hasActiveProjectFilters($filters, $activeViewStatuses);

        // If this is an HTMX request, return only the projects list partial (with OOB count update)
        if ($request->header('HX-Request')) {
            return view('projects.partials.projects-list', [
                'projects' => $projects,
                'favoriteProjectIds' => $favoriteProjectIds,
                'filters' => $filters,
                'hasActiveFilters' => $hasActiveFilters,
                'isHtmx' => true,
            ]);
        }

        return view('projects.index', array_merge(
            compact('projects', 'favoriteProjectIds'),
            $this->projectsToolbarData($user, 'list', $filters, $projects->count())
        ));
    }

    /**
     * Admin-only table view: all projects with status, team, tags, and launch date.
     */
    public function tableView(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('reset')) {
            $this->resetProjectFilterPreferences($user, 'table');

            return redirect()->route('projects.table');
        }

        $filters = $this->resolveAndPersistProjectPreferences($request, $user, 'table');

        $with = ['tags', 'columns.tasks.users', 'shares', 'department', 'nestedDepartment', 'majorOffice', 'statusDefinition', 'typeDefinition'];
        if (($filters['sort'] ?? 'alphabetical') === 'recent_activity') {
            $with[] = 'phases.tasks.users';
        }

        $query = $this->buildFilteredProjectsQuery($user, $filters, $with);
        $projects = $this->sortFilteredProjects($query, $user, $filters);

        // Resolve all user-type share targets in a single query
        $sharedUserIds = $projects->flatMap(
            fn ($p) => $p->shares->where('shareable_type', 'user')->pluck('shareable_id')
        )->unique()->values()->toArray();

        $sharedUsers = User::whereIn('id', $sharedUserIds)->get()->keyBy('id');

        return view('projects.table', array_merge(
            compact('projects', 'sharedUsers'),
            $this->projectsToolbarData($user, 'table', $filters, $projects->count())
        ));
    }

    /**
     * Show all projects as cards grouped by their shared project status.
     */
    public function kanban(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('reset')) {
            $this->resetProjectFilterPreferences($user, 'board');

            return redirect()->route('projects.kanban');
        }

        $filters = $this->resolveAndPersistProjectPreferences($request, $user, 'board');

        $statuses = ProjectStatus::query()->ordered()->get();
        $with = ['tags', 'department', 'nestedDepartment', 'majorOffice', 'statusDefinition', 'shares.user'];
        if (($filters['sort'] ?? 'alphabetical') === 'recent_activity') {
            $with[] = 'phases.tasks.users';
            $with[] = 'columns.tasks.users';
        }

        $query = $this->buildFilteredProjectsQuery($user, $filters, $with);
        $projects = $this->sortFilteredProjects($query, $user, $filters);
        $projectsByStatus = $projects->groupBy('status');

        return view('projects.kanban', array_merge(
            [
                'statuses' => $statuses,
                'projectsByStatus' => $projectsByStatus,
                'canMoveProjects' => $user->isAdmin() || $user->isTeam(),
            ],
            $this->projectsToolbarData($user, 'board', $filters, $projects->count())
        ));
    }

    /**
     * Whether the request query explicitly carries any project filter parameter.
     */
    protected function hasExplicitProjectFilterParams(Request $request): bool
    {
        foreach (self::PROJECT_FILTER_KEYS as $key) {
            if ($request->query->has($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract filter parameters present in the request query.
     *
     * @return array<string, string>
     */
    protected function extractProjectFiltersFromRequest(Request $request): array
    {
        $filters = [];

        foreach (self::PROJECT_FILTER_KEYS as $key) {
            if (! $request->query->has($key)) {
                continue;
            }

            $value = $request->query($key);
            $stringValue = is_scalar($value) ? (string) $value : '';
            $filters[$key] = $key === 'search' ? trim($stringValue) : $stringValue;
        }

        return $filters;
    }

    /**
     * Resolve the user's saved preferred projects view, respecting permissions.
     */
    protected function resolvedPreferredProjectsView(User $user): string
    {
        $saved = $user->projects_preferences['view'] ?? 'list';

        if (! in_array($saved, self::PROJECT_VIEWS, true)) {
            return 'list';
        }

        if ($saved === 'table' && ! $user->isAdmin()) {
            return 'list';
        }

        return $saved;
    }

    /**
     * Save only the preferred view without altering saved filters.
     */
    protected function savePreferredProjectsView(User $user, string $view): void
    {
        if (! in_array($view, self::PROJECT_VIEWS, true)) {
            return;
        }

        $current = is_array($user->projects_preferences) ? $user->projects_preferences : [];
        $updated = $current;
        $updated['view'] = $view;

        if ($updated !== $current) {
            $user->forceFill(['projects_preferences' => $updated])->saveQuietly();
        }
    }

    /**
     * Clear saved filters while keeping the active view preference.
     */
    protected function resetProjectFilterPreferences(User $user, string $view): void
    {
        $current = is_array($user->projects_preferences) ? $user->projects_preferences : [];
        $updated = [
            'view' => in_array($view, self::PROJECT_VIEWS, true) ? $view : 'list',
            'filters' => [],
        ];

        if ($updated !== $current) {
            $user->forceFill(['projects_preferences' => $updated])->saveQuietly();
        }
    }

    /**
     * Resolve active filters (request overrides saved) and persist view + filters to the user.
     *
     * @return array<string, string>
     */
    protected function resolveAndPersistProjectPreferences(Request $request, User $user, string $view): array
    {
        $current = is_array($user->projects_preferences) ? $user->projects_preferences : [];
        $savedFilters = is_array($current['filters'] ?? null) ? $current['filters'] : [];

        $filters = $this->hasExplicitProjectFilterParams($request)
            ? $this->extractProjectFiltersFromRequest($request)
            : $savedFilters;

        $updated = [
            'view' => $view,
            'filters' => $filters,
        ];

        if ($updated !== $current) {
            $user->forceFill(['projects_preferences' => $updated])->saveQuietly();
        }

        return $filters;
    }

    /**
     * Determine whether any non-default project filter is active.
     *
     * @param  array<string, string>  $filters
     * @param  list<string>  $activeViewStatuses
     */
    protected function hasActiveProjectFilters(array $filters, array $activeViewStatuses): bool
    {
        $defaultStatus = implode(',', $activeViewStatuses);

        if (($filters['search'] ?? '') !== '') {
            return true;
        }
        if (($filters['scope'] ?? 'all') !== '' && ($filters['scope'] ?? 'all') !== 'all') {
            return true;
        }
        if (($filters['sort'] ?? 'alphabetical') !== '' && ($filters['sort'] ?? 'alphabetical') !== 'alphabetical') {
            return true;
        }
        if (array_key_exists('status', $filters) && $filters['status'] !== $defaultStatus) {
            return true;
        }

        foreach (['time', 'owner', 'lead', 'lane', 'department', 'theme', 'tag'] as $key) {
            if (($filters[$key] ?? '') !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the shared filtered query for List, Board, and Table views.
     *
     * @param  array<string, string>  $filters
     * @param  list<string>  $with
     */
    protected function buildFilteredProjectsQuery(User $user, array $filters, array $with = [])
    {
        $query = Project::visibleTo($user)->forStrategicTheme($filters['theme'] ?? null)->with($with);

        $scope = $filters['scope'] ?? 'all';
        $hasStatusFilter = array_key_exists('status', $filters);
        $status = $filters['status'] ?? null;
        $timeFilter = $filters['time'] ?? '';
        $search = $filters['search'] ?? '';
        $ownerFilter = $filters['owner'] ?? '';
        $leadFilter = $filters['lead'] ?? '';
        $laneFilter = $filters['lane'] ?? '';
        $departmentFilter = $filters['department'] ?? '';
        $tagFilter = $filters['tag'] ?? '';

        // Scope filter: All / Assigned to me / I'm a contributor / Projects I'm on
        if ($scope === 'assigned') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('phases.tasks', function ($taskQuery) use ($user) {
                    $taskQuery->where('status', '!=', 'completed')
                        ->whereHas('users', function ($userQuery) use ($user) {
                            $userQuery->where('users.id', $user->id);
                        });
                })
                    ->orWhereHas('columns.tasks', function ($taskQuery) use ($user) {
                        $taskQuery->where('status', '!=', 'completed')
                            ->whereNull('phase_id')
                            ->whereHas('users', function ($userQuery) use ($user) {
                                $userQuery->where('users.id', $user->id);
                            });
                    });
            });
        } elseif ($scope === 'contributor') {
            $query->where(function ($q) use ($user) {
                $q->whereHas('phases.tasks.users', function ($taskQuery) use ($user) {
                    $taskQuery->where('users.id', $user->id);
                })
                    ->orWhereHas('columns.tasks.users', function ($taskQuery) use ($user) {
                        $taskQuery->where('users.id', $user->id)
                            ->whereNull('phase_id');
                    });
            });
        } elseif ($scope === 'member') {
            $query->where(function ($q) use ($user) {
                $q->where(function ($taskQuery) use ($user) {
                    $taskQuery->whereHas('phases.tasks.users', function ($tq) use ($user) {
                        $tq->where('users.id', $user->id);
                    })
                        ->orWhereHas('columns.tasks.users', function ($tq) use ($user) {
                            $tq->where('users.id', $user->id)
                                ->whereNull('phase_id');
                        });
                })
                    ->orWhereHas('resources', function ($resourceQuery) use ($user) {
                        $resourceQuery->where('user_id', $user->id);
                    })
                    ->orWhereHas('shares', function ($shareQuery) use ($user) {
                        $shareQuery->where('shareable_type', 'user')
                            ->where('shareable_id', (string) $user->id);
                    });
            });
        }

        // Status filter (defaults to active-view statuses; empty or invalid explicit filter shows all)
        $statusDefinitions = Project::statusDefinitions();
        $activeViewStatuses = Project::activeViewStatusValues();
        $allowedStatuses = $statusDefinitions->pluck('key')->all();

        $requestedStatuses = $hasStatusFilter ? explode(',', (string) $status) : $activeViewStatuses;
        $validStatuses = array_values(array_intersect($requestedStatuses, $allowedStatuses));
        if (! $hasStatusFilter || $validStatuses !== []) {
            $query->whereIn('status', $validStatuses);
        }

        // Time-based filter: Due in 7/14/30 days, Overdue
        if ($timeFilter !== '') {
            $today = \Carbon\Carbon::today();

            if ($timeFilter === 'overdue') {
                $query->where(function ($q) use ($today) {
                    $q->whereHas('phases', function ($phaseQuery) use ($today) {
                        $phaseQuery->where('end_date', '<', $today)
                            ->where('status', '!=', 'completed');
                    })->orWhereHas('phases.tasks', function ($taskQuery) use ($today) {
                        $taskQuery->where('status', '!=', 'completed')
                            ->where(function ($dateQuery) use ($today) {
                                $dateQuery->where('due_date', '<', $today)
                                    ->orWhereHas('phase', function ($phaseQ) use ($today) {
                                        $phaseQ->where('end_date', '<', $today)
                                            ->whereNull('tasks.due_date');
                                    });
                            });
                    });
                });
            } elseif (in_array($timeFilter, ['7', '14', '30'], true)) {
                $daysAhead = (int) $timeFilter;
                $futureDate = $today->copy()->addDays($daysAhead);

                $query->where(function ($q) use ($today, $futureDate) {
                    $q->whereHas('phases', function ($phaseQuery) use ($today, $futureDate) {
                        $phaseQuery->whereBetween('end_date', [$today, $futureDate])
                            ->where('status', '!=', 'completed');
                    })->orWhereHas('phases.tasks', function ($taskQuery) use ($today, $futureDate) {
                        $taskQuery->where('status', '!=', 'completed')
                            ->where(function ($dateQuery) use ($today, $futureDate) {
                                $dateQuery->whereBetween('due_date', [$today, $futureDate])
                                    ->orWhereHas('phase', function ($phaseQ) use ($today, $futureDate) {
                                        $phaseQ->whereBetween('end_date', [$today, $futureDate])
                                            ->whereNull('tasks.due_date');
                                    });
                            });
                    });
                });
            }
        }

        // Admin-only: Filter by project owner/manager
        if ($ownerFilter !== '' && $user->isAdmin() && is_numeric($ownerFilter)) {
            $query->whereHas('resources', function ($q) use ($ownerFilter) {
                $q->where('user_id', $ownerFilter)
                    ->where('role', 'manager');
            });
        }

        // Project lead filter
        if ($leadFilter !== '' && is_numeric($leadFilter)) {
            $query->whereHas('shares', fn ($shares) => $shares
                ->where('shareable_type', 'user')
                ->where('is_leader', true)
                ->where('shareable_id', (string) $leadFilter));
        }

        // Lane filter
        if ($laneFilter !== '' && in_array($laneFilter, Project::LANE_VALUES, true)) {
            $query->where('lane', $laneFilter);
        }

        // Department filter (matches home or nested department)
        if ($departmentFilter !== '' && is_numeric($departmentFilter)) {
            $query->where(fn ($q) => $q
                ->where('department_id', $departmentFilter)
                ->orWhere('nested_department_id', $departmentFilter));
        }

        // Search filter: name and description
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        // Tag filter
        if ($tagFilter !== '' && is_numeric($tagFilter)) {
            $query->withTag((int) $tagFilter);
        }

        return $query;
    }

    /**
     * Execute and sort a filtered projects query.
     *
     * @param  array<string, string>  $filters
     */
    protected function sortFilteredProjects($query, User $user, array $filters)
    {
        $sort = ($filters['sort'] ?? '') !== '' ? $filters['sort'] : 'alphabetical';

        if ($sort === 'alphabetical') {
            return $query->orderBy('name', 'asc')->get();
        }

        if ($sort === 'recent_activity') {
            $projects = $query->orderBy('updated_at', 'desc')->get();

            $hasUserTasks = function ($project) use ($user) {
                $hasPhaseTask = $project->phases->some(fn ($phase) => $phase->tasks->some(fn ($task) => $task->users->contains($user->id)));
                $hasStandaloneTask = $project->columns->some(fn ($column) => $column->tasks->where('phase_id', null)->some(fn ($task) => $task->users->contains($user->id)));

                return $hasPhaseTask || $hasStandaloneTask;
            };

            $userHasTasks = $projects->filter($hasUserTasks)->sortByDesc('updated_at')->values();
            $userNoTasks = $projects->reject($hasUserTasks)->sortByDesc('updated_at')->values();

            return $userHasTasks->merge($userNoTasks);
        }

        if ($sort === 'status') {
            return $query->orderBy(
                ProjectStatus::select('position')->whereColumn('project_statuses.key', 'projects.status')
            )->orderBy('name', 'asc')->get();
        }

        return $query->orderBy('updated_at', 'desc')->get();
    }

    /**
     * Shared view data for the unified projects toolbar partial.
     *
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    protected function projectsToolbarData(User $user, string $activeView, array $filters, int $projectsCount): array
    {
        $statusDefinitions = Project::statusDefinitions();
        $activeViewStatuses = Project::activeViewStatusValues();

        $tagOptions = Tag::whereHas('projects', function ($projectQuery) use ($user) {
            $projectQuery->visibleTo($user);
        })->orderBy('name')->get();

        $departments = Department::orderBy('name')->get();
        $projectLeads = User::query()
            ->whereHas('projectShares', fn ($shares) => $shares->where('is_leader', true)
                ->whereHas('project', fn ($projects) => $projects->visibleTo($user)))
            ->orderBy('name')
            ->get();
        $ownerOptions = $user->isAdmin()
            ? User::where('active', true)->orderBy('name')->get()
            : collect();

        return [
            'activeView' => $activeView,
            'filters' => $filters,
            'hasActiveFilters' => $this->hasActiveProjectFilters($filters, $activeViewStatuses),
            'projectsCount' => $projectsCount,
            'statusDefinitions' => $statusDefinitions,
            'activeViewStatuses' => $activeViewStatuses,
            'themeLabels' => StrategicTheme::filterLabels($user),
            'tagOptions' => $tagOptions,
            'departments' => $departments,
            'projectLeads' => $projectLeads,
            'ownerOptions' => $ownerOptions,
        ];
    }

    /** Move a project between the shared status columns on the portfolio board. */
    public function moveProjectStatus(Request $request, Project $project)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isTeam(), 403);
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(ProjectStatus::query()->pluck('key')->all())],
        ]);

        $oldStatus = $project->status;
        $project->update(['status' => $validated['status']]);

        if ($oldStatus !== $validated['status']) {
            \App\Models\ProjectActivity::log($project->id, $request->user()->id, 'status_changed', [
                'from' => $oldStatus,
                'to' => $validated['status'],
            ]);
        }

        return response()->json(['success' => true, 'status' => $project->statusLabel()]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $availableTags = auth()->user()->isClient()
            ? collect()
            : Tag::orderBy('name')->get();

        return view('projects.create', array_merge(
            compact('availableTags'),
            ['strategicThemes' => ProjectThemeAssignment::options(auth()->user())],
            $this->classificationFormData()
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            ...ProjectThemeAssignment::rules($request),
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(Project::statusValues())],
            'staffing_model' => 'required|in:dedicated,shared',
            'slack_webhook_url' => 'nullable|url|max:2048',
            'slack_channel_id' => 'nullable|string|max:30',
            'slack_bot_enabled' => 'nullable|boolean',
            'use_default_columns' => 'boolean',
            'tags_sync' => 'nullable|boolean',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|exists:tags,id',
            'new_tags' => 'nullable|string|max:1000',
            ...$this->classificationValidationRules(),
        ]);

        if ($request->has('tags_sync') && ! $this->canManageProjectTags(auth()->user())) {
            abort(403, 'You are not authorized to modify project tags.');
        }

        $validated = $this->normalizeClassificationInput($validated);

        $projectData = collect($validated)
            ->only(array_merge(
                ['name', 'description', 'status', 'staffing_model', 'slack_webhook_url', 'slack_channel_id'],
                $this->classificationAttributeNames()
            ))
            ->all();

        $projectData['slack_webhook_url'] = $this->normalizeSlackWebhookUrl($validated['slack_webhook_url'] ?? null);
        $projectData['slack_channel_id'] = trim((string) ($validated['slack_channel_id'] ?? '')) ?: null;
        $projectData['slack_bot_enabled'] = (bool) ($validated['slack_bot_enabled'] ?? false);

        $project = ProjectThemeAssignment::save($request->user(), null, $projectData, $validated);

        if ($request->has('tags_sync') && $this->canManageProjectTags(auth()->user())) {
            $this->syncProjectTagsFromRequest($project, $request);
        }

        // Log project creation
        \App\Models\ProjectActivity::log($project->id, auth()->id(), 'created', null);

        // Create default columns if requested
        if ($request->boolean('use_default_columns')) {
            $this->createDefaultColumnsForProject($project);
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created successfully.');
    }

    /**
     * Create default columns for a project
     */
    protected function createDefaultColumnsForProject(Project $project)
    {
        // Only create if project has no columns
        if ($project->columns()->exists()) {
            return;
        }

        $defaultColumns = [
            ['name' => 'Backlog', 'position' => 1],
            ['name' => 'In Progress', 'position' => 2],
            ['name' => 'On hold', 'position' => 3],
            ['name' => 'Ready for Testing', 'position' => 4],
            ['name' => 'Completed', 'position' => 5],
        ];

        foreach ($defaultColumns as $columnData) {
            $project->columns()->create($columnData);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project)
    {
        abort_unless($project->isSharedWith(auth()->user()), 404);
        $project->load('strategicTheme');

        // Load phases (exclude completed by default)
        $project->load(['phases' => function ($query) {
            $query->where('status', '!=', 'completed')
                ->orderByRaw('CASE WHEN status = "completed" THEN 1 ELSE 0 END')
                ->orderBy('start_date', 'asc');
        }, 'columns', 'tags', 'department', 'nestedDepartment', 'majorOffice']);

        // Get upcoming tasks (next 5, ordered by due date)
        $upcomingTasks = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->with(['phase', 'column'])
            ->orderByRaw('CASE WHEN due_date < ? THEN 0 ELSE 1 END', [today()])
            ->orderBy('due_date', 'asc')
            ->limit(5)
            ->get();

        // Calculate project health metrics
        $activePhasesCount = $project->phases()->where('status', '!=', 'completed')->count();

        $overdueTasks = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->where('due_date', '<', today())
            ->count();

        // Get tasks awaiting feedback
        $awaitingFeedbackTasks = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })
            ->where('status', 'awaiting_feedback')
            ->with(['phase', 'column'])
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();

        // Find nearest upcoming due date (task or phase)
        $nearestTaskDate = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->where('due_date', '>=', today())
            ->orderBy('due_date', 'asc')
            ->value('due_date');

        $nearestPhaseDate = $project->phases()
            ->where('status', '!=', 'completed')
            ->whereNotNull('end_date')
            ->where('end_date', '>=', today())
            ->orderBy('end_date', 'asc')
            ->value('end_date');

        $nearestDueDate = null;
        if ($nearestTaskDate && $nearestPhaseDate) {
            $nearestDueDate = $nearestTaskDate->isBefore($nearestPhaseDate) ? $nearestTaskDate : $nearestPhaseDate;
        } elseif ($nearestTaskDate) {
            $nearestDueDate = $nearestTaskDate;
        } elseif ($nearestPhaseDate) {
            $nearestDueDate = $nearestPhaseDate;
        }

        // Get recent activity for this project (last 10 entries)
        $recentActivity = collect();

        // Get project activities
        $projectActivities = \App\Models\ProjectActivity::where('project_id', $project->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($activity) {
                return [
                    'type' => 'project',
                    'activity' => $activity,
                    'created_at' => $activity->created_at,
                ];
            });

        // Get task activities for tasks in this project
        $taskActivities = \App\Models\TaskActivity::whereHas('task.column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })
            ->with(['task.phase', 'task.column', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($activity) {
                return [
                    'type' => 'task',
                    'activity' => $activity,
                    'created_at' => $activity->created_at,
                ];
            });

        // Merge and sort by created_at, take most recent 10
        $recentActivity = $projectActivities->concat($taskActivities)
            ->sortByDesc('created_at')
            ->take(10);

        // Get team members: users with tasks + users with shared access
        $usersWithTasks = User::whereHas('tasks', function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            });
        })->withCount(['tasks' => function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            });
        }])->select('id', 'name', 'role')->get();

        // Get users with shared access
        $sharedUsers = User::whereHas('projectShares', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })->select('id', 'name', 'role')->get();

        // Merge and deduplicate team members
        $teamMembers = $usersWithTasks->merge($sharedUsers)
            ->unique('id')
            ->sortBy('name')
            ->map(function ($user) use ($usersWithTasks) {
                // Get task count if user has tasks
                $userWithTasks = $usersWithTasks->firstWhere('id', $user->id);
                $taskCount = $userWithTasks ? $userWithTasks->tasks_count : 0;

                // Generate initials
                $nameParts = explode(' ', $user->name);
                $initials = strtoupper(
                    substr($nameParts[0], 0, 1).
                        (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : '')
                );

                return [
                    'user' => $user,
                    'initials' => $initials,
                    'tasks_count' => $taskCount,
                ];
            });

        // Compute workload summary for the project
        $allProjectTasks = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        })->with(['phase', 'users'])->get();

        $projectWorkload = \App\Services\WorkloadSummaryService::summarize($allProjectTasks);
        $phaseWorkloads = \App\Services\WorkloadSummaryService::summarizeByPhase($allProjectTasks);

        $statusDefinitions = Project::statusDefinitions();
        $canMoveProjects = auth()->user()->isAdmin() || auth()->user()->isTeam();

        return view('projects.show', compact(
            'project',
            'statusDefinitions',
            'canMoveProjects',
            'upcomingTasks',
            'activePhasesCount',
            'overdueTasks',
            'awaitingFeedbackTasks',
            'nearestDueDate',
            'recentActivity',
            'teamMembers',
            'projectWorkload',
            'phaseWorkloads'
        ));
    }

    /**
     * Display the project kanban board with all tasks across phases
     */
    public function board(Request $request, Project $project)
    {
        // No longer auto-redirect to a phase - allow viewing all tasks when no phase filter is applied

        // Load columns ordered by position
        $columns = $project->columns()->orderBy('position')->get();

        // Load phases for filter dropdown
        $phases = $project->phases()
            ->orderByRaw('CASE WHEN status = "active" THEN 1 WHEN status = "planned" THEN 2 ELSE 3 END')
            ->orderBy('name')
            ->get();

        // Build task query (include tasks with or without phases)
        $tasksQuery = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        });

        // Apply phase filter if provided
        $phaseSynopsis = null;
        if ($request->has('phase') && $request->phase) {
            $tasksQuery->where('phase_id', $request->phase);
            // Load the filtered phase with task counts for synopsis
            $phaseSynopsis = $project->phases()->find($request->phase);
            if ($phaseSynopsis) {
                $phaseSynopsis->tasks_count = $phaseSynopsis->tasks()->count();
                $phaseSynopsis->completed_tasks_count = $phaseSynopsis->tasks()->where('status', 'completed')->count();
            }
        }

        // Apply assignment filter if requested
        $assigned = $request->query('assigned');
        if ($assigned === 'me') {
            // Filter to tasks assigned to current user
            $tasksQuery->whereHas('users', function ($query) use ($request) {
                $query->where('users.id', $request->user()->id);
            });
        } elseif ($assigned === 'none') {
            // Filter to unassigned tasks
            $tasksQuery->whereDoesntHave('users');
        } elseif ($assigned && is_numeric($assigned)) {
            // Filter to tasks assigned to specific user
            $tasksQuery->whereHas('users', function ($query) use ($assigned) {
                $query->where('users.id', $assigned);
            });
        }

        // Apply priority filter if requested
        $filterPriority = $request->query('priority');
        if ($filterPriority && in_array($filterPriority, \App\Models\Task::PRIORITY_VALUES)) {
            $tasksQuery->where('priority', $filterPriority);
        }

        // Apply weight filter if requested
        $filterWeight = $request->query('weight');
        if ($filterWeight && in_array($filterWeight, \App\Models\Task::WEIGHT_VALUES)) {
            $tasksQuery->where('weight', $filterWeight);
        }

        // Load all tasks for this project (optionally filtered by phase)
        // Eager load phase, users, and creator relationships and order by position within each column
        $tasks = $this->constrainBoardTaskPayload($tasksQuery)->get()->groupBy('column_id');

        // Get users who have tasks assigned in this project with counts
        $usersWithTasks = \App\Models\User::whereHas('tasks', function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            })->where('status', '!=', 'completed');
        })->withCount(['tasks' => function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            })->where('status', '!=', 'completed');
        }])->orderBy('name')->get();

        $assignableUsers = auth()->user()->isClient()
            ? collect()
            : $this->getSortedUsersForProject($project, auth()->user());

        return view('projects.board', compact('project', 'columns', 'tasks', 'phases', 'phaseSynopsis', 'usersWithTasks', 'assignableUsers'));
    }

    /**
     * Create default columns for a project and redirect to board
     */
    public function createDefaultColumns(Request $request, Project $project)
    {
        // Only create if project has no columns
        if ($project->columns()->exists()) {
            return redirect()->route('projects.board', $project)
                ->with('error', 'Default columns can only be created for projects with no existing columns.');
        }

        $this->createDefaultColumnsForProject($project);

        return redirect()->route('projects.board', $project)
            ->with('success', 'Default columns created successfully.');
    }

    /**
     * Return task creation form for board modal
     */
    public function taskForm(Request $request, Project $project)
    {
        $columnId = $request->query('column');
        $isGlobalModal = $request->query('global_modal') === '1';

        // For global modal, pick the first column if none specified
        if ($isGlobalModal && ! $columnId) {
            $columnId = $project->columns->first()?->id;
        }

        $phases = $project->phases()
            ->orderByRaw('CASE WHEN status = "active" THEN 1 WHEN status = "planned" THEN 2 ELSE 3 END')
            ->orderBy('name')
            ->get();

        // Get users sorted: current user first, then recent assignees on this project, then alphabetically
        $currentUser = auth()->user();
        $users = $this->getSortedUsersForProject($project, $currentUser);

        $dependencyIds = [];
        $dependencyProjects = Project::visibleTo($currentUser)
            ->orderBy('name')
            ->get(['id', 'name']);
        $visibleProjectIds = $dependencyProjects->pluck('id');

        $dependencyTasksQuery = Task::query()
            ->where('status', '!=', 'completed')
            ->whereHas('column', function ($query) use ($visibleProjectIds) {
                $query->whereIn('project_id', $visibleProjectIds);
            })
            ->with(['column.project']);

        $dependencyTasks = $dependencyTasksQuery
            ->get(['id', 'column_id', 'title', 'status'])
            ->sortBy(fn ($task) => [
                strtolower($task->column->project->name),
                strtolower($task->title),
            ])
            ->values();

        return view('projects.partials.board-task-form', compact('project', 'columnId', 'phases', 'users', 'dependencyIds', 'dependencyTasks', 'dependencyProjects'));
    }

    /**
     * Return task edit form for board modal
     */
    public function editTask(Project $project, \App\Models\Task $task, $activeTab = 'details')
    {
        // Verify task belongs to this project via column
        if ($task->column->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        // Direct browser visit (not HTMX) — redirect to the board and auto-open the modal there
        if (! request()->header('HX-Request')) {
            return redirect()
                ->route('projects.board', $project)
                ->with('open_task_id', $task->id);
        }

        // Check for activeTab in session (set by attachment actions)
        if (session()->has('activeTab')) {
            $activeTab = session('activeTab');
            session()->forget('activeTab');
        }

        $phases = $project->phases()
            ->orderByRaw('CASE WHEN status = "active" THEN 1 WHEN status = "planned" THEN 2 ELSE 3 END')
            ->orderBy('name')
            ->get();
        $columns = $project->columns;

        // retrieve the pre-requisite tasks
        $dependencyIds = $task->dependencies()
            ->where('tasks.status', '!=', 'completed')
            ->pluck('tasks.id')
            ->all();

        // Get users sorted: current user first, then recent assignees on this project, then alphabetically
        $currentUser = auth()->user();
        $users = $this->getSortedUsersForProject($project, $currentUser);

        $dependencyProjects = Project::visibleTo($currentUser)
            ->orderBy('name')
            ->get(['id', 'name']);
        $visibleProjectIds = $dependencyProjects->pluck('id');

        $dependencyTasksQuery = Task::query()
            ->where('status', '!=', 'completed')
            ->whereHas('column', function ($query) use ($visibleProjectIds) {
                $query->whereIn('project_id', $visibleProjectIds);
            })
            ->where('tasks.id', '!=', $task->id)
            ->with(['column.project']);

        $dependencyTasks = $dependencyTasksQuery
            ->get(['id', 'column_id', 'title', 'status'])
            ->sortBy(fn ($task) => [
                strtolower($task->column->project->name),
                strtolower($task->title),
            ])
            ->values();

        $task->load(['users', 'comments.user', 'activities.user', 'creator', 'updater', 'attachments.user']);

        return view('projects.partials.board-task-form', compact('project', 'task', 'phases', 'columns', 'users', 'activeTab', 'dependencyIds', 'dependencyTasks', 'dependencyProjects'));
    }

    /**
     * Show task details for board modal
     */
    public function showTask(Project $project, \App\Models\Task $task)
    {
        // Verify task belongs to this project via column
        if ($task->column->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        $task->load(['phase', 'column', 'users', 'creator', 'updater']);
        $phase = $task->phase;

        return view('tasks.show', compact('project', 'phase', 'task'));
    }

    /**
     * Store a task from the board modal
     */
    public function storeTask(Request $request, Project $project)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'phase_id' => 'nullable|exists:phases,id',
            'column_id' => 'required|exists:columns,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(Task::STATUSES)],
            'priority' => ['nullable', Rule::in(Task::PRIORITY_VALUES)],
            'weight' => ['nullable', Rule::in(Task::WEIGHT_VALUES)],
            'color' => Task::COLOR_RULE,
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'assignees' => 'nullable|array',
            'assignees.*' => 'exists:users,id',
            'dependencies' => ['nullable', 'array'],
            'dependencies.*' => [
                'integer',
                'distinct',
                'exists:tasks,id',
            ],
        ]);

        $dependencyIds = array_values(
            array_unique(
                array_map(
                    'intval',
                    $validated['dependencies'] ?? []
                )
            )
        );
        unset($validated['dependencies']);

        // Clients can only create tasks with status 'planned' and cannot assign users
        if ($user->isClient()) {
            $validated['status'] = 'planned';
            $validated['assignees'] = [];
            $dependencyIds = [];
        } else {
            $dependencyIds = $this->validateDependencyIds(
                $dependencyIds,
                $user
            );
        }

        // If phase_id provided, verify it belongs to this project
        if (! empty($validated['phase_id'])) {
            $phase = \App\Models\Phase::findOrFail($validated['phase_id']);
            if ($phase->project_id !== $project->id) {
                abort(403, 'Phase does not belong to this project.');
            }

            // Use the phase dates as defaults while keeping any dates supplied for the task.
            $validated['start_date'] = $validated['start_date'] ?? $phase->start_date?->format('Y-m-d');
            $validated['due_date'] = $validated['due_date'] ?? $phase->end_date?->format('Y-m-d');
        }

        // Set position to top of column (position 0)
        $validated['position'] = 0;

        // Shift existing tasks down (without updating timestamps)
        \Illuminate\Support\Facades\DB::table('tasks')
            ->where('column_id', $validated['column_id'])
            ->where('position', '>=', 0)
            ->update(['position' => \Illuminate\Support\Facades\DB::raw('position + 1')]);

        // Set creator
        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        // Set completed_at if status is completed
        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        // Create the task
        $task = \App\Models\Task::create($validated);

        // sync dependent tasks
        $task->dependencies()->sync($dependencyIds);

        // Sync assignees
        $oldAssignees = [];
        $newAssignees = $validated['assignees'] ?? [];
        $task->users()->sync($newAssignees);

        // Log initial activities
        if (! empty($newAssignees)) {
            \App\Models\TaskActivity::log($task->id, auth()->id(), 'assignees_changed', [
                'added' => $newAssignees,
            ]);
        }

        // Process temporary attachments from Trix editor
        \App\Http\Controllers\TaskAttachmentController::processTempAttachments($task);

        app(ProjectSlackNotificationService::class)->queueTaskCreated($task);

        // Check if this is from the modal with HTMX
        $fromBoardModal = $request->input('from_board_modal');
        $isGlobalModal = $request->input('global_modal');

        if (request()->header('HX-Request') && $fromBoardModal) {
            // Redirect to board with highlight parameter
            $queryParams = ['highlight' => $task->id];

            // Preserve phase filter or use task's phase
            if ($request->has('filter_phase_id') || $request->query('phase')) {
                $queryParams['phase'] = $request->input('filter_phase_id') ?? $request->query('phase');
            } elseif ($task->phase_id) {
                $queryParams['phase'] = $task->phase_id;
            }

            // Preserve assigned filter
            if ($request->has('filter_assigned') || $request->query('assigned')) {
                $queryParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
            }

            $redirectUrl = route('projects.board', array_merge(['project' => $project], $queryParams));

            return response('')
                ->header('HX-Redirect', $redirectUrl);
        }

        // Redirect to board with highlight parameter
        $queryParams = ['highlight' => $task->id];

        // Preserve phase filter or use task's phase
        if ($request->has('filter_phase_id') || $request->query('phase')) {
            $queryParams['phase'] = $request->input('filter_phase_id') ?? $request->query('phase');
        } elseif ($task->phase_id) {
            $queryParams['phase'] = $task->phase_id;
        }

        // Preserve assigned filter
        if ($request->has('filter_assigned') || $request->query('assigned')) {
            $queryParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
        }

        return redirect()->route('projects.board', array_merge(['project' => $project], $queryParams))
            ->with('success', 'Task created successfully.');
    }

    /**
     * Store a task from the task create form (with selectable phase)
     */
    public function storeProjectTask(Request $request, Project $project)
    {
        $validated = $request->validate([
            'phase_id' => 'nullable|exists:phases,id',
            'column_id' => 'required|exists:columns,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:planned,active,completed',
            'color' => Task::COLOR_RULE,
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'assignees' => 'nullable|array',
            'assignees.*' => 'exists:users,id',
        ]);

        // If phase_id provided, verify it belongs to this project
        if (! empty($validated['phase_id'])) {
            $phase = \App\Models\Phase::findOrFail($validated['phase_id']);
            if ($phase->project_id !== $project->id) {
                abort(403, 'Phase does not belong to this project.');
            }

            // Use the phase dates as defaults while keeping any dates supplied for the task.
            $validated['start_date'] = $validated['start_date'] ?? $phase->start_date?->format('Y-m-d');
            $validated['due_date'] = $validated['due_date'] ?? $phase->end_date?->format('Y-m-d');
        }

        // Set position to top of column (position 0)
        $validated['position'] = 0;

        // Shift existing tasks down (without updating timestamps)
        \Illuminate\Support\Facades\DB::table('tasks')
            ->where('column_id', $validated['column_id'])
            ->where('position', '>=', 0)
            ->update(['position' => \Illuminate\Support\Facades\DB::raw('position + 1')]);

        // Set creator
        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        // Set completed_at if status is completed
        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        // Create the task
        $task = \App\Models\Task::create($validated);

        // Sync assignees
        $newAssignees = $validated['assignees'] ?? [];
        $task->users()->sync($newAssignees);

        // Log initial activities
        if (! empty($newAssignees)) {
            \App\Models\TaskActivity::log($task->id, auth()->id(), 'assignees_changed', [
                'added' => $newAssignees,
            ]);
        }

        // Process temporary attachments from Trix editor
        \App\Http\Controllers\TaskAttachmentController::processTempAttachments($task);

        app(ProjectSlackNotificationService::class)->queueTaskCreated($task);

        // Redirect to board with highlight parameter
        $queryParams = ['highlight' => $task->id];

        // Preserve phase filter or use task's phase
        if ($request->has('filter_phase_id') || $request->query('phase')) {
            $queryParams['phase'] = $request->input('filter_phase_id') ?? $request->query('phase');
        } elseif ($task->phase_id) {
            $queryParams['phase'] = $task->phase_id;
        }

        // Preserve assigned filter
        if ($request->has('filter_assigned') || $request->query('assigned')) {
            $queryParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
        }

        return redirect()->route('projects.board', array_merge(['project' => $project], $queryParams))
            ->with('success', 'Task created successfully.');
    }

    /**
     * Update a task from the board modal
     */
    public function updateTask(Request $request, Project $project, \App\Models\Task $task)
    {
        $user = auth()->user();

        // Verify task belongs to this project
        if ($task->phase && $task->phase->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        $fieldOnly = null;
        if ($request->boolean('status_change_only')) {
            $fieldOnly = 'status';
        } elseif ($request->boolean('priority_change_only')) {
            $fieldOnly = 'priority';
        } elseif ($request->boolean('weight_change_only')) {
            $fieldOnly = 'weight';
        } elseif ($request->boolean('column_change_only')) {
            $fieldOnly = 'column';
        }

        if ($fieldOnly === 'status') {
            $validated = $request->validate([
                'status' => ['required', Rule::in(Task::STATUSES)],
            ]);
        } elseif ($fieldOnly === 'priority') {
            $validated = $request->validate([
                'priority' => ['nullable', Rule::in(Task::PRIORITY_VALUES)],
            ]);
        } elseif ($fieldOnly === 'weight') {
            $validated = $request->validate([
                'weight' => ['nullable', Rule::in(Task::WEIGHT_VALUES)],
            ]);
        } elseif ($fieldOnly === 'column') {
            $validated = $request->validate([
                'column_id' => 'required|exists:columns,id',
            ]);
        } else {
            $validated = $request->validate([
                'phase_id' => 'nullable|exists:phases,id',
                'column_id' => 'required|exists:columns,id',
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'status' => ['required', Rule::in(Task::STATUSES)],
                'priority' => ['nullable', Rule::in(Task::PRIORITY_VALUES)],
                'weight' => ['nullable', Rule::in(Task::WEIGHT_VALUES)],
                'color' => Task::COLOR_RULE,
                'start_date' => 'nullable|date',
                'due_date' => 'nullable|date|after_or_equal:start_date',
                'assignees' => 'nullable|array',
                'assignees.*' => 'exists:users,id',
                'dependencies' => ['nullable', 'array'],
                'dependencies.*' => [
                    'integer',
                    'distinct',
                    'exists:tasks,id',
                ],
            ]);
        }

        $dependencyIds = [];
        if (! $fieldOnly && ! $user->isClient()) {
            $dependencyIds = $this->validateDependencyIds(
                array_values(array_unique(array_map('intval', $validated['dependencies'] ?? []))),
                $user,
                $task
            );
        }
        unset($validated['dependencies']);

        // If phase_id provided, verify it belongs to this project
        if (! empty($validated['phase_id'])) {
            $phase = \App\Models\Phase::findOrFail($validated['phase_id']);
            if ($phase->project_id !== $project->id) {
                abort(403, 'Phase does not belong to this project.');
            }

            // Fill only missing task dates from the selected phase.
            $validated['start_date'] = ($validated['start_date'] ?? null) ?: ($task->start_date?->format('Y-m-d') ?: $phase->start_date?->format('Y-m-d'));
            $validated['due_date'] = ($validated['due_date'] ?? null) ?: ($task->due_date?->format('Y-m-d') ?: $phase->end_date?->format('Y-m-d'));
        }

        $oldColumnId = $task->column_id;
        $oldStatus = $task->status;
        $oldPhaseId = $task->phase_id;
        $oldDueDate = $task->due_date?->format('Y-m-d');
        $oldAssignees = $fieldOnly ? [] : $task->users->pluck('id')->toArray();

        // Keep task status aligned with the workflow column when a task is moved.
        if (array_key_exists('column_id', $validated) && (int) $oldColumnId !== (int) $validated['column_id']) {
            $column = $project->columns->firstWhere('id', (int) $validated['column_id']);
            $statusByColumn = [
                'backlog' => 'planned',
                'in progress' => 'active',
                'ready for testing' => 'awaiting_feedback',
                'completed' => 'completed',
            ];
            $columnStatus = $column ? ($statusByColumn[strtolower(trim($column->name))] ?? null) : null;
            if ($columnStatus !== null) {
                $validated['status'] = $columnStatus;
            }
        }

        // Set updater
        $validated['updated_by'] = auth()->id();

        // Handle completed_at timestamp
        if (array_key_exists('status', $validated)) {
            if ($validated['status'] === 'completed' && $oldStatus !== 'completed') {
                $validated['completed_at'] = now();
            } elseif ($validated['status'] !== 'completed' && $oldStatus === 'completed') {
                $validated['completed_at'] = null;
            }
        }

        // Update the task
        $task->update($validated);

        if (! $fieldOnly && ! $user->isClient()) {
            $task->dependencies()->sync($dependencyIds);
        }

        // Sync assignees only on full updates so field-only posts cannot clear them
        if (! $fieldOnly) {
            $newAssignees = array_map('intval', $validated['assignees'] ?? []);
            sort($oldAssignees);
            sort($newAssignees);
            $task->users()->sync($newAssignees);
        } else {
            $newAssignees = $oldAssignees;
        }

        // Log meaningful changes
        $userId = auth()->id();

        // Status changes
        if (array_key_exists('status', $validated) && $oldStatus !== $validated['status']) {
            if ($validated['status'] === 'completed') {
                \App\Models\TaskActivity::log($task->id, $userId, 'completed', null);
            } elseif ($oldStatus === 'completed') {
                \App\Models\TaskActivity::log($task->id, $userId, 'reopened', null);
            } else {
                \App\Models\TaskActivity::log($task->id, $userId, 'status_changed', [
                    'from' => $oldStatus,
                    'to' => $validated['status'],
                ]);
            }
        }

        // Phase changes
        if (array_key_exists('phase_id', $validated) && $oldPhaseId != ($validated['phase_id'] ?? null)) {
            $newPhase = $validated['phase_id'] ? \App\Models\Phase::find($validated['phase_id']) : null;
            \App\Models\TaskActivity::log($task->id, $userId, 'phase_changed', [
                'from' => $oldPhaseId,
                'to' => $validated['phase_id'],
                'to_name' => $newPhase?->name,
            ]);
        }

        // Assignee changes (only log if there's an actual difference)
        if (! $fieldOnly && $oldAssignees !== $newAssignees) {
            \App\Models\TaskActivity::log($task->id, $userId, 'assignees_changed', [
                'added' => array_diff($newAssignees, $oldAssignees),
                'removed' => array_diff($oldAssignees, $newAssignees),
            ]);
        }

        // Due date changes
        if (array_key_exists('due_date', $validated)) {
            $newDueDate = $validated['due_date'] ?? null;
            if ($oldDueDate !== $newDueDate) {
                \App\Models\TaskActivity::log($task->id, $userId, 'due_date_changed', [
                    'from' => $oldDueDate,
                    'to' => $newDueDate,
                ]);
            }
        }

        // If column changed, adjust positions
        if (array_key_exists('column_id', $validated) && $oldColumnId != $validated['column_id']) {
            $task->position = \App\Models\Task::getNextPositionInColumn($validated['column_id']);
            $task->save();
        }

        app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);

        // Check if this is from the modal with HTMX
        $fromBoardModal = $request->input('from_board_modal');
        $cardOnly = in_array($fieldOnly, ['status', 'priority', 'weight'], true);

        if (request()->header('HX-Request') && $fromBoardModal) {
            // Field-only card edits: return the updated card, not the whole column
            if ($cardOnly) {
                $task = $this->constrainBoardTaskPayload(Task::query())
                    ->findOrFail($task->id);

                return view('projects.partials.board-task-card', [
                    'project' => $project,
                    'task' => $task,
                    'allColumns' => $project->columns,
                    'isProjectBoard' => true,
                    'filterPhaseId' => $request->input('filter_phase_id'),
                    'filterAssigned' => $request->input('filter_assigned'),
                ]);
            }

            // HTMX: Return updated column task lists
            $columns = $project->columns;
            $columnId = $validated['column_id'] ?? $task->column_id;

            // Build task query with optional filters
            $tasksQuery = \App\Models\Task::whereHas('column', function ($query) use ($project) {
                $query->where('project_id', $project->id);
            });

            // Apply phase filter if provided
            $filterPhaseId = $request->input('filter_phase_id');
            if ($filterPhaseId) {
                $tasksQuery->where('phase_id', $filterPhaseId);
            }

            // Apply assignment filter if provided
            $filterAssigned = $request->input('filter_assigned');
            if ($filterAssigned === 'me') {
                $tasksQuery->whereHas('users', function ($query) use ($request) {
                    $query->where('users.id', $request->user()->id);
                });
            } elseif ($filterAssigned === 'none') {
                $tasksQuery->whereDoesntHave('users');
            } elseif ($filterAssigned && is_numeric($filterAssigned)) {
                $tasksQuery->whereHas('users', function ($query) use ($filterAssigned) {
                    $query->where('users.id', $filterAssigned);
                });
            }

            $tasks = $this->constrainBoardTaskPayload($tasksQuery)
                ->get()
                ->groupBy('column_id');

            // If column changed, we need to update both old and new columns
            if ($oldColumnId != $columnId) {
                $oldColumn = $columns->firstWhere('id', $oldColumnId);
                $newColumn = $columns->firstWhere('id', $columnId);

                // Return both column updates with modal close script
                $html = view('projects.partials.board-column-tasks', [
                    'column' => $oldColumn,
                    'columnTasks' => $tasks->get($oldColumnId, collect()),
                    'project' => $project,
                    'allColumns' => $columns,
                    'isProjectBoard' => true,
                    'filterPhaseId' => $filterPhaseId,
                ])->render();

                $html .= '<div id="board-column-'.$columnId.'-tasks" hx-swap-oob="true">';
                $html .= view('projects.partials.board-column-tasks', [
                    'column' => $newColumn,
                    'columnTasks' => $tasks->get($columnId, collect()),
                    'project' => $project,
                    'allColumns' => $columns,
                    'isProjectBoard' => true,
                    'filterPhaseId' => $filterPhaseId,
                ])->render();
                $html .= '</div>';

                $html .= '<script>bootstrap.Modal.getInstance(document.getElementById("taskModal")).hide();</script>';

                // Build URL with filter parameters
                $queryParams = [];
                if ($filterPhaseId) {
                    $queryParams['phase'] = $filterPhaseId;
                }
                if ($filterAssigned) {
                    $queryParams['assigned'] = $filterAssigned;
                }
                $boardUrl = route('projects.board', array_merge(['project' => $project], $queryParams));

                return response($html)->header('HX-Push-Url', $boardUrl);
            } else {
                // Same column, just update it
                $column = $columns->firstWhere('id', $columnId);

                $html = view('projects.partials.board-column-tasks', [
                    'column' => $column,
                    'columnTasks' => $tasks->get($columnId, collect()),
                    'project' => $project,
                    'allColumns' => $columns,
                    'isProjectBoard' => true,
                    'filterPhaseId' => $filterPhaseId,
                ])->render();

                $html .= '<script>bootstrap.Modal.getInstance(document.getElementById("taskModal")).hide();</script>';

                // Build URL with filter parameters
                $queryParams = [];
                if ($filterPhaseId) {
                    $queryParams['phase'] = $filterPhaseId;
                }
                if ($filterAssigned) {
                    $queryParams['assigned'] = $filterAssigned;
                }
                $boardUrl = route('projects.board', array_merge(['project' => $project], $queryParams));

                return response($html)->header('HX-Push-Url', $boardUrl);
            }
        }

        // Regular form submission: redirect to board with filters preserved
        $queryParams = [];
        if ($request->has('filter_phase_id') || $request->query('phase')) {
            $queryParams['phase'] = $request->input('filter_phase_id') ?? $request->query('phase');
        }
        if ($request->has('filter_assigned') || $request->query('assigned')) {
            $queryParams['assigned'] = $request->input('filter_assigned') ?? $request->query('assigned');
        }

        return redirect()->route('projects.board', array_merge(['project' => $project], $queryParams))
            ->with('success', 'Task updated successfully.');
    }

    /**
     * Limit board task payloads to fields the card actually renders.
     */
    protected function constrainBoardTaskPayload($query)
    {
        return $query->select([
            'id',
            'title',
            'status',
            'priority',
            'weight',
            'color',
            'due_date',
            'phase_id',
            'column_id',
            'position',
            'created_by',
            'updated_at',
        ])->with([
            'phase:id,name',
            'users:id,name',
            'creator:id,name',
        ])->withBoardDependencySummary();
    }

    /** Move an ordered selection together, including on filtered boards. */
    public function moveTasks(Request $request, Project $project)
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);

        $validated = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'required|integer|distinct',
            'column_id' => 'required|integer',
            'before_task_id' => 'nullable|integer',
        ]);

        $movedTasks = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $project, $request) {
            $columns = $project->columns()->lockForUpdate()->get()->keyBy('id');
            abort_unless($columns->has($validated['column_id']), 422);
            $tasks = Task::withoutGlobalScope('ordered')->whereIn('column_id', $columns->keys())
                ->orderByRaw('position IS NULL, position ASC')->orderBy('id')
                ->lockForUpdate()->get()->keyBy('id')->toBase();
            $selected = collect($validated['task_ids'])->map(function ($id) use ($tasks) {
                abort_unless($tasks->has($id), 422);
                return $tasks->get($id);
            });
            $statusByColumn = [
                'backlog' => 'planned',
                'in progress' => 'active',
                'ready for testing' => 'awaiting_feedback',
                'completed' => 'completed',
            ];
            $destinationColumn = $columns->get($validated['column_id']);
            $destinationStatus = $statusByColumn[strtolower(trim($destinationColumn->name))] ?? null;
            $remaining = $tasks->except($validated['task_ids']);
            $destination = $remaining->where('column_id', $validated['column_id'])->keys()->all();
            $before = $validated['before_task_id'] ?? null;
            $position = $before === null ? count($destination) : array_search($before, $destination);
            abort_if($position === false, 422);
            array_splice($destination, $position, 0, $selected->pluck('id')->all());

            $affectedColumns = $selected->pluck('column_id')->push($validated['column_id'])->unique();
            foreach ($selected as $task) {
                $oldColumnId = $task->column_id;
                $task->column_id = $validated['column_id'];
                $task->updated_by = $request->user()->id;
                if ((int) $oldColumnId !== (int) $validated['column_id']
                    && $destinationStatus !== null
                    && $task->status !== $destinationStatus) {
                    $oldStatus = $task->status;
                    $task->status = $destinationStatus;
                    $task->completed_at = $destinationStatus === 'completed' ? now() : null;
                    if ($destinationStatus === 'completed') {
                        \App\Models\TaskActivity::log($task->id, $request->user()->id, 'completed', null);
                    } elseif ($oldStatus === 'completed') {
                        \App\Models\TaskActivity::log($task->id, $request->user()->id, 'reopened', null);
                    } else {
                        \App\Models\TaskActivity::log($task->id, $request->user()->id, 'status_changed', [
                            'from' => $oldStatus,
                            'to' => $destinationStatus,
                        ]);
                    }
                }
                $task->save();
                if ((int) $oldColumnId !== (int) $task->column_id) {
                    \App\Models\TaskActivity::log($task->id, $request->user()->id, 'column_changed', [
                        'from' => $oldColumnId,
                        'to' => $task->column_id,
                        'from_name' => $columns->get($oldColumnId)->name,
                        'to_name' => $columns->get($task->column_id)->name,
                    ]);
                }
            }
            foreach ($affectedColumns as $columnId) {
                $ids = (int) $columnId === (int) $validated['column_id']
                    ? $destination
                    : $remaining->where('column_id', $columnId)->keys()->all();
                foreach ($ids as $position => $id) {
                    \Illuminate\Support\Facades\DB::table('tasks')->where('id', $id)->update(['position' => $position]);
                }
            }

            return $selected;
        });

        foreach ($movedTasks as $task) {
            app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);
        }

        return response()->json([
            'success' => true,
            'statuses' => $movedTasks->mapWithKeys(fn ($task) => [$task->id => $task->status]),
        ]);
    }

    /**
     * Update status for multiple board tasks (mass selection)
     */
    public function updateTasksStatus(Request $request, Project $project)
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);

        $validated = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'required|integer|distinct',
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]);

        $updatedTasks = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $project, $request) {
            $columnIds = $project->columns()->pluck('id');
            $tasks = Task::withoutGlobalScope('ordered')
                ->whereIn('column_id', $columnIds)
                ->whereIn('id', $validated['task_ids'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            abort_unless($tasks->count() === count($validated['task_ids']), 422);

            $userId = $request->user()->id;
            $status = $validated['status'];
            $changed = collect();

            foreach ($validated['task_ids'] as $id) {
                $task = $tasks->get($id);
                $oldStatus = $task->status;
                if ($oldStatus === $status) {
                    continue;
                }

                $task->status = $status;
                $task->updated_by = $userId;
                if ($status === 'completed' && $oldStatus !== 'completed') {
                    $task->completed_at = now();
                } elseif ($status !== 'completed' && $oldStatus === 'completed') {
                    $task->completed_at = null;
                }
                $task->save();

                if ($status === 'completed') {
                    \App\Models\TaskActivity::log($task->id, $userId, 'completed', null);
                } elseif ($oldStatus === 'completed') {
                    \App\Models\TaskActivity::log($task->id, $userId, 'reopened', null);
                } else {
                    \App\Models\TaskActivity::log($task->id, $userId, 'status_changed', [
                        'from' => $oldStatus,
                        'to' => $status,
                    ]);
                }

                $changed->push($task);
            }

            return $changed;
        });

        foreach ($updatedTasks as $task) {
            app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Add assignees to multiple board tasks (mass selection; does not remove existing)
     */
    public function addTasksAssignees(Request $request, Project $project)
    {
        abort_unless(Project::visibleTo($request->user())->whereKey($project->id)->exists(), 403);
        abort_if($request->user()->isClient(), 403);

        $validated = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'required|integer|distinct',
            'assignee_ids' => 'required|array|min:1',
            'assignee_ids.*' => 'required|integer|distinct|exists:users,id',
        ]);

        $assigneeIds = array_map('intval', $validated['assignee_ids']);

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $project, $request, $assigneeIds) {
            $columnIds = $project->columns()->pluck('id');
            $tasks = Task::withoutGlobalScope('ordered')
                ->whereIn('column_id', $columnIds)
                ->whereIn('id', $validated['task_ids'])
                ->with('users:id,name')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            abort_unless($tasks->count() === count($validated['task_ids']), 422);

            $userId = $request->user()->id;
            $changed = collect();

            foreach ($validated['task_ids'] as $id) {
                $task = $tasks->get($id);
                $existing = $task->users->pluck('id')->map(fn ($uid) => (int) $uid)->all();
                $toAdd = array_values(array_diff($assigneeIds, $existing));
                if ($toAdd === []) {
                    continue;
                }

                $task->users()->attach($toAdd);
                $task->updated_by = $userId;
                $task->save();
                \App\Models\TaskActivity::log($task->id, $userId, 'assignees_changed', [
                    'added' => $toAdd,
                ]);
                $task->load('users:id,name');
                $changed->push($task);
            }

            $payload = collect($validated['task_ids'])->map(function ($id) use ($tasks) {
                $task = $tasks->get($id)->fresh(['users:id,name']);

                return [
                    'id' => $task->id,
                    'assignees' => $task->users
                        ->sortBy('name')
                        ->values()
                        ->map(fn ($user) => ['id' => $user->id, 'name' => $user->name])
                        ->all(),
                ];
            })->all();

            return ['changed' => $changed, 'tasks' => $payload];
        });

        foreach ($result['changed'] as $task) {
            app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);
        }

        return response()->json([
            'success' => true,
            'tasks' => $result['tasks'],
        ]);
    }

    /**
     * Assign the current user to a board task and return the updated card
     */
    public function assignTaskToMe(Request $request, Project $project, Task $task)
    {
        $user = $request->user();

        abort_unless(Project::visibleTo($user)->whereKey($project->id)->exists(), 403);
        abort_if($user->isClient() || $task->column->project_id !== $project->id, 403);

        if ($task->users()->syncWithoutDetaching([$user->id])['attached']) {
            $task->updated_by = $user->id;
            $task->save();
            \App\Models\TaskActivity::log($task->id, $user->id, 'assignees_changed', ['added' => [$user->id]]);
            app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);
        }

        return view('projects.partials.board-task-card', [
            'project' => $project,
            'task' => $this->constrainBoardTaskPayload(Task::query())->findOrFail($task->id),
            'allColumns' => $project->columns,
            'isProjectBoard' => true,
            'filterPhaseId' => $request->input('phase'),
            'filterAssigned' => $request->input('assigned'),
        ]);
    }

    /**
     * Move a task to a new position and/or column via drag & drop
     */
    public function moveTask(Request $request, Project $project, \App\Models\Task $task)
    {
        $validated = $request->validate([
            'column_id' => 'required|exists:columns,id',
            'position' => 'required|integer|min:0',
            'filter_phase_id' => 'nullable|integer|exists:phases,id',
            'filter_assigned' => 'nullable|string',
        ]);

        // Verify task belongs to this project
        if ($task->phase && $task->phase->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        // Verify column belongs to this project
        $column = $project->columns()->findOrFail($validated['column_id']);

        $oldColumnId = $task->column_id;
        $oldPosition = $task->position;

        // Update task
        $task->column_id = $validated['column_id'];
        $task->position = $validated['position'];
        $task->updated_by = auth()->id();
        $statusByColumn = [
            'backlog' => 'planned',
            'in progress' => 'active',
            'ready for testing' => 'awaiting_feedback',
            'completed' => 'completed',
        ];
        $newStatus = $statusByColumn[strtolower(trim($column->name))] ?? null;
        if ((int) $oldColumnId !== (int) $validated['column_id']
            && $newStatus !== null
            && $task->status !== $newStatus) {
            $oldStatus = $task->status;
            $task->status = $newStatus;
            $task->completed_at = $newStatus === 'completed' ? now() : null;
            if ($newStatus === 'completed') {
                \App\Models\TaskActivity::log($task->id, auth()->id(), 'completed', null);
            } elseif ($oldStatus === 'completed') {
                \App\Models\TaskActivity::log($task->id, auth()->id(), 'reopened', null);
            } else {
                \App\Models\TaskActivity::log($task->id, auth()->id(), 'status_changed', [
                    'from' => $oldStatus,
                    'to' => $newStatus,
                ]);
            }
        }
        $task->save();

        app(ProjectSlackNotificationService::class)->queueTaskUpdated($task);

        // Log column change activity
        if ($oldColumnId !== $validated['column_id']) {
            $oldColumn = $project->columns()->find($oldColumnId);
            $newColumn = $project->columns()->find($validated['column_id']);
            \App\Models\TaskActivity::log($task->id, auth()->id(), 'column_changed', [
                'from' => $oldColumnId,
                'to' => $validated['column_id'],
                'from_name' => $oldColumn?->name,
                'to_name' => $newColumn?->name,
            ]);
        }

        // Adjust positions in the old column (if changed, without updating timestamps)
        if ($oldColumnId !== $validated['column_id']) {
            \Illuminate\Support\Facades\DB::table('tasks')
                ->where('column_id', $oldColumnId)
                ->where('position', '>', $oldPosition)
                ->update(['position' => \Illuminate\Support\Facades\DB::raw('position - 1')]);
        }

        // Adjust positions in the new column to make space for the moved task (without updating timestamps)
        \Illuminate\Support\Facades\DB::table('tasks')
            ->where('column_id', $validated['column_id'])
            ->where('id', '!=', $task->id)
            ->where('position', '>=', $validated['position'])
            ->update(['position' => \Illuminate\Support\Facades\DB::raw('position + 1')]);

        // The board already moved the card in the DOM. Do not re-render column HTML
        return response()->json([
            'success' => true,
            'columnChanged' => $oldColumnId !== $validated['column_id'],
            'oldColumnId' => $oldColumnId,
            'newColumnId' => $validated['column_id'],
        ]);
    }

    /**
     * Store a comment on a task
     */
    public function storeComment(Request $request, Project $project, \App\Models\Task $task)
    {
        \Log::info('storeComment called', [
            'task_id' => $task->id,
            'project_id' => $project->id,
            'user_id' => auth()->id(),
            'body' => $request->input('body'),
        ]);

        // Verify task belongs to this project
        if ($task->column->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        $validated = $request->validate([
            'body' => 'required|string|max:1000',
        ]);

        $comment = \App\Models\TaskComment::create([
            'task_id' => $task->id,
            'user_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        \Log::info('Comment created', ['comment_id' => $comment->id]);

        // Load the user for display
        $comment->load('user');

        // Return the task edit form with comments tab active
        return $this->editTask($project, $task, 'discussion');
    }

    /**
     * Delete a comment from a task
     */
    public function deleteComment(Request $request, Project $project, \App\Models\Task $task, \App\Models\TaskComment $comment)
    {
        // Verify task belongs to this project
        if ($task->column->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        // Verify comment belongs to this task
        if ($comment->task_id !== $task->id) {
            abort(403, 'Comment does not belong to this task.');
        }

        // Check authorization: user owns comment or is admin
        $user = auth()->user();
        if ($comment->user_id !== $user->id && ! $user->isAdmin()) {
            abort(403, 'You are not authorized to delete this comment.');
        }

        $comment->delete();

        // Return the task edit form with comments tab active
        return $this->editTask($project, $task, 'discussion');
    }

    /**
     * Delete a task from the board
     */
    public function deleteTask(Request $request, Project $project, \App\Models\Task $task)
    {
        // Verify task belongs to this project
        if ($task->column->project_id !== $project->id) {
            abort(403, 'Task does not belong to this project.');
        }

        // Check authorization: user owns task or is admin
        // Clients can only delete tasks they created
        $user = auth()->user();
        if ($user->isClient() && $task->created_by !== $user->id) {
            abort(403, 'You are not authorized to delete this task.');
        }

        if (! $user->isClient() && $task->created_by !== $user->id && ! $user->isAdmin()) {
            abort(403, 'You are not authorized to delete this task.');
        }

        $task->delete();

        // Return updated column HTML for HTMX
        $column = $project->columns()->find($task->column_id);
        $tasksQuery = \App\Models\Task::whereHas('column', function ($query) use ($project) {
            $query->where('project_id', $project->id);
        });
        $tasks = $this->constrainBoardTaskPayload($tasksQuery)
            ->get()
            ->groupBy('column_id');

        $html = view('projects.partials.board-column-tasks', [
            'column' => $column,
            'columnTasks' => $tasks->get($task->column_id, collect()),
            'project' => $project,
            'allColumns' => $project->columns,
            'isProjectBoard' => true,
        ])->render();

        $html .= '<script>bootstrap.Modal.getInstance(document.getElementById("taskModal")).hide();</script>';

        return response($html);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Project $project)
    {
        // Clients cannot access settings
        if (auth()->user()->isClient()) {
            abort(403, 'Clients cannot access project settings.');
        }

        $project->load('tags', 'department', 'nestedDepartment', 'majorOffice');
        $availableTags = Tag::orderBy('name')->get();

        return view('projects.edit', array_merge(
            compact('project', 'availableTags'),
            ['strategicThemes' => ProjectThemeAssignment::options(auth()->user(), $project)],
            $this->classificationFormData($project)
        ));
    }

    /** Show the task merge form for a project. */
    public function merge(Project $project)
    {
        if (auth()->user()->isClient()) {
            abort(403, 'Clients cannot merge project tasks.');
        }

        $targets = Project::visibleTo(auth()->user())
            ->where('projects.id', '!=', $project->id)
            ->orderBy('name')
            ->get(['id', 'name']);
        $taskCount = Task::where(function ($query) use ($project) {
            $query->whereHas('column', fn ($columns) => $columns->where('project_id', $project->id))
                ->orWhereHas('phase', fn ($phases) => $phases->where('project_id', $project->id));
        })->count();

        return view('projects.merge', compact('project', 'targets', 'taskCount'));
    }

    /** Return the destination project's phases for the merge form. */
    public function mergeTargetPhases(Project $project, Project $target)
    {
        if (auth()->user()->isClient()) {
            abort(403);
        }
        abort_if($project->is($target), 422, 'Choose a different destination project.');

        $target = Project::visibleTo(auth()->user())->findOrFail($target->id);
        $phases = $target->phases()->orderBy('name')->get(['id', 'name']);

        return response()->json($phases);
    }

    /** Move the source project's tasks into a destination project. */
    public function mergeStore(Request $request, Project $project)
    {
        if (auth()->user()->isClient()) {
            abort(403, 'Clients cannot merge project tasks.');
        }

        $validated = $request->validate([
            'target_project_id' => ['required', 'integer', 'exists:projects,id'],
            'target_phase_id' => ['nullable', 'integer', 'exists:phases,id'],
            'delete_source_project' => ['nullable', 'boolean'],
        ]);
        $deleteSourceProject = $request->boolean('delete_source_project');

        $target = Project::visibleTo(auth()->user())->findOrFail($validated['target_project_id']);
        if ($project->is($target)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'target_project_id' => 'Choose a different destination project.',
            ]);
        }

        $phase = null;
        if (! empty($validated['target_phase_id'])) {
            $phase = $target->phases()->find($validated['target_phase_id']);
            if (! $phase) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'target_phase_id' => 'Choose a phase that belongs to the destination project.',
                ]);
            }
        }

        $destinationColumns = $target->columns()->orderBy('position')->get();
        $tasks = Task::where(function ($query) use ($project) {
            $query->whereHas('column', fn ($columns) => $columns->where('project_id', $project->id))
                ->orWhereHas('phase', fn ($phases) => $phases->where('project_id', $project->id));
        })
            ->with('column')
            ->orderBy('column_id')
            ->orderByRaw('position IS NULL, position ASC')
            ->get();

        if ($tasks->isEmpty() && ! $deleteSourceProject) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'target_project_id' => 'No tasks were found for this project. Nothing was moved. Check that you selected the project that owns the tasks.',
            ]);
        }

        if ($tasks->isNotEmpty() && $destinationColumns->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'target_project_id' => 'The destination project needs at least one board column before tasks can be moved.',
            ]);
        }

        $columnsByName = $destinationColumns->keyBy(fn ($column) => mb_strtolower(trim($column->name)));
        $fallbackColumn = $destinationColumns->firstWhere('is_default', true) ?? $destinationColumns->first();
        $nextPositions = [];
        foreach ($destinationColumns as $column) {
            $nextPositions[$column->id] = ((int) $column->tasks()->max('position')) + 1;
        }

        DB::transaction(function () use ($tasks, $columnsByName, $fallbackColumn, &$nextPositions, $phase, $project, $target, $request, $deleteSourceProject) {
            foreach ($tasks as $task) {
                $column = $columnsByName->get(mb_strtolower(trim($task->column->name))) ?? $fallbackColumn;
                $oldPhase = $task->phase;
                $task->column_id = $column->id;
                $task->phase_id = $phase?->id;
                $task->position = $nextPositions[$column->id]++;
                $task->updated_by = $request->user()->id;
                $task->save();

                TaskActivity::log($task->id, $request->user()->id, 'project_merged', [
                    'from_project_id' => $project->id,
                    'from_project_name' => $project->name,
                    'to_project_id' => $target->id,
                    'to_project_name' => $target->name,
                    'from_phase_id' => $oldPhase?->id,
                    'from_phase_name' => $oldPhase?->name,
                    'to_phase_id' => $phase?->id,
                    'to_phase_name' => $phase?->name,
                ]);
            }

            ProjectActivity::log($target->id, $request->user()->id, 'tasks_merged', [
                'from_project_id' => $project->id,
                'from_project_name' => $project->name,
                'task_count' => $tasks->count(),
                'target_phase_id' => $phase?->id,
                'target_phase_name' => $phase?->name,
                'source_project_deleted' => $deleteSourceProject,
            ]);

            if ($deleteSourceProject) {
                $project->delete();
            }
        });

        $message = $tasks->count().' task(s) moved from "'.$project->name.'" into "'.$target->name.'".';
        $message .= $deleteSourceProject
            ? ' The source project and its remaining associated data were deleted.'
            : ' The source project and its other information were kept.';

        return redirect()->route('projects.show', $target)->with('success', $message);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            ...ProjectThemeAssignment::rules($request, $project),
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(Project::statusValues())],
            'staffing_model' => 'required|in:dedicated,shared',
            'launch_date' => 'nullable|date',
            'slack_webhook_url' => 'nullable|url|max:2048',
            'slack_channel_id' => 'nullable|string|max:30',
            'slack_bot_enabled' => 'nullable|boolean',
            'tags_sync' => 'nullable|boolean',
            'tags' => 'nullable|array',
            'tags.*' => 'integer|exists:tags,id',
            'new_tags' => 'nullable|string|max:1000',
            ...$this->classificationValidationRules(),
        ]);

        if ($request->has('tags_sync') && ! $this->canManageProjectTags(auth()->user())) {
            abort(403, 'You are not authorized to modify project tags.');
        }

        $validated = $this->normalizeClassificationInput($validated);

        $oldStatus = $project->status;
        $projectData = collect($validated)
            ->only(array_merge(
                ['name', 'description', 'status', 'staffing_model', 'launch_date', 'slack_webhook_url', 'slack_channel_id'],
                $this->classificationAttributeNames()
            ))
            ->all();

        $projectData['slack_webhook_url'] = $this->normalizeSlackWebhookUrl($validated['slack_webhook_url'] ?? null);
        $projectData['slack_channel_id'] = trim((string) ($validated['slack_channel_id'] ?? '')) ?: null;
        $projectData['slack_bot_enabled'] = (bool) ($validated['slack_bot_enabled'] ?? false);

        $project = ProjectThemeAssignment::save($request->user(), $project, $projectData, $validated);

        $tagChanges = null;
        if ($request->has('tags_sync') && $this->canManageProjectTags(auth()->user())) {
            $tagChanges = $this->syncProjectTagsFromRequest($project, $request);
        }

        // Log project update
        if ($oldStatus !== $validated['status']) {
            \App\Models\ProjectActivity::log($project->id, auth()->id(), 'status_changed', [
                'from' => $oldStatus,
                'to' => $validated['status'],
            ]);
        }

        if ($tagChanges && (! empty($tagChanges['added']) || ! empty($tagChanges['removed']))) {
            \App\Models\ProjectActivity::log($project->id, auth()->id(), 'tags_updated', [
                'added' => $tagChanges['added'],
                'removed' => $tagChanges['removed'],
            ]);
        }

        if ($oldStatus === $validated['status'] && (! $tagChanges || (empty($tagChanges['added']) && empty($tagChanges['removed'])))) {
            \App\Models\ProjectActivity::log($project->id, auth()->id(), 'updated', null);
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project updated successfully.');
    }

    protected function canManageProjectTags(?User $user): bool
    {
        return (bool) $user && ($user->isAdmin() || $user->isTeam());
    }

    protected function classificationAttributeNames(): array
    {
        return [
            'project_type',
            'department_id',
            'nested_department_id',
            'major_office_id',
            'client_pi',
            'client_category',
            'uconn_affiliation',
            'lane',
            'has_grant',
            'grant_value',
            'sponsor',
        ];
    }

    protected function classificationValidationRules(): array
    {
        return [
            'project_type' => ['nullable', Rule::in(Project::typeValues())],
            'department_id' => 'nullable|integer|exists:departments,id',
            'nested_department_id' => 'nullable|integer|exists:departments,id',
            'major_office_id' => 'nullable|integer|exists:major_offices,id',
            'client_pi' => 'nullable|string|max:255',
            'client_category' => ['nullable', Rule::in(Project::CLIENT_CATEGORY_VALUES)],
            'uconn_affiliation' => ['nullable', Rule::in(Project::AFFILIATION_VALUES)],
            'lane' => ['nullable', Rule::in(Project::LANE_VALUES)],
            'has_grant' => 'nullable|boolean',
            'grant_value' => 'nullable|numeric|min:0',
            'sponsor' => 'nullable|string|max:255',
        ];
    }

    protected function classificationFormData(?Project $project = null): array
    {
        $selectedDepartmentId = old('department_id', $project?->department_id);

        $nestedDepartments = collect();
        if ($selectedDepartmentId) {
            $nestedDepartments = Department::where('parent_id', $selectedDepartmentId)
                ->orderBy('name')
                ->get();
        }

        return [
            'homeDepartments' => Department::home()->orderBy('name')->get(),
            'nestedDepartments' => $nestedDepartments,
            'majorOffices' => MajorOffice::orderBy('name')->get(),
        ];
    }

    protected function normalizeClassificationInput(array $validated): array
    {
        if (! auth()->user() || auth()->user()->isClient()) {
            foreach ($this->classificationAttributeNames() as $attribute) {
                unset($validated[$attribute]);
            }

            return $validated;
        }

        foreach (['department_id', 'nested_department_id', 'major_office_id', 'project_type', 'client_pi', 'client_category', 'uconn_affiliation', 'lane', 'sponsor', 'grant_value'] as $attribute) {
            if (! array_key_exists($attribute, $validated) || $validated[$attribute] === '') {
                $validated[$attribute] = null;
            }
        }

        $validated['has_grant'] = (bool) ($validated['has_grant'] ?? false);

        if ($validated['grant_value'] !== null) {
            $validated['has_grant'] = true;
        }

        $departmentId = $validated['department_id'];
        $nestedId = $validated['nested_department_id'];

        if ($departmentId) {
            $department = Department::find($departmentId);
            if (! $department || ! $department->isHomeDepartment()) {
                throw ValidationException::withMessages([
                    'department_id' => 'Home department must be a top-level department.',
                ]);
            }
        }

        if ($nestedId) {
            if (! $departmentId) {
                throw ValidationException::withMessages([
                    'nested_department_id' => 'Choose a home department before selecting a nested department.',
                ]);
            }

            $nested = Department::find($nestedId);
            if (! $nested || (int) $nested->parent_id !== (int) $departmentId) {
                throw ValidationException::withMessages([
                    'nested_department_id' => 'Nested department must belong to the selected home department.',
                ]);
            }
        }

        return $validated;
    }

    protected function normalizeSlackWebhookUrl(?string $url): ?string
    {
        $normalized = trim((string) $url);

        return $normalized !== '' ? $normalized : null;
    }

    protected function syncProjectTagsFromRequest(Project $project, Request $request): array
    {
        $selectedTagIds = collect($request->input('tags', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $newTagNames = Tag::normalizeNames((string) $request->input('new_tags', ''));

        foreach ($newTagNames as $name) {
            $slug = Tag::slugifyName($name);
            if ($slug === '') {
                continue;
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );

            $selectedTagIds[] = $tag->id;
        }

        $newTagIds = array_values(array_unique($selectedTagIds));
        $existingTagIds = $project->tags()->pluck('tags.id')->map(fn ($id) => (int) $id)->all();

        $project->tags()->sync($newTagIds);

        return [
            'added' => array_values(array_diff($newTagIds, $existingTagIds)),
            'removed' => array_values(array_diff($existingTagIds, $newTagIds)),
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted successfully.');
    }

    /**
     * Display the schedule view for a project.
     */
    public function schedule(Request $request, Project $project)
    {
        $showCompleted = $request->query('show_completed', '0') === '1';

        // Get users who have tasks assigned in this project with counts
        $users = User::whereHas('tasks', function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            });
        })->withCount(['tasks' => function ($query) use ($project) {
            $query->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            });
        }])->orderBy('name')->get();

        // Load phases with their tasks, eager loading columns for task display
        // Include all tasks, we'll filter by due dates in the view
        $project->load(['phases' => function ($query) use ($showCompleted, $request) {
            if (! $showCompleted) {
                $query->where('status', '!=', 'completed');
            }
            $query->orderByRaw('CASE WHEN status = "completed" THEN 1 ELSE 0 END')
                ->orderBy('start_date', 'asc')
                ->with(['tasks' => function ($taskQuery) use ($request, $showCompleted) {
                    $taskQuery->with('column', 'users');

                    // Filter by assignee
                    if ($request->filled('assignee')) {
                        $assignee = $request->input('assignee');
                        if ($assignee === 'unassigned') {
                            $taskQuery->whereDoesntHave('users');
                        } else {
                            $taskQuery->whereHas('users', function ($query) use ($assignee) {
                                $query->where('users.id', $assignee);
                            });
                        }
                    }

                    if (! $showCompleted) {
                        $taskQuery->where('status', '!=', 'completed');
                    }

                    $taskQuery->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('due_date', 'asc');
                }]);
        }]);

        // Load standalone tasks (tasks without phases) that have due dates
        $standaloneTasks = \App\Models\Task::with('column', 'users')
            ->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            })
            ->whereNull('phase_id')
            ->where(function ($query) {
                // Tasks with explicit due_date
                $query->whereNotNull('due_date');
            })
            ->when($request->filled('assignee'), function ($q) use ($request) {
                $assignee = $request->input('assignee');
                if ($assignee === 'unassigned') {
                    $q->whereDoesntHave('users');
                } else {
                    $q->whereHas('users', function ($query) use ($assignee) {
                        $query->where('users.id', $assignee);
                    });
                }
            })
            ->when(! $showCompleted, function ($q) {
                $q->where('status', '!=', 'completed');
            })
            ->orderBy('due_date', 'asc')
            ->get();

        // Load standalone tasks without due dates
        $standaloneTasksNoDates = \App\Models\Task::with('column', 'users')
            ->whereHas('column', function ($q) use ($project) {
                $q->where('project_id', $project->id);
            })
            ->whereNull('phase_id')
            ->whereNull('due_date')
            ->when($request->filled('assignee'), function ($q) use ($request) {
                $assignee = $request->input('assignee');
                if ($assignee === 'unassigned') {
                    $q->whereDoesntHave('users');
                } else {
                    $q->whereHas('users', function ($query) use ($assignee) {
                        $query->where('users.id', $assignee);
                    });
                }
            })
            ->when(! $showCompleted, function ($q) {
                $q->where('status', '!=', 'completed');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        return view('projects.schedule', compact('project', 'showCompleted', 'standaloneTasks', 'standaloneTasksNoDates', 'users'));
    }

    /**
     * Display the timeline view for a project.
     */
    public function timeline(Request $request, Project $project)
    {
        // Get optional date filters from query params
        $filterStart = $request->has('start') ? \Carbon\Carbon::parse($request->input('start')) : null;
        $filterEnd = $request->has('end') ? \Carbon\Carbon::parse($request->input('end')) : null;

        $showCompleted = $request->query('show_completed', '0') === '1';

        // Get phases that have at least one date
        $phasesQuery = $project->phases()
            ->where(function ($query) {
                $query->whereNotNull('start_date')
                    ->orWhereNotNull('end_date');
            })
            ->with(['tasks' => function ($query) use ($showCompleted) {
                $query->when(! $showCompleted, fn ($tasks) => $tasks->where('status', '!=', 'completed'))
                    ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('start_date')
                    ->orderBy('due_date');
            }]);

        if (! $showCompleted) {
            $phasesQuery->where('status', '!=', 'completed');
        }

        // Apply date filters if provided
        if ($filterStart || $filterEnd) {
            $phasesQuery->where(function ($query) use ($filterStart, $filterEnd) {
                if ($filterStart && $filterEnd) {
                    // Phase overlaps with filter range
                    $query->where(function ($q) use ($filterStart, $filterEnd) {
                        $q->where(function ($q2) use ($filterStart, $filterEnd) {
                            // start_date falls within range
                            $q2->whereBetween('start_date', [$filterStart, $filterEnd]);
                        })->orWhere(function ($q2) use ($filterStart, $filterEnd) {
                            // end_date falls within range
                            $q2->whereBetween('end_date', [$filterStart, $filterEnd]);
                        })->orWhere(function ($q2) use ($filterStart, $filterEnd) {
                            // phase spans entire range
                            $q2->where('start_date', '<=', $filterStart)
                                ->where('end_date', '>=', $filterEnd);
                        });
                    });
                } elseif ($filterStart) {
                    // At least one date is on or after filter start
                    $query->where(function ($q) use ($filterStart) {
                        $q->where('start_date', '>=', $filterStart)
                            ->orWhere('end_date', '>=', $filterStart);
                    });
                } elseif ($filterEnd) {
                    // At least one date is on or before filter end
                    $query->where(function ($q) use ($filterEnd) {
                        $q->where('start_date', '<=', $filterEnd)
                            ->orWhere('end_date', '<=', $filterEnd);
                    });
                }
            });
        }

        $phases = $phasesQuery
            ->orderByRaw('CASE WHEN status = "completed" THEN 1 ELSE 0 END')
            ->orderByRaw('CASE WHEN start_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('start_date', 'asc')
            ->orderBy('end_date', 'asc')
            ->get();

        // If no phases with dates, return early
        if ($phases->isEmpty()) {
            // Set default filter values for form population if not already set
            if (! $filterStart && ! $filterEnd) {
                $today = \Carbon\Carbon::today();
                $filterStart = $today;
                $filterEnd = $today->copy()->addMonths(2);
            }

            return view('projects.timeline', [
                'project' => $project,
                'phases' => $phases,
                'weeks' => [],
                'timelineStart' => null,
                'timelineEnd' => null,
                'tooWide' => false,
                'filterStart' => $filterStart ? $filterStart->format('Y-m-d') : null,
                'filterEnd' => $filterEnd ? $filterEnd->format('Y-m-d') : null,
                'showCompleted' => $showCompleted,
            ]);
        }

        // Calculate timeline window
        if ($filterStart && $filterEnd) {
            // Use filter range
            $timelineStart = $filterStart->copy()->startOfWeek();
            $timelineEnd = $filterEnd->copy()->endOfWeek();
        } else {
            // Default to next 2 months starting today
            $today = \Carbon\Carbon::today();
            $timelineStart = $today->copy()->startOfWeek();
            $timelineEnd = $today->copy()->addMonths(2)->endOfWeek();

            // Set default filter values for form population
            $filterStart = $today;
            $filterEnd = $today->copy()->addMonths(2);
        }

        // Calculate number of weeks
        $weekCount = $timelineStart->diffInWeeks($timelineEnd) + 1;
        $tooWide = $weekCount > 26;
        $timelineDayCount = min($weekCount, 26) * 7;

        // Generate weeks array (limit to 26 weeks if too wide)
        $weeks = [];
        $currentWeek = $timelineStart->copy();
        $displayWeeks = min($weekCount, 26);

        for ($i = 0; $i < $displayWeeks; $i++) {
            $weekStart = $currentWeek->copy();
            $weekEnd = $currentWeek->copy()->endOfWeek();

            // Format label as date range
            if ($weekStart->month === $weekEnd->month) {
                $label = $weekStart->format('M j').'-'.$weekEnd->format('j');
            } else {
                $label = $weekStart->format('M j').' - '.$weekEnd->format('M j');
            }

            $weeks[] = [
                'start' => $weekStart,
                'end' => $weekEnd,
                'label' => $label,
            ];
            $currentWeek->addWeek();
        }

        // Add task counts to each phase
        $phases = $phases->map(function ($phase) {
            $taskCounts = $phase->tasks
                ->groupBy('status')
                ->map->count()
                ->toArray();

            // Ensure all statuses are represented
            $taskCounts = array_merge([
                'planned' => 0,
                'active' => 0,
                'completed' => 0,
            ], $taskCounts);

            $phase->task_counts = $taskCounts;

            return $phase;
        });

        return view('projects.timeline', [
            'project' => $project,
            'phases' => $phases,
            'weeks' => $weeks,
            'timelineStart' => $timelineStart,
            'timelineEnd' => $timelineEnd,
            'tooWide' => $tooWide,
            'timelineDayCount' => $timelineDayCount,
            'filterStart' => $filterStart ? $filterStart->format('Y-m-d') : null,
            'filterEnd' => $filterEnd ? $filterEnd->format('Y-m-d') : null,
            'showCompleted' => $showCompleted,
        ]);
    }

    /**
     * Show project sharing settings.
     * Displays who can see the project and allows managing shares.
     */
    public function sharing(Project $project)
    {
        // Clients cannot access sharing
        if (auth()->user()->isClient()) {
            abort(403, 'Clients cannot access project sharing settings.');
        }

        // Get all shares with related users
        $shares = $project->shares()->get()->map(function ($share) {
            if ($share->isUserShare()) {
                $share->user = $share->getUser();
            }

            return $share;
        });

        // Get all users for sharing UI (excluding already shared users)
        $sharedUserIds = $shares->where('shareable_type', 'user')
            ->pluck('shareable_id')
            ->toArray();

        $availableUsers = \App\Models\User::where('active', true)
            ->whereNotIn('id', $sharedUserIds)
            ->orderBy('name')
            ->get();

        // Check which roles are already shared
        $sharedRoles = $shares->where('shareable_type', 'role')
            ->pluck('shareable_id')
            ->toArray();

        return view('projects.sharing', compact('project', 'shares', 'availableUsers', 'sharedRoles'));
    }

    /**
     * Add a share to the project.
     */
    public function shareStore(Request $request, Project $project)
    {
        $validated = $request->validate([
            'shareable_type' => 'required|in:user,role',
            'shareable_id' => 'required|string',
            'is_leader' => 'sometimes|boolean',
        ]);

        // Validate shareable_id based on type
        if ($validated['shareable_type'] === 'user') {
            $user = \App\Models\User::find($validated['shareable_id']);
            if (! $user) {
                return back()->withErrors(['shareable_id' => 'User not found']);
            }
        } elseif ($validated['shareable_type'] === 'role') {
            if (! in_array($validated['shareable_id'], ['team', 'client'])) {
                return back()->withErrors(['shareable_id' => 'Invalid role']);
            }
        }

        $isLeader = ($validated['shareable_type'] === 'user')
            && ! empty($validated['is_leader'])
            && isset($user)
            && ! $user->isClient();

        // Create share (will be ignored if duplicate due to unique constraint)
        try {
            if ($isLeader) {
                $project->shares()->where('is_leader', true)->update(['is_leader' => false]);
            }

            $project->shares()->create([
                'shareable_type' => $validated['shareable_type'],
                'shareable_id' => $validated['shareable_id'],
                'is_leader' => $isLeader,
            ]);

            $message = $validated['shareable_type'] === 'user'
                ? 'Project shared with user successfully.'
                : 'Project shared with role successfully.';

            return back()->with('success', $message);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1062 || $e->errorInfo[1] == 19) { // MySQL or SQLite duplicate error
                return back()->with('info', 'Already shared with this user or role.');
            }
            throw $e;
        }
    }

    /**
     * Update a project share (e.g. project leader designation).
     */
    public function shareUpdate(Request $request, Project $project, $shareId)
    {
        $share = $project->shares()->findOrFail($shareId);

        $validated = $request->validate([
            'is_leader' => 'required|boolean',
        ]);

        if ($validated['is_leader']) {
            if (! $share->isUserShare()) {
                return back()->withErrors(['is_leader' => 'Only team members can be designated as project leader.']);
            }

            $user = $share->getUser();
            if (! $user || $user->isClient()) {
                return back()->withErrors(['is_leader' => 'Only team members can be designated as project leader.']);
            }

            $project->shares()->where('is_leader', true)->update(['is_leader' => false]);
        }

        $share->update(['is_leader' => $validated['is_leader']]);

        $message = $validated['is_leader']
            ? 'Project leader updated.'
            : 'Project leader designation removed.';

        return back()->with('success', $message);
    }

    /**
     * Remove a share from the project.
     */
    public function shareDestroy(Project $project, $shareId)
    {
        $share = $project->shares()->findOrFail($shareId);
        $share->delete();

        return back()->with('success', 'Share removed successfully.');
    }

    /**
     * Get users sorted for assignment: current user first, then recent assignees on this project, then alphabetically
     */
    private function getSortedUsersForProject(Project $project, $currentUser)
    {
        // Get all users assigned to tasks in this project, ordered by most recent assignment
        $recentAssigneeIds = \DB::table('task_user')
            ->join('tasks', 'task_user.task_id', '=', 'tasks.id')
            ->join('columns', 'tasks.column_id', '=', 'columns.id')
            ->where('columns.project_id', $project->id)
            ->select('task_user.user_id', \DB::raw('MAX(task_user.created_at) as last_assigned_at'))
            ->groupBy('task_user.user_id')
            ->orderBy('last_assigned_at', 'desc')
            ->pluck('user_id')
            ->toArray();

        // Get all users
        $allUsers = \App\Models\User::all();

        // Separate current user, recent assignees, and others
        $sortedUsers = collect();

        // 1. Current user first (if exists)
        if ($currentUser) {
            $sortedUsers->push($allUsers->find($currentUser->id));
        }

        // 2. Recent assignees (excluding current user if already added)
        $recentAssignees = $allUsers->whereIn('id', $recentAssigneeIds)
            ->sortBy(function ($user) use ($recentAssigneeIds) {
                return array_search($user->id, $recentAssigneeIds);
            });

        foreach ($recentAssignees as $user) {
            if (! $sortedUsers->contains('id', $user->id)) {
                $sortedUsers->push($user);
            }
        }

        // 3. All other users sorted alphabetically
        $remainingUsers = $allUsers->whereNotIn('id', $sortedUsers->pluck('id'))
            ->sortBy('name');

        foreach ($remainingUsers as $user) {
            $sortedUsers->push($user);
        }

        return $sortedUsers->filter(); // Remove nulls (in case current user doesn't exist)
    }

    private function validateDependencyIds(
        array $dependencyIds,
        User $user,
        ?Task $currentTask = null
    ): array {
        $dependencyIds = array_values(
            array_unique(
                array_map('intval', $dependencyIds)
            )
        );

        if (empty($dependencyIds)) {
            return [];
        }

        if ($currentTask && in_array($currentTask->id, $dependencyIds, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'dependencies' => 'A task cannot depend on itself.',
            ]);
        }

        $visibleProjectIds = Project::visibleTo($user)->pluck('id');

        $allowedDependencyIds = Task::query()
            ->whereIn('tasks.id', $dependencyIds)
            ->where('tasks.status', '!=', 'completed')
            ->whereHas('column', function ($query) use ($visibleProjectIds) {
                $query->whereIn('project_id', $visibleProjectIds);
            })
            ->pluck('tasks.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($allowedDependencyIds) !== count($dependencyIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'dependencies' => 'One or more selected dependencies are unavailable.',
            ]);
        }

        return $dependencyIds;
    }
}
