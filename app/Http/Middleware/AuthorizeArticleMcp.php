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
    /** @var array<int, string> */
    private const PUBLIC_READ_TOOLS = [
        'list_articles',
        'get_article',
        'list_article_categories',
        'list_article_tags',
    ];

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

        if ($this->requiresEditorialScope($request) && ! $user->tokenCan('mcp:editorial')) {
            return $this->error('INSUFFICIENT_SCOPE', 'Editorial scope is required.', 403, 'mcp:editorial');
        }

        return $next($request);
    }

    private function requiresEditorialScope(Request $request): bool
    {
        if ($request->input('method') !== 'tools/call') {
            return false;
        }

        $toolName = $request->input('params.name');

        return is_string($toolName) && ! in_array($toolName, self::PUBLIC_READ_TOOLS, true);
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
