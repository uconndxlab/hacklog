<?php

namespace Tests\Feature;

use App\Jobs\ProcessProjectIntakeJob;
use App\Jobs\SendProjectSlackTaskSummaryJob;
use App\Mcp\Servers\HacklogServer;
use App\Mcp\Tools\AddTaskCommentTool;
use App\Mcp\Tools\ClaimTaskTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\GetTaskTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\SearchProjectsTool;
use App\Mcp\Tools\SubmitIntakeTool;
use App\Mcp\Tools\UpdateTaskTool;
use App\Models\Project;
use App\Models\ProjectIntake;
use App\Models\ProjectShare;
use App\Models\Task;
use App\Models\TaskActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_mcp_request_returns_401(): void
    {
        $response = $this->postJson('/mcp/hacklog', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ]);

        $response->assertUnauthorized();
    }

    public function test_authenticated_bearer_token_can_list_all_mcp_tools(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $plainTextToken = $user->createToken('Hermes Test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$plainTextToken,
            'Accept' => 'application/json, text/event-stream',
        ])->postJson('/mcp/hacklog', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ]);

        $response->assertOk();
        $response->assertSee([
            'search_projects',
            'get_project',
            'list_tasks',
            'get_task',
            'create_task',
            'update_task',
            'claim_task',
            'add_task_comment',
            'submit_intake',
        ]);
    }

    public function test_user_can_create_list_and_revoke_personal_access_tokens(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $otherUser = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $otherToken = $otherUser->createToken('Other User Token')->accessToken;

        $this->actingAs($user)
            ->get(route('tokens.index'))
            ->assertOk()
            ->assertSee('API Tokens')
            ->assertSee('No personal access tokens yet.');

        $createResponse = $this->actingAs($user)
            ->post(route('tokens.store'), ['name' => 'Cursor MCP']);

        $createResponse->assertRedirect(route('tokens.index'));
        $createResponse->assertSessionHas('new_token');

        $tokenRecord = $user->tokens()->first();
        $this->assertNotNull($tokenRecord);
        $this->assertSame('Cursor MCP', $tokenRecord->name);

        $this->actingAs($user)
            ->get(route('tokens.index'))
            ->assertOk()
            ->assertSee('Cursor MCP')
            ->assertSee('/mcp/hacklog');

        // Cannot revoke another user's token
        $this->actingAs($user)
            ->delete(route('tokens.destroy', $otherToken->id))
            ->assertNotFound();

        // Can revoke own token
        $this->actingAs($user)
            ->delete(route('tokens.destroy', $tokenRecord->id))
            ->assertRedirect(route('tokens.index'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenRecord->id]);
    }

    public function test_search_projects_respects_user_visibility(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $sharedProject = Project::create([
            'name' => 'Portal Alpha',
            'status' => Project::STATUS_ACTIVE,
        ]);
        $privateProject = Project::create([
            'name' => 'Portal Secret',
            'status' => Project::STATUS_ACTIVE,
        ]);

        ProjectShare::create([
            'project_id' => $sharedProject->id,
            'shareable_type' => 'user',
            'shareable_id' => (string) $client->id,
        ]);

        HacklogServer::actingAs($team)
            ->tool(SearchProjectsTool::class, ['query' => 'Portal'])
            ->assertOk()
            ->assertSee('Portal Alpha')
            ->assertSee('Portal Secret');

        HacklogServer::actingAs($client)
            ->tool(SearchProjectsTool::class, ['query' => 'Portal'])
            ->assertOk()
            ->assertSee('Portal Alpha')
            ->assertDontSee('Portal Secret');
    }

    public function test_get_project_returns_details_phases_columns_and_task_counts(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $project = Project::create([
            'name' => 'Website Redesign',
            'description' => 'Full overhaul',
            'status' => Project::STATUS_ACTIVE,
        ]);
        $column = $project->columns()->create(['name' => 'To Do', 'position' => 0]);
        $phase = $project->phases()->create(['name' => 'Discovery', 'status' => 'active']);
        $column->tasks()->create([
            'phase_id' => $phase->id,
            'title' => 'Audit pages',
            'status' => 'active',
            'position' => 0,
        ]);

        HacklogServer::actingAs($team)
            ->tool(GetProjectTool::class, ['project_id' => $project->id])
            ->assertOk()
            ->assertSee('Website Redesign')
            ->assertSee('Discovery')
            ->assertSee('To Do')
            ->assertSee('"total":1');

        HacklogServer::actingAs($client)
            ->tool(GetProjectTool::class, ['project_id' => $project->id])
            ->assertHasErrors();
    }

    public function test_list_tasks_and_get_task_support_filters_and_comments(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $other = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        $project = Project::create(['name' => 'Core App', 'status' => Project::STATUS_ACTIVE]);
        $column = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);

        $overdueTask = $column->tasks()->create([
            'title' => 'Fix billing bug',
            'description' => 'Urgent fix',
            'status' => 'active',
            'priority' => 'high',
            'due_date' => today()->subDays(2),
            'position' => 0,
        ]);
        $overdueTask->users()->attach($team->id);
        $overdueTask->comments()->create([
            'user_id' => $other->id,
            'body' => 'Looking into logs now.',
        ]);

        $unassignedTask = $column->tasks()->create([
            'title' => 'Write docs',
            'status' => 'planned',
            'due_date' => today()->addDay(),
            'position' => 1,
        ]);

        HacklogServer::actingAs($team)
            ->tool(ListTasksTool::class, [
                'project_id' => $project->id,
                'assignee' => 'me',
                'overdue' => true,
            ])
            ->assertOk()
            ->assertSee('Fix billing bug')
            ->assertDontSee('Write docs');

        HacklogServer::actingAs($team)
            ->tool(ListTasksTool::class, [
                'assignee' => 'unassigned',
            ])
            ->assertOk()
            ->assertSee('Write docs')
            ->assertDontSee('Fix billing bug');

        HacklogServer::actingAs($team)
            ->tool(GetTaskTool::class, ['task_id' => $overdueTask->id])
            ->assertOk()
            ->assertSee('Fix billing bug')
            ->assertSee('Looking into logs now.');
    }

    public function test_create_update_claim_and_submit_intake_work_for_team_and_block_clients(): void
    {
        Queue::fake();

        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $project = Project::create(['name' => 'Hacklog MCP', 'status' => Project::STATUS_ACTIVE]);
        $column1 = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $column2 = $project->columns()->create(['name' => 'In Progress', 'position' => 1]);
        $phase = $project->phases()->create(['name' => 'Phase 1', 'status' => 'active']);

        ProjectShare::create([
            'project_id' => $project->id,
            'shareable_type' => 'user',
            'shareable_id' => (string) $client->id,
        ]);

        // Create task as team member (defaults to first column)
        HacklogServer::actingAs($team)
            ->tool(CreateTaskTool::class, [
                'project_id' => $project->id,
                'title' => 'Ship MCP server',
                'priority' => 'high',
                'weight' => 'm',
                'phase_id' => $phase->id,
            ])
            ->assertOk()
            ->assertSee('Ship MCP server')
            ->assertSee('Backlog');

        $task = Task::withoutGlobalScope('ordered')->where('title', 'Ship MCP server')->firstOrFail();
        $this->assertSame($column1->id, $task->column_id);

        // Claim the unassigned task
        HacklogServer::actingAs($team)
            ->tool(ClaimTaskTool::class, ['task_id' => $task->id])
            ->assertOk()
            ->assertSee('"claimed":true');

        $this->assertTrue($task->fresh()->users()->where('users.id', $team->id)->exists());
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'user_id' => $team->id,
            'action' => 'assignees_changed',
        ]);

        // Claiming an already-assigned task returns an error
        HacklogServer::actingAs($team)
            ->tool(ClaimTaskTool::class, ['task_id' => $task->id])
            ->assertHasErrors();

        // Update the task
        HacklogServer::actingAs($team)
            ->tool(UpdateTaskTool::class, [
                'task_id' => $task->id,
                'status' => 'active',
                'column_id' => $column2->id,
                'title' => 'Ship Hacklog MCP server',
            ])
            ->assertOk()
            ->assertSee('Ship Hacklog MCP server')
            ->assertSee('In Progress');

        $this->assertSame('active', $task->fresh()->status);
        $this->assertSame($column2->id, $task->fresh()->column_id);
        $this->assertDatabaseHas('task_activities', [
            'task_id' => $task->id,
            'action' => 'column_changed',
        ]);

        // Submit AI Intake
        HacklogServer::actingAs($team)
            ->tool(SubmitIntakeTool::class, [
                'project_id' => $project->id,
                'input_text' => 'Meeting notes: Please add OAuth docs and test MCP client integration.',
            ])
            ->assertOk()
            ->assertSee('intake_id')
            ->assertSee('review_url');

        $intake = ProjectIntake::where('project_id', $project->id)->first();
        $this->assertNotNull($intake);
        Queue::assertPushed(ProcessProjectIntakeJob::class, fn (ProcessProjectIntakeJob $job) => $job->intakeId === $intake->id);

        // Client is blocked from all 4 write tools even on a shared project
        HacklogServer::actingAs($client)
            ->tool(CreateTaskTool::class, ['project_id' => $project->id, 'title' => 'Nope'])
            ->assertHasErrors();

        HacklogServer::actingAs($client)
            ->tool(UpdateTaskTool::class, ['task_id' => $task->id, 'status' => 'completed'])
            ->assertHasErrors();

        $unassigned = $column1->tasks()->create(['title' => 'Open item', 'status' => 'planned', 'position' => 5]);
        HacklogServer::actingAs($client)
            ->tool(ClaimTaskTool::class, ['task_id' => $unassigned->id])
            ->assertHasErrors();

        HacklogServer::actingAs($client)
            ->tool(SubmitIntakeTool::class, [
                'project_id' => $project->id,
                'input_text' => 'Client trying to submit AI intake text here.',
            ])
            ->assertHasErrors();
    }

    public function test_mcp_task_mutations_dispatch_slack_summary_job_when_webhook_is_configured(): void
    {
        Queue::fake();

        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);

        // 1. CreateTaskTool
        $createProject = Project::create([
            'name' => 'Slack Create Project',
            'status' => Project::STATUS_ACTIVE,
            'slack_webhook_url' => 'https://hooks.slack.com/services/T1/B1/mcp-create',
        ]);
        $createProject->columns()->create(['name' => 'Backlog', 'position' => 0]);

        HacklogServer::actingAs($team)
            ->tool(CreateTaskTool::class, [
                'project_id' => $createProject->id,
                'title' => 'MCP created task',
            ])
            ->assertOk();

        Queue::assertPushed(
            SendProjectSlackTaskSummaryJob::class,
            fn (SendProjectSlackTaskSummaryJob $job): bool => $job->projectId === $createProject->id
        );

        // 2. UpdateTaskTool
        $updateProject = Project::create([
            'name' => 'Slack Update Project',
            'status' => Project::STATUS_ACTIVE,
            'slack_webhook_url' => 'https://hooks.slack.com/services/T1/B1/mcp-update',
        ]);
        $updateColumn = $updateProject->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $updateTask = $updateColumn->tasks()->create([
            'title' => 'Task to update',
            'status' => 'planned',
            'position' => 0,
        ]);

        HacklogServer::actingAs($team)
            ->tool(UpdateTaskTool::class, [
                'task_id' => $updateTask->id,
                'status' => 'active',
            ])
            ->assertOk();

        Queue::assertPushed(
            SendProjectSlackTaskSummaryJob::class,
            fn (SendProjectSlackTaskSummaryJob $job): bool => $job->projectId === $updateProject->id
        );

        // 3. ClaimTaskTool
        $claimProject = Project::create([
            'name' => 'Slack Claim Project',
            'status' => Project::STATUS_ACTIVE,
            'slack_webhook_url' => 'https://hooks.slack.com/services/T1/B1/mcp-claim',
        ]);
        $claimColumn = $claimProject->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $claimTask = $claimColumn->tasks()->create([
            'title' => 'Task to claim',
            'status' => 'planned',
            'position' => 0,
        ]);

        HacklogServer::actingAs($team)
            ->tool(ClaimTaskTool::class, [
                'task_id' => $claimTask->id,
            ])
            ->assertOk();

        Queue::assertPushed(
            SendProjectSlackTaskSummaryJob::class,
            fn (SendProjectSlackTaskSummaryJob $job): bool => $job->projectId === $claimProject->id
        );
    }

    public function test_team_user_can_add_task_comment_and_client_is_blocked(): void
    {
        $team = User::factory()->create(['role' => User::ROLE_TEAM, 'active' => true]);
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'active' => true]);

        $project = Project::create([
            'name' => 'Commentable Project',
            'status' => Project::STATUS_ACTIVE,
        ]);
        ProjectShare::create([
            'project_id' => $project->id,
            'shareable_type' => 'user',
            'shareable_id' => $client->id,
        ]);
        $column = $project->columns()->create(['name' => 'Backlog', 'position' => 0]);
        $task = $column->tasks()->create([
            'title' => 'Task needing feedback',
            'status' => 'active',
            'position' => 0,
        ]);

        // Team user can add a comment
        HacklogServer::actingAs($team)
            ->tool(AddTaskCommentTool::class, [
                'task_id' => $task->id,
                'body' => '  Checked logs, deploying fix next.  ',
            ])
            ->assertOk()
            ->assertSee('Checked logs, deploying fix next.');

        $this->assertDatabaseHas('task_comments', [
            'task_id' => $task->id,
            'user_id' => $team->id,
            'body' => 'Checked logs, deploying fix next.',
        ]);

        // Empty body is rejected
        HacklogServer::actingAs($team)
            ->tool(AddTaskCommentTool::class, [
                'task_id' => $task->id,
                'body' => '   ',
            ])
            ->assertHasErrors();

        // Over 1000 chars is rejected
        HacklogServer::actingAs($team)
            ->tool(AddTaskCommentTool::class, [
                'task_id' => $task->id,
                'body' => str_repeat('a', 1001),
            ])
            ->assertHasErrors();

        // Client account is read-only and blocked
        HacklogServer::actingAs($client)
            ->tool(AddTaskCommentTool::class, [
                'task_id' => $task->id,
                'body' => 'Client trying to comment',
            ])
            ->assertHasErrors();

        $this->assertDatabaseMissing('task_comments', [
            'task_id' => $task->id,
            'user_id' => $client->id,
        ]);
    }
}
