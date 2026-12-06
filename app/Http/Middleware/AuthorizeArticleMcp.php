<?php

namespace App\Http\Middleware;

use App\Models\Post;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeArticleMcp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api');
        abort_unless($user instanceof User && Gate::forUser($user)->allows('viewAny', Post::class), 403);

        abort_unless($user->tokenCan('mcp:use') || $user->tokenCan('mcp:editorial'), 403);

        if ($request->input('method') === 'tools/call') {
            $publicTools = ['list_articles', 'get_article', 'list_article_categories', 'list_article_tags'];
            if (! in_array(str_replace('-', '_', (string) $request->input('params.name')), $publicTools, true)) {
                abort_unless($user->tokenCan('mcp:editorial'), 403, 'Hubungkan ulang akun dengan izin editorial.');
            }
        }

        return $next($request);
    }
}
