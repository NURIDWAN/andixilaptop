import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, MapPin, ShieldCheck, Truck } from 'lucide-react';
import { FormEvent, useEffect, useRef, useState } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl, formatRupiah } from '@/lib/format';
import { CartSummaryData, SharedPageProps } from '@/types/storefront';

interface AddressItem {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    province_name: string;
    city_name: string;
    district_name: string;
    postal_code: string;
    rajaongkir_destination_id?: string | null;
    address_line: string;
}

interface DestinationItem {
    id: string;
    label: string;
    province: string;
    city: string;
    district: string;
    postal_code?: string | null;
}

interface ShippingRateItem {
    courier_code: string;
    courier_name: string;
    service_code: string;
    service_name: string;
    cost: number;
    etd: string;
}

interface CheckoutProps {
    cart: CartSummaryData;
    addresses: AddressItem[];
    shippingConfig: {
        pickup_enabled: boolean;
        extra_packing_fee: number;
        insurance_estimate: number;
        total_weight_grams: number;
        active_couriers: string[];
        gateway_fee_bearer: string;
        gateway_fee_flat: number;
    };
    paymentConfig: {
        gateway_enabled: boolean;
        manual_enabled: boolean;
        gateway_driver: string;
        manual_bank_name: string;
        manual_bank_account_number: string;
        manual_bank_account_holder: string;
    };
}

export default function CheckoutIndex({ cart, addresses, shippingConfig, paymentConfig }: CheckoutProps) {
    const { auth, store } = usePage<SharedPageProps>().props;
    const defaultAddr = addresses[0];

    const [destQuery, setDestQuery] = useState(
        defaultAddr ? `${defaultAddr.district_name}, ${defaultAddr.city_name}` : '',
    );
    const [destinations, setDestinations] = useState<DestinationItem[]>([]);
    const [showDestinations, setShowDestinations] = useState(false);
    const skipDestSearchRef = useRef(Boolean(defaultAddr));
    const destWrapperRef = useRef<HTMLDivElement>(null);
    const [rates, setRates] = useState<ShippingRateItem[]>([]);
    const [ratesFailed, setRatesFailed] = useState(false);
    const [loadingRates, setLoadingRates] = useState(false);

    const paymentOptions: Array<{ value: 'gateway' | 'manual'; label: string }> = [];
    if (paymentConfig.gateway_enabled) {
        const gatewayLabel =
            paymentConfig.gateway_driver === 'qrisly'
                ? 'Pembayaran Otomatis (QRIS Dinamis)'
                : 'Pembayaran Otomatis (Midtrans: VA, QRIS, E-Wallet, Kartu)';
        paymentOptions.push({ value: 'gateway', label: gatewayLabel });
    }
    if (paymentConfig.manual_enabled) {
        paymentOptions.push({
            value: 'manual',
            label: 'Transfer Bank Manual (Upload Bukti & Konfirmasi Admin)',
        });
    }

    const form = useForm({
        fulfillment_type: shippingConfig.pickup_enabled ? 'pickup' : 'delivery',
        payment_method: paymentOptions[0]?.value ?? '',
        sender_name: '',
        payment_proof: null as File | null,
        guest_name: auth.user?.name || defaultAddr?.recipient_name || '',
        guest_email: auth.user?.email || '',
        guest_phone: auth.user?.phone || defaultAddr?.phone || '',
        address: {
            recipient_name: defaultAddr?.recipient_name || auth.user?.name || '',
            phone: defaultAddr?.phone || auth.user?.phone || '',
            province_name: defaultAddr?.province_name || '',
            city_name: defaultAddr?.city_name || '',
            district_name: defaultAddr?.district_name || '',
            postal_code: defaultAddr?.postal_code || '',
            rajaongkir_destination_id: defaultAddr?.rajaongkir_destination_id || '',
            address_line: defaultAddr?.address_line || '',
        },
        courier: '',
        service: '',
        use_extra_packing: false,
        notes: '',
    });

    // Close destination dropdown when clicking outside
    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (destWrapperRef.current && !destWrapperRef.current.contains(event.target as Node)) {
                setShowDestinations(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // Debounced destination autocomplete (SH-02)
    useEffect(() => {
        if (skipDestSearchRef.current) {
            skipDestSearchRef.current = false;
            return;
        }

        if (form.data.fulfillment_type !== 'delivery' || destQuery.trim().length < 3) {
            return;
        }

        const timer = setTimeout(async () => {
            try {
                const res = await fetch(
                    `/api/shipping/destinations?q=${encodeURIComponent(destQuery.trim())}`,
                );
                if (res.ok) {
                    const data = (await res.json()) as { destinations: DestinationItem[] };
                    const items = data.destinations ?? [];
                    setDestinations(items);
                    setShowDestinations(items.length > 0);
                }
            } catch {
                // ignore
            }
        }, 350);

        return () => clearTimeout(timer);
    }, [destQuery, form.data.fulfillment_type]);

    // Fetch RajaOngkir rates when destination selected
    const loadShippingRates = async (destinationId: string) => {
        if (!destinationId) return;
        setLoadingRates(true);
        setRatesFailed(false);
        try {
            const csrf =
                document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content || '';
            const res = await fetch('/api/shipping/rates', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ destination_id: destinationId }),
            });
            if (res.ok) {
                const data = (await res.json()) as { rates: ShippingRateItem[]; failed: boolean };
                setRates(data.rates ?? []);
                setRatesFailed(Boolean(data.failed));
                if (data.rates?.length > 0) {
                    form.setData((prev) => ({
                        ...prev,
                        courier: data.rates[0].courier_code,
                        service: data.rates[0].service_code,
                    }));
                }
            } else {
                setRatesFailed(true);
            }
        } catch {
            setRatesFailed(true);
        } finally {
            setLoadingRates(false);
        }
    };

    useEffect(() => {
        if (
            form.data.fulfillment_type !== 'delivery' ||
            !form.data.address.rajaongkir_destination_id ||
            rates.length > 0 ||
            loadingRates
        ) {
            return;
        }

        const destinationId = form.data.address.rajaongkir_destination_id;
        const timer = window.setTimeout(() => {
            void loadShippingRates(destinationId);
        }, 0);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.data.fulfillment_type, form.data.address.rajaongkir_destination_id]);

    const selectDestination = (dest: DestinationItem) => {
        skipDestSearchRef.current = true;
        setDestQuery(dest.label);
        setDestinations([]);
        setShowDestinations(false);
        form.setData('address', {
            ...form.data.address,
            province_name: dest.province,
            city_name: dest.city,
            district_name: dest.district,
            postal_code: dest.postal_code || '',
            rajaongkir_destination_id: dest.id,
        });
        loadShippingRates(dest.id);
    };

    const selectSavedAddress = (addr: AddressItem) => {
        skipDestSearchRef.current = true;
        setDestQuery(`${addr.district_name}, ${addr.city_name}`);
        setDestinations([]);
        setShowDestinations(false);
        form.setData('address', {
            recipient_name: addr.recipient_name,
            phone: addr.phone,
            province_name: addr.province_name,
            city_name: addr.city_name,
            district_name: addr.district_name,
            postal_code: addr.postal_code,
            rajaongkir_destination_id: addr.rajaongkir_destination_id || '',
            address_line: addr.address_line,
        });
        if (addr.rajaongkir_destination_id) {
            loadShippingRates(addr.rajaongkir_destination_id);
        }
    };

    const selectedRate = rates.find(
        (r) => r.courier_code === form.data.courier && r.service_code === form.data.service,
    );
    const shippingEstimate = form.data.fulfillment_type === 'pickup' ? 0 : (selectedRate?.cost ?? 0);
    const insuranceEstimate =
        form.data.fulfillment_type === 'pickup' ? 0 : shippingConfig.insurance_estimate;
    const packingEstimate =
        form.data.fulfillment_type === 'delivery' && form.data.use_extra_packing
            ? shippingConfig.extra_packing_fee
            : 0;
    const feeEstimate =
        form.data.payment_method === 'gateway' && shippingConfig.gateway_fee_bearer === 'customer'
            ? shippingConfig.gateway_fee_flat
            : 0;
    const estimatedGrandTotal =
        cart.total_after_discount + shippingEstimate + insuranceEstimate + packingEstimate + feeEstimate;

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/checkout', {
            forceFormData: true,
        });
    };

    return (
        <SiteLayout variant="checkout">
            <SeoHead title="Pengiriman & Pembayaran" noindex />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-bold text-[#19222A]">Pengiriman &amp; Pembayaran</h1>
                    <div className="flex items-center gap-3 text-xs font-semibold">
                        <span className="inline-flex items-center gap-1.5 text-[#1C832A]">
                            <CheckCircle2 className="h-5 w-5" /> Keranjang
                        </span>
                        <span className="text-[#C8CBCD]">——</span>
                        <span className="inline-flex items-center gap-1.5 text-[#006DEA]">
                            <span className="flex h-6 w-6 items-center justify-center rounded-full bg-[#006DEA] text-white">
                                2
                            </span>
                            Pengiriman &amp; Bayar
                        </span>
                        <span className="text-[#C8CBCD]">——</span>
                        <span className="inline-flex items-center gap-1.5 text-[#797F85]">
                            <span className="flex h-6 w-6 items-center justify-center rounded-full border border-[#C8CBCD]">
                                3
                            </span>
                            Pesanan Selesai
                        </span>
                    </div>
                </div>

                <form onSubmit={handleSubmit} className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="space-y-5 lg:col-span-8">
                        {/* Buyer Contact */}
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <h2 className="text-base font-bold text-[#19222A]">Data Pemesan</h2>
                            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div>
                                    <label className="text-xs font-semibold">Nama Lengkap</label>
                                    <input
                                        type="text"
                                        required
                                        value={form.data.guest_name}
                                        onChange={(e) => form.setData('guest_name', e.target.value)}
                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold">Email (Untuk Invoice &amp; Lacak)</label>
                                    <input
                                        type="email"
                                        required
                                        value={form.data.guest_email}
                                        onChange={(e) => form.setData('guest_email', e.target.value)}
                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                    />
                                </div>
                                <div>
                                    <label className="text-xs font-semibold">Nomor WhatsApp</label>
                                    <input
                                        type="text"
                                        required
                                        value={form.data.guest_phone}
                                        onChange={(e) => form.setData('guest_phone', e.target.value)}
                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                    />
                                </div>
                            </div>
                        </div>

                        {/* Fulfillment Type */}
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <div className="flex items-center gap-2 text-base font-bold text-[#19222A]">
                                <Truck className="h-5 w-5 text-[#006DEA]" />
                                Pilih Metode Pengiriman
                            </div>

                            <div className="mt-4 space-y-3">
                                {shippingConfig.pickup_enabled && (
                                    <label
                                        className={`flex cursor-pointer items-center justify-between rounded-2xl border p-4 transition ${
                                            form.data.fulfillment_type === 'pickup'
                                                ? 'border-[#006DEA] bg-[#E6F4FF]'
                                                : 'border-[#E3E8EE]'
                                        }`}
                                    >
                                        <div className="flex items-center gap-3">
                                            <input
                                                type="radio"
                                                name="fulfillment_type"
                                                checked={form.data.fulfillment_type === 'pickup'}
                                                onChange={() => form.setData('fulfillment_type', 'pickup')}
                                            />
                                            <div>
                                                <div className="text-sm font-bold text-[#19222A]">
                                                    Ambil di Workshop (Pickup)
                                                </div>
                                                <div className="text-xs text-[#797F85]">{store.address}</div>
                                            </div>
                                        </div>
                                        <span className="text-xs font-bold text-[#1C832A]">GRATIS</span>
                                    </label>
                                )}

                                <label
                                    className={`flex cursor-pointer items-center justify-between rounded-2xl border p-4 transition ${
                                        form.data.fulfillment_type === 'delivery'
                                            ? 'border-[#006DEA] bg-[#E6F4FF]'
                                            : 'border-[#E3E8EE]'
                                    }`}
                                >
                                    <div className="flex items-center gap-3">
                                        <input
                                            type="radio"
                                            name="fulfillment_type"
                                            checked={form.data.fulfillment_type === 'delivery'}
                                            onChange={() => form.setData('fulfillment_type', 'delivery')}
                                        />
                                        <div>
                                            <div className="text-sm font-bold text-[#19222A]">
                                                Kirim via Kurir Nasional (Berasuransi)
                                            </div>
                                            <div className="text-xs text-[#797F85]">
                                                Total berat kirim: {shippingConfig.total_weight_grams} gram
                                            </div>
                                        </div>
                                    </div>
                                    <span className="text-xs font-semibold text-[#006DEA]">Real-Time</span>
                                </label>
                            </div>

                            {form.data.fulfillment_type === 'delivery' && (
                                <div className="mt-5 space-y-4 border-t border-[#E3E8EE] pt-5">
                                    {addresses.length > 0 && (
                                        <div>
                                            <div className="text-xs font-bold text-[#19222A]">
                                                Gunakan Alamat Tersimpan
                                            </div>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                {addresses.map((addr) => (
                                                    <button
                                                        key={addr.id}
                                                        type="button"
                                                        onClick={() => selectSavedAddress(addr)}
                                                        className="rounded-full border border-[#E3E8EE] px-3 py-1 text-xs font-semibold hover:border-[#006DEA]"
                                                    >
                                                        {addr.label} ({addr.city_name})
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div>
                                            <label className="text-xs font-semibold">Nama Penerima</label>
                                            <input
                                                type="text"
                                                required
                                                value={form.data.address.recipient_name}
                                                onChange={(e) =>
                                                    form.setData('address', {
                                                        ...form.data.address,
                                                        recipient_name: e.target.value,
                                                    })
                                                }
                                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                            />
                                        </div>
                                        <div>
                                            <label className="text-xs font-semibold">Telepon Penerima</label>
                                            <input
                                                type="text"
                                                required
                                                value={form.data.address.phone}
                                                onChange={(e) =>
                                                    form.setData('address', {
                                                        ...form.data.address,
                                                        phone: e.target.value,
                                                    })
                                                }
                                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                            />
                                        </div>
                                    </div>

                                    <div ref={destWrapperRef} className="relative">
                                        <label className="text-xs font-semibold">
                                            Cari Kecamatan / Kota / Kode Pos Tujuan (RajaOngkir)
                                        </label>
                                        <div className="mt-1 flex items-center gap-2 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2">
                                            <MapPin className="h-4 w-4 text-[#006DEA]" />
                                            <input
                                                type="text"
                                                value={destQuery}
                                                onChange={(e) => {
                                                    const next = e.target.value;
                                                    skipDestSearchRef.current = false;
                                                    setDestQuery(next);
                                                    if (next.trim().length < 3) {
                                                        setDestinations([]);
                                                        setShowDestinations(false);
                                                    }
                                                }}
                                                onKeyDown={(e) => {
                                                    if (e.key === 'Escape') {
                                                        setShowDestinations(false);
                                                    }
                                                }}
                                                placeholder="Ketik minimal 3 huruf, mis. Beji Depok atau 16424..."
                                                className="w-full bg-transparent text-xs outline-none"
                                            />
                                        </div>
                                        {showDestinations && destinations.length > 0 && (
                                            <div className="absolute z-30 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-[#E3E8EE] bg-white shadow-lg">
                                                {destinations.map((d) => (
                                                    <button
                                                        key={d.id}
                                                        type="button"
                                                        onClick={() => selectDestination(d)}
                                                        className="block w-full px-4 py-2 text-left text-xs hover:bg-[#E6F4FF]"
                                                    >
                                                        {d.label}
                                                    </button>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    <div>
                                        <label className="text-xs font-semibold">Alamat Lengkap</label>
                                        <textarea
                                            rows={2}
                                            required
                                            value={form.data.address.address_line}
                                            onChange={(e) =>
                                                form.setData('address', {
                                                    ...form.data.address,
                                                    address_line: e.target.value,
                                                })
                                            }
                                            placeholder="Nama jalan, nomor rumah, RT/RW, patokan..."
                                            className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                        />
                                    </div>

                                    {/* Courier Rates */}
                                    <div>
                                        <div className="text-xs font-bold text-[#19222A]">Layanan Kurir</div>
                                        {loadingRates && (
                                            <p className="mt-2 text-xs text-[#797F85]">
                                                Menghitung tarif ongkos kirim...
                                            </p>
                                        )}
                                        {ratesFailed && (
                                            <div className="mt-2 rounded-xl bg-[#FFE6E6] p-3 text-xs text-[#D33534]">
                                                Layanan cek ongkir sementara tidak merespons. Anda tetap bisa
                                                memilih Ambil di Toko atau hubungi{' '}
                                                <a
                                                    href={buildWhatsappUrl(
                                                        store.whatsapp,
                                                        'Halo Andixi, saya butuh bantuan cek ongkir manual.',
                                                    )}
                                                    className="underline font-bold"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    WhatsApp kami
                                                </a>
                                                .
                                            </div>
                                        )}
                                        {rates.length > 0 && (
                                            <div className="mt-2 space-y-2">
                                                {rates.map((r) => (
                                                    <label
                                                        key={`${r.courier_code}-${r.service_code}`}
                                                        className={`flex cursor-pointer items-center justify-between rounded-xl border p-3 text-xs ${
                                                            form.data.courier === r.courier_code &&
                                                            form.data.service === r.service_code
                                                                ? 'border-[#006DEA] bg-[#E6F4FF]'
                                                                : 'border-[#E3E8EE]'
                                                        }`}
                                                    >
                                                        <div className="flex items-center gap-2.5">
                                                            <input
                                                                type="radio"
                                                                name="shipping_rate"
                                                                checked={
                                                                    form.data.courier === r.courier_code &&
                                                                    form.data.service === r.service_code
                                                                }
                                                                onChange={() => {
                                                                    form.setData((prev) => ({
                                                                        ...prev,
                                                                        courier: r.courier_code,
                                                                        service: r.service_code,
                                                                    }));
                                                                }}
                                                            />
                                                            <div>
                                                                <span className="font-bold uppercase">
                                                                    {r.courier_code} {r.service_name}
                                                                </span>
                                                                <span className="ml-2 text-[#797F85]">
                                                                    Estimasi {r.etd}
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <span className="font-bold text-[#006DEA]">
                                                            {formatRupiah(r.cost)}
                                                        </span>
                                                    </label>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    <label className="flex items-center justify-between rounded-xl border border-[#E3E8EE] p-3 text-xs">
                                        <span>
                                            Tambahkan Packing Kayu / Bubble Wrap Ganda (Opsional)
                                        </span>
                                        <span className="flex items-center gap-2 font-bold">
                                            +{formatRupiah(shippingConfig.extra_packing_fee)}
                                            <input
                                                type="checkbox"
                                                checked={form.data.use_extra_packing}
                                                onChange={(e) =>
                                                    form.setData('use_extra_packing', e.target.checked)
                                                }
                                            />
                                        </span>
                                    </label>
                                </div>
                            )}
                        </div>

                        {/* Items & Notes */}
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <h2 className="text-base font-bold text-[#19222A]">
                                Ringkasan Barang ({cart.items.length} Produk)
                            </h2>
                            <div className="mt-3 divide-y divide-[#E3E8EE]">
                                {cart.items.map((item) => (
                                    <div key={item.id} className="flex justify-between py-2.5 text-xs">
                                        <span>
                                            {item.quantity}x <strong>{item.product_name}</strong> (
                                            {item.variant_label})
                                        </span>
                                        <span className="font-bold">{formatRupiah(item.subtotal)}</span>
                                    </div>
                                ))}
                            </div>

                            <div className="mt-4">
                                <label className="text-xs font-semibold">Catatan untuk Teknisi / Kurir</label>
                                <input
                                    type="text"
                                    value={form.data.notes}
                                    onChange={(e) => form.setData('notes', e.target.value)}
                                    placeholder="Mis. Tolong instal aplikasi standar sebelum dikirim..."
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                />
                            </div>
                        </div>
                    </div>

                    {/* Payment Summary */}
                    <aside className="space-y-4 lg:col-span-4">
                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <h2 className="text-base font-bold text-[#19222A]">Ringkasan Pembayaran</h2>

                            <div className="mt-4 space-y-2.5 text-xs">
                                <div className="flex justify-between">
                                    <span className="text-[#797F85]">Subtotal</span>
                                    <span>{formatRupiah(cart.subtotal)}</span>
                                </div>
                                {cart.discount_amount > 0 && (
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">
                                            Diskon ({cart.voucher?.code})
                                        </span>
                                        <span className="font-semibold text-[#1C832A]">
                                            -{formatRupiah(cart.discount_amount)}
                                        </span>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <span className="text-[#797F85]">Ongkos Kirim</span>
                                    <span>
                                        {form.data.fulfillment_type === 'pickup'
                                            ? 'GRATIS'
                                            : formatRupiah(shippingEstimate)}
                                    </span>
                                </div>
                                {insuranceEstimate > 0 && (
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">Asuransi Wajib Laptop</span>
                                        <span>{formatRupiah(insuranceEstimate)}</span>
                                    </div>
                                )}
                                {packingEstimate > 0 && (
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">Packing Tambahan</span>
                                        <span>{formatRupiah(packingEstimate)}</span>
                                    </div>
                                )}
                            </div>

                            <div className="mt-4 border-t border-[#E3E8EE] pt-4">
                                <label
                                    htmlFor="payment_method"
                                    className="block text-xs font-bold text-[#19222A]"
                                >
                                    Metode Pembayaran
                                </label>
                                {paymentOptions.length > 0 ? (
                                    <select
                                        id="payment_method"
                                        value={form.data.payment_method}
                                        onChange={(e) =>
                                            form.setData(
                                                'payment_method',
                                                e.target.value as 'gateway' | 'manual',
                                            )
                                        }
                                        className="mt-2 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2.5 text-xs font-semibold text-[#19222A] focus:border-[#006DEA] focus:outline-none"
                                    >
                                        {paymentOptions.map((option) => (
                                            <option key={option.value} value={option.value}>
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                ) : (
                                    <div className="mt-2 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]">
                                        Semua metode pembayaran sedang dinonaktifkan oleh toko.
                                    </div>
                                )}
                                {form.errors.payment_method && (
                                    <p className="mt-1 text-[11px] text-[#C62828]">
                                        {form.errors.payment_method}
                                    </p>
                                )}

                                {form.data.payment_method === 'manual' && (
                                    <div className="mt-3 space-y-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-[11px] text-[#46515B]">
                                        {paymentConfig.manual_bank_account_number ? (
                                            <div>
                                                <div className="font-bold text-[#19222A]">
                                                    Transfer ke {paymentConfig.manual_bank_name || 'Bank'}
                                                </div>
                                                <div>
                                                    No. Rekening:{' '}
                                                    <strong>{paymentConfig.manual_bank_account_number}</strong>
                                                </div>
                                                {paymentConfig.manual_bank_account_holder && (
                                                    <div>a.n. {paymentConfig.manual_bank_account_holder}</div>
                                                )}
                                            </div>
                                        ) : (
                                            <div className="font-semibold text-[#19222A]">
                                                Transfer Bank Manual (rekening tujuan dikonfirmasi di halaman pesanan).
                                            </div>
                                        )}

                                        <div>
                                            <label
                                                htmlFor="sender_name"
                                                className="block font-semibold text-[#19222A]"
                                            >
                                                Nama Pengirim / Pemilik Rekening (Opsional)
                                            </label>
                                            <input
                                                id="sender_name"
                                                type="text"
                                                value={form.data.sender_name}
                                                onChange={(e) => form.setData('sender_name', e.target.value)}
                                                placeholder="mis. Budi Santoso"
                                                className="mt-1 w-full rounded-lg border border-[#E3E8EE] bg-white px-2.5 py-1.5 text-xs text-[#19222A]"
                                            />
                                            {form.errors.sender_name && (
                                                <p className="mt-1 text-[11px] text-[#C62828]">
                                                    {form.errors.sender_name}
                                                </p>
                                            )}
                                        </div>

                                        <div>
                                            <label
                                                htmlFor="payment_proof"
                                                className="block font-semibold text-[#19222A]"
                                            >
                                                Upload Bukti Pembayaran (JPG/PNG/WEBP, maks. 5MB)
                                            </label>
                                            <input
                                                id="payment_proof"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                onChange={(e) =>
                                                    form.setData(
                                                        'payment_proof',
                                                        e.target.files?.[0] ?? null,
                                                    )
                                                }
                                                className="mt-1 w-full rounded-lg border border-[#E3E8EE] bg-white px-2 py-1 text-[11px] file:mr-2 file:rounded file:border-0 file:bg-[#E6F4FF] file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-[#006DEA]"
                                            />
                                            <p className="mt-1 text-[10px] text-[#797F85]">
                                                Opsional di sini — Anda juga dapat mengunggah atau mengganti bukti setelah pesanan dibuat.
                                            </p>
                                            {form.errors.payment_proof && (
                                                <p className="mt-1 text-[11px] text-[#C62828]">
                                                    {form.errors.payment_proof}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                )}
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t border-[#E3E8EE] pt-4">
                                <span className="text-sm font-bold">Total Tagihan</span>
                                <span className="text-2xl font-bold text-[#006DEA]">
                                    {formatRupiah(estimatedGrandTotal)}
                                </span>
                            </div>

                            {Object.keys(form.errors).length > 0 && (
                                <div className="mt-4 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]">
                                    <div className="font-bold">Periksa kembali data pesanan Anda:</div>
                                    <ul className="mt-1 list-disc pl-4">
                                        {Object.values(form.errors).map((message, idx) => (
                                            <li key={idx}>{message}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            <button
                                type="submit"
                                disabled={form.processing || paymentOptions.length === 0}
                                className="mt-5 w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60"
                            >
                                {form.processing
                                    ? 'Membuat Pesanan...'
                                    : form.data.payment_method === 'manual'
                                      ? 'Buat Pesanan & Upload Bukti →'
                                      : 'Bayar & Proses Pesanan →'}
                            </button>

                            <div className="mt-4 flex items-start gap-2 rounded-xl bg-[#E6F4FF] p-3 text-[11px] text-[#006DEA]">
                                <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0" />
                                <span>
                                    {form.data.payment_method === 'manual'
                                        ? 'Total akhir diverifikasi di server. Silakan transfer sesuai tagihan lalu unggah bukti transfer pada halaman pesanan untuk dikonfirmasi admin.'
                                        : 'Total akhir diverifikasi di server. Pembayaran otomatis diproses aman melalui payment gateway.'}
                                </span>
                            </div>
                        </div>
                    </aside>
                </form>
            </div>
        </SiteLayout>
    );
}
