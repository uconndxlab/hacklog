<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTabsAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_role_appropriate_tabs_and_defaults_to_activity(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        // Team user sees all 5 tabs, with activity active by default
        $this->actingAs($team)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="dashboard-tablist"', false)
            ->assertSee('id="dashboard-tab-activity"', false)
            ->assertSee('id="dashboard-tab-assigned"', false)
            ->assertSee('id="dashboard-tab-overdue"', false)
            ->assertSee('id="dashboard-tab-feedback"', false)
            ->assertSee('id="dashboard-tab-unassigned"', false)
            ->assertViewHas('activeTab', 'activity');

        // Client user does not see the unassigned tab
        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="dashboard-tab-activity"', false)
            ->assertSee('id="dashboard-tab-feedback"', false)
            ->assertSee('id="dashboard-tab-overdue"', false)
            ->assertSee('id="dashboard-tab-assigned"', false)
            ->assertDontSee('id="dashboard-tab-unassigned"', false)
            ->assertViewHas('activeTab', 'activity');
    }

    public function test_dashboard_tab_preference_persists_and_restores_on_revisit(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        $this->actingAs($team)
            ->postJson(route('dashboard.preferences'), ['tab' => 'assigned'])
            ->assertOk()
            ->assertJson(['ok' => true, 'tab' => 'assigned']);

        $this->assertSame('assigned', $team->fresh()->dashboard_tab);

        // Next visit restores the saved tab
        $this->actingAs($team)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeTab', 'assigned');

        // Updating to unassigned persists and restores
        $this->actingAs($team)
            ->postJson(route('dashboard.preferences'), ['tab' => 'unassigned'])
            ->assertOk()
            ->assertJson(['ok' => true, 'tab' => 'unassigned']);

        $this->assertSame('unassigned', $team->fresh()->dashboard_tab);

        $this->actingAs($team)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeTab', 'unassigned');
    }

    public function test_query_param_overrides_active_tab_without_overwriting_saved_preference(): void
    {
        $team = User::factory()->create([
            'role' => User::ROLE_TEAM,
            'active' => true,
            'dashboard_tab' => 'assigned',
        ]);

        $this->actingAs($team)
            ->get(route('dashboard', ['tab' => 'feedback']))
            ->assertOk()
            ->assertViewHas('activeTab', 'feedback');

        $this->assertSame('assigned', $team->fresh()->dashboard_tab);
    }

    public function test_invalid_or_disallowed_tabs_are_rejected_and_fallback_safely(): void
    {
        $client = User::factory()->create([
            'role' => User::ROLE_CLIENT,
            'active' => true,
            'dashboard_tab' => 'unassigned',
        ]);

        // Client with legacy/disallowed saved tab falls back to activity
        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeTab', 'activity');

        // Client cannot save unassigned tab
        $this->actingAs($client)
            ->postJson(route('dashboard.preferences'), ['tab' => 'unassigned'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tab');

        // Unknown tab key is rejected
        $this->actingAs($client)
            ->postJson(route('dashboard.preferences'), ['tab' => 'nonexistent'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tab');

        // Client can save an allowed tab
        $this->actingAs($client)
            ->postJson(route('dashboard.preferences'), ['tab' => 'feedback'])
            ->assertOk()
            ->assertJson(['ok' => true, 'tab' => 'feedback']);

        $this->assertSame('feedback', $client->fresh()->dashboard_tab);
    }

    public function test_guest_cannot_save_dashboard_preferences(): void
    {
        $this->postJson(route('dashboard.preferences'), ['tab' => 'assigned'])
            ->assertUnauthorized();
    }
}
