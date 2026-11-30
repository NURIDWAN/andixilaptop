import { Link, useForm } from '@inertiajs/react';
import { PackageSearch } from 'lucide-react';
import { FormEvent } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah } from '@/lib/format';

interface TrackProps {
    order?: {
        order_number: string;
        status_label: string;
        grand_total: number;
        created_at?: string | null;
        shipment?: {
            courier: string;
            service: string;
            tracking_number?: string | null;
            tracking_status?: string | null;
        } | null;
    } | null;
    searched: boolean;
}

export default function TrackOrder({ order, searched }: TrackProps) {
    const form = useForm({
        order_number: '',
        contact: '',
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/lacak-pesanan');
    };

    return (
        <SiteLayout variant="store">
            <SeoHead
                title="Lacak Pesanan"
                description="Lacak status pesanan dan nomor resi Andixi Laptop tanpa perlu login."
                noindex
            />

            <div className="mx-auto max-w-[700px] px-4 py-12 sm:px-6">
                <div className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <div className="flex items-center gap-3">
                        <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]">
                            <PackageSearch className="h-5 w-5" />
                        </span>
                        <div>
                            <h1 className="text-xl font-bold text-[#19222A]">Lacak Pesanan Tanpa Login</h1>
                            <p className="text-xs text-[#797F85]">
                                Masukkan nomor pesanan beserta email atau nomor WhatsApp yang digunakan saat
                                checkout.
                            </p>
                        </div>
                    </div>

                    <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                        <div>
                            <label className="text-xs font-semibold">Nomor Pesanan</label>
                            <input
                                type="text"
                                required
                                value={form.data.order_number}
                                onChange={(e) => form.setData('order_number', e.target.value)}
                                placeholder="ANDX-20261129-XXXXXX"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs uppercase"
                            />
                        </div>
                        <div>
                            <label className="text-xs font-semibold">Email atau Nomor HP/WhatsApp</label>
                            <input
                                type="text"
                                required
                                value={form.data.contact}
                                onChange={(e) => form.setData('contact', e.target.value)}
                                placeholder="email@contoh.com atau 0812..."
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white"
                        >
                            {form.processing ? 'Mencari...' : 'Lacak Pesanan'}
                        </button>
                    </form>

                    {searched && !order && (
                        <div className="mt-5 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]">
                            Pesanan tidak ditemukan atau email/HP tidak cocok.
                        </div>
                    )}

                    {order && (
                        <div className="mt-6 rounded-2xl bg-[#E6F4FF] p-5 text-xs">
                            <div className="flex items-center justify-between">
                                <strong className="text-sm text-[#19222A]">{order.order_number}</strong>
                                <span className="rounded-full bg-[#006DEA] px-3 py-1 font-bold text-white">
                                    {order.status_label}
                                </span>
                            </div>
                            <p className="mt-2 text-[#797F85]">
                                Total: <strong>{formatRupiah(order.grand_total)}</strong> · Dibuat:{' '}
                                {order.created_at}
                            </p>
                            {order.shipment?.tracking_number && (
                                <p className="mt-1 text-[#19222A]">
                                    Resi: <strong className="uppercase">{order.shipment.courier}</strong>{' '}
                                    {order.shipment.tracking_number} ({order.shipment.tracking_status || 'Aktif'})
                                </p>
                            )}
                            <Link
                                href={`/pesanan/${order.order_number}`}
                                className="mt-4 inline-block rounded-full bg-[#006DEA] px-5 py-2 font-bold text-white"
                            >
                                Buka Detail Lengkap &amp; Invoice →
                            </Link>
                        </div>
                    )}
                </div>
            </div>
        </SiteLayout>
    );
}
