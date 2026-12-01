<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GooglePlacesService
{
    private const BASE_URL = 'https://places.googleapis.com/v1/places';

    /** @return array{id: string, name: ?string, rating: ?float, user_rating_count: int, reviews: array<int, array<string, mixed>>} */
    public function getPlaceReviews(string $placeId): array
    {
        if ($placeId === '') {
            return $this->emptyResult($placeId);
        }

        return Cache::remember(
            'google-place-reviews:'.$placeId,
            now()->addHours((int) config('services.google_places.cache_hours', 6)),
            fn (): array => $this->fetchPlaceReviews($placeId),
        );
    }

    /** @return array{id: string, name: ?string, rating: ?float, user_rating_count: int, reviews: array<int, array<string, mixed>>} */
    private function fetchPlaceReviews(string $placeId): array
    {
        $apiKey = (string) config('services.google_places.api_key');

        if ($apiKey === '') {
            Log::warning('Google Places API key is not configured.');

            return $this->emptyResult($placeId);
        }

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'id,displayName,rating,userRatingCount,reviews',
                ])
                ->get(self::BASE_URL.'/'.rawurlencode($placeId));
        } catch (ConnectionException $exception) {
            Log::warning('Google Places API connection failed.', ['error' => $exception->getMessage()]);

            return $this->emptyResult($placeId);
        }

        if (! $response->successful()) {
            $this->logApiError($response, $placeId);

            return $this->emptyResult($placeId);
        }

        $data = $response->json();

        return [
            'id' => (string) ($data['id'] ?? $placeId),
            'name' => $data['displayName']['text'] ?? null,
            'rating' => isset($data['rating']) ? (float) $data['rating'] : null,
            'user_rating_count' => (int) ($data['userRatingCount'] ?? 0),
            'reviews' => collect($data['reviews'] ?? [])->map(function (array $review): array {
                $author = $review['authorAttribution'] ?? [];
                $text = $review['text'] ?? [];

                return [
                    'id' => sha1(($author['uri'] ?? $author['displayName'] ?? 'anonymous').'|'.($review['publishTime'] ?? '').'|'.($text['text'] ?? '')),
                    'customer_name' => $author['displayName'] ?? 'Pelanggan Google',
                    'customer_role' => 'Ulasan Google',
                    'product_bought' => null,
                    'rating' => (int) ($review['rating'] ?? 0),
                    'content' => $text['text'] ?? '',
                    'published_at' => $review['publishTime'] ?? null,
                    'relative_time' => $review['relativePublishTimeDescription'] ?? null,
                    'author_uri' => $author['uri'] ?? null,
                ];
            })->values()->all(),
        ];
    }

    /** @return array{id: string, name: ?string, rating: ?float, user_rating_count: int, reviews: array<int, mixed>} */
    private function emptyResult(string $placeId): array
    {
        return [
            'id' => $placeId,
            'name' => null,
            'rating' => null,
            'user_rating_count' => 0,
            'reviews' => [],
        ];
    }

    private function logApiError(Response $response, string $placeId): void
    {
        Log::warning('Google Places API returned an error.', [
            'place_id' => $placeId,
            'status' => $response->status(),
            'message' => $response->json('error.message'),
        ]);
    }
}
