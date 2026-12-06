import { useForm } from "@inertiajs/react";
import { CheckCircle2, ShieldCheck, XCircle } from "lucide-react";
import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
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
								children: "ID Garansi"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.serial_number,
								onChange: (e) => form.setData("serial_number", e.target.value),
								placeholder: "Masukkan ID garansi (mis. WRN-...)",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs uppercase"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Nomor Pesanan, Kode Booking Servis, atau 4 Digit Terakhir Nomor HP"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.verification,
								onChange: (e) => form.setData("verification", e.target.value),
								placeholder: "Mis. ANDX-2026..., SRV-2026..., atau 5558",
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
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "flex items-center justify-between",
								children: [/* @__PURE__ */ jsx("span", {
									className: "font-bold text-[#19222A]",
									children: result.product_name
								}), /* @__PURE__ */ jsxs("span", {
									className: `inline-flex items-center gap-1 rounded-full px-3 py-1 font-bold ${result.status === "active" ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
									children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-3.5 w-3.5" }), result.status_label]
								})]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-3 space-y-1 text-[#797F85]",
								children: [
									result.warranty_code && /* @__PURE__ */ jsxs("div", { children: ["ID Garansi: ", result.warranty_code] }),
									result.source_label && /* @__PURE__ */ jsxs("div", { children: ["Sumber: ", result.source_label] }),
									/* @__PURE__ */ jsxs("div", { children: ["Jenis Garansi: ", result.warranty_type] }),
									result.generated_at && /* @__PURE__ */ jsxs("div", { children: ["Garansi Dibuat: ", result.generated_at] }),
									/* @__PURE__ */ jsxs("div", { children: [
										"Masa Berlaku: ",
										result.starts_at,
										" s.d. ",
										result.ends_at
									] }),
									/* @__PURE__ */ jsxs("div", { children: [
										"Pemakaian Garansi:",
										" ",
										result.claims_count && result.claims_count > 0 ? /* @__PURE__ */ jsxs("span", {
											className: "font-semibold text-[#19222A]",
											children: [
												"Pernah dipakai (",
												result.claims_count,
												"x)",
												result.last_used_at && /* @__PURE__ */ jsxs(Fragment, { children: [" · Terakhir: ", result.last_used_at] })
											]
										}) : /* @__PURE__ */ jsx("span", { children: "Belum pernah dipakai" })
									] })
								]
							}),
							result.claims && result.claims.length > 0 && /* @__PURE__ */ jsxs("div", {
								className: "mt-4 border-t border-[#E3E8EE] pt-3",
								children: [/* @__PURE__ */ jsx("div", {
									className: "mb-2 font-semibold text-[#19222A]",
									children: "Riwayat Pemakaian Garansi"
								}), /* @__PURE__ */ jsx("div", {
									className: "space-y-2",
									children: result.claims.map((claim) => /* @__PURE__ */ jsxs("div", {
										className: "flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white px-3 py-2 text-[11px]",
										children: [/* @__PURE__ */ jsxs("div", {
											className: "text-[#797F85]",
											children: [
												/* @__PURE__ */ jsx("span", {
													className: "font-semibold text-[#19222A]",
													children: claim.claim_number
												}),
												/* @__PURE__ */ jsxs("div", { children: ["Dipakai: ", claim.used_at] }),
												claim.resolved_at && /* @__PURE__ */ jsxs("div", { children: ["Selesai: ", claim.resolved_at] })
											]
										}), /* @__PURE__ */ jsx("span", {
											className: "rounded-full bg-[#E6F4FF] px-2.5 py-0.5 font-bold text-[#006DEA]",
											children: claim.status_label
										})]
									}, claim.claim_number))
								})]
							})
						]
					})
				]
			})
		})]
	});
}
export { WarrantyCheck as default };
