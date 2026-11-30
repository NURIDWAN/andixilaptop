<?php

declare(strict_types=1);

use App\Enums\PostStatus;
use App\Enums\UserRole;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require_once dirname(__DIR__).'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

const SERVER_NAME = 'andixi-articles';
const SERVER_VERSION = '1.1.0';

function writesEnabled(): bool
{
    return filter_var(getenv('MCP_ARTICLES_WRITE_ENABLED') ?: 'false', FILTER_VALIDATE_BOOL);
}

function authorizeWrite(): User
{
    if (! writesEnabled()) {
        throw new RuntimeException('Write operations are disabled. Set MCP_ARTICLES_WRITE_ENABLED=true only in a protected MCP client configuration.');
    }

    $actorId = (int) (getenv('MCP_ARTICLES_ACTOR_ID') ?: 0);
    if ($actorId < 1) {
        throw new RuntimeException('Write operations require MCP_ARTICLES_ACTOR_ID for an existing Laravel staff user.');
    }

    $actor = User::query()->find($actorId);
    if (! $actor || ! $actor->hasAnyRole(array_map(static fn (UserRole $role): string => $role->value, [UserRole::Owner, UserRole::Admin, UserRole::ContentStaff]))) {
        throw new RuntimeException('The configured MCP actor is not an authorized content staff, admin, or owner user.');
    }

    Auth::login($actor);

    return $actor;
}

function jsonRpcResult(?int $id, mixed $result): void
{
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'result' => $result,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
}

function jsonRpcError(?int $id, int $code, string $message): void
{
    echo json_encode([
        'jsonrpc' => '2.0',
        'id' => $id,
        'error' => [
            'code' => $code,
            'message' => $message,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
}

function textResult(mixed $value, bool $isError = false): array
{
    $result = [
        'content' => [[
            'type' => 'text',
            'text' => is_string($value)
                ? $value
                : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]],
    ];

    if ($isError) {
        $result['isError'] = true;
    }

    return $result;
}

function toolDefinitions(): array
{
    return [
        [
            'name' => 'list_articles',
            'description' => 'Lists blog articles with optional search and status filters. Returns compact public editorial metadata, pagination, and no article body unless requested separately.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'search' => ['type' => 'string', 'description' => 'Optional title, slug, or excerpt search text.'],
                    'status' => ['type' => 'string', 'enum' => array_map(fn (PostStatus $status) => $status->value, PostStatus::cases()), 'description' => 'Optional publication status filter.'],
                    'page' => ['type' => 'integer', 'minimum' => 1, 'default' => 1, 'description' => 'Page number, starting at 1.'],
                    'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20, 'description' => 'Number of records to return.'],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'get_article',
            'description' => 'Gets one article by numeric ID or slug, including its body, SEO fields, author, categories, tags, related products, and publication metadata.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Article database ID. Provide this or slug.'],
                    'slug' => ['type' => 'string', 'minLength' => 1, 'description' => 'Article slug. Provide this or id.'],
                ],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'create_article',
            'description' => 'Creates a draft or scheduled blog article. Required fields are title and content. Slug is generated when omitted. This does not upload images.',
            'inputSchema' => articleWriteSchema(['title', 'content']),
        ],
        [
            'name' => 'update_article',
            'description' => 'Updates an existing article by ID. Only supplied fields change. Use publish_at or status scheduled for future publication. This does not upload images.',
            'inputSchema' => (function (): array {
                $schema = articleWriteSchema([]);
                $schema['properties']['id'] = ['type' => 'integer', 'minimum' => 1, 'description' => 'Article database ID to update.'];
                $schema['required'] = ['id'];

                return $schema;
            })(),
        ],
        [
            'name' => 'publish_article',
            'description' => 'Publishes an existing article immediately by ID. It sets published status and publication time unless a time is supplied.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Article database ID.'],
                    'published_at' => ['type' => 'string', 'format' => 'date-time', 'description' => 'Optional ISO-8601 publication time; defaults to now.'],
                ],
                'required' => ['id'],
                'additionalProperties' => false,
            ],
        ],
        [
            'name' => 'delete_article',
            'description' => 'Soft-deletes an article by ID. Requires confirm=true. This is reversible through the Laravel admin restore action; permanent deletion is not exposed by this MCP.',
            'inputSchema' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Article database ID.'],
                    'confirm' => ['type' => 'boolean', 'description' => 'Must be true to confirm the soft delete.'],
                ],
                'required' => ['id', 'confirm'],
                'additionalProperties' => false,
            ],
        ],
    ];
}

function articleWriteSchema(array $required): array
{
    return [
        'type' => 'object',
        'properties' => [
            'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255, 'description' => 'Article title.'],
            'slug' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255, 'description' => 'Unique URL slug; generated from title when omitted on create.'],
            'excerpt' => ['type' => ['string', 'null'], 'maxLength' => 10000, 'description' => 'Optional summary; the model generates one from content when empty.'],
            'content' => ['type' => 'string', 'minLength' => 1, 'description' => 'Article body. HTML/rich text supported as used by the Filament RichEditor.'],
            'status' => ['type' => 'string', 'enum' => array_map(fn (PostStatus $status) => $status->value, PostStatus::cases()), 'description' => 'Publication status.'],
            'published_at' => ['type' => ['string', 'null'], 'format' => 'date-time', 'description' => 'ISO-8601 publication time.'],
            'is_sticky' => ['type' => 'boolean', 'description' => 'Whether the article is featured on the homepage.'],
            'seo_title' => ['type' => ['string', 'null'], 'maxLength' => 255, 'description' => 'Optional SEO title.'],
            'seo_description' => ['type' => ['string', 'null'], 'maxLength' => 500, 'description' => 'Optional SEO description.'],
            'canonical_url' => ['type' => ['string', 'null'], 'format' => 'uri', 'description' => 'Optional canonical URL.'],
            'noindex' => ['type' => 'boolean', 'description' => 'Prevent search engine indexing.'],
            'allow_comments' => ['type' => 'boolean', 'description' => 'Allow public comments.'],
            'category_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'description' => 'Optional post category IDs to sync.'],
            'tag_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'description' => 'Optional post tag IDs to sync.'],
            'product_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1], 'description' => 'Optional related product IDs to sync.'],
        ],
        'required' => $required,
        'additionalProperties' => false,
    ];
}

function validateArguments(array $args, array $required): ?string
{
    foreach ($required as $key) {
        if (! array_key_exists($key, $args)) {
            return "Missing required argument: {$key}";
        }
    }

    return null;
}

function findArticle(array $args): Post
{
    if (isset($args['id'])) {
        return Post::query()->withTrashed()->findOrFail((int) $args['id']);
    }

    if (isset($args['slug']) && trim((string) $args['slug']) !== '') {
        return Post::query()->withTrashed()->where('slug', trim((string) $args['slug']))->firstOrFail();
    }

    throw new InvalidArgumentException('Provide either id or slug.');
}

function articlePayload(Post $post, bool $full = false): array
{
    $post->loadMissing(['author:id,name', 'categories:id,name,slug', 'tags:id,name,slug', 'products:id,name,slug']);

    $payload = [
        'id' => $post->id,
        'title' => $post->title,
        'slug' => $post->slug,
        'excerpt' => $post->excerpt,
        'status' => $post->status->value,
        'status_label' => $post->status->getLabel(),
        'is_sticky' => $post->is_sticky,
        'published_at' => $post->published_at?->toIso8601String(),
        'reading_time_minutes' => $post->reading_time_minutes,
        'seo_title' => $post->seo_title,
        'seo_description' => $post->seo_description,
        'canonical_url' => $post->canonical_url,
        'noindex' => $post->noindex,
        'allow_comments' => $post->allow_comments,
        'deleted_at' => $post->deleted_at?->toIso8601String(),
        'author' => $post->author ? ['id' => $post->author->id, 'name' => $post->author->name] : null,
        'categories' => $post->categories->map(fn (PostCategory $category) => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug])->values()->all(),
        'tags' => $post->tags->map(fn (PostTag $tag) => ['id' => $tag->id, 'name' => $tag->name, 'slug' => $tag->slug])->values()->all(),
        'products' => $post->products->map(fn ($product) => ['id' => $product->id, 'name' => $product->name, 'slug' => $product->slug])->values()->all(),
    ];

    if ($full) {
        $payload['content'] = $post->content;
    }

    return $payload;
}

function writeArticle(array $args, ?Post $post = null): Post
{
    $allowed = [
        'title', 'slug', 'excerpt', 'content', 'status', 'published_at', 'is_sticky',
        'seo_title', 'seo_description', 'canonical_url', 'noindex', 'allow_comments',
    ];
    $data = array_intersect_key($args, array_flip($allowed));

    if ($post === null) {
        $data['author_id'] = Auth::id() ?: (int) (getenv('MCP_ARTICLES_ACTOR_ID') ?: 0);
        if ($data['author_id'] < 1) {
            throw new RuntimeException('No author_id available. Set MCP_ARTICLES_AUTHOR_ID or run this process with an authenticated Laravel user.');
        }
        $data['slug'] ??= Str::slug((string) ($data['title'] ?? ''));
    }

    if (isset($data['slug'])) {
        $query = Post::query()->withTrashed()->where('slug', $data['slug']);
        if ($post) {
            $query->where('id', '!=', $post->getKey());
        }
        if ($query->exists()) {
            throw new InvalidArgumentException("Slug '{$data['slug']}' is already in use.");
        }
    }

    if (($data['status'] ?? null) === PostStatus::Published->value && empty($data['published_at'])) {
        $data['published_at'] = now();
    }

    if ($post) {
        $post->fill($data);
        $post->save();
    } else {
        $post = Post::create($data);
    }

    foreach ([
        'category_ids' => 'categories',
        'tag_ids' => 'tags',
        'product_ids' => 'products',
    ] as $input => $relation) {
        if (array_key_exists($input, $args)) {
            $post->{$relation}()->sync(array_values(array_unique(array_map('intval', $args[$input]))));
        }
    }

    return $post->fresh();
}

function callTool(string $name, array $args): array
{
    return match ($name) {
        'list_articles' => listArticles($args),
        'get_article' => getArticle($args),
        'create_article' => createArticle($args),
        'update_article' => updateArticle($args),
        'publish_article' => publishArticle($args),
        'delete_article' => deleteArticle($args),
        default => textResult("Unknown tool '{$name}'.", true),
    };
}

function listArticles(array $args): array
{
    $query = Post::query()->with(['author:id,name'])->latest();
    if (filled($args['search'] ?? null)) {
        $search = trim((string) $args['search']);
        $query->where(fn ($builder) => $builder->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%")->orWhere('excerpt', 'like', "%{$search}%"));
    }
    if (filled($args['status'] ?? null)) {
        $query->where('status', $args['status']);
    }
    $page = max(1, (int) ($args['page'] ?? 1));
    $perPage = min(50, max(1, (int) ($args['per_page'] ?? 20)));
    $paginator = $query->paginate($perPage, ['*'], 'page', $page);

    return textResult([
        'data' => $paginator->getCollection()->map(fn (Post $post) => articlePayload($post))->values()->all(),
        'pagination' => [
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ],
    ]);
}

function getArticle(array $args): array
{
    return textResult(articlePayload(findArticle($args), true));
}

function createArticle(array $args): array
{
    authorizeWrite();
    $error = validateArguments($args, ['title', 'content']);
    if ($error) {
        return textResult($error, true);
    }

    return textResult(['created' => true, 'article' => articlePayload(writeArticle($args), true)]);
}

function updateArticle(array $args): array
{
    authorizeWrite();
    $error = validateArguments($args, ['id']);
    if ($error) {
        return textResult($error, true);
    }

    return textResult(['updated' => true, 'article' => articlePayload(writeArticle($args, findArticle(['id' => $args['id']])), true)]);
}

function publishArticle(array $args): array
{
    authorizeWrite();
    $error = validateArguments($args, ['id']);
    if ($error) {
        return textResult($error, true);
    }
    $post = findArticle(['id' => $args['id']]);
    $post->status = PostStatus::Published;
    $post->published_at = $args['published_at'] ?? now();
    $post->save();

    return textResult(['published' => true, 'article' => articlePayload($post->fresh(), true)]);
}

function deleteArticle(array $args): array
{
    authorizeWrite();
    $error = validateArguments($args, ['id', 'confirm']);
    if ($error) {
        return textResult($error, true);
    }
    if ($args['confirm'] !== true) {
        return textResult('Deletion was not performed: confirm must be true.', true);
    }
    $post = findArticle(['id' => $args['id']]);
    if ($post->trashed()) {
        return textResult('Article is already soft-deleted.', true);
    }
    $post->delete();

    return textResult(['deleted' => true, 'id' => $post->id]);
}

while (($line = fgets(STDIN)) !== false) {
    $request = json_decode(trim($line), true);
    if (! is_array($request)) {
        jsonRpcError(null, -32700, 'Invalid JSON.');

        continue;
    }

    $id = isset($request['id']) && is_int($request['id']) ? $request['id'] : null;
    $method = $request['method'] ?? null;
    $params = is_array($request['params'] ?? null) ? $request['params'] : [];

    try {
        if ($method === 'initialize') {
            jsonRpcResult($id, [
                'protocolVersion' => $params['protocolVersion'] ?? '2025-03-26',
                'capabilities' => ['tools' => ['listChanged' => false]],
                'serverInfo' => ['name' => SERVER_NAME, 'version' => SERVER_VERSION],
            ]);

            continue;
        }
        if ($method === 'notifications/initialized') {
            continue;
        }
        if ($method === 'ping') {
            jsonRpcResult($id, []);

            continue;
        }
        if ($method === 'tools/list') {
            jsonRpcResult($id, ['tools' => toolDefinitions()]);

            continue;
        }
        if ($method === 'tools/call') {
            $name = (string) ($params['name'] ?? '');
            $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
            jsonRpcResult($id, callTool($name, $arguments));

            continue;
        }
        jsonRpcError($id, -32601, "Method '{$method}' not found.");
    } catch (ModelNotFoundException) {
        jsonRpcResult($id, textResult('Article not found.', true));
    } catch (InvalidArgumentException|RuntimeException $exception) {
        jsonRpcResult($id, textResult($exception->getMessage(), true));
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        jsonRpcResult($id, textResult('Internal MCP error. Check the Laravel log for details.', true));
    }
}
