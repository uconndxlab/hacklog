<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectsViewsAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unified_toolbar_and_view_switcher_render_consistently_across_all_views(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        Project::create([
            'name' => 'Alpha Portal',
            'status' => Project::STATUS_ACTIVE,
            'staffing_model' => Project::STAFFING_DEDICATED,
        ]);

        // Admin sees List, Board, and Table tabs on all three views
        foreach ([route('projects.index', ['view' => 'list']), route('projects.kanban'), route('projects.table')] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('aria-label="Project views"', false)
                ->assertSeeText('List')
                ->assertSeeText('Board')
                ->assertSeeText('Table')
                ->assertSeeText('New Project')
                ->assertSee('id="projects-filter-form"', false);
        }

        // Team user sees List and Board, but not Table
        $this->actingAs($team)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('aria-label="Project views"', false)
            ->assertSeeText('List')
            ->assertSeeText('Board')
            ->assertDontSee(route('projects.table'), false);
    }

    public function test_preferred_view_is_saved_and_restored_on_revisit(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);

        // Default fresh user visits /projects -> stays on List
        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('id="projects-list"', false);

        // Switch to Board view -> persists preference
        $this->actingAs($admin)
            ->get(route('projects.kanban', ['view' => 'board']))
            ->assertOk()
            ->assertSee('id="project-kanban"', false);

        $this->assertSame('board', $admin->fresh()->projects_preferences['view'] ?? null);

        // Revisiting /projects redirects to Board view
        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertRedirect(route('projects.kanban'));

        // Switch to Table view -> persists preference
        $this->actingAs($admin)
            ->get(route('projects.table', ['view' => 'table']))
            ->assertOk();

        $this->assertSame('table', $admin->fresh()->projects_preferences['view'] ?? null);

        // Revisiting /projects redirects to Table view
        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertRedirect(route('projects.table'));

        // Explicitly switching back to List updates preference and stays on List
        $this->actingAs($admin)
            ->get(route('projects.index', ['view' => 'list']))
            ->assertOk()
            ->assertSee('id="projects-list"', false);

        $this->assertSame('list', $admin->fresh()->projects_preferences['view'] ?? null);

        // Subsequent bare visit stays on List
        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('id="projects-list"', false);
    }

    public function test_non_admin_with_table_preference_falls_back_to_list_view(): void
    {
        $team = User::factory()->create([
            'role' => User::ROLE_TEAM,
            'active' => true,
            'projects_preferences' => ['view' => 'table', 'filters' => []],
        ]);

        $this->actingAs($team)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('id="projects-list"', false);
    }

    public function test_filters_persist_and_apply_consistently_across_list_board_and_table(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'active' => true]);
        $deptA = Department::create(['name' => 'Engineering']);
        $deptB = Department::create(['name' => 'Marketing']);
        $tagWeb = Tag::create(['name' => 'Web']);

        $matching = Project::create([
            'name' => 'Nebula Dashboard',
            'status' => Project::STATUS_ACTIVE,
            'staffing_model' => Project::STAFFING_DEDICATED,
            'department_id' => $deptA->id,
        ]);
        $matching->tags()->attach($tagWeb->id);

        Project::create([
            'name' => 'Orbit Campaign',
            'status' => Project::STATUS_ACTIVE,
            'staffing_model' => Project::STAFFING_DEDICATED,
            'department_id' => $deptB->id,
        ]);

        // Apply filters on List view
        $this->actingAs($admin)
            ->get(route('projects.index', [
                'search' => 'Nebula',
                'department' => $deptA->id,
                'tag' => $tagWeb->id,
            ]))
            ->assertOk()
            ->assertSeeText('Nebula Dashboard')
            ->assertDontSeeText('Orbit Campaign');

        $savedFilters = $admin->fresh()->projects_preferences['filters'] ?? [];
        $this->assertSame('Nebula', $savedFilters['search'] ?? null);
        $this->assertSame((string) $deptA->id, $savedFilters['department'] ?? null);
        $this->assertSame((string) $tagWeb->id, $savedFilters['tag'] ?? null);

        // Switch to Board view without query params -> saved filters apply automatically
        $this->actingAs($admin)
            ->get(route('projects.kanban', ['view' => 'board']))
            ->assertOk()
            ->assertSeeText('Nebula Dashboard')
            ->assertDontSeeText('Orbit Campaign');

        // Switch to Table view without query params -> saved filters apply automatically
        $this->actingAs($admin)
            ->get(route('projects.table', ['view' => 'table']))
            ->assertOk()
            ->assertSeeText('Nebula Dashboard')
            ->assertDontSeeText('Orbit Campaign');

        // Reset filters on Table view -> clears filters while keeping 'table' view preference
        $this->actingAs($admin)
            ->get(route('projects.table', ['reset' => 1]))
            ->assertRedirect(route('projects.table'));

        $prefs = $admin->fresh()->projects_preferences;
        $this->assertSame('table', $prefs['view'] ?? null);
        $this->assertSame([], $prefs['filters'] ?? null);

        // Table now shows both projects again
        $this->actingAs($admin)
            ->get(route('projects.table'))
            ->assertOk()
            ->assertSeeText('Nebula Dashboard')
            ->assertSeeText('Orbit Campaign');
    }

    public function test_modal_ajax_lookup_does_not_redirect_or_overwrite_preferences(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'active' => true,
            'projects_preferences' => [
                'view' => 'board',
                'filters' => ['search' => 'SavedQuery'],
            ],
        ]);

        Project::create([
            'name' => 'Modal Target Project',
            'status' => Project::STATUS_ACTIVE,
            'staffing_model' => Project::STAFFING_DEDICATED,
        ]);

        $this->actingAs($admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('projects.index', [
                'search' => 'Modal',
                'sort' => 'recent_activity',
                'scope' => 'all',
                'status' => 'active',
                'limit' => 50,
            ]))
            ->assertOk()
            ->assertSeeText('Modal Target Project');

        $prefs = $admin->fresh()->projects_preferences;
        $this->assertSame('board', $prefs['view'] ?? null);
        $this->assertSame(['search' => 'SavedQuery'], $prefs['filters'] ?? null);
    }
}
