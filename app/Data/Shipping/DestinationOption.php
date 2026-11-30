<?php

namespace App\Data\Shipping;

readonly class DestinationOption
{
    public function __construct(
        public string $id,
        public string $label,
        public string $province,
        public string $city,
        public string $district,
        public ?string $subdistrict = null,
        public ?string $postalCode = null,
    ) {}
}
