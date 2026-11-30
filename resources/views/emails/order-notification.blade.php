<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Pesanan – Andixi Laptop</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0f172a;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:-0.01em;">Andixi Laptop</div>
                            <div style="font-size:13px;color:#cbd5e1;margin-top:4px;">Notifikasi Pesanan {{ $order->order_number }}</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            @php
                                $headline = match ($eventType) {
                                    'created' => 'Pesanan Berhasil Dibuat',
                                    'paid' => 'Pembayaran Berhasil Diterima',
                                    'shipped' => 'Pesanan Anda Telah Dikirim',
                                    'completed' => 'Pesanan Selesai',
                                    'cancelled' => 'Pesanan Dibatalkan',
                                    'admin_new_order' => 'Pesanan Baru Masuk',
                                    'admin_paid_order' => 'Pembayaran Pesanan Dikonfirmasi',
                                    default => 'Pembaruan Status Pesanan',
                                };
                            @endphp

                            <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#0f172a;">{{ $headline }}</h1>

                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">
                                @if ($eventType === 'created')
                                    Halo {{ $order->guest_name ?? 'Pelanggan' }}, pesanan Anda telah kami catat dan menunggu pembayaran sebelum {{ $order->payment_expires_at?->translatedFormat('d M Y H:i') ?? 'batas waktu berakhir' }}.
                                @elseif ($eventType === 'paid')
                                    Halo {{ $order->guest_name ?? 'Pelanggan' }}, pembayaran untuk pesanan <strong>{{ $order->order_number }}</strong> telah kami terima. Tim kami akan segera memproses dan menyiapkan pesanan Anda.
                                @elseif ($eventType === 'shipped')
                                    Halo {{ $order->guest_name ?? 'Pelanggan' }}, pesanan <strong>{{ $order->order_number }}</strong> telah dikirim.
                                    @if ($order->shipment?->tracking_number)
                                        Nomor resi: <strong>{{ $order->shipment->tracking_number }}</strong> ({{ strtoupper((string) ($order->shipment->courier_code ?? $order->shipping_courier ?? '-')) }}).
                                    @endif
                                @elseif ($eventType === 'completed')
                                    Terima kasih telah berbelanja di Andixi Laptop! Pesanan <strong>{{ $order->order_number }}</strong> telah selesai.
                                @elseif ($eventType === 'cancelled')
                                    Pesanan <strong>{{ $order->order_number }}</strong> telah dibatalkan.
                                    @if (filled($reason))
                                        Alasan: {{ $reason }}
                                    @endif
                                @elseif ($eventType === 'admin_new_order')
                                    Pesanan baru masuk dari <strong>{{ $order->guest_name ?? 'Pelanggan' }}</strong> dengan total <strong>Rp{{ number_format((int) $order->grand_total, 0, ',', '.') }}</strong> (status: Menunggu Pembayaran).
                                @elseif ($eventType === 'admin_paid_order')
                                    Pembayaran untuk pesanan <strong>{{ $order->order_number }}</strong> dari <strong>{{ $order->guest_name ?? 'Pelanggan' }}</strong> telah lunas. Pesanan siap diproses dan dikirim.
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;border:1px solid #e2e8f0;border-radius:8px;">
                                <thead>
                                    <tr style="background-color:#f8fafc;">
                                        <th align="left" style="padding:10px 12px;font-size:12px;color:#475569;border-bottom:1px solid #e2e8f0;">Produk</th>
                                        <th align="center" style="padding:10px 12px;font-size:12px;color:#475569;border-bottom:1px solid #e2e8f0;">Qty</th>
                                        <th align="right" style="padding:10px 12px;font-size:12px;color:#475569;border-bottom:1px solid #e2e8f0;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f1f5f9;">
                                                {{ $item->product_name_snapshot }}
                                                @if ($item->variant_name_snapshot)
                                                    <div style="font-size:12px;color:#64748b;">{{ $item->variant_name_snapshot }}</div>
                                                @endif
                                            </td>
                                            <td align="center" style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f1f5f9;">{{ $item->quantity }}</td>
                                            <td align="right" style="padding:10px 12px;font-size:13px;border-bottom:1px solid #f1f5f9;">Rp{{ number_format((int) $item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td colspan="2" style="padding:10px 12px;font-size:13px;color:#475569;">Ongkos Kirim</td>
                                        <td align="right" style="padding:10px 12px;font-size:13px;">Rp{{ number_format((int) $order->shipping_amount, 0, ',', '.') }}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" style="padding:12px;font-size:14px;font-weight:700;border-top:1px solid #e2e8f0;">Total Pembayaran</td>
                                        <td align="right" style="padding:12px;font-size:14px;font-weight:700;border-top:1px solid #e2e8f0;">Rp{{ number_format((int) $order->grand_total, 0, ',', '.') }}</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div style="margin-top:24px;">
                                <a href="{{ $isAdmin ? url('/admin/orders/'.$order->id) : $trackUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 20px;border-radius:8px;">
                                    {{ $isAdmin ? 'Buka Pesanan di Admin' : 'Lacak Status Pesanan' }}
                                </a>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 28px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
                            Email ini dikirim otomatis oleh sistem Andixi Laptop. Mohon tidak membalas email ini secara langsung jika tidak diperlukan.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
