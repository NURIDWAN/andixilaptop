import { Link, router, usePage } from "@inertiajs/react";
import { GitCompareArrows, Star } from "lucide-react";
import { a as formatRupiah, i as discountPercent, o as productThumbnail } from "./SiteLayout-Cw9Ofqqu.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
// resources/js/Components/ProductCard.tsx
function ProductCard({ product, index = 0 }) {
	const { compareIds } = usePage().props;
	const isCompared = compareIds.includes(product.id);
	const pct = discountPercent(product.base_price, product.compare_at_price);
	const thumb = productThumbnail(product.images, product.id + index);
	const toggleCompare = () => {
		router.post("/bandingkan/toggle", { product_id: product.id }, { preserveScroll: true });
	};
	return /* @__PURE__ */ jsxs("div", {
		className: "group flex flex-col overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition-all hover:-translate-y-0.5 hover:shadow-md",
		children: [/* @__PURE__ */ jsxs(Link, {
			href: `/produk/${product.slug}`,
			className: "relative block aspect-[4/3] overflow-hidden bg-[#F7F8F9]",
			children: [
				/* @__PURE__ */ jsx("img", {
					src: thumb,
					alt: product.name,
					loading: "lazy",
					className: "h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
				}),
				pct !== null && /* @__PURE__ */ jsx("span", {
					className: "absolute top-2.5 left-2.5 rounded-md bg-[#D33534] px-2 py-0.5 text-[10px] font-bold text-white",
					children: "Promo"
				}),
				product.condition === "used" && /* @__PURE__ */ jsx("span", {
					className: "absolute top-2.5 right-2.5 rounded-md bg-[#0A1E5C]/90 px-2 py-0.5 text-[10px] font-semibold text-white",
					children: "Bekas QC"
				}),
				product.total_stock <= 0 && /* @__PURE__ */ jsx("span", {
					className: "absolute inset-x-0 bottom-0 bg-[#19222A]/80 py-1 text-center text-[11px] font-semibold text-white",
					children: "Stok Habis"
				})
			]
		}), /* @__PURE__ */ jsxs("div", {
			className: "flex flex-1 flex-col p-3.5",
			children: [
				/* @__PURE__ */ jsx(Link, {
					href: `/produk/${product.slug}`,
					className: "line-clamp-2 text-[13px] leading-snug font-semibold text-[#19222A] hover:text-[#006DEA]",
					children: product.name
				}),
				product.spec?.processor_model && /* @__PURE__ */ jsxs("p", {
					className: "mt-1 truncate text-[11px] text-[#797F85]",
					children: [
						product.spec.processor_model,
						product.spec.ram_gb ? ` · ${product.spec.ram_gb}GB` : "",
						product.spec.storage_gb ? ` / ${product.spec.storage_gb}GB` : ""
					]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "mt-2.5",
					children: [/* @__PURE__ */ jsx("div", {
						className: "text-[15px] font-bold text-[#19222A]",
						children: formatRupiah(product.base_price)
					}), pct !== null && product.compare_at_price && /* @__PURE__ */ jsxs("div", {
						className: "mt-0.5 flex items-center gap-1.5 text-[11px]",
						children: [/* @__PURE__ */ jsxs("span", {
							className: "rounded bg-[#FFE6E6] px-1.5 py-0.5 font-bold text-[#D33534]",
							children: [pct, "%"]
						}), /* @__PURE__ */ jsx("span", {
							className: "text-[#797F85] line-through",
							children: formatRupiah(product.compare_at_price)
						})]
					})]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "mt-auto flex items-center justify-between pt-3 text-[11px]",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-1 text-[#797F85]",
						children: [product.rating_avg ? /* @__PURE__ */ jsxs(Fragment, { children: [
							/* @__PURE__ */ jsx(Star, { className: "h-3 w-3 fill-[#FDB813] text-[#FDB813]" }),
							/* @__PURE__ */ jsx("span", {
								className: "font-semibold text-[#19222A]",
								children: product.rating_avg
							}),
							/* @__PURE__ */ jsx("span", { children: "·" })
						] }) : null, /* @__PURE__ */ jsxs("span", { children: ["Terjual ", product.sales_count] })]
					}), product.is_laptop && /* @__PURE__ */ jsxs("button", {
						type: "button",
						onClick: toggleCompare,
						title: "Bandingkan",
						className: `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold transition-colors ${isCompared ? "bg-[#006DEA] text-white" : "bg-[#F7F8F9] text-[#797F85] hover:bg-[#E6F4FF] hover:text-[#006DEA]"}`,
						children: [/* @__PURE__ */ jsx(GitCompareArrows, { className: "h-3 w-3" }), isCompared ? "Dibandingkan" : "Bandingkan"]
					})]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "mt-1.5 text-[11px] font-semibold text-[#1C832A]",
					children: [
						product.brand?.name ?? "Andixi Official",
						" · ",
						product.warranty_duration_months,
						" Bln Garansi"
					]
				})
			]
		})]
	});
}
export { ProductCard as t };
