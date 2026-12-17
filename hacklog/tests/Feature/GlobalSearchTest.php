<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectShare;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_global_search(): void
    {
        $this->get(route('search.global', ['q' => 'alpha']))
            ->assertRedirect(route('login'));
    }

    public function test_empty_query_returns_empty_projects_and_users(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        Project::create(['name' => 'Alpha Portal', 'status' => Project::STATUS_ACTIVE]);

        $this->actingAs($team)
            ->getJson(route('search.global', ['q' => '   ']))
            ->assertOk()
            ->assertExactJson([
                'projects' => [],
                'users' => [],
            ]);
    }

    public function test_team_member_can_search_projects_and_active_users_via_scout_database_driver(): void
    {
        $this->assertSame('database', config('scout.driver'));

        $team = User::factory()->create([
            'name' => 'Jordan Searcher',
            'email' => 'jordan@example.com',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);

        $activeUser = User::factory()->create([
            'name' => 'Aurora Engineer',
            'email' => 'aurora.dev@example.com',
            'netid' => 'aur999',
            'nicknames' => ['Rory'],
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);

        $inactiveUser = User::factory()->create([
            'name' => 'Aurora Inactive',
            'email' => 'aurora.old@example.com',
            'role' => User::ROLE_TEAM,
            'active' => false,
        ]);

        $matchingByName = Project::create([
            'name' => 'Aurora Web Platform',
            'description' => 'Main website rebuild',
            'status' => Project::STATUS_ACTIVE,
        ]);

        $matchingByDescription = Project::create([
            'name' => 'Campus Portal',
            'description' => 'Powered by Aurora design tokens',
            'status' => Project::STATUS_PLANNING,
        ]);

        $unrelatedProject = Project::create([
            'name' => 'Unrelated Archive',
            'description' => 'Nothing matching here',
            'status' => Project::STATUS_ARCHIVED,
        ]);

        $response = $this->actingAs($team)
            ->getJson(route('search.global', ['q' => 'Aurora']))
            ->assertOk();

        $response->assertJsonCount(2, 'projects');
        $response->assertJsonCount(1, 'users');

        $projectIds = collect($response->json('projects'))->pluck('id')->all();
        $this->assertSame([$matchingByName->id, $matchingByDescription->id], $projectIds);
        $this->assertNotContains($unrelatedProject->id, $projectIds);

        $response->assertJsonFragment([
            'id' => $matchingByName->id,
            'name' => 'Aurora Web Platform',
            'status' => $matchingByName->statusLabel(),
            'status_color' => $matchingByName->statusColor(),
            'url' => route('projects.board', $matchingByName),
        ]);

        $response->assertJsonFragment([
            'id' => $activeUser->id,
            'name' => 'Aurora Engineer',
            'email' => 'aurora.dev@example.com',
            'role' => User::ROLE_TEAM,
            'url' => route('users.show', $activeUser),
        ]);

        $userIds = collect($response->json('users'))->pluck('id')->all();
        $this->assertNotContains($inactiveUser->id, $userIds);

        // Also verifies searching users by netid and nickname
        $this->actingAs($team)
            ->getJson(route('search.global', ['q' => 'aur999']))
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $activeUser->id);

        $this->actingAs($team)
            ->getJson(route('search.global', ['q' => 'Rory']))
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $activeUser->id);
    }

    public function test_client_only_sees_shared_projects_and_receives_empty_users(): void
    {
        $client = User::factory()->create([
            'name' => 'External Client',
            'email' => 'client@example.com',
            'role' => User::ROLE_CLIENT,
            'active' => true,
        ]);

        User::factory()->create([
            'name' => 'Beacon Staffer',
            'email' => 'beacon@example.com',
            'role' => User::ROLE_ADMIN,
            'active' => true,
        ]);

        $sharedProject = Project::create([
            'name' => 'Beacon Shared Site',
            'status' => Project::STATUS_ACTIVE,
        ]);

        $hiddenProject = Project::create([
            'name' => 'Beacon Internal Tool',
            'status' => Project::STATUS_ACTIVE,
        ]);

        ProjectShare::create([
            'project_id' => $sharedProject->id,
            'shareable_type' => 'user',
            'shareable_id' => (string) $client->id,
            'permission' => 'view',
        ]);

        $response = $this->actingAs($client)
            ->getJson(route('search.global', ['q' => 'Beacon']))
            ->assertOk();

        $response->assertJsonCount(1, 'projects');
        $response->assertJsonPath('projects.0.id', $sharedProject->id);
        $response->assertJsonPath('users', []);

        $projectIds = collect($response->json('projects'))->pluck('id')->all();
        $this->assertNotContains($hiddenProject->id, $projectIds);
    }

    public function test_authenticated_layout_renders_global_search_input(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="hl-global-search-input"', false)
            ->assertSee(route('search.global'), false);
    }
}
