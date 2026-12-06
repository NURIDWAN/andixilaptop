import { Link, useForm } from "@inertiajs/react";
import { PackageSearch } from "lucide-react";
import { a as formatRupiah, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Orders/Track.tsx
function TrackOrder({ order, searched }) {
	const form = useForm({
		order_number: "",
		contact: ""
	});
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/lacak-pesanan");
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Lacak Pesanan",
			description: "Lacak status pesanan dan nomor resi Andixi Laptop tanpa perlu login.",
			noindex: true
		}), /* @__PURE__ */ jsx("div", {
			className: "mx-auto max-w-[700px] px-4 py-12 sm:px-6",
			children: /* @__PURE__ */ jsxs("div", {
				className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
				children: [
					/* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-3",
						children: [/* @__PURE__ */ jsx("span", {
							className: "flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]",
							children: /* @__PURE__ */ jsx(PackageSearch, { className: "h-5 w-5" })
						}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h1", {
							className: "text-xl font-bold text-[#19222A]",
							children: "Lacak Pesanan Tanpa Login"
						}), /* @__PURE__ */ jsx("p", {
							className: "text-xs text-[#797F85]",
							children: "Masukkan nomor pesanan beserta email atau nomor WhatsApp yang digunakan saat checkout."
						})] })]
					}),
					/* @__PURE__ */ jsxs("form", {
						onSubmit: handleSubmit,
						className: "mt-6 space-y-4",
						children: [
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold",
								children: "Nomor Pesanan"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.order_number,
								onChange: (e) => form.setData("order_number", e.target.value),
								placeholder: "ANDX-20261129-XXXXXX",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs uppercase"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold",
								children: "Email atau Nomor HP/WhatsApp"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.contact,
								onChange: (e) => form.setData("contact", e.target.value),
								placeholder: "email@contoh.com atau 0812...",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsx("button", {
								type: "submit",
								disabled: form.processing,
								className: "w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white",
								children: form.processing ? "Mencari..." : "Lacak Pesanan"
							})
						]
					}),
					searched && !order && /* @__PURE__ */ jsx("div", {
						className: "mt-5 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]",
						children: "Pesanan tidak ditemukan atau email/HP tidak cocok."
					}),
					order && /* @__PURE__ */ jsxs("div", {
						className: "mt-6 rounded-2xl bg-[#E6F4FF] p-5 text-xs",
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "flex items-center justify-between",
								children: [/* @__PURE__ */ jsx("strong", {
									className: "text-sm text-[#19222A]",
									children: order.order_number
								}), /* @__PURE__ */ jsx("span", {
									className: "rounded-full bg-[#006DEA] px-3 py-1 font-bold text-white",
									children: order.status_label
								})]
							}),
							/* @__PURE__ */ jsxs("p", {
								className: "mt-2 text-[#797F85]",
								children: [
									"Total: ",
									/* @__PURE__ */ jsx("strong", { children: formatRupiah(order.grand_total) }),
									" · Dibuat:",
									" ",
									order.created_at
								]
							}),
							order.shipment?.tracking_number && /* @__PURE__ */ jsxs("p", {
								className: "mt-1 text-[#19222A]",
								children: [
									"Resi: ",
									/* @__PURE__ */ jsx("strong", {
										className: "uppercase",
										children: order.shipment.courier
									}),
									" ",
									order.shipment.tracking_number,
									" (",
									order.shipment.tracking_status || "Aktif",
									")"
								]
							}),
							/* @__PURE__ */ jsx(Link, {
								href: `/pesanan/${order.order_number}`,
								className: "mt-4 inline-block rounded-full bg-[#006DEA] px-5 py-2 font-bold text-white",
								children: "Buka Detail Lengkap & Invoice →"
							})
						]
					})
				]
			})
		})]
	});
}
export { TrackOrder as default };
