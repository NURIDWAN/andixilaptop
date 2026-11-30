<?php

namespace App\Data\Shipping;

readonly class ShippingRateRequest
{
    /**
     * @param  list<string>  $couriers
     */
    public function __construct(
        public string $originDestinationId,
        public string $destinationId,
        public int $weightGrams,
        public array $couriers,
    ) {}
}
