import { Link, router } from "@inertiajs/react";
import { Laptop, Search } from "lucide-react";
import { useState } from "react";
import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Blog/Index.tsx
function BlogIndex({ stickyPost, posts, categories, filters, cms }) {
	const [search, setSearch] = useState(filters.search || "");
	const activeCategory = categories.flatMap((category) => [category, ...category.children ?? []]).find((category) => category.slug === filters.kategori);
	const hasSearchFilters = Boolean(filters.search || filters.tag || filters.kategori && !activeCategory);
	const siteUrl = "https://andixilaptop.com";
	const categoryUrl = activeCategory ? `${siteUrl}/blog?kategori=${encodeURIComponent(activeCategory.slug)}` : `${siteUrl}/blog`;
	const categoryJsonLd = activeCategory ? [{
		"@context": "https://schema.org",
		"@type": "CollectionPage",
		name: `${activeCategory.name} — Artikel & Panduan Laptop`,
		description: `Artikel dan panduan laptop tentang ${activeCategory.name} dari Andixi Laptop.`,
		url: categoryUrl
	}, {
		"@context": "https://schema.org",
		"@type": "BreadcrumbList",
		itemListElement: [
			{
				"@type": "ListItem",
				position: 1,
				name: "Beranda",
				item: `${siteUrl}/`
			},
			{
				"@type": "ListItem",
				position: 2,
				name: "Blog",
				item: `${siteUrl}/blog`
			},
			{
				"@type": "ListItem",
				position: 3,
				name: activeCategory.name,
				item: categoryUrl
			}
		]
	}] : void 0;
	const handleSearch = (e) => {
		e.preventDefault();
		router.get("/blog", {
			...filters,
			search: search || void 0
		}, { preserveState: true });
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "blog",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: activeCategory ? `${activeCategory.name}: Artikel & Panduan Laptop` : "Artikel, Tips Service & Panduan Memilih Laptop",
				description: activeCategory ? `Baca artikel dan panduan laptop seputar ${activeCategory.name}, termasuk tips memilih, merawat, dan memperbaiki laptop.` : "Panduan membeli laptop kuliah dan kerja, tips merawat baterai, serta review laptop Grade A+ dari tim Andixi Laptop.",
				url: categoryUrl,
				noindex: hasSearchFilters,
				jsonLd: categoryJsonLd
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "border-b border-[#E3E8EE] bg-white py-10",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "mx-auto flex max-w-[1200px] flex-col justify-between gap-6 px-4 sm:px-6 lg:flex-row lg:items-end",
					children: [/* @__PURE__ */ jsxs("div", { children: [
						activeCategory && /* @__PURE__ */ jsxs("nav", {
							"aria-label": "Breadcrumb",
							className: "mb-4 text-xs text-[#797F85]",
							children: [
								/* @__PURE__ */ jsx(Link, {
									href: "/",
									className: "hover:text-[#006DEA]",
									children: "Beranda"
								}),
								/* @__PURE__ */ jsx("span", {
									className: "mx-2",
									children: "›"
								}),
								/* @__PURE__ */ jsx(Link, {
									href: "/blog",
									className: "hover:text-[#006DEA]",
									children: "Blog"
								}),
								/* @__PURE__ */ jsx("span", {
									className: "mx-2",
									children: "›"
								}),
								/* @__PURE__ */ jsx("span", {
									className: "font-semibold text-[#19222A]",
									children: activeCategory.name
								})
							]
						}),
						/* @__PURE__ */ jsx("span", {
							className: "inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA] uppercase",
							children: cms.hero_badge
						}),
						/* @__PURE__ */ jsx("h1", {
							className: "mt-3 max-w-2xl text-2xl font-bold text-[#19222A] sm:text-3xl",
							children: activeCategory ? `Artikel ${activeCategory.name}` : cms.hero_title
						}),
						/* @__PURE__ */ jsx("p", {
							className: "mt-2 max-w-xl text-xs text-[#797F85] sm:text-sm",
							children: activeCategory ? `Artikel dan panduan laptop seputar ${activeCategory.name}.` : cms.hero_subtitle
						})
					] }), /* @__PURE__ */ jsxs("form", {
						onSubmit: handleSearch,
						className: "flex w-full max-w-sm items-center rounded-full border border-[#E3E8EE] bg-white py-1 pl-4 pr-1.5 shadow-xs",
						children: [/* @__PURE__ */ jsx("input", {
							type: "search",
							value: search,
							onChange: (e) => setSearch(e.target.value),
							placeholder: "Cari tips service, MacBook, SSD, atau panduan...",
							className: "w-full bg-transparent py-1.5 text-xs text-[#19222A] placeholder:text-[#9CA3AF] outline-none"
						}), /* @__PURE__ */ jsx("button", {
							type: "submit",
							className: "flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white transition hover:bg-[#0050BD]",
							"aria-label": "Cari artikel",
							children: /* @__PURE__ */ jsx(Search, { className: "h-3.5 w-3.5" })
						})]
					})]
				}), /* @__PURE__ */ jsx("div", {
					className: "mx-auto mt-8 max-w-[1200px] px-4 sm:px-6",
					children: /* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap gap-6 border-b border-[#E3E8EE]",
						children: [/* @__PURE__ */ jsx(Link, {
							href: "/blog",
							className: `-mb-px border-b-2 pb-3 text-xs font-semibold transition ${!filters.kategori ? "border-[#006DEA] text-[#006DEA]" : "border-transparent text-[#46515B] hover:text-[#006DEA]"}`,
							children: "Semua Artikel"
						}), categories.map((category) => /* @__PURE__ */ jsxs("div", {
							className: "relative flex items-center gap-1",
							children: [/* @__PURE__ */ jsx(Link, {
								href: `/blog?kategori=${category.slug}`,
								className: `-mb-px border-b-2 pb-3 text-xs font-semibold transition ${filters.kategori === category.slug ? "border-[#006DEA] text-[#006DEA]" : "border-transparent text-[#46515B] hover:text-[#006DEA]"}`,
								children: category.name
							}), category.children && category.children.length > 0 && /* @__PURE__ */ jsxs("details", {
								className: "group relative -mb-px pb-3",
								children: [/* @__PURE__ */ jsx("summary", {
									className: "cursor-pointer list-none rounded border border-[#E3E8EE] px-1.5 py-0.5 text-[10px] text-[#46515B] hover:border-[#006DEA] hover:text-[#006DEA]",
									"aria-label": `Subkategori ${category.name}`,
									children: "▾"
								}), /* @__PURE__ */ jsx("div", {
									className: "absolute top-full left-0 z-20 min-w-52 rounded-xl border border-[#E3E8EE] bg-white p-2 shadow-lg",
									children: category.children.map((child) => /* @__PURE__ */ jsx(Link, {
										href: `/blog?kategori=${child.slug}`,
										className: `block rounded-lg px-3 py-2 text-xs font-semibold transition ${filters.kategori === child.slug ? "bg-[#E6F4FF] text-[#006DEA]" : "text-[#46515B] hover:bg-[#F7F8F9] hover:text-[#006DEA]"}`,
										children: child.name
									}, child.id))
								})]
							})]
						}, category.id))]
					})
				})]
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] space-y-8 px-4 py-8 sm:px-6",
				children: [
					stickyPost && /* @__PURE__ */ jsxs(Link, {
						href: `/blog/${stickyPost.slug}`,
						className: "grid grid-cols-1 items-center gap-6 rounded-3xl border border-[#E3E8EE] bg-white p-5 transition hover:shadow-md sm:p-6 lg:grid-cols-12 lg:gap-8",
						children: [/* @__PURE__ */ jsx("div", {
							className: "overflow-hidden rounded-2xl bg-[#F7F8F9] lg:col-span-6",
							children: stickyPost.featured_image ? /* @__PURE__ */ jsx("img", {
								src: stickyPost.featured_image,
								alt: stickyPost.title,
								className: "h-64 w-full object-cover sm:h-72 lg:h-80"
							}) : /* @__PURE__ */ jsx("div", {
								className: "flex h-64 w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA] sm:h-72 lg:h-80",
								children: /* @__PURE__ */ jsx(Laptop, { className: "h-14 w-14 opacity-40" })
							})
						}), /* @__PURE__ */ jsxs("div", {
							className: "flex flex-col justify-center lg:col-span-6",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex flex-wrap gap-2",
									children: [/* @__PURE__ */ jsx("span", {
										className: "rounded-full bg-[#FFE6E6] px-3 py-1 text-[10px] font-bold text-[#D33534] uppercase",
										children: "Artikel Pilihan"
									}), stickyPost.categories[0] && /* @__PURE__ */ jsx("span", {
										className: "rounded-full bg-[#E6F4FF] px-3 py-1 text-[10px] font-bold text-[#006DEA]",
										children: stickyPost.categories[0].name
									})]
								}),
								/* @__PURE__ */ jsx("h2", {
									className: "mt-3.5 text-xl font-bold leading-snug text-[#19222A] sm:text-2xl",
									children: stickyPost.title
								}),
								stickyPost.excerpt && /* @__PURE__ */ jsx("p", {
									className: "mt-3 text-xs leading-relaxed text-[#797F85] sm:text-sm",
									children: stickyPost.excerpt
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-6 flex flex-wrap items-center justify-between gap-3 text-xs text-[#797F85]",
									children: [/* @__PURE__ */ jsxs("span", { children: [
										"Oleh ",
										stickyPost.author?.name ?? "Tim Andixi",
										" ·",
										" ",
										stickyPost.published_at_formatted,
										" · ",
										stickyPost.reading_time_minutes,
										" mnt baca"
									] }), /* @__PURE__ */ jsx("span", {
										className: "rounded-full bg-[#006DEA] px-5 py-2.5 font-bold text-white transition hover:bg-[#0050BD]",
										children: "Baca Artikel →"
									})]
								})
							]
						})]
					}),
					/* @__PURE__ */ jsx("div", {
						className: "grid grid-cols-1 gap-6 md:grid-cols-3",
						children: posts.data.map((post) => /* @__PURE__ */ jsxs(Link, {
							href: `/blog/${post.slug}`,
							className: "group flex flex-col overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition hover:shadow-md",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "relative h-48 overflow-hidden bg-[#F7F8F9]",
								children: [post.featured_image ? /* @__PURE__ */ jsx("img", {
									src: post.featured_image,
									alt: post.title,
									loading: "lazy",
									className: "h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
								}) : /* @__PURE__ */ jsx("div", {
									className: "flex h-full w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA]",
									children: /* @__PURE__ */ jsx(Laptop, { className: "h-10 w-10 opacity-40" })
								}), post.categories[0] && /* @__PURE__ */ jsx("span", {
									className: "absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#006DEA] shadow-xs",
									children: post.categories[0].name
								})]
							}), /* @__PURE__ */ jsxs("div", {
								className: "flex flex-1 flex-col p-5",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "text-[11px] text-[#797F85]",
										children: [
											post.published_at_formatted,
											" · ",
											post.reading_time_minutes,
											" mnt baca"
										]
									}),
									/* @__PURE__ */ jsx("h3", {
										className: "mt-2 line-clamp-2 text-[15px] font-bold leading-snug text-[#19222A] group-hover:text-[#006DEA]",
										children: post.title
									}),
									post.excerpt && /* @__PURE__ */ jsx("p", {
										className: "mt-2 line-clamp-2 text-xs leading-relaxed text-[#797F85]",
										children: post.excerpt
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "mt-auto flex items-center justify-between border-t border-[#E3E8EE] pt-3.5 text-xs",
										children: [/* @__PURE__ */ jsx("span", {
											className: "font-medium text-[#797F85]",
											children: post.author?.name ?? "Tim Andixi"
										}), /* @__PURE__ */ jsx("span", {
											className: "font-bold text-[#006DEA]",
											children: "Baca →"
										})]
									})
								]
							})]
						}, post.id))
					}),
					posts.last_page > 1 && /* @__PURE__ */ jsx("div", {
						className: "flex justify-center gap-2",
						children: posts.links.map((link, idx) => link.url ? /* @__PURE__ */ jsx(Link, {
							href: link.url,
							className: `rounded-lg px-3 py-1.5 text-xs font-semibold ${link.active ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white"}`,
							dangerouslySetInnerHTML: { __html: link.label }
						}, idx) : null)
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "flex flex-col items-start justify-between gap-4 rounded-2xl bg-[#E1F1FF] p-6 sm:flex-row sm:items-center",
						children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
							className: "text-base font-bold text-[#19222A]",
							children: "Masih Bingung Masalah Laptop Anda atau Butuh Rekomendasi Unit?"
						}), /* @__PURE__ */ jsx("p", {
							className: "mt-1 text-xs text-[#797F85]",
							children: "Konsultasikan gratis dengan teknisi kami sebelum datang ke workshop atau checkout di Toko Online."
						})] }), /* @__PURE__ */ jsx(Link, {
							href: "/kontak",
							className: "shrink-0 rounded-full bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white",
							children: "Konsultasi Gratis →"
						})]
					})
				]
			})
		]
	});
}
export { BlogIndex as default };
