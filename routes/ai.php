<?php

use App\Http\Middleware\AuthenticateHostingerMcp;
use App\Mcp\Servers\AppServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();
Mcp::web('/mcp/app', AppServer::class)
    ->middleware(['auth:api', 'throttle:mcp']);

Mcp::web('/mcp/hostinger', AppServer::class)
    ->middleware([AuthenticateHostingerMcp::class, 'throttle:mcp']);
