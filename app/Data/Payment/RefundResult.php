<?php

namespace App\Data\Payment;

readonly class RefundResult
{
    public function __construct(
        public bool $success,
        public ?string $message = null,
        public array $rawResponse = [],
    ) {}
}
