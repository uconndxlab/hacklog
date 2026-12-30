<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_dashboard_always_excludes_clients(): void
    {
        $viewer = User::factory()->create([
            'name' => 'Alex Team',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);
        $client = User::factory()->create([
            'name' => 'Casey Client',
            'role' => User::ROLE_CLIENT,
            'active' => true,
        ]);

        $this->actingAs($viewer)
            ->get(route('team.dashboard'))
            ->assertOk()
            ->assertSee($viewer->name)
            ->assertDontSee($client->name);

        $this->actingAs($viewer)
            ->get(route('team.dashboard', ['include_clients' => '1']))
            ->assertOk()
            ->assertSee($viewer->name)
            ->assertDontSee($client->name);
    }

    public function test_team_dashboard_sorts_by_total_tasks_and_overdue_tasks(): void
    {
        $alice = User::factory()->create([
            'name' => 'Alice',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);
        $bob = User::factory()->create([
            'name' => 'Bob',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);
        $charlie = User::factory()->create([
            'name' => 'Charlie',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);

        $project = Project::create(['name' => 'Active Project', 'status' => Project::STATUS_ACTIVE]);
        $column = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);

        // Alice: 1 total task, 0 overdue
        $t1 = $column->tasks()->create([
            'title' => 'Alice Task 1',
            'status' => 'planned',
            'due_date' => Carbon::today()->addDays(5),
            'position' => 0,
        ]);
        $t1->users()->attach($alice->id);

        // Bob: 3 total tasks, 1 overdue
        for ($i = 0; $i < 2; $i++) {
            $task = $column->tasks()->create([
                'title' => "Bob Future Task {$i}",
                'status' => 'active',
                'due_date' => Carbon::today()->addDays(10),
                'position' => $i + 1,
            ]);
            $task->users()->attach($bob->id);
        }
        $bobOverdue = $column->tasks()->create([
            'title' => 'Bob Overdue Task',
            'status' => 'active',
            'due_date' => Carbon::today()->subDays(3),
            'position' => 3,
        ]);
        $bobOverdue->users()->attach($bob->id);

        // Charlie: 2 total tasks, 2 overdue
        for ($i = 0; $i < 2; $i++) {
            $task = $column->tasks()->create([
                'title' => "Charlie Overdue Task {$i}",
                'status' => 'planned',
                'due_date' => Carbon::today()->subDays(5),
                'position' => $i + 4,
            ]);
            $task->users()->attach($charlie->id);
        }

        // Default (name A-Z): Alice, Bob, Charlie
        $this->actingAs($alice)
            ->get(route('team.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Bob', 'Charlie']);

        // Sort by total_tasks_desc: Bob (3), Charlie (2), Alice (1)
        $this->actingAs($alice)
            ->get(route('team.dashboard', ['sort' => 'total_tasks_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Bob', 'Charlie', 'Alice']);

        // Sort by total_tasks_asc: Alice (1), Charlie (2), Bob (3)
        $this->actingAs($alice)
            ->get(route('team.dashboard', ['sort' => 'total_tasks_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Charlie', 'Bob']);

        // Sort by overdue_tasks_desc: Charlie (2), Bob (1), Alice (0)
        $this->actingAs($alice)
            ->get(route('team.dashboard', ['sort' => 'overdue_tasks_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Charlie', 'Bob', 'Alice']);

        // Sort by overdue_tasks_asc: Alice (0), Bob (1), Charlie (2)
        $this->actingAs($alice)
            ->get(route('team.dashboard', ['sort' => 'overdue_tasks_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Bob', 'Charlie']);

        // Invalid sort falls back to name (A-Z)
        $this->actingAs($alice)
            ->get(route('team.dashboard', ['sort' => 'invalid_option']))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Bob', 'Charlie']);
    }
}
