import { Link, router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    GitCompareArrows,
    Heart,
    Minus,
    Plus,
    ShieldCheck,
    Star,
    Truck,
} from 'lucide-react';
import { useState } from 'react';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { WhatsAppIcon } from '@/Components/WhatsAppIcon';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl, discountPercent, formatRupiah, productThumbnail } from '@/lib/format';
import { ProductData, SharedPageProps } from '@/types/storefront';

interface ReviewItem {
    id: number;
    author_name: string;
    rating: number;
    title?: string | null;
    body: string;
    created_at?: string | null;
}

interface ProductShowProps {
    product: ProductData;
    relatedProducts: ProductData[];
    reviews: ReviewItem[];
    isWishlisted: boolean;
}

export default function ProductShow({
    product,
    relatedProducts,
    reviews,
    isWishlisted,
}: ProductShowProps) {
    const { store, auth } = usePage<SharedPageProps>().props;
    const isPerUnit = product.stock_mode === 'per_unit';

    const [selectedVariantId, setSelectedVariantId] = useState<number | null>(
        product.variants[0]?.id ?? null,
    );
    const [selectedUnitId, setSelectedUnitId] = useState<number | null>(product.units[0]?.id ?? null);
    const [quantity, setQuantity] = useState(1);
    const [activeImage, setActiveImage] = useState(0);
    const [activeTab, setActiveTab] = useState<'specs' | 'qc' | 'reviews' | 'warranty'>('specs');

    const selectedVariant = product.variants.find((v) => v.id === selectedVariantId) ?? null;
    const selectedUnit = product.units.find((u) => u.id === selectedUnitId) ?? null;

    const activePrice = isPerUnit
        ? (selectedUnit?.selling_price ?? product.base_price)
        : (selectedVariant?.price ?? product.base_price);
    const activeComparePrice = isPerUnit
        ? product.compare_at_price
        : (selectedVariant?.compare_at_price ?? product.compare_at_price);
    const activeStock = isPerUnit
        ? product.units.length
        : (selectedVariant?.stock_qty ?? product.total_stock);

    const gallery =
        product.images.length > 0
            ? product.images
            : [
                  productThumbnail([], product.id),
                  '/images/template/tpl-03-9af718b2c5.png',
                  '/images/template/tpl-04-e2f63cd601.png',
              ];

    const pct = discountPercent(activePrice, activeComparePrice);

    const handleAddToCart = (buyNow = false) => {
        router.post('/keranjang/items', {
            product_id: product.id,
            product_variant_id: isPerUnit ? null : selectedVariant?.id,
            product_unit_id: isPerUnit ? selectedUnit?.id : null,
            quantity: isPerUnit ? 1 : quantity,
            buy_now: buyNow,
        });
    };

    const jsonLd = [
        {
            '@context': 'https://schema.org',
            '@type': 'Product',
            name: product.name,
            sku: selectedVariant?.sku ?? selectedUnit?.unit_code ?? product.sku,
            image: gallery,
            description: product.short_description || product.name,
            brand: product.brand ? { '@type': 'Brand', name: product.brand.name } : undefined,
            offers: {
                '@type': 'Offer',
                priceCurrency: 'IDR',
                price: activePrice,
                availability:
                    activeStock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                itemCondition:
                    product.condition === 'used'
                        ? 'https://schema.org/UsedCondition'
                        : 'https://schema.org/NewCondition',
            },
            ...(product.rating_avg && reviews.length > 0
                ? {
                      aggregateRating: {
                          '@type': 'AggregateRating',
                          ratingValue: product.rating_avg,
                          reviewCount: reviews.length,
                      },
                  }
                : {}),
        },
        {
            '@context': 'https://schema.org',
            '@type': 'BreadcrumbList',
            itemListElement: [
                { '@type': 'ListItem', position: 1, name: 'Home', item: '/' },
                { '@type': 'ListItem', position: 2, name: 'Toko Online', item: '/toko' },
                { '@type': 'ListItem', position: 3, name: product.name },
            ],
        },
    ];

    return (
        <SiteLayout variant="store" activeNav="store">
            <SeoHead
                title={product.seo_title || `${product.name} — Harga & Spesifikasi`}
                description={product.seo_description || product.short_description || product.name}
                jsonLd={jsonLd}
            />

            <div className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                {/* Breadcrumb */}
                <nav className="mb-5 flex flex-wrap items-center gap-2 text-xs text-[#797F85]">
                    <Link href="/" className="hover:text-[#006DEA]">
                        Home
                    </Link>
                    <span>›</span>
                    <Link href="/toko" className="hover:text-[#006DEA]">
                        Toko Online
                    </Link>
                    {product.category && (
                        <>
                            <span>›</span>
                            <Link
                                href={`/toko?category=${product.category.slug}`}
                                className="hover:text-[#006DEA]"
                            >
                                {product.category.name}
                            </Link>
                        </>
                    )}
                    <span>›</span>
                    <span className="font-semibold text-[#19222A]">{product.name}</span>
                </nav>

                {/* Main Product Panel */}
                <div className="grid grid-cols-1 gap-8 rounded-3xl border border-[#E3E8EE] bg-white p-5 sm:p-8 lg:grid-cols-12">
                    {/* Gallery */}
                    <div className="lg:col-span-5">
                        <div className="relative aspect-[4/3] overflow-hidden rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9]">
                            <img
                                src={gallery[activeImage] || gallery[0]}
                                alt={product.name}
                                className="h-full w-full object-cover"
                            />
                            {pct !== null && (
                                <span className="absolute top-3 left-3 rounded-full bg-[#D33534] px-3 py-1 text-[11px] font-bold text-white">
                                    HEMAT {pct}%
                                </span>
                            )}
                            <span className="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-[#1C832A] shadow">
                                <CheckCircle2 className="h-3.5 w-3.5" />
                                {product.condition === 'used'
                                    ? `Lolos QC · ${selectedUnit?.grade_label ?? 'Grade Pilihan'}`
                                    : 'Produk Baru Original'}
                            </span>
                        </div>

                        <div className="mt-3 grid grid-cols-4 gap-2">
                            {gallery.slice(0, 4).map((img, idx) => (
                                <button
                                    key={idx}
                                    type="button"
                                    onClick={() => setActiveImage(idx)}
                                    className={`aspect-[4/3] overflow-hidden rounded-xl border-2 ${
                                        activeImage === idx ? 'border-[#006DEA]' : 'border-transparent'
                                    }`}
                                >
                                    <img src={img} alt={`${product.name} ${idx + 1}`} className="h-full w-full object-cover" />
                                </button>
                            ))}
                        </div>

                        {/* Unit / Quality Quick Strip */}
                        <div className="mt-4 grid grid-cols-3 gap-2 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-center text-[11px]">
                            <div>
                                <div className="text-[#797F85]">
                                    {isPerUnit ? 'Battery Health' : 'Kondisi'}
                                </div>
                                <div className="mt-0.5 font-bold text-[#19222A]">
                                    {isPerUnit && selectedUnit?.battery_health_percent
                                        ? `${selectedUnit.battery_health_percent}%`
                                        : product.condition_label}
                                </div>
                            </div>
                            <div>
                                <div className="text-[#797F85]">Stok Tersedia</div>
                                <div className="mt-0.5 font-bold text-[#19222A]">
                                    {activeStock > 0 ? `${activeStock} Unit` : 'Habis'}
                                </div>
                            </div>
                            <div>
                                <div className="text-[#797F85]">Garansi</div>
                                <div className="mt-0.5 font-bold text-[#19222A]">
                                    {selectedUnit?.warranty_duration_months ?? product.warranty_duration_months}{' '}
                                    Bulan
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Product Info & Purchase */}
                    <div className="lg:col-span-7">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]">
                                {product.brand?.name ?? 'Andixi Official'}
                            </span>
                            <span
                                className={`rounded-full px-3 py-1 text-[11px] font-bold ${
                                    activeStock > 0
                                        ? 'bg-[#E2EEDB] text-[#1C832A]'
                                        : 'bg-[#FFE6E6] text-[#D33534]'
                                }`}
                            >
                                {activeStock > 0 ? `Stok Ready (${activeStock} Unit)` : 'Stok Habis'}
                            </span>
                        </div>

                        <h1 className="mt-3 text-2xl font-bold text-[#19222A] sm:text-3xl">{product.name}</h1>

                        <div className="mt-2 flex flex-wrap items-center gap-3 text-xs text-[#797F85]">
                            {product.rating_avg && (
                                <span className="inline-flex items-center gap-1 font-semibold text-[#19222A]">
                                    <Star className="h-3.5 w-3.5 fill-[#FDB813] text-[#FDB813]" />
                                    {product.rating_avg} ({reviews.length} ulasan)
                                </span>
                            )}
                            <span>Terjual {product.sales_count}+ unit</span>
                            <span>SKU: {selectedVariant?.sku ?? selectedUnit?.unit_code ?? product.sku}</span>
                        </div>

                        {/* Price Box */}
                        <div className="mt-5 rounded-2xl bg-[#E6F4FF] p-5">
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="text-3xl font-bold text-[#19222A]">
                                    {formatRupiah(activePrice)}
                                </span>
                                {pct !== null && activeComparePrice && (
                                    <>
                                        <span className="text-sm text-[#797F85] line-through">
                                            {formatRupiah(activeComparePrice)}
                                        </span>
                                        <span className="rounded-md bg-[#D33534] px-2 py-0.5 text-xs font-bold text-white">
                                            {pct}% OFF
                                        </span>
                                    </>
                                )}
                            </div>
                            <p className="mt-1.5 text-xs font-medium text-[#006DEA]">
                                {product.warranty_type_label} · {product.warranty_duration_months} Bulan
                            </p>
                        </div>

                        {/* Variants (Quantity mode) or Units (Per-unit mode) */}
                        {!isPerUnit && product.variants.length > 0 && (
                            <div className="mt-5">
                                <div className="text-xs font-bold text-[#19222A]">Pilih Varian Konfigurasi</div>
                                <div className="mt-2 flex flex-wrap gap-2">
                                    {product.variants.map((v) => (
                                        <button
                                            key={v.id}
                                            type="button"
                                            onClick={() => setSelectedVariantId(v.id)}
                                            className={`rounded-full border px-4 py-2 text-xs font-semibold transition ${
                                                selectedVariantId === v.id
                                                    ? 'border-[#006DEA] bg-[#E6F4FF] text-[#006DEA]'
                                                    : 'border-[#E3E8EE] bg-white text-[#19222A]'
                                            }`}
                                        >
                                            {v.name} ({v.stock_qty})
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {isPerUnit && (
                            <div className="mt-5">
                                <div className="text-xs font-bold text-[#19222A]">
                                    Pilih Unit Tersedia (Stok per Nomor Seri)
                                </div>
                                {product.units.length === 0 ? (
                                    <p className="mt-2 text-xs text-[#D33534]">
                                        Semua unit bekas model ini sedang terjual. Lihat produk sejenis di bawah.
                                    </p>
                                ) : (
                                    <div className="mt-2 space-y-2">
                                        {product.units.map((u) => (
                                            <div
                                                key={u.id}
                                                onClick={() => setSelectedUnitId(u.id)}
                                                className={`flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-xl border p-3 text-xs transition ${
                                                    selectedUnitId === u.id
                                                        ? 'border-[#006DEA] bg-[#E6F4FF]'
                                                        : 'border-[#E3E8EE] bg-white'
                                                }`}
                                            >
                                                <div>
                                                    <span className="font-bold text-[#19222A]">
                                                        {u.unit_code} · {u.grade_label}
                                                    </span>
                                                    {u.battery_health_percent && (
                                                        <span className="ml-2 text-[#797F85]">
                                                            Baterai {u.battery_health_percent}%
                                                        </span>
                                                    )}
                                                    {u.minus_notes && (
                                                        <p className="mt-0.5 text-[11px] text-[#797F85]">
                                                            Catatan: {u.minus_notes}
                                                        </p>
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-3">
                                                    <span className="font-bold text-[#006DEA]">
                                                        {formatRupiah(u.selling_price)}
                                                    </span>
                                                    <Link
                                                        href={`/unit/${u.slug}`}
                                                        className="underline hover:text-[#006DEA]"
                                                    >
                                                        Detail Unit
                                                    </Link>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Quantity + Action Buttons */}
                        <div className="mt-6 flex flex-wrap items-center gap-3">
                            {!isPerUnit && (
                                <div className="inline-flex items-center rounded-full border border-[#E3E8EE] px-2 py-1">
                                    <button
                                        type="button"
                                        onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                                        className="p-1.5 text-[#797F85] hover:text-[#19222A]"
                                        aria-label="Kurangi"
                                    >
                                        <Minus className="h-3.5 w-3.5" />
                                    </button>
                                    <span className="w-8 text-center text-xs font-bold">{quantity}</span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setQuantity((q) => Math.min(Math.max(1, activeStock), q + 1))
                                        }
                                        className="p-1.5 text-[#797F85] hover:text-[#19222A]"
                                        aria-label="Tambah"
                                    >
                                        <Plus className="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            )}

                            <button
                                type="button"
                                disabled={activeStock <= 0}
                                onClick={() => handleAddToCart(false)}
                                className="flex-1 rounded-full border border-[#006DEA] px-5 py-3 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF] disabled:opacity-40"
                            >
                                + Keranjang
                            </button>

                            <button
                                type="button"
                                disabled={activeStock <= 0}
                                onClick={() => handleAddToCart(true)}
                                className="flex-1 rounded-full bg-[#006DEA] px-5 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-40"
                            >
                                Beli Langsung
                            </button>
                        </div>

                        {/* Secondary CTAs: WhatsApp, Compare, Wishlist */}
                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <a
                                href={buildWhatsappUrl(
                                    store.whatsapp,
                                    `Halo ${store.name}, saya tertarik dengan produk "${product.name}" (${formatRupiah(
                                        activePrice,
                                    )}). Apakah masih tersedia?`,
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-full bg-[#E2EEDB] px-4 py-2 text-xs font-bold text-[#1C832A]"
                            >
                                <WhatsAppIcon className="h-3.5 w-3.5" />
                                Tanya via WhatsApp
                            </a>

                            {product.is_laptop && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            '/bandingkan/toggle',
                                            { product_id: product.id },
                                            { preserveScroll: true },
                                        )
                                    }
                                    className="inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]"
                                >
                                    <GitCompareArrows className="h-3.5 w-3.5" />
                                    Bandingkan
                                </button>
                            )}

                            {auth.user && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            '/akun/wishlist/toggle',
                                            { product_id: product.id },
                                            { preserveScroll: true },
                                        )
                                    }
                                    className="inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-semibold text-[#19222A]"
                                >
                                    <Heart
                                        className={`h-3.5 w-3.5 ${
                                            isWishlisted ? 'fill-[#D33534] text-[#D33534]' : ''
                                        }`}
                                    />
                                    {isWishlisted ? 'Tersimpan' : 'Wishlist'}
                                </button>
                            )}
                        </div>

                        <div className="mt-4 flex items-center gap-2 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-4 py-3 text-xs text-[#797F85]">
                            <Truck className="h-4 w-4 text-[#006DEA]" />
                            <span>
                                Pengiriman aman berasuransi seluruh Indonesia · Tersedia opsi ambil di workshop
                                tanpa ongkir.
                            </span>
                        </div>
                    </div>
                </div>

                {/* Tabs: Specs, QC, Reviews, Warranty */}
                <div className="mt-8 rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <div className="flex flex-wrap gap-6 border-b border-[#E3E8EE] pb-3 text-sm font-semibold">
                        {[
                            ['specs', 'Spesifikasi Lengkap'],
                            ['qc', 'Hasil QC & Deskripsi'],
                            ['reviews', `Ulasan Pembeli (${reviews.length})`],
                            ['warranty', 'Ketentuan Garansi'],
                        ].map(([key, label]) => (
                            <button
                                key={key}
                                type="button"
                                onClick={() => setActiveTab(key as typeof activeTab)}
                                className={`pb-2 transition ${
                                    activeTab === key
                                        ? 'border-b-2 border-[#006DEA] text-[#006DEA]'
                                        : 'text-[#797F85] hover:text-[#19222A]'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    {activeTab === 'specs' && (
                        <div className="mt-5">
                            {product.suitable_for && (
                                <div className="mb-4 rounded-xl bg-[#E6F4FF] p-4 text-xs text-[#19222A]">
                                    <strong className="text-[#006DEA]">Cocok Untuk:</strong> {product.suitable_for}
                                </div>
                            )}

                            <div className="grid grid-cols-1 gap-x-8 gap-y-3 text-xs sm:grid-cols-2">
                                {[
                                    ['Prosesor', product.spec?.processor_model],
                                    [
                                        'RAM',
                                        product.spec?.ram_gb
                                            ? `${product.spec.ram_gb} GB ${product.spec.ram_type ?? ''}`
                                            : null,
                                    ],
                                    [
                                        'Penyimpanan',
                                        product.spec?.storage_gb
                                            ? `${product.spec.storage_gb} GB ${product.spec.storage_type ?? ''}`
                                            : null,
                                    ],
                                    [
                                        'Layar',
                                        product.spec?.screen_size_inch
                                            ? `${product.spec.screen_size_inch}" ${product.spec.screen_resolution ?? ''}`
                                            : null,
                                    ],
                                    ['Grafis / GPU', product.spec?.gpu_model],
                                    ['Baterai', product.spec?.battery_wh],
                                    ['Sistem Operasi', product.spec?.os],
                                    [
                                        'Bobot Unit',
                                        product.spec?.weight_grams ? `${product.spec.weight_grams} gram` : null,
                                    ],
                                ]
                                    .filter(([, val]) => Boolean(val))
                                    .map(([label, val]) => (
                                        <div
                                            key={label}
                                            className="flex items-center justify-between border-b border-[#E3E8EE] py-2.5"
                                        >
                                            <span className="text-[#797F85]">{label}</span>
                                            <span className="font-bold text-[#19222A]">{val}</span>
                                        </div>
                                    ))}
                            </div>
                        </div>
                    )}

                    {activeTab === 'qc' && (
                        <div className="mt-5 space-y-4">
                            {selectedUnit?.latest_qc && (
                                <div className="rounded-2xl bg-[#F7F8F9] p-4">
                                    <div className="text-xs font-bold text-[#1C832A]">
                                        Hasil QC Unit {selectedUnit.unit_code} (Diperiksa{' '}
                                        {selectedUnit.latest_qc.checked_at})
                                    </div>
                                    <div className="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                        {Object.entries(selectedUnit.latest_qc.checklist).map(([k, ok]) => (
                                            <div key={k} className="flex items-center gap-1.5">
                                                <CheckCircle2
                                                    className={`h-4 w-4 ${ok ? 'text-[#1C832A]' : 'text-[#D33534]'}`}
                                                />
                                                <span className="capitalize">{k.replace('_', ' ')}</span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {product.description && (
                                <div
                                    className="article-prose"
                                    dangerouslySetInnerHTML={{ __html: product.description }}
                                />
                            )}
                        </div>
                    )}

                    {activeTab === 'reviews' && (
                        <div className="mt-5 space-y-3">
                            {reviews.length === 0 ? (
                                <p className="text-xs text-[#797F85]">
                                    Belum ada ulasan pembeli terverifikasi untuk produk ini.
                                </p>
                            ) : (
                                reviews.map((r) => (
                                    <div key={r.id} className="rounded-xl bg-[#F7F8F9] p-4 text-xs">
                                        <div className="flex items-center justify-between">
                                            <span className="font-bold text-[#19222A]">{r.author_name}</span>
                                            <span className="text-[#797F85]">{r.created_at}</span>
                                        </div>
                                        <div className="mt-1 flex items-center gap-0.5 text-[#FDB813]">
                                            {Array.from({ length: r.rating }).map((_, idx) => (
                                                <Star key={idx} className="h-3.5 w-3.5 fill-current" />
                                            ))}
                                        </div>
                                        {r.title && <div className="mt-2 font-bold">{r.title}</div>}
                                        <p className="mt-1 text-[#797F85]">{r.body}</p>
                                    </div>
                                ))
                            )}
                        </div>
                    )}

                    {activeTab === 'warranty' && (
                        <div className="mt-5 flex items-start gap-3 rounded-2xl bg-[#E6F4FF] p-5 text-xs leading-relaxed text-[#19222A]">
                            <ShieldCheck className="mt-0.5 h-5 w-5 shrink-0 text-[#006DEA]" />
                            <div>
                                <div className="font-bold">
                                    {product.warranty_type_label} — {product.warranty_duration_months} Bulan
                                </div>
                                <p className="mt-1 text-[#797F85]">
                                    Setiap unit laptop dicatat nomor serinya saat pengiriman dan terhubung
                                    langsung ke halaman <Link href="/cek-garansi" className="text-[#006DEA] underline">Cek Garansi</Link>.
                                    Simpan video unboxing untuk mempermudah klaim.
                                </p>
                            </div>
                        </div>
                    )}
                </div>

                {/* Related Products */}
                {relatedProducts.length > 0 && (
                    <section className="mt-10">
                        <div className="flex items-center justify-between">
                            <h2 className="text-xl font-bold text-[#19222A]">Produk Terkait</h2>
                            <Link href="/toko" className="text-xs font-semibold text-[#006DEA]">
                                Lihat Semua →
                            </Link>
                        </div>
                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {relatedProducts.map((rp, idx) => (
                                <ProductCard key={rp.id} product={rp} index={idx} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </SiteLayout>
    );
}
