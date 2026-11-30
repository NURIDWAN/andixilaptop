import { Link, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah, productThumbnail } from '@/lib/format';
import { ProductData } from '@/types/storefront';

export default function Compare({ products }: { products: ProductData[] }) {
    const rows: Array<{ label: string; getValue: (p: ProductData) => string }> = [
        { label: 'Harga', getValue: (p) => formatRupiah(p.base_price) },
        { label: 'Kondisi', getValue: (p) => p.condition_label },
        { label: 'Merek', getValue: (p) => p.brand?.name ?? '-' },
        { label: 'Prosesor', getValue: (p) => p.spec?.processor_model ?? '-' },
        {
            label: 'RAM',
            getValue: (p) => (p.spec?.ram_gb ? `${p.spec.ram_gb} GB ${p.spec.ram_type ?? ''}`.trim() : '-'),
        },
        {
            label: 'Penyimpanan',
            getValue: (p) =>
                p.spec?.storage_gb ? `${p.spec.storage_gb} GB ${p.spec.storage_type ?? ''}`.trim() : '-',
        },
        {
            label: 'Layar',
            getValue: (p) =>
                p.spec?.screen_size_inch
                    ? `${p.spec.screen_size_inch}" ${p.spec.screen_resolution ?? ''}`.trim()
                    : '-',
        },
        { label: 'GPU', getValue: (p) => p.spec?.gpu_model ?? '-' },
        { label: 'Baterai', getValue: (p) => p.spec?.battery_wh ?? '-' },
        { label: 'Sistem Operasi', getValue: (p) => p.spec?.os ?? '-' },
        {
            label: 'Garansi',
            getValue: (p) => `${p.warranty_type_label} (${p.warranty_duration_months} Bln)`,
        },
    ];

    return (
        <SiteLayout variant="store">
            <SeoHead
                title="Bandingkan Spesifikasi Laptop"
                description="Perbandingan spesifikasi hingga 4 laptop secara berdampingan dengan sorotan perbedaan."
                noindex
            />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold text-[#19222A]">Bandingkan Produk ({products.length}/4)</h1>
                        <p className="mt-1 text-xs text-[#797F85]">
                            Baris yang disorot biru menandakan adanya perbedaan spesifikasi antar laptop.
                        </p>
                    </div>
                    <Link
                        href="/toko"
                        className="rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white"
                    >
                        + Tambah Produk dari Toko
                    </Link>
                </div>

                {products.length === 0 ? (
                    <div className="mt-6 rounded-2xl border border-[#E3E8EE] bg-white p-10 text-center text-sm text-[#797F85]">
                        Belum ada laptop yang dipilih untuk dibandingkan. Tekan tombol{' '}
                        <strong>Bandingkan</strong> pada kartu produk di Toko Online.
                    </div>
                ) : (
                    <div className="mt-6 overflow-x-auto rounded-2xl border border-[#E3E8EE] bg-white">
                        <table className="w-full min-w-[680px] text-left text-xs">
                            <thead>
                                <tr className="border-b border-[#E3E8EE]">
                                    <th className="w-44 p-4 font-bold text-[#797F85]">Spesifikasi</th>
                                    {products.map((p, idx) => (
                                        <th key={p.id} className="p-4 align-top">
                                            <img
                                                src={productThumbnail(p.images, p.id + idx)}
                                                alt={p.name}
                                                className="h-28 w-full rounded-xl object-cover"
                                            />
                                            <Link
                                                href={`/produk/${p.slug}`}
                                                className="mt-2 block text-sm font-bold text-[#19222A] hover:text-[#006DEA]"
                                            >
                                                {p.name}
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.post('/bandingkan/toggle', { product_id: p.id })
                                                }
                                                className="mt-2 inline-flex items-center gap-1 text-[11px] font-semibold text-[#D33534]"
                                            >
                                                <Trash2 className="h-3 w-3" /> Hapus
                                            </button>
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E3E8EE]">
                                {rows.map((row) => {
                                    const values = products.map((p) => row.getValue(p));
                                    const hasDiff = new Set(values).size > 1;
                                    return (
                                        <tr key={row.label} className={hasDiff ? 'bg-[#E6F4FF]/40' : ''}>
                                            <td className="p-4 font-bold text-[#19222A]">
                                                {row.label}
                                                {hasDiff && (
                                                    <span className="ml-2 rounded bg-[#006DEA] px-1.5 py-0.5 text-[9px] text-white">
                                                        Beda
                                                    </span>
                                                )}
                                            </td>
                                            {values.map((v, idx) => (
                                                <td key={idx} className="p-4 text-[#19222A]">
                                                    {v}
                                                </td>
                                            ))}
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </SiteLayout>
    );
}
