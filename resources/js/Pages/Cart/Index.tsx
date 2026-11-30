import { Link, router } from '@inertiajs/react';
import { Minus, Plus, Tag, Trash2, Wrench, X } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { formatRupiah, productThumbnail } from '@/lib/format';
import { CartSummaryData, ProductData } from '@/types/storefront';

export default function CartIndex({
    cart,
    crossSellProducts,
    cartAddon,
}: {
    cart: CartSummaryData;
    crossSellProducts: ProductData[];
    cartAddon?: { id: number; title: string; addon_prompt?: string | null } | null;
}) {
    const [voucherCode, setVoucherCode] = useState('');

    const updateQty = (itemId: number, quantity: number) => {
        router.patch(`/keranjang/items/${itemId}`, { quantity }, { preserveScroll: true });
    };

    const removeItem = (itemId: number) => {
        router.delete(`/keranjang/items/${itemId}`, { preserveScroll: true });
    };

    const handleVoucher = (e: FormEvent) => {
        e.preventDefault();
        if (!voucherCode.trim()) return;
        router.post('/keranjang/voucher', { code: voucherCode.trim() }, { preserveScroll: true });
    };

    return (
        <SiteLayout variant="store">
            <SeoHead title="Keranjang Belanja" noindex />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                {/* Stepper */}
                <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-bold text-[#19222A]">
                        Keranjang Belanja ({cart.items.length})
                    </h1>
                    <div className="flex items-center gap-3 text-xs font-semibold">
                        <span className="inline-flex items-center gap-1.5 text-[#006DEA]">
                            <span className="flex h-6 w-6 items-center justify-center rounded-full bg-[#006DEA] text-white">
                                1
                            </span>
                            Keranjang
                        </span>
                        <span className="text-[#C8CBCD]">——</span>
                        <span className="inline-flex items-center gap-1.5 text-[#797F85]">
                            <span className="flex h-6 w-6 items-center justify-center rounded-full border border-[#C8CBCD]">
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

                {cart.items.length === 0 ? (
                    <div className="rounded-3xl border border-[#E3E8EE] bg-white p-12 text-center">
                        <p className="text-base font-bold text-[#19222A]">Keranjang belanja Anda kosong.</p>
                        <p className="mt-1 text-xs text-[#797F85]">
                            Jelajahi laptop baru bergaransi resmi dan unit bekas Grade A+ di Toko Online.
                        </p>
                        <Link
                            href="/toko"
                            className="mt-5 inline-block rounded-full bg-[#006DEA] px-6 py-2.5 text-xs font-bold text-white"
                        >
                            Mulai Belanja →
                        </Link>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        {/* Cart Items */}
                        <div className="space-y-4 lg:col-span-8">
                            <div className="overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white">
                                <div className="flex items-center justify-between border-b border-[#E3E8EE] bg-[#F7F8F9] px-5 py-3 text-xs font-semibold">
                                    <span>Andixi Official Store</span>
                                    <span className="text-[#1C832A]">Lolos QC · Garansi Terlacak</span>
                                </div>

                                <div className="divide-y divide-[#E3E8EE]">
                                    {cart.items.map((item) => (
                                        <div key={item.id} className="flex gap-4 p-5">
                                            <img
                                                src={item.image || productThumbnail([], item.product_id)}
                                                alt={item.product_name}
                                                className="h-20 w-24 shrink-0 rounded-xl border border-[#E3E8EE] object-cover"
                                            />
                                            <div className="flex flex-1 flex-col justify-between">
                                                <div className="flex items-start justify-between gap-3">
                                                    <div>
                                                        <Link
                                                            href={`/produk/${item.product_slug}`}
                                                            className="text-sm font-bold text-[#19222A] hover:text-[#006DEA]"
                                                        >
                                                            {item.product_name}
                                                        </Link>
                                                        <div className="mt-0.5 text-xs text-[#797F85]">
                                                            {item.variant_label}
                                                        </div>
                                                        <span className="mt-1.5 inline-block rounded bg-[#E6F4FF] px-2 py-0.5 text-[10px] font-semibold text-[#006DEA]">
                                                            {item.warranty_label}
                                                        </span>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => removeItem(item.id)}
                                                        className="text-[#797F85] hover:text-[#D33534]"
                                                        aria-label="Hapus item"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                </div>

                                                <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                                                    <div className="text-sm font-bold text-[#19222A]">
                                                        {formatRupiah(item.unit_price)}
                                                    </div>

                                                    {item.unit_id ? (
                                                        <span className="text-xs font-semibold text-[#797F85]">
                                                            1 Unit Eksklusif
                                                        </span>
                                                    ) : (
                                                        <div className="inline-flex items-center rounded-full border border-[#E3E8EE] px-2 py-0.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => updateQty(item.id, item.quantity - 1)}
                                                                className="p-1 text-[#797F85]"
                                                                aria-label="Kurangi"
                                                            >
                                                                <Minus className="h-3 w-3" />
                                                            </button>
                                                            <span className="w-7 text-center text-xs font-bold">
                                                                {item.quantity}
                                                            </span>
                                                            <button
                                                                type="button"
                                                                onClick={() => updateQty(item.id, item.quantity + 1)}
                                                                disabled={item.quantity >= item.max_qty}
                                                                className="p-1 text-[#797F85] disabled:opacity-40"
                                                                aria-label="Tambah"
                                                            >
                                                                <Plus className="h-3 w-3" />
                                                            </button>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            {/* Workshop Add-on Banner */}
                            {cartAddon && (
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#E1F1FF] p-4">
                                    <div className="flex items-center gap-3">
                                        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#006DEA]">
                                            <Wrench className="h-4 w-4" />
                                        </span>
                                        <div>
                                            <div className="text-xs font-bold text-[#19222A]">
                                                {cartAddon.title}
                                            </div>
                                            <div className="text-[11px] text-[#797F85]">
                                                {cartAddon.addon_prompt ||
                                                    'Cantumkan di catatan checkout agar teknisi memasang sebelum unit dikirim atau diambil.'}
                                            </div>
                                        </div>
                                    </div>
                                    <Link
                                        href="/layanan"
                                        className="rounded-full border border-[#006DEA] bg-white px-4 py-1.5 text-xs font-bold text-[#006DEA]"
                                    >
                                        Lihat Layanan
                                    </Link>
                                </div>
                            )}
                        </div>

                        {/* Summary Sidebar */}
                        <aside className="space-y-4 lg:col-span-4">
                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <h2 className="text-sm font-bold text-[#19222A]">Kode Promo &amp; Voucher</h2>

                                {cart.voucher ? (
                                    <div className="mt-3 flex items-center justify-between rounded-xl border border-[#006DEA]/30 bg-[#E6F4FF] px-3.5 py-2.5 text-xs">
                                        <span className="inline-flex items-center gap-1.5 font-bold text-[#006DEA]">
                                            <Tag className="h-3.5 w-3.5" />
                                            {cart.voucher.code} (-{formatRupiah(cart.voucher.discount_amount)})
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() => router.delete('/keranjang/voucher')}
                                            className="text-[#797F85] hover:text-[#D33534]"
                                            aria-label="Hapus voucher"
                                        >
                                            <X className="h-4 w-4" />
                                        </button>
                                    </div>
                                ) : (
                                    <form onSubmit={handleVoucher} className="mt-3 flex gap-2">
                                        <input
                                            type="text"
                                            value={voucherCode}
                                            onChange={(e) => setVoucherCode(e.target.value)}
                                            placeholder="Masukkan kode voucher"
                                            className="flex-1 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs uppercase outline-none focus:border-[#006DEA]"
                                        />
                                        <button
                                            type="submit"
                                            className="rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white"
                                        >
                                            Pakai
                                        </button>
                                    </form>
                                )}
                            </div>

                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <h2 className="text-base font-bold text-[#19222A]">Ringkasan Belanja</h2>
                                <div className="mt-4 space-y-2.5 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-[#797F85]">Subtotal Produk</span>
                                        <span className="font-semibold">{formatRupiah(cart.subtotal)}</span>
                                    </div>
                                    {cart.compare_savings > 0 && (
                                        <div className="flex justify-between">
                                            <span className="text-[#797F85]">Hemat Harga Coret</span>
                                            <span className="font-semibold text-[#1C832A]">
                                                -{formatRupiah(cart.compare_savings)}
                                            </span>
                                        </div>
                                    )}
                                    {cart.discount_amount > 0 && (
                                        <div className="flex justify-between">
                                            <span className="text-[#797F85]">Diskon Voucher</span>
                                            <span className="font-semibold text-[#1C832A]">
                                                -{formatRupiah(cart.discount_amount)}
                                            </span>
                                        </div>
                                    )}
                                </div>

                                <div className="mt-4 flex items-center justify-between border-t border-[#E3E8EE] pt-4">
                                    <span className="text-sm font-bold">Total Sementara</span>
                                    <span className="text-xl font-bold text-[#006DEA]">
                                        {formatRupiah(cart.total_after_discount)}
                                    </span>
                                </div>

                                <Link
                                    href="/checkout"
                                    className="mt-5 block rounded-full bg-[#006DEA] py-3 text-center text-xs font-bold text-white hover:bg-[#0050BD]"
                                >
                                    Lanjut ke Pengiriman ({cart.items.length}) →
                                </Link>
                                <p className="mt-2.5 text-center text-[11px] text-[#797F85]">
                                    Ongkos kirim &amp; asuransi dihitung di halaman berikutnya.
                                </p>
                            </div>
                        </aside>
                    </div>
                )}

                {crossSellProducts.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-lg font-bold text-[#19222A]">Lengkapi Setup Kerja &amp; Upgrade Anda</h2>
                        <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {crossSellProducts.map((p, idx) => (
                                <ProductCard key={p.id} product={p} index={idx} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </SiteLayout>
    );
}
