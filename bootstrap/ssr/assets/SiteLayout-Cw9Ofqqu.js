import { Link, usePage } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
import { AlertCircle, CalendarCheck, CheckCircle2, GitCompareArrows, Home, Laptop, Menu, Phone, Search, ShieldCheck, ShoppingBag, Store, X } from "lucide-react";
import { useEffect, useState, useSyncExternalStore } from "react";
// resources/js/Components/SeoHead.tsx
function updateMeta(selector, content) {
	const element = document.head.querySelector(selector);
	if (element && content !== null) element.content = content;
}
function SeoHead(props) {
	const { props: pageProps } = usePage();
	useEffect(() => {
		const seo = pageProps.seo;
		if (!seo) return;
		document.title = seo.title;
		const canonical = document.head.querySelector("link[rel=\"canonical\"][inertia]");
		if (canonical) canonical.href = seo.url;
		updateMeta("meta[name=\"description\"][inertia]", seo.description);
		updateMeta("meta[property=\"og:title\"][inertia]", seo.title);
		updateMeta("meta[property=\"og:description\"][inertia]", seo.description);
		updateMeta("meta[property=\"og:image\"][inertia]", seo.image);
		updateMeta("meta[property=\"og:url\"][inertia]", seo.url);
		updateMeta("meta[property=\"og:type\"][inertia]", seo.type);
		updateMeta("meta[name=\"twitter:title\"][inertia]", seo.title);
		updateMeta("meta[name=\"twitter:description\"][inertia]", seo.description);
		updateMeta("meta[name=\"twitter:image\"][inertia]", seo.image);
		const robots = document.head.querySelector("meta[name=\"robots\"][inertia]");
		if (seo.noindex && !robots) {
			const tag = document.createElement("meta");
			tag.name = "robots";
			tag.content = "noindex,nofollow";
			tag.setAttribute("inertia", "");
			document.head.appendChild(tag);
		} else if (!seo.noindex && robots) robots.remove();
	}, [pageProps.seo]);
	return null;
}
// resources/js/Components/BottomNavbar.tsx
var NAV_ITEMS = [
	{
		key: "home",
		label: "Beranda",
		href: "/",
		icon: Home,
		isActive: (url, activeNav) => activeNav === "home" || url === "/"
	},
	{
		key: "booking",
		label: "Booking Online",
		href: "/layanan#booking-service-form",
		icon: CalendarCheck,
		isActive: (url, activeNav) => activeNav === "services" || url.startsWith("/layanan")
	},
	{
		key: "store",
		label: "Toko Online",
		href: "/toko",
		icon: Store,
		isActive: (url, activeNav) => activeNav === "store" || url.startsWith("/toko") || url.startsWith("/produk") || url.startsWith("/unit") || url.startsWith("/bandingkan")
	},
	{
		key: "contact",
		label: "Kontak",
		href: "/kontak",
		icon: Phone,
		isActive: (url, activeNav) => activeNav === "contact" || url.startsWith("/kontak")
	}
];
function BottomNavbar({ activeNav = "" }) {
	const { url } = usePage();
	const currentPath = url.split("?")[0].split("#")[0] || "/";
	return /* @__PURE__ */ jsx("nav", {
		"aria-label": "Navigasi bawah",
		className: "fixed inset-x-0 bottom-0 z-40 border-t border-[#E3E8EE] bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_10px_rgba(25,34,42,0.06)] backdrop-blur-md lg:hidden",
		children: /* @__PURE__ */ jsx("div", {
			className: "mx-auto grid max-w-[1200px] grid-cols-4",
			children: NAV_ITEMS.map((item) => {
				const active = item.isActive(currentPath, activeNav);
				const Icon = item.icon;
				return /* @__PURE__ */ jsxs(Link, {
					href: item.href,
					"aria-current": active ? "page" : void 0,
					className: `relative flex flex-col items-center justify-center gap-1 px-1 py-2.5 text-center transition-colors ${active ? "font-semibold text-[#006DEA]" : "font-medium text-[#797F85] hover:text-[#006DEA]"}`,
					children: [
						active && /* @__PURE__ */ jsx("span", {
							"aria-hidden": "true",
							className: "absolute top-0 h-0.5 w-8 rounded-full bg-[#006DEA]"
						}),
						/* @__PURE__ */ jsx("span", {
							className: `flex h-7 w-11 items-center justify-center rounded-full transition-colors ${active ? "bg-[#E6F4FF]" : ""}`,
							children: /* @__PURE__ */ jsx(Icon, {
								className: "h-[18px] w-[18px]",
								strokeWidth: active ? 2.25 : 1.9
							})
						}),
						/* @__PURE__ */ jsx("span", {
							className: "truncate text-[11px] leading-tight",
							children: item.label
						})
					]
				}, item.key);
			})
		})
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
	const { auth, store, cartCount } = usePage().props;
	const [mobileOpen, setMobileOpen] = useState(false);
	const [mobileSearchOpen, setMobileSearchOpen] = useState(false);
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
	const authActions = auth.user ? /* @__PURE__ */ jsx(Link, {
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
	});
	return /* @__PURE__ */ jsxs("header", {
		className: "sticky top-0 z-40 w-full bg-white shadow-[0_1px_4px_rgba(25,34,42,0.06)]",
		children: [variant === "store" ? /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-3 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("div", {
					className: "flex items-center justify-between gap-3 sm:hidden",
					children: [/* @__PURE__ */ jsxs(Link, {
						href: "/",
						className: "flex shrink-0 items-center gap-2.5",
						children: [brandLogoMark, /* @__PURE__ */ jsx("span", {
							className: "text-[16px] font-bold text-[#19222A]",
							children: store.name
						})]
					}), /* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-2",
						children: [
							/* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => setMobileSearchOpen((prev) => !prev),
								className: "flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A]",
								"aria-label": "Cari produk",
								children: /* @__PURE__ */ jsx(Search, { className: "h-4 w-4" })
							}),
							/* @__PURE__ */ jsxs(Link, {
								href: "/keranjang",
								className: "relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A]",
								"aria-label": "Keranjang Belanja",
								children: [/* @__PURE__ */ jsx(ShoppingBag, { className: "h-4 w-4" }), cartCount > 0 && /* @__PURE__ */ jsx("span", {
									className: "absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white",
									children: cartCount
								})]
							}),
							/* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => setMobileOpen((prev) => !prev),
								className: "flex h-9 w-9 items-center justify-center rounded-lg border border-[#E3E8EE] text-[#19222A]",
								"aria-label": "Toggle menu",
								children: mobileOpen ? /* @__PURE__ */ jsx(X, { className: "h-5 w-5" }) : /* @__PURE__ */ jsx(Menu, { className: "h-5 w-5" })
							})
						]
					})]
				}),
				mobileSearchOpen && /* @__PURE__ */ jsxs("form", {
					onSubmit: handleSearchSubmit,
					className: "mt-3 flex items-center rounded-full border border-[#C8CBCD] bg-[#F7F8F9] pl-4 pr-1.5 sm:hidden",
					children: [/* @__PURE__ */ jsx("input", {
						type: "search",
						value: searchQuery,
						onChange: (e) => setSearchQuery(e.target.value),
						placeholder: "Cari laptop, SSD, RAM...",
						className: "w-full bg-transparent py-2 text-xs text-[#19222A] outline-none placeholder:text-[#797F85]"
					}), /* @__PURE__ */ jsx("button", {
						type: "submit",
						"aria-label": "Cari produk",
						className: "flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-white",
						children: /* @__PURE__ */ jsx(Search, { className: "h-3.5 w-3.5" })
					})]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "hidden items-center gap-3 sm:flex md:gap-5",
					children: [
						/* @__PURE__ */ jsxs(Link, {
							href: "/",
							className: "flex shrink-0 items-center gap-2.5",
							children: [brandLogoMark, /* @__PURE__ */ jsxs("span", {
								className: "flex flex-col",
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
							}), authActions]
						})
					]
				})
			]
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
					children: [
						/* @__PURE__ */ jsxs(Link, {
							href: "/keranjang",
							className: "relative flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] text-[#19222A] hover:border-[#006DEA] hover:text-[#006DEA]",
							"aria-label": "Keranjang",
							children: [/* @__PURE__ */ jsx(ShoppingBag, { className: "h-4 w-4" }), cartCount > 0 && /* @__PURE__ */ jsx("span", {
								className: "absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#D33534] px-1 text-[10px] font-bold text-white",
								children: cartCount
							})]
						}),
						authActions,
						/* @__PURE__ */ jsx("button", {
							type: "button",
							onClick: () => setMobileOpen((prev) => !prev),
							className: "flex h-9 w-9 items-center justify-center rounded-lg border border-[#E3E8EE] lg:hidden",
							"aria-label": "Toggle menu",
							children: mobileOpen ? /* @__PURE__ */ jsx(X, { className: "h-5 w-5" }) : /* @__PURE__ */ jsx(Menu, { className: "h-5 w-5" })
						})
					]
				})
			]
		}), mobileOpen && /* @__PURE__ */ jsx("div", {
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
		})]
	});
}
// resources/js/Components/WhatsAppIcon.tsx
function WhatsAppIcon({ className = "h-4 w-4" }) {
	return /* @__PURE__ */ jsx("svg", {
		viewBox: "0 0 24 24",
		fill: "currentColor",
		"aria-hidden": "true",
		className,
		children: /* @__PURE__ */ jsx("path", { d: "M12.031 2C6.506 2 2 6.506 2 12.031c0 1.771.463 3.498 1.341 5.021L2 22l5.069-1.329a9.985 9.985 0 0 0 4.962 1.318h.004c5.524 0 10.03-4.506 10.03-10.031C22.065 6.506 17.556 2 12.031 2Zm5.839 14.253c-.246.693-1.429 1.325-1.976 1.409-.506.077-1.147.109-1.85-.115-.426-.136-.973-.318-1.674-.621-2.946-1.273-4.87-4.241-5.017-4.437-.147-.196-1.199-1.594-1.199-3.041 0-1.447.759-2.159 1.028-2.453.269-.294.587-.368.783-.368.196 0 .392.002.563.01.181.009.423-.069.662.505.245.588.833 2.035.906 2.182.074.147.123.319.025.515-.098.196-.147.319-.294.49-.147.171-.309.383-.441.515-.147.147-.3.306-.129.6.171.294.761 1.255 1.634 2.034 1.123 1.002 2.07 1.312 2.364 1.459.294.147.466.122.637-.074.172-.196.735-.858.931-1.152.196-.294.392-.245.661-.147.27.098 1.716.809 2.01.956.294.147.49.22.563.343.074.122.074.711-.172 1.404Z" })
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
	const hasBottomNav = variant !== "checkout";
	return /* @__PURE__ */ jsxs("div", {
		className: `flex min-h-screen flex-col bg-[#F7F8F9] text-[#19222A] ${hasBottomNav ? "pb-16 lg:pb-0" : ""}`,
		children: [
			/* @__PURE__ */ jsx(SiteHeader, {
				variant,
				activeNav
			}),
			showToast && /* @__PURE__ */ jsx("div", {
				role: "alert",
				"aria-live": "polite",
				className: `fixed right-4 z-50 w-[calc(100%-2rem)] max-w-md sm:right-6 ${hasBottomNav ? "bottom-20 lg:bottom-6" : "bottom-5 sm:bottom-6"}`,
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
			compareIds.length > 0 && hasBottomNav && /* @__PURE__ */ jsxs(Link, {
				href: "/bandingkan",
				className: "fixed right-5 bottom-36 z-40 inline-flex items-center gap-2 rounded-full bg-[#0A1E5C] px-4 py-2.5 text-xs font-semibold text-white shadow-lg hover:bg-[#0050BD] lg:bottom-20",
				children: [
					/* @__PURE__ */ jsx(GitCompareArrows, { className: "h-4 w-4" }),
					"Bandingkan (",
					compareIds.length,
					"/4)"
				]
			}),
			hasBottomNav && /* @__PURE__ */ jsxs("a", {
				href: buildWhatsappUrl(store.whatsapp, "Halo Andixi Laptop, saya ingin tanya stok laptop atau booking service."),
				target: "_blank",
				rel: "noopener noreferrer",
				className: "fixed right-5 bottom-20 z-40 inline-flex items-center gap-2 rounded-full bg-[#1C832A] px-4 py-3 text-xs font-bold text-white shadow-lg transition-transform hover:scale-105 lg:bottom-5",
				children: [/* @__PURE__ */ jsx(WhatsAppIcon, { className: "h-4 w-4" }), /* @__PURE__ */ jsx("span", {
					className: "hidden sm:inline",
					children: "Chat WhatsApp"
				})]
			}),
			hasBottomNav && /* @__PURE__ */ jsx(BottomNavbar, { activeNav }),
			!cookieAccepted && /* @__PURE__ */ jsxs("div", {
				className: `fixed right-4 left-4 z-50 mx-auto flex max-w-xl flex-col items-center justify-between gap-3 rounded-2xl border border-[#E3E8EE] bg-white p-4 shadow-xl sm:flex-row ${hasBottomNav ? "bottom-20 lg:bottom-4" : "bottom-4"}`,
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
export { formatRupiah as a, discountPercent as i, WhatsAppIcon as n, productThumbnail as o, buildWhatsappUrl as r, SeoHead as s, SiteLayout as t };
