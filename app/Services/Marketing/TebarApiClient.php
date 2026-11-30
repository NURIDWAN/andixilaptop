<?php

namespace App\Services\Marketing;

use App\Models\Setting;
use DomainException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TebarApiClient
{
    public function resolveApiKey(): string
    {
        $stored = (string) Setting::getValue('tebar_api_key', '');
        if ($stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (Throwable) {
                return $stored;
            }
        }

        return (string) config('services.tebar.api_key', '');
    }

    public function resolveProfileId(): string
    {
        $stored = (string) Setting::getValue('tebar_profile_id', '');

        return $stored !== '' ? $stored : (string) config('services.tebar.profile_id', '');
    }

    public function resolveWebhookSecret(): string
    {
        $stored = (string) Setting::getValue('tebar_webhook_secret', '');
        if ($stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (Throwable) {
                return $stored;
            }
        }

        return (string) config('services.tebar.webhook_secret', '');
    }

    public function isConfigured(): bool
    {
        return $this->resolveApiKey() !== '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAccounts(): array
    {
        $response = $this->request()->get($this->url('/accounts'));
        $data = $this->unwrap($response, 'GET /accounts');

        return is_array($data['data'] ?? null) ? $data['data'] : [];
    }

    /**
     * Upload a local file to Tebar as raw binary bytes.
     *
     * @return array<string, mixed>
     */
    public function uploadMedia(string $absolutePath, string $originalName): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new DomainException("File media tidak ditemukan: {$originalName}");
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new DomainException("Gagal membaca file media: {$originalName}");
        }

        $safeName = mb_substr(basename($originalName), 0, 255);

        $response = $this->request()
            ->timeout(60)
            ->withBody($bytes, 'application/octet-stream')
            ->post($this->url('/media/upload').'?keep=true&name='.urlencode($safeName));

        return $this->unwrap($response, 'POST /media/upload');
    }

    /**
     * @return array<string, mixed>
     */
    public function getMedia(string $mediaId): array
    {
        $response = $this->request()->get($this->url("/media/{$mediaId}"));

        return $this->unwrap($response, "GET /media/{$mediaId}");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createPost(array $payload): array
    {
        $response = $this->request()->post($this->url('/posts'), $payload);

        return $this->unwrap($response, 'POST /posts');
    }

    /**
     * @return array<string, mixed>
     */
    public function getPost(string $postId): array
    {
        $response = $this->request()->get($this->url("/posts/{$postId}"));

        return $this->unwrap($response, "GET /posts/{$postId}");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function updatePost(string $postId, array $payload): array
    {
        $response = $this->request()->patch($this->url("/posts/{$postId}"), $payload);

        return $this->unwrap($response, "PATCH /posts/{$postId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function cancelPost(string $postId): array
    {
        $response = $this->request()->delete($this->url("/posts/{$postId}"));

        return $this->unwrap($response, "DELETE /posts/{$postId}");
    }

    /**
     * @return array<string, mixed>
     */
    public function retryPost(string $postId): array
    {
        $response = $this->request()->post($this->url("/posts/{$postId}/retry"));

        return $this->unwrap($response, "POST /posts/{$postId}/retry");
    }

    /**
     * @param  list<string>  $events
     * @return array<string, mixed>
     */
    public function createWebhook(string $url, array $events): array
    {
        $payload = [
            'url' => $url,
            'events' => $events,
        ];

        $profileId = $this->resolveProfileId();
        if ($profileId !== '') {
            $payload['profile_id'] = $profileId;
        }

        $response = $this->request()->post($this->url('/webhooks'), $payload);

        return $this->unwrap($response, 'POST /webhooks');
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = $this->resolveWebhookSecret();
        if ($secret === '' || $signatureHeader === null || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);
        $provided = str_starts_with($signatureHeader, 'sha256=')
            ? substr($signatureHeader, 7)
            : $signatureHeader;

        return hash_equals($expected, $provided);
    }

    private function request(): PendingRequest
    {
        $apiKey = $this->resolveApiKey();
        if ($apiKey === '') {
            throw new DomainException('API Key Tebar belum dikonfigurasi. Silakan atur di Pengaturan Integrasi Tebar.');
        }

        $client = Http::timeout((int) config('services.tebar.timeout', 20))
            ->acceptJson()
            ->withToken($apiKey);

        $profileId = $this->resolveProfileId();
        if ($profileId !== '') {
            $client = $client->withHeaders(['X-Tebar-Profile' => $profileId]);
        }

        return $client;
    }

    private function url(string $path): string
    {
        $base = rtrim((string) config('services.tebar.base_url', 'https://api.tebar.app/v1'), '/');

        return $base.'/'.ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     */
    private function unwrap(Response $response, string $operation): array
    {
        if ($response->failed()) {
            $body = $response->json();
            $message = is_array($body)
                ? ($body['message'] ?? $body['error'] ?? $response->body())
                : $response->body();

            Log::warning('Tebar API request failed', [
                'operation' => $operation,
                'status' => $response->status(),
                'message' => mb_substr((string) $message, 0, 500),
            ]);

            throw new DomainException("Tebar API error ({$response->status()}): {$message}");
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }
}
