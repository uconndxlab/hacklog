<?php

use App\Mcp\Servers\HacklogServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/hacklog', HacklogServer::class)
    ->middleware(['auth:sanctum']);
