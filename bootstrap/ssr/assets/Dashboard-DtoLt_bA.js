import { Link, router, useForm, usePage } from "@inertiajs/react";
import { LogOut, ShieldCheck, Trash2 } from "lucide-react";
import { useState } from "react";
import { t as ProductCard } from "./ProductCard-C1IugXS6.js";
import { i as formatRupiah, o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Account/Dashboard.tsx
function AccountDashboard({ orders, warranties, addresses, wishlistProducts }) {
	const { auth } = usePage().props;
	const [tab, setTab] = useState("orders");
	const [claimWarrantyId, setClaimWarrantyId] = useState(null);
	const claimForm = useForm({ issue_description: "" });
	const addressForm = useForm({
		label: "",
		recipient_name: auth.user?.name || "",
		phone: auth.user?.phone || "",
		province_name: "",
		city_name: "",
		district_name: "",
		postal_code: "",
		address_line: "",
		is_default: false
	});
	const submitClaim = (e, warrantyId) => {
		e.preventDefault();
		claimForm.post(`/akun/garansi/${warrantyId}/klaim`, { onSuccess: () => {
			claimForm.reset();
			setClaimWarrantyId(null);
		} });
	};
	const submitAddress = (e) => {
		e.preventDefault();
		addressForm.post("/akun/alamat", { onSuccess: () => addressForm.reset() });
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Akun Saya",
			noindex: true
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("div", {
					className: "flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-6",
					children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("h1", {
						className: "text-xl font-bold text-[#19222A]",
						children: ["Halo, ", auth.user?.name]
					}), /* @__PURE__ */ jsx("p", {
						className: "text-xs text-[#797F85]",
						children: auth.user?.email
					})] }), /* @__PURE__ */ jsxs("button", {
						type: "button",
						onClick: () => router.post("/keluar"),
						className: "inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-bold text-[#D33534]",
						children: [/* @__PURE__ */ jsx(LogOut, { className: "h-3.5 w-3.5" }), " Keluar"]
					})]
				}),
				/* @__PURE__ */ jsx("div", {
					className: "mt-6 flex flex-wrap gap-2",
					children: [
						["orders", `Riwayat Pesanan (${orders.length})`],
						["warranties", `Garansi Saya (${warranties.length})`],
						["addresses", `Buku Alamat (${addresses.length})`],
						["wishlist", `Wishlist (${wishlistProducts.length})`]
					].map(([key, label]) => /* @__PURE__ */ jsx("button", {
						type: "button",
						onClick: () => setTab(key),
						className: `rounded-full px-5 py-2 text-xs font-bold ${tab === key ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#797F85]"}`,
						children: label
					}, key))
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "mt-5",
					children: [
						tab === "orders" && /* @__PURE__ */ jsx("div", {
							className: "space-y-3",
							children: orders.length === 0 ? /* @__PURE__ */ jsx("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
								children: "Belum ada pesanan."
							}) : orders.map((o) => /* @__PURE__ */ jsxs("div", {
								className: "flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs",
								children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
									className: "text-sm font-bold text-[#19222A]",
									children: o.order_number
								}), /* @__PURE__ */ jsxs("div", {
									className: "mt-0.5 text-[#797F85]",
									children: [
										o.created_at,
										" · ",
										o.items_count,
										" item"
									]
								})] }), /* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-3",
									children: [
										/* @__PURE__ */ jsx("span", {
											className: "rounded-full bg-[#E6F4FF] px-3 py-1 font-bold text-[#006DEA]",
											children: o.status_label
										}),
										/* @__PURE__ */ jsx("strong", {
											className: "text-sm",
											children: formatRupiah(o.grand_total)
										}),
										/* @__PURE__ */ jsx(Link, {
											href: `/pesanan/${o.order_number}`,
											className: "rounded-full border border-[#006DEA] px-4 py-1.5 font-bold text-[#006DEA]",
											children: "Detail"
										})
									]
								})]
							}, o.order_number))
						}),
						tab === "warranties" && /* @__PURE__ */ jsx("div", {
							className: "space-y-4",
							children: warranties.length === 0 ? /* @__PURE__ */ jsx("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
								children: "Belum ada unit bergaransi terdaftar."
							}) : warranties.map((w) => /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex flex-wrap items-center justify-between gap-3",
									children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-2",
										children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4 text-[#006DEA]" }), /* @__PURE__ */ jsx("strong", {
											className: "text-sm text-[#19222A]",
											children: w.product_name
										})]
									}), /* @__PURE__ */ jsxs("div", {
										className: "mt-1 text-[#797F85]",
										children: [
											"SN: ",
											/* @__PURE__ */ jsx("strong", { children: w.serial_number }),
											" ·",
											" ",
											w.warranty_type_label,
											" · ",
											w.starts_at,
											" s.d. ",
											w.ends_at
										]
									})] }), /* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-2",
										children: [/* @__PURE__ */ jsx("span", {
											className: "rounded-full bg-[#E2EEDB] px-3 py-1 font-bold text-[#1C832A]",
											children: w.status_label
										}), w.is_active && /* @__PURE__ */ jsx("button", {
											type: "button",
											onClick: () => setClaimWarrantyId(claimWarrantyId === w.id ? null : w.id),
											className: "rounded-full bg-[#006DEA] px-4 py-1.5 font-bold text-white",
											children: "Ajukan Klaim"
										})]
									})]
								}), claimWarrantyId === w.id && /* @__PURE__ */ jsxs("form", {
									onSubmit: (e) => submitClaim(e, w.id),
									className: "mt-4 space-y-3 border-t border-[#E3E8EE] pt-4",
									children: [/* @__PURE__ */ jsx("textarea", {
										required: true,
										rows: 3,
										value: claimForm.data.issue_description,
										onChange: (e) => claimForm.setData("issue_description", e.target.value),
										placeholder: "Jelaskan kendala perangkat secara detail (minimal 15 karakter)...",
										className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-xs"
									}), /* @__PURE__ */ jsx("button", {
										type: "submit",
										disabled: claimForm.processing,
										className: "rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white",
										children: "Kirim Pengajuan Klaim"
									})]
								})]
							}, w.id))
						}),
						tab === "addresses" && /* @__PURE__ */ jsxs("div", {
							className: "grid grid-cols-1 gap-6 lg:grid-cols-12",
							children: [/* @__PURE__ */ jsx("div", {
								className: "space-y-3 lg:col-span-6",
								children: addresses.map((a) => /* @__PURE__ */ jsxs("div", {
									className: "flex items-start justify-between rounded-2xl border border-[#E3E8EE] bg-white p-4 text-xs",
									children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
										className: "font-bold text-[#19222A]",
										children: [
											a.label,
											" — ",
											a.recipient_name,
											" (",
											a.phone,
											")"
										]
									}), /* @__PURE__ */ jsxs("div", {
										className: "mt-1 text-[#797F85]",
										children: [
											a.address_line,
											", ",
											a.district_name,
											", ",
											a.city_name
										]
									})] }), /* @__PURE__ */ jsx("button", {
										type: "button",
										onClick: () => router.delete(`/akun/alamat/${a.id}`),
										className: "text-[#D33534]",
										"aria-label": "Hapus alamat",
										children: /* @__PURE__ */ jsx(Trash2, { className: "h-4 w-4" })
									})]
								}, a.id))
							}), /* @__PURE__ */ jsxs("form", {
								onSubmit: submitAddress,
								className: "space-y-3 rounded-2xl border border-[#E3E8EE] bg-white p-5 text-xs lg:col-span-6",
								children: [
									/* @__PURE__ */ jsx("h2", {
										className: "text-sm font-bold",
										children: "Tambah Alamat Baru"
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "grid grid-cols-2 gap-3",
										children: [
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Label (Rumah/Kantor)",
												value: addressForm.data.label,
												onChange: (e) => addressForm.setData("label", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Penerima",
												value: addressForm.data.recipient_name,
												onChange: (e) => addressForm.setData("recipient_name", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Telepon",
												value: addressForm.data.phone,
												onChange: (e) => addressForm.setData("phone", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Kode Pos",
												value: addressForm.data.postal_code,
												onChange: (e) => addressForm.setData("postal_code", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Provinsi",
												value: addressForm.data.province_name,
												onChange: (e) => addressForm.setData("province_name", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Kota / Kabupaten",
												value: addressForm.data.city_name,
												onChange: (e) => addressForm.setData("city_name", e.target.value),
												className: "rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											})
										]
									}),
									/* @__PURE__ */ jsx("input", {
										type: "text",
										required: true,
										placeholder: "Kecamatan",
										value: addressForm.data.district_name,
										onChange: (e) => addressForm.setData("district_name", e.target.value),
										className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
									}),
									/* @__PURE__ */ jsx("textarea", {
										required: true,
										rows: 2,
										placeholder: "Alamat Lengkap",
										value: addressForm.data.address_line,
										onChange: (e) => addressForm.setData("address_line", e.target.value),
										className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
									}),
									/* @__PURE__ */ jsx("button", {
										type: "submit",
										className: "rounded-full bg-[#006DEA] px-5 py-2.5 font-bold text-white",
										children: "Simpan Alamat"
									})
								]
							})]
						}),
						tab === "wishlist" && /* @__PURE__ */ jsx("div", {
							className: "grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
							children: wishlistProducts.map((p, idx) => /* @__PURE__ */ jsx(ProductCard, {
								product: p,
								index: idx
							}, p.id))
						})
					]
				})
			]
		})]
	});
}
export { AccountDashboard as default };
