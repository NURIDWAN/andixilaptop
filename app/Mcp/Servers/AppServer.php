<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\BulkUpdateArticles;
use App\Mcp\Tools\ChangeArticleStatus;
use App\Mcp\Tools\CompareArticleRevisions;
use App\Mcp\Tools\CreateArticle;
use App\Mcp\Tools\DeleteArticleTaxonomy;
use App\Mcp\Tools\GetArticle;
use App\Mcp\Tools\ListArticleCategories;
use App\Mcp\Tools\ListArticleMedia;
use App\Mcp\Tools\ListArticleRevisions;
use App\Mcp\Tools\ListArticles;
use App\Mcp\Tools\ListArticlesMissingImages;
use App\Mcp\Tools\ListArticleTags;
use App\Mcp\Tools\PreviewArticle;
use App\Mcp\Tools\PreviewArticleImage;
use App\Mcp\Tools\PublishArticle;
use App\Mcp\Tools\RemoveArticleFeaturedImage;
use App\Mcp\Tools\RestoreArticle;
use App\Mcp\Tools\RestoreArticleRevision;
use App\Mcp\Tools\SaveArticleTaxonomy;
use App\Mcp\Tools\ScheduleArticle;
use App\Mcp\Tools\SetArticleFeaturedImage;
use App\Mcp\Tools\TrashArticle;
use App\Mcp\Tools\UpdateArticle;
use App\Mcp\Tools\UpdateArticleMedia;
use App\Mcp\Tools\UploadArticleImage;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Andixi Laptop Articles')]
#[Version('1.1.0')]
#[Instructions('Use read tools to inspect articles before editing. Editorial operations require mcp:editorial consent and the current staff role. Create saves a draft. Publication, scheduling, visibility changes, trash and restoration require explicit confirmation. publish_article returns published status immediately. schedule_article returns scheduled status until the scheduler runs. Use the returned status when reporting results.') ]
class AppServer extends Server
{
    protected array $tools = [
        ListArticles::class,
        ListArticleCategories::class,
        ListArticleTags::class,
        GetArticle::class,
        ListArticlesMissingImages::class,
        PreviewArticleImage::class,
        CreateArticle::class,
        UpdateArticle::class,
        SetArticleFeaturedImage::class,
        UploadArticleImage::class,
        RemoveArticleFeaturedImage::class,
        ScheduleArticle::class,
        PublishArticle::class,
        ChangeArticleStatus::class,
        TrashArticle::class,
        RestoreArticle::class,
        BulkUpdateArticles::class,
        ListArticleRevisions::class,
        CompareArticleRevisions::class,
        RestoreArticleRevision::class,
        PreviewArticle::class,
        ListArticleMedia::class,
        UpdateArticleMedia::class,
        SaveArticleTaxonomy::class,
        DeleteArticleTaxonomy::class,

    ];

    protected array $resources = [];

    protected array $prompts = [];
}
