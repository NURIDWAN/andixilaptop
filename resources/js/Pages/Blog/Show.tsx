import { Link, usePage } from '@inertiajs/react';
import { Share2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { WhatsAppIcon } from '@/Components/WhatsAppIcon';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl, formatRupiah, productThumbnail } from '@/lib/format';
import { PostData, SharedPageProps } from '@/types/storefront';

export default function BlogShow({
    post,
    relatedPosts,
}: {
    post: PostData;
    relatedPosts: PostData[];
}) {
    const { store } = usePage<SharedPageProps>().props;
    const [copied, setCopied] = useState(false);

    // Extract headings for Table of Contents (BL-11)
    const headings = useMemo(() => {
        const matches = Array.from(post.content.matchAll(/<h[23][^>]*>(.*?)<\/h[23]>/gi));
        return matches.map((m, idx) => ({
            id: `section-${idx + 1}`,
            text: m[1].replace(/<[^>]+>/g, '').trim(),
        }));
    }, [post.content]);

    const handleShare = () => {
        if (typeof window !== 'undefined' && navigator.clipboard) {
            navigator.clipboard.writeText(window.location.href);
            setCopied(true);
            setTimeout(() => setCopied(false), 1800);
        }
    };

    const siteUrl = 'https://andixilaptop.com';
    const articleUrl = `${siteUrl}/blog/${post.slug}`;
    const articleDescription = post.seo_description || post.excerpt || post.title;
    const articleImage = post.open_graph_image || post.featured_image || `${siteUrl}/images/seo-default.png`;
    const jsonLd = [
        {
            '@context': 'https://schema.org',
            '@type': 'BlogPosting',
            headline: post.title,
            description: articleDescription,
            image: articleImage,
            datePublished: post.published_at,
            dateModified: post.updated_at || post.published_at,
            mainEntityOfPage: articleUrl,
            author: {
                '@type': 'Person',
                name: post.author?.name ?? store.name,
            },
            publisher: {
                '@type': 'Organization',
                name: 'Andixi Laptop',
                logo: { '@type': 'ImageObject', url: `${siteUrl}/images/brand-mark.png` },
            },
        },
        {
            '@context': 'https://schema.org',
            '@type': 'BreadcrumbList',
            itemListElement: [
                { '@type': 'ListItem', position: 1, name: 'Beranda', item: `${siteUrl}/` },
                { '@type': 'ListItem', position: 2, name: 'Artikel & Panduan', item: `${siteUrl}/blog` },
                ...(post.categories[0]
                    ? [{
                          '@type': 'ListItem',
                          position: 3,
                          name: post.categories[0].name,
                          item: `${siteUrl}/blog?kategori=${encodeURIComponent(post.categories[0].slug)}`,
                      }]
                    : []),
                {
                    '@type': 'ListItem',
                    position: post.categories[0] ? 4 : 3,
                    name: post.title,
                    item: articleUrl,
                },
            ],
        },
    ];

    return (
        <SiteLayout variant="company" activeNav="blog">
            <SeoHead
                title={post.seo_title || post.title}
                description={post.seo_description || post.excerpt || post.title}
                url={post.canonical_url || articleUrl}
                image={articleImage}
                type="article"
                noindex={post.noindex}
                jsonLd={jsonLd}
            />

            <div className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                {/* Breadcrumb */}
                <nav className="mb-6 flex flex-wrap items-center gap-2 text-xs text-[#797F85]">
                    <Link href="/" className="hover:text-[#006DEA]">
                        Home
                    </Link>
                    <span>›</span>
                    <Link href="/blog" className="hover:text-[#006DEA]">
                        Artikel &amp; Panduan
                    </Link>
                    {post.categories[0] && (
                        <>
                            <span>›</span>
                            <Link
                                href={`/blog?kategori=${post.categories[0].slug}`}
                                className="hover:text-[#006DEA]"
                            >
                                {post.categories[0].name}
                            </Link>
                        </>
                    )}
                    <span>›</span>
                    <span className="font-semibold text-[#19222A]">{post.title}</span>
                </nav>

                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                    {/* Main Article */}
                    <article className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8 lg:col-span-8">
                        <div className="flex flex-wrap items-center gap-2 text-xs">
                            {post.categories[0] && (
                                <span className="rounded-full bg-[#E6F4FF] px-3 py-1 font-bold text-[#006DEA]">
                                    {post.categories[0].name}
                                </span>
                            )}
                            <span className="text-[#797F85]">
                                {post.published_at_formatted} · {post.reading_time_minutes} menit baca
                            </span>
                        </div>

                        <h1 className="mt-4 text-2xl font-bold text-[#19222A] sm:text-3xl">{post.title}</h1>

                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-y border-[#E3E8EE] py-3">
                            <div className="flex items-center gap-2.5">
                                <span className="flex h-9 w-9 items-center justify-center rounded-full bg-[#DCEFFF] text-xs font-bold text-[#006DEA]">
                                    {(post.author?.name ?? 'A').slice(0, 2).toUpperCase()}
                                </span>
                                <div>
                                    <div className="text-xs font-bold text-[#19222A]">
                                        {post.author?.name ?? 'Tim Andixi Laptop'}
                                    </div>
                                    <div className="text-[11px] text-[#797F85]">
                                        Tim Teknisi &amp; Konsultan — {store.name}
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={handleShare}
                                className="inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-1.5 text-xs font-semibold text-[#19222A]"
                            >
                                <Share2 className="h-3.5 w-3.5" />
                                {copied ? 'Tautan Disalin!' : 'Bagikan'}
                            </button>
                        </div>

                        <img
                            src={post.featured_image || '/images/template/tpl-03-9af718b2c5.png'}
                            alt={post.featured_image_alt || post.title}
                            className="mt-6 h-72 w-full rounded-2xl object-cover sm:h-96"
                        />

                        <div
                            className="article-prose mt-6"
                            dangerouslySetInnerHTML={{ __html: post.content }}
                        />

                        {post.tags.length > 0 && (
                            <div className="mt-6 flex flex-wrap gap-2 border-t border-[#E3E8EE] pt-4">
                                {post.tags.map((t) => (
                                    <Link
                                        key={t.id}
                                        href={`/blog?tag=${t.slug}`}
                                        className="rounded-full bg-[#F7F8F9] px-3 py-1 text-xs text-[#797F85] hover:text-[#006DEA]"
                                    >
                                        #{t.name}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </article>

                    {/* Sidebar: TOC, Embedded Products (BL-13), CTA */}
                    <aside className="space-y-5 lg:col-span-4">
                        {headings.length > 0 && (
                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <h2 className="text-sm font-bold text-[#19222A]">Daftar Isi Artikel</h2>
                                <ul className="mt-3 space-y-2 text-xs text-[#797F85]">
                                    {headings.map((h, idx) => (
                                        <li key={h.id} className="font-medium text-[#006DEA]">
                                            {idx + 1}. {h.text}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {post.products.length > 0 && (
                            <div className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <h2 className="text-sm font-bold text-[#19222A]">Produk Terkait di Toko</h2>
                                <div className="mt-3 space-y-3">
                                    {post.products.map((prod, idx) => (
                                        <Link
                                            key={prod.id}
                                            href={`/produk/${prod.slug}`}
                                            className="flex items-center gap-3 rounded-xl border border-[#E3E8EE] p-2.5 hover:border-[#006DEA]"
                                        >
                                            <img
                                                src={productThumbnail(prod.images, prod.id + idx)}
                                                alt={prod.name}
                                                loading="lazy"
                                                className="h-14 w-14 rounded-lg object-cover"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="truncate text-xs font-bold text-[#19222A]">
                                                    {prod.name}
                                                </div>
                                                <div className="mt-0.5 text-xs font-bold text-[#006DEA]">
                                                    {formatRupiah(prod.base_price)}
                                                </div>
                                            </div>
                                        </Link>
                                    ))}
                                </div>
                                <Link
                                    href="/toko"
                                    className="mt-4 block rounded-full border border-[#006DEA] py-2 text-center text-xs font-bold text-[#006DEA]"
                                >
                                    Lihat Semua di Toko Online
                                </Link>
                            </div>
                        )}

                        <div className="rounded-2xl bg-[#E1F1FF] p-5">
                            <h3 className="text-sm font-bold text-[#19222A]">
                                Laptop Anda Mengalami Gejala Ini?
                            </h3>
                            <p className="mt-1.5 text-xs text-[#797F85]">
                                Kirim keluhan atau foto kendala ke WhatsApp teknisi kami untuk diagnosa awal
                                gratis.
                            </p>
                            <a
                                href={buildWhatsappUrl(
                                    store.whatsapp,
                                    `Halo ${store.name}, saya membaca artikel "${post.title}" dan ingin berkonsultasi.`,
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="mt-4 flex items-center justify-center gap-2 rounded-full bg-[#006DEA] py-2.5 text-xs font-bold text-white"
                            >
                                <WhatsAppIcon className="h-4 w-4" />
                                Chat Teknisi {store.phone}
                            </a>
                        </div>
                    </aside>
                </div>

                {relatedPosts.length > 0 && (
                    <section className="mt-10">
                        <div className="flex items-center justify-between">
                            <h2 className="text-xl font-bold text-[#19222A]">Artikel Terkait Lainnya</h2>
                            <Link href="/blog" className="text-xs font-semibold text-[#006DEA]">
                                Semua Artikel →
                            </Link>
                        </div>
                        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                            {relatedPosts.map((rp) => (
                                <Link
                                    key={rp.id}
                                    href={`/blog/${rp.slug}`}
                                    className="overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white p-4 hover:shadow-md"
                                >
                                    <div className="text-[11px] font-semibold text-[#006DEA]">
                                        {rp.categories[0]?.name ?? 'Panduan'} · {rp.published_at_formatted}
                                    </div>
                                    <h3 className="mt-1.5 text-sm font-bold text-[#19222A]">{rp.title}</h3>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </SiteLayout>
    );
}
