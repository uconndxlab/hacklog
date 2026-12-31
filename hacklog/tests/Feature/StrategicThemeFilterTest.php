<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StrategicTheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StrategicThemeFilterTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'active' => true]);
        $this->actingAs($user);

        return $user;
    }

    private function project(string $name, ?StrategicTheme $theme = null): Project
    {
        return Project::create([
            'name' => $name,
            'status' => Project::STATUS_ACTIVE,
            'project_type' => Project::TYPE_WEBSITE,
            'strategic_theme_id' => $theme?->id,
        ]);
    }

    public function test_all_views_filter_and_reuse_preferences_until_reset(): void
    {
        $admin = $this->loginAs('admin');
        $theme = StrategicTheme::create(['name' => 'Legacy']);
        $this->project('Historical example', $theme);
        $theme->update(['active' => false]);
        $this->project('Unassigned example');

        foreach (['projects.index', 'projects.kanban', 'projects.table'] as $route) {
            $this->get(route($route, ['theme' => $theme->id]))->assertOk()
                ->assertSee('All Themes')->assertSee('No Strategic Theme')->assertSee('Legacy (inactive)')
                ->assertSee('Historical example')->assertDontSee('Unassigned example')
                ->assertViewHas('projectsCount', 1)->assertViewHas('hasActiveFilters', true);
            $this->assertSame((string) $theme->id, $admin->fresh()->projects_preferences['filters']['theme']);
            $this->get(route($route))->assertOk()->assertViewHas('projectsCount', 1);
            $this->get(route($route, ['theme' => 'none']))->assertOk()
                ->assertSee('Unassigned example')->assertDontSee('Historical example');
            $this->get(route($route, ['reset' => 1]))->assertRedirect();
            $this->get(route($route))->assertOk()->assertViewHas('projectsCount', 2);
        }
    }

    public function test_client_options_results_and_counts_follow_current_sharing(): void
    {
        $client = $this->loginAs('client');
        $shared = StrategicTheme::create(['name' => 'Shared focus']);
        $private = StrategicTheme::create(['name' => 'Confidential focus']);
        $project = $this->project('Allowed example', $shared);
        $share = $project->shares()->create(['shareable_type' => 'user', 'shareable_id' => $client->id]);
        $this->project('Private example', $private);
        $this->project('Hidden sibling', $shared);
        $this->project('Hidden unassigned');

        foreach (['projects.index', 'projects.kanban'] as $route) {
            $this->get(route($route, ['theme' => $shared->id]))->assertOk()
                ->assertSee('Shared focus')->assertSee('Allowed example')->assertViewHas('projectsCount', 1)
                ->assertDontSee('Confidential focus')->assertDontSee('Hidden sibling');
            foreach ([$private->id, 'none', 999999] as $filter) {
                $this->get(route($route, ['theme' => $filter]))->assertOk()
                    ->assertViewHas('projectsCount', 0)->assertDontSee('Confidential focus')
                    ->assertDontSee('Private example')->assertDontSee('Hidden unassigned');
            }
        }

        $this->get(route('projects.index', ['theme' => $shared->id]), ['HX-Request' => 'true'])
            ->assertOk()->assertSee('Allowed example')->assertDontSee('Hidden sibling');
        $share->delete();
        $this->get(route('projects.index'))->assertOk()->assertViewHas('projectsCount', 0)
            ->assertSee('Unavailable theme')->assertDontSee('Shared focus')->assertDontSee('Allowed example');
    }

    public function test_only_admins_can_access_filtered_inventory_and_table(): void
    {
        foreach (['client', 'team'] as $role) {
            $this->loginAs($role);
            foreach (['projects.table', 'reports.index'] as $route) {
                $this->get(route($route, ['theme' => 'none']))->assertForbidden();
            }
        }
    }

    public function test_inventory_theme_filters_summary_but_all_three_charts_remain_global(): void
    {
        $this->loginAs('admin');
        $theme = StrategicTheme::create(['name' => 'Legacy']);
        $this->project('Old example', $theme);
        $theme->update(['active' => false]);
        $this->project('New example', StrategicTheme::create(['name' => 'Current']));
        $this->project('Unassigned example');
        $this->project('Removed example')->delete();

        $response = $this->get(route('reports.index', ['theme' => $theme->id, 'type' => Project::TYPE_WEBSITE]));
        $response->assertOk()->assertSee('All Projects by Strategic Theme')->assertSee('Legacy (inactive)')
            ->assertSee('Old example')->assertDontSee('New example')->assertDontSee('Unassigned example')
            ->assertViewHas('summary', fn ($summary) => (int) $summary->total === 1);
        foreach (['themeCounts', 'statusCounts', 'typeCounts'] as $chart) {
            $response->assertViewHas($chart, fn ($counts) => $counts->sum('projects_count') === 3);
        }
        $this->assertSame(1, $response->viewData('themeCounts')->firstWhere('value', 'none')->projects_count);
        $this->get(route('reports.index', ['theme' => 'none']))->assertOk()
            ->assertSee('Unassigned example')->assertDontSee('Old example')->assertDontSee('Removed example')
            ->assertViewHas('summary', fn ($summary) => (int) $summary->total === 1);
        $this->get(route('reports.index', ['theme' => '']))->assertOk()
            ->assertViewHas('summary', fn ($summary) => (int) $summary->total === 3);
    }
}
