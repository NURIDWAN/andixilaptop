<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 2px solid #111827; padding-bottom: 10px; }
        .title { font-size: 20px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .text-right { text-align: right; }
        .qr-box { margin-top: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">{{ $store['name'] }}</div>
            <div>{{ $store['address'] }}</div>
            <div>{{ $store['phone'] }} · {{ $store['email'] }}</div>
        </div>
        <div style="margin-top: 8px;">
            <strong>INVOICE:</strong> {{ $order->order_number }}<br>
            <strong>Tanggal:</strong> {{ $order->created_at?->format('d/m/Y H:i') }}<br>
            <strong>Status:</strong> {{ $order->status->getLabel() }}
        </div>
    </div>

    <p>
        <strong>Pembeli:</strong> {{ $order->guest_name ?? $order->user?->name ?? '-' }}<br>
        <strong>Pengiriman:</strong>
        @if($order->fulfillment_type === 'pickup')
            Ambil di Toko
        @else
            {{ $order->shipping_address_snapshot['recipient_name'] ?? '' }} -
            {{ $order->shipping_address_snapshot['address_line'] ?? '' }},
            {{ $order->shipping_address_snapshot['district_name'] ?? '' }},
            {{ $order->shipping_address_snapshot['city_name'] ?? '' }}
            ({{ strtoupper((string) $order->shipping_courier) }} {{ $order->shipping_service }})
        @endif
    </p>

    <table>
        <thead>
            <tr>
                <th>Produk</th>
                <th>Nomor Seri & Garansi</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name_snapshot }}</strong><br>
                        <small>{{ $item->variant_name_snapshot }} ({{ $item->sku_snapshot }})</small>
                    </td>
                    <td>
                        SN: {{ $item->serial_number ?? '-' }}<br>
                        Garansi: {{ $item->warranty_type->getLabel() }} ({{ $item->warranty_duration_months }} bln)
                        @if($item->warranty)
                            <br><small>Berlaku s.d. {{ $item->warranty->ends_at?->format('d/m/Y') }}</small>
                        @endif
                    </td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 12px;">
        <tr>
            <td>Subtotal</td>
            <td class="text-right">Rp {{ number_format($order->subtotal_amount, 0, ',', '.') }}</td>
        </tr>
        @if($order->discount_amount > 0)
        <tr>
            <td>Diskon ({{ $order->voucher_code }})</td>
            <td class="text-right">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr>
            <td>Ongkos Kirim</td>
            <td class="text-right">Rp {{ number_format($order->shipping_amount - $order->shipping_subsidy_amount, 0, ',', '.') }}</td>
        </tr>
        @if($order->insurance_amount > 0)
        <tr>
            <td>Asuransi Pengiriman</td>
            <td class="text-right">Rp {{ number_format($order->insurance_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        @if($order->packing_amount > 0)
        <tr>
            <td>Packing Tambahan</td>
            <td class="text-right">Rp {{ number_format($order->packing_amount, 0, ',', '.') }}</td>
        </tr>
        @endif
        <tr>
            <th>Total Bayar</th>
            <th class="text-right">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</th>
        </tr>
    </table>

    @if($qrCodes !== [])
        <div class="qr-box">
            <strong>QR Cek Garansi:</strong>
            @foreach($order->items as $item)
                @if(isset($qrCodes[$item->id]))
                    <div style="margin-top: 8px;">
                        <div>{{ $item->product_name_snapshot }} (SN: {{ $item->serial_number }})</div>
                        <div>{!! $qrCodes[$item->id] !!}</div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</body>
</html>
