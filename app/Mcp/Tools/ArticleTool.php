<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleAccess;
use App\Services\Article\ArticleEditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

abstract class ArticleTool extends Tool
{
    public function handle(Request $request): Response
    {
        try {
            $user = app(ArticleAccess::class)->remoteUser();
            $data = $request->validate($this->rules());

            return Response::json($this->execute($user, $data, app(ArticleEditor::class)));
        } catch (ValidationException $exception) {
            return $this->error('INVALID_ARGUMENT', 'Periksa kembali isian.', ['errors' => $exception->errors()]);
        } catch (AuthorizationException $exception) {
            return $this->error('FORBIDDEN', 'Akun tidak memiliki permission untuk operasi ini.', [], $exception);
        } catch (HttpExceptionInterface $exception) {
            $scopeRequired = str_contains(mb_strtolower($exception->getMessage()), 'scope');
            $unauthenticated = $exception->getStatusCode() === 401;

            return $this->error(
                $unauthenticated ? 'UNAUTHENTICATED' : ($scopeRequired ? 'INSUFFICIENT_SCOPE' : 'FORBIDDEN'),
                $unauthenticated ? 'Valid MCP access token is required.' : ($scopeRequired ? 'Editorial scope is required.' : 'Akses editorial tidak diizinkan.'),
                $scopeRequired ? ['required_scope' => 'mcp:editorial'] : [],
                $exception,
            );
        } catch (ModelNotFoundException $exception) {
            return $this->error('NOT_FOUND', 'Artikel atau data terkait tidak ditemukan.', [], $exception);
        } catch (Throwable $exception) {
            return $this->error('INTERNAL_ERROR', 'Operasi artikel gagal. Silakan coba kembali.', [], $exception);
        }
    }

    /** @param array<string, mixed> $details */
    protected function error(string $code, string $message, array $details = [], ?Throwable $exception = null): Response
    {
        return self::failure($code, $message, $details, $exception);
    }

    /** @param array<string, mixed> $details */
    public static function failure(string $code, string $message, array $details = [], ?Throwable $exception = null): Response
    {
        $requestId = app(HttpRequest::class)->header('X-Request-ID') ?: (string) Str::uuid();

        logger()->warning('MCP article tool failure', [
            'request_id' => $requestId,
            'error_code' => $code,
            'exception' => $exception !== null ? $exception::class : null,
        ]);

        if ($exception !== null) {
            report($exception);
        }

        return Response::error((string) json_encode([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                ...$details,
                'request_id' => $requestId,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    abstract protected function rules(): array;

    abstract protected function execute(User $user, array $data, ArticleEditor $editor): array;
}
