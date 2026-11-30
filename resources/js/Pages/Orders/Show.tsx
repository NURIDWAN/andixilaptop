import { Link, router, useForm } from '@inertiajs/react';
import { CheckCircle2, CreditCard, Download, PackageCheck, ShieldCheck, Star, Truck, Upload } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah } from '@/lib/format';

interface MidtransSnap {
    pay: (
        token: string,
        options: {
            onSuccess?: () => void;
            onPending?: () => void;
            onError?: () => void;
            onClose?: () => void;
        },
    ) => void;
}

declare global {
    interface Window {
        snap?: MidtransSnap;
    }
}

interface OrderShowProps {
    order: {
        order_number: string;
        status: string;
        status_label: string;
        fulfillment_type: string;
        shipping_courier?: string | null;
        shipping_service?: string | null;
        subtotal_amount: number;
        discount_amount: number;
        shipping_amount: number;
        shipping_subsidy_amount: number;
        insurance_amount: number;
        packing_amount: number;
        payment_fee_amount: number;
        grand_total: number;
        paid_at?: string | null;
        shipped_at?: string | null;
        created_at?: string | null;
        payment?: {
            gateway?: string | null;
            status: string;
            status_label: string;
            snap_token?: string | null;
            redirect_url?: string | null;
            proof_url?: string | null;
            proof_uploaded_at?: string | null;
            sender_name?: string | null;
            rejection_reason?: string | null;
            manual_bank?: {
                bank_name: string;
                account_number: string;
                account_holder: string;
                instructions: string;
            } | null;
            qris_string?: string | null;
            qris_qr_data_uri?: string | null;
            qris_amount?: number | null;
        } | null;
        shipment?: {
            courier: string;
            service: string;
            tracking_number?: string | null;
            tracking_status?: string | null;
            tracking_payload?: {
                manifest?: Array<{
                    manifest_date?: string;
                    manifest_time?: string;
                    manifest_description?: string;
                    city_name?: string;
                }>;
            } | null;
        } | null;
        items: Array<{
            id: number;
            product_name: string;
            variant_name?: string | null;
            serial_number?: string | null;
            unit_price: number;
            quantity: number;
            subtotal: number;
            warranty_label: string;
            review?: {
                rating: number;
                title?: string | null;
                body: string;
                is_approved: boolean;
            } | null;
        }>;
        histories: Array<{
            to_status_label: string;
            notes?: string | null;
            created_at?: string | null;
        }>;
    };
    midtrans: {
        client_key: string;
        snap_js_url: string;
    };
}

export default function OrderShow({ order, midtrans }: OrderShowProps) {
    const [reviewItemId, setReviewItemId] = useState<number | null>(null);
    const [rating, setRating] = useState(5);
    const [reviewBody, setReviewBody] = useState('');
    const [reviewTitle, setReviewTitle] = useState('');

    const proofForm = useForm<{
        proof: File | null;
        sender_name: string;
    }>({
        proof: null,
        sender_name: order.payment?.sender_name ?? '',
    });

    const submitProof = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        proofForm.post(`/pesanan/${order.order_number}/upload-bukti`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                proofForm.setData('proof', null);
            },
        });
    };

    const submitReview = (event: FormEvent<HTMLFormElement>, itemId: number) => {
        event.preventDefault();
        router.post(`/pesanan/${order.order_number}/item/${itemId}/ulasan`, {
            rating,
            title: reviewTitle,
            body: reviewBody,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                setReviewItemId(null);
                setReviewBody('');
                setReviewTitle('');
            },
        });
    };

    useEffect(() => {
        if (order.status !== 'waiting_payment') return;

        const interval = setInterval(async () => {
            try {
                const res = await fetch(`/pesanan/${order.order_number}/payment-status`);
                if (!res.ok) return;
                const data = (await res.json()) as { status?: string };
                if (data.status && data.status !== 'waiting_payment') {
                    router.reload();
                }
            } catch {
                // ignore transient network errors
            }
        }, 5000);

        return () => clearInterval(interval);
    }, [order.order_number, order.status]);

    useEffect(() => {
        if (!midtrans.client_key || !order.payment?.snap_token) return;
        const scriptId = 'midtrans-snap-script';
        if (document.getElementById(scriptId)) return;

        const script = document.createElement('script');
        script.id = scriptId;
        script.src = midtrans.snap_js_url;
        script.setAttribute('data-client-key', midtrans.client_key);
        document.body.appendChild(script);
    }, [midtrans.client_key, midtrans.snap_js_url, order.payment?.snap_token]);

    const openSnapPopup = () => {
        const token = order.payment?.snap_token;
        if (!token) return;

        if (window.snap) {
            window.snap.pay(token, {
                onSuccess: () => window.location.reload(),
                onPending: () => window.location.reload(),
                onError: () => window.location.reload(),
            });
            return;
        }

        if (order.payment?.redirect_url) {
            window.location.href = order.payment.redirect_url;
        }
    };

    return (
        <SiteLayout variant="checkout">
            <SeoHead title={`Pesanan ${order.order_number}`} noindex />

            <div className="mx-auto max-w-[1000px] space-y-6 px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-6">
                    <div>
                        <span className="text-xs font-semibold text-[#797F85]">Nomor Pesanan</span>
                        <h1 className="text-2xl font-bold text-[#19222A]">{order.order_number}</h1>
                        <p className="mt-1 text-xs text-[#797F85]">Dibuat: {order.created_at}</p>
                    </div>

                    <div className="flex flex-wrap items-center gap-3">
                        <span className="rounded-full bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA]">
                            Status: {order.status_label}
                        </span>
                        <a
                            href={`/pesanan/${order.order_number}/invoice`}
                            className="inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-bold text-[#19222A] hover:border-[#006DEA]"
                        >
                            <Download className="h-3.5 w-3.5" /> Unduh Invoice PDF
                        </a>
                    </div>
                </div>

                {order.status === 'waiting_payment' && order.payment?.gateway === 'manual' && (
                    <div className="rounded-2xl border border-[#B3DCFF] bg-[#F0F7FF] p-6">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div className="space-y-2">
                                <div className="inline-flex items-center gap-2 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white">
                                    Transfer Bank Manual
                                </div>
                                <h2 className="text-base font-bold text-[#19222A]">
                                    Silakan Transfer &amp; Unggah Bukti Pembayaran
                                </h2>
                                <p className="text-xs text-[#46515B]">
                                    Total tagihan:{' '}
                                    <strong className="text-sm text-[#19222A]">
                                        {formatRupiah(order.grand_total)}
                                    </strong>
                                </p>
                            </div>
                        </div>

                        {order.payment.manual_bank?.account_number && (
                            <div className="mt-4 rounded-xl border border-[#E3E8EE] bg-white p-4 text-xs">
                                <div className="font-bold text-[#19222A]">
                                    {order.payment.manual_bank.bank_name || 'Rekening Tujuan'}
                                </div>
                                <div className="mt-1 text-sm font-bold text-[#006DEA]">
                                    {order.payment.manual_bank.account_number}
                                </div>
                                {order.payment.manual_bank.account_holder && (
                                    <div className="mt-0.5 text-[#46515B]">
                                        a.n. {order.payment.manual_bank.account_holder}
                                    </div>
                                )}
                                {order.payment.manual_bank.instructions && (
                                    <p className="mt-2 text-[#797F85]">
                                        {order.payment.manual_bank.instructions}
                                    </p>
                                )}
                            </div>
                        )}

                        {order.payment.rejection_reason && (
                            <div className="mt-4 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]">
                                <strong>Bukti Pembayaran Ditolak:</strong>{' '}
                                {order.payment.rejection_reason}. Silakan unggah ulang bukti transfer yang valid.
                            </div>
                        )}

                        {order.payment.proof_url && !order.payment.rejection_reason && (
                            <div className="mt-4 flex flex-wrap items-center gap-4 rounded-xl border border-[#C8E6C9] bg-[#F1F8E9] p-4 text-xs text-[#1B5E20]">
                                <CheckCircle2 className="h-5 w-5 shrink-0" />
                                <div className="flex-1">
                                    <div className="font-bold">
                                        Bukti pembayaran sudah diunggah ({order.payment.proof_uploaded_at})
                                    </div>
                                    <div>Menunggu verifikasi dan konfirmasi dari admin.</div>
                                </div>
                                <a
                                    href={order.payment.proof_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="rounded-full border border-[#1B5E20] px-3 py-1.5 font-bold hover:bg-white"
                                >
                                    Lihat Bukti
                                </a>
                            </div>
                        )}

                        <form onSubmit={submitProof} className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12">
                            <div className="sm:col-span-5">
                                <label className="block text-[11px] font-semibold text-[#19222A]">
                                    Nama Pengirim / Pemilik Rekening (Opsional)
                                </label>
                                <input
                                    type="text"
                                    value={proofForm.data.sender_name}
                                    onChange={(e) => proofForm.setData('sender_name', e.target.value)}
                                    placeholder="mis. Budi Santoso"
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs"
                                />
                                {proofForm.errors.sender_name && (
                                    <p className="mt-1 text-[11px] text-[#C62828]">
                                        {proofForm.errors.sender_name}
                                    </p>
                                )}
                            </div>
                            <div className="sm:col-span-5">
                                <label className="block text-[11px] font-semibold text-[#19222A]">
                                    File Bukti Transfer (JPG/PNG/WEBP, maks. 5MB)
                                </label>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) =>
                                        proofForm.setData('proof', e.target.files?.[0] ?? null)
                                    }
                                    required
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-1.5 text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-[#E6F4FF] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#006DEA]"
                                />
                                {proofForm.errors.proof && (
                                    <p className="mt-1 text-[11px] text-[#C62828]">
                                        {proofForm.errors.proof}
                                    </p>
                                )}
                            </div>
                            <div className="flex items-end sm:col-span-2">
                                <button
                                    type="submit"
                                    disabled={proofForm.processing || !proofForm.data.proof}
                                    className="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60"
                                >
                                    <Upload className="h-3.5 w-3.5" />
                                    {proofForm.processing
                                        ? 'Mengunggah...'
                                        : order.payment.proof_url
                                          ? 'Unggah Ulang'
                                          : 'Unggah Bukti'}
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                {order.status === 'waiting_payment' && order.payment?.qris_qr_data_uri && (
                    <div className="flex flex-col gap-6 rounded-2xl border border-[#B3DCFF] bg-[#F0F7FF] p-6 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-2">
                            <div className="inline-flex items-center gap-2 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white">
                                Pembayaran QRIS
                            </div>
                            <div className="text-base font-bold text-[#19222A]">
                                Pindai QRIS untuk Membayar
                            </div>
                            <p className="max-w-md text-xs leading-relaxed text-[#46515B]">
                                Nominal yang harus dibayar:{' '}
                                <strong className="text-sm text-[#19222A]">
                                    {formatRupiah(order.payment.qris_amount ?? order.grand_total)}
                                </strong>
                                . Gunakan aplikasi e-wallet atau mobile banking apa saja yang mendukung QRIS.
                                Status pesanan akan otomatis diperbarui setelah pembayaran terkonfirmasi.
                            </p>
                        </div>
                        <div className="flex shrink-0 flex-col items-center rounded-xl border border-[#E3E8EE] bg-white p-3">
                            <img
                                src={order.payment.qris_qr_data_uri}
                                alt={`QRIS Pembayaran ${order.order_number}`}
                                className="h-44 w-44 object-contain"
                            />
                            <span className="mt-2 text-[11px] font-semibold text-[#797F85]">
                                {order.order_number}
                            </span>
                        </div>
                    </div>
                )}

                {order.status === 'waiting_payment' && order.payment?.snap_token && (
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#0050BD] p-6 text-white">
                        <div>
                            <div className="text-base font-bold">Menunggu Pembayaran</div>
                            <p className="mt-1 text-xs text-[#E6F4FF]">
                                Total tagihan <strong>{formatRupiah(order.grand_total)}</strong>. Status
                                pesanan akan otomatis diperbarui setelah pembayaran terkonfirmasi oleh webhook
                                gateway.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={openSnapPopup}
                            className="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF]"
                        >
                            <CreditCard className="h-4 w-4" /> Bayar Sekarang
                        </button>
                    </div>
                )}

                <div className="grid grid-cols-1 gap-6 md:grid-cols-12">
                    <div className="space-y-4 md:col-span-7">
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <h2 className="flex items-center gap-2 text-base font-bold text-[#19222A]">
                                <PackageCheck className="h-5 w-5 text-[#006DEA]" /> Daftar Produk &amp; Nomor
                                Seri
                            </h2>
                            <div className="mt-4 divide-y divide-[#E3E8EE]">
                                {order.items.map((item) => (
                                    <div key={item.id} className="py-3 text-xs">
                                        <div className="flex justify-between font-bold text-[#19222A]">
                                            <span>
                                                {item.quantity}x {item.product_name}
                                            </span>
                                            <span>{formatRupiah(item.subtotal)}</span>
                                        </div>
                                        <div className="mt-0.5 text-[#797F85]">{item.variant_name}</div>
                                        <div className="mt-1.5 flex flex-wrap items-center gap-3 text-[11px]">
                                            <span className="rounded bg-[#E6F4FF] px-2 py-0.5 font-semibold text-[#006DEA]">
                                                SN: {item.serial_number || 'Disiapkan saat packing'}
                                            </span>
                                            <span className="text-[#1C832A]">{item.warranty_label}</span>
                                        </div>
                                        {order.status === 'completed' &&
                                            (item.review ? (
                                                <div className="mt-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-4 text-xs">
                                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                                        <div className="flex items-center gap-1.5">
                                                            <div className="flex items-center gap-0.5 text-amber-500">
                                                                {[1, 2, 3, 4, 5].map((value) => (
                                                                    <Star
                                                                        key={value}
                                                                        className={`h-3.5 w-3.5 ${
                                                                            value <= (item.review?.rating ?? 0)
                                                                                ? 'fill-current'
                                                                                : 'text-gray-300'
                                                                        }`}
                                                                    />
                                                                ))}
                                                            </div>
                                                            <span className="font-bold text-[#19222A]">
                                                                {item.review.rating}/5
                                                            </span>
                                                        </div>
                                                        <span
                                                            className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                                                item.review.is_approved
                                                                    ? 'bg-[#E8F5E9] text-[#1C832A]'
                                                                    : 'bg-[#FFF8E1] text-[#B45309]'
                                                            }`}
                                                        >
                                                            {item.review.is_approved
                                                                ? 'Tayang'
                                                                : 'Menunggu moderasi'}
                                                        </span>
                                                    </div>
                                                    {item.review.title && (
                                                        <div className="mt-2 font-bold text-[#19222A]">
                                                            {item.review.title}
                                                        </div>
                                                    )}
                                                    <p className="mt-1 leading-relaxed text-[#46515B]">
                                                        {item.review.body}
                                                    </p>
                                                </div>
                                            ) : reviewItemId === item.id ? (
                                                <form
                                                    onSubmit={(event) => submitReview(event, item.id)}
                                                    className="mt-3 space-y-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-4"
                                                >
                                                    <div className="flex items-center justify-between">
                                                        <span className="text-xs font-bold text-[#19222A]">
                                                            Tulis Ulasan Produk
                                                        </span>
                                                        <button
                                                            type="button"
                                                            onClick={() => setReviewItemId(null)}
                                                            className="text-[11px] font-semibold text-[#797F85] hover:text-[#19222A]"
                                                        >
                                                            Batal
                                                        </button>
                                                    </div>

                                                    <div>
                                                        <label className="block text-[11px] font-semibold text-[#46515B]">
                                                            Rating ({rating}/5 Bintang)
                                                        </label>
                                                        <div className="mt-1.5 flex items-center gap-1">
                                                            {[1, 2, 3, 4, 5].map((value) => (
                                                                <button
                                                                    key={value}
                                                                    type="button"
                                                                    onClick={() => setRating(value)}
                                                                    aria-label={`Rating ${value}`}
                                                                    className={`rounded-md p-1 transition ${
                                                                        value <= rating
                                                                            ? 'text-amber-500'
                                                                            : 'text-gray-300 hover:text-amber-300'
                                                                    }`}
                                                                >
                                                                    <Star className="h-5 w-5 fill-current" />
                                                                </button>
                                                            ))}
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <label className="block text-[11px] font-semibold text-[#46515B]">
                                                            Judul Ulasan (Opsional)
                                                        </label>
                                                        <input
                                                            value={reviewTitle}
                                                            onChange={(event) =>
                                                                setReviewTitle(event.target.value)
                                                            }
                                                            placeholder="mis. Unit mulus, performa sangat lancar"
                                                            className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs text-[#19222A] placeholder:text-[#9CA3AF] focus:border-[#006DEA] focus:outline-none"
                                                        />
                                                    </div>

                                                    <div>
                                                        <label className="block text-[11px] font-semibold text-[#46515B]">
                                                            Ulasan Anda
                                                        </label>
                                                        <textarea
                                                            required
                                                            value={reviewBody}
                                                            onChange={(event) =>
                                                                setReviewBody(event.target.value)
                                                            }
                                                            placeholder="Bagikan pengalaman Anda mengenai kondisi unit, pengemasan, dan layanan..."
                                                            className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs text-[#19222A] placeholder:text-[#9CA3AF] focus:border-[#006DEA] focus:outline-none"
                                                            rows={3}
                                                        />
                                                    </div>

                                                    <div className="flex items-center justify-end gap-2 pt-1">
                                                        <button
                                                            type="button"
                                                            onClick={() => setReviewItemId(null)}
                                                            className="rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-[11px] font-bold text-[#46515B] hover:border-[#CBD5E1]"
                                                        >
                                                            Batal
                                                        </button>
                                                        <button
                                                            type="submit"
                                                            className="rounded-full bg-[#006DEA] px-4 py-2 text-[11px] font-bold text-white hover:bg-[#0050BD]"
                                                        >
                                                            Kirim Ulasan
                                                        </button>
                                                    </div>
                                                </form>
                                            ) : (
                                                <button
                                                    type="button"
                                                    onClick={() => setReviewItemId(item.id)}
                                                    className="mt-3 inline-flex items-center gap-1.5 rounded-full border border-[#006DEA] px-3.5 py-1.5 text-[11px] font-bold text-[#006DEA] hover:bg-[#E6F4FF]"
                                                >
                                                    <Star className="h-3.5 w-3.5" /> Tulis Ulasan
                                                </button>
                                            ))}
                                    </div>
                                ))}
                            </div>
                        </div>

                        {order.shipment && (
                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h2 className="flex items-center gap-2 text-base font-bold text-[#19222A]">
                                        <Truck className="h-5 w-5 text-[#006DEA]" /> Pengiriman &amp; Resi
                                    </h2>
                                    {order.shipment.tracking_status && (
                                        <span className="rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]">
                                            {order.shipment.tracking_status}
                                        </span>
                                    )}
                                </div>
                                <p className="mt-2 text-[#797F85]">
                                    Kurir: <strong className="uppercase">{order.shipment.courier}</strong>{' '}
                                    {order.shipment.service} · Resi:{' '}
                                    <strong className="text-[#19222A]">
                                        {order.shipment.tracking_number || '-'}
                                    </strong>
                                </p>

                                {order.shipment.tracking_payload?.manifest &&
                                    order.shipment.tracking_payload.manifest.length > 0 && (
                                        <div className="mt-4 space-y-3 border-l-2 border-[#E3E8EE] pl-4">
                                            {order.shipment.tracking_payload.manifest.map((item, index) => (
                                                <div key={index} className="relative">
                                                    <span
                                                        className={`absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full ${
                                                            index === 0 ? 'bg-[#006DEA]' : 'bg-[#CBD5E1]'
                                                        }`}
                                                    />
                                                    <div className="font-semibold text-[#19222A]">
                                                        {item.manifest_description || 'Pembaruan pengiriman'}
                                                    </div>
                                                    <div className="mt-0.5 text-[11px] text-[#797F85]">
                                                        {[item.city_name, item.manifest_date, item.manifest_time]
                                                            .filter(Boolean)
                                                            .join(' · ')}
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                            </div>
                        )}
                    </div>

                    <div className="space-y-4 md:col-span-5">
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs">
                            <h2 className="text-base font-bold text-[#19222A]">Rincian Biaya</h2>
                            <div className="mt-3 space-y-2">
                                <div className="flex justify-between">
                                    <span className="text-[#797F85]">Subtotal</span>
                                    <span>{formatRupiah(order.subtotal_amount)}</span>
                                </div>
                                {order.discount_amount > 0 && (
                                    <div className="flex justify-between text-[#1C832A]">
                                        <span>Diskon</span>
                                        <span>-{formatRupiah(order.discount_amount)}</span>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <span className="text-[#797F85]">Ongkir</span>
                                    <span>
                                        {formatRupiah(order.shipping_amount - order.shipping_subsidy_amount)}
                                    </span>
                                </div>
                                {order.insurance_amount > 0 && (
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">Asuransi</span>
                                        <span>{formatRupiah(order.insurance_amount)}</span>
                                    </div>
                                )}
                                {order.packing_amount > 0 && (
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">Packing Tambahan</span>
                                        <span>{formatRupiah(order.packing_amount)}</span>
                                    </div>
                                )}
                                <div className="flex justify-between border-t border-[#E3E8EE] pt-3 text-sm font-bold">
                                    <span>Total Bayar</span>
                                    <span className="text-[#006DEA]">{formatRupiah(order.grand_total)}</span>
                                </div>
                            </div>
                        </div>

                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs">
                            <h2 className="flex items-center gap-2 text-sm font-bold text-[#19222A]">
                                <ShieldCheck className="h-4 w-4 text-[#006DEA]" /> Riwayat Status
                            </h2>
                            <ul className="mt-3 space-y-2.5">
                                {order.histories.map((h, idx) => (
                                    <li key={idx} className="border-l-2 border-[#006DEA] pl-3">
                                        <div className="font-bold text-[#19222A]">{h.to_status_label}</div>
                                        {h.notes && <div className="text-[#797F85]">{h.notes}</div>}
                                        <div className="text-[10px] text-[#797F85]">{h.created_at}</div>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <Link
                            href="/toko"
                            className="block rounded-full border border-[#006DEA] py-2.5 text-center text-xs font-bold text-[#006DEA]"
                        >
                            Kembali ke Toko Online
                        </Link>
                    </div>
                </div>
            </div>
        </SiteLayout>
    );
}
