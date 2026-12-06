<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Post extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, Searchable, SoftDeletes;

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'is_sticky',
        'published_at',
        'reading_time_minutes',
        'seo_title',
        'seo_description',
        'canonical_url',
        'noindex',
        'allow_comments',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'is_sticky' => 'boolean',
            'published_at' => 'datetime',
            'reading_time_minutes' => 'integer',
            'noindex' => 'boolean',
            'allow_comments' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $post): void {
            $wordCount = str_word_count(strip_tags((string) $post->content));
            $post->reading_time_minutes = max(1, (int) ceil($wordCount / 200));

            if (blank($post->excerpt) && filled($post->content)) {
                $post->excerpt = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->content)) ?? ''), 160);
            }
        });

        static::updating(function (self $post): void {
            if ($post->isDirty('slug') && filled($post->getOriginal('slug'))) {
                Redirect::query()->where('source_path', '/blog/'.$post->slug)->update(['is_active' => false]);
                Redirect::query()->where('target_path', '/blog/'.$post->getOriginal('slug'))
                    ->where('is_active', true)->update(['target_path' => '/blog/'.$post->slug]);
                Redirect::query()->updateOrCreate(
                    ['source_path' => '/blog/'.$post->getOriginal('slug')],
                    [
                        'target_path' => '/blog/'.$post->slug,
                        'status_code' => 301,
                        'is_active' => true,
                    ],
                );
            }

            if ($post->isDirty(['title', 'excerpt', 'content'])) {
                $post->revisions()->create([
                    'editor_id' => Auth::guard('api')->id() ?? Auth::id(),
                    'title' => (string) $post->getOriginal('title'),
                    'excerpt' => $post->getOriginal('excerpt'),
                    'content' => (string) $post->getOriginal('content'),
                ]);
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status', 'published_at'])
            ->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('open_graph')->singleFile();
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'content' => strip_tags((string) $this->content),
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PostCategory::class, 'post_post_category');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(PostTag::class, 'post_post_tag');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'post_products')
            ->withPivot('sort_order')
            ->orderBy('post_products.sort_order');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class)->latest('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class);
    }
}
