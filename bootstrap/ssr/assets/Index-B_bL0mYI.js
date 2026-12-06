import { Link, router } from "@inertiajs/react";
import { Minus, Plus, Tag, Trash2, Wrench, X } from "lucide-react";
import { useState } from "react";
import { t as ProductCard } from "./ProductCard-Cn8Txp9j.js";
import { a as formatRupiah, o as productThumbnail, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Cart/Index.tsx
function CartIndex({ cart, crossSellProducts, cartAddon }) {
	const [voucherCode, setVoucherCode] = useState("");
	const updateQty = (itemId, quantity) => {
		router.patch(`/keranjang/items/${itemId}`, { quantity }, { preserveScroll: true });
	};
	const removeItem = (itemId) => {
		router.delete(`/keranjang/items/${itemId}`, { preserveScroll: true });
	};
	const handleVoucher = (e) => {
		e.preventDefault();
		if (!voucherCode.trim()) return;
		router.post("/keranjang/voucher", { code: voucherCode.trim() }, { preserveScroll: true });
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Keranjang Belanja",
			noindex: true
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("div", {
					className: "mb-6 flex flex-wrap items-center justify-between gap-4",
					children: [/* @__PURE__ */ jsxs("h1", {
						className: "text-2xl font-bold text-[#19222A]",
						children: [
							"Keranjang Belanja (",
							cart.items.length,
							")"
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "flex items-center gap-3 text-xs font-semibold",
						children: [
							/* @__PURE__ */ jsxs("span", {
								className: "inline-flex items-center gap-1.5 text-[#006DEA]",
								children: [/* @__PURE__ */ jsx("span", {
									className: "flex h-6 w-6 items-center justify-center rounded-full bg-[#006DEA] text-white",
									children: "1"
								}), "Keranjang"]
							}),
							/* @__PURE__ */ jsx("span", {
								className: "text-[#C8CBCD]",
								children: "——"
							}),
							/* @__PURE__ */ jsxs("span", {
								className: "inline-flex items-center gap-1.5 text-[#797F85]",
								children: [/* @__PURE__ */ jsx("span", {
									className: "flex h-6 w-6 items-center justify-center rounded-full border border-[#C8CBCD]",
									children: "2"
								}), "Pengiriman & Bayar"]
							}),
							/* @__PURE__ */ jsx("span", {
								className: "text-[#C8CBCD]",
								children: "——"
							}),
							/* @__PURE__ */ jsxs("span", {
								className: "inline-flex items-center gap-1.5 text-[#797F85]",
								children: [/* @__PURE__ */ jsx("span", {
									className: "flex h-6 w-6 items-center justify-center rounded-full border border-[#C8CBCD]",
									children: "3"
								}), "Pesanan Selesai"]
							})
						]
					})]
				}),
				cart.items.length === 0 ? /* @__PURE__ */ jsxs("div", {
					className: "rounded-3xl border border-[#E3E8EE] bg-white p-12 text-center",
					children: [
						/* @__PURE__ */ jsx("p", {
							className: "text-base font-bold text-[#19222A]",
							children: "Keranjang belanja Anda kosong."
						}),
						/* @__PURE__ */ jsx("p", {
							className: "mt-1 text-xs text-[#797F85]",
							children: "Jelajahi laptop baru bergaransi resmi dan unit bekas Grade A+ di Toko Online."
						}),
						/* @__PURE__ */ jsx(Link, {
							href: "/toko",
							className: "mt-5 inline-block rounded-full bg-[#006DEA] px-6 py-2.5 text-xs font-bold text-white",
							children: "Mulai Belanja →"
						})
					]
				}) : /* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-6 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "space-y-4 lg:col-span-8",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "flex items-center justify-between border-b border-[#E3E8EE] bg-[#F7F8F9] px-5 py-3 text-xs font-semibold",
								children: [/* @__PURE__ */ jsx("span", { children: "Andixi Official Store" }), /* @__PURE__ */ jsx("span", {
									className: "text-[#1C832A]",
									children: "Lolos QC · Garansi Terlacak"
								})]
							}), /* @__PURE__ */ jsx("div", {
								className: "divide-y divide-[#E3E8EE]",
								children: cart.items.map((item) => /* @__PURE__ */ jsxs("div", {
									className: "flex gap-4 p-5",
									children: [/* @__PURE__ */ jsx("img", {
										src: item.image || productThumbnail([], item.product_id),
										alt: item.product_name,
										className: "h-20 w-24 shrink-0 rounded-xl border border-[#E3E8EE] object-cover"
									}), /* @__PURE__ */ jsxs("div", {
										className: "flex flex-1 flex-col justify-between",
										children: [/* @__PURE__ */ jsxs("div", {
											className: "flex items-start justify-between gap-3",
											children: [/* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsx(Link, {
													href: `/produk/${item.product_slug}`,
													className: "text-sm font-bold text-[#19222A] hover:text-[#006DEA]",
													children: item.product_name
												}),
												/* @__PURE__ */ jsx("div", {
													className: "mt-0.5 text-xs text-[#797F85]",
													children: item.variant_label
												}),
												/* @__PURE__ */ jsx("span", {
													className: "mt-1.5 inline-block rounded bg-[#E6F4FF] px-2 py-0.5 text-[10px] font-semibold text-[#006DEA]",
													children: item.warranty_label
												})
											] }), /* @__PURE__ */ jsx("button", {
												type: "button",
												onClick: () => removeItem(item.id),
												className: "text-[#797F85] hover:text-[#D33534]",
												"aria-label": "Hapus item",
												children: /* @__PURE__ */ jsx(Trash2, { className: "h-4 w-4" })
											})]
										}), /* @__PURE__ */ jsxs("div", {
											className: "mt-3 flex flex-wrap items-center justify-between gap-3",
											children: [/* @__PURE__ */ jsx("div", {
												className: "text-sm font-bold text-[#19222A]",
												children: formatRupiah(item.unit_price)
											}), item.unit_id ? /* @__PURE__ */ jsx("span", {
												className: "text-xs font-semibold text-[#797F85]",
												children: "1 Unit Eksklusif"
											}) : /* @__PURE__ */ jsxs("div", {
												className: "inline-flex items-center rounded-full border border-[#E3E8EE] px-2 py-0.5",
												children: [
													/* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => updateQty(item.id, item.quantity - 1),
														className: "p-1 text-[#797F85]",
														"aria-label": "Kurangi",
														children: /* @__PURE__ */ jsx(Minus, { className: "h-3 w-3" })
													}),
													/* @__PURE__ */ jsx("span", {
														className: "w-7 text-center text-xs font-bold",
														children: item.quantity
													}),
													/* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => updateQty(item.id, item.quantity + 1),
														disabled: item.quantity >= item.max_qty,
														className: "p-1 text-[#797F85] disabled:opacity-40",
														"aria-label": "Tambah",
														children: /* @__PURE__ */ jsx(Plus, { className: "h-3 w-3" })
													})
												]
											})]
										})]
									})]
								}, item.id))
							})]
						}), cartAddon && /* @__PURE__ */ jsxs("div", {
							className: "flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#E1F1FF] p-4",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "flex items-center gap-3",
								children: [/* @__PURE__ */ jsx("span", {
									className: "flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#006DEA]",
									children: /* @__PURE__ */ jsx(Wrench, { className: "h-4 w-4" })
								}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
									className: "text-xs font-bold text-[#19222A]",
									children: cartAddon.title
								}), /* @__PURE__ */ jsx("div", {
									className: "text-[11px] text-[#797F85]",
									children: cartAddon.addon_prompt || "Cantumkan di catatan checkout agar teknisi memasang sebelum unit dikirim atau diambil."
								})] })]
							}), /* @__PURE__ */ jsx(Link, {
								href: "/layanan",
								className: "rounded-full border border-[#006DEA] bg-white px-4 py-1.5 text-xs font-bold text-[#006DEA]",
								children: "Lihat Layanan"
							})]
						})]
					}), /* @__PURE__ */ jsxs("aside", {
						className: "space-y-4 lg:col-span-4",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
							children: [/* @__PURE__ */ jsx("h2", {
								className: "text-sm font-bold text-[#19222A]",
								children: "Kode Promo & Voucher"
							}), cart.voucher ? /* @__PURE__ */ jsxs("div", {
								className: "mt-3 flex items-center justify-between rounded-xl border border-[#006DEA]/30 bg-[#E6F4FF] px-3.5 py-2.5 text-xs",
								children: [/* @__PURE__ */ jsxs("span", {
									className: "inline-flex items-center gap-1.5 font-bold text-[#006DEA]",
									children: [
										/* @__PURE__ */ jsx(Tag, { className: "h-3.5 w-3.5" }),
										cart.voucher.code,
										" (-",
										formatRupiah(cart.voucher.discount_amount),
										")"
									]
								}), /* @__PURE__ */ jsx("button", {
									type: "button",
									onClick: () => router.delete("/keranjang/voucher"),
									className: "text-[#797F85] hover:text-[#D33534]",
									"aria-label": "Hapus voucher",
									children: /* @__PURE__ */ jsx(X, { className: "h-4 w-4" })
								})]
							}) : /* @__PURE__ */ jsxs("form", {
								onSubmit: handleVoucher,
								className: "mt-3 flex gap-2",
								children: [/* @__PURE__ */ jsx("input", {
									type: "text",
									value: voucherCode,
									onChange: (e) => setVoucherCode(e.target.value),
									placeholder: "Masukkan kode voucher",
									className: "flex-1 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs uppercase outline-none focus:border-[#006DEA]"
								}), /* @__PURE__ */ jsx("button", {
									type: "submit",
									className: "rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white",
									children: "Pakai"
								})]
							})]
						}), /* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
							children: [
								/* @__PURE__ */ jsx("h2", {
									className: "text-base font-bold text-[#19222A]",
									children: "Ringkasan Belanja"
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4 space-y-2.5 text-xs",
									children: [
										/* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Subtotal Produk"
											}), /* @__PURE__ */ jsx("span", {
												className: "font-semibold",
												children: formatRupiah(cart.subtotal)
											})]
										}),
										cart.compare_savings > 0 && /* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Hemat Harga Coret"
											}), /* @__PURE__ */ jsxs("span", {
												className: "font-semibold text-[#1C832A]",
												children: ["-", formatRupiah(cart.compare_savings)]
											})]
										}),
										cart.discount_amount > 0 && /* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Diskon Voucher"
											}), /* @__PURE__ */ jsxs("span", {
												className: "font-semibold text-[#1C832A]",
												children: ["-", formatRupiah(cart.discount_amount)]
											})]
										})
									]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4 flex items-center justify-between border-t border-[#E3E8EE] pt-4",
									children: [/* @__PURE__ */ jsx("span", {
										className: "text-sm font-bold",
										children: "Total Sementara"
									}), /* @__PURE__ */ jsx("span", {
										className: "text-xl font-bold text-[#006DEA]",
										children: formatRupiah(cart.total_after_discount)
									})]
								}),
								/* @__PURE__ */ jsxs(Link, {
									href: "/checkout",
									className: "mt-5 block rounded-full bg-[#006DEA] py-3 text-center text-xs font-bold text-white hover:bg-[#0050BD]",
									children: [
										"Lanjut ke Pengiriman (",
										cart.items.length,
										") →"
									]
								}),
								/* @__PURE__ */ jsx("p", {
									className: "mt-2.5 text-center text-[11px] text-[#797F85]",
									children: "Ongkos kirim & asuransi dihitung di halaman berikutnya."
								})
							]
						})]
					})]
				}),
				crossSellProducts.length > 0 && /* @__PURE__ */ jsxs("section", {
					className: "mt-10",
					children: [/* @__PURE__ */ jsx("h2", {
						className: "text-lg font-bold text-[#19222A]",
						children: "Lengkapi Setup Kerja & Upgrade Anda"
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
						children: crossSellProducts.map((p, idx) => /* @__PURE__ */ jsx(ProductCard, {
							product: p,
							index: idx
						}, p.id))
					})]
				})
			]
		})]
	});
}
export { CartIndex as default };
