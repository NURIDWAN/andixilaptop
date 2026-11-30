import { Link, router } from '@inertiajs/react';
import {
    Check,
    Copy,
    CreditCard,
    Filter,
    Flame,
    Play,
    ShieldCheck,
    Sparkles,
    Truck,
    Wrench,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { HeroBanner } from '@/Components/HeroBanner';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { discountPercent, formatRupiah, productThumbnail } from '@/lib/format';
import { BannerData, ProductData } from '@/types/storefront';

interface VoucherItem {
    code: string;
    name: string;
    discount_type: string;
    discount_value: number;
    min_order_amount?: number | null;
    max_discount_amount?: number | null;
    ends_at_formatted?: string | null;
    remaining_quota?: number | null;
}

interface CatalogProps {
    products: {
        data: ProductData[];
        current_page: number;
        last_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: Record<string, string | undefined>;
    categories: Array<{ id: number; name: string; slug: string }>;
    brands: Array<{ id: number; name: string; slug: string }>;
    activeVoucher?: VoucherItem | null;
    activeVouchers?: VoucherItem[];
    flashSale?: {
        name: string;
        ends_at?: string | null;
        products: ProductData[];
    } | null;
    heroBanner?: BannerData | null;
    cms: {
        trust_badges: Array<{ icon: string; label: string }>;
    };
}

const TRUST_ICONS = {
    'shield-check': ShieldCheck,
    truck: Truck,
    'credit-card': CreditCard,
    wrench: Wrench,
};

export default function CatalogIndex({
    products,
    filters,
    categories,
    brands,
    activeVoucher,
    activeVouchers = [],
    flashSale,
    heroBanner,
    cms,
}: CatalogProps) {
    const voucherList = activeVouchers.length > 0 ? activeVouchers : activeVoucher ? [activeVoucher] : [];
    const [selectedVoucherIdx, setSelectedVoucherIdx] = useState(0);
    const displayedVoucher = voucherList[selectedVoucherIdx] ?? voucherList[0] ?? null;
    const [copiedVoucher, setCopiedVoucher] = useState(false);
    const [showFilters, setShowFilters] = useState(false);
    const [countdown, setCountdown] = useState('03 : 20 : 15');

    useEffect(() => {
        if (!flashSale?.ends_at) return;
        const target = new Date(flashSale.ends_at).getTime();
        const timer = setInterval(() => {
            const diff = Math.max(0, target - Date.now());
            const hrs = String(Math.floor(diff / 3600000)).padStart(2, '0');
            const mins = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
            const secs = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
            setCountdown(`${hrs} : ${mins} : ${secs}`);
        }, 1000);
        return () => clearInterval(timer);
    }, [flashSale?.ends_at]);

    const applyFilter = (patch: Record<string, string | undefined>) => {
        const next: Record<string, string> = {};
        const merged = { ...filters, ...patch };
        Object.entries(merged).forEach(([k, v]) => {
            if (v !== undefined && v !== '') {
                next[k] = v;
            }
        });
        router.get('/toko', next, { preserveState: true, preserveScroll: true });
    };

    const copyVoucher = () => {
        if (!displayedVoucher) return;
        navigator.clipboard?.writeText(displayedVoucher.code);
        setCopiedVoucher(true);
        setTimeout(() => setCopiedVoucher(false), 1800);
    };

    return (
        <SiteLayout variant="store" activeNav="store">
            <SeoHead
                title="Toko Online Laptop Baru, Grade A+ & Upgrade"
                description="Belanja laptop baru resmi dan laptop bekas Grade A+ lolos QC, filter prosesor, RAM, SSD, GPU, dan garansi jelas."
            />

            {/* Store Hero Banner */}
            <HeroBanner
                imageSrc={heroBanner?.image_url || '/images/template/tpl-11-f24fc02a08.png'}
                imageAlt={heroBanner?.title || 'Andixi Store Laptop'}
            >
                {activeVoucher ? (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur">
                        <Sparkles className="h-3.5 w-3.5" />
                        {activeVoucher.name} · KODE: {activeVoucher.code}
                    </span>
                ) : (
                    heroBanner?.badge && (
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur">
                            <Sparkles className="h-3.5 w-3.5" />
                            {heroBanner.badge}
                        </span>
                    )
                )}
                <h1 className="mt-3 text-3xl font-bold text-white sm:text-[42px] sm:leading-[46px]">
                    {heroBanner?.title || 'Laptop Baru Resmi, Grade A+ & Upgrade Original.'}
                </h1>
                <p className="mt-3 text-sm text-[#E6F4FF]">
                    {heroBanner?.subtitle ||
                        'Lolos QC ketat oleh teknisi berpengalaman. Bisa ambil di workshop, atau kirim aman berasuransi ke seluruh Indonesia.'}
                </p>

                <div className="mt-5 flex flex-wrap items-center gap-3">
                    <a
                        href={heroBanner?.cta_url || '#katalog-produk'}
                        className="rounded-full bg-[#0A1E5C] px-6 py-2.5 text-xs font-bold text-white hover:bg-[#001440]"
                    >
                        {heroBanner?.cta_label || 'Belanja Sekarang'}
                    </a>
                    <Link
                        href={heroBanner?.secondary_cta_url || '/layanan'}
                        className="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2.5 text-xs font-semibold text-white hover:bg-white/25"
                    >
                        <Play className="h-3.5 w-3.5 fill-current" />
                        {heroBanner?.secondary_cta_label || 'Cek QC & Layanan Upgrade'} →
                    </Link>
                </div>

                <div className="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-[11px] font-semibold text-[#19222A] shadow-sm">
                    <ShieldCheck className="h-4 w-4 text-[#1C832A]" />
                    {heroBanner?.trust_text ||
                        'Lolos QC Ketat · Kirim Berasuransi · Pembayaran QRIS, VA & Cicilan'}
                </div>
            </HeroBanner>

            {/* Trust Badges */}
            {cms.trust_badges.length > 0 && (
                <section className="border-b border-[#E3E8EE] bg-white">
                    <div className="mx-auto grid max-w-[1200px] grid-cols-2 gap-4 px-4 py-4 text-xs font-semibold text-[#19222A] sm:grid-cols-4 sm:px-6">
                        {cms.trust_badges.map((badge) => {
                            const Icon =
                                TRUST_ICONS[badge.icon as keyof typeof TRUST_ICONS] ?? ShieldCheck;
                            return (
                                <div key={badge.label} className="flex items-center gap-2">
                                    <Icon className="h-4 w-4 text-[#006DEA]" />
                                    <span>{badge.label}</span>
                                </div>
                            );
                        })}
                    </div>
                </section>
            )}

            <div className="mx-auto max-w-[1200px] space-y-8 px-4 py-8 sm:px-6">
                {/* Category Chips */}
                <div className="flex gap-2.5 overflow-x-auto pb-1">
                    <button
                        type="button"
                        onClick={() => applyFilter({ category: undefined })}
                        className={`shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition ${
                            !filters.category
                                ? 'bg-[#006DEA] text-white'
                                : 'border border-[#E3E8EE] bg-white text-[#19222A] hover:border-[#006DEA]'
                        }`}
                    >
                        Semua Kategori
                    </button>
                    {categories.map((cat) => (
                        <button
                            key={cat.id}
                            type="button"
                            onClick={() => applyFilter({ category: cat.slug })}
                            className={`shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition ${
                                filters.category === cat.slug
                                    ? 'bg-[#006DEA] text-white'
                                    : 'border border-[#E3E8EE] bg-white text-[#19222A] hover:border-[#006DEA]'
                            }`}
                        >
                            {cat.name}
                        </button>
                    ))}
                </div>

                {/* Voucher & Promo Strip */}
                {displayedVoucher && (
                    <div className="grid grid-cols-1 gap-4 rounded-3xl bg-[#E1F1FF] p-5 lg:grid-cols-12">
                        <div className="flex flex-col justify-between rounded-2xl border border-[#B3DCFF]/60 bg-white p-5 lg:col-span-4">
                            <div className="space-y-3">
                                <div className="flex items-center justify-between gap-2">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#E6F4FF] px-3 py-1 text-[10px] font-bold tracking-wider text-[#006DEA] uppercase">
                                        <Sparkles className="h-3 w-3" /> Kode Promo Aktif
                                    </span>
                                    {voucherList.length > 1 && (
                                        <span className="text-[11px] font-semibold text-[#797F85]">
                                            {selectedVoucherIdx + 1}/{voucherList.length} Kupon
                                        </span>
                                    )}
                                </div>

                                <div>
                                    <h2 className="text-xl font-bold text-[#19222A]">
                                        {displayedVoucher.discount_type === 'percentage'
                                            ? `Diskon ${displayedVoucher.discount_value}%`
                                            : `Potongan ${formatRupiah(displayedVoucher.discount_value)}`}
                                    </h2>
                                    <p className="mt-0.5 text-xs font-medium text-[#46515B]">
                                        {displayedVoucher.name}
                                    </p>
                                </div>

                                <div className="space-y-1.5 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-[11px] text-[#46515B]">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-[#797F85]">Min. Belanja</span>
                                        <span className="font-semibold text-[#19222A]">
                                            {displayedVoucher.min_order_amount &&
                                            displayedVoucher.min_order_amount > 0
                                                ? formatRupiah(displayedVoucher.min_order_amount)
                                                : 'Tanpa minimum'}
                                        </span>
                                    </div>
                                    {displayedVoucher.discount_type === 'percentage' &&
                                        displayedVoucher.max_discount_amount && (
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-[#797F85]">Maks. Diskon</span>
                                                <span className="font-semibold text-[#19222A]">
                                                    {formatRupiah(displayedVoucher.max_discount_amount)}
                                                </span>
                                            </div>
                                        )}
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-[#797F85]">Berlaku Hingga</span>
                                        <span className="font-semibold text-[#19222A]">
                                            {displayedVoucher.ends_at_formatted || 'Selama periode promo'}
                                        </span>
                                    </div>
                                    {displayedVoucher.remaining_quota !== null &&
                                        displayedVoucher.remaining_quota !== undefined && (
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-[#797F85]">Sisa Kuota</span>
                                                <span className="font-semibold text-[#1C832A]">
                                                    {displayedVoucher.remaining_quota}x pakai
                                                </span>
                                            </div>
                                        )}
                                </div>

                                {voucherList.length > 1 && (
                                    <div className="flex flex-wrap gap-1.5 pt-1">
                                        {voucherList.map((v, idx) => (
                                            <button
                                                key={v.code}
                                                type="button"
                                                onClick={() => {
                                                    setSelectedVoucherIdx(idx);
                                                    setCopiedVoucher(false);
                                                }}
                                                className={`rounded-full px-2.5 py-1 text-[10px] font-bold uppercase transition ${
                                                    idx === selectedVoucherIdx
                                                        ? 'bg-[#006DEA] text-white'
                                                        : 'border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] hover:border-[#006DEA]'
                                                }`}
                                            >
                                                {v.code}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>

                            <div className="mt-4 space-y-2">
                                <div className="flex items-center justify-between rounded-xl border border-dashed border-[#006DEA] bg-[#F0F7FF] px-3 py-2.5">
                                    <span className="font-mono text-xs font-bold tracking-wider text-[#006DEA] uppercase">
                                        {displayedVoucher.code}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={copyVoucher}
                                        className="inline-flex items-center gap-1 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white transition hover:bg-[#0050BD]"
                                    >
                                        {copiedVoucher ? (
                                            <>
                                                <Check className="h-3 w-3" /> Disalin
                                            </>
                                        ) : (
                                            <>
                                                <Copy className="h-3 w-3" /> Salin
                                            </>
                                        )}
                                    </button>
                                </div>
                                <p className="text-center text-[10px] text-[#797F85]">
                                    Masukkan kode di halaman Keranjang sebelum checkout.
                                </p>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:col-span-8">
                            {products.data.slice(0, 3).map((product, idx) => (
                                <ProductCard key={`promo-${product.id}`} product={product} index={idx} />
                            ))}
                        </div>
                    </div>
                )}

                {/* Flash Sale Strip */}
                {flashSale && flashSale.products.length > 0 && (
                    <div className="rounded-3xl bg-[#0050BD] p-6 text-white">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-3">
                                <Flame className="h-5 w-5 text-[#FDB813]" />
                                <h2 className="text-lg font-bold">{flashSale.name}</h2>
                                <span className="rounded-md bg-[#D33534] px-2.5 py-1 text-xs font-bold">
                                    {countdown}
                                </span>
                            </div>
                            <span className="text-xs text-[#E6F4FF]">Stok terbatas sesuai ketersediaan</span>
                        </div>
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {flashSale.products.slice(0, 4).map((p, idx) => {
                                const pct = discountPercent(p.base_price, p.compare_at_price);
                                return (
                                    <Link
                                        key={p.id}
                                        href={`/produk/${p.slug}`}
                                        className="rounded-2xl bg-white p-3 text-[#19222A] transition hover:-translate-y-0.5"
                                    >
                                        <div className="relative aspect-[4/3] overflow-hidden rounded-xl bg-[#F7F8F9]">
                                            <img
                                                src={productThumbnail(p.images, p.id + idx)}
                                                alt={p.name}
                                                className="h-full w-full object-cover"
                                            />
                                            {pct !== null && (
                                                <span className="absolute top-2 left-2 rounded bg-[#D33534] px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                    {pct}%
                                                </span>
                                            )}
                                        </div>
                                        <div className="mt-2 line-clamp-1 text-xs font-bold">{p.name}</div>
                                        <div className="mt-1 text-sm font-bold text-[#006DEA]">
                                            {formatRupiah(p.base_price)}
                                        </div>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                )}

                {/* Main Filter + Catalog Grid */}
                <div id="katalog-produk" className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {/* Sidebar Filters */}
                    <aside className="lg:col-span-3">
                        <div className="flex items-center justify-between lg:hidden">
                            <button
                                type="button"
                                onClick={() => setShowFilters((p) => !p)}
                                className="inline-flex items-center gap-2 rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-xs font-bold"
                            >
                                <Filter className="h-4 w-4 text-[#006DEA]" />
                                Filter Spesifikasi
                            </button>
                            <span className="text-xs text-[#797F85]">{products.total} produk</span>
                        </div>

                        <div
                            className={`mt-3 space-y-4 rounded-2xl border border-[#E3E8EE] bg-white p-5 lg:mt-0 lg:block ${
                                showFilters ? 'block' : 'hidden'
                            }`}
                        >
                            <div className="flex items-center justify-between">
                                <h2 className="text-sm font-bold text-[#19222A]">Filter Spesifikasi</h2>
                                <Link href="/toko" className="text-xs font-semibold text-[#006DEA]">
                                    Reset
                                </Link>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Kondisi</label>
                                <select
                                    value={filters.condition || ''}
                                    onChange={(e) => applyFilter({ condition: e.target.value || undefined })}
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua Kondisi</option>
                                    <option value="new">Baru Resmi</option>
                                    <option value="used">Bekas Berkualitas (QC)</option>
                                </select>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Merek</label>
                                <select
                                    value={filters.brand || ''}
                                    onChange={(e) => applyFilter({ brand: e.target.value || undefined })}
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua Merek</option>
                                    {brands.map((b) => (
                                        <option key={b.id} value={b.slug}>
                                            {b.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Prosesor</label>
                                <select
                                    value={filters.processor_brand || ''}
                                    onChange={(e) =>
                                        applyFilter({ processor_brand: e.target.value || undefined })
                                    }
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua Prosesor</option>
                                    <option value="Intel">Intel</option>
                                    <option value="AMD">AMD Ryzen</option>
                                    <option value="Apple">Apple Silicon</option>
                                </select>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Minimal RAM</label>
                                <select
                                    value={filters.ram_gb || ''}
                                    onChange={(e) => applyFilter({ ram_gb: e.target.value || undefined })}
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua RAM</option>
                                    <option value="8">8 GB+</option>
                                    <option value="16">16 GB+</option>
                                    <option value="32">32 GB+</option>
                                </select>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Minimal Storage</label>
                                <select
                                    value={filters.storage_gb || ''}
                                    onChange={(e) => applyFilter({ storage_gb: e.target.value || undefined })}
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua Kapasitas</option>
                                    <option value="256">256 GB+</option>
                                    <option value="512">512 GB+</option>
                                    <option value="1000">1 TB+</option>
                                </select>
                            </div>

                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Grade Unit Bekas</label>
                                <select
                                    value={filters.grade || ''}
                                    onChange={(e) => applyFilter({ grade: e.target.value || undefined })}
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
                                >
                                    <option value="">Semua Grade</option>
                                    <option value="a">Grade A (Mulus)</option>
                                    <option value="b">Grade B (Baik)</option>
                                    <option value="c">Grade C (Fungsional)</option>
                                </select>
                            </div>

                            <label className="flex items-center gap-2 text-xs font-medium text-[#19222A]">
                                <input
                                    type="checkbox"
                                    checked={Boolean(filters.in_stock)}
                                    onChange={(e) =>
                                        applyFilter({ in_stock: e.target.checked ? '1' : undefined })
                                    }
                                />
                                Hanya tampilkan stok tersedia
                            </label>
                        </div>
                    </aside>

                    {/* Products Grid */}
                    <div className="lg:col-span-9">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E3E8EE] bg-white px-4 py-3">
                            <span className="text-xs text-[#797F85]">
                                Menampilkan <strong className="text-[#19222A]">{products.total}</strong> produk
                            </span>
                            <div className="flex items-center gap-2">
                                <span className="text-xs text-[#797F85]">Urutkan:</span>
                                <select
                                    value={filters.sort || 'latest'}
                                    onChange={(e) => applyFilter({ sort: e.target.value })}
                                    className="rounded-lg border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-1.5 text-xs font-semibold"
                                >
                                    <option value="latest">Terbaru</option>
                                    <option value="bestselling">Terlaris</option>
                                    <option value="price_asc">Termurah</option>
                                    <option value="price_desc">Termahal</option>
                                </select>
                            </div>
                        </div>

                        {products.data.length === 0 ? (
                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-10 text-center">
                                <p className="text-sm font-bold text-[#19222A]">
                                    Tidak ada produk yang cocok dengan filter Anda.
                                </p>
                                <Link
                                    href="/toko"
                                    className="mt-4 inline-block rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white"
                                >
                                    Tampilkan Semua Produk
                                </Link>
                            </div>
                        ) : (
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3">
                                {products.data.map((product, idx) => (
                                    <ProductCard key={product.id} product={product} index={idx} />
                                ))}
                            </div>
                        )}

                        {products.last_page > 1 && (
                            <div className="mt-6 flex flex-wrap justify-center gap-2">
                                {products.links.map((link, idx) =>
                                    link.url ? (
                                        <Link
                                            key={idx}
                                            href={link.url}
                                            className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                                link.active
                                                    ? 'bg-[#006DEA] text-white'
                                                    : 'border border-[#E3E8EE] bg-white text-[#19222A]'
                                            }`}
                                            dangerouslySetInnerHTML={{ __html: link.label }}
                                        />
                                    ) : null,
                                )}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </SiteLayout>
    );
}
