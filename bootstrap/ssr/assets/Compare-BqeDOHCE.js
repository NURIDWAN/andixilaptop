import { Link, router } from "@inertiajs/react";
import { Trash2 } from "lucide-react";
import { a as productThumbnail, i as formatRupiah, o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Catalog/Compare.tsx
function Compare({ products }) {
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Bandingkan Spesifikasi Laptop",
			description: "Perbandingan spesifikasi hingga 4 laptop secara berdampingan dengan sorotan perbedaan.",
			noindex: true
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [/* @__PURE__ */ jsxs("div", {
				className: "flex flex-wrap items-center justify-between gap-3",
				children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("h1", {
					className: "text-2xl font-bold text-[#19222A]",
					children: [
						"Bandingkan Produk (",
						products.length,
						"/4)"
					]
				}), /* @__PURE__ */ jsx("p", {
					className: "mt-1 text-xs text-[#797F85]",
					children: "Baris yang disorot biru menandakan adanya perbedaan spesifikasi antar laptop."
				})] }), /* @__PURE__ */ jsx(Link, {
					href: "/toko",
					className: "rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white",
					children: "+ Tambah Produk dari Toko"
				})]
			}), products.length === 0 ? /* @__PURE__ */ jsxs("div", {
				className: "mt-6 rounded-2xl border border-[#E3E8EE] bg-white p-10 text-center text-sm text-[#797F85]",
				children: [
					"Belum ada laptop yang dipilih untuk dibandingkan. Tekan tombol",
					" ",
					/* @__PURE__ */ jsx("strong", { children: "Bandingkan" }),
					" pada kartu produk di Toko Online."
				]
			}) : /* @__PURE__ */ jsx("div", {
				className: "mt-6 overflow-x-auto rounded-2xl border border-[#E3E8EE] bg-white",
				children: /* @__PURE__ */ jsxs("table", {
					className: "w-full min-w-[680px] text-left text-xs",
					children: [/* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", {
						className: "border-b border-[#E3E8EE]",
						children: [/* @__PURE__ */ jsx("th", {
							className: "w-44 p-4 font-bold text-[#797F85]",
							children: "Spesifikasi"
						}), products.map((p, idx) => /* @__PURE__ */ jsxs("th", {
							className: "p-4 align-top",
							children: [
								/* @__PURE__ */ jsx("img", {
									src: productThumbnail(p.images, p.id + idx),
									alt: p.name,
									className: "h-28 w-full rounded-xl object-cover"
								}),
								/* @__PURE__ */ jsx(Link, {
									href: `/produk/${p.slug}`,
									className: "mt-2 block text-sm font-bold text-[#19222A] hover:text-[#006DEA]",
									children: p.name
								}),
								/* @__PURE__ */ jsxs("button", {
									type: "button",
									onClick: () => router.post("/bandingkan/toggle", { product_id: p.id }),
									className: "mt-2 inline-flex items-center gap-1 text-[11px] font-semibold text-[#D33534]",
									children: [/* @__PURE__ */ jsx(Trash2, { className: "h-3 w-3" }), " Hapus"]
								})
							]
						}, p.id))]
					}) }), /* @__PURE__ */ jsx("tbody", {
						className: "divide-y divide-[#E3E8EE]",
						children: [
							{
								label: "Harga",
								getValue: (p) => formatRupiah(p.base_price)
							},
							{
								label: "Kondisi",
								getValue: (p) => p.condition_label
							},
							{
								label: "Merek",
								getValue: (p) => p.brand?.name ?? "-"
							},
							{
								label: "Prosesor",
								getValue: (p) => p.spec?.processor_model ?? "-"
							},
							{
								label: "RAM",
								getValue: (p) => p.spec?.ram_gb ? `${p.spec.ram_gb} GB ${p.spec.ram_type ?? ""}`.trim() : "-"
							},
							{
								label: "Penyimpanan",
								getValue: (p) => p.spec?.storage_gb ? `${p.spec.storage_gb} GB ${p.spec.storage_type ?? ""}`.trim() : "-"
							},
							{
								label: "Layar",
								getValue: (p) => p.spec?.screen_size_inch ? `${p.spec.screen_size_inch}" ${p.spec.screen_resolution ?? ""}`.trim() : "-"
							},
							{
								label: "GPU",
								getValue: (p) => p.spec?.gpu_model ?? "-"
							},
							{
								label: "Baterai",
								getValue: (p) => p.spec?.battery_wh ?? "-"
							},
							{
								label: "Sistem Operasi",
								getValue: (p) => p.spec?.os ?? "-"
							},
							{
								label: "Garansi",
								getValue: (p) => `${p.warranty_type_label} (${p.warranty_duration_months} Bln)`
							}
						].map((row) => {
							const values = products.map((p) => row.getValue(p));
							const hasDiff = new Set(values).size > 1;
							return /* @__PURE__ */ jsxs("tr", {
								className: hasDiff ? "bg-[#E6F4FF]/40" : "",
								children: [/* @__PURE__ */ jsxs("td", {
									className: "p-4 font-bold text-[#19222A]",
									children: [row.label, hasDiff && /* @__PURE__ */ jsx("span", {
										className: "ml-2 rounded bg-[#006DEA] px-1.5 py-0.5 text-[9px] text-white",
										children: "Beda"
									})]
								}), values.map((v, idx) => /* @__PURE__ */ jsx("td", {
									className: "p-4 text-[#19222A]",
									children: v
								}, idx))]
							}, row.label);
						})
					})]
				})
			})]
		})]
	});
}
export { Compare as default };
