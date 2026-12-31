<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StrategicTheme;
use App\Models\User;
use App\Services\ProjectThemeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProjectThemeIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const FIELDS = ['name' => 'Sample', 'status' => 'active', 'staffing_model' => 'dedicated'];

    public function test_service_rejects_client_writes_without_request_validation(): void
    {
        $client = User::factory()->create(['active' => true, 'role' => 'client']);
        $theme = StrategicTheme::create(['name' => 'Existing']);
        $other = StrategicTheme::create(['name' => 'Other']);
        $project = Project::create(self::FIELDS + ['strategic_theme_id' => $theme->id]);
        $project->shares()->create(['shareable_type' => 'user', 'shareable_id' => $client->id]);

        $assign = ['strategic_theme_id' => $other->id];
        $clear = ['strategic_theme_id' => null];
        foreach ([
            [null, self::FIELDS, $assign],
            [$project, [], $assign],
            [$project, [], $clear],
            [$project, $clear, []],
            [$project->fresh()->fill($clear), [], []],
        ] as [$target, $attributes, $validated]) {
            try {
                ProjectThemeAssignment::save($client, $target, $attributes, $validated);
                $this->fail('Expected the assignment service to deny a client write.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $this->assertSame($theme->id, Project::sole()->strategic_theme_id);
    }

    public function test_unavailable_selection_restores_the_original_even_if_inactive(): void
    {
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'team']));
        $original = StrategicTheme::create(['name' => 'Original']);
        $replacement = StrategicTheme::create(['name' => 'Replacement']);
        $project = Project::create(self::FIELDS + ['strategic_theme_id' => $original->id]);
        $url = "/projects/{$project->id}";
        $this->get("$url/edit")->assertOk()->assertSee('Replacement');
        $original->update(['active' => false]);
        $replacement->update(['active' => false]);

        foreach ([$replacement->id, 999999] as $stale) {
            $this->from("$url/edit")->put($url, self::FIELDS + ['strategic_theme_id' => $stale])
                ->assertRedirect("$url/edit")->assertSessionHasErrors('strategic_theme_id');
            $this->get("$url/edit")->assertOk()->assertSee('Your current assignment is still selected.')
                ->assertSee('selected>Original (inactive)', false)->assertDontSee('selected>No Strategic Theme', false);
            $this->assertSame($original->id, $project->fresh()->strategic_theme_id);
        }
    }

    public function test_explicit_removal_survives_an_unrelated_validation_error(): void
    {
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'admin']));
        $theme = StrategicTheme::create(['name' => 'Current']);
        $project = Project::create(self::FIELDS + ['strategic_theme_id' => $theme->id]);
        $url = "/projects/{$project->id}";
        $this->from("$url/edit")->put($url, ['name' => '', 'strategic_theme_id' => ''] + self::FIELDS)
            ->assertSessionHasErrors('name');
        $this->get("$url/edit")->assertOk()->assertSee('selected>No Strategic Theme', false)
            ->assertDontSee('The selected theme is no longer available.');
        $this->assertSame($theme->id, $project->fresh()->strategic_theme_id);
    }

    public function test_team_can_choose_an_active_theme_at_creation_or_leave_it_blank(): void
    {
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'team']));
        $theme = StrategicTheme::create(['name' => 'Zulu Theme']);
        StrategicTheme::create(['name' => 'alpha Theme']);
        StrategicTheme::create(['name' => 'Retired Theme', 'active' => false]);
        $this->get('/projects/create')->assertOk()
            ->assertSeeInOrder(['No Strategic Theme', 'alpha Theme', 'Zulu Theme'])->assertDontSee('Retired Theme');

        foreach ([$theme->id, ''] as $id) {
            $this->post('/projects', self::FIELDS + ['strategic_theme_id' => $id])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($id ?: null, Project::latest('id')->first()->strategic_theme_id);
        }
    }

    public function test_settings_preserve_inactive_theme_and_allow_replacement_and_removal(): void
    {
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'admin']));
        $old = StrategicTheme::create(['name' => 'Legacy Theme']);
        $new = StrategicTheme::create(['name' => 'Future Theme']);
        $project = Project::create(self::FIELDS + ['strategic_theme_id' => $old->id]);
        $old->update(['active' => false]);
        StrategicTheme::create(['name' => 'Hidden Theme', 'active' => false]);
        $url = "/projects/{$project->id}";
        $this->get("$url/edit")->assertOk()->assertSee('No Strategic Theme')
            ->assertSee('selected>Legacy Theme (inactive)', false)->assertSee('Future Theme')->assertDontSee('Hidden Theme');

        $this->put($url, self::FIELDS + ['description' => 'Other change'])->assertSessionHasNoErrors();
        $this->assertSame($old->id, $project->refresh()->strategic_theme_id);
        foreach ([$old->id, $new->id, ''] as $id) {
            $this->put($url, self::FIELDS + ['strategic_theme_id' => $id])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($id ?: null, $project->refresh()->strategic_theme_id);
        }
    }

    public function test_invalid_assignments_do_not_create_or_partially_update_projects(): void
    {
        $this->actingAs(User::factory()->create(['active' => true, 'role' => 'team']));
        $theme = StrategicTheme::create(['name' => 'Disabled', 'active' => false]);
        $project = Project::create(['name' => 'Original']);
        foreach ([$theme->id, 99999, 'bad'] as $id) {
            $data = self::FIELDS + ['strategic_theme_id' => $id];
            $this->post('/projects', $data)->assertSessionHasErrors('strategic_theme_id');
            $this->put("/projects/{$project->id}", $data)->assertSessionHasErrors('strategic_theme_id');
        }
        $this->assertSame('Original', Project::sole()->name);
    }

    public function test_client_overview_requires_sharing_and_both_form_writes_are_protected(): void
    {
        $client = User::factory()->create(['active' => true, 'role' => 'client']);
        $this->actingAs($client);
        $theme = StrategicTheme::create(['name' => 'Visible Theme']);
        $project = Project::create(self::FIELDS + ['strategic_theme_id' => $theme->id]);
        $url = "/projects/{$project->id}";
        $this->get($url)->assertNotFound();
        $project->shares()->create(['shareable_type' => 'user', 'shareable_id' => $client->id]);
        $this->get($url)->assertOk()->assertSee('Visible Theme')->assertDontSee('name="strategic_theme_id"', false);
        $theme->update(['active' => false]);
        $this->get($url)->assertOk()->assertSeeInOrder(['Visible Theme', 'Inactive']);
        $this->get("$url/edit")->assertForbidden();
        $this->post('/projects', self::FIELDS + ['strategic_theme_id' => $theme->id])->assertForbidden();
        $this->put($url, self::FIELDS + ['strategic_theme_id' => null])->assertForbidden();
        $this->assertSame($theme->id, Project::sole()->strategic_theme_id);
    }
}
