<?php

namespace Tests\Feature;

use App\Models\TimeForecast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeForecastTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_team_members_and_admins_can_view_and_update_their_forecast(): void
    {
        foreach ([User::ROLE_TEAM, User::ROLE_ADMIN] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'active' => true,
            ]);

            $this->actingAs($user)
                ->get(route('time-forecast.index'))
                ->assertOk()
                ->assertSeeText('My Time Forecast');

            $this->actingAs($user)
                ->postJson(route('time-forecast.update'), [
                    'week_start' => now()->startOfWeek()->toDateString(),
                    'forecast_hours' => 20,
                ])
                ->assertOk()
                ->assertJsonPath('success', true);
        }
    }

    public function test_clients_cannot_access_or_see_personal_time_forecast(): void
    {
        $client = User::factory()->create([
            'role' => User::ROLE_CLIENT,
            'active' => true,
        ]);

        $this->actingAs($client)
            ->get(route('time-forecast.index'))
            ->assertForbidden();

        $this->actingAs($client)
            ->postJson(route('time-forecast.update'), [
                'week_start' => now()->startOfWeek()->toDateString(),
                'forecast_hours' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('time-forecast.index'));
    }

    public function test_only_admins_can_view_capacity_forecast_report(): void
    {
        foreach ([User::ROLE_TEAM, User::ROLE_CLIENT] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'active' => true,
            ]);

            $this->actingAs($user)
                ->get(route('reports.workload', ['by' => 'forecast']))
                ->assertForbidden();
        }
    }

    public function test_capacity_report_lists_only_active_team_members_and_admins(): void
    {
        $admin = User::factory()->create([
            'name' => 'Forecast Admin',
            'role' => User::ROLE_ADMIN,
            'active' => true,
        ]);
        $teamMember = User::factory()->create([
            'name' => 'Forecast Team Member',
            'role' => User::ROLE_TEAM,
            'active' => true,
        ]);
        $client = User::factory()->create([
            'name' => 'Forecast Client',
            'role' => User::ROLE_CLIENT,
            'active' => true,
        ]);

        TimeForecast::create([
            'user_id' => $client->id,
            'week_start' => now()->startOfWeek()->subWeek(),
            'forecast_hours' => 10,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('reports.workload', ['by' => 'forecast']));

        $response->assertOk()
            ->assertSeeText('Forecast Admin')
            ->assertSeeText('Forecast Team Member')
            ->assertDontSeeText('Forecast Client')
            ->assertViewHas('totalUsers', 2);
    }
}
