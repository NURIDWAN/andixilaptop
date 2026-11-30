<?php

namespace App\Contracts;

use App\Data\Payment\GatewayTransactionStatus;
use App\Data\Payment\PaymentSession;
use App\Data\Payment\RefundResult;
use App\Models\Order;

interface PaymentGateway
{
    public function name(): string;

    public function createTransaction(Order $order, ?string $gatewayOrderId = null): PaymentSession;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload): bool;

    public function fetchTransactionStatus(string $gatewayOrderId): GatewayTransactionStatus;

    public function refund(Order $order, int $amount, string $reason): RefundResult;
}
