<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Article\ArticleAccess;
use App\Services\Article\ArticleEditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
            return Response::error(json_encode(['message' => 'Periksa kembali isian.', 'errors' => $exception->errors()], JSON_UNESCAPED_UNICODE));
        } catch (AuthorizationException|HttpExceptionInterface) {
            return Response::error('Akses editorial tidak diizinkan. Periksa peran dan izin koneksi akun.');
        } catch (ModelNotFoundException) {
            return Response::error('Artikel atau data terkait tidak ditemukan.');
        } catch (Throwable) {
            return Response::error('Operasi artikel gagal. Silakan coba kembali.');
        }
    }

    abstract protected function rules(): array;

    abstract protected function execute(User $user, array $data, ArticleEditor $editor): array;
}
