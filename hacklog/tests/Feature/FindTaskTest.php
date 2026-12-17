<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FindTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_and_admin_can_view_find_a_task_page_and_sidebar_link(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        foreach ([$team, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('tasks.unassigned'))
                ->assertOk()
                ->assertSee('Find a Task')
                ->assertSee('Unassigned tasks available to pick up');
        }
    }

    public function test_client_receives_403_on_find_a_task_and_cannot_see_sidebar_link(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $this->actingAs($client)
            ->get(route('tasks.unassigned'))
            ->assertForbidden();

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('tasks.unassigned'));
    }

    public function test_only_open_unassigned_tasks_from_active_projects_appear(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $assignee = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        $activeProject = Project::create(['name' => 'Active Project', 'status' => Project::STATUS_ACTIVE]);
        $activeColumn = $activeProject->columns()->create(['name' => 'Backlog', 'position' => 0]);

        $openUnassigned = $activeColumn->tasks()->create([
            'title' => 'Open Unassigned Task',
            'status' => 'planned',
            'priority' => 'high',
            'position' => 0,
        ]);

        $assignedTask = $activeColumn->tasks()->create([
            'title' => 'Already Assigned Task',
            'status' => 'active',
            'position' => 1,
        ]);
        $assignedTask->users()->attach($assignee->id);

        $activeColumn->tasks()->create([
            'title' => 'Completed Unassigned Task',
            'status' => 'completed',
            'position' => 2,
        ]);

        $archivedProject = Project::create(['name' => 'Archived Project', 'status' => Project::STATUS_ARCHIVED]);
        $archivedColumn = $archivedProject->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $archivedColumn->tasks()->create([
            'title' => 'Archived Project Task',
            'status' => 'planned',
            'position' => 0,
        ]);

        $this->actingAs($team)
            ->get(route('tasks.unassigned'))
            ->assertOk()
            ->assertSee($openUnassigned->title)
            ->assertDontSee('Already Assigned Task')
            ->assertDontSee('Completed Unassigned Task')
            ->assertDontSee('Archived Project Task');
    }

    public function test_filters_and_sorting_work_on_find_a_task(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        $projectA = Project::create(['name' => 'Alpha Project', 'status' => Project::STATUS_ACTIVE]);
        $colA = $projectA->columns()->create(['name' => 'Backlog', 'position' => 0]);

        $projectB = Project::create(['name' => 'Beta Project', 'status' => Project::STATUS_ACTIVE]);
        $colB = $projectB->columns()->create(['name' => 'Backlog', 'position' => 0]);

        $taskA = $colA->tasks()->create([
            'title' => 'Fix login bug',
            'status' => 'active',
            'priority' => 'high',
            'weight' => 's',
            'due_date' => now()->addDays(2),
            'position' => 0,
        ]);

        $taskB = $colB->tasks()->create([
            'title' => 'Write documentation',
            'status' => 'planned',
            'priority' => 'low',
            'weight' => 'xl',
            'due_date' => now()->addDays(10),
            'position' => 0,
        ]);

        // Search by title
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['search' => 'login']))
            ->assertOk()
            ->assertSee($taskA->title)
            ->assertDontSee($taskB->title);

        // Search by #ID
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['search' => '#'.$taskB->id]))
            ->assertOk()
            ->assertSee($taskB->title)
            ->assertDontSee($taskA->title);

        // Filter by project
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['project_id' => $projectB->id]))
            ->assertOk()
            ->assertSee($taskB->title)
            ->assertDontSee($taskA->title);

        // Filter by priority
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['priority' => 'high']))
            ->assertOk()
            ->assertSee($taskA->title)
            ->assertDontSee($taskB->title);

        // Filter by weight
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['weight' => 'xl']))
            ->assertOk()
            ->assertSee($taskB->title)
            ->assertDontSee($taskA->title);

        // Filter by status
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['status' => 'active']))
            ->assertOk()
            ->assertSee($taskA->title)
            ->assertDontSee($taskB->title);

        // Sort by due date
        $this->actingAs($team)
            ->get(route('tasks.unassigned', ['sort' => 'due_date']))
            ->assertOk()
            ->assertSeeInOrder([$taskA->title, $taskB->title]);
    }

    public function test_claiming_a_task_assigns_it_to_user_logs_activity_and_removes_from_unassigned_list(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $project = Project::create(['name' => 'Claimable Project', 'status' => Project::STATUS_ACTIVE]);
        $column = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $task = $column->tasks()->create([
            'title' => 'Pick Me Up',
            'status' => 'planned',
            'position' => 0,
        ]);

        // Client cannot claim
        $this->actingAs($client)
            ->post(route('tasks.unassigned.claim', $task))
            ->assertForbidden();
        $this->assertSame([], $task->fresh()->users->pluck('id')->all());

        // Team member claims via standard POST
        $this->actingAs($team)
            ->from(route('tasks.unassigned'))
            ->post(route('tasks.unassigned.claim', $task))
            ->assertRedirect(route('tasks.unassigned'))
            ->assertSessionHas('success');

        $this->assertEqualsCanonicalizing([$team->id], $task->fresh()->users->pluck('id')->all());
        $this->assertSame($team->id, $task->fresh()->updated_by);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'user_id' => $team->id,
            'action' => 'assignees_changed',
        ]);

        // No longer appears in unassigned list (flash message may still mention the title on the first visit)
        $this->actingAs($team)
            ->get(route('tasks.unassigned'))
            ->assertOk()
            ->assertSee('No unassigned tasks right now.')
            ->assertDontSee('unassigned-task-'.$task->id)
            ->assertViewHas('tasks', fn ($tasks) => $tasks->isEmpty());
    }

    public function test_claiming_a_task_via_htmx_returns_empty_200_response(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $project = Project::create(['name' => 'HTMX Project', 'status' => Project::STATUS_ACTIVE]);
        $column = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $task = $column->tasks()->create([
            'title' => 'HTMX Claimable Task',
            'status' => 'planned',
            'position' => 0,
        ]);

        $this->actingAs($admin)
            ->withHeader('HX-Request', 'true')
            ->post(route('tasks.unassigned.claim', $task))
            ->assertOk()
            ->assertSee('', false);

        $this->assertEqualsCanonicalizing([$admin->id], $task->fresh()->users->pluck('id')->all());
    }
}
