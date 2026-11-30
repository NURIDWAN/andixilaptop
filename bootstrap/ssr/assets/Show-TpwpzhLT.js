import { Link, router, useForm } from "@inertiajs/react";
import { CheckCircle2, CreditCard, Download, PackageCheck, ShieldCheck, Star, Truck, Upload } from "lucide-react";
import { useEffect, useState } from "react";
import { i as formatRupiah, o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Orders/Show.tsx
function OrderShow({ order, midtrans }) {
	const [reviewItemId, setReviewItemId] = useState(null);
	const [rating, setRating] = useState(5);
	const [reviewBody, setReviewBody] = useState("");
	const [reviewTitle, setReviewTitle] = useState("");
	const proofForm = useForm({
		proof: null,
		sender_name: order.payment?.sender_name ?? ""
	});
	const submitProof = (event) => {
		event.preventDefault();
		proofForm.post(`/pesanan/${order.order_number}/upload-bukti`, {
			forceFormData: true,
			preserveScroll: true,
			onSuccess: () => {
				proofForm.setData("proof", null);
			}
		});
	};
	const submitReview = (event, itemId) => {
		event.preventDefault();
		router.post(`/pesanan/${order.order_number}/item/${itemId}/ulasan`, {
			rating,
			title: reviewTitle,
			body: reviewBody
		}, {
			preserveScroll: true,
			onSuccess: () => {
				setReviewItemId(null);
				setReviewBody("");
				setReviewTitle("");
			}
		});
	};
	useEffect(() => {
		if (order.status !== "waiting_payment") return;
		const interval = setInterval(async () => {
			try {
				const res = await fetch(`/pesanan/${order.order_number}/payment-status`);
				if (!res.ok) return;
				const data = await res.json();
				if (data.status && data.status !== "waiting_payment") router.reload();
			} catch {}
		}, 5e3);
		return () => clearInterval(interval);
	}, [order.order_number, order.status]);
	useEffect(() => {
		if (!midtrans.client_key || !order.payment?.snap_token) return;
		const scriptId = "midtrans-snap-script";
		if (document.getElementById(scriptId)) return;
		const script = document.createElement("script");
		script.id = scriptId;
		script.src = midtrans.snap_js_url;
		script.setAttribute("data-client-key", midtrans.client_key);
		document.body.appendChild(script);
	}, [
		midtrans.client_key,
		midtrans.snap_js_url,
		order.payment?.snap_token
	]);
	const openSnapPopup = () => {
		const token = order.payment?.snap_token;
		if (!token) return;
		if (window.snap) {
			window.snap.pay(token, {
				onSuccess: () => window.location.reload(),
				onPending: () => window.location.reload(),
				onError: () => window.location.reload()
			});
			return;
		}
		if (order.payment?.redirect_url) window.location.href = order.payment.redirect_url;
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "checkout",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: `Pesanan ${order.order_number}`,
			noindex: true
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1000px] space-y-6 px-4 py-8 sm:px-6",
			children: [
				/* @__PURE__ */ jsxs("div", {
					className: "flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#E3E8EE] bg-white p-6",
					children: [/* @__PURE__ */ jsxs("div", { children: [
						/* @__PURE__ */ jsx("span", {
							className: "text-xs font-semibold text-[#797F85]",
							children: "Nomor Pesanan"
						}),
						/* @__PURE__ */ jsx("h1", {
							className: "text-2xl font-bold text-[#19222A]",
							children: order.order_number
						}),
						/* @__PURE__ */ jsxs("p", {
							className: "mt-1 text-xs text-[#797F85]",
							children: ["Dibuat: ", order.created_at]
						})
					] }), /* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap items-center gap-3",
						children: [/* @__PURE__ */ jsxs("span", {
							className: "rounded-full bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA]",
							children: ["Status: ", order.status_label]
						}), /* @__PURE__ */ jsxs("a", {
							href: `/pesanan/${order.order_number}/invoice`,
							className: "inline-flex items-center gap-1.5 rounded-full border border-[#E3E8EE] px-4 py-2 text-xs font-bold text-[#19222A] hover:border-[#006DEA]",
							children: [/* @__PURE__ */ jsx(Download, { className: "h-3.5 w-3.5" }), " Unduh Invoice PDF"]
						})]
					})]
				}),
				order.status === "waiting_payment" && order.payment?.gateway === "manual" && /* @__PURE__ */ jsxs("div", {
					className: "rounded-2xl border border-[#B3DCFF] bg-[#F0F7FF] p-6",
					children: [
						/* @__PURE__ */ jsx("div", {
							className: "flex flex-wrap items-start justify-between gap-4",
							children: /* @__PURE__ */ jsxs("div", {
								className: "space-y-2",
								children: [
									/* @__PURE__ */ jsx("div", {
										className: "inline-flex items-center gap-2 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white",
										children: "Transfer Bank Manual"
									}),
									/* @__PURE__ */ jsx("h2", {
										className: "text-base font-bold text-[#19222A]",
										children: "Silakan Transfer & Unggah Bukti Pembayaran"
									}),
									/* @__PURE__ */ jsxs("p", {
										className: "text-xs text-[#46515B]",
										children: [
											"Total tagihan:",
											" ",
											/* @__PURE__ */ jsx("strong", {
												className: "text-sm text-[#19222A]",
												children: formatRupiah(order.grand_total)
											})
										]
									})
								]
							})
						}),
						order.payment.manual_bank?.account_number && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 rounded-xl border border-[#E3E8EE] bg-white p-4 text-xs",
							children: [
								/* @__PURE__ */ jsx("div", {
									className: "font-bold text-[#19222A]",
									children: order.payment.manual_bank.bank_name || "Rekening Tujuan"
								}),
								/* @__PURE__ */ jsx("div", {
									className: "mt-1 text-sm font-bold text-[#006DEA]",
									children: order.payment.manual_bank.account_number
								}),
								order.payment.manual_bank.account_holder && /* @__PURE__ */ jsxs("div", {
									className: "mt-0.5 text-[#46515B]",
									children: ["a.n. ", order.payment.manual_bank.account_holder]
								}),
								order.payment.manual_bank.instructions && /* @__PURE__ */ jsx("p", {
									className: "mt-2 text-[#797F85]",
									children: order.payment.manual_bank.instructions
								})
							]
						}),
						order.payment.rejection_reason && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]",
							children: [
								/* @__PURE__ */ jsx("strong", { children: "Bukti Pembayaran Ditolak:" }),
								" ",
								order.payment.rejection_reason,
								". Silakan unggah ulang bukti transfer yang valid."
							]
						}),
						order.payment.proof_url && !order.payment.rejection_reason && /* @__PURE__ */ jsxs("div", {
							className: "mt-4 flex flex-wrap items-center gap-4 rounded-xl border border-[#C8E6C9] bg-[#F1F8E9] p-4 text-xs text-[#1B5E20]",
							children: [
								/* @__PURE__ */ jsx(CheckCircle2, { className: "h-5 w-5 shrink-0" }),
								/* @__PURE__ */ jsxs("div", {
									className: "flex-1",
									children: [/* @__PURE__ */ jsxs("div", {
										className: "font-bold",
										children: [
											"Bukti pembayaran sudah diunggah (",
											order.payment.proof_uploaded_at,
											")"
										]
									}), /* @__PURE__ */ jsx("div", { children: "Menunggu verifikasi dan konfirmasi dari admin." })]
								}),
								/* @__PURE__ */ jsx("a", {
									href: order.payment.proof_url,
									target: "_blank",
									rel: "noreferrer",
									className: "rounded-full border border-[#1B5E20] px-3 py-1.5 font-bold hover:bg-white",
									children: "Lihat Bukti"
								})
							]
						}),
						/* @__PURE__ */ jsxs("form", {
							onSubmit: submitProof,
							className: "mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "sm:col-span-5",
									children: [
										/* @__PURE__ */ jsx("label", {
											className: "block text-[11px] font-semibold text-[#19222A]",
											children: "Nama Pengirim / Pemilik Rekening (Opsional)"
										}),
										/* @__PURE__ */ jsx("input", {
											type: "text",
											value: proofForm.data.sender_name,
											onChange: (e) => proofForm.setData("sender_name", e.target.value),
											placeholder: "mis. Budi Santoso",
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs"
										}),
										proofForm.errors.sender_name && /* @__PURE__ */ jsx("p", {
											className: "mt-1 text-[11px] text-[#C62828]",
											children: proofForm.errors.sender_name
										})
									]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "sm:col-span-5",
									children: [
										/* @__PURE__ */ jsx("label", {
											className: "block text-[11px] font-semibold text-[#19222A]",
											children: "File Bukti Transfer (JPG/PNG/WEBP, maks. 5MB)"
										}),
										/* @__PURE__ */ jsx("input", {
											type: "file",
											accept: "image/jpeg,image/png,image/webp",
											onChange: (e) => proofForm.setData("proof", e.target.files?.[0] ?? null),
											required: true,
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-1.5 text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-[#E6F4FF] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#006DEA]"
										}),
										proofForm.errors.proof && /* @__PURE__ */ jsx("p", {
											className: "mt-1 text-[11px] text-[#C62828]",
											children: proofForm.errors.proof
										})
									]
								}),
								/* @__PURE__ */ jsx("div", {
									className: "flex items-end sm:col-span-2",
									children: /* @__PURE__ */ jsxs("button", {
										type: "submit",
										disabled: proofForm.processing || !proofForm.data.proof,
										className: "inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60",
										children: [/* @__PURE__ */ jsx(Upload, { className: "h-3.5 w-3.5" }), proofForm.processing ? "Mengunggah..." : order.payment.proof_url ? "Unggah Ulang" : "Unggah Bukti"]
									})
								})
							]
						})
					]
				}),
				order.status === "waiting_payment" && order.payment?.qris_qr_data_uri && /* @__PURE__ */ jsxs("div", {
					className: "flex flex-col gap-6 rounded-2xl border border-[#B3DCFF] bg-[#F0F7FF] p-6 sm:flex-row sm:items-center sm:justify-between",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "space-y-2",
						children: [
							/* @__PURE__ */ jsx("div", {
								className: "inline-flex items-center gap-2 rounded-full bg-[#006DEA] px-3 py-1 text-[11px] font-bold text-white",
								children: "Pembayaran QRIS"
							}),
							/* @__PURE__ */ jsx("div", {
								className: "text-base font-bold text-[#19222A]",
								children: "Pindai QRIS untuk Membayar"
							}),
							/* @__PURE__ */ jsxs("p", {
								className: "max-w-md text-xs leading-relaxed text-[#46515B]",
								children: [
									"Nominal yang harus dibayar:",
									" ",
									/* @__PURE__ */ jsx("strong", {
										className: "text-sm text-[#19222A]",
										children: formatRupiah(order.payment.qris_amount ?? order.grand_total)
									}),
									". Gunakan aplikasi e-wallet atau mobile banking apa saja yang mendukung QRIS. Status pesanan akan otomatis diperbarui setelah pembayaran terkonfirmasi."
								]
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "flex shrink-0 flex-col items-center rounded-xl border border-[#E3E8EE] bg-white p-3",
						children: [/* @__PURE__ */ jsx("img", {
							src: order.payment.qris_qr_data_uri,
							alt: `QRIS Pembayaran ${order.order_number}`,
							className: "h-44 w-44 object-contain"
						}), /* @__PURE__ */ jsx("span", {
							className: "mt-2 text-[11px] font-semibold text-[#797F85]",
							children: order.order_number
						})]
					})]
				}),
				order.status === "waiting_payment" && order.payment?.snap_token && /* @__PURE__ */ jsxs("div", {
					className: "flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#0050BD] p-6 text-white",
					children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
						className: "text-base font-bold",
						children: "Menunggu Pembayaran"
					}), /* @__PURE__ */ jsxs("p", {
						className: "mt-1 text-xs text-[#E6F4FF]",
						children: [
							"Total tagihan ",
							/* @__PURE__ */ jsx("strong", { children: formatRupiah(order.grand_total) }),
							". Status pesanan akan otomatis diperbarui setelah pembayaran terkonfirmasi oleh webhook gateway."
						]
					})] }), /* @__PURE__ */ jsxs("button", {
						type: "button",
						onClick: openSnapPopup,
						className: "inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-xs font-bold text-[#006DEA] hover:bg-[#E6F4FF]",
						children: [/* @__PURE__ */ jsx(CreditCard, { className: "h-4 w-4" }), " Bayar Sekarang"]
					})]
				}),
				/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-6 md:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "space-y-4 md:col-span-7",
						children: [/* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [/* @__PURE__ */ jsxs("h2", {
								className: "flex items-center gap-2 text-base font-bold text-[#19222A]",
								children: [/* @__PURE__ */ jsx(PackageCheck, { className: "h-5 w-5 text-[#006DEA]" }), " Daftar Produk & Nomor Seri"]
							}), /* @__PURE__ */ jsx("div", {
								className: "mt-4 divide-y divide-[#E3E8EE]",
								children: order.items.map((item) => /* @__PURE__ */ jsxs("div", {
									className: "py-3 text-xs",
									children: [
										/* @__PURE__ */ jsxs("div", {
											className: "flex justify-between font-bold text-[#19222A]",
											children: [/* @__PURE__ */ jsxs("span", { children: [
												item.quantity,
												"x ",
												item.product_name
											] }), /* @__PURE__ */ jsx("span", { children: formatRupiah(item.subtotal) })]
										}),
										/* @__PURE__ */ jsx("div", {
											className: "mt-0.5 text-[#797F85]",
											children: item.variant_name
										}),
										/* @__PURE__ */ jsxs("div", {
											className: "mt-1.5 flex flex-wrap items-center gap-3 text-[11px]",
											children: [/* @__PURE__ */ jsxs("span", {
												className: "rounded bg-[#E6F4FF] px-2 py-0.5 font-semibold text-[#006DEA]",
												children: ["SN: ", item.serial_number || "Disiapkan saat packing"]
											}), /* @__PURE__ */ jsx("span", {
												className: "text-[#1C832A]",
												children: item.warranty_label
											})]
										}),
										order.status === "completed" && (item.review ? /* @__PURE__ */ jsxs("div", {
											className: "mt-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-4 text-xs",
											children: [
												/* @__PURE__ */ jsxs("div", {
													className: "flex flex-wrap items-center justify-between gap-2",
													children: [/* @__PURE__ */ jsxs("div", {
														className: "flex items-center gap-1.5",
														children: [/* @__PURE__ */ jsx("div", {
															className: "flex items-center gap-0.5 text-amber-500",
															children: [
																1,
																2,
																3,
																4,
																5
															].map((value) => /* @__PURE__ */ jsx(Star, { className: `h-3.5 w-3.5 ${value <= (item.review?.rating ?? 0) ? "fill-current" : "text-gray-300"}` }, value))
														}), /* @__PURE__ */ jsxs("span", {
															className: "font-bold text-[#19222A]",
															children: [item.review.rating, "/5"]
														})]
													}), /* @__PURE__ */ jsx("span", {
														className: `rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${item.review.is_approved ? "bg-[#E8F5E9] text-[#1C832A]" : "bg-[#FFF8E1] text-[#B45309]"}`,
														children: item.review.is_approved ? "Tayang" : "Menunggu moderasi"
													})]
												}),
												item.review.title && /* @__PURE__ */ jsx("div", {
													className: "mt-2 font-bold text-[#19222A]",
													children: item.review.title
												}),
												/* @__PURE__ */ jsx("p", {
													className: "mt-1 leading-relaxed text-[#46515B]",
													children: item.review.body
												})
											]
										}) : reviewItemId === item.id ? /* @__PURE__ */ jsxs("form", {
											onSubmit: (event) => submitReview(event, item.id),
											className: "mt-3 space-y-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-4",
											children: [
												/* @__PURE__ */ jsxs("div", {
													className: "flex items-center justify-between",
													children: [/* @__PURE__ */ jsx("span", {
														className: "text-xs font-bold text-[#19222A]",
														children: "Tulis Ulasan Produk"
													}), /* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => setReviewItemId(null),
														className: "text-[11px] font-semibold text-[#797F85] hover:text-[#19222A]",
														children: "Batal"
													})]
												}),
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("label", {
													className: "block text-[11px] font-semibold text-[#46515B]",
													children: [
														"Rating (",
														rating,
														"/5 Bintang)"
													]
												}), /* @__PURE__ */ jsx("div", {
													className: "mt-1.5 flex items-center gap-1",
													children: [
														1,
														2,
														3,
														4,
														5
													].map((value) => /* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => setRating(value),
														"aria-label": `Rating ${value}`,
														className: `rounded-md p-1 transition ${value <= rating ? "text-amber-500" : "text-gray-300 hover:text-amber-300"}`,
														children: /* @__PURE__ */ jsx(Star, { className: "h-5 w-5 fill-current" })
													}, value))
												})] }),
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
													className: "block text-[11px] font-semibold text-[#46515B]",
													children: "Judul Ulasan (Opsional)"
												}), /* @__PURE__ */ jsx("input", {
													value: reviewTitle,
													onChange: (event) => setReviewTitle(event.target.value),
													placeholder: "mis. Unit mulus, performa sangat lancar",
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs text-[#19222A] placeholder:text-[#9CA3AF] focus:border-[#006DEA] focus:outline-none"
												})] }),
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
													className: "block text-[11px] font-semibold text-[#46515B]",
													children: "Ulasan Anda"
												}), /* @__PURE__ */ jsx("textarea", {
													required: true,
													value: reviewBody,
													onChange: (event) => setReviewBody(event.target.value),
													placeholder: "Bagikan pengalaman Anda mengenai kondisi unit, pengemasan, dan layanan...",
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-white px-3 py-2 text-xs text-[#19222A] placeholder:text-[#9CA3AF] focus:border-[#006DEA] focus:outline-none",
													rows: 3
												})] }),
												/* @__PURE__ */ jsxs("div", {
													className: "flex items-center justify-end gap-2 pt-1",
													children: [/* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => setReviewItemId(null),
														className: "rounded-full border border-[#E3E8EE] bg-white px-4 py-2 text-[11px] font-bold text-[#46515B] hover:border-[#CBD5E1]",
														children: "Batal"
													}), /* @__PURE__ */ jsx("button", {
														type: "submit",
														className: "rounded-full bg-[#006DEA] px-4 py-2 text-[11px] font-bold text-white hover:bg-[#0050BD]",
														children: "Kirim Ulasan"
													})]
												})
											]
										}) : /* @__PURE__ */ jsxs("button", {
											type: "button",
											onClick: () => setReviewItemId(item.id),
											className: "mt-3 inline-flex items-center gap-1.5 rounded-full border border-[#006DEA] px-3.5 py-1.5 text-[11px] font-bold text-[#006DEA] hover:bg-[#E6F4FF]",
											children: [/* @__PURE__ */ jsx(Star, { className: "h-3.5 w-3.5" }), " Tulis Ulasan"]
										}))
									]
								}, item.id))
							})]
						}), order.shipment && /* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex flex-wrap items-center justify-between gap-2",
									children: [/* @__PURE__ */ jsxs("h2", {
										className: "flex items-center gap-2 text-base font-bold text-[#19222A]",
										children: [/* @__PURE__ */ jsx(Truck, { className: "h-5 w-5 text-[#006DEA]" }), " Pengiriman & Resi"]
									}), order.shipment.tracking_status && /* @__PURE__ */ jsx("span", {
										className: "rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]",
										children: order.shipment.tracking_status
									})]
								}),
								/* @__PURE__ */ jsxs("p", {
									className: "mt-2 text-[#797F85]",
									children: [
										"Kurir: ",
										/* @__PURE__ */ jsx("strong", {
											className: "uppercase",
											children: order.shipment.courier
										}),
										" ",
										order.shipment.service,
										" · Resi:",
										" ",
										/* @__PURE__ */ jsx("strong", {
											className: "text-[#19222A]",
											children: order.shipment.tracking_number || "-"
										})
									]
								}),
								order.shipment.tracking_payload?.manifest && order.shipment.tracking_payload.manifest.length > 0 && /* @__PURE__ */ jsx("div", {
									className: "mt-4 space-y-3 border-l-2 border-[#E3E8EE] pl-4",
									children: order.shipment.tracking_payload.manifest.map((item, index) => /* @__PURE__ */ jsxs("div", {
										className: "relative",
										children: [
											/* @__PURE__ */ jsx("span", { className: `absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full ${index === 0 ? "bg-[#006DEA]" : "bg-[#CBD5E1]"}` }),
											/* @__PURE__ */ jsx("div", {
												className: "font-semibold text-[#19222A]",
												children: item.manifest_description || "Pembaruan pengiriman"
											}),
											/* @__PURE__ */ jsx("div", {
												className: "mt-0.5 text-[11px] text-[#797F85]",
												children: [
													item.city_name,
													item.manifest_date,
													item.manifest_time
												].filter(Boolean).join(" · ")
											})
										]
									}, index))
								})
							]
						})]
					}), /* @__PURE__ */ jsxs("div", {
						className: "space-y-4 md:col-span-5",
						children: [
							/* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs",
								children: [/* @__PURE__ */ jsx("h2", {
									className: "text-base font-bold text-[#19222A]",
									children: "Rincian Biaya"
								}), /* @__PURE__ */ jsxs("div", {
									className: "mt-3 space-y-2",
									children: [
										/* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Subtotal"
											}), /* @__PURE__ */ jsx("span", { children: formatRupiah(order.subtotal_amount) })]
										}),
										order.discount_amount > 0 && /* @__PURE__ */ jsxs("div", {
											className: "flex justify-between text-[#1C832A]",
											children: [/* @__PURE__ */ jsx("span", { children: "Diskon" }), /* @__PURE__ */ jsxs("span", { children: ["-", formatRupiah(order.discount_amount)] })]
										}),
										/* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Ongkir"
											}), /* @__PURE__ */ jsx("span", { children: formatRupiah(order.shipping_amount - order.shipping_subsidy_amount) })]
										}),
										order.insurance_amount > 0 && /* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Asuransi"
											}), /* @__PURE__ */ jsx("span", { children: formatRupiah(order.insurance_amount) })]
										}),
										order.packing_amount > 0 && /* @__PURE__ */ jsxs("div", {
											className: "flex justify-between",
											children: [/* @__PURE__ */ jsx("span", {
												className: "text-[#797F85]",
												children: "Packing Tambahan"
											}), /* @__PURE__ */ jsx("span", { children: formatRupiah(order.packing_amount) })]
										}),
										/* @__PURE__ */ jsxs("div", {
											className: "flex justify-between border-t border-[#E3E8EE] pt-3 text-sm font-bold",
											children: [/* @__PURE__ */ jsx("span", { children: "Total Bayar" }), /* @__PURE__ */ jsx("span", {
												className: "text-[#006DEA]",
												children: formatRupiah(order.grand_total)
											})]
										})
									]
								})]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 text-xs",
								children: [/* @__PURE__ */ jsxs("h2", {
									className: "flex items-center gap-2 text-sm font-bold text-[#19222A]",
									children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4 text-[#006DEA]" }), " Riwayat Status"]
								}), /* @__PURE__ */ jsx("ul", {
									className: "mt-3 space-y-2.5",
									children: order.histories.map((h, idx) => /* @__PURE__ */ jsxs("li", {
										className: "border-l-2 border-[#006DEA] pl-3",
										children: [
											/* @__PURE__ */ jsx("div", {
												className: "font-bold text-[#19222A]",
												children: h.to_status_label
											}),
											h.notes && /* @__PURE__ */ jsx("div", {
												className: "text-[#797F85]",
												children: h.notes
											}),
											/* @__PURE__ */ jsx("div", {
												className: "text-[10px] text-[#797F85]",
												children: h.created_at
											})
										]
									}, idx))
								})]
							}),
							/* @__PURE__ */ jsx(Link, {
								href: "/toko",
								className: "block rounded-full border border-[#006DEA] py-2.5 text-center text-xs font-bold text-[#006DEA]",
								children: "Kembali ke Toko Online"
							})
						]
					})]
				})
			]
		})]
	});
}
export { OrderShow as default };
