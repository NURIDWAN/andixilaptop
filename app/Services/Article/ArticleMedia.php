<?php

namespace App\Services\Article;

use App\Models\User;
use App\Services\Media\ImageWebpConverter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class ArticleMedia
{
    public function __construct(private readonly ArticleEditor $editor, private readonly ArticleImageDownloader $downloader) {}

    public function upload(User $user, array $data): array
    {
        $post = $this->editor->find($user, $data);
        Gate::forUser($user)->authorize('update', $post);
        $image = $this->downloader->download($data['image_url'] ?? $data['file']['download_url']);
        if (! $data['confirmed']) {
            return ['id' => $post->id, 'valid' => true, ...Arr::except($image, ['body']), 'message' => 'Gambar siap. Konfirmasikan pemasangan untuk menyimpan.'];
        }
        $temp = tempnam(sys_get_temp_dir(), 'article_image_');
        if ($temp === false) {
            throw new \RuntimeException('Unable to allocate temporary image file.');
        }
        $media = null;
        try {
            file_put_contents($temp, $image['body']);
            $file = new UploadedFile($temp, 'article-'.$post->id.'.'.$image['extension'], $image['mime_type'], test: true);
            $media = app(ImageWebpConverter::class)->addMedia($post, $file, 'article_uploads');
            DB::transaction(function () use ($user, $data, $media, $image): void {
                $post = $this->editor->find($user, $data, lock: true);
                Gate::forUser($user)->authorize('update', $post);
                $collection = $data['collection'] ?? 'featured_image';
                if (in_array($collection, ['featured_image', 'open_graph'], true)) {
                    $post->media()->where('collection_name', $collection)->update(['collection_name' => 'gallery']);
                }
                $media->collection_name = $collection;
                $media->custom_properties = [
                    'alt_text' => $data['alt_text'] ?? $post->title, 'caption' => $data['caption'] ?? '',
                    'width' => $image['width'], 'height' => $image['height'],
                ];
                $media->save();
                $post->touch();
            });
        } catch (Throwable $exception) {
            $media?->delete();
            throw $exception;
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }

        return ['id' => $post->id, 'status' => $post->fresh()->status->value, 'featured_image_url' => $post->fresh()->getFirstMediaUrl('featured_image'), 'media' => $this->summary($media)];
    }

    public function update(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $post = $this->editor->find($user, $data, lock: true);
            Gate::forUser($user)->authorize('update', $post);
            $media = $post->media()->whereIn('collection_name', ['featured_image', 'gallery', 'open_graph'])->whereKey($data['media_id'])->firstOrFail();
            foreach (['alt_text', 'caption'] as $key) {
                if (array_key_exists($key, $data)) {
                    $media->setCustomProperty($key, $data[$key] ?? '');
                }
            }
            if (isset($data['collection'])) {
                if (in_array($data['collection'], ['featured_image', 'open_graph'], true)) {
                    $post->media()->where('collection_name', $data['collection'])->whereKeyNot($media->id)->update(['collection_name' => 'gallery']);
                }
                $media->collection_name = $data['collection'];
            }
            $media->save();
            $post->touch();

            return $this->summary($media);
        });
    }

    public function removeFeatured(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $post = $this->editor->find($user, $data, lock: true);
            Gate::forUser($user)->authorize('update', $post);
            $post->media()->where('collection_name', 'featured_image')->update(['collection_name' => 'gallery']);
            $post->touch();

            return ['id' => $post->id, 'message' => 'Gambar utama dilepas dan tersimpan di pustaka artikel.'];
        });
    }

    public function summary(Media $media): array
    {
        return [
            'id' => $media->id, 'collection' => $media->collection_name, 'url' => $media->getUrl(),
            'mime_type' => $media->mime_type, 'bytes' => $media->size,
            'alt_text' => $media->getCustomProperty('alt_text', ''), 'caption' => $media->getCustomProperty('caption', ''),
        ];
    }
}
