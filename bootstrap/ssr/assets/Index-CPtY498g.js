import { Link, router } from "@inertiajs/react";
import { Check, Copy, CreditCard, Filter, Flame, Play, ShieldCheck, Sparkles, Truck, Wrench } from "lucide-react";
import { useEffect, useState } from "react";
import { t as HeroBanner } from "./HeroBanner-C0aS1Xli.js";
import { t as ProductCard } from "./ProductCard-C1IugXS6.js";
import { a as productThumbnail, i as formatRupiah, o as SeoHead, r as discountPercent, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Catalog/Index.tsx
var TRUST_ICONS = {
	"shield-check": ShieldCheck,
	truck: Truck,
	"credit-card": CreditCard,
	wrench: Wrench
};
function CatalogIndex({ products, filters, categories, brands, activeVoucher, activeVouchers = [], flashSale, heroBanner, cms }) {
	const voucherList = activeVouchers.length > 0 ? activeVouchers : activeVoucher ? [activeVoucher] : [];
	const [selectedVoucherIdx, setSelectedVoucherIdx] = useState(0);
	const displayedVoucher = voucherList[selectedVoucherIdx] ?? voucherList[0] ?? null;
	const [copiedVoucher, setCopiedVoucher] = useState(false);
	const [showFilters, setShowFilters] = useState(false);
	const [countdown, setCountdown] = useState("03 : 20 : 15");
	useEffect(() => {
		if (!flashSale?.ends_at) return;
		const target = new Date(flashSale.ends_at).getTime();
		const timer = setInterval(() => {
			const diff = Math.max(0, target - Date.now());
			const hrs = String(Math.floor(diff / 36e5)).padStart(2, "0");
			const mins = String(Math.floor(diff % 36e5 / 6e4)).padStart(2, "0");
			const secs = String(Math.floor(diff % 6e4 / 1e3)).padStart(2, "0");
			setCountdown(`${hrs} : ${mins} : ${secs}`);
		}, 1e3);
		return () => clearInterval(timer);
	}, [flashSale?.ends_at]);
	const applyFilter = (patch) => {
		const next = {};
		const merged = {
			...filters,
			...patch
		};
		Object.entries(merged).forEach(([k, v]) => {
			if (v !== void 0 && v !== "") next[k] = v;
		});
		router.get("/toko", next, {
			preserveState: true,
			preserveScroll: true
		});
	};
	const copyVoucher = () => {
		if (!displayedVoucher) return;
		navigator.clipboard?.writeText(displayedVoucher.code);
		setCopiedVoucher(true);
		setTimeout(() => setCopiedVoucher(false), 1800);
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		activeNav: "store",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: "Toko Online Laptop Baru, Grade A+ & Upgrade",
				description: "Belanja laptop baru resmi dan laptop bekas Grade A+ lolos QC, filter prosesor, RAM, SSD, GPU, dan garansi jelas."
			}),
			/* @__PURE__ */ jsxs(HeroBanner, {
				imageSrc: heroBanner?.image_url || "/images/template/tpl-11-f24fc02a08.png",
				imageAlt: heroBanner?.title || "Andixi Store Laptop",
				children: [
					activeVoucher ? /* @__PURE__ */ jsxs("span", {
						className: "inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur",
						children: [
							/* @__PURE__ */ jsx(Sparkles, { className: "h-3.5 w-3.5" }),
							activeVoucher.name,
							" · KODE: ",
							activeVoucher.code
						]
					}) : heroBanner?.badge && /* @__PURE__ */ jsxs("span", {
						className: "inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur",
						children: [/* @__PURE__ */ jsx(Sparkles, { className: "h-3.5 w-3.5" }), heroBanner.badge]
					}),
					/* @__PURE__ */ jsx("h1", {
						className: "mt-3 text-3xl font-bold text-white sm:text-[42px] sm:leading-[46px]",
						children: heroBanner?.title || "Laptop Baru Resmi, Grade A+ & Upgrade Original."
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-3 text-sm text-[#E6F4FF]",
						children: heroBanner?.subtitle || "Lolos QC ketat oleh teknisi berpengalaman. Bisa ambil di workshop, atau kirim aman berasuransi ke seluruh Indonesia."
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-5 flex flex-wrap items-center gap-3",
						children: [/* @__PURE__ */ jsx("a", {
							href: heroBanner?.cta_url || "#katalog-produk",
							className: "rounded-full bg-[#0A1E5C] px-6 py-2.5 text-xs font-bold text-white hover:bg-[#001440]",
							children: heroBanner?.cta_label || "Belanja Sekarang"
						}), /* @__PURE__ */ jsxs(Link, {
							href: heroBanner?.secondary_cta_url || "/layanan",
							className: "inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2.5 text-xs font-semibold text-white hover:bg-white/25",
							children: [
								/* @__PURE__ */ jsx(Play, { className: "h-3.5 w-3.5 fill-current" }),
								heroBanner?.secondary_cta_label || "Cek QC & Layanan Upgrade",
								" →"
							]
						})]
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-5 inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-[11px] font-semibold text-[#19222A] shadow-sm",
						children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4 text-[#1C832A]" }), heroBanner?.trust_text || "Lolos QC Ketat · Kirim Berasuransi · Pembayaran QRIS, VA & Cicilan"]
					})
				]
			}),
			cms.trust_badges.length > 0 && /* @__PURE__ */ jsx("section", {
				className: "border-b border-[#E3E8EE] bg-white",
				children: /* @__PURE__ */ jsx("div", {
					className: "mx-auto grid max-w-[1200px] grid-cols-2 gap-4 px-4 py-4 text-xs font-semibold text-[#19222A] sm:grid-cols-4 sm:px-6",
					children: cms.trust_badges.map((badge) => {
						const Icon = TRUST_ICONS[badge.icon] ?? ShieldCheck;
						return /* @__PURE__ */ jsxs("div", {
							className: "flex items-center gap-2",
							children: [/* @__PURE__ */ jsx(Icon, { className: "h-4 w-4 text-[#006DEA]" }), /* @__PURE__ */ jsx("span", { children: badge.label })]
						}, badge.label);
					})
				})
			}),
			/* @__PURE__ */ jsxs("div", {
				className: "mx-auto max-w-[1200px] space-y-8 px-4 py-8 sm:px-6",
				children: [
					/* @__PURE__ */ jsxs("div", {
						className: "flex gap-2.5 overflow-x-auto pb-1",
						children: [/* @__PURE__ */ jsx("button", {
							type: "button",
							onClick: () => applyFilter({ category: void 0 }),
							className: `shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition ${!filters.category ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#19222A] hover:border-[#006DEA]"}`,
							children: "Semua Kategori"
						}), categories.map((cat) => /* @__PURE__ */ jsx("button", {
							type: "button",
							onClick: () => applyFilter({ category: cat.slug }),
							className: `shrink-0 rounded-full px-4 py-2 text-xs font-semibold transition ${filters.category === cat.slug ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#19222A] hover:border-[#006DEA]"}`,
							children: cat.name
						}, cat.id))]
					}),
					displayedVoucher && /* @__PURE__ */ jsxs("div", {
						className: "grid grid-cols-1 gap-4 rounded-3xl bg-[#E1F1FF] p-5 lg:grid-cols-12",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "flex flex-col justify-between rounded-2xl border border-[#B3DCFF]/60 bg-white p-5 lg:col-span-4",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "space-y-3",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center justify-between gap-2",
										children: [/* @__PURE__ */ jsxs("span", {
											className: "inline-flex items-center gap-1.5 rounded-full bg-[#E6F4FF] px-3 py-1 text-[10px] font-bold tracking-wider text-[#006DEA] uppercase",
											children: [/* @__PURE__ */ jsx(Sparkles, { className: "h-3 w-3" }), " Kode Promo Aktif"]
										}), voucherList.length > 1 && /* @__PURE__ */ jsxs("span", {
											className: "text-[11px] font-semibold text-[#797F85]",
											children: [
												selectedVoucherIdx + 1,
												"/",
												voucherList.length,
												" Kupon"
											]
										})]
									}),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
										className: "text-xl font-bold text-[#19222A]",
										children: displayedVoucher.discount_type === "percentage" ? `Diskon ${displayedVoucher.discount_value}%` : `Potongan ${formatRupiah(displayedVoucher.discount_value)}`
									}), /* @__PURE__ */ jsx("p", {
										className: "mt-0.5 text-xs font-medium text-[#46515B]",
										children: displayedVoucher.name
									})] }),
									/* @__PURE__ */ jsxs("div", {
										className: "space-y-1.5 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-[11px] text-[#46515B]",
										children: [
											/* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between gap-2",
												children: [/* @__PURE__ */ jsx("span", {
													className: "text-[#797F85]",
													children: "Min. Belanja"
												}), /* @__PURE__ */ jsx("span", {
													className: "font-semibold text-[#19222A]",
													children: displayedVoucher.min_order_amount && displayedVoucher.min_order_amount > 0 ? formatRupiah(displayedVoucher.min_order_amount) : "Tanpa minimum"
												})]
											}),
											displayedVoucher.discount_type === "percentage" && displayedVoucher.max_discount_amount && /* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between gap-2",
												children: [/* @__PURE__ */ jsx("span", {
													className: "text-[#797F85]",
													children: "Maks. Diskon"
												}), /* @__PURE__ */ jsx("span", {
													className: "font-semibold text-[#19222A]",
													children: formatRupiah(displayedVoucher.max_discount_amount)
												})]
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between gap-2",
												children: [/* @__PURE__ */ jsx("span", {
													className: "text-[#797F85]",
													children: "Berlaku Hingga"
												}), /* @__PURE__ */ jsx("span", {
													className: "font-semibold text-[#19222A]",
													children: displayedVoucher.ends_at_formatted || "Selama periode promo"
												})]
											}),
											displayedVoucher.remaining_quota !== null && displayedVoucher.remaining_quota !== void 0 && /* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between gap-2",
												children: [/* @__PURE__ */ jsx("span", {
													className: "text-[#797F85]",
													children: "Sisa Kuota"
												}), /* @__PURE__ */ jsxs("span", {
													className: "font-semibold text-[#1C832A]",
													children: [displayedVoucher.remaining_quota, "x pakai"]
												})]
											})
										]
									}),
									voucherList.length > 1 && /* @__PURE__ */ jsx("div", {
										className: "flex flex-wrap gap-1.5 pt-1",
										children: voucherList.map((v, idx) => /* @__PURE__ */ jsx("button", {
											type: "button",
											onClick: () => {
												setSelectedVoucherIdx(idx);
												setCopiedVoucher(false);
											},
											className: `rounded-full px-2.5 py-1 text-[10px] font-bold uppercase transition ${idx === selectedVoucherIdx ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] hover:border-[#006DEA]"}`,
											children: v.code
										}, v.code))
									})
								]
							}), /* @__PURE__ */ jsxs("div", {
								className: "mt-4 space-y-2",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex items-center justify-between rounded-xl border border-dashed border-[#006DEA] bg-[#F0F7FF] px-3 py-2.5",
									children: [/* @__PURE__ */ jsx("span", {
										className: "font-mono text-xs font-bold tracking-wider text-[#006DEA] uppercase",
										children: displayedVoucher.code
									}), /* @__PURE__ */ jsx("button", {
										type: "button",
										onClick: copyVoucher,
										className: "inline-flex items-center gap-1 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white transition hover:bg-[#0050BD]",
										children: copiedVoucher ? /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx(Check, { className: "h-3 w-3" }), " Disalin"] }) : /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx(Copy, { className: "h-3 w-3" }), " Salin"] })
									})]
								}), /* @__PURE__ */ jsx("p", {
									className: "text-center text-[10px] text-[#797F85]",
									children: "Masukkan kode di halaman Keranjang sebelum checkout."
								})]
							})]
						}), /* @__PURE__ */ jsx("div", {
							className: "grid grid-cols-1 gap-3 sm:grid-cols-3 lg:col-span-8",
							children: products.data.slice(0, 3).map((product, idx) => /* @__PURE__ */ jsx(ProductCard, {
								product,
								index: idx
							}, `promo-${product.id}`))
						})]
					}),
					flashSale && flashSale.products.length > 0 && /* @__PURE__ */ jsxs("div", {
						className: "rounded-3xl bg-[#0050BD] p-6 text-white",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "flex flex-wrap items-center justify-between gap-3",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "flex items-center gap-3",
								children: [
									/* @__PURE__ */ jsx(Flame, { className: "h-5 w-5 text-[#FDB813]" }),
									/* @__PURE__ */ jsx("h2", {
										className: "text-lg font-bold",
										children: flashSale.name
									}),
									/* @__PURE__ */ jsx("span", {
										className: "rounded-md bg-[#D33534] px-2.5 py-1 text-xs font-bold",
										children: countdown
									})
								]
							}), /* @__PURE__ */ jsx("span", {
								className: "text-xs text-[#E6F4FF]",
								children: "Stok terbatas sesuai ketersediaan"
							})]
						}), /* @__PURE__ */ jsx("div", {
							className: "mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4",
							children: flashSale.products.slice(0, 4).map((p, idx) => {
								const pct = discountPercent(p.base_price, p.compare_at_price);
								return /* @__PURE__ */ jsxs(Link, {
									href: `/produk/${p.slug}`,
									className: "rounded-2xl bg-white p-3 text-[#19222A] transition hover:-translate-y-0.5",
									children: [
										/* @__PURE__ */ jsxs("div", {
											className: "relative aspect-[4/3] overflow-hidden rounded-xl bg-[#F7F8F9]",
											children: [/* @__PURE__ */ jsx("img", {
												src: productThumbnail(p.images, p.id + idx),
												alt: p.name,
												className: "h-full w-full object-cover"
											}), pct !== null && /* @__PURE__ */ jsxs("span", {
												className: "absolute top-2 left-2 rounded bg-[#D33534] px-1.5 py-0.5 text-[10px] font-bold text-white",
												children: [pct, "%"]
											})]
										}),
										/* @__PURE__ */ jsx("div", {
											className: "mt-2 line-clamp-1 text-xs font-bold",
											children: p.name
										}),
										/* @__PURE__ */ jsx("div", {
											className: "mt-1 text-sm font-bold text-[#006DEA]",
											children: formatRupiah(p.base_price)
										})
									]
								}, p.id);
							})
						})]
					}),
					/* @__PURE__ */ jsxs("div", {
						id: "katalog-produk",
						className: "grid grid-cols-1 gap-6 lg:grid-cols-12",
						children: [/* @__PURE__ */ jsxs("aside", {
							className: "lg:col-span-3",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "flex items-center justify-between lg:hidden",
								children: [/* @__PURE__ */ jsxs("button", {
									type: "button",
									onClick: () => setShowFilters((p) => !p),
									className: "inline-flex items-center gap-2 rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-xs font-bold",
									children: [/* @__PURE__ */ jsx(Filter, { className: "h-4 w-4 text-[#006DEA]" }), "Filter Spesifikasi"]
								}), /* @__PURE__ */ jsxs("span", {
									className: "text-xs text-[#797F85]",
									children: [products.total, " produk"]
								})]
							}), /* @__PURE__ */ jsxs("div", {
								className: `mt-3 space-y-4 rounded-2xl border border-[#E3E8EE] bg-white p-5 lg:mt-0 lg:block ${showFilters ? "block" : "hidden"}`,
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center justify-between",
										children: [/* @__PURE__ */ jsx("h2", {
											className: "text-sm font-bold text-[#19222A]",
											children: "Filter Spesifikasi"
										}), /* @__PURE__ */ jsx(Link, {
											href: "/toko",
											className: "text-xs font-semibold text-[#006DEA]",
											children: "Reset"
										})]
									}),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Kondisi"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.condition || "",
										onChange: (e) => applyFilter({ condition: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [
											/* @__PURE__ */ jsx("option", {
												value: "",
												children: "Semua Kondisi"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "new",
												children: "Baru Resmi"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "used",
												children: "Bekas Berkualitas (QC)"
											})
										]
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Merek"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.brand || "",
										onChange: (e) => applyFilter({ brand: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [/* @__PURE__ */ jsx("option", {
											value: "",
											children: "Semua Merek"
										}), brands.map((b) => /* @__PURE__ */ jsx("option", {
											value: b.slug,
											children: b.name
										}, b.id))]
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Prosesor"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.processor_brand || "",
										onChange: (e) => applyFilter({ processor_brand: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [
											/* @__PURE__ */ jsx("option", {
												value: "",
												children: "Semua Prosesor"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "Intel",
												children: "Intel"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "AMD",
												children: "AMD Ryzen"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "Apple",
												children: "Apple Silicon"
											})
										]
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Minimal RAM"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.ram_gb || "",
										onChange: (e) => applyFilter({ ram_gb: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [
											/* @__PURE__ */ jsx("option", {
												value: "",
												children: "Semua RAM"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "8",
												children: "8 GB+"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "16",
												children: "16 GB+"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "32",
												children: "32 GB+"
											})
										]
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Minimal Storage"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.storage_gb || "",
										onChange: (e) => applyFilter({ storage_gb: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [
											/* @__PURE__ */ jsx("option", {
												value: "",
												children: "Semua Kapasitas"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "256",
												children: "256 GB+"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "512",
												children: "512 GB+"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "1000",
												children: "1 TB+"
											})
										]
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Grade Unit Bekas"
									}), /* @__PURE__ */ jsxs("select", {
										value: filters.grade || "",
										onChange: (e) => applyFilter({ grade: e.target.value || void 0 }),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs",
										children: [
											/* @__PURE__ */ jsx("option", {
												value: "",
												children: "Semua Grade"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "a",
												children: "Grade A (Mulus)"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "b",
												children: "Grade B (Baik)"
											}),
											/* @__PURE__ */ jsx("option", {
												value: "c",
												children: "Grade C (Fungsional)"
											})
										]
									})] }),
									/* @__PURE__ */ jsxs("label", {
										className: "flex items-center gap-2 text-xs font-medium text-[#19222A]",
										children: [/* @__PURE__ */ jsx("input", {
											type: "checkbox",
											checked: Boolean(filters.in_stock),
											onChange: (e) => applyFilter({ in_stock: e.target.checked ? "1" : void 0 })
										}), "Hanya tampilkan stok tersedia"]
									})
								]
							})]
						}), /* @__PURE__ */ jsxs("div", {
							className: "lg:col-span-9",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E3E8EE] bg-white px-4 py-3",
									children: [/* @__PURE__ */ jsxs("span", {
										className: "text-xs text-[#797F85]",
										children: [
											"Menampilkan ",
											/* @__PURE__ */ jsx("strong", {
												className: "text-[#19222A]",
												children: products.total
											}),
											" produk"
										]
									}), /* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-2",
										children: [/* @__PURE__ */ jsx("span", {
											className: "text-xs text-[#797F85]",
											children: "Urutkan:"
										}), /* @__PURE__ */ jsxs("select", {
											value: filters.sort || "latest",
											onChange: (e) => applyFilter({ sort: e.target.value }),
											className: "rounded-lg border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-1.5 text-xs font-semibold",
											children: [
												/* @__PURE__ */ jsx("option", {
													value: "latest",
													children: "Terbaru"
												}),
												/* @__PURE__ */ jsx("option", {
													value: "bestselling",
													children: "Terlaris"
												}),
												/* @__PURE__ */ jsx("option", {
													value: "price_asc",
													children: "Termurah"
												}),
												/* @__PURE__ */ jsx("option", {
													value: "price_desc",
													children: "Termahal"
												})
											]
										})]
									})]
								}),
								products.data.length === 0 ? /* @__PURE__ */ jsxs("div", {
									className: "rounded-2xl border border-[#E3E8EE] bg-white p-10 text-center",
									children: [/* @__PURE__ */ jsx("p", {
										className: "text-sm font-bold text-[#19222A]",
										children: "Tidak ada produk yang cocok dengan filter Anda."
									}), /* @__PURE__ */ jsx(Link, {
										href: "/toko",
										className: "mt-4 inline-block rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white",
										children: "Tampilkan Semua Produk"
									})]
								}) : /* @__PURE__ */ jsx("div", {
									className: "grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3",
									children: products.data.map((product, idx) => /* @__PURE__ */ jsx(ProductCard, {
										product,
										index: idx
									}, product.id))
								}),
								products.last_page > 1 && /* @__PURE__ */ jsx("div", {
									className: "mt-6 flex flex-wrap justify-center gap-2",
									children: products.links.map((link, idx) => link.url ? /* @__PURE__ */ jsx(Link, {
										href: link.url,
										className: `rounded-lg px-3 py-1.5 text-xs font-semibold ${link.active ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#19222A]"}`,
										dangerouslySetInnerHTML: { __html: link.label }
									}, idx) : null)
								})
							]
						})]
					})
				]
			})
		]
	});
}
export { CatalogIndex as default };
