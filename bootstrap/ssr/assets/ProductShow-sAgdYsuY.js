import { Link, router, usePage } from "@inertiajs/react";
import { CheckCircle2, GitCompareArrows, Heart, Minus, Plus, ShieldCheck, Star, Truck } from "lucide-react";
import { useState } from "react";
import { t as ProductCard } from "./ProductCard-Cn8Txp9j.js";
import { a as formatRupiah, i as discountPercent, n as WhatsAppIcon, o as productThumbnail, r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Catalog/ProductShow.tsx
function ProductShow({ product, relatedProducts, reviews, isWishlisted }) {
	const { store, auth } = usePage().props;
	const isPerUnit = product.stock_mode === "per_unit";
	const [selectedVariantId, setSelectedVariantId] = useState(product.variants[0]?.id ?? null);
	const [selectedUnitId, setSelectedUnitId] = useState(product.units[0]?.id ?? null);
	const [quantity, setQuantity] = useState(1);
	const [activeImage, setActiveImage] = useState(0);
	const [activeTab, setActiveTab] = useState("specs");
	const selectedVariant = product.variants.find((v) => v.id === selectedVariantId) ?? null;
	const selectedUnit = product.units.find((u) => u.id === selectedUnitId) ?? null;
	const activePrice = isPerUnit ? selectedUnit?.selling_price ?? product.base_price : selectedVariant?.price ?? product.base_price;
	const activeComparePrice = isPerUnit ? product.compare_at_price : selectedVariant?.compare_at_price ?? product.compare_at_price;
	const activeStock = isPerUnit ? product.units.length : selectedVariant?.stock_qty ?? product.total_stock;
	const gallery = product.images.length > 0 ? product.images : [
		productThumbnail([], product.id),
		"/images/template/tpl-03-9af718b2c5.png",
		"/images/template/tpl-04-e2f63cd601.png"
	];
	const pct = discountPercent(activePrice, activeComparePrice);
	const handleAddToCart = (buyNow = false) => {
		router.post("/keranjang/items", {
			product_id: product.id,
			product_variant_id: isPerUnit ? null : selectedVariant?.id,
			product_unit_id: isPerUnit ? selectedUnit?.id : null,
			quantity: isPerUnit ? 1 : quantity,
			buy_now: buyNow
		});
	};
	const jsonLd = [{
		"@context": "https://schema.org",
		"@type": "Product",
		name: product.name,
		sku: selectedVariant?.sku ?? selectedUnit?.unit_code ?? product.sku,
		image: gallery,
		description: product.short_description || product.name,
		brand: product.brand ? {
			"@type": "Brand",
			name: product.brand.name
		} : void 0,
		offers: {
			"@type": "Offer",
			priceCurrency: "IDR",
			price: activePrice,
			availability: activeStock > 0 ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
			itemCondition: product.condition === "used" ? "https://schema.org/UsedCondition" : "https://schema.org/NewCondition"
		},
		...product.rating_avg && reviews.length > 0 ? { aggregateRating: {
			"@type": "AggregateRating",
			ratingValue: product.rating_avg,
			reviewCount: reviews.length
		} } : {}
	}, {
		"@context": "https://schema.org",
		"@type": "BreadcrumbList",
		itemListElement: [
			{
				"@type": "ListItem",
				position: 1,
				name: "Home",
				item: "/"
			},
			{
				"@type": "ListItem",
				position: 2,
				name: "Toko Online",
				item: "/toko"
			},
			{
				"@type": "ListItem",
				position: 3,
				name: product.name
			}
		]
	}];
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		activeNav: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: product.seo_title || `${product.name} — Harga & Spesifikasi`,
			description: product.seo_description || product.short_description || product.name,
			jsonLd
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-6 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("nav", {
					className: "mb-5 flex flex-wrap items-center gap-2 text-xs text-[#797F85]",
					children: [
						/* @__PURE__ */ jsx(Link, {
							href: "/",
							className: "hover:text-[#006DEA]",
							children: "Home"
						}),
						/* @__PURE__ */ jsx("span", { children: "›" }),
						/* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "hover:text-[#006DEA]",
							children: "Toko Online"
						}),
						product.category && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx("span", { children: "›" }), /* @__PURE__ */ jsx(Link, {
							href: `/toko?category=${product.category.slug}`,
							className: "hover:text-[#006DEA]",
							children: product.category.name
						})] }),
						/* @__PURE__ */ jsx("span", { children: "›" }),
						/* @__PURE__ */ jsx("span", {
							className: "font-semibold text-[#19222A]",
							children: product.name
						})
					]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-8 rounded-3xl border border-[#E3E8EE] bg-white p-5 sm:p-8 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "lg:col-span-5",
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "relative aspect-[4/3] overflow-hidden rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9]",
								children: [
									/* @__PURE__ */ jsx("img", {
										src: gallery[activeImage] || gallery[0],
										alt: product.name,
										className: "h-full w-full object-cover"
									}),
									pct !== null && /* @__PURE__ */ jsxs("span", {
										className: "absolute top-3 left-3 rounded-full bg-[#D33534] px-3 py-1 text-[11px] font-bold text-white",
										children: [
											"HEMAT ",
											pct,
											"%"
										]
									}),
									/* @__PURE__ */ jsxs("span", {
										className: "absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-semibold text-[#1C832A] shadow",
										children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-3.5 w-3.5" }), product.condition === "used" ? `Lolos QC · ${selectedUnit?.grade_label ?? "Grade Pilihan"}` : "Produk Baru Original"]
									})
								]
							}),
							/* @__PURE__ */ jsx("div", {
								className: "mt-3 grid grid-cols-4 gap-2",
								children: gallery.slice(0, 4).map((img, idx) => /* @__PURE__ */ jsx("button", {
									type: "button",
									onClick: () => setActiveImage(idx),
									className: `aspect-[4/3] overflow-hidden rounded-xl border-2 ${activeImage === idx ? "border-[#006DEA]" : "border-transparent"}`,
									children: /* @__PURE__ */ jsx("img", {
										src: img,
										alt: `${product.name} ${idx + 1}`,
										className: "h-full w-full object-cover"
									})
								}, idx))
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 grid grid-cols-3 gap-2 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-center text-[11px]",
								children: [
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
										className: "text-[#797F85]",
										children: isPerUnit ? "Battery Health" : "Kondisi"
									}), /* @__PURE__ */ jsx("div", {
										className: "mt-0.5 font-bold text-[#19222A]",
										children: isPerUnit && selectedUnit?.battery_health_percent ? `${selectedUnit.battery_health_percent}%` : product.condition_label
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
										className: "text-[#797F85]",
										children: "Stok Tersedia"
									}), /* @__PURE__ */ jsx("div", {
										className: "mt-0.5 font-bold text-[#19222A]",
										children: activeStock > 0 ? `${activeStock} Unit` : "Habis"
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
										className: "text-[#797F85]",
										children: "Garansi"
									}), /* @__PURE__ */ jsxs("div", {
										className: "mt-0.5 font-bold text-[#19222A]",
										children: [
											selectedUnit?.warranty_duration_months ?? product.warranty_duration_months,
											" ",
											"Bulan"
										]
									})] })
								]
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "lg:col-span-7",
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "flex flex-wrap items-center gap-2",
								children: [/* @__PURE__ */ jsx("span", {
									className: "rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]",
									children: product.brand?.name ?? "Andixi Official"
								}), /* @__PURE__ */ jsx("span", {
									className: `rounded-full px-3 py-1 text-[11px] font-bold ${activeStock > 0 ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
									children: activeStock > 0 ? `Stok Ready (${activeStock} Unit)` : "Stok Habis"
								})]
							}),
							/* @__PURE__ */ jsx("h1", {
								className: "mt-3 text-2xl font-bold text-[#19222A] sm:text-3xl",
								children: product.name
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-2 flex flex-wrap items-center gap-3 text-xs text-[#797F85]",
								children: [
									product.rating_avg && /* @__PURE__ */ jsxs("span", {
										className: "inline-flex items-center gap-1 font-semibold text-[#19222A]",
										children: [
											/* @__PURE__ */ jsx(Star, { className: "h-3.5 w-3.5 fill-[#FDB813] text-[#FDB813]" }),
											product.rating_avg,
											" (",
											reviews.length,
											" ulasan)"
										]
									}),
									/* @__PURE__ */ jsxs("span", { children: [
										"Terjual ",
										product.sales_count,
										"+ unit"
									] }),
									/* @__PURE__ */ jsxs("span", { children: ["SKU: ", selectedVariant?.sku ?? selectedUnit?.unit_code ?? product.sku] })
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-5 rounded-2xl bg-[#E6F4FF] p-5",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex flex-wrap items-center gap-3",
									children: [/* @__PURE__ */ jsx("span", {
										className: "text-3xl font-bold text-[#19222A]",
										children: formatRupiah(activePrice)
									}), pct !== null && activeComparePrice && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx("span", {
										className: "text-sm text-[#797F85] line-through",
										children: formatRupiah(activeComparePrice)
									}), /* @__PURE__ */ jsxs("span", {
										className: "rounded-md bg-[#D33534] px-2 py-0.5 text-xs font-bold text-white",
										children: [pct, "% OFF"]
									})] })]
								}), /* @__PURE__ */ jsxs("p", {
									className: "mt-1.5 text-xs font-medium text-[#006DEA]",
									children: [
										product.warranty_type_label,
										" · ",
										product.warranty_duration_months,
										" Bulan"
									]
								})]
							}),
							!isPerUnit && product.variants.length > 0 && /* @__PURE__ */ jsxs("div", {
								className: "mt-5",
								children: [/* @__PURE__ */ jsx("div", {
									className: "text-xs font-bold text-[#19222A]",
									children: "Pilih Varian Konfigurasi"
								}), /* @__PURE__ */ jsx("div", {
									className: "mt-2 flex flex-wrap gap-2",
									children: product.variants.map((v) => /* @__PURE__ */ jsxs("button", {
										type: "button",
										onClick: () => setSelectedVariantId(v.id),
										className: `rounded-full border px-4 py-2 text-xs font-semibold transition ${selectedVariantId === v.id ? "border-[#006DEA] bg-[#E6F4FF] text-[#006DEA]" : "border-[#E3E8EE] bg-white text-[#19222A]"}`,
										children: [
											v.name,
											" (",
											v.stock_qty,
											")"
										]
									}, v.id))
								})]
							}),
							isPerUnit && /* @__PURE__ */ jsxs("div", {
								className: "mt-5",
								children: [/* @__PURE__ */ jsx("div", {
									className: "text-xs font-bold text-[#19222A]",
									children: "Pilih Unit Tersedia (Stok per Nomor Seri)"
								}), product.units.length === 0 ? /* @__PURE__ */ jsx("p", {
									className: "mt-2 text-xs text-[#D33534]",
									children: "Semua unit bekas model ini sedang terjual. Lihat produk sejenis di bawah."
								}) : /* @__PURE__ */ jsx("div", {
									className: "mt-2 space-y-2",
									children: product.units.map((u) => /* @__PURE__ */ jsxs("div", {
										onClick: () => setSelectedUnitId(u.id),
										className: `flex cursor-pointer flex-wrap items-center justify-between gap-2 rounded-xl border p-3 text-xs transition ${selectedUnitId === u.id ? "border-[#006DEA] bg-[#E6F4FF]" : "border-[#E3E8EE] bg-white"}`,
										children: [/* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsxs("span", {
												className: "font-bold text-[#19222A]",
												children: [
													u.unit_code,
													" · ",
													u.grade_label
												]
											}),
											u.battery_health_percent && /* @__PURE__ */ jsxs("span", {
												className: "ml-2 text-[#797F85]",
												children: [
													"Baterai ",
													u.battery_health_percent,
													"%"
												]
											}),
											u.minus_notes && /* @__PURE__ */ jsxs("p", {
												className: "mt-0.5 text-[11px] text-[#797F85]",
												children: ["Catatan: ", u.minus_notes]
											})
										] }), /* @__PURE__ */ jsxs("div", {
											className: "flex items-center gap-3",
											children: [/* @__PURE__ */ jsx("span", {
												className: "font-bold text-[#006DEA]",
												children: formatRupiah(u.selling_price)
											}), /* @__PURE__ */ jsx(Link, {
												href: `/unit/${u.slug}`,
												className: "underline hover:text-[#006DEA]",
												children: "Detail Unit"
											})]
										})]
									}, u.id))
								})]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-6 flex flex-wrap items-center gap-3",
								children: [
									!isPerUnit && /* @__PURE__ */ jsxs("div", {
										className: "inline-flex items-center rounded-full border border-[#E3E8EE] px-2 py-1",
										children: [
											/* @__PURE__ */ jsx("button", {
												type: "button",
												onClick: () => setQuantity((q) => Math.max(1, q - 1)),
												className: "p-1.5 text-[#797F85] hover:text-[#19222A]",
												"aria-label": "Kurangi",
												children: /* @__PURE__ */ jsx(Minus, { className: "h-3.5 w-3.5" })
											}),
											/* @__PURE__ */ jsx("span", {
												className: "w-8 text-center text-xs font-bold",
												children: quantity
											}),
											/* @__PURE__ */ jsx("button", {
												type: "button",
												onClick: () => setQuantity((q) => Math.min(Math.max(1, activeStock), q + 1)),
												className: "p-1.5 text-[#797F85] hover:text-[#19222A]",
												"aria-label": "Tambah",
												children: /* @__PURE__ */ jsx(Plus, { className: "h-3.5 w-3.5" })
											})
										]
									}),
									/* @__PURE__ */ jsx("button", {
										type: "button",
										disabled: activeStock <= 0,
										onClick: () => handleAddToCart(false),
										className: "flex-1 rounded-full border border-[#006DEA] px-5 py-3 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF] disabled:opacity-40",
										children: "+ Keranjang"
									}),
									/* @__PURE__ */ jsx("button", {
										type: "button",
										disabled: activeStock <= 0,
										onClick: () => handleAddToCart(true),
										className: "flex-1 rounded-full bg-[#006DEA] px-5 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-40",
										children: "Beli Langsung"
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 flex flex-wrap items-center gap-3",
								children: [
									/* @__PURE__ */ jsxs("a", {
										href: buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya tertarik dengan produk "${product.name}" (${formatRupiah(activePrice)}). Apakah masih tersedia?`),
										target: "_blank",
										rel: "noopener noreferrer",
										className: "inline-flex items-center gap-1.5 rounded-full bg-[#E2EEDB] px-4 py-2 text-xs font-bold text-[#1C832A]",
										children: [/* @__PURE__ */ jsx(WhatsAppIcon, { className: "h-3.5 w-3.5" }), "Tanya via WhatsApp"]
									}),
									product.is_laptop && /* @__PURE__ */ jsxs("button", {
										type: "button",
										onClick: () => router.post("/bandingkan/toggle", { product_id: product.id }, { preserveScroll: true }),
										className: "inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-semibold text-[#19222A] hover:border-[#006DEA]",
										children: [/* @__PURE__ */ jsx(GitCompareArrows, { className: "h-3.5 w-3.5" }), "Bandingkan"]
									}),
									auth.user && /* @__PURE__ */ jsxs("button", {
										type: "button",
										onClick: () => router.post("/akun/wishlist/toggle", { product_id: product.id }, { preserveScroll: true }),
										className: "inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-semibold text-[#19222A]",
										children: [/* @__PURE__ */ jsx(Heart, { className: `h-3.5 w-3.5 ${isWishlisted ? "fill-[#D33534] text-[#D33534]" : ""}` }), isWishlisted ? "Tersimpan" : "Wishlist"]
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 flex items-center gap-2 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-4 py-3 text-xs text-[#797F85]",
								children: [/* @__PURE__ */ jsx(Truck, { className: "h-4 w-4 text-[#006DEA]" }), /* @__PURE__ */ jsx("span", { children: "Pengiriman aman berasuransi seluruh Indonesia · Tersedia opsi ambil di workshop tanpa ongkir." })]
							})
						]
					})]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "mt-8 rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
					children: [
						/* @__PURE__ */ jsx("div", {
							className: "flex flex-wrap gap-6 border-b border-[#E3E8EE] pb-3 text-sm font-semibold",
							children: [
								["specs", "Spesifikasi Lengkap"],
								["qc", "Hasil QC & Deskripsi"],
								["reviews", `Ulasan Pembeli (${reviews.length})`],
								["warranty", "Ketentuan Garansi"]
							].map(([key, label]) => /* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => setActiveTab(key),
								className: `pb-2 transition ${activeTab === key ? "border-b-2 border-[#006DEA] text-[#006DEA]" : "text-[#797F85] hover:text-[#19222A]"}`,
								children: label
							}, key))
						}),
						activeTab === "specs" && /* @__PURE__ */ jsxs("div", {
							className: "mt-5",
							children: [product.suitable_for && /* @__PURE__ */ jsxs("div", {
								className: "mb-4 rounded-xl bg-[#E6F4FF] p-4 text-xs text-[#19222A]",
								children: [
									/* @__PURE__ */ jsx("strong", {
										className: "text-[#006DEA]",
										children: "Cocok Untuk:"
									}),
									" ",
									product.suitable_for
								]
							}), /* @__PURE__ */ jsx("div", {
								className: "grid grid-cols-1 gap-x-8 gap-y-3 text-xs sm:grid-cols-2",
								children: [
									["Prosesor", product.spec?.processor_model],
									["RAM", product.spec?.ram_gb ? `${product.spec.ram_gb} GB ${product.spec.ram_type ?? ""}` : null],
									["Penyimpanan", product.spec?.storage_gb ? `${product.spec.storage_gb} GB ${product.spec.storage_type ?? ""}` : null],
									["Layar", product.spec?.screen_size_inch ? `${product.spec.screen_size_inch}" ${product.spec.screen_resolution ?? ""}` : null],
									["Grafis / GPU", product.spec?.gpu_model],
									["Baterai", product.spec?.battery_wh],
									["Sistem Operasi", product.spec?.os],
									["Bobot Unit", product.spec?.weight_grams ? `${product.spec.weight_grams} gram` : null]
								].filter(([, val]) => Boolean(val)).map(([label, val]) => /* @__PURE__ */ jsxs("div", {
									className: "flex items-center justify-between border-b border-[#E3E8EE] py-2.5",
									children: [/* @__PURE__ */ jsx("span", {
										className: "text-[#797F85]",
										children: label
									}), /* @__PURE__ */ jsx("span", {
										className: "font-bold text-[#19222A]",
										children: val
									})]
								}, label))
							})]
						}),
						activeTab === "qc" && /* @__PURE__ */ jsxs("div", {
							className: "mt-5 space-y-4",
							children: [selectedUnit?.latest_qc && /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl bg-[#F7F8F9] p-4",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "text-xs font-bold text-[#1C832A]",
									children: [
										"Hasil QC Unit ",
										selectedUnit.unit_code,
										" (Diperiksa",
										" ",
										selectedUnit.latest_qc.checked_at,
										")"
									]
								}), /* @__PURE__ */ jsx("div", {
									className: "mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4",
									children: Object.entries(selectedUnit.latest_qc.checklist).map(([k, ok]) => /* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-1.5",
										children: [/* @__PURE__ */ jsx(CheckCircle2, { className: `h-4 w-4 ${ok ? "text-[#1C832A]" : "text-[#D33534]"}` }), /* @__PURE__ */ jsx("span", {
											className: "capitalize",
											children: k.replace("_", " ")
										})]
									}, k))
								})]
							}), product.description && /* @__PURE__ */ jsx("div", {
								className: "article-prose",
								dangerouslySetInnerHTML: { __html: product.description }
							})]
						}),
						activeTab === "reviews" && /* @__PURE__ */ jsx("div", {
							className: "mt-5 space-y-3",
							children: reviews.length === 0 ? /* @__PURE__ */ jsx("p", {
								className: "text-xs text-[#797F85]",
								children: "Belum ada ulasan pembeli terverifikasi untuk produk ini."
							}) : reviews.map((r) => /* @__PURE__ */ jsxs("div", {
								className: "rounded-xl bg-[#F7F8F9] p-4 text-xs",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center justify-between",
										children: [/* @__PURE__ */ jsx("span", {
											className: "font-bold text-[#19222A]",
											children: r.author_name
										}), /* @__PURE__ */ jsx("span", {
											className: "text-[#797F85]",
											children: r.created_at
										})]
									}),
									/* @__PURE__ */ jsx("div", {
										className: "mt-1 flex items-center gap-0.5 text-[#FDB813]",
										children: Array.from({ length: r.rating }).map((_, idx) => /* @__PURE__ */ jsx(Star, { className: "h-3.5 w-3.5 fill-current" }, idx))
									}),
									r.title && /* @__PURE__ */ jsx("div", {
										className: "mt-2 font-bold",
										children: r.title
									}),
									/* @__PURE__ */ jsx("p", {
										className: "mt-1 text-[#797F85]",
										children: r.body
									})
								]
							}, r.id))
						}),
						activeTab === "warranty" && /* @__PURE__ */ jsxs("div", {
							className: "mt-5 flex items-start gap-3 rounded-2xl bg-[#E6F4FF] p-5 text-xs leading-relaxed text-[#19222A]",
							children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "mt-0.5 h-5 w-5 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
								className: "font-bold",
								children: [
									product.warranty_type_label,
									" — ",
									product.warranty_duration_months,
									" Bulan"
								]
							}), /* @__PURE__ */ jsxs("p", {
								className: "mt-1 text-[#797F85]",
								children: [
									"Setiap unit laptop dicatat nomor serinya saat pengiriman dan terhubung langsung ke halaman ",
									/* @__PURE__ */ jsx(Link, {
										href: "/cek-garansi",
										className: "text-[#006DEA] underline",
										children: "Cek Garansi"
									}),
									". Simpan video unboxing untuk mempermudah klaim."
								]
							})] })]
						})
					]
				}),
				relatedProducts.length > 0 && /* @__PURE__ */ jsxs("section", {
					className: "mt-10",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex items-center justify-between",
						children: [/* @__PURE__ */ jsx("h2", {
							className: "text-xl font-bold text-[#19222A]",
							children: "Produk Terkait"
						}), /* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "text-xs font-semibold text-[#006DEA]",
							children: "Lihat Semua →"
						})]
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
						children: relatedProducts.map((rp, idx) => /* @__PURE__ */ jsx(ProductCard, {
							product: rp,
							index: idx
						}, rp.id))
					})]
				})
			]
		})]
	});
}
export { ProductShow as default };
