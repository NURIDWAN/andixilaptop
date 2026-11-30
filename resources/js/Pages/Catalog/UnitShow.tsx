import { Link, router } from '@inertiajs/react';
import { BatteryCharging, CheckCircle2, ShieldCheck } from 'lucide-react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah, productThumbnail } from '@/lib/format';
import { ProductData, ProductUnitData } from '@/types/storefront';

interface UnitShowProps {
    unit: ProductUnitData & { photos: string[] };
    product: ProductData;
    similarUnits: Array<{
        id: number;
        unit_code: string;
        slug: string;
        product_name: string;
        grade_label: string;
        selling_price: number;
        battery_health_percent?: number | null;
        photo?: string | null;
    }>;
}

export default function UnitShow({ unit, product, similarUnits }: UnitShowProps) {
    const isAvailable = unit.status === 'available' && unit.qc_passed;
    const photos = unit.photos.length > 0 ? unit.photos : [productThumbnail(product.images, unit.id)];

    const handleBuy = (buyNow = false) => {
        router.post('/keranjang/items', {
            product_id: product.id,
            product_unit_id: unit.id,
            quantity: 1,
            buy_now: buyNow,
        });
    };

    const jsonLd = {
        '@context': 'https://schema.org',
        '@type': 'Product',
        name: `${product.name} (${unit.unit_code})`,
        sku: unit.unit_code,
        image: photos,
        offers: {
            '@type': 'Offer',
            priceCurrency: 'IDR',
            price: unit.selling_price,
            availability: isAvailable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            itemCondition: 'https://schema.org/UsedCondition',
        },
    };

    return (
        <SiteLayout variant="store" activeNav="store">
            <SeoHead
                title={`${product.name} — Unit ${unit.unit_code} (${unit.grade_label})`}
                description={`Laptop bekas ${product.name} unit ${unit.unit_code}, ${unit.grade_label}, baterai ${unit.battery_health_percent ?? '-'}%, lulus QC.`}
                jsonLd={jsonLd}
            />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="grid grid-cols-1 gap-8 rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8 lg:grid-cols-12">
                    <div className="lg:col-span-5">
                        <img
                            src={photos[0]}
                            alt={`${product.name} ${unit.unit_code}`}
                            className="aspect-[4/3] w-full rounded-2xl object-cover"
                        />
                    </div>

                    <div className="lg:col-span-7">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="rounded-full bg-[#0A1E5C] px-3 py-1 text-[11px] font-bold text-white">
                                Bekas · {unit.grade_label}
                            </span>
                            <span
                                className={`rounded-full px-3 py-1 text-[11px] font-bold ${
                                    isAvailable
                                        ? 'bg-[#E2EEDB] text-[#1C832A]'
                                        : 'bg-[#FFE6E6] text-[#D33534]'
                                }`}
                            >
                                {unit.status_label}
                            </span>
                        </div>

                        <h1 className="mt-3 text-2xl font-bold text-[#19222A]">
                            {product.name} — {unit.unit_code}
                        </h1>
                        <div className="mt-2 text-3xl font-bold text-[#006DEA]">
                            {formatRupiah(unit.selling_price)}
                        </div>

                        <div className="mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-[#F7F8F9] p-4 text-xs sm:grid-cols-3">
                            <div className="flex items-center gap-2">
                                <BatteryCharging className="h-4 w-4 text-[#006DEA]" />
                                <span>Baterai: {unit.battery_health_percent ?? '-'}%</span>
                            </div>
                            <div className="flex items-center gap-2">
                                <ShieldCheck className="h-4 w-4 text-[#1C832A]" />
                                <span>Garansi Toko {unit.warranty_duration_months} Bln</span>
                            </div>
                            <div>Cycle: {unit.battery_cycle_count ?? '-'}</div>
                        </div>

                        {unit.minus_notes && (
                            <div className="mt-4 rounded-xl border border-[#E3E8EE] p-4 text-xs">
                                <strong className="text-[#19222A]">Catatan Kondisi / Minus:</strong>
                                <p className="mt-1 text-[#797F85]">{unit.minus_notes}</p>
                            </div>
                        )}

                        {unit.accessories_included.length > 0 && (
                            <div className="mt-4 text-xs">
                                <strong>Kelengkapan:</strong> {unit.accessories_included.join(', ')}
                            </div>
                        )}

                        {unit.latest_qc && (
                            <div className="mt-4 rounded-xl bg-[#E6F4FF] p-4 text-xs">
                                <div className="font-bold text-[#006DEA]">Hasil QC Unit</div>
                                <div className="mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                                    {Object.entries(unit.latest_qc.checklist).map(([k, ok]) => (
                                        <span key={k} className="inline-flex items-center gap-1">
                                            <CheckCircle2
                                                className={`h-3.5 w-3.5 ${ok ? 'text-[#1C832A]' : 'text-[#D33534]'}`}
                                            />
                                            {k}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}

                        {isAvailable ? (
                            <div className="mt-6 flex gap-3">
                                <button
                                    type="button"
                                    onClick={() => handleBuy(false)}
                                    className="flex-1 rounded-full border border-[#006DEA] py-3 text-xs font-bold text-[#006DEA]"
                                >
                                    + Keranjang
                                </button>
                                <button
                                    type="button"
                                    onClick={() => handleBuy(true)}
                                    className="flex-1 rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white"
                                >
                                    Beli Unit Ini
                                </button>
                            </div>
                        ) : (
                            <div className="mt-6 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]">
                                Unit ini berstatus {unit.status_label}. Silakan pilih unit serupa yang masih tersedia di bawah.
                            </div>
                        )}
                    </div>
                </div>

                {similarUnits.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-lg font-bold text-[#19222A]">Unit Bekas Tersedia Lainnya</h2>
                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {similarUnits.map((su) => (
                                <Link
                                    key={su.id}
                                    href={`/unit/${su.slug}`}
                                    className="rounded-2xl border border-[#E3E8EE] bg-white p-4 hover:shadow-md"
                                >
                                    <div className="text-xs font-bold text-[#006DEA]">{su.grade_label}</div>
                                    <div className="mt-1 text-sm font-bold text-[#19222A]">{su.product_name}</div>
                                    <div className="mt-1 text-xs text-[#797F85]">{su.unit_code}</div>
                                    <div className="mt-3 text-sm font-bold">{formatRupiah(su.selling_price)}</div>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </SiteLayout>
    );
}
