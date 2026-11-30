<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $eventType,
        public readonly ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        $orderNumber = $this->order->order_number;

        $subject = match ($this->eventType) {
            'created' => "Pesanan {$orderNumber} Menunggu Pembayaran – Andixi Laptop",
            'paid' => "Pembayaran Pesanan {$orderNumber} Berhasil Diterima – Andixi Laptop",
            'shipped' => "Pesanan {$orderNumber} Telah Dikirim – Andixi Laptop",
            'completed' => "Pesanan {$orderNumber} Selesai – Andixi Laptop",
            'cancelled' => "Pesanan {$orderNumber} Dibatalkan – Andixi Laptop",
            'admin_new_order' => "[Admin] Pesanan Baru Masuk {$orderNumber}",
            'admin_paid_order' => "[Admin] Pesanan {$orderNumber} Sudah Dibayar",
            default => "Pembaruan Pesanan {$orderNumber} – Andixi Laptop",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items', 'shipment', 'warranties']);

        return new Content(
            view: 'emails.order-notification',
            with: [
                'order' => $this->order,
                'eventType' => $this->eventType,
                'reason' => $this->reason,
                'isAdmin' => str_starts_with($this->eventType, 'admin_'),
                'trackUrl' => route('orders.track', ['order_number' => $this->order->order_number]),
            ],
        );
    }
}
