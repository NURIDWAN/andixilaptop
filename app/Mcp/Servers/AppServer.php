<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetArticle;
use App\Mcp\Tools\ListArticles;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Andixi Laptop Articles')]
#[Version('1.0.0')]
#[Instructions('Use these read-only tools to inspect Andixi Laptop blog articles. Never claim an article was changed; this server does not expose write operations.')]
class AppServer extends Server
{
    protected array $tools = [
        ListArticles::class,
        GetArticle::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
