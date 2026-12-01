<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\AppResource;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Uri;

#[Uri('ui://widget/article-image-upload.html')]
#[Description('A file picker for uploading an article featured image.')]
class ArticleImageUploadApp extends AppResource
{
    public function handle(Request $request): Response
    {
        return Response::view('mcp.article-image-upload', [
            'title' => $this->title(),
        ]);
    }
}
