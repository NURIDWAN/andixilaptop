<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateArticle;
use App\Mcp\Tools\GetArticle;
use App\Mcp\Tools\ListArticles;
use App\Mcp\Tools\ListArticlesMissingImages;
use App\Mcp\Tools\UpdateArticle;
use App\Mcp\Tools\UploadArticleImage;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Andixi Laptop Articles')]
#[Version('1.0.0')]
#[Instructions('Use read tools to inspect articles and write tools to create or update content. Create always saves a draft. Update cannot publish or schedule; publication remains an admin action. Never claim an article was published.') ]
class AppServer extends Server
{
    protected array $tools = [
        ListArticles::class,
        GetArticle::class,
        ListArticlesMissingImages::class,
        CreateArticle::class,
        UpdateArticle::class,
        UploadArticleImage::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
