<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeArticleMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api');
        if (! $user instanceof User) {
            return $this->error('UNAUTHENTICATED', 'Valid MCP access token is required.', 401);
        }

        if (! $user->is_active) {
            return $this->error('FORBIDDEN', 'Akun tidak aktif.', 403);
        }

        if (! $user->tokenCan('mcp:use') && ! $user->tokenCan('mcp:editorial')) {
            return $this->error('INSUFFICIENT_SCOPE', 'MCP read scope is required.', 403, 'mcp:use');
        }

        return $next($request);
    }

    private function error(string $code, string $message, int $status, ?string $requiredScope = null): JsonResponse
    {
        $requestId = request()->header('X-Request-ID') ?: (string) Str::uuid();
        $payload = ['jsonrpc' => '2.0', 'id' => request()->input('id'), 'error' => [
            'code' => $code, 'message' => $message, 'request_id' => $requestId,
        ]];
        if ($requiredScope !== null) {
            $payload['error']['required_scope'] = $requiredScope;
        }

        $response = response()->json($payload, $status);
        if ($code === 'INSUFFICIENT_SCOPE') {
            $response->headers->set('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="'.$requiredScope.'"');
        }

        return $response;
    }
}
