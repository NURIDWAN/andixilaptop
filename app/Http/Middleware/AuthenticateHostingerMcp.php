<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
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

        $actor = $actorId ? User::query()->find((int) $actorId) : null;
        if (! $actor) {
            return response()->json(['message' => 'MCP actor is not configured.'], 503);
        }

        Auth::guard('api')->setUser($actor);

        return $next($request);
    }
}
