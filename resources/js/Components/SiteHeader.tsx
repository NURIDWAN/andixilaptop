import { Link, usePage } from '@inertiajs/react';
import { Laptop, Menu, Search, ShoppingBag, ShieldCheck, X } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
import { formatRupiah } from '@/lib/format';
import { SharedPageProps } from '@/types/storefront';

interface SuggestionItem {
    id: number;
    name: string;
    slug: string;
    brand?: string | null;
    processor?: string | null;
    price: number;
}

interface SiteHeaderProps {
    variant?: 'company' | 'store' | 'checkout';
    activeNav?: string;
}

export function SiteHeader({ variant = 'company', activeNav = '' }: SiteHeaderProps) {
    const { auth, store, cartCount } = usePage<SharedPageProps>().props;
    const [mobileOpen, setMobileOpen] = useState(false);
    const [mobileSearchOpen, setMobileSearchOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [suggestions, setSuggestions] = useState<SuggestionItem[]>([]);
    const [showSuggestions, setShowSuggestions] = useState(false);

    useEffect(() => {
        if (variant !== 'store' || searchQuery.trim().length < 2) {
            return;
        }

        const handle = setTimeout(async () => {
            try {
                const res = await fetch(
                    `/api/search-suggestions?q=${encodeURIComponent(searchQuery.trim())}`,
                );
                if (res.ok) {
                    const json = (await res.json()) as { items: SuggestionItem[] };
                    setSuggestions(json.items ?? []);
                    setShowSuggestions(true);
                }
            } catch {
                // Silent fallback if autocomplete request fails
            }
        }, 250);

        return () => clearTimeout(handle);
    }, [searchQuery, variant]);

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (!searchQuery.trim()) return;
        window.location.href = `/toko?search=${encodeURIComponent(searchQuery.trim())}`;
    };

    const navLinks = [
        { key: 'home', label: 'Home', href: '/' },
        { key: 'services', label: 'Layanan', href: '/layanan' },
        { key: 'about', label: 'Tentang Kami', href: '/tentang-kami' },
        { key: 'store', label: 'Toko Online', href: '/toko' },
        { key: 'blog', label: 'Artikel & Panduan', href: '/blog' },
        { key: 'contact', label: 'Kontak', href: '/kontak' },
    ];

    const brandLogoMark = store.logo_url ? (
        <img
            src={store.logo_url}
            alt={store.name}
            className="h-9 w-auto max-w-[140px] rounded-lg object-contain"
        />
    ) : (
        <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#006DEA] text-white">
            <Laptop className="h-5 w-5" />
        </span>
    );

    const authActions = auth.user ? (
        <Link
            href="/akun"
            className="rounded-full bg-[#E6F4FF] px-4 py-2 text-[13px] font-semibold text-[#006DEA] hover:bg-[#DCEFFF]"
        >
            {auth.user.name.split(' ')[0]}
        </Link>
    ) : (
        <div className="hidden items-center gap-2 sm:flex">
            <Link
                href="/masuk"
                className="rounded-full border border-[#006DEA] px-4 py-1.5 text-[13px] font-semibold text-[#006DEA] hover:bg-[#E6F4FF]"
            >
                Masuk
            </Link>
            <Link
                href="/daftar"
                className="rounded-full bg-[#006DEA] px-4 py-1.5 text-[13px] font-semibold text-white hover:bg-[#0050BD]"
            >
                Daftar
            </Link>
        </div>
    );

    return (
        <header className="sticky top-0 z-40 w-full bg-white shadow-[0_1px_4px_rgba(25,34,42,0.06)]">
            {/* Main Bar */}
            {variant === 'store' ? (
                <div className="mx-auto max-w-[1200px] px-4 py-3 sm:px-6">
                    {/* Mobile Store Bar */}
                    <div className="flex items-center justify-between gap-3 sm:hidden">
                        <Link href="/" className="flex shrink-0 items-center gap-2.5">
                            {brandLogoMark}
                            <span className="text-[16px] font-bold text-[#19222A]">{store.name}</span>
                        </Link>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() => setMobileSearchOpen((prev) => !prev)}
                                className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A]"
                                aria-label="Cari produk"
                            >
                                <Search className="h-4 w-4" />
                            </button>
                            <Link
                                href="/keranjang"
                                className="relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A]"
                                aria-label="Keranjang Belanja"
                            >
                                <ShoppingBag className="h-4 w-4" />
                                {cartCount > 0 && (
                                    <span className="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white">
                                        {cartCount}
                                    </span>
                                )}
                            </Link>
                            <button
                                type="button"
                                onClick={() => setMobileOpen((prev) => !prev)}
                                className="flex h-9 w-9 items-center justify-center rounded-lg border border-[#E3E8EE] text-[#19222A]"
                                aria-label="Toggle menu"
                            >
                                {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                            </button>
                        </div>
                    </div>

                    {mobileSearchOpen && (
                        <form
                            onSubmit={handleSearchSubmit}
                            className="mt-3 flex items-center rounded-full border border-[#C8CBCD] bg-[#F7F8F9] pl-4 pr-1.5 sm:hidden"
                        >
                            <input
                                type="search"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Cari laptop, SSD, RAM..."
                                className="w-full bg-transparent py-2 text-xs text-[#19222A] outline-none placeholder:text-[#797F85]"
                            />
                            <button
                                type="submit"
                                aria-label="Cari produk"
                                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white"
                            >
                                <Search className="h-3.5 w-3.5" />
                            </button>
                        </form>
                    )}

                    {/* Desktop Store Bar */}
                    <div className="hidden items-center gap-3 sm:flex md:gap-5">
                        <Link href="/" className="flex shrink-0 items-center gap-2.5">
                            {brandLogoMark}
                            <span className="flex flex-col">
                                <span className="text-[17px] leading-tight font-bold text-[#19222A]">
                                    {store.name} Store
                                </span>
                                <span className="text-[10px] font-semibold text-[#006DEA]">
                                    {store.tagline || 'Official Laptop & Parts'}
                                </span>
                            </span>
                        </Link>

                        <form
                            onSubmit={handleSearchSubmit}
                            className="relative flex flex-1 items-center rounded-full border border-[#C8CBCD] bg-[#F7F8F9] pl-4 pr-1.5 focus-within:border-[#006DEA] focus-within:bg-white"
                        >
                            <input
                                type="search"
                                value={searchQuery}
                                onChange={(e) => {
                                    const next = e.target.value;
                                    setSearchQuery(next);
                                    if (next.trim().length < 2) {
                                        setSuggestions([]);
                                    }
                                }}
                                onFocus={() => suggestions.length > 0 && setShowSuggestions(true)}
                                onBlur={() => setTimeout(() => setShowSuggestions(false), 180)}
                                placeholder="Cari laptop kerja, ThinkPad, MacBook, SSD NVMe, atau RAM..."
                                className="w-full bg-transparent py-2 text-[13px] text-[#19222A] outline-none placeholder:text-[#797F85]"
                            />
                            <button
                                type="submit"
                                aria-label="Cari produk"
                                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white hover:bg-[#0050BD]"
                            >
                                <Search className="h-4 w-4" />
                            </button>

                            {showSuggestions && suggestions.length > 0 && (
                                <div className="absolute top-full right-0 left-0 z-50 mt-1.5 overflow-hidden rounded-xl border border-[#E3E8EE] bg-white shadow-lg">
                                    {suggestions.map((item) => (
                                        <Link
                                            key={item.id}
                                            href={`/produk/${item.slug}`}
                                            className="flex items-center justify-between px-4 py-2.5 text-sm hover:bg-[#F7F8F9]"
                                        >
                                            <div>
                                                <div className="font-semibold text-[#19222A]">{item.name}</div>
                                                <div className="text-xs text-[#797F85]">
                                                    {[item.brand, item.processor].filter(Boolean).join(' · ')}
                                                </div>
                                            </div>
                                            <span className="font-semibold text-[#006DEA]">
                                                {formatRupiah(item.price)}
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            )}
                        </form>

                        <div className="flex shrink-0 items-center gap-2.5">
                            <Link
                                href="/keranjang"
                                className="relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]"
                                aria-label="Keranjang Belanja"
                            >
                                <ShoppingBag className="h-4 w-4" />
                                {cartCount > 0 && (
                                    <span className="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white">
                                        {cartCount}
                                    </span>
                                )}
                            </Link>

                            {authActions}
                        </div>
                    </div>
                </div>
            ) : variant === 'checkout' ? (
                <div className="mx-auto flex max-w-[1200px] items-center justify-between px-4 py-3.5 sm:px-6">
                    <Link href="/toko" className="flex items-center gap-2.5">
                        {brandLogoMark}
                        <div>
                            <div className="text-[17px] leading-tight font-bold text-[#19222A]">
                                {store.name} Checkout
                            </div>
                            <div className="text-[10px] font-semibold text-[#006DEA]">
                                Pengiriman &amp; Pembayaran Aman
                            </div>
                        </div>
                    </Link>

                    <div className="inline-flex items-center gap-1.5 rounded-full bg-[#E2EEDB] px-3.5 py-1.5 text-xs font-semibold text-[#1C832A]">
                        <ShieldCheck className="h-4 w-4" />
                        Checkout Aman · Garansi Resmi Toko
                    </div>
                </div>
            ) : (
                <div className="mx-auto flex max-w-[1200px] items-center justify-between px-4 py-3.5 sm:px-6">
                    <Link href="/" className="flex items-center gap-2.5">
                        {brandLogoMark}
                        <div className="flex flex-col">
                            <span className="text-[18px] leading-tight font-bold text-[#19222A]">
                                {store.name}
                            </span>
                            <span className="text-[10px] font-semibold text-[#006DEA]">{store.tagline}</span>
                        </div>
                    </Link>

                    <nav className="hidden items-center gap-6 lg:flex">
                        {navLinks.map((link) => (
                            <Link
                                key={link.key}
                                href={link.href}
                                className={`text-[14px] transition-colors ${
                                    activeNav === link.key
                                        ? 'font-semibold text-[#006DEA]'
                                        : 'font-medium text-[#19222AB3] hover:text-[#006DEA]'
                                }`}
                            >
                                {link.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex items-center gap-2.5">
                        <Link
                            href="/keranjang"
                            className="relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]"
                            aria-label="Keranjang"
                        >
                            <ShoppingBag className="h-4 w-4" />
                            {cartCount > 0 && (
                                <span className="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white">
                                    {cartCount}
                                </span>
                            )}
                        </Link>
                        {authActions}
                        <button
                            type="button"
                            onClick={() => setMobileOpen((prev) => !prev)}
                            className="flex h-9 w-9 items-center justify-center rounded-lg border border-[#E3E8EE] lg:hidden"
                            aria-label="Toggle menu"
                        >
                            {mobileOpen ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
                        </button>
                    </div>
                </div>
            )}

            {/* Mobile Drawer */}
            {mobileOpen && (
                <div className="border-t border-[#E3E8EE] bg-white px-4 py-4 lg:hidden">
                    <div className="flex flex-col gap-3">
                        {navLinks.map((link) => (
                            <Link
                                key={link.key}
                                href={link.href}
                                onClick={() => setMobileOpen(false)}
                                className={`text-sm font-medium ${
                                    activeNav === link.key ? 'text-[#006DEA]' : 'text-[#19222A]'
                                }`}
                            >
                                {link.label}
                            </Link>
                        ))}
                        <div className="mt-2 flex gap-2 border-t border-[#E3E8EE] pt-3">
                            <Link
                                href={auth.user ? '/akun' : '/masuk'}
                                className="flex-1 rounded-full border border-[#006DEA] py-2 text-center text-xs font-semibold text-[#006DEA]"
                            >
                                {auth.user ? 'Akun Saya' : 'Masuk / Daftar'}
                            </Link>
                            <Link
                                href="/toko"
                                className="flex-1 rounded-full bg-[#006DEA] py-2 text-center text-xs font-semibold text-white"
                            >
                                Toko Online
                            </Link>
                        </div>
                    </div>
                </div>
            )}
        </header>
    );
}
