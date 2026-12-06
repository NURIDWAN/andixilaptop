<?php

use App\Http\Controllers\Mcp\RegisterArticleClientController;
use App\Http\Middleware\AuthorizeArticleMcp;
use App\Mcp\ArticleMcpRegistrar;
use App\Mcp\Servers\AppServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

app(ArticleMcpRegistrar::class)->oauthRoutes(registration: false);
Route::post('/oauth/register', RegisterArticleClientController::class)
    ->name('mcp.oauth.register');
Mcp::web('/mcp/app', AppServer::class)
    ->middleware(['auth:api', AuthorizeArticleMcp::class, 'throttle:mcp']);
