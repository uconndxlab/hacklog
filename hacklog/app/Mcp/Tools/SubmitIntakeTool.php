<?php

namespace App\Mcp\Tools;

use App\Jobs\ProcessProjectIntakeJob;
use App\Models\Project;
use App\Models\ProjectIntake;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('submit_intake')]
#[Title('Submit AI Intake')]
#[Description('Submit raw text (meeting notes, emails, Slack threads, requests) into a project\'s AI Intake pipeline (team and admin users only) to generate task proposals for review.')]
class SubmitIntakeTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Response::error('Authentication required.');
        }

        if ($user->isClient()) {
            return Response::error('Client accounts have read-only access and cannot submit AI intake.');
        }

        $projectId = (int) $request->get('project_id');
        if ($projectId <= 0) {
            return Response::error('A valid project_id is required.');
        }

        $project = Project::visibleTo($user)->find($projectId);
        if (! $project) {
            return Response::error("Project #{$projectId} was not found or is not accessible.");
        }

        $inputText = trim((string) $request->get('input_text', ''));
        $length = mb_strlen($inputText);
        if ($length < 10) {
            return Response::error('input_text must be at least 10 characters.');
        }
        if ($length > 5000) {
            return Response::error('input_text must not exceed 5000 characters.');
        }

        $intake = ProjectIntake::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'source_type' => ProjectIntake::SOURCE_TYPE_MANUAL,
            'source_content' => $inputText,
            'status' => ProjectIntake::STATUS_QUEUED,
            'correlation_id' => (string) Str::uuid(),
        ]);

        ProcessProjectIntakeJob::dispatch($intake->id);

        return Response::json([
            'intake_id' => $intake->id,
            'project_id' => $project->id,
            'project_name' => $project->name,
            'status' => $intake->status,
            'review_url' => route('projects.intake.show', [$project, $intake]),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()
                ->description('The ID of the project to submit intake text to.')
                ->required(),
            'input_text' => $schema->string()
                ->description('Raw text (10 to 5000 characters) to parse into proposed tasks.')
                ->required(),
        ];
    }
}
