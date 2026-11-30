<?php

namespace App\Data\Payment;

use App\Enums\PaymentStatus;

readonly class GatewayTransactionStatus
{
    public function __construct(
        public string $gatewayOrderId,
        public PaymentStatus $status,
        public int $grossAmount,
        public ?string $paymentType = null,
        public array $rawResponse = [],
    ) {}
}
