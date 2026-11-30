import { useForm } from "@inertiajs/react";
import { CheckCircle2, ShieldCheck, XCircle } from "lucide-react";
import { o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Warranty/Check.tsx
function WarrantyCheck({ prefillSerial, result, searched }) {
	const form = useForm({
		serial_number: prefillSerial || "",
		verification: ""
	});
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/cek-garansi");
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Cek Garansi Produk",
			description: "Verifikasi status masa berlaku garansi resmi atau garansi toko berdasarkan nomor seri perangkat Andixi Laptop."
		}), /* @__PURE__ */ jsx("div", {
			className: "mx-auto max-w-[680px] px-4 py-12 sm:px-6",
			children: /* @__PURE__ */ jsxs("div", {
				className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
				children: [
					/* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-3",
						children: [/* @__PURE__ */ jsx("span", {
							className: "flex h-11 w-11 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]",
							children: /* @__PURE__ */ jsx(ShieldCheck, { className: "h-6 w-6" })
						}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h1", {
							className: "text-xl font-bold text-[#19222A]",
							children: "Cek Status Garansi"
						}), /* @__PURE__ */ jsx("p", {
							className: "text-xs text-[#797F85]",
							children: "Demi privasi sesuai UU PDP, hanya informasi model & masa garansi yang ditampilkan."
						})] })]
					}),
					/* @__PURE__ */ jsxs("form", {
						onSubmit: handleSubmit,
						className: "mt-6 space-y-4",
						children: [
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Nomor Seri (SN)"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.serial_number,
								onChange: (e) => form.setData("serial_number", e.target.value),
								placeholder: "Masukkan nomor seri laptop",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs uppercase"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Nomor Pesanan atau 4 Digit Terakhir Nomor HP Pembeli"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.verification,
								onChange: (e) => form.setData("verification", e.target.value),
								placeholder: "Mis. ANDX-2026... atau 5558",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsx("button", {
								type: "submit",
								disabled: form.processing,
								className: "w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white",
								children: form.processing ? "Memeriksa..." : "Cek Masa Garansi"
							})
						]
					}),
					searched && result && !result.found && /* @__PURE__ */ jsxs("div", {
						className: "mt-6 flex items-center gap-2 rounded-xl bg-[#FFE6E6] p-4 text-xs font-semibold text-[#D33534]",
						children: [/* @__PURE__ */ jsx(XCircle, { className: "h-4 w-4 shrink-0" }), "Data garansi tidak ditemukan atau verifikasi tidak cocok."]
					}),
					result?.found && /* @__PURE__ */ jsxs("div", {
						className: "mt-6 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] p-5 text-xs",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "flex items-center justify-between",
							children: [/* @__PURE__ */ jsx("span", {
								className: "font-bold text-[#19222A]",
								children: result.product_name
							}), /* @__PURE__ */ jsxs("span", {
								className: `inline-flex items-center gap-1 rounded-full px-3 py-1 font-bold ${result.status === "active" ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
								children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-3.5 w-3.5" }), result.status_label]
							})]
						}), /* @__PURE__ */ jsxs("div", {
							className: "mt-3 space-y-1 text-[#797F85]",
							children: [
								/* @__PURE__ */ jsxs("div", { children: ["Nomor Seri: ", result.serial_number] }),
								/* @__PURE__ */ jsxs("div", { children: ["Jenis Garansi: ", result.warranty_type] }),
								/* @__PURE__ */ jsxs("div", { children: [
									"Masa Berlaku: ",
									result.starts_at,
									" s.d. ",
									result.ends_at
								] })
							]
						})]
					})
				]
			})
		})]
	});
}
export { WarrantyCheck as default };
