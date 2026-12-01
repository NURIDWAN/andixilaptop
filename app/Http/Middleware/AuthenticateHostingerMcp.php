<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateHostingerMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) config('services.mcp.hostinger_token');
        $providedToken = (string) $request->bearerToken();
        $actorId = config('services.mcp.hostinger_actor_id');

        if ($configuredToken === '' || $providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return response()->json(['message' => 'Unauthenticated.'], 401, [
                'WWW-Authenticate' => 'Bearer realm="mcp"',
            ]);
        }

        if (! $actorId || ! Auth::guard('api')->onceUsingId((int) $actorId)) {
            return response()->json(['message' => 'MCP actor is not configured.'], 503);
        }

        return $next($request);
    }
}
