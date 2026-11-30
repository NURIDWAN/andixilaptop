<?php

namespace App\Services\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Constraint;
use Spatie\Image\Image;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class ImageWebpConverter
{
    private const CONVERTIBLE_MIME_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/bmp',
        'image/tiff',
        'image/avif',
        'image/webp',
    ];

    public function __construct(
        private readonly int $quality = 82,
        private readonly int $maxWidth = 1920,
    ) {}

    public function isConvertibleImage(UploadedFile $file): bool
    {
        $mimeType = mb_strtolower((string) $file->getMimeType());

        return in_array($mimeType, self::CONVERTIBLE_MIME_TYPES, true);
    }

    public function toWebpFilename(string $filename): string
    {
        $baseName = pathinfo($filename, PATHINFO_FILENAME);
        $sanitized = $baseName !== '' ? $baseName : Str::random(16);

        return $sanitized.'.webp';
    }

    /**
     * Convert a local image file to WebP at the given destination path.
     *
     * @return bool True if conversion succeeded, false if skipped/failed.
     */
    public function convertToWebp(string $sourcePath, string $destinationPath): bool
    {
        if (! is_file($sourcePath) || ! $this->hasWebpSupport()) {
            return false;
        }

        try {
            $image = Image::load($sourcePath);
            $image->orientation();

            if ($this->maxWidth > 0 && $image->getWidth() > $this->maxWidth) {
                $image->width($this->maxWidth, [Constraint::PreserveAspectRatio]);
            }

            $image->format('webp')
                ->quality($this->quality)
                ->save($destinationPath);

            return is_file($destinationPath) && filesize($destinationPath) > 0;
        } catch (Throwable $exception) {
            Log::warning('WebP image conversion failed; falling back to original file.', [
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Store an uploaded file on a filesystem disk, converting raster images to WebP.
     */
    public function storeUploadedFile(
        UploadedFile $file,
        Filesystem $disk,
        string $directory,
        string $targetFilename,
        ?string $visibility = null,
    ): ?string {
        $normalizedDirectory = trim($directory, '/');

        $storedPath = $this->withConvertedTempWebp(
            $file,
            function (string $tempWebpFile) use ($disk, $normalizedDirectory, $targetFilename): ?string {
                $webpFilename = $this->toWebpFilename($targetFilename);
                $destinationPath = $normalizedDirectory !== ''
                    ? $normalizedDirectory.'/'.$webpFilename
                    : $webpFilename;

                $stream = fopen($tempWebpFile, 'rb');
                if ($stream === false) {
                    return null;
                }

                try {
                    $stored = $disk->put($destinationPath, $stream, [
                        'mimetype' => 'image/webp',
                    ]);
                } finally {
                    fclose($stream);
                }

                return $stored ? $destinationPath : null;
            },
            function () use ($disk, $normalizedDirectory, $file, $targetFilename): ?string {
                $path = $disk->putFileAs($normalizedDirectory, $file, $targetFilename);

                return $path !== false ? $path : null;
            },
        );

        if ($storedPath !== null && $visibility === 'public') {
            rescue(fn () => $disk->setVisibility($storedPath, 'public'), report: false);
        }

        return $storedPath;
    }

    /**
     * Add an uploaded file to a Spatie Media Library collection, converting raster images to WebP.
     */
    public function addMedia(HasMedia $model, UploadedFile $file, string $collectionName): Media
    {
        return $this->withConvertedTempWebp(
            $file,
            function (string $tempWebpFile) use ($model, $file, $collectionName): Media {
                $webpFilename = $this->toWebpFilename($file->getClientOriginalName() ?: Str::random(16));

                return $model->addMedia($tempWebpFile)
                    ->usingFileName($webpFilename)
                    ->usingName(pathinfo($webpFilename, PATHINFO_FILENAME))
                    ->toMediaCollection($collectionName);
            },
            fn (): Media => $model->addMedia($file)->toMediaCollection($collectionName),
        );
    }

    /**
     * Convert an uploaded image to a temporary WebP file, invoke $onConverted,
     * or invoke $onFallback if the file is not convertible or conversion fails.
     *
     * @template T
     *
     * @param  callable(string): T  $onConverted
     * @param  callable(): T  $onFallback
     * @return T
     */
    private function withConvertedTempWebp(UploadedFile $file, callable $onConverted, callable $onFallback): mixed
    {
        if (! $this->isConvertibleImage($file)) {
            return $onFallback();
        }

        $sourcePath = $file->getRealPath();
        if ($sourcePath === false || ! is_file($sourcePath)) {
            return $onFallback();
        }

        $tempBasePath = tempnam(sys_get_temp_dir(), 'webp_');
        if ($tempBasePath === false) {
            return $onFallback();
        }

        $tempWebpFile = $tempBasePath.'.webp';
        @unlink($tempBasePath);

        try {
            if (! $this->convertToWebp($sourcePath, $tempWebpFile)) {
                return $onFallback();
            }

            return $onConverted($tempWebpFile);
        } finally {
            @unlink($tempWebpFile);
        }
    }

    private function hasWebpSupport(): bool
    {
        if (extension_loaded('imagick')) {
            return true;
        }

        if (extension_loaded('gd')) {
            $gdInfo = gd_info();

            return (bool) ($gdInfo['WebP Support'] ?? false);
        }

        return false;
    }
}
