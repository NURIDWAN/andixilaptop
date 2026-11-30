import { Link, router, useForm, usePage } from '@inertiajs/react';
import { LogOut, ShieldCheck, Trash2 } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah } from '@/lib/format';
import { ProductData, SharedPageProps } from '@/types/storefront';

interface AccountDashboardProps {
    orders: Array<{
        order_number: string;
        status: string;
        status_label: string;
        grand_total: number;
        items_count: number;
        created_at?: string | null;
    }>;
    warranties: Array<{
        id: number;
        serial_number: string;
        product_name: string;
        warranty_type_label: string;
        status_label: string;
        starts_at?: string | null;
        ends_at?: string | null;
        is_active: boolean;
        claims: Array<{ claim_number: string; status_label: string; created_at?: string | null }>;
    }>;
    addresses: Array<{
        id: number;
        label: string;
        recipient_name: string;
        phone: string;
        city_name: string;
        district_name: string;
        address_line: string;
    }>;
    wishlistProducts: ProductData[];
}

export default function AccountDashboard({
    orders,
    warranties,
    addresses,
    wishlistProducts,
}: AccountDashboardProps) {
    const { auth } = usePage<SharedPageProps>().props;
    const [tab, setTab] = useState<'orders' | 'warranties' | 'addresses' | 'wishlist'>('orders');
    const [claimWarrantyId, setClaimWarrantyId] = useState<number | null>(null);

    const claimForm = useForm({
        issue_description: '',
    });

    const addressForm = useForm({
        label: '',
        recipient_name: auth.user?.name || '',
        phone: auth.user?.phone || '',
        province_name: '',
        city_name: '',
        district_name: '',
        postal_code: '',
        address_line: '',
        is_default: false,
    });

    const submitClaim = (e: FormEvent, warrantyId: number) => {
        e.preventDefault();
        claimForm.post(`/akun/garansi/${warrantyId}/klaim`, {
            onSuccess: () => {
                claimForm.reset();
                setClaimWarrantyId(null);
            },
        });
    };

    const submitAddress = (e: FormEvent) => {
        e.preventDefault();
        addressForm.post('/akun/alamat', {
            onSuccess: () => addressForm.reset(),
        });
    };

    return (
        <SiteLayout variant="store">
            <SeoHead title="Akun Saya" noindex />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-6">
                    <div>
                        <h1 className="text-xl font-bold text-[#19222A]">Halo, {auth.user?.name}</h1>
                        <p className="text-xs text-[#797F85]">{auth.user?.email}</p>
                    </div>
                    <button
                        type="button"
                        onClick={() => router.post('/keluar')}
                        className="inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-bold text-[#D33534]"
                    >
                        <LogOut className="h-3.5 w-3.5" /> Keluar
                    </button>
                </div>

                <div className="mt-6 flex flex-wrap gap-2">
                    {[
                        ['orders', `Riwayat Pesanan (${orders.length})`],
                        ['warranties', `Garansi Saya (${warranties.length})`],
                        ['addresses', `Buku Alamat (${addresses.length})`],
                        ['wishlist', `Wishlist (${wishlistProducts.length})`],
                    ].map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setTab(key as typeof tab)}
                            className={`rounded-full px-5 py-2 text-xs font-bold ${
                                tab === key
                                    ? 'bg-[#006DEA] text-white'
                                    : 'border border-[#E3E8EE] bg-white text-[#797F85]'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                <div className="mt-5">
                    {tab === 'orders' && (
                        <div className="space-y-3">
                            {orders.length === 0 ? (
                                <div className="rounded-2xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                    Belum ada pesanan.
                                </div>
                            ) : (
                                orders.map((o) => (
                                    <div
                                        key={o.order_number}
                                        className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                    >
                                        <div>
                                            <div className="text-sm font-bold text-[#19222A]">
                                                {o.order_number}
                                            </div>
                                            <div className="mt-0.5 text-[#797F85]">
                                                {o.created_at} · {o.items_count} item
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-3">
                                            <span className="rounded-full bg-[#E6F4FF] px-3 py-1 font-bold text-[#006DEA]">
                                                {o.status_label}
                                            </span>
                                            <strong className="text-sm">{formatRupiah(o.grand_total)}</strong>
                                            <Link
                                                href={`/pesanan/${o.order_number}`}
                                                className="rounded-full border border-[#006DEA] px-4 py-1.5 font-bold text-[#006DEA]"
                                            >
                                                Detail
                                            </Link>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {tab === 'warranties' && (
                        <div className="space-y-4">
                            {warranties.length === 0 ? (
                                <div className="rounded-2xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                    Belum ada unit bergaransi terdaftar.
                                </div>
                            ) : (
                                warranties.map((w) => (
                                    <div
                                        key={w.id}
                                        className="rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-3">
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <ShieldCheck className="h-4 w-4 text-[#006DEA]" />
                                                    <strong className="text-sm text-[#19222A]">
                                                        {w.product_name}
                                                    </strong>
                                                </div>
                                                <div className="mt-1 text-[#797F85]">
                                                    SN: <strong>{w.serial_number}</strong> ·{' '}
                                                    {w.warranty_type_label} · {w.starts_at} s.d. {w.ends_at}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <span className="rounded-full bg-[#E2EEDB] px-3 py-1 font-bold text-[#1C832A]">
                                                    {w.status_label}
                                                </span>
                                                {w.is_active && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setClaimWarrantyId(
                                                                claimWarrantyId === w.id ? null : w.id,
                                                            )
                                                        }
                                                        className="rounded-full bg-[#006DEA] px-4 py-1.5 font-bold text-white"
                                                    >
                                                        Ajukan Klaim
                                                    </button>
                                                )}
                                            </div>
                                        </div>

                                        {claimWarrantyId === w.id && (
                                            <form
                                                onSubmit={(e) => submitClaim(e, w.id)}
                                                className="mt-4 space-y-3 border-t border-[#E3E8EE] pt-4"
                                            >
                                                <textarea
                                                    required
                                                    rows={3}
                                                    value={claimForm.data.issue_description}
                                                    onChange={(e) =>
                                                        claimForm.setData('issue_description', e.target.value)
                                                    }
                                                    placeholder="Jelaskan kendala perangkat secara detail (minimal 15 karakter)..."
                                                    className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-xs"
                                                />
                                                <button
                                                    type="submit"
                                                    disabled={claimForm.processing}
                                                    className="rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white"
                                                >
                                                    Kirim Pengajuan Klaim
                                                </button>
                                            </form>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {tab === 'addresses' && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div className="space-y-3 lg:col-span-6">
                                {addresses.map((a) => (
                                    <div
                                        key={a.id}
                                        className="flex items-start justify-between rounded-2xl border border-[#E3E8EE] bg-white p-4 text-xs"
                                    >
                                        <div>
                                            <div className="font-bold text-[#19222A]">
                                                {a.label} — {a.recipient_name} ({a.phone})
                                            </div>
                                            <div className="mt-1 text-[#797F85]">
                                                {a.address_line}, {a.district_name}, {a.city_name}
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => router.delete(`/akun/alamat/${a.id}`)}
                                            className="text-[#D33534]"
                                            aria-label="Hapus alamat"
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>

                            <form
                                onSubmit={submitAddress}
                                className="space-y-3 rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs lg:col-span-6"
                            >
                                <h2 className="text-sm font-bold">Tambah Alamat Baru</h2>
                                <div className="grid grid-cols-2 gap-3">
                                    <input
                                        type="text"
                                        required
                                        placeholder="Label (Rumah/Kantor)"
                                        value={addressForm.data.label}
                                        onChange={(e) => addressForm.setData('label', e.target.value)}
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                    <input
                                        type="text"
                                        required
                                        placeholder="Penerima"
                                        value={addressForm.data.recipient_name}
                                        onChange={(e) =>
                                            addressForm.setData('recipient_name', e.target.value)
                                        }
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                    <input
                                        type="text"
                                        required
                                        placeholder="Telepon"
                                        value={addressForm.data.phone}
                                        onChange={(e) => addressForm.setData('phone', e.target.value)}
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                    <input
                                        type="text"
                                        required
                                        placeholder="Kode Pos"
                                        value={addressForm.data.postal_code}
                                        onChange={(e) => addressForm.setData('postal_code', e.target.value)}
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                    <input
                                        type="text"
                                        required
                                        placeholder="Provinsi"
                                        value={addressForm.data.province_name}
                                        onChange={(e) =>
                                            addressForm.setData('province_name', e.target.value)
                                        }
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                    <input
                                        type="text"
                                        required
                                        placeholder="Kota / Kabupaten"
                                        value={addressForm.data.city_name}
                                        onChange={(e) => addressForm.setData('city_name', e.target.value)}
                                        className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                    />
                                </div>
                                <input
                                    type="text"
                                    required
                                    placeholder="Kecamatan"
                                    value={addressForm.data.district_name}
                                    onChange={(e) => addressForm.setData('district_name', e.target.value)}
                                    className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                />
                                <textarea
                                    required
                                    rows={2}
                                    placeholder="Alamat Lengkap"
                                    value={addressForm.data.address_line}
                                    onChange={(e) => addressForm.setData('address_line', e.target.value)}
                                    className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                />
                                <button
                                    type="submit"
                                    className="rounded-full bg-[#006DEA] px-5 py-2.5 font-bold text-white"
                                >
                                    Simpan Alamat
                                </button>
                            </form>
                        </div>
                    )}

                    {tab === 'wishlist' && (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {wishlistProducts.map((p, idx) => (
                                <ProductCard key={p.id} product={p} index={idx} />
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </SiteLayout>
    );
}
