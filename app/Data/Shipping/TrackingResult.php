<?php

namespace App\Data\Shipping;

readonly class TrackingResult
{
    /**
     * @param  list<array{date: string, description: string, location: string|null}>  $manifests
     */
    public function __construct(
        public bool $delivered,
        public string $status,
        public array $manifests = [],
        public array $rawPayload = [],
    ) {}
}
