import { Link, usePage } from "@inertiajs/react";
import { Share2 } from "lucide-react";
import { useMemo, useState } from "react";
import { a as formatRupiah, n as WhatsAppIcon, o as productThumbnail, r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Blog/Show.tsx
function BlogShow({ post, relatedPosts }) {
	const { store } = usePage().props;
	const [copied, setCopied] = useState(false);
	const headings = useMemo(() => {
		return Array.from(post.content.matchAll(/<h[23][^>]*>(.*?)<\/h[23]>/gi)).map((m, idx) => ({
			id: `section-${idx + 1}`,
			text: m[1].replace(/<[^>]+>/g, "").trim()
		}));
	}, [post.content]);
	const handleShare = () => {
		if (typeof window !== "undefined" && navigator.clipboard) {
			navigator.clipboard.writeText(window.location.href);
			setCopied(true);
			setTimeout(() => setCopied(false), 1800);
		}
	};
	const siteUrl = "https://andixilaptop.com";
	const articleUrl = `${siteUrl}/blog/${post.slug}`;
	const articleDescription = post.seo_description || post.excerpt || post.title;
	const articleImage = post.featured_image || `${siteUrl}/images/seo-default.png`;
	const jsonLd = [{
		"@context": "https://schema.org",
		"@type": "BlogPosting",
		headline: post.title,
		description: articleDescription,
		image: articleImage,
		datePublished: post.published_at,
		dateModified: post.updated_at || post.published_at,
		mainEntityOfPage: articleUrl,
		author: {
			"@type": "Person",
			name: post.author?.name ?? store.name
		},
		publisher: {
			"@type": "Organization",
			name: "Andixi Laptop",
			logo: {
				"@type": "ImageObject",
				url: `${siteUrl}/images/brand-mark.png`
			}
		}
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
				name: "Artikel & Panduan",
				item: `${siteUrl}/blog`
			},
			...post.categories[0] ? [{
				"@type": "ListItem",
				position: 3,
				name: post.categories[0].name,
				item: `${siteUrl}/blog?kategori=${encodeURIComponent(post.categories[0].slug)}`
			}] : [],
			{
				"@type": "ListItem",
				position: post.categories[0] ? 4 : 3,
				name: post.title,
				item: articleUrl
			}
		]
	}];
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "blog",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: post.seo_title || post.title,
			description: post.seo_description || post.excerpt || post.title,
			url: post.canonical_url || articleUrl,
			image: articleImage,
			type: "article",
			noindex: post.noindex,
			jsonLd
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("nav", {
					className: "mb-6 flex flex-wrap items-center gap-2 text-xs text-[#797F85]",
					children: [
						/* @__PURE__ */ jsx(Link, {
							href: "/",
							className: "hover:text-[#006DEA]",
							children: "Home"
						}),
						/* @__PURE__ */ jsx("span", { children: "›" }),
						/* @__PURE__ */ jsx(Link, {
							href: "/blog",
							className: "hover:text-[#006DEA]",
							children: "Artikel & Panduan"
						}),
						post.categories[0] && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx("span", { children: "›" }), /* @__PURE__ */ jsx(Link, {
							href: `/blog?kategori=${post.categories[0].slug}`,
							className: "hover:text-[#006DEA]",
							children: post.categories[0].name
						})] }),
						/* @__PURE__ */ jsx("span", { children: "›" }),
						/* @__PURE__ */ jsx("span", {
							className: "font-semibold text-[#19222A]",
							children: post.title
						})
					]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-8 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("article", {
						className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8 lg:col-span-8",
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "flex flex-wrap items-center gap-2 text-xs",
								children: [post.categories[0] && /* @__PURE__ */ jsx("span", {
									className: "rounded-full bg-[#E6F4FF] px-3 py-1 font-bold text-[#006DEA]",
									children: post.categories[0].name
								}), /* @__PURE__ */ jsxs("span", {
									className: "text-[#797F85]",
									children: [
										post.published_at_formatted,
										" · ",
										post.reading_time_minutes,
										" menit baca"
									]
								})]
							}),
							/* @__PURE__ */ jsx("h1", {
								className: "mt-4 text-2xl font-bold text-[#19222A] sm:text-3xl",
								children: post.title
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 flex flex-wrap items-center justify-between gap-3 border-y border-[#E3E8EE] py-3",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-2.5",
									children: [/* @__PURE__ */ jsx("span", {
										className: "flex h-9 w-9 items-center justify-center rounded-full bg-[#DCEFFF] text-xs font-bold text-[#006DEA]",
										children: (post.author?.name ?? "A").slice(0, 2).toUpperCase()
									}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
										className: "text-xs font-bold text-[#19222A]",
										children: post.author?.name ?? "Tim Andixi Laptop"
									}), /* @__PURE__ */ jsxs("div", {
										className: "text-[11px] text-[#797F85]",
										children: ["Tim Teknisi & Konsultan — ", store.name]
									})] })]
								}), /* @__PURE__ */ jsxs("button", {
									type: "button",
									onClick: handleShare,
									className: "inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-1.5 text-xs font-semibold text-[#19222A]",
									children: [/* @__PURE__ */ jsx(Share2, { className: "h-3.5 w-3.5" }), copied ? "Tautan Disalin!" : "Bagikan"]
								})]
							}),
							/* @__PURE__ */ jsx("img", {
								src: post.featured_image || "/images/template/tpl-03-9af718b2c5.png",
								alt: post.title,
								className: "mt-6 h-72 w-full rounded-2xl object-cover sm:h-96"
							}),
							/* @__PURE__ */ jsx("div", {
								className: "article-prose mt-6",
								dangerouslySetInnerHTML: { __html: post.content }
							}),
							post.tags.length > 0 && /* @__PURE__ */ jsx("div", {
								className: "mt-6 flex flex-wrap gap-2 border-t border-[#E3E8EE] pt-4",
								children: post.tags.map((t) => /* @__PURE__ */ jsxs(Link, {
									href: `/blog?tag=${t.slug}`,
									className: "rounded-full bg-[#F7F8F9] px-3 py-1 text-xs text-[#797F85] hover:text-[#006DEA]",
									children: ["#", t.name]
								}, t.id))
							})
						]
					}), /* @__PURE__ */ jsxs("aside", {
						className: "space-y-5 lg:col-span-4",
						children: [
							headings.length > 0 && /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
								children: [/* @__PURE__ */ jsx("h2", {
									className: "text-sm font-bold text-[#19222A]",
									children: "Daftar Isi Artikel"
								}), /* @__PURE__ */ jsx("ul", {
									className: "mt-3 space-y-2 text-xs text-[#797F85]",
									children: headings.map((h, idx) => /* @__PURE__ */ jsxs("li", {
										className: "font-medium text-[#006DEA]",
										children: [
											idx + 1,
											". ",
											h.text
										]
									}, h.id))
								})]
							}),
							post.products.length > 0 && /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
								children: [
									/* @__PURE__ */ jsx("h2", {
										className: "text-sm font-bold text-[#19222A]",
										children: "Produk Terkait di Toko"
									}),
									/* @__PURE__ */ jsx("div", {
										className: "mt-3 space-y-3",
										children: post.products.map((prod, idx) => /* @__PURE__ */ jsxs(Link, {
											href: `/produk/${prod.slug}`,
											className: "flex items-center gap-3 rounded-xl border border-[#E3E8EE] p-2.5 hover:border-[#006DEA]",
											children: [/* @__PURE__ */ jsx("img", {
												src: productThumbnail(prod.images, prod.id + idx),
												alt: prod.name,
												loading: "lazy",
												className: "h-14 w-14 rounded-lg object-cover"
											}), /* @__PURE__ */ jsxs("div", {
												className: "min-w-0 flex-1",
												children: [/* @__PURE__ */ jsx("div", {
													className: "truncate text-xs font-bold text-[#19222A]",
													children: prod.name
												}), /* @__PURE__ */ jsx("div", {
													className: "mt-0.5 text-xs font-bold text-[#006DEA]",
													children: formatRupiah(prod.base_price)
												})]
											})]
										}, prod.id))
									}),
									/* @__PURE__ */ jsx(Link, {
										href: "/toko",
										className: "mt-4 block rounded-full border border-[#006DEA] py-2 text-center text-xs font-bold text-[#006DEA]",
										children: "Lihat Semua di Toko Online"
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl bg-[#E1F1FF] p-5",
								children: [
									/* @__PURE__ */ jsx("h3", {
										className: "text-sm font-bold text-[#19222A]",
										children: "Laptop Anda Mengalami Gejala Ini?"
									}),
									/* @__PURE__ */ jsx("p", {
										className: "mt-1.5 text-xs text-[#797F85]",
										children: "Kirim keluhan atau foto kendala ke WhatsApp teknisi kami untuk diagnosa awal gratis."
									}),
									/* @__PURE__ */ jsxs("a", {
										href: buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya membaca artikel "${post.title}" dan ingin berkonsultasi.`),
										target: "_blank",
										rel: "noopener noreferrer",
										className: "mt-4 flex items-center justify-center gap-2 rounded-full bg-[#006DEA] py-2.5 text-xs font-bold text-white",
										children: [
											/* @__PURE__ */ jsx(WhatsAppIcon, { className: "h-4 w-4" }),
											"Chat Teknisi ",
											store.phone
										]
									})
								]
							})
						]
					})]
				}),
				relatedPosts.length > 0 && /* @__PURE__ */ jsxs("section", {
					className: "mt-10",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex items-center justify-between",
						children: [/* @__PURE__ */ jsx("h2", {
							className: "text-xl font-bold text-[#19222A]",
							children: "Artikel Terkait Lainnya"
						}), /* @__PURE__ */ jsx(Link, {
							href: "/blog",
							className: "text-xs font-semibold text-[#006DEA]",
							children: "Semua Artikel →"
						})]
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-4 grid grid-cols-1 gap-4 md:grid-cols-3",
						children: relatedPosts.map((rp) => /* @__PURE__ */ jsxs(Link, {
							href: `/blog/${rp.slug}`,
							className: "overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white p-4 hover:shadow-md",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "text-[11px] font-semibold text-[#006DEA]",
								children: [
									rp.categories[0]?.name ?? "Panduan",
									" · ",
									rp.published_at_formatted
								]
							}), /* @__PURE__ */ jsx("h3", {
								className: "mt-1.5 text-sm font-bold text-[#19222A]",
								children: rp.title
							})]
						}, rp.id))
					})]
				})
			]
		})]
	});
}
export { BlogShow as default };
