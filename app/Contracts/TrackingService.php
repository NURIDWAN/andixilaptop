<?php

namespace App\Contracts;

use App\Data\Shipping\TrackingResult;

interface TrackingService
{
    public function track(string $courier, string $trackingNumber): ?TrackingResult;
}
