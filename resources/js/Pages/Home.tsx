import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    Clock,
    Cpu,
    Laptop,
    MapPin,
    Phone,
    ShieldCheck,
    ShoppingBag,
    Star,
    Wrench,
} from 'lucide-react';
import { HeroBanner } from '@/Components/HeroBanner';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl } from '@/lib/format';
import { BannerData, PostData, ProductData, SharedPageProps } from '@/types/storefront';

interface TestimonialItem {
    id: number | string;
    customer_name: string;
    customer_role?: string | null;
    product_bought?: string | null;
    rating: number;
    content: string;
}

interface FeaturedServiceItem {
    id: number;
    title: string;
    slug: string;
    category: string;
    description?: string | null;
    price_label?: string | null;
}

interface HomeCmsData {
    hero_badge?: string;
    hero_title?: string;
    hero_subtitle?: string;
    hero_cta_label?: string;
    hero_cta_url?: string;
    hero_secondary_cta_label?: string;
    hero_secondary_cta_url?: string;
    hero_trust_text?: string;
    hero_image?: string;
    quick_highlights: Array<{ icon: string; title: string; description: string; href: string }>;
    about_badge: string;
    about_title: string;
    about_description: string;
    about_exp_value: string;
    about_exp_label: string;
    about_badges: string[];
    about_images: { image_1: string; image_2: string; image_3: string };
    stats: Array<{ value: string; label: string }>;
    services_badge: string;
    services_title: string;
    store_title: string;
    store_subtitle: string;
    vision_title: string;
    vision_image: string;
    vision_items: string[];
    reviews_title: string;
    reviews_subtitle: string;
    location_badge: string;
    location_title: string;
}


interface GoogleReviewsSummary {
    rating: number | null;
    user_rating_count: number;
}

interface HomeProps {
    featuredProducts: ProductData[];
    testimonials: TestimonialItem[];
    googleReviewsSummary: GoogleReviewsSummary;

    latestPosts: PostData[];
    heroBanner?: BannerData | null;
    ctaBanner?: BannerData | null;
    featuredServices: FeaturedServiceItem[];
    categories: Array<{ id: number; name: string; slug: string; description?: string | null }>;
    cms: HomeCmsData;
}

const HIGHLIGHT_ICONS = {
    wrench: Wrench,
    cpu: Cpu,
    'shopping-bag': ShoppingBag,
    'shield-check': ShieldCheck,
};

export default function Home({
    featuredProducts,
    testimonials,
    googleReviewsSummary,

    latestPosts,
    heroBanner,
    ctaBanner,
    featuredServices,
    categories,
    cms,
}: HomeProps) {
    const { store } = usePage<SharedPageProps>().props;

    const jsonLd = [
        {
            '@context': 'https://schema.org',
            '@type': 'Organization',
            name: store.name,
            url: typeof window !== 'undefined' ? window.location.origin : 'https://andixilaptop.id',
            telephone: store.phone,
            email: store.email,
            address: {
                '@type': 'PostalAddress',
                streetAddress: store.address,
                addressCountry: 'ID',
            },
        },
        {
            '@context': 'https://schema.org',
            '@type': 'WebSite',
            name: store.name,
            url: typeof window !== 'undefined' ? window.location.origin : 'https://andixilaptop.id',
            potentialAction: {
                '@type': 'SearchAction',
                target: '/toko?search={search_term_string}',
                'query-input': 'required name=search_term_string',
            },
        },
    ];

    return (
        <SiteLayout variant="company" activeNav="home">
            <SeoHead
                title={`${store.name} — ${store.tagline || 'Service & Toko Laptop Baru & Bekas Bergaransi'}`}
                description={
                    heroBanner?.subtitle ||
                    'Diagnosa cepat, perbaikan hardware & logic board, upgrade RAM/SSD, serta toko laptop baru dan bekas Grade A+ bergaransi resmi dan toko.'
                }
                jsonLd={jsonLd}
            />

            {/* Hero Section */}
            <HeroBanner
                imageSrc={cms.hero_image || heroBanner?.image_url || '/images/template/tpl-01-0eb0108b8f.png'}
                imageAlt={cms.hero_title || heroBanner?.title || `Laptop Unggulan ${store.name}`}
            >
                {(cms.hero_badge || heroBanner?.badge) && (
                    <span className="inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-[11px] font-bold tracking-wider text-white uppercase backdrop-blur">
                        <ShieldCheck className="h-3.5 w-3.5" />
                        {cms.hero_badge || heroBanner?.badge}
                    </span>
                )}

                <h1 className="mt-4 text-3xl leading-tight font-bold text-white sm:text-[44px] sm:leading-[49px]">
                    {cms.hero_title || heroBanner?.title || `Service & Toko Laptop Terpercaya — ${store.name}`}
                </h1>

                {(cms.hero_subtitle || heroBanner?.subtitle) && (
                    <p className="mt-4 max-w-xl text-[15px] leading-relaxed text-[#E6F4FF]">
                        {cms.hero_subtitle || heroBanner?.subtitle}
                    </p>
                )}

                <div className="mt-6 flex flex-wrap items-center gap-4">
                    <Link
                        href={cms.hero_cta_url || heroBanner?.cta_url || '/kontak'}
                        className="inline-flex h-11 items-center rounded-full bg-[#0A1E5C] px-6 text-sm font-bold text-white shadow-md hover:bg-[#001440]"
                    >
                        {cms.hero_cta_label || heroBanner?.cta_label || 'Booking Service'}
                    </Link>

                    <Link
                        href={cms.hero_secondary_cta_url || '/toko'}
                        className="inline-flex h-11 items-center gap-2 rounded-full border border-white/40 bg-white/15 px-6 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25"
                    >
                        <ShoppingBag className="h-4 w-4" />
                        <span>{cms.hero_secondary_cta_label || 'Toko Online'}</span>
                    </Link>
                </div>

                {(cms.hero_trust_text || heroBanner?.trust_text) && (
                    <div className="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#19222A] shadow-sm">
                        <Star className="h-4 w-4 fill-[#FDB813] text-[#FDB813]" />
                        <span>{cms.hero_trust_text || heroBanner?.trust_text}</span>
                    </div>
                )}
            </HeroBanner>

            {/* 3 Quick Highlight Cards */}
            {cms.quick_highlights.length > 0 && (
                <section className="mx-auto mt-6 max-w-[1200px] px-5 pb-6 sm:px-8">
                    <div className="grid grid-cols-1 gap-4 rounded-2xl bg-[#006DEA] p-5 text-white shadow-lg md:grid-cols-3 md:p-6">
                        {cms.quick_highlights.map((card) => {
                            const Icon =
                                HIGHLIGHT_ICONS[card.icon as keyof typeof HIGHLIGHT_ICONS] ?? Wrench;
                            return (
                                <Link
                                    key={card.title}
                                    href={card.href || '/layanan'}
                                    className="flex items-start gap-3.5 rounded-xl bg-white/10 p-4 transition hover:bg-white/15"
                                >
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#006DEA]">
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <h2 className="text-sm font-bold">{card.title}</h2>
                                        <p className="mt-1 text-xs leading-relaxed text-[#E6F4FF]">
                                            {card.description}
                                        </p>
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                </section>
            )}

            {/* About & Stats */}
            <section className="mx-auto max-w-[1200px] px-4 py-10 sm:px-6">
                <div className="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                    <div className="grid grid-cols-2 gap-3 lg:col-span-5">
                        <img
                            src={cms.about_images.image_1}
                            alt={`Teknisi ${store.name}`}
                            loading="lazy"
                            className="h-44 w-full rounded-2xl object-cover"
                        />
                        <img
                            src={cms.about_images.image_2}
                            alt="Perbaikan Hardware"
                            loading="lazy"
                            className="h-44 w-full rounded-2xl object-cover"
                        />
                        <div className="flex flex-col justify-center rounded-2xl bg-[#006DEA] p-5 text-white">
                            <span className="text-2xl font-bold">{cms.about_exp_value}</span>
                            <span className="mt-1 text-xs text-[#E6F4FF]">{cms.about_exp_label}</span>
                        </div>
                        <img
                            src={cms.about_images.image_3}
                            alt="Pengecekan QC Laptop"
                            loading="lazy"
                            className="h-40 w-full rounded-2xl object-cover"
                        />
                    </div>

                    <div className="lg:col-span-7">
                        <span className="inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold tracking-wider text-[#006DEA] uppercase">
                            {cms.about_badge}
                        </span>
                        <h2 className="mt-3 text-2xl font-bold text-[#19222A] sm:text-3xl">
                            {cms.about_title}
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-[#797F85]">
                            {cms.about_description}
                        </p>

                        {cms.about_badges.length > 0 && (
                            <div className="mt-5 flex flex-wrap gap-3">
                                {cms.about_badges.map((item) => (
                                    <span
                                        key={item}
                                        className="inline-flex items-center gap-2 rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-xs font-semibold text-[#19222A]"
                                    >
                                        <CheckCircle2 className="h-4 w-4 text-[#006DEA]" />
                                        {item}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                </div>

                {cms.stats.length > 0 && (
                    <div className="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        {cms.stats.map((stat) => (
                            <div
                                key={stat.label}
                                className="rounded-2xl border border-[#E3E8EE] bg-white p-5 text-center"
                            >
                                <div className="text-2xl font-bold text-[#006DEA]">{stat.value}</div>
                                <div className="mt-1 text-xs font-medium text-[#797F85]">{stat.label}</div>
                            </div>
                        ))}
                    </div>
                )}
            </section>

            {/* Services Overview */}
            {featuredServices.length > 0 && (
                <section className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <span className="inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold tracking-wider text-[#006DEA] uppercase">
                                {cms.services_badge}
                            </span>
                            <h2 className="mt-2 text-2xl font-bold text-[#19222A]">{cms.services_title}</h2>
                        </div>
                        <Link
                            href="/layanan"
                            className="inline-flex items-center gap-1.5 rounded-full border border-[#006DEA] px-4 py-2 text-xs font-semibold text-[#006DEA] hover:bg-[#E6F4FF]"
                        >
                            Semua Layanan <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {featuredServices.map((srv) => (
                            <div
                                key={srv.id}
                                className="flex flex-col rounded-2xl border border-[#E3E8EE] bg-white p-5"
                            >
                                <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]">
                                    <Laptop className="h-5 w-5" />
                                </span>
                                <h3 className="mt-4 text-base font-bold text-[#19222A]">{srv.title}</h3>
                                <p className="mt-2 flex-1 text-xs leading-relaxed text-[#797F85]">
                                    {srv.description}
                                </p>
                                <Link
                                    href="/layanan"
                                    className="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-[#006DEA] hover:underline"
                                >
                                    {srv.price_label || 'Selengkapnya'} →
                                </Link>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            {/* Featured Categories Strip */}
            {categories.length > 0 && (
                <section className="mx-auto max-w-[1200px] px-4 py-4 sm:px-6">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <span className="text-xs font-bold text-[#797F85]">Kategori Populer:</span>
                        {categories.map((cat) => (
                            <Link
                                key={cat.id}
                                href={`/toko?category=${cat.slug}`}
                                className="rounded-full border border-[#E3E8EE] bg-white px-4 py-1.5 text-xs font-semibold text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]"
                            >
                                {cat.name}
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {/* Store Preview */}
            <section className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="rounded-3xl bg-[#E1F1FF] p-6 sm:p-8">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-xl font-bold text-[#19222A] sm:text-2xl">
                                {cms.store_title}
                            </h2>
                            <p className="mt-1 text-xs text-[#797F85] sm:text-sm">{cms.store_subtitle}</p>
                        </div>
                        <Link
                            href="/toko"
                            className="inline-flex items-center gap-1.5 rounded-full bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD]"
                        >
                            Buka Toko Online →
                        </Link>
                    </div>

                    <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {featuredProducts.map((product, idx) => (
                            <ProductCard key={product.id} product={product} index={idx} />
                        ))}
                    </div>
                </div>
            </section>

            {/* Vision & Verified Reviews */}
            <section className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-5">
                        <img
                            src={cms.vision_image}
                            alt={`Workshop ${store.name}`}
                            loading="lazy"
                            className="h-44 w-full rounded-xl object-cover"
                        />
                        <h3 className="mt-5 text-lg font-bold text-[#19222A]">{cms.vision_title}</h3>
                        <ul className="mt-3 space-y-2.5 text-xs leading-relaxed text-[#797F85]">
                            {cms.vision_items.map((item) => (
                                <li key={item} className="flex items-start gap-2">
                                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#1C832A]" />
                                    <span>{item}</span>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-7">
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <h3 className="text-lg font-bold text-[#19222A]">{cms.reviews_title}</h3>
                                <p className="mt-0.5 text-xs font-semibold text-[#006DEA]">
                                    {googleReviewsSummary.rating !== null
                                                                        ? `${googleReviewsSummary.rating.toFixed(1)}★ · ${googleReviewsSummary.user_rating_count.toLocaleString('id-ID')} ulasan Google`
                                                                        : cms.reviews_subtitle}
                                </p>
                            </div>
                            <Link
                                href="/tentang-kami"
                                className="rounded-full border border-[#E3E8EE] px-4 py-1.5 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]"
                            >
                                Lihat Semua
                            </Link>
                        </div>

                        <div className="mt-5 space-y-3">
                            {testimonials.length === 0 ? (
                                <p className="rounded-xl bg-[#F7F8F9] p-4 text-xs text-[#797F85]">
                                    Testimoni pelanggan dapat ditambahkan melalui panel admin.
                                </p>
                            ) : (
                                testimonials.map((t) => (
                                    <div key={t.id} className="rounded-xl bg-[#F7F8F9] p-4">
                                        <div className="flex items-center justify-between">
                                            <div className="flex items-center gap-2.5">
                                                <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#DCEFFF] text-xs font-bold text-[#006DEA]">
                                                    {t.customer_name.slice(0, 1)}
                                                </span>
                                                <div>
                                                    <div className="text-xs font-bold text-[#19222A]">
                                                        {t.customer_name}
                                                    </div>
                                                    {t.product_bought && (
                                                        <div className="text-[11px] text-[#797F85]">
                                                            {t.product_bought}
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-0.5 text-[#FDB813]">
                                                {Array.from({ length: t.rating }).map((_, idx) => (
                                                    <Star key={idx} className="h-3.5 w-3.5 fill-current" />
                                                ))}
                                            </div>
                                        </div>
                                        <p className="mt-2.5 text-xs leading-relaxed text-[#797F85]">
                                            {t.content}
                                        </p>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            </section>

            {/* Latest Blog Posts (CP-05) */}
            {latestPosts.length > 0 && (
                <section className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                    <div className="flex items-center justify-between">
                        <h2 className="text-xl font-bold text-[#19222A]">Panduan &amp; Artikel Terbaru</h2>
                        <Link href="/blog" className="text-xs font-semibold text-[#006DEA] hover:underline">
                            Semua Artikel →
                        </Link>
                    </div>
                    <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                        {latestPosts.map((post) => (
                            <Link
                                key={post.id}
                                href={`/blog/${post.slug}`}
                                className="overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition hover:shadow-md"
                            >
                                {post.featured_image ? (
                                    <img
                                        src={post.featured_image}
                                        alt={post.title}
                                        loading="lazy"
                                        className="h-40 w-full object-cover"
                                    />
                                ) : (
                                    <div className="flex h-40 w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA]">
                                        <Laptop className="h-10 w-10 opacity-40" />
                                    </div>
                                )}
                                <div className="p-4">
                                    <div className="text-[11px] font-semibold text-[#006DEA]">
                                        {post.categories[0]?.name ?? 'Panduan'} · {post.reading_time_minutes} mnt
                                        baca
                                    </div>
                                    <h3 className="mt-1.5 line-clamp-2 text-sm font-bold text-[#19222A]">
                                        {post.title}
                                    </h3>
                                    {post.excerpt && (
                                        <p className="mt-1.5 line-clamp-2 text-xs text-[#797F85]">
                                            {post.excerpt}
                                        </p>
                                    )}
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {/* CTA Banner */}
            <section className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                <div className="flex flex-col items-start justify-between gap-4 rounded-2xl bg-[#0050BD] p-6 text-white sm:flex-row sm:items-center sm:p-8">
                    <div>
                        <h2 className="text-lg font-bold sm:text-xl">
                            {ctaBanner?.title || 'Butuh Service Laptop, MacBook, atau Cari Unit Grade A+?'}
                        </h2>
                        <p className="mt-1 text-xs text-[#E6F4FF]">
                            {ctaBanner?.subtitle ||
                                'Konsultasikan kendala atau kebutuhan spesifikasi laptop Anda bersama tim kami.'}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-3">
                        <Link
                            href={ctaBanner?.cta_url || '/kontak'}
                            className="rounded-full bg-white px-5 py-2.5 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF]"
                        >
                            {ctaBanner?.cta_label || 'Lokasi & Booking'}
                        </Link>
                        <a
                            href={
                                ctaBanner?.secondary_cta_url ||
                                buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya butuh konsultasi.`)
                            }
                            target="_blank"
                            rel="noopener noreferrer"
                            className="rounded-full bg-[#0084FF] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#006DEA]"
                        >
                            {ctaBanner?.secondary_cta_label || 'Chat WhatsApp'}
                        </a>
                    </div>
                </div>
            </section>

            {/* Location Card */}
            <section className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                <div className="grid grid-cols-1 gap-6 rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:grid-cols-12">
                    <div className="lg:col-span-5">
                        <span className="inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA] uppercase">
                            {cms.location_badge}
                        </span>
                        <h3 className="mt-3 text-xl font-bold text-[#19222A]">{cms.location_title}</h3>

                        <div className="mt-4 space-y-3 text-xs text-[#797F85]">
                            <div className="flex items-start gap-3">
                                <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" />
                                <div>
                                    <div className="font-bold text-[#19222A]">Alamat Lengkap</div>
                                    <div>{store.address}</div>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" />
                                <div>
                                    <div className="font-bold text-[#19222A]">Jam Operasional</div>
                                    <div>{store.opening_hours}</div>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <Phone className="mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" />
                                <div>
                                    <div className="font-bold text-[#19222A]">WhatsApp &amp; Layanan Pickup</div>
                                    <div>{store.phone}</div>
                                </div>
                            </div>
                        </div>

                        <div className="mt-5 flex flex-wrap gap-3">
                            <a
                                href={`https://www.google.com/maps/search/?api=1&query=${store.latitude},${store.longitude}`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white hover:bg-[#0050BD]"
                            >
                                Buka di Google Maps
                            </a>
                            <Link
                                href="/kontak"
                                className="rounded-full border border-[#E3E8EE] px-5 py-2 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]"
                            >
                                Halaman Kontak
                            </Link>
                        </div>
                    </div>

                    <div className="overflow-hidden rounded-2xl border border-[#E3E8EE] bg-[#EEF2F6] lg:col-span-7">
                        <iframe
                            title={`Peta Lokasi ${store.name}`}
                            src={
                                store.maps_embed_url ||
                                `https://maps.google.com/maps?q=${store.latitude},${store.longitude}&z=15&output=embed`
                            }
                            className="h-72 w-full border-0 lg:h-full"
                            loading="lazy"
                            allowFullScreen
                            referrerPolicy="no-referrer-when-downgrade"
                        />
                    </div>
                </div>
            </section>
        </SiteLayout>
    );
}
