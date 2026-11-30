<?php

namespace App\Services\Notification;

use App\Mail\OrderNotificationMail;
use App\Mail\SupportNotificationMail;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\ServiceBooking;
use App\Models\Setting;
use App\Models\WarrantyClaim;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TransactionalMailService
{
    public function sendOrderCreated(Order $order): void
    {
        if ((bool) Setting::getValue('notify_customer_on_order_received', true)) {
            $customerEmail = $this->resolveOrderCustomerEmail($order);
            if ($customerEmail !== null) {
                $this->dispatch($customerEmail, new OrderNotificationMail($order, 'created'), [
                    'event' => 'order_created_customer',
                    'order_number' => $order->order_number,
                ]);
            }
        }

        if ((bool) Setting::getValue('notify_store_on_order_received', true)) {
            $this->dispatchToAdmins(
                fn (): Mailable => new OrderNotificationMail($order, 'admin_new_order'),
                ['event' => 'order_created_admin', 'order_number' => $order->order_number],
            );
        }
    }

    public function sendOrderPaid(Order $order): void
    {
        if ((bool) Setting::getValue('notify_customer_on_order_received', true)) {
            $customerEmail = $this->resolveOrderCustomerEmail($order);
            if ($customerEmail !== null) {
                $this->dispatch($customerEmail, new OrderNotificationMail($order, 'paid'), [
                    'event' => 'order_paid_customer',
                    'order_number' => $order->order_number,
                ]);
            }
        }

        if ((bool) Setting::getValue('notify_store_on_order_received', true)) {
            $this->dispatchToAdmins(
                fn (): Mailable => new OrderNotificationMail($order, 'admin_paid_order'),
                ['event' => 'order_paid_admin', 'order_number' => $order->order_number],
            );
        }
    }

    public function sendOrderShipped(Order $order): void
    {
        $customerEmail = $this->resolveOrderCustomerEmail($order);
        if ($customerEmail === null) {
            return;
        }

        $this->dispatch($customerEmail, new OrderNotificationMail($order, 'shipped'), [
            'event' => 'order_shipped',
            'order_number' => $order->order_number,
        ]);
    }

    public function sendOrderCompleted(Order $order): void
    {
        $customerEmail = $this->resolveOrderCustomerEmail($order);
        if ($customerEmail === null) {
            return;
        }

        $this->dispatch($customerEmail, new OrderNotificationMail($order, 'completed'), [
            'event' => 'order_completed',
            'order_number' => $order->order_number,
        ]);
    }

    public function sendOrderCancelled(Order $order, ?string $reason = null): void
    {
        $customerEmail = $this->resolveOrderCustomerEmail($order);
        if ($customerEmail === null) {
            return;
        }

        $this->dispatch($customerEmail, new OrderNotificationMail($order, 'cancelled', $reason), [
            'event' => 'order_cancelled',
            'order_number' => $order->order_number,
        ]);
    }

    public function sendServiceBookingCreated(ServiceBooking $booking): void
    {
        $details = [
            'Kode Booking' => $booking->booking_code,
            'Perangkat' => $booking->device_brand_model,
            'Metode Servis' => $booking->service_method,
            'Keluhan' => $booking->issue_description,
        ];

        if (filled($booking->customer_email)) {
            $this->dispatch(
                (string) $booking->customer_email,
                new SupportNotificationMail(
                    subjectLine: "Booking Servis {$booking->booking_code} Diterima – Andixi Laptop",
                    headline: 'Booking Servis Anda Telah Kami Terima',
                    intro: "Halo {$booking->customer_name}, permintaan booking servis Anda telah masuk ke sistem kami. Tim teknisi akan segera menghubungi Anda.",
                    details: $details,
                ),
                ['event' => 'service_booking_customer', 'booking_code' => $booking->booking_code],
            );
        }

        $this->dispatchToAdmins(
            fn (): Mailable => new SupportNotificationMail(
                subjectLine: "[Admin] Booking Servis Baru {$booking->booking_code}",
                headline: 'Booking Servis Baru Masuk',
                intro: "Ada permintaan booking servis baru dari {$booking->customer_name}.",
                details: $details,
            ),
            ['event' => 'service_booking_admin', 'booking_code' => $booking->booking_code],
        );
    }

    public function sendContactMessageReceived(ContactMessage $contactMessage): void
    {
        $this->dispatchToAdmins(
            fn (): Mailable => new SupportNotificationMail(
                subjectLine: "[Admin] Pesan Kontak Baru: {$contactMessage->subject}",
                headline: 'Pesan Kontak Baru dari Website',
                intro: "Pengunjung {$contactMessage->name} mengirim pesan melalui halaman kontak.",
                details: [
                    'Subjek' => (string) $contactMessage->subject,
                    'Pesan' => (string) $contactMessage->message,
                ],
            ),
            ['event' => 'contact_message_admin', 'contact_message_id' => $contactMessage->id],
        );
    }

    public function sendWarrantyClaimSubmitted(WarrantyClaim $claim): void
    {
        $claim->loadMissing('user');
        $customerEmail = $claim->user?->email;

        $details = [
            'Nomor Klaim' => $claim->claim_number,
            'Keluhan' => $claim->issue_description,
            'Status' => 'Diajukan',
        ];

        if (filled($customerEmail)) {
            $this->dispatch(
                (string) $customerEmail,
                new SupportNotificationMail(
                    subjectLine: "Klaim Garansi {$claim->claim_number} Diterima – Andixi Laptop",
                    headline: 'Pengajuan Klaim Garansi Diterima',
                    intro: 'Pengajuan klaim garansi Anda telah kami terima dan sedang ditinjau oleh tim teknis Andixi Laptop.',
                    details: $details,
                    actionLabel: 'Lihat Akun Saya',
                    actionUrl: route('account.dashboard'),
                ),
                ['event' => 'warranty_claim_customer', 'claim_number' => $claim->claim_number],
            );
        }

        $this->dispatchToAdmins(
            fn (): Mailable => new SupportNotificationMail(
                subjectLine: "[Admin] Klaim Garansi Baru {$claim->claim_number}",
                headline: 'Klaim Garansi Baru Masuk',
                intro: 'Pelanggan baru saja mengajukan klaim garansi melalui dashboard akun.',
                details: $details,
            ),
            ['event' => 'warranty_claim_admin', 'claim_number' => $claim->claim_number],
        );
    }

    private function resolveOrderCustomerEmail(Order $order): ?string
    {
        $order->loadMissing('user');
        $email = trim((string) ($order->guest_email ?: $order->user?->email));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * @return list<string>
     */
    private function resolveAdminEmails(): array
    {
        $configured = Setting::getValue('order_notification_emails', []);
        $candidates = is_array($configured)
            ? $configured
            : (is_string($configured) ? explode(',', $configured) : []);

        $emails = [];
        foreach ($candidates as $candidate) {
            $clean = trim((string) $candidate);
            if (filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                $emails[] = mb_strtolower($clean);
            }
        }

        if ($emails !== []) {
            return array_values(array_unique($emails));
        }

        $fallback = trim((string) (Setting::getValue('store_email') ?: config('mail.from.address')));

        return filter_var($fallback, FILTER_VALIDATE_EMAIL) ? [mb_strtolower($fallback)] : [];
    }

    /**
     * @param  callable(): Mailable  $mailableFactory
     * @param  array<string, mixed>  $logContext
     */
    private function dispatchToAdmins(callable $mailableFactory, array $logContext): void
    {
        foreach ($this->resolveAdminEmails() as $adminEmail) {
            $this->dispatch($adminEmail, $mailableFactory(), $logContext);
        }
    }

    /**
     * @param  array<string, mixed>  $logContext
     */
    private function dispatch(string $recipient, Mailable $mailable, array $logContext): void
    {
        try {
            Mail::to($recipient)->queue($mailable);
        } catch (Throwable $exception) {
            Log::warning('Failed to queue transactional email.', [
                ...$logContext,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
