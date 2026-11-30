<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mcp;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Process\Process;

final class ArticlesMcpController
{
    public function __invoke(Request $request): JsonResponse
    {
        $configuredToken = $this->configuredToken();
        $providedToken = (string) $request->bearerToken();

        if ($configuredToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $this->requestId($request),
                'error' => ['code' => -32001, 'message' => 'Unauthorized.'],
            ], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        if (! $request->isJson()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => ['code' => -32600, 'message' => 'Content-Type must be application/json.'],
            ], 415);
        }

        $payload = $request->json()->all();
        if (! is_array($payload) || ! isset($payload['method'])) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $this->requestId($request),
                'error' => ['code' => -32600, 'message' => 'Invalid JSON-RPC request.'],
            ], 400);
        }

        $command = [
            PHP_BINARY,
            base_path('mcp/articles-server.php'),
        ];
        $process = new Process($command, base_path(), [
            'MCP_ARTICLES_WRITE_ENABLED' => Setting::getValue('mcp_articles_write_enabled', false) ? 'true' : 'false',
            'MCP_ARTICLES_ACTOR_ID' => (string) Setting::getValue('mcp_articles_actor_id', config('services.mcp.articles_actor_id', '')),
        ]);
        $process->setInput(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL);
        $process->setTimeout(20);
        $process->run();

        if (! $process->isSuccessful()) {
            report(new \RuntimeException('Articles MCP subprocess failed: '.trim($process->getErrorOutput())));

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $this->requestId($request),
                'error' => ['code' => -32603, 'message' => 'MCP server unavailable.'],
            ], 503);
        }

        $response = json_decode(trim($process->getOutput()), true);
        if (! is_array($response)) {
            report(new \RuntimeException('Articles MCP returned invalid JSON.'));

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $this->requestId($request),
                'error' => ['code' => -32603, 'message' => 'Invalid MCP server response.'],
            ], 502);
        }

        return response()->json($response);
    }

    private function configuredToken(): string
    {
        $storedToken = Setting::getValue('mcp_articles_http_token');
        if (filled($storedToken)) {
            try {
                return Crypt::decryptString((string) $storedToken);
            } catch (\Throwable) {
                report(new \RuntimeException('The stored MCP token could not be decrypted.'));
            }
        }

        return (string) config('services.mcp.articles_token', '');
    }

    private function requestId(Request $request): int|string|null
    {
        $id = $request->json('id');

        return is_int($id) || is_string($id) ? $id : null;
    }
}
