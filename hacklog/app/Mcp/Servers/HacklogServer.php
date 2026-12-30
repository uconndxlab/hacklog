<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddTaskCommentTool;
use App\Mcp\Tools\ClaimTaskTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\GetTaskTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\SearchProjectsTool;
use App\Mcp\Tools\SubmitIntakeTool;
use App\Mcp\Tools\UpdateTaskTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Hacklog')]
#[Version('1.0.0')]
#[Instructions('Hacklog project and task management MCP server. All queries and actions are scoped to the authenticated user\'s role and project visibility. Client accounts have read-only access.')]
class HacklogServer extends Server
{
    protected array $tools = [
        SearchProjectsTool::class,
        GetProjectTool::class,
        ListTasksTool::class,
        GetTaskTool::class,
        CreateTaskTool::class,
        UpdateTaskTool::class,
        ClaimTaskTool::class,
        AddTaskCommentTool::class,
        SubmitIntakeTool::class,
    ];
}
