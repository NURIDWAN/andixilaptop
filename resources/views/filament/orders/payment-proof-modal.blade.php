@php
    $proofUrl = $payment?->proof_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($payment->proof_path)
        : null;
@endphp

<div style="display: flex; flex-direction: column; gap: 16px;">
    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; padding: 14px; border-radius: 10px; border: 1px solid #e5e7eb; background: #f9fafb; font-size: 13px;">
        <div>
            <div style="color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase;">Total Tagihan</div>
            <div style="margin-top: 2px; font-weight: 700; color: #111827;">
                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
            </div>
        </div>
        <div>
            <div style="color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase;">Status Pembayaran</div>
            <div style="margin-top: 2px; font-weight: 700; color: #111827;">
                {{ $payment?->status?->getLabel() ?? '-' }}
            </div>
        </div>
        <div>
            <div style="color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase;">Nama Pengirim</div>
            <div style="margin-top: 2px; font-weight: 600; color: #111827;">
                {{ $payment?->sender_name ?: '-' }}
            </div>
        </div>
        <div>
            <div style="color: #6b7280; font-size: 11px; font-weight: 600; text-transform: uppercase;">Waktu Unggah</div>
            <div style="margin-top: 2px; color: #111827;">
                {{ $payment?->proof_uploaded_at?->format('d M Y H:i') ?? 'Belum diunggah' }}
            </div>
        </div>
    </div>

    @if (filled($payment?->rejection_reason))
        <div style="padding: 12px; border-radius: 8px; border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c; font-size: 13px;">
            <strong>Alasan Penolakan:</strong> {{ $payment->rejection_reason }}
        </div>
    @endif

    <div style="display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 14px; border-radius: 10px; border: 1px solid #e5e7eb; background: #ffffff;">
        @if ($proofUrl)
            <a href="{{ $proofUrl }}" target="_blank" rel="noreferrer" style="display: block; max-width: 100%;">
                <img
                    src="{{ $proofUrl }}"
                    alt="Bukti Pembayaran {{ $order->order_number }}"
                    style="max-height: 420px; max-width: 100%; width: auto; height: auto; object-fit: contain; border-radius: 8px; border: 1px solid #e5e7eb;"
                />
            </a>
            <a
                href="{{ $proofUrl }}"
                target="_blank"
                rel="noreferrer"
                style="font-size: 12px; font-weight: 600; color: #0284c7; text-decoration: none;"
            >
                Buka gambar ukuran penuh ↗
            </a>
        @else
            <div style="padding: 24px 0; font-size: 13px; color: #6b7280;">
                Pelanggan belum mengunggah bukti transfer.
            </div>
        @endif
    </div>
</div>
