<?php

namespace Tests\Feature;

use App\Models\Column;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectSoftDeletesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_deleting_a_project_soft_deletes_it_and_hides_it_from_ui_and_search(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $project = Project::create([
            'name' => 'Soft Delete Target',
            'description' => 'Should be recoverable',
            'status' => Project::STATUS_ACTIVE,
        ]);

        $column = Column::create([
            'project_id' => $project->id,
            'name' => 'To Do',
            'position' => 1,
        ]);

        $task = Task::create([
            'column_id' => $column->id,
            'title' => 'Preserved Task',
            'status' => 'active',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $task->users()->attach($admin->id);

        ProjectActivity::log($project->id, $admin->id, 'created');
        TaskActivity::log($task->id, $admin->id, 'created');
        TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $admin->id,
            'body' => 'Still here after soft delete',
        ]);

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);

        $this->actingAs($admin)
            ->get(route('projects.show', $project->id))
            ->assertNotFound();

        $this->actingAs($admin)
            ->getJson(route('search.global', ['q' => 'Soft Delete Target']))
            ->assertOk()
            ->assertJsonPath('projects', []);

        // User profile and activity log should render cleanly without leaking or crashing on soft-deleted projects
        $this->actingAs($admin)
            ->get(route('users.show', $admin))
            ->assertOk()
            ->assertDontSee('Soft Delete Target');

        $this->actingAs($admin)
            ->get(route('activity-log.index'))
            ->assertOk()
            ->assertDontSee('Soft Delete Target');
    }

    public function test_restore_command_restores_soft_deleted_project_with_its_tasks(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        $project = Project::create([
            'name' => 'Recoverable Project',
            'status' => Project::STATUS_ACTIVE,
        ]);

        $column = Column::create([
            'project_id' => $project->id,
            'name' => 'Backlog',
            'position' => 1,
        ]);

        $task = Task::create([
            'column_id' => $column->id,
            'title' => 'Restored Task',
            'status' => 'planned',
        ]);

        $project->delete();
        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $this->artisan('project:restore', ['id' => $project->id])
            ->assertSuccessful();

        $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);

        $this->actingAs($admin)
            ->get(route('projects.show', $project->id))
            ->assertOk()
            ->assertSee('Recoverable Project');
    }

    public function test_purge_command_lists_and_permanently_deletes_only_soft_deleted_projects(): void
    {
        $activeProject = Project::create([
            'name' => 'Active Project',
            'status' => Project::STATUS_ACTIVE,
        ]);

        $oldTrashed = Project::create([
            'name' => 'Old Trashed Project',
            'status' => Project::STATUS_ACTIVE,
        ]);
        $oldTrashed->delete();
        $oldTrashed->forceFill(['deleted_at' => now()->subDays(45)])->save();

        $recentTrashed = Project::create([
            'name' => 'Recent Trashed Project',
            'status' => Project::STATUS_ACTIVE,
        ]);
        $recentTrashed->delete();

        // Refuses to purge an active (non-trashed) project
        $this->artisan('project:purge', ['id' => $activeProject->id, '--force' => true])
            ->assertFailed();
        $this->assertDatabaseHas('projects', ['id' => $activeProject->id, 'deleted_at' => null]);

        // Lists trashed projects without deleting
        $this->artisan('project:purge', ['--list' => true])
            ->expectsOutputToContain('Old Trashed Project')
            ->expectsOutputToContain('Recent Trashed Project')
            ->assertSuccessful();

        // Purges only projects older than 30 days
        $this->artisan('project:purge', ['--older-than' => '30', '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('projects', ['id' => $oldTrashed->id]);
        $this->assertSoftDeleted('projects', ['id' => $recentTrashed->id]);

        // Purges a specific trashed project by ID with confirmation
        $this->artisan('project:purge', ['id' => $recentTrashed->id])
            ->expectsConfirmation(
                'Permanently delete 1 soft-deleted project and all associated data? This cannot be undone.',
                'yes'
            )
            ->assertSuccessful();

        $this->assertDatabaseMissing('projects', ['id' => $recentTrashed->id]);
        $this->assertDatabaseHas('projects', ['id' => $activeProject->id]);
    }
}
