import { Link, router } from "@inertiajs/react";
import { BatteryCharging, CheckCircle2, ShieldCheck } from "lucide-react";
import { a as productThumbnail, i as formatRupiah, o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Catalog/UnitShow.tsx
function UnitShow({ unit, product, similarUnits }) {
	const isAvailable = unit.status === "available" && unit.qc_passed;
	const photos = unit.photos.length > 0 ? unit.photos : [productThumbnail(product.images, unit.id)];
	const handleBuy = (buyNow = false) => {
		router.post("/keranjang/items", {
			product_id: product.id,
			product_unit_id: unit.id,
			quantity: 1,
			buy_now: buyNow
		});
	};
	const jsonLd = {
		"@context": "https://schema.org",
		"@type": "Product",
		name: `${product.name} (${unit.unit_code})`,
		sku: unit.unit_code,
		image: photos,
		offers: {
			"@type": "Offer",
			priceCurrency: "IDR",
			price: unit.selling_price,
			availability: isAvailable ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
			itemCondition: "https://schema.org/UsedCondition"
		}
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		activeNav: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: `${product.name} — Unit ${unit.unit_code} (${unit.grade_label})`,
			description: `Laptop bekas ${product.name} unit ${unit.unit_code}, ${unit.grade_label}, baterai ${unit.battery_health_percent ?? "-"}%, lulus QC.`,
			jsonLd
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [/* @__PURE__ */ jsxs("div", {
				className: "grid grid-cols-1 gap-8 rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8 lg:grid-cols-12",
				children: [/* @__PURE__ */ jsx("div", {
					className: "lg:col-span-5",
					children: /* @__PURE__ */ jsx("img", {
						src: photos[0],
						alt: `${product.name} ${unit.unit_code}`,
						className: "aspect-[4/3] w-full rounded-2xl object-cover"
					})
				}), /* @__PURE__ */ jsxs("div", {
					className: "lg:col-span-7",
					children: [
						/* @__PURE__ */ jsxs("div", {
							className: "flex flex-wrap items-center gap-2",
							children: [/* @__PURE__ */ jsxs("span", {
								className: "rounded-full bg-[#0A1E5C] px-3 py-1 text-[11px] font-bold text-white",
								children: ["Bekas · ", unit.grade_label]
							}), /* @__PURE__ */ jsx("span", {
								className: `rounded-full px-3 py-1 text-[11px] font-bold ${isAvailable ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
								children: unit.status_label
							})]
						}),
						/* @__PURE__ */ jsxs("h1", {
							className: "mt-3 text-2xl font-bold text-[#19222A]",
							children: [
								product.name,
								" — ",
								unit.unit_code
							]
						}),
						/* @__PURE__ */ jsx("div", {
							className: "mt-2 text-3xl font-bold text-[#006DEA]",
							children: formatRupiah(unit.selling_price)
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-[#F7F8F9] p-4 text-xs sm:grid-cols-3",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-2",
									children: [/* @__PURE__ */ jsx(BatteryCharging, { className: "h-4 w-4 text-[#006DEA]" }), /* @__PURE__ */ jsxs("span", { children: [
										"Baterai: ",
										unit.battery_health_percent ?? "-",
										"%"
									] })]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-2",
									children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4 text-[#1C832A]" }), /* @__PURE__ */ jsxs("span", { children: [
										"Garansi Toko ",
										unit.warranty_duration_months,
										" Bln"
									] })]
								}),
								/* @__PURE__ */ jsxs("div", { children: ["Cycle: ", unit.battery_cycle_count ?? "-"] })
							]
						}),
						unit.minus_notes && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 rounded-xl border border-[#E3E8EE] p-4 text-xs",
							children: [/* @__PURE__ */ jsx("strong", {
								className: "text-[#19222A]",
								children: "Catatan Kondisi / Minus:"
							}), /* @__PURE__ */ jsx("p", {
								className: "mt-1 text-[#797F85]",
								children: unit.minus_notes
							})]
						}),
						unit.accessories_included.length > 0 && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 text-xs",
							children: [
								/* @__PURE__ */ jsx("strong", { children: "Kelengkapan:" }),
								" ",
								unit.accessories_included.join(", ")
							]
						}),
						unit.latest_qc && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 rounded-xl bg-[#E6F4FF] p-4 text-xs",
							children: [/* @__PURE__ */ jsx("div", {
								className: "font-bold text-[#006DEA]",
								children: "Hasil QC Unit"
							}), /* @__PURE__ */ jsx("div", {
								className: "mt-2 grid grid-cols-2 gap-1.5 sm:grid-cols-4",
								children: Object.entries(unit.latest_qc.checklist).map(([k, ok]) => /* @__PURE__ */ jsxs("span", {
									className: "inline-flex items-center gap-1",
									children: [/* @__PURE__ */ jsx(CheckCircle2, { className: `h-3.5 w-3.5 ${ok ? "text-[#1C832A]" : "text-[#D33534]"}` }), k]
								}, k))
							})]
						}),
						isAvailable ? /* @__PURE__ */ jsxs("div", {
							className: "mt-6 flex gap-3",
							children: [/* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => handleBuy(false),
								className: "flex-1 rounded-full border border-[#006DEA] py-3 text-xs font-bold text-[#006DEA]",
								children: "+ Keranjang"
							}), /* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => handleBuy(true),
								className: "flex-1 rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white",
								children: "Beli Unit Ini"
							})]
						}) : /* @__PURE__ */ jsxs("div", {
							className: "mt-6 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]",
							children: [
								"Unit ini berstatus ",
								unit.status_label,
								". Silakan pilih unit serupa yang masih tersedia di bawah."
							]
						})
					]
				})]
			}), similarUnits.length > 0 && /* @__PURE__ */ jsxs("section", {
				className: "mt-10",
				children: [/* @__PURE__ */ jsx("h2", {
					className: "text-lg font-bold text-[#19222A]",
					children: "Unit Bekas Tersedia Lainnya"
				}), /* @__PURE__ */ jsx("div", {
					className: "mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
					children: similarUnits.map((su) => /* @__PURE__ */ jsxs(Link, {
						href: `/unit/${su.slug}`,
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-4 hover:shadow-md",
						children: [
							/* @__PURE__ */ jsx("div", {
								className: "text-xs font-bold text-[#006DEA]",
								children: su.grade_label
							}),
							/* @__PURE__ */ jsx("div", {
								className: "mt-1 text-sm font-bold text-[#19222A]",
								children: su.product_name
							}),
							/* @__PURE__ */ jsx("div", {
								className: "mt-1 text-xs text-[#797F85]",
								children: su.unit_code
							}),
							/* @__PURE__ */ jsx("div", {
								className: "mt-3 text-sm font-bold",
								children: formatRupiah(su.selling_price)
							})
						]
					}, su.id))
				})]
			})]
		})]
	});
}
export { UnitShow as default };
