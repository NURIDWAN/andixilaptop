import { Head, Link, usePage } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
import { AlertCircle, CheckCircle2, GitCompareArrows, Laptop, Menu, MessageCircle, Search, ShieldCheck, ShoppingBag, X } from "lucide-react";
import { useEffect, useState, useSyncExternalStore } from "react";
// resources/js/Components/SeoHead.tsx
function SeoHead({ title, description, canonical, noindex = false, ogImage, jsonLd }) {
	return /* @__PURE__ */ jsxs(Head, {
		title,
		children: [
			description && /* @__PURE__ */ jsx("meta", {
				name: "description",
				content: description
			}),
			canonical && /* @__PURE__ */ jsx("link", {
				rel: "canonical",
				href: canonical
			}),
			noindex && /* @__PURE__ */ jsx("meta", {
				name: "robots",
				content: "noindex,nofollow"
			}),
			/* @__PURE__ */ jsx("meta", {
				property: "og:title",
				content: title
			}),
			description && /* @__PURE__ */ jsx("meta", {
				property: "og:description",
				content: description
			}),
			ogImage && /* @__PURE__ */ jsx("meta", {
				property: "og:image",
				content: ogImage
			}),
			/* @__PURE__ */ jsx("meta", {
				property: "og:type",
				content: "website"
			}),
			(jsonLd ? Array.isArray(jsonLd) ? jsonLd : [jsonLd] : []).map((schema, idx) => /* @__PURE__ */ jsx("script", {
				type: "application/ld+json",
				dangerouslySetInnerHTML: { __html: JSON.stringify(schema) }
			}, idx))
		]
	});
}
// resources/js/Components/SiteFooter.tsx
function SiteFooter() {
	const { store, footerPages = [], footerServices = [] } = usePage().props;
	return /* @__PURE__ */ jsxs("footer", {
		className: "mt-16 border-t border-[#E3E8EE] bg-white",
		children: [/* @__PURE__ */ jsxs("div", {
			className: "mx-auto grid max-w-[1200px] grid-cols-1 gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4",
			children: [
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx("h3", {
						className: "text-[15px] font-bold text-[#006DEA]",
						children: store.name
					}),
					store.footer_description && /* @__PURE__ */ jsx("p", {
						className: "mt-2 text-xs leading-relaxed text-[#797F85]",
						children: store.footer_description
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-2.5 text-xs leading-relaxed text-[#797F85]",
						children: store.address
					}),
					/* @__PURE__ */ jsxs("p", {
						className: "mt-1.5 text-xs text-[#797F85]",
						children: [
							"Telp/WA: ",
							store.phone,
							" · ",
							store.opening_hours
						]
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-1 text-xs text-[#797F85]",
						children: store.email
					}),
					(store.socials?.instagram || store.socials?.tiktok || store.socials?.youtube) && /* @__PURE__ */ jsxs("div", {
						className: "mt-4 flex flex-wrap items-center gap-2.5",
						children: [
							store.socials.instagram && /* @__PURE__ */ jsx("a", {
								href: store.socials.instagram,
								target: "_blank",
								rel: "noopener noreferrer",
								"aria-label": "Instagram",
								title: "Instagram",
								className: "flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]",
								children: /* @__PURE__ */ jsxs("svg", {
									viewBox: "0 0 24 24",
									fill: "none",
									stroke: "currentColor",
									strokeWidth: "2",
									strokeLinecap: "round",
									strokeLinejoin: "round",
									className: "h-4 w-4",
									"aria-hidden": "true",
									children: [
										/* @__PURE__ */ jsx("rect", {
											width: "20",
											height: "20",
											x: "2",
											y: "2",
											rx: "5",
											ry: "5"
										}),
										/* @__PURE__ */ jsx("path", { d: "M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" }),
										/* @__PURE__ */ jsx("line", {
											x1: "17.5",
											x2: "17.51",
											y1: "6.5",
											y2: "6.5"
										})
									]
								})
							}),
							store.socials.tiktok && /* @__PURE__ */ jsx("a", {
								href: store.socials.tiktok,
								target: "_blank",
								rel: "noopener noreferrer",
								"aria-label": "TikTok",
								title: "TikTok",
								className: "flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]",
								children: /* @__PURE__ */ jsx("svg", {
									viewBox: "0 0 24 24",
									fill: "currentColor",
									className: "h-4 w-4",
									"aria-hidden": "true",
									children: /* @__PURE__ */ jsx("path", { d: "M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.04-.1z" })
								})
							}),
							store.socials.youtube && /* @__PURE__ */ jsx("a", {
								href: store.socials.youtube,
								target: "_blank",
								rel: "noopener noreferrer",
								"aria-label": "YouTube",
								title: "YouTube",
								className: "flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]",
								children: /* @__PURE__ */ jsx("svg", {
									viewBox: "0 0 24 24",
									fill: "currentColor",
									className: "h-4 w-4",
									"aria-hidden": "true",
									children: /* @__PURE__ */ jsx("path", { d: "M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.52 3.55 12 3.55 12 3.55s-7.52 0-9.38.5A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.86.5 9.38.5 9.38.5s7.52 0 9.38-.5a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81zM9.75 15.52V8.48L15.82 12l-6.07 3.52z" })
								})
							})
						]
					})
				] }),
				/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h4", {
					className: "text-[13px] font-bold text-[#19222A]",
					children: "Layanan"
				}), /* @__PURE__ */ jsxs("ul", {
					className: "mt-3 space-y-2 text-xs text-[#797F85]",
					children: [footerServices.length > 0 ? footerServices.map((srv) => /* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
						href: "/layanan",
						className: "hover:text-[#006DEA]",
						children: srv.title
					}) }, srv.id)) : /* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
						href: "/layanan",
						className: "hover:text-[#006DEA]",
						children: "Semua Layanan Workshop"
					}) }), /* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
						href: "/kontak",
						className: "hover:text-[#006DEA]",
						children: "Booking Service Workshop"
					}) })]
				})] }),
				/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h4", {
					className: "text-[13px] font-bold text-[#19222A]",
					children: "Toko Online"
				}), /* @__PURE__ */ jsxs("ul", {
					className: "mt-3 space-y-2 text-xs text-[#797F85]",
					children: [
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "hover:text-[#006DEA]",
							children: "Semua Produk Laptop"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/toko?condition=used",
							className: "hover:text-[#006DEA]",
							children: "Laptop Bekas Grade A+"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/toko?condition=new",
							className: "hover:text-[#006DEA]",
							children: "Laptop Baru Bergaransi Resmi"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/bandingkan",
							className: "hover:text-[#006DEA]",
							children: "Bandingkan Spesifikasi"
						}) })
					]
				})] }),
				/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h4", {
					className: "text-[13px] font-bold text-[#19222A]",
					children: "Tautan Cepat"
				}), /* @__PURE__ */ jsxs("ul", {
					className: "mt-3 space-y-2 text-xs text-[#797F85]",
					children: [
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/tentang-kami",
							className: "hover:text-[#006DEA]",
							children: "Tentang Kami"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/cek-garansi",
							className: "hover:text-[#006DEA]",
							children: "Cek Garansi Produk"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/lacak-pesanan",
							className: "hover:text-[#006DEA]",
							children: "Lacak Pesanan"
						}) }),
						/* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: "/faq",
							className: "hover:text-[#006DEA]",
							children: "FAQ & Kebijakan Garansi"
						}) }),
						footerPages.map((p) => /* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(Link, {
							href: `/halaman/${p.slug}`,
							className: "hover:text-[#006DEA]",
							children: p.title
						}) }, p.id))
					]
				})] })
			]
		}), /* @__PURE__ */ jsx("div", {
			className: "border-t border-[#E3E8EE]",
			children: /* @__PURE__ */ jsxs("div", {
				className: "mx-auto flex max-w-[1200px] flex-col items-center justify-between gap-2 px-4 py-4 text-[11px] text-[#797F85] sm:flex-row sm:px-6",
				children: [/* @__PURE__ */ jsxs("span", { children: [
					"Copyright © ",
					(/* @__PURE__ */ new Date()).getFullYear(),
					" ",
					store.name,
					". Seluruh hak cipta dilindungi."
				] }), /* @__PURE__ */ jsxs("div", {
					className: "flex items-center gap-3 font-medium text-[#006DEA]",
					children: [
						/* @__PURE__ */ jsx(Link, {
							href: "/cek-garansi",
							children: "Pasti ORI"
						}),
						/* @__PURE__ */ jsx("span", { children: "·" }),
						/* @__PURE__ */ jsx(Link, {
							href: "/layanan",
							children: "Diagnosa Transparan"
						}),
						/* @__PURE__ */ jsx("span", { children: "·" }),
						/* @__PURE__ */ jsx(Link, {
							href: "/faq",
							children: "Garansi Toko & Resmi"
						})
					]
				})]
			})
		})]
	});
}
// resources/js/lib/format.ts
function formatRupiah(amount) {
	const safe = Number.isFinite(amount) ? Number(amount) : 0;
	return `Rp${new Intl.NumberFormat("id-ID").format(Math.round(safe))}`;
}
function discountPercent(price, compareAt) {
	if (!compareAt || compareAt <= price) return null;
	return Math.round((compareAt - price) / compareAt * 100);
}
function buildWhatsappUrl(phone, message) {
	const clean = phone.replace(/\D+/g, "");
	return `https://wa.me/${clean.startsWith("0") ? `62${clean.slice(1)}` : clean}?text=${encodeURIComponent(message)}`;
}
var FALLBACK_PRODUCT_IMAGES = [
	"/images/template/tpl-06-119a45b064.jpeg",
	"/images/template/tpl-07-ee9e0c2b16.jpeg",
	"/images/template/tpl-08-5097afa564.jpeg",
	"/images/template/tpl-09-d7884fd0f9.jpeg"
];
function productThumbnail(images, seed = 0) {
	if (images && images.length > 0) return images[0];
	return FALLBACK_PRODUCT_IMAGES[Math.abs(seed) % FALLBACK_PRODUCT_IMAGES.length];
}
// resources/js/Components/SiteHeader.tsx
function SiteHeader({ variant = "company", activeNav = "" }) {
	const { auth, store, cartCount, headerCategories = [] } = usePage().props;
	const [mobileOpen, setMobileOpen] = useState(false);
	const [searchQuery, setSearchQuery] = useState("");
	const [suggestions, setSuggestions] = useState([]);
	const [showSuggestions, setShowSuggestions] = useState(false);
	useEffect(() => {
		if (variant !== "store" || searchQuery.trim().length < 2) return;
		const handle = setTimeout(async () => {
			try {
				const res = await fetch(`/api/search-suggestions?q=${encodeURIComponent(searchQuery.trim())}`);
				if (res.ok) {
					const json = await res.json();
					setSuggestions(json.items ?? []);
					setShowSuggestions(true);
				}
			} catch {}
		}, 250);
		return () => clearTimeout(handle);
	}, [searchQuery, variant]);
	const handleSearchSubmit = (e) => {
		e.preventDefault();
		if (!searchQuery.trim()) return;
		window.location.href = `/toko?search=${encodeURIComponent(searchQuery.trim())}`;
	};
	const navLinks = [
		{
			key: "home",
			label: "Home",
			href: "/"
		},
		{
			key: "services",
			label: "Layanan",
			href: "/layanan"
		},
		{
			key: "about",
			label: "Tentang Kami",
			href: "/tentang-kami"
		},
		{
			key: "store",
			label: "Toko Online",
			href: "/toko"
		},
		{
			key: "blog",
			label: "Artikel & Panduan",
			href: "/blog"
		},
		{
			key: "contact",
			label: "Kontak",
			href: "/kontak"
		}
	];
	const brandLogoMark = store.logo_url ? /* @__PURE__ */ jsx("img", {
		src: store.logo_url,
		alt: store.name,
		className: "h-9 w-auto max-w-[140px] rounded-lg object-contain"
	}) : /* @__PURE__ */ jsx("span", {
		className: "flex h-9 w-9 items-center justify-center rounded-xl bg-[#006DEA] text-white",
		children: /* @__PURE__ */ jsx(Laptop, { className: "h-5 w-5" })
	});
	return /* @__PURE__ */ jsxs("header", {
		className: "sticky top-0 z-40 w-full bg-white shadow-[0_1px_4px_rgba(25,34,42,0.06)]",
		children: [
			/* @__PURE__ */ jsx("div", {
				className: "border-b border-[#E3E8EE] bg-white",
				children: /* @__PURE__ */ jsxs("div", {
					className: "mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-2 px-4 py-1.5 text-[11px] text-[#19222AB3] sm:px-6",
					children: [/* @__PURE__ */ jsx("span", {
						className: "truncate",
						children: variant === "store" ? store.announcement || "Garansi Unit Grade A+ & Resmi · Bisa Ambil di Workshop atau Kirim Seluruh Indonesia" : `${store.address} · ${store.opening_hours}`
					}), /* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-4",
						children: [
							/* @__PURE__ */ jsx(Link, {
								href: "/cek-garansi",
								className: "hover:text-[#006DEA]",
								children: "Cek Garansi"
							}),
							/* @__PURE__ */ jsx(Link, {
								href: "/lacak-pesanan",
								className: "hover:text-[#006DEA]",
								children: "Lacak Pesanan"
							}),
							/* @__PURE__ */ jsxs("a", {
								href: buildWhatsappUrl(store.whatsapp, "Halo Andixi Laptop, saya ingin konsultasi."),
								target: "_blank",
								rel: "noopener noreferrer",
								className: "font-semibold text-[#006DEA] hover:underline",
								children: ["WhatsApp: ", store.phone]
							})
						]
					})]
				})
			}),
			variant === "store" ? /* @__PURE__ */ jsxs("div", {
				className: "mx-auto max-w-[1200px] px-4 py-3 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "flex items-center gap-3 md:gap-5",
					children: [
						/* @__PURE__ */ jsxs(Link, {
							href: "/",
							className: "flex shrink-0 items-center gap-2.5",
							children: [brandLogoMark, /* @__PURE__ */ jsxs("span", {
								className: "hidden flex-col sm:flex",
								children: [/* @__PURE__ */ jsxs("span", {
									className: "text-[17px] leading-tight font-bold text-[#19222A]",
									children: [store.name, " Store"]
								}), /* @__PURE__ */ jsx("span", {
									className: "text-[10px] font-semibold text-[#006DEA]",
									children: store.tagline || "Official Laptop & Parts"
								})]
							})]
						}),
						/* @__PURE__ */ jsxs("form", {
							onSubmit: handleSearchSubmit,
							className: "relative flex flex-1 items-center rounded-full border border-[#C8CBCD] bg-[#F7F8F9] pl-4 pr-1.5 focus-within:border-[#006DEA] focus-within:bg-white",
							children: [
								/* @__PURE__ */ jsx("input", {
									type: "search",
									value: searchQuery,
									onChange: (e) => {
										const next = e.target.value;
										setSearchQuery(next);
										if (next.trim().length < 2) setSuggestions([]);
									},
									onFocus: () => suggestions.length > 0 && setShowSuggestions(true),
									onBlur: () => setTimeout(() => setShowSuggestions(false), 180),
									placeholder: "Cari laptop kerja, ThinkPad, MacBook, SSD NVMe, atau RAM...",
									className: "w-full bg-transparent py-2 text-[13px] text-[#19222A] outline-none placeholder:text-[#797F85]"
								}),
								/* @__PURE__ */ jsx("button", {
									type: "submit",
									"aria-label": "Cari produk",
									className: "flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white hover:bg-[#0050BD]",
									children: /* @__PURE__ */ jsx(Search, { className: "h-4 w-4" })
								}),
								showSuggestions && suggestions.length > 0 && /* @__PURE__ */ jsx("div", {
									className: "absolute top-full right-0 left-0 z-50 mt-1.5 overflow-hidden rounded-xl border border-[#E3E8EE] bg-white shadow-lg",
									children: suggestions.map((item) => /* @__PURE__ */ jsxs(Link, {
										href: `/produk/${item.slug}`,
										className: "flex items-center justify-between px-4 py-2.5 text-sm hover:bg-[#F7F8F9]",
										children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "font-semibold text-[#19222A]",
											children: item.name
										}), /* @__PURE__ */ jsx("div", {
											className: "text-xs text-[#797F85]",
											children: [item.brand, item.processor].filter(Boolean).join(" · ")
										})] }), /* @__PURE__ */ jsx("span", {
											className: "font-semibold text-[#006DEA]",
											children: formatRupiah(item.price)
										})]
									}, item.id))
								})
							]
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "flex shrink-0 items-center gap-2.5",
							children: [/* @__PURE__ */ jsxs(Link, {
								href: "/keranjang",
								className: "relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]",
								"aria-label": "Keranjang Belanja",
								children: [/* @__PURE__ */ jsx(ShoppingBag, { className: "h-4 w-4" }), cartCount > 0 && /* @__PURE__ */ jsx("span", {
									className: "absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white",
									children: cartCount
								})]
							}), auth.user ? /* @__PURE__ */ jsx(Link, {
								href: "/akun",
								className: "rounded-full bg-[#E6F4FF] px-4 py-2 text-[13px] font-semibold text-[#006DEA] hover:bg-[#DCEFFF]",
								children: auth.user.name.split(" ")[0]
							}) : /* @__PURE__ */ jsxs("div", {
								className: "hidden items-center gap-2 sm:flex",
								children: [/* @__PURE__ */ jsx(Link, {
									href: "/masuk",
									className: "rounded-full border border-[#006DEA] px-4 py-1.5 text-[13px] font-semibold text-[#006DEA] hover:bg-[#E6F4FF]",
									children: "Masuk"
								}), /* @__PURE__ */ jsx(Link, {
									href: "/daftar",
									className: "rounded-full bg-[#006DEA] px-4 py-1.5 text-[13px] font-semibold text-white hover:bg-[#0050BD]",
									children: "Daftar"
								})]
							})]
						})
					]
				}), /* @__PURE__ */ jsxs("div", {
					className: "mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-[#797F85]",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap items-center gap-3",
						children: [
							/* @__PURE__ */ jsx(Link, {
								href: "/toko?condition=used",
								className: "hover:text-[#006DEA]",
								children: "Laptop Bekas Grade A+"
							}),
							/* @__PURE__ */ jsx(Link, {
								href: "/toko?condition=new",
								className: "hover:text-[#006DEA]",
								children: "Laptop Baru Resmi"
							}),
							headerCategories.map((cat) => /* @__PURE__ */ jsx(Link, {
								href: `/toko?category=${cat.slug}`,
								className: "hover:text-[#006DEA]",
								children: cat.name
							}, cat.id)),
							/* @__PURE__ */ jsx(Link, {
								href: "/bandingkan",
								className: "hover:text-[#006DEA]",
								children: "Bandingkan Laptop"
							})
						]
					}), /* @__PURE__ */ jsx(Link, {
						href: "/layanan",
						className: "font-medium text-[#006DEA] hover:underline",
						children: "Butuh Service / Upgrade? →"
					})]
				})]
			}) : variant === "checkout" ? /* @__PURE__ */ jsxs("div", {
				className: "mx-auto flex max-w-[1200px] items-center justify-between px-4 py-3.5 sm:px-6",
				children: [/* @__PURE__ */ jsxs(Link, {
					href: "/toko",
					className: "flex items-center gap-2.5",
					children: [brandLogoMark, /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
						className: "text-[17px] leading-tight font-bold text-[#19222A]",
						children: [store.name, " Checkout"]
					}), /* @__PURE__ */ jsx("div", {
						className: "text-[10px] font-semibold text-[#006DEA]",
						children: "Pengiriman & Pembayaran Aman"
					})] })]
				}), /* @__PURE__ */ jsxs("div", {
					className: "inline-flex items-center gap-1.5 rounded-full bg-[#E2EEDB] px-3.5 py-1.5 text-xs font-semibold text-[#1C832A]",
					children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4" }), "Checkout Aman · Garansi Resmi Toko"]
				})]
			}) : /* @__PURE__ */ jsxs("div", {
				className: "mx-auto flex max-w-[1200px] items-center justify-between px-4 py-3.5 sm:px-6",
				children: [
					/* @__PURE__ */ jsxs(Link, {
						href: "/",
						className: "flex items-center gap-2.5",
						children: [brandLogoMark, /* @__PURE__ */ jsxs("div", {
							className: "flex flex-col",
							children: [/* @__PURE__ */ jsx("span", {
								className: "text-[18px] leading-tight font-bold text-[#19222A]",
								children: store.name
							}), /* @__PURE__ */ jsx("span", {
								className: "text-[10px] font-semibold text-[#006DEA]",
								children: store.tagline
							})]
						})]
					}),
					/* @__PURE__ */ jsx("nav", {
						className: "hidden items-center gap-6 lg:flex",
						children: navLinks.map((link) => /* @__PURE__ */ jsx(Link, {
							href: link.href,
							className: `text-[14px] transition-colors ${activeNav === link.key ? "font-semibold text-[#006DEA]" : "font-medium text-[#19222AB3] hover:text-[#006DEA]"}`,
							children: link.label
						}, link.key))
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-2.5",
						children: [/* @__PURE__ */ jsxs(Link, {
							href: "/keranjang",
							className: "relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]",
							"aria-label": "Keranjang",
							children: [/* @__PURE__ */ jsx(ShoppingBag, { className: "h-4 w-4" }), cartCount > 0 && /* @__PURE__ */ jsx("span", {
								className: "absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white",
								children: cartCount
							})]
						}), /* @__PURE__ */ jsx("button", {
							type: "button",
							onClick: () => setMobileOpen((prev) => !prev),
							className: "flex h-9 w-9 items-center justify-center rounded-lg border border-[#E3E8EE] lg:hidden",
							"aria-label": "Toggle menu",
							children: mobileOpen ? /* @__PURE__ */ jsx(X, { className: "h-5 w-5" }) : /* @__PURE__ */ jsx(Menu, { className: "h-5 w-5" })
						})]
					})
				]
			}),
			mobileOpen && /* @__PURE__ */ jsx("div", {
				className: "border-t border-[#E3E8EE] bg-white px-4 py-4 lg:hidden",
				children: /* @__PURE__ */ jsxs("div", {
					className: "flex flex-col gap-3",
					children: [navLinks.map((link) => /* @__PURE__ */ jsx(Link, {
						href: link.href,
						onClick: () => setMobileOpen(false),
						className: `text-sm font-medium ${activeNav === link.key ? "text-[#006DEA]" : "text-[#19222A]"}`,
						children: link.label
					}, link.key)), /* @__PURE__ */ jsxs("div", {
						className: "mt-2 flex gap-2 border-t border-[#E3E8EE] pt-3",
						children: [/* @__PURE__ */ jsx(Link, {
							href: auth.user ? "/akun" : "/masuk",
							className: "flex-1 rounded-full border border-[#006DEA] py-2 text-center text-xs font-semibold text-[#006DEA]",
							children: auth.user ? "Akun Saya" : "Masuk / Daftar"
						}), /* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "flex-1 rounded-full bg-[#006DEA] py-2 text-center text-xs font-semibold text-white",
							children: "Toko Online"
						})]
					})]
				})
			})
		]
	});
}
// resources/js/Layouts/SiteLayout.tsx
var subscribeCookie = (callback) => {
	window.addEventListener("storage", callback);
	window.addEventListener("andixi-cookie-change", callback);
	return () => {
		window.removeEventListener("storage", callback);
		window.removeEventListener("andixi-cookie-change", callback);
	};
};
function SiteLayout({ children, variant = "company", activeNav = "" }) {
	const { store, flash, compareIds, errors } = usePage().props;
	const errorMessages = Object.values(errors ?? {}).filter(Boolean);
	const hasValidationErrors = errorMessages.length > 0;
	const notificationKey = `${flash.success ?? ""}|${flash.error ?? ""}|${errorMessages.join("|")}`;
	const [dismissedKey, setDismissedKey] = useState("");
	const cookieAccepted = useSyncExternalStore(subscribeCookie, () => window.localStorage.getItem("andixi_cookie_ok") === "1", () => true);
	const showToast = Boolean(flash.success || flash.error || hasValidationErrors) && dismissedKey !== notificationKey;
	useEffect(() => {
		if (!showToast) return;
		const timer = window.setTimeout(() => {
			setDismissedKey(notificationKey);
		}, 6e3);
		return () => window.clearTimeout(timer);
	}, [showToast, notificationKey]);
	const acceptCookies = () => {
		if (typeof window !== "undefined") {
			window.localStorage.setItem("andixi_cookie_ok", "1");
			window.dispatchEvent(new Event("andixi-cookie-change"));
		}
	};
	const isErrorToast = Boolean(flash.error || hasValidationErrors);
	return /* @__PURE__ */ jsxs("div", {
		className: "flex min-h-screen flex-col bg-[#F7F8F9] text-[#19222A]",
		children: [
			/* @__PURE__ */ jsx(SiteHeader, {
				variant,
				activeNav
			}),
			showToast && /* @__PURE__ */ jsx("div", {
				role: "alert",
				"aria-live": "polite",
				className: "fixed right-4 bottom-5 z-50 w-[calc(100%-2rem)] max-w-md sm:right-6 sm:bottom-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: `flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-xs font-medium shadow-xl ${isErrorToast ? "border-[#D33534]/30 bg-[#FFF2F2] text-[#B91C1C]" : "border-[#1C832A]/30 bg-[#ECFDF3] text-[#166534]"}`,
					children: [
						isErrorToast ? /* @__PURE__ */ jsx(AlertCircle, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#DC2626]" }) : /* @__PURE__ */ jsx(CheckCircle2, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#16A34A]" }),
						/* @__PURE__ */ jsxs("div", {
							className: "flex-1 space-y-1",
							children: [
								flash.error && /* @__PURE__ */ jsx("p", {
									className: "font-semibold",
									children: flash.error
								}),
								flash.success && !flash.error && /* @__PURE__ */ jsx("p", {
									className: "font-semibold",
									children: flash.success
								}),
								hasValidationErrors && /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("p", {
									className: "font-semibold",
									children: flash.error ? "Detail kesalahan:" : "Gagal mengirim formulir. Periksa kembali isian Anda:"
								}), /* @__PURE__ */ jsx("ul", {
									className: "mt-1 list-disc pl-4 font-normal",
									children: errorMessages.slice(0, 4).map((msg, index) => /* @__PURE__ */ jsx("li", { children: msg }, index))
								})] })
							]
						}),
						/* @__PURE__ */ jsx("button", {
							type: "button",
							onClick: () => setDismissedKey(notificationKey),
							"aria-label": "Tutup notifikasi",
							className: "rounded-lg p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100",
							children: /* @__PURE__ */ jsx(X, { className: "h-4 w-4" })
						})
					]
				})
			}),
			/* @__PURE__ */ jsx("main", {
				className: "flex-1",
				children
			}),
			/* @__PURE__ */ jsx(SiteFooter, {}),
			compareIds.length > 0 && variant !== "checkout" && /* @__PURE__ */ jsxs(Link, {
				href: "/bandingkan",
				className: "fixed bottom-20 right-5 z-40 inline-flex items-center gap-2 rounded-full bg-[#0A1E5C] px-4 py-2.5 text-xs font-semibold text-white shadow-lg hover:bg-[#0050BD]",
				children: [
					/* @__PURE__ */ jsx(GitCompareArrows, { className: "h-4 w-4" }),
					"Bandingkan (",
					compareIds.length,
					"/4)"
				]
			}),
			variant !== "checkout" && /* @__PURE__ */ jsxs("a", {
				href: buildWhatsappUrl(store.whatsapp, "Halo Andixi Laptop, saya ingin tanya stok laptop atau booking service."),
				target: "_blank",
				rel: "noopener noreferrer",
				className: "fixed bottom-5 right-5 z-40 inline-flex items-center gap-2 rounded-full bg-[#1C832A] px-4 py-3 text-xs font-bold text-white shadow-lg transition-transform hover:scale-105",
				children: [/* @__PURE__ */ jsx(MessageCircle, { className: "h-4 w-4" }), /* @__PURE__ */ jsx("span", {
					className: "hidden sm:inline",
					children: "Chat WhatsApp"
				})]
			}),
			!cookieAccepted && /* @__PURE__ */ jsxs("div", {
				className: "fixed bottom-4 left-4 right-4 z-50 mx-auto flex max-w-xl flex-col items-center justify-between gap-3 rounded-2xl border border-[#E3E8EE] bg-white p-4 shadow-xl sm:flex-row",
				children: [/* @__PURE__ */ jsx("p", {
					className: "text-xs text-[#797F85]",
					children: "Kami menggunakan cookie untuk menjaga keranjang belanja dan analitik performa situs sesuai Kebijakan Privasi."
				}), /* @__PURE__ */ jsx("button", {
					type: "button",
					onClick: acceptCookies,
					className: "shrink-0 rounded-full bg-[#006DEA] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#0050BD]",
					children: "Setuju"
				})]
			})
		]
	});
}
export { productThumbnail as a, formatRupiah as i, buildWhatsappUrl as n, SeoHead as o, discountPercent as r, SiteLayout as t };
