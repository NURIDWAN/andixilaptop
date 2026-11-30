<?php

use App\Mcp\Servers\AppServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();
Mcp::web('/mcp/app', AppServer::class)
    ->middleware(['auth:api', 'throttle:mcp']);
