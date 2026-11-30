<?php

namespace App\Data\Payment;

readonly class PaymentSession
{
    public function __construct(
        public string $gatewayOrderId,
        public ?string $snapToken,
        public ?string $redirectUrl,
        public array $rawResponse = [],
    ) {}
}
