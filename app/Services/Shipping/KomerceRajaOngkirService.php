<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingService;
use App\Contracts\TrackingService;
use App\Data\Shipping\DestinationOption;
use App\Data\Shipping\ShippingRateOption;
use App\Data\Shipping\ShippingRateRequest;
use App\Data\Shipping\TrackingResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * RajaOngkir (Komerce) API v1 adapter.
 *
 * NOTE: Verify exact Komerce API v1 endpoint paths and response payload fields
 * against a live sandbox/production API key before go-live (AGENTS.md).
 */
class KomerceRajaOngkirService implements ShippingService, TrackingService
{
    private const RATE_LIMIT_CACHE_KEY = 'rajaongkir:rate_limited_until';

    public function searchDestinations(string $query): array
    {
        $normalized = mb_strtolower(trim($query));
        if (mb_strlen($normalized) < 3) {
            return ['destinations' => [], 'failed' => false];
        }

        $cacheKey = 'rajaongkir:dest:'.sha1($normalized);

        /** @var list<array<string, ?string>>|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return [
                'destinations' => array_map(
                    static fn (array $row): DestinationOption => new DestinationOption(
                        id: (string) ($row['id'] ?? ''),
                        label: (string) ($row['label'] ?? ''),
                        province: (string) ($row['province'] ?? ''),
                        city: (string) ($row['city'] ?? ''),
                        district: (string) ($row['district'] ?? ''),
                        subdistrict: $row['subdistrict'] ?? null,
                        postalCode: $row['postal_code'] ?? null,
                    ),
                    $cached,
                ),
                'failed' => false,
            ];
        }

        if ($this->isRateLimited()) {
            return ['destinations' => [], 'failed' => true];
        }

        try {
            $response = $this->client()->get('/destination/domestic-destination', [
                'search' => $normalized,
                'limit' => 20,
                'offset' => 0,
            ]);

            if ($response->status() === 429) {
                $this->applyBackoff();

                return ['destinations' => [], 'failed' => true];
            }

            if (! $response->successful()) {
                Log::warning('RajaOngkir destination search failed', ['status' => $response->status()]);

                return ['destinations' => [], 'failed' => true];
            }

            $rows = $response->json('data', []);
            if (! is_array($rows)) {
                return ['destinations' => [], 'failed' => false];
            }

            $destinations = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $destinations[] = new DestinationOption(
                    id: (string) ($row['id'] ?? ''),
                    label: (string) ($row['label'] ?? trim(implode(', ', array_filter([
                        $row['subdistrict_name'] ?? null,
                        $row['district_name'] ?? null,
                        $row['city_name'] ?? null,
                        $row['province_name'] ?? null,
                        $row['zip_code'] ?? null,
                    ])))),
                    province: (string) ($row['province_name'] ?? ''),
                    city: (string) ($row['city_name'] ?? ''),
                    district: (string) ($row['district_name'] ?? ''),
                    subdistrict: isset($row['subdistrict_name']) ? (string) $row['subdistrict_name'] : null,
                    postalCode: isset($row['zip_code']) ? (string) $row['zip_code'] : null,
                );
            }

            $cachePayload = array_map(
                static fn (DestinationOption $d): array => [
                    'id' => $d->id,
                    'label' => $d->label,
                    'province' => $d->province,
                    'city' => $d->city,
                    'district' => $d->district,
                    'subdistrict' => $d->subdistrict,
                    'postal_code' => $d->postalCode,
                ],
                $destinations,
            );
            Cache::put($cacheKey, $cachePayload, now()->addDays(7));

            return ['destinations' => $destinations, 'failed' => false];
        } catch (Throwable $e) {
            Log::warning('RajaOngkir destination search exception', ['message' => $e->getMessage()]);

            return ['destinations' => [], 'failed' => true];
        }
    }

    public function calculateRates(ShippingRateRequest $request): array
    {
        $couriers = array_values(array_unique(array_map('strtolower', $request->couriers)));
        sort($couriers);

        if ($couriers === [] || $request->weightGrams <= 0) {
            return ['rates' => [], 'failed' => false];
        }

        $cacheKey = sprintf(
            'rajaongkir:rates:%s:%s:%d:%s',
            $request->originDestinationId,
            $request->destinationId,
            $request->weightGrams,
            implode('-', $couriers),
        );

        /** @var list<array<string, mixed>>|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return [
                'rates' => array_map(
                    static fn (array $row): ShippingRateOption => new ShippingRateOption(
                        courierCode: (string) ($row['courier_code'] ?? ''),
                        courierName: (string) ($row['courier_name'] ?? ''),
                        serviceCode: (string) ($row['service_code'] ?? ''),
                        serviceName: (string) ($row['service_name'] ?? ''),
                        cost: (int) ($row['cost'] ?? 0),
                        etd: (string) ($row['etd'] ?? '-'),
                        description: isset($row['description']) ? (string) $row['description'] : null,
                    ),
                    $cached,
                ),
                'failed' => false,
            ];
        }

        if ($this->isRateLimited()) {
            return ['rates' => [], 'failed' => true];
        }

        try {
            $response = $this->client()
                ->asForm()
                ->post('/calculate/domestic-cost', [
                    'origin' => $request->originDestinationId,
                    'destination' => $request->destinationId,
                    'weight' => $request->weightGrams,
                    'courier' => implode(':', $couriers),
                    'price' => 'lowest',
                ]);

            if ($response->status() === 429) {
                $this->applyBackoff();

                return ['rates' => [], 'failed' => true];
            }

            if (! $response->successful()) {
                Log::warning('RajaOngkir cost calculation failed', ['status' => $response->status()]);

                return ['rates' => [], 'failed' => true];
            }

            $rows = $response->json('data', []);
            if (! is_array($rows)) {
                return ['rates' => [], 'failed' => false];
            }

            $rates = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $rates[] = new ShippingRateOption(
                    courierCode: strtolower((string) ($row['code'] ?? '')),
                    courierName: (string) ($row['name'] ?? strtoupper((string) ($row['code'] ?? ''))),
                    serviceCode: (string) ($row['service'] ?? ''),
                    serviceName: (string) ($row['service'] ?? ''),
                    cost: (int) ($row['cost'] ?? 0),
                    etd: (string) ($row['etd'] ?? '-'),
                    description: isset($row['description']) ? (string) $row['description'] : null,
                );
            }

            usort($rates, static fn (ShippingRateOption $a, ShippingRateOption $b): int => $a->cost <=> $b->cost);

            $cachePayload = array_map(
                static fn (ShippingRateOption $r): array => [
                    'courier_code' => $r->courierCode,
                    'courier_name' => $r->courierName,
                    'service_code' => $r->serviceCode,
                    'service_name' => $r->serviceName,
                    'cost' => $r->cost,
                    'etd' => $r->etd,
                    'description' => $r->description,
                ],
                $rates,
            );
            Cache::put($cacheKey, $cachePayload, now()->addHours(4));

            return ['rates' => $rates, 'failed' => false];
        } catch (Throwable $e) {
            Log::warning('RajaOngkir cost calculation exception', ['message' => $e->getMessage()]);

            return ['rates' => [], 'failed' => true];
        }
    }

    public function track(string $courier, string $trackingNumber): ?TrackingResult
    {
        $courierCode = strtolower(trim($courier));
        $awb = trim($trackingNumber);
        if ($courierCode === '' || $awb === '') {
            return null;
        }

        $cacheKey = 'rajaongkir:track:'.sha1("{$courierCode}:{$awb}");

        /** @var array{delivered: bool, status: string, manifests: list<array{date: string, description: string, location: ?string}>, raw_payload: array<string, mixed>}|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return new TrackingResult(
                delivered: (bool) ($cached['delivered'] ?? false),
                status: (string) ($cached['status'] ?? ''),
                manifests: $cached['manifests'] ?? [],
                rawPayload: $cached['raw_payload'] ?? [],
            );
        }

        if ($this->isRateLimited()) {
            return null;
        }

        try {
            $response = $this->client()
                ->asForm()
                ->post('/track/waybill', [
                    'awb' => $awb,
                    'courier' => $courierCode,
                ]);

            if ($response->status() === 429) {
                $this->applyBackoff();

                return null;
            }

            if (! $response->successful()) {
                Log::warning('RajaOngkir waybill tracking failed', ['status' => $response->status()]);

                return null;
            }

            $data = $response->json('data', []);
            if (! is_array($data)) {
                return null;
            }

            $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
            $delivered = (bool) ($data['delivered'] ?? (($summary['status'] ?? '') === 'DELIVERED'));
            $status = (string) ($summary['status'] ?? ($delivered ? 'DELIVERED' : 'IN_TRANSIT'));

            $manifests = [];
            foreach (($data['manifest'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $manifests[] = [
                    'date' => trim(($item['manifest_date'] ?? '').' '.($item['manifest_time'] ?? '')),
                    'description' => (string) ($item['manifest_description'] ?? ''),
                    'location' => isset($item['city_name']) ? (string) $item['city_name'] : null,
                ];
            }

            $result = new TrackingResult(
                delivered: $delivered,
                status: $status,
                manifests: $manifests,
                rawPayload: $data,
            );

            Cache::put($cacheKey, [
                'delivered' => $delivered,
                'status' => $status,
                'manifests' => $manifests,
                'raw_payload' => $data,
            ], now()->addMinutes(30));

            return $result;
        } catch (Throwable $e) {
            Log::warning('RajaOngkir waybill tracking exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.rajaongkir.base_url'))
            ->withHeaders([
                'key' => (string) config('services.rajaongkir.api_key'),
                'Accept' => 'application/json',
            ])
            ->timeout((int) config('services.rajaongkir.timeout', 10))
            ->retry(1, 300, throw: false);
    }

    private function isRateLimited(): bool
    {
        return Cache::has(self::RATE_LIMIT_CACHE_KEY);
    }

    private function applyBackoff(): void
    {
        Cache::put(self::RATE_LIMIT_CACHE_KEY, true, now()->addMinutes(5));
    }
}
