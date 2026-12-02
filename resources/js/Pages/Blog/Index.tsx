import { Link, router } from '@inertiajs/react';
import { Laptop, Search } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { PostData } from '@/types/storefront';

interface BlogIndexProps {
    stickyPost?: PostData | null;
    posts: {
        data: PostData[];
        current_page: number;
        last_page: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    categories: Array<{
        id: number;
        parent_id?: number | null;
        name: string;
        slug: string;
        children?: Array<{ id: number; parent_id?: number | null; name: string; slug: string }>;
    }>;
    filters: { search: string; kategori: string; tag: string };
    cms: {
        hero_badge: string;
        hero_title: string;
        hero_subtitle: string;
    };
}

export default function BlogIndex({ stickyPost, posts, categories, filters, cms }: BlogIndexProps) {
    const [search, setSearch] = useState(filters.search || '');
    const allCategories = categories.flatMap((category) => [category, ...(category.children ?? [])]);
    const activeCategory = allCategories.find((category) => category.slug === filters.kategori);
    const hasSearchFilters = Boolean(filters.search || filters.tag || (filters.kategori && !activeCategory));
    const siteUrl = 'https://andixilaptop.com';
    const categoryUrl = activeCategory
        ? `${siteUrl}/blog?kategori=${encodeURIComponent(activeCategory.slug)}`
        : `${siteUrl}/blog`;
    const categoryJsonLd = activeCategory
        ? [
              {
                  '@context': 'https://schema.org',
                  '@type': 'CollectionPage',
                  name: `${activeCategory.name} — Artikel & Panduan Laptop`,
                  description: `Artikel dan panduan laptop tentang ${activeCategory.name} dari Andixi Laptop.`,
                  url: categoryUrl,
              },
              {
                  '@context': 'https://schema.org',
                  '@type': 'BreadcrumbList',
                  itemListElement: [
                      { '@type': 'ListItem', position: 1, name: 'Beranda', item: `${siteUrl}/` },
                      { '@type': 'ListItem', position: 2, name: 'Blog', item: `${siteUrl}/blog` },
                      { '@type': 'ListItem', position: 3, name: activeCategory.name, item: categoryUrl },
                  ],
              },
          ]
        : undefined;

    const handleSearch = (e: FormEvent) => {
        e.preventDefault();
        router.get('/blog', { ...filters, search: search || undefined }, { preserveState: true });
    };

    return (
        <SiteLayout variant="company" activeNav="blog">
            <SeoHead
                title={
                    activeCategory
                        ? `${activeCategory.name}: Artikel & Panduan Laptop`
                        : 'Artikel, Tips Service & Panduan Memilih Laptop'
                }
                description={
                    activeCategory
                        ? `Baca artikel dan panduan laptop seputar ${activeCategory.name}, termasuk tips memilih, merawat, dan memperbaiki laptop.`
                        : 'Panduan membeli laptop kuliah dan kerja, tips merawat baterai, serta review laptop Grade A+ dari tim Andixi Laptop.'
                }
                url={categoryUrl}
                noindex={hasSearchFilters}
                jsonLd={categoryJsonLd}
            />

            <section className="border-b border-[#E3E8EE] bg-white py-10">
                <div className="mx-auto flex max-w-[1200px] flex-col justify-between gap-6 px-4 sm:px-6 lg:flex-row lg:items-end">
                    <div>
                        {activeCategory && (
                            <nav aria-label="Breadcrumb" className="mb-4 text-xs text-[#797F85]">
                                <Link href="/" className="hover:text-[#006DEA]">Beranda</Link>
                                <span className="mx-2">›</span>
                                <Link href="/blog" className="hover:text-[#006DEA]">Blog</Link>
                                <span className="mx-2">›</span>
                                <span className="font-semibold text-[#19222A]">{activeCategory.name}</span>
                            </nav>
                        )}
                        <span className="inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA] uppercase">
                            {cms.hero_badge}
                        </span>
                        <h1 className="mt-3 max-w-2xl text-2xl font-bold text-[#19222A] sm:text-3xl">
                            {activeCategory ? `Artikel ${activeCategory.name}` : cms.hero_title}
                        </h1>
                        <p className="mt-2 max-w-xl text-xs text-[#797F85] sm:text-sm">
                            {activeCategory
                                ? `Artikel dan panduan laptop seputar ${activeCategory.name}.`
                                : cms.hero_subtitle}
                        </p>
                    </div>

                    <form
                        onSubmit={handleSearch}
                        className="flex w-full max-w-sm items-center rounded-full border border-[#E3E8EE] bg-white py-1 pl-4 pr-1.5 shadow-xs"
                    >
                        <input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari tips service, MacBook, SSD, atau panduan..."
                            className="w-full bg-transparent py-1.5 text-xs text-[#19222A] placeholder:text-[#9CA3AF] outline-none"
                        />
                        <button
                            type="submit"
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white transition hover:bg-[#0050BD]"
                            aria-label="Cari artikel"
                        >
                            <Search className="h-3.5 w-3.5" />
                        </button>
                    </form>
                </div>

                {/* Categories */}
                <div className="mx-auto mt-8 max-w-[1200px] px-4 sm:px-6">
                    <div className="flex flex-wrap gap-6 border-b border-[#E3E8EE]">
                        <Link
                            href="/blog"
                            className={`-mb-px border-b-2 pb-3 text-xs font-semibold transition ${
                                !filters.kategori
                                    ? 'border-[#006DEA] text-[#006DEA]'
                                    : 'border-transparent text-[#46515B] hover:text-[#006DEA]'
                            }`}
                        >
                            Semua Artikel
                        </Link>
                        {categories.map((category) => (
                            <div key={category.id} className="relative flex items-center gap-1">
                                <Link
                                    href={`/blog?kategori=${category.slug}`}
                                    className={`-mb-px border-b-2 pb-3 text-xs font-semibold transition ${
                                        filters.kategori === category.slug
                                            ? 'border-[#006DEA] text-[#006DEA]'
                                            : 'border-transparent text-[#46515B] hover:text-[#006DEA]'
                                    }`}
                                >
                                    {category.name}
                                </Link>
                                {category.children && category.children.length > 0 && (
                                    <details className="group relative -mb-px pb-3">
                                        <summary
                                            className="cursor-pointer list-none rounded border border-[#E3E8EE] px-1.5 py-0.5 text-[10px] text-[#46515B] hover:border-[#006DEA] hover:text-[#006DEA]"
                                            aria-label={`Subkategori ${category.name}`}
                                        >
                                            ▾
                                        </summary>
                                        <div className="absolute top-full left-0 z-20 min-w-52 rounded-xl border border-[#E3E8EE] bg-white p-2 shadow-lg">
                                            {category.children.map((child) => (
                                                <Link
                                                    key={child.id}
                                                    href={`/blog?kategori=${child.slug}`}
                                                    className={`block rounded-lg px-3 py-2 text-xs font-semibold transition ${
                                                        filters.kategori === child.slug
                                                            ? 'bg-[#E6F4FF] text-[#006DEA]'
                                                            : 'text-[#46515B] hover:bg-[#F7F8F9] hover:text-[#006DEA]'
                                                    }`}
                                                >
                                                    {child.name}
                                                </Link>
                                            ))}
                                        </div>
                                    </details>
                                )}
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-[1200px] space-y-8 px-4 py-8 sm:px-6">
                {/* Sticky Featured Post */}
                {stickyPost && (
                    <Link
                        href={`/blog/${stickyPost.slug}`}
                        className="grid grid-cols-1 items-center gap-6 rounded-3xl border border-[#E3E8EE] bg-white p-5 transition hover:shadow-md sm:p-6 lg:grid-cols-12 lg:gap-8"
                    >
                        <div className="overflow-hidden rounded-2xl bg-[#F7F8F9] lg:col-span-6">
                            {stickyPost.featured_image ? (
                                <img
                                    src={stickyPost.featured_image}
                                    alt={stickyPost.title}
                                    className="h-64 w-full object-cover sm:h-72 lg:h-80"
                                />
                            ) : (
                                <div className="flex h-64 w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA] sm:h-72 lg:h-80">
                                    <Laptop className="h-14 w-14 opacity-40" />
                                </div>
                            )}
                        </div>
                        <div className="flex flex-col justify-center lg:col-span-6">
                            <div className="flex flex-wrap gap-2">
                                <span className="rounded-full bg-[#FFE6E6] px-3 py-1 text-[10px] font-bold text-[#D33534] uppercase">
                                    Artikel Pilihan
                                </span>
                                {stickyPost.categories[0] && (
                                    <span className="rounded-full bg-[#E6F4FF] px-3 py-1 text-[10px] font-bold text-[#006DEA]">
                                        {stickyPost.categories[0].name}
                                    </span>
                                )}
                            </div>
                            <h2 className="mt-3.5 text-xl font-bold leading-snug text-[#19222A] sm:text-2xl">
                                {stickyPost.title}
                            </h2>
                            {stickyPost.excerpt && (
                                <p className="mt-3 text-xs leading-relaxed text-[#797F85] sm:text-sm">
                                    {stickyPost.excerpt}
                                </p>
                            )}
                            <div className="mt-6 flex flex-wrap items-center justify-between gap-3 text-xs text-[#797F85]">
                                <span>
                                    Oleh {stickyPost.author?.name ?? 'Tim Andixi'} ·{' '}
                                    {stickyPost.published_at_formatted} · {stickyPost.reading_time_minutes} mnt baca
                                </span>
                                <span className="rounded-full bg-[#006DEA] px-5 py-2.5 font-bold text-white transition hover:bg-[#0050BD]">
                                    Baca Artikel →
                                </span>
                            </div>
                        </div>
                    </Link>
                )}

                {/* Posts Grid */}
                <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                    {posts.data.map((post) => (
                        <Link
                            key={post.id}
                            href={`/blog/${post.slug}`}
                            className="group flex flex-col overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition hover:shadow-md"
                        >
                            <div className="relative h-48 overflow-hidden bg-[#F7F8F9]">
                                {post.featured_image ? (
                                    <img
                                        src={post.featured_image}
                                        alt={post.title}
                                        loading="lazy"
                                        className="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                    />
                                ) : (
                                    <div className="flex h-full w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA]">
                                        <Laptop className="h-10 w-10 opacity-40" />
                                    </div>
                                )}
                                {post.categories[0] && (
                                    <span className="absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#006DEA] shadow-xs">
                                        {post.categories[0].name}
                                    </span>
                                )}
                            </div>
                            <div className="flex flex-1 flex-col p-5">
                                <div className="text-[11px] text-[#797F85]">
                                    {post.published_at_formatted} · {post.reading_time_minutes} mnt baca
                                </div>
                                <h3 className="mt-2 line-clamp-2 text-[15px] font-bold leading-snug text-[#19222A] group-hover:text-[#006DEA]">
                                    {post.title}
                                </h3>
                                {post.excerpt && (
                                    <p className="mt-2 line-clamp-2 text-xs leading-relaxed text-[#797F85]">
                                        {post.excerpt}
                                    </p>
                                )}
                                <div className="mt-auto flex items-center justify-between border-t border-[#E3E8EE] pt-3.5 text-xs">
                                    <span className="font-medium text-[#797F85]">
                                        {post.author?.name ?? 'Tim Andixi'}
                                    </span>
                                    <span className="font-bold text-[#006DEA]">Baca →</span>
                                </div>
                            </div>
                        </Link>
                    ))}
                </div>

                {posts.last_page > 1 && (
                    <div className="flex justify-center gap-2">
                        {posts.links.map((link, idx) =>
                            link.url ? (
                                <Link
                                    key={idx}
                                    href={link.url}
                                    className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                        link.active
                                            ? 'bg-[#006DEA] text-white'
                                            : 'border border-[#E3E8EE] bg-white'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : null,
                        )}
                    </div>
                )}

                {/* Bottom CTA */}
                <div className="flex flex-col items-start justify-between gap-4 rounded-2xl bg-[#E1F1FF] p-6 sm:flex-row sm:items-center">
                    <div>
                        <div className="text-base font-bold text-[#19222A]">
                            Masih Bingung Masalah Laptop Anda atau Butuh Rekomendasi Unit?
                        </div>
                        <p className="mt-1 text-xs text-[#797F85]">
                            Konsultasikan gratis dengan teknisi kami sebelum datang ke workshop atau checkout di
                            Toko Online.
                        </p>
                    </div>
                    <Link
                        href="/kontak"
                        className="shrink-0 rounded-full bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white"
                    >
                        Konsultasi Gratis →
                    </Link>
                </div>
            </section>
        </SiteLayout>
    );
}
