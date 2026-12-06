<?php

namespace App\Http\Resources\Storefront;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Post */
class StorefrontPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $featuredImage = $this->getFirstMediaUrl('featured_image') ?: null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'is_sticky' => $this->is_sticky,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'published_at_formatted' => $this->published_at?->translatedFormat('d M Y'),
            'reading_time_minutes' => $this->reading_time_minutes,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'canonical_url' => $this->canonical_url,
            'noindex' => $this->noindex,
            'featured_image' => $featuredImage,
            'open_graph_image' => $this->getFirstMediaUrl('open_graph') ?: $featuredImage,
            'featured_image_alt' => $this->getFirstMedia('featured_image')?->getCustomProperty('alt_text') ?: $this->title,
            'author' => $this->relationLoaded('author') && $this->author ? [
                'name' => $this->author->name,
                'avatar_url' => $this->author->avatar_url,
            ] : null,
            'categories' => $this->relationLoaded('categories')
                ? $this->categories->map(static fn ($c): array => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                ])->all()
                : [],
            'tags' => $this->relationLoaded('tags')
                ? $this->tags->map(static fn ($t): array => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                ])->all()
                : [],
            'products' => $this->relationLoaded('products')
                ? StorefrontProductResource::collection($this->products)->resolve($request)
                : [],
        ];
    }
}
