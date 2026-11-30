<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Order\OrderFulfillmentService;
use Illuminate\Console\Command;

class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Batalkan pesanan menunggu pembayaran yang melewati batas waktu dan kembalikan stok.';

    public function handle(OrderFulfillmentService $fulfillmentService): int
    {
        $expiredOrders = Order::query()
            ->where('status', OrderStatus::WaitingPayment->value)
            ->whereNotNull('payment_expires_at')
            ->where('payment_expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredOrders as $order) {
            $fulfillmentService->cancelOrder(
                $order,
                'Pesanan kedaluwarsa otomatis melewati batas pembayaran',
            );

            $order->payments()
                ->where('status', PaymentStatus::Pending->value)
                ->update(['status' => PaymentStatus::Expired]);

            $count++;
        }

        $this->info("Expired {$count} unpaid order(s).");

        return self::SUCCESS;
    }
}
