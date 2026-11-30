import { useForm } from '@inertiajs/react';
import { CheckCircle2, ShieldCheck, XCircle } from 'lucide-react';
import { FormEvent } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';

interface WarrantyCheckProps {
    prefillSerial: string;
    result?: {
        found: boolean;
        serial_number?: string;
        product_name?: string;
        warranty_type?: string;
        status?: string;
        status_label?: string;
        starts_at?: string;
        ends_at?: string;
    } | null;
    searched: boolean;
}

export default function WarrantyCheck({ prefillSerial, result, searched }: WarrantyCheckProps) {
    const form = useForm({
        serial_number: prefillSerial || '',
        verification: '',
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/cek-garansi');
    };

    return (
        <SiteLayout variant="company">
            <SeoHead
                title="Cek Garansi Produk"
                description="Verifikasi status masa berlaku garansi resmi atau garansi toko berdasarkan nomor seri perangkat Andixi Laptop."
            />

            <div className="mx-auto max-w-[680px] px-4 py-12 sm:px-6">
                <div className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <div className="flex items-center gap-3">
                        <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]">
                            <ShieldCheck className="h-6 w-6" />
                        </span>
                        <div>
                            <h1 className="text-xl font-bold text-[#19222A]">Cek Status Garansi</h1>
                            <p className="text-xs text-[#797F85]">
                                Demi privasi sesuai UU PDP, hanya informasi model &amp; masa garansi yang
                                ditampilkan.
                            </p>
                        </div>
                    </div>

                    <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Nomor Seri (SN)</label>
                            <input
                                type="text"
                                required
                                value={form.data.serial_number}
                                onChange={(e) => form.setData('serial_number', e.target.value)}
                                placeholder="Masukkan nomor seri laptop"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs uppercase"
                            />
                        </div>
                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">
                                Nomor Pesanan atau 4 Digit Terakhir Nomor HP Pembeli
                            </label>
                            <input
                                type="text"
                                required
                                value={form.data.verification}
                                onChange={(e) => form.setData('verification', e.target.value)}
                                placeholder="Mis. ANDX-2026... atau 5558"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white"
                        >
                            {form.processing ? 'Memeriksa...' : 'Cek Masa Garansi'}
                        </button>
                    </form>

                    {searched && result && !result.found && (
                        <div className="mt-6 flex items-center gap-2 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]">
                            <XCircle className="h-4 w-4 shrink-0" />
                            Data garansi tidak ditemukan atau verifikasi tidak cocok.
                        </div>
                    )}

                    {result?.found && (
                        <div className="mt-6 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] p-5 text-xs">
                            <div className="flex items-center justify-between">
                                <span className="font-bold text-[#19222A]">{result.product_name}</span>
                                <span
                                    className={`inline-flex items-center gap-1 rounded-full px-3 py-1 font-bold ${
                                        result.status === 'active'
                                            ? 'bg-[#E2EEDB] text-[#1C832A]'
                                            : 'bg-[#FFE6E6] text-[#D33534]'
                                    }`}
                                >
                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                    {result.status_label}
                                </span>
                            </div>
                            <div className="mt-3 space-y-1 text-[#797F85]">
                                <div>Nomor Seri: {result.serial_number}</div>
                                <div>Jenis Garansi: {result.warranty_type}</div>
                                <div>
                                    Masa Berlaku: {result.starts_at} s.d. {result.ends_at}
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </SiteLayout>
    );
}
