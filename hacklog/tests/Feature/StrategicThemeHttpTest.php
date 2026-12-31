<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StrategicTheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StrategicThemeHttpTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'active' => true]);
        $this->actingAs($user);

        return $user;
    }

    public function test_admin_can_manage_themes_without_deleting_or_detaching_projects(): void
    {
        $this->loginAs('admin');
        $this->post('/strategic-themes', [
            'name' => ' Growth ', 'description' => '<test>', 'normalized_name' => 'fake',
        ])->assertRedirect('/strategic-themes');
        $theme = StrategicTheme::sole();
        $this->assertSame('growth', $theme->normalized_name);
        $project = Project::create(['name' => 'One', 'strategic_theme_id' => $theme->id]);
        $url = "/strategic-themes/{$theme->id}";
        $this->get('/strategic-themes')->assertOk()->assertSee('Strategic Themes')
            ->assertSee('Growth')->assertSee('<test>')->assertSee('1 project')->assertDontSee('Delete theme');

        foreach ([false, true] as $active) {
            $this->put($url, ['name' => 'GROWTH', 'active' => (int) $active, 'description' => 'Edited'])
                ->assertRedirect('/strategic-themes')->assertSessionHasNoErrors();
            $this->assertSame($active, $theme->refresh()->active);
            $this->assertSame('Edited', $theme->description);
            $this->assertTrue($project->fresh()->strategicTheme->is($theme));
        }
        $this->delete($url)->assertStatus(405);
    }

    public function test_theme_administration_is_admin_only(): void
    {
        $theme = StrategicTheme::create(['name' => 'Growth']);
        $this->getJson('/strategic-themes')->assertUnauthorized();
        foreach (['team', 'client'] as $role) {
            $this->loginAs($role);
            $this->get('/strategic-themes')->assertForbidden();
            $this->post('/strategic-themes', ['name' => 'New'])->assertForbidden();
            $this->patch("/strategic-themes/{$theme->id}", ['name' => 'Edited', 'active' => 0])->assertForbidden();
        }
        $this->assertSame('Growth', StrategicTheme::sole()->name);
    }

    public function test_admin_validation_covers_inactive_duplicates_and_bad_input(): void
    {
        $this->loginAs('admin');
        StrategicTheme::create(['name' => "\u{00C9}quipe", 'active' => false]);
        $other = StrategicTheme::create(['name' => 'Other']);
        $data = ['name' => " \u{00E9}QUIPE\t"];
        $this->postJson('/strategic-themes', $data)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/strategic-themes/{$other->id}", $data)->assertJsonValidationErrors('name');
        $this->postJson('/strategic-themes', ['name' => "\u{00A0}", 'description' => [], 'active' => 'maybe'])
            ->assertJsonValidationErrors(['name', 'description', 'active']);
        $this->postJson('/strategic-themes', ['name' => str_repeat('a', 256)])->assertJsonValidationErrors('name');
        $this->assertSame('Other', $other->fresh()->name);
    }

    public function test_competing_insert_after_validation_returns_a_friendly_error(): void
    {
        $this->loginAs('admin');
        StrategicTheme::creating(function () {
            DB::table('strategic_themes')->insert(['name' => 'Winner', 'normalized_name' => 'winner']);
        });

        $this->postJson('/strategic-themes', ['name' => 'WINNER'])->assertUnprocessable()
            ->assertJsonValidationErrors('name')->assertJsonFragment([
                'name' => ['A strategic theme with this name already exists. Check inactive themes too.'],
            ]);
        $this->assertSame('Winner', StrategicTheme::sole()->name);
    }

    public function test_project_settings_roles_can_assign_and_remove_but_cannot_add_inactive_themes(): void
    {
        $project = Project::create(['name' => 'One']);
        $theme = StrategicTheme::create(['name' => 'Growth']);
        $url = "/projects/{$project->id}/strategic-theme";
        $data = ['strategic_theme_id' => $theme->id];
        $this->patchJson($url, $data)->assertUnauthorized();
        foreach (['team', 'admin'] as $role) {
            $this->loginAs($role);
            $theme->update(['active' => true]);
            $this->patchJson($url, $data)->assertNoContent();
            $theme->update(['active' => false]);
            $this->patchJson($url, $data)->assertNoContent();
            $this->assertTrue($project->fresh()->strategicTheme->is($theme));
            $this->patchJson($url, [])->assertJsonValidationErrors('strategic_theme_id');
            $this->patchJson($url, ['strategic_theme_id' => null])->assertNoContent();
            $this->patchJson($url, $data)->assertJsonValidationErrors('strategic_theme_id');
            $this->patchJson($url, ['strategic_theme_id' => 999999])->assertJsonValidationErrors('strategic_theme_id');
            $this->assertNull($project->fresh()->strategic_theme_id);
        }
    }

    public function test_client_can_only_read_the_theme_of_a_shared_project(): void
    {
        $client = $this->loginAs('client');
        $theme = StrategicTheme::create(['name' => 'Growth']);
        $project = Project::create(['name' => 'One', 'strategic_theme_id' => $theme->id]);
        $url = "/projects/{$project->id}/strategic-theme";
        $this->getJson($url)->assertNotFound();
        $project->shares()->create(['shareable_type' => 'user', 'shareable_id' => $client->id]);
        $theme->update(['active' => false]);
        $this->getJson($url)->assertOk()->assertJsonPath('strategic_theme.name', 'Growth')
            ->assertJsonMissingPath('strategic_theme.normalized_name');
        foreach ([null, 999] as $id) {
            $this->patchJson($url, ['strategic_theme_id' => $id])->assertForbidden();
        }
        $this->assertTrue($project->fresh()->strategicTheme->is($theme));
    }
}
