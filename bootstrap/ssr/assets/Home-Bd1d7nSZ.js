import { Link, usePage } from "@inertiajs/react";
import { ArrowRight, CheckCircle2, Clock, Cpu, Laptop, MapPin, Phone, ShieldCheck, ShoppingBag, Star, Wrench } from "lucide-react";
import { t as HeroBanner } from "./HeroBanner-C0aS1Xli.js";
import { t as ProductCard } from "./ProductCard-C1IugXS6.js";
import { n as buildWhatsappUrl, o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Home.tsx
var HIGHLIGHT_ICONS = {
	wrench: Wrench,
	cpu: Cpu,
	"shopping-bag": ShoppingBag,
	"shield-check": ShieldCheck
};
function Home({ featuredProducts, testimonials, latestPosts, heroBanner, ctaBanner, featuredServices, categories, cms }) {
	const { store } = usePage().props;
	const jsonLd = [{
		"@context": "https://schema.org",
		"@type": "Organization",
		name: store.name,
		url: typeof window !== "undefined" ? window.location.origin : "https://andixilaptop.id",
		telephone: store.phone,
		email: store.email,
		address: {
			"@type": "PostalAddress",
			streetAddress: store.address,
			addressCountry: "ID"
		}
	}, {
		"@context": "https://schema.org",
		"@type": "WebSite",
		name: store.name,
		url: typeof window !== "undefined" ? window.location.origin : "https://andixilaptop.id",
		potentialAction: {
			"@type": "SearchAction",
			target: "/toko?search={search_term_string}",
			"query-input": "required name=search_term_string"
		}
	}];
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "home",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: `${store.name} — ${store.tagline || "Service & Toko Laptop Baru & Bekas Bergaransi"}`,
				description: heroBanner?.subtitle || "Diagnosa cepat, perbaikan hardware & logic board, upgrade RAM/SSD, serta toko laptop baru dan bekas Grade A+ bergaransi resmi dan toko.",
				jsonLd
			}),
			/* @__PURE__ */ jsxs(HeroBanner, {
				imageSrc: cms.hero_image || heroBanner?.image_url || "/images/template/tpl-01-0eb0108b8f.png",
				imageAlt: cms.hero_title || heroBanner?.title || `Laptop Unggulan ${store.name}`,
				children: [
					(cms.hero_badge || heroBanner?.badge) && /* @__PURE__ */ jsxs("span", {
						className: "inline-flex items-center gap-2 rounded-full bg-white/15 px-3.5 py-1.5 text-[11px] font-bold tracking-wider text-white uppercase backdrop-blur",
						children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-3.5 w-3.5" }), cms.hero_badge || heroBanner?.badge]
					}),
					/* @__PURE__ */ jsx("h1", {
						className: "mt-4 text-3xl leading-tight font-bold text-white sm:text-[44px] sm:leading-[49px]",
						children: cms.hero_title || heroBanner?.title || `Service & Toko Laptop Terpercaya — ${store.name}`
					}),
					(cms.hero_subtitle || heroBanner?.subtitle) && /* @__PURE__ */ jsx("p", {
						className: "mt-4 max-w-xl text-[15px] leading-relaxed text-[#E6F4FF]",
						children: cms.hero_subtitle || heroBanner?.subtitle
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-6 flex flex-wrap items-center gap-4",
						children: [/* @__PURE__ */ jsx(Link, {
							href: cms.hero_cta_url || heroBanner?.cta_url || "/kontak",
							className: "inline-flex h-11 items-center rounded-full bg-[#0A1E5C] px-6 text-sm font-bold text-white shadow-md hover:bg-[#001440]",
							children: cms.hero_cta_label || heroBanner?.cta_label || "Booking Service"
						}), /* @__PURE__ */ jsxs(Link, {
							href: cms.hero_secondary_cta_url || "/toko",
							className: "inline-flex h-11 items-center gap-2 rounded-full border border-white/40 bg-white/15 px-6 text-sm font-bold text-white backdrop-blur transition hover:bg-white/25",
							children: [/* @__PURE__ */ jsx(ShoppingBag, { className: "h-4 w-4" }), /* @__PURE__ */ jsx("span", { children: cms.hero_secondary_cta_label || "Toko Online" })]
						})]
					}),
					(cms.hero_trust_text || heroBanner?.trust_text) && /* @__PURE__ */ jsxs("div", {
						className: "mt-6 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-semibold text-[#19222A] shadow-sm",
						children: [/* @__PURE__ */ jsx(Star, { className: "h-4 w-4 fill-[#FDB813] text-[#FDB813]" }), /* @__PURE__ */ jsx("span", { children: cms.hero_trust_text || heroBanner?.trust_text })]
					})
				]
			}),
			cms.quick_highlights.length > 0 && /* @__PURE__ */ jsx("section", {
				className: "mx-auto mt-6 max-w-[1200px] px-5 pb-6 sm:px-8",
				children: /* @__PURE__ */ jsx("div", {
					className: "grid grid-cols-1 gap-4 rounded-2xl bg-[#006DEA] p-5 text-white shadow-lg md:grid-cols-3 md:p-6",
					children: cms.quick_highlights.map((card) => {
						const Icon = HIGHLIGHT_ICONS[card.icon] ?? Wrench;
						return /* @__PURE__ */ jsxs(Link, {
							href: card.href || "/layanan",
							className: "flex items-start gap-3.5 rounded-xl bg-white/10 p-4 transition hover:bg-white/15",
							children: [/* @__PURE__ */ jsx("span", {
								className: "flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-[#006DEA]",
								children: /* @__PURE__ */ jsx(Icon, { className: "h-5 w-5" })
							}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
								className: "text-sm font-bold",
								children: card.title
							}), /* @__PURE__ */ jsx("p", {
								className: "mt-1 text-xs leading-relaxed text-[#E6F4FF]",
								children: card.description
							})] })]
						}, card.title);
					})
				})
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-10 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 items-center gap-8 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "grid grid-cols-2 gap-3 lg:col-span-5",
						children: [
							/* @__PURE__ */ jsx("img", {
								src: cms.about_images.image_1,
								alt: `Teknisi ${store.name}`,
								loading: "lazy",
								className: "h-44 w-full rounded-2xl object-cover"
							}),
							/* @__PURE__ */ jsx("img", {
								src: cms.about_images.image_2,
								alt: "Perbaikan Hardware",
								loading: "lazy",
								className: "h-44 w-full rounded-2xl object-cover"
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "flex flex-col justify-center rounded-2xl bg-[#006DEA] p-5 text-white",
								children: [/* @__PURE__ */ jsx("span", {
									className: "text-2xl font-bold",
									children: cms.about_exp_value
								}), /* @__PURE__ */ jsx("span", {
									className: "mt-1 text-xs text-[#E6F4FF]",
									children: cms.about_exp_label
								})]
							}),
							/* @__PURE__ */ jsx("img", {
								src: cms.about_images.image_3,
								alt: "Pengecekan QC Laptop",
								loading: "lazy",
								className: "h-40 w-full rounded-2xl object-cover"
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "lg:col-span-7",
						children: [
							/* @__PURE__ */ jsx("span", {
								className: "inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold tracking-wider text-[#006DEA] uppercase",
								children: cms.about_badge
							}),
							/* @__PURE__ */ jsx("h2", {
								className: "mt-3 text-2xl font-bold text-[#19222A] sm:text-3xl",
								children: cms.about_title
							}),
							/* @__PURE__ */ jsx("p", {
								className: "mt-3 text-sm leading-relaxed text-[#797F85]",
								children: cms.about_description
							}),
							cms.about_badges.length > 0 && /* @__PURE__ */ jsx("div", {
								className: "mt-5 flex flex-wrap gap-3",
								children: cms.about_badges.map((item) => /* @__PURE__ */ jsxs("span", {
									className: "inline-flex items-center gap-2 rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-xs font-semibold text-[#19222A]",
									children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-4 w-4 text-[#006DEA]" }), item]
								}, item))
							})
						]
					})]
				}), cms.stats.length > 0 && /* @__PURE__ */ jsx("div", {
					className: "mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4",
					children: cms.stats.map((stat) => /* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-5 text-center",
						children: [/* @__PURE__ */ jsx("div", {
							className: "text-2xl font-bold text-[#006DEA]",
							children: stat.value
						}), /* @__PURE__ */ jsx("div", {
							className: "mt-1 text-xs font-medium text-[#797F85]",
							children: stat.label
						})]
					}, stat.label))
				})]
			}),
			featuredServices.length > 0 && /* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "flex flex-wrap items-end justify-between gap-4",
					children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("span", {
						className: "inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold tracking-wider text-[#006DEA] uppercase",
						children: cms.services_badge
					}), /* @__PURE__ */ jsx("h2", {
						className: "mt-2 text-2xl font-bold text-[#19222A]",
						children: cms.services_title
					})] }), /* @__PURE__ */ jsxs(Link, {
						href: "/layanan",
						className: "inline-flex items-center gap-1.5 rounded-full border border-[#006DEA] px-4 py-2 text-xs font-semibold text-[#006DEA] hover:bg-[#E6F4FF]",
						children: ["Semua Layanan ", /* @__PURE__ */ jsx(ArrowRight, { className: "h-3.5 w-3.5" })]
					})]
				}), /* @__PURE__ */ jsx("div", {
					className: "mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
					children: featuredServices.map((srv) => /* @__PURE__ */ jsxs("div", {
						className: "flex flex-col rounded-2xl border border-[#E3E8EE] bg-white p-5",
						children: [
							/* @__PURE__ */ jsx("span", {
								className: "flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]",
								children: /* @__PURE__ */ jsx(Laptop, { className: "h-5 w-5" })
							}),
							/* @__PURE__ */ jsx("h3", {
								className: "mt-4 text-base font-bold text-[#19222A]",
								children: srv.title
							}),
							/* @__PURE__ */ jsx("p", {
								className: "mt-2 flex-1 text-xs leading-relaxed text-[#797F85]",
								children: srv.description
							}),
							/* @__PURE__ */ jsxs(Link, {
								href: "/layanan",
								className: "mt-4 inline-flex items-center gap-1 text-xs font-semibold text-[#006DEA] hover:underline",
								children: [srv.price_label || "Selengkapnya", " →"]
							})
						]
					}, srv.id))
				})]
			}),
			categories.length > 0 && /* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-4 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "flex flex-wrap items-center gap-2.5",
					children: [/* @__PURE__ */ jsx("span", {
						className: "text-xs font-bold text-[#797F85]",
						children: "Kategori Populer:"
					}), categories.map((cat) => /* @__PURE__ */ jsx(Link, {
						href: `/toko?category=${cat.slug}`,
						className: "rounded-full border border-[#E3E8EE] bg-white px-4 py-1.5 text-xs font-semibold text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]",
						children: cat.name
					}, cat.id))]
				})
			}),
			/* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "rounded-3xl bg-[#E1F1FF] p-6 sm:p-8",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap items-center justify-between gap-4",
						children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
							className: "text-xl font-bold text-[#19222A] sm:text-2xl",
							children: cms.store_title
						}), /* @__PURE__ */ jsx("p", {
							className: "mt-1 text-xs text-[#797F85] sm:text-sm",
							children: cms.store_subtitle
						})] }), /* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "inline-flex items-center gap-1.5 rounded-full bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD]",
							children: "Buka Toko Online →"
						})]
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
						children: featuredProducts.map((product, idx) => /* @__PURE__ */ jsx(ProductCard, {
							product,
							index: idx
						}, product.id))
					})]
				})
			}),
			/* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-6 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-5",
						children: [
							/* @__PURE__ */ jsx("img", {
								src: cms.vision_image,
								alt: `Workshop ${store.name}`,
								loading: "lazy",
								className: "h-44 w-full rounded-xl object-cover"
							}),
							/* @__PURE__ */ jsx("h3", {
								className: "mt-5 text-lg font-bold text-[#19222A]",
								children: cms.vision_title
							}),
							/* @__PURE__ */ jsx("ul", {
								className: "mt-3 space-y-2.5 text-xs leading-relaxed text-[#797F85]",
								children: cms.vision_items.map((item) => /* @__PURE__ */ jsxs("li", {
									className: "flex items-start gap-2",
									children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#1C832A]" }), /* @__PURE__ */ jsx("span", { children: item })]
								}, item))
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-7",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "flex items-center justify-between gap-4",
							children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h3", {
								className: "text-lg font-bold text-[#19222A]",
								children: cms.reviews_title
							}), /* @__PURE__ */ jsx("p", {
								className: "mt-0.5 text-xs font-semibold text-[#006DEA]",
								children: cms.reviews_subtitle
							})] }), /* @__PURE__ */ jsx(Link, {
								href: "/tentang-kami",
								className: "rounded-full border border-[#E3E8EE] px-4 py-1.5 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]",
								children: "Lihat Semua"
							})]
						}), /* @__PURE__ */ jsx("div", {
							className: "mt-5 space-y-3",
							children: testimonials.length === 0 ? /* @__PURE__ */ jsx("p", {
								className: "rounded-xl bg-[#F7F8F9] p-4 text-xs text-[#797F85]",
								children: "Testimoni pelanggan dapat ditambahkan melalui panel admin."
							}) : testimonials.map((t) => /* @__PURE__ */ jsxs("div", {
								className: "rounded-xl bg-[#F7F8F9] p-4",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex items-center justify-between",
									children: [/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-2.5",
										children: [/* @__PURE__ */ jsx("span", {
											className: "flex h-8 w-8 items-center justify-center rounded-full bg-[#DCEFFF] text-xs font-bold text-[#006DEA]",
											children: t.customer_name.slice(0, 1)
										}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "text-xs font-bold text-[#19222A]",
											children: t.customer_name
										}), t.product_bought && /* @__PURE__ */ jsx("div", {
											className: "text-[11px] text-[#797F85]",
											children: t.product_bought
										})] })]
									}), /* @__PURE__ */ jsx("div", {
										className: "flex items-center gap-0.5 text-[#FDB813]",
										children: Array.from({ length: t.rating }).map((_, idx) => /* @__PURE__ */ jsx(Star, { className: "h-3.5 w-3.5 fill-current" }, idx))
									})]
								}), /* @__PURE__ */ jsx("p", {
									className: "mt-2.5 text-xs leading-relaxed text-[#797F85]",
									children: t.content
								})]
							}, t.id))
						})]
					})]
				})
			}),
			latestPosts.length > 0 && /* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-6 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "flex items-center justify-between",
					children: [/* @__PURE__ */ jsx("h2", {
						className: "text-xl font-bold text-[#19222A]",
						children: "Panduan & Artikel Terbaru"
					}), /* @__PURE__ */ jsx(Link, {
						href: "/blog",
						className: "text-xs font-semibold text-[#006DEA] hover:underline",
						children: "Semua Artikel →"
					})]
				}), /* @__PURE__ */ jsx("div", {
					className: "mt-4 grid grid-cols-1 gap-4 md:grid-cols-3",
					children: latestPosts.map((post) => /* @__PURE__ */ jsxs(Link, {
						href: `/blog/${post.slug}`,
						className: "overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition hover:shadow-md",
						children: [post.featured_image ? /* @__PURE__ */ jsx("img", {
							src: post.featured_image,
							alt: post.title,
							loading: "lazy",
							className: "h-40 w-full object-cover"
						}) : /* @__PURE__ */ jsx("div", {
							className: "flex h-40 w-full items-center justify-center bg-[#E6F4FF] text-[#006DEA]",
							children: /* @__PURE__ */ jsx(Laptop, { className: "h-10 w-10 opacity-40" })
						}), /* @__PURE__ */ jsxs("div", {
							className: "p-4",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "text-[11px] font-semibold text-[#006DEA]",
									children: [
										post.categories[0]?.name ?? "Panduan",
										" · ",
										post.reading_time_minutes,
										" mnt baca"
									]
								}),
								/* @__PURE__ */ jsx("h3", {
									className: "mt-1.5 line-clamp-2 text-sm font-bold text-[#19222A]",
									children: post.title
								}),
								post.excerpt && /* @__PURE__ */ jsx("p", {
									className: "mt-1.5 line-clamp-2 text-xs text-[#797F85]",
									children: post.excerpt
								})
							]
						})]
					}, post.id))
				})]
			}),
			/* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-6 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "flex flex-col items-start justify-between gap-4 rounded-2xl bg-[#0050BD] p-6 text-white sm:flex-row sm:items-center sm:p-8",
					children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
						className: "text-lg font-bold sm:text-xl",
						children: ctaBanner?.title || "Butuh Service Laptop, MacBook, atau Cari Unit Grade A+?"
					}), /* @__PURE__ */ jsx("p", {
						className: "mt-1 text-xs text-[#E6F4FF]",
						children: ctaBanner?.subtitle || "Konsultasikan kendala atau kebutuhan spesifikasi laptop Anda bersama tim kami."
					})] }), /* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap gap-3",
						children: [/* @__PURE__ */ jsx(Link, {
							href: ctaBanner?.cta_url || "/kontak",
							className: "rounded-full bg-white px-5 py-2.5 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF]",
							children: ctaBanner?.cta_label || "Lokasi & Booking"
						}), /* @__PURE__ */ jsx("a", {
							href: ctaBanner?.secondary_cta_url || buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya butuh konsultasi.`),
							target: "_blank",
							rel: "noopener noreferrer",
							className: "rounded-full bg-[#0084FF] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#006DEA]",
							children: ctaBanner?.secondary_cta_label || "Chat WhatsApp"
						})]
					})]
				})
			}),
			/* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-6 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-6 rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "lg:col-span-5",
						children: [
							/* @__PURE__ */ jsx("span", {
								className: "inline-block rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA] uppercase",
								children: cms.location_badge
							}),
							/* @__PURE__ */ jsx("h3", {
								className: "mt-3 text-xl font-bold text-[#19222A]",
								children: cms.location_title
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 space-y-3 text-xs text-[#797F85]",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-start gap-3",
										children: [/* @__PURE__ */ jsx(MapPin, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "font-bold text-[#19222A]",
											children: "Alamat Lengkap"
										}), /* @__PURE__ */ jsx("div", { children: store.address })] })]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-start gap-3",
										children: [/* @__PURE__ */ jsx(Clock, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "font-bold text-[#19222A]",
											children: "Jam Operasional"
										}), /* @__PURE__ */ jsx("div", { children: store.opening_hours })] })]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-start gap-3",
										children: [/* @__PURE__ */ jsx(Phone, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "font-bold text-[#19222A]",
											children: "WhatsApp & Layanan Pickup"
										}), /* @__PURE__ */ jsx("div", { children: store.phone })] })]
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-5 flex flex-wrap gap-3",
								children: [/* @__PURE__ */ jsx("a", {
									href: `https://www.google.com/maps/search/?api=1&query=${store.latitude},${store.longitude}`,
									target: "_blank",
									rel: "noopener noreferrer",
									className: "rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white hover:bg-[#0050BD]",
									children: "Buka di Google Maps"
								}), /* @__PURE__ */ jsx(Link, {
									href: "/kontak",
									className: "rounded-full border border-[#E3E8EE] px-5 py-2 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]",
									children: "Halaman Kontak"
								})]
							})
						]
					}), /* @__PURE__ */ jsx("div", {
						className: "overflow-hidden rounded-2xl border border-[#E3E8EE] bg-[#EEF2F6] lg:col-span-7",
						children: /* @__PURE__ */ jsx("iframe", {
							title: `Peta Lokasi ${store.name}`,
							src: `https://maps.google.com/maps?q=${store.latitude},${store.longitude}&z=15&output=embed`,
							className: "h-72 w-full border-0 lg:h-full",
							loading: "lazy"
						})
					})]
				})
			})
		]
	});
}
export { Home as default };
