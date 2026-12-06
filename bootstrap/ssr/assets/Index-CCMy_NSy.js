import { useForm, usePage } from "@inertiajs/react";
import { CheckCircle2, MapPin, ShieldCheck, Truck } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { a as formatRupiah, r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Checkout/Index.tsx
function CheckoutIndex({ cart, addresses, shippingConfig, paymentConfig }) {
	const { auth, store } = usePage().props;
	const defaultAddr = addresses[0];
	const [destQuery, setDestQuery] = useState(defaultAddr ? `${defaultAddr.district_name}, ${defaultAddr.city_name}` : "");
	const [destinations, setDestinations] = useState([]);
	const [showDestinations, setShowDestinations] = useState(false);
	const skipDestSearchRef = useRef(Boolean(defaultAddr));
	const destWrapperRef = useRef(null);
	const [rates, setRates] = useState([]);
	const [ratesFailed, setRatesFailed] = useState(false);
	const [loadingRates, setLoadingRates] = useState(false);
	const paymentOptions = [];
	if (paymentConfig.gateway_enabled) {
		const gatewayLabel = paymentConfig.gateway_driver === "qrisly" ? "Pembayaran Otomatis (QRIS Dinamis)" : "Pembayaran Otomatis (Midtrans: VA, QRIS, E-Wallet, Kartu)";
		paymentOptions.push({
			value: "gateway",
			label: gatewayLabel
		});
	}
	if (paymentConfig.manual_enabled) paymentOptions.push({
		value: "manual",
		label: "Transfer Bank Manual (Upload Bukti & Konfirmasi Admin)"
	});
	const form = useForm({
		fulfillment_type: shippingConfig.pickup_enabled ? "pickup" : "delivery",
		payment_method: paymentOptions[0]?.value ?? "",
		sender_name: "",
		payment_proof: null,
		guest_name: auth.user?.name || defaultAddr?.recipient_name || "",
		guest_email: auth.user?.email || "",
		guest_phone: auth.user?.phone || defaultAddr?.phone || "",
		address: {
			recipient_name: defaultAddr?.recipient_name || auth.user?.name || "",
			phone: defaultAddr?.phone || auth.user?.phone || "",
			province_name: defaultAddr?.province_name || "",
			city_name: defaultAddr?.city_name || "",
			district_name: defaultAddr?.district_name || "",
			postal_code: defaultAddr?.postal_code || "",
			rajaongkir_destination_id: defaultAddr?.rajaongkir_destination_id || "",
			address_line: defaultAddr?.address_line || ""
		},
		courier: "",
		service: "",
		use_extra_packing: false,
		notes: ""
	});
	useEffect(() => {
		const handleClickOutside = (event) => {
			if (destWrapperRef.current && !destWrapperRef.current.contains(event.target)) setShowDestinations(false);
		};
		document.addEventListener("mousedown", handleClickOutside);
		return () => document.removeEventListener("mousedown", handleClickOutside);
	}, []);
	useEffect(() => {
		if (skipDestSearchRef.current) {
			skipDestSearchRef.current = false;
			return;
		}
		if (form.data.fulfillment_type !== "delivery" || destQuery.trim().length < 3) return;
		const timer = setTimeout(async () => {
			try {
				const res = await fetch(`/api/shipping/destinations?q=${encodeURIComponent(destQuery.trim())}`);
				if (res.ok) {
					const items = (await res.json()).destinations ?? [];
					setDestinations(items);
					setShowDestinations(items.length > 0);
				}
			} catch {}
		}, 350);
		return () => clearTimeout(timer);
	}, [destQuery, form.data.fulfillment_type]);
	const loadShippingRates = async (destinationId) => {
		if (!destinationId) return;
		setLoadingRates(true);
		setRatesFailed(false);
		try {
			const csrf = document.querySelector("meta[name=\"csrf-token\"]")?.content || "";
			const res = await fetch("/api/shipping/rates", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
					"X-CSRF-TOKEN": csrf
				},
				body: JSON.stringify({ destination_id: destinationId })
			});
			if (res.ok) {
				const data = await res.json();
				setRates(data.rates ?? []);
				setRatesFailed(Boolean(data.failed));
				if (data.rates?.length > 0) form.setData((prev) => ({
					...prev,
					courier: data.rates[0].courier_code,
					service: data.rates[0].service_code
				}));
			} else setRatesFailed(true);
		} catch {
			setRatesFailed(true);
		} finally {
			setLoadingRates(false);
		}
	};
	useEffect(() => {
		if (form.data.fulfillment_type !== "delivery" || !form.data.address.rajaongkir_destination_id || rates.length > 0 || loadingRates) return;
		const destinationId = form.data.address.rajaongkir_destination_id;
		const timer = window.setTimeout(() => {
			loadShippingRates(destinationId);
		}, 0);
		return () => window.clearTimeout(timer);
	}, [form.data.fulfillment_type, form.data.address.rajaongkir_destination_id]);
	const selectDestination = (dest) => {
		skipDestSearchRef.current = true;
		setDestQuery(dest.label);
		setDestinations([]);
		setShowDestinations(false);
		form.setData("address", {
			...form.data.address,
			province_name: dest.province,
			city_name: dest.city,
			district_name: dest.district,
			postal_code: dest.postal_code || "",
			rajaongkir_destination_id: dest.id
		});
		loadShippingRates(dest.id);
	};
	const selectSavedAddress = (addr) => {
		skipDestSearchRef.current = true;
		setDestQuery(`${addr.district_name}, ${addr.city_name}`);
		setDestinations([]);
		setShowDestinations(false);
		form.setData("address", {
			recipient_name: addr.recipient_name,
			phone: addr.phone,
			province_name: addr.province_name,
			city_name: addr.city_name,
			district_name: addr.district_name,
			postal_code: addr.postal_code,
			rajaongkir_destination_id: addr.rajaongkir_destination_id || "",
			address_line: addr.address_line
		});
		if (addr.rajaongkir_destination_id) loadShippingRates(addr.rajaongkir_destination_id);
	};
	const selectedRate = rates.find((r) => r.courier_code === form.data.courier && r.service_code === form.data.service);
	const shippingEstimate = form.data.fulfillment_type === "pickup" ? 0 : selectedRate?.cost ?? 0;
	const insuranceEstimate = form.data.fulfillment_type === "pickup" ? 0 : shippingConfig.insurance_estimate;
	const packingEstimate = form.data.fulfillment_type === "delivery" && form.data.use_extra_packing ? shippingConfig.extra_packing_fee : 0;
	const feeEstimate = form.data.payment_method === "gateway" && shippingConfig.gateway_fee_bearer === "customer" ? shippingConfig.gateway_fee_flat : 0;
	const estimatedGrandTotal = cart.total_after_discount + shippingEstimate + insuranceEstimate + packingEstimate + feeEstimate;
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/checkout", { forceFormData: true });
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "checkout",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Pengiriman & Pembayaran",
			noindex: true
		}), /* @__PURE__ */ jsxs("div", {
			className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
			children: [/* @__PURE__ */ jsxs("div", {
				className: "mb-6 flex flex-wrap items-center justify-between gap-4",
				children: [/* @__PURE__ */ jsx("h1", {
					className: "text-2xl font-bold text-[#19222A]",
					children: "Pengiriman & Pembayaran"
				}), /* @__PURE__ */ jsxs("div", {
					className: "flex items-center gap-3 text-xs font-semibold",
					children: [
						/* @__PURE__ */ jsxs("span", {
							className: "inline-flex items-center gap-1.5 text-[#1C832A]",
							children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-5 w-5" }), " Keranjang"]
						}),
						/* @__PURE__ */ jsx("span", {
							className: "text-[#C8CBCD]",
							children: "——"
						}),
						/* @__PURE__ */ jsxs("span", {
							className: "inline-flex items-center gap-1.5 text-[#006DEA]",
							children: [/* @__PURE__ */ jsx("span", {
								className: "flex h-6 w-6 items-center justify-center rounded-full bg-[#006DEA] text-white",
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
			}), /* @__PURE__ */ jsxs("form", {
				onSubmit: handleSubmit,
				className: "grid grid-cols-1 gap-6 lg:grid-cols-12",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "space-y-5 lg:col-span-8",
					children: [
						/* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [/* @__PURE__ */ jsx("h2", {
								className: "text-base font-bold text-[#19222A]",
								children: "Data Pemesan"
							}), /* @__PURE__ */ jsxs("div", {
								className: "mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3",
								children: [
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold",
										children: "Nama Lengkap"
									}), /* @__PURE__ */ jsx("input", {
										type: "text",
										required: true,
										value: form.data.guest_name,
										onChange: (e) => form.setData("guest_name", e.target.value),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold",
										children: "Email (Untuk Invoice & Lacak)"
									}), /* @__PURE__ */ jsx("input", {
										type: "email",
										required: true,
										value: form.data.guest_email,
										onChange: (e) => form.setData("guest_email", e.target.value),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
									})] }),
									/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold",
										children: "Nomor WhatsApp"
									}), /* @__PURE__ */ jsx("input", {
										type: "text",
										required: true,
										value: form.data.guest_phone,
										onChange: (e) => form.setData("guest_phone", e.target.value),
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
									})] })
								]
							})]
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-2 text-base font-bold text-[#19222A]",
									children: [/* @__PURE__ */ jsx(Truck, { className: "h-5 w-5 text-[#006DEA]" }), "Pilih Metode Pengiriman"]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4 space-y-3",
									children: [shippingConfig.pickup_enabled && /* @__PURE__ */ jsxs("label", {
										className: `flex cursor-pointer items-center justify-between rounded-2xl border p-4 transition ${form.data.fulfillment_type === "pickup" ? "border-[#006DEA] bg-[#E6F4FF]" : "border-[#E3E8EE]"}`,
										children: [/* @__PURE__ */ jsxs("div", {
											className: "flex items-center gap-3",
											children: [/* @__PURE__ */ jsx("input", {
												type: "radio",
												name: "fulfillment_type",
												checked: form.data.fulfillment_type === "pickup",
												onChange: () => form.setData("fulfillment_type", "pickup")
											}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
												className: "text-sm font-bold text-[#19222A]",
												children: "Ambil di Workshop (Pickup)"
											}), /* @__PURE__ */ jsx("div", {
												className: "text-xs text-[#797F85]",
												children: store.address
											})] })]
										}), /* @__PURE__ */ jsx("span", {
											className: "text-xs font-bold text-[#1C832A]",
											children: "GRATIS"
										})]
									}), /* @__PURE__ */ jsxs("label", {
										className: `flex cursor-pointer items-center justify-between rounded-2xl border p-4 transition ${form.data.fulfillment_type === "delivery" ? "border-[#006DEA] bg-[#E6F4FF]" : "border-[#E3E8EE]"}`,
										children: [/* @__PURE__ */ jsxs("div", {
											className: "flex items-center gap-3",
											children: [/* @__PURE__ */ jsx("input", {
												type: "radio",
												name: "fulfillment_type",
												checked: form.data.fulfillment_type === "delivery",
												onChange: () => form.setData("fulfillment_type", "delivery")
											}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
												className: "text-sm font-bold text-[#19222A]",
												children: "Kirim via Kurir Nasional (Berasuransi)"
											}), /* @__PURE__ */ jsxs("div", {
												className: "text-xs text-[#797F85]",
												children: [
													"Total berat kirim: ",
													shippingConfig.total_weight_grams,
													" gram"
												]
											})] })]
										}), /* @__PURE__ */ jsx("span", {
											className: "text-xs font-semibold text-[#006DEA]",
											children: "Real-Time"
										})]
									})]
								}),
								form.data.fulfillment_type === "delivery" && /* @__PURE__ */ jsxs("div", {
									className: "mt-5 space-y-4 border-t border-[#E3E8EE] pt-5",
									children: [
										addresses.length > 0 && /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
											className: "text-xs font-bold text-[#19222A]",
											children: "Gunakan Alamat Tersimpan"
										}), /* @__PURE__ */ jsx("div", {
											className: "mt-2 flex flex-wrap gap-2",
											children: addresses.map((addr) => /* @__PURE__ */ jsxs("button", {
												type: "button",
												onClick: () => selectSavedAddress(addr),
												className: "rounded-full border border-[#E3E8EE] px-3 py-1 text-xs font-semibold hover:border-[#006DEA]",
												children: [
													addr.label,
													" (",
													addr.city_name,
													")"
												]
											}, addr.id))
										})] }),
										/* @__PURE__ */ jsxs("div", {
											className: "grid grid-cols-1 gap-4 sm:grid-cols-2",
											children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
												className: "text-xs font-semibold",
												children: "Nama Penerima"
											}), /* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												value: form.data.address.recipient_name,
												onChange: (e) => form.setData("address", {
													...form.data.address,
													recipient_name: e.target.value
												}),
												className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
											})] }), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
												className: "text-xs font-semibold",
												children: "Telepon Penerima"
											}), /* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												value: form.data.address.phone,
												onChange: (e) => form.setData("address", {
													...form.data.address,
													phone: e.target.value
												}),
												className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
											})] })]
										}),
										/* @__PURE__ */ jsxs("div", {
											ref: destWrapperRef,
											className: "relative",
											children: [
												/* @__PURE__ */ jsx("label", {
													className: "text-xs font-semibold",
													children: "Cari Kecamatan / Kota / Kode Pos Tujuan (RajaOngkir)"
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "mt-1 flex items-center gap-2 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2",
													children: [/* @__PURE__ */ jsx(MapPin, { className: "h-4 w-4 text-[#006DEA]" }), /* @__PURE__ */ jsx("input", {
														type: "text",
														value: destQuery,
														onChange: (e) => {
															const next = e.target.value;
															skipDestSearchRef.current = false;
															setDestQuery(next);
															if (next.trim().length < 3) {
																setDestinations([]);
																setShowDestinations(false);
															}
														},
														onKeyDown: (e) => {
															if (e.key === "Escape") setShowDestinations(false);
														},
														placeholder: "Ketik minimal 3 huruf, mis. Beji Depok atau 16424...",
														className: "w-full bg-transparent text-xs outline-none"
													})]
												}),
												showDestinations && destinations.length > 0 && /* @__PURE__ */ jsx("div", {
													className: "absolute z-30 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-[#E3E8EE] bg-white shadow-lg",
													children: destinations.map((d) => /* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => selectDestination(d),
														className: "block w-full px-4 py-2 text-left text-xs hover:bg-[#E6F4FF]",
														children: d.label
													}, d.id))
												})
											]
										}),
										/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
											className: "text-xs font-semibold",
											children: "Alamat Lengkap"
										}), /* @__PURE__ */ jsx("textarea", {
											rows: 2,
											required: true,
											value: form.data.address.address_line,
											onChange: (e) => form.setData("address", {
												...form.data.address,
												address_line: e.target.value
											}),
											placeholder: "Nama jalan, nomor rumah, RT/RW, patokan...",
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
										})] }),
										/* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("div", {
												className: "text-xs font-bold text-[#19222A]",
												children: "Layanan Kurir"
											}),
											loadingRates && /* @__PURE__ */ jsx("p", {
												className: "mt-2 text-xs text-[#797F85]",
												children: "Menghitung tarif ongkos kirim..."
											}),
											ratesFailed && /* @__PURE__ */ jsxs("div", {
												className: "mt-2 rounded-xl bg-[#FFE6E6] p-3 text-xs text-[#D33534]",
												children: [
													"Layanan cek ongkir sementara tidak merespons. Anda tetap bisa memilih Ambil di Toko atau hubungi",
													" ",
													/* @__PURE__ */ jsx("a", {
														href: buildWhatsappUrl(store.whatsapp, "Halo Andixi, saya butuh bantuan cek ongkir manual."),
														className: "underline font-bold",
														target: "_blank",
														rel: "noopener noreferrer",
														children: "WhatsApp kami"
													}),
													"."
												]
											}),
											rates.length > 0 && /* @__PURE__ */ jsx("div", {
												className: "mt-2 space-y-2",
												children: rates.map((r) => /* @__PURE__ */ jsxs("label", {
													className: `flex cursor-pointer items-center justify-between rounded-xl border p-3 text-xs ${form.data.courier === r.courier_code && form.data.service === r.service_code ? "border-[#006DEA] bg-[#E6F4FF]" : "border-[#E3E8EE]"}`,
													children: [/* @__PURE__ */ jsxs("div", {
														className: "flex items-center gap-2.5",
														children: [/* @__PURE__ */ jsx("input", {
															type: "radio",
															name: "shipping_rate",
															checked: form.data.courier === r.courier_code && form.data.service === r.service_code,
															onChange: () => {
																form.setData((prev) => ({
																	...prev,
																	courier: r.courier_code,
																	service: r.service_code
																}));
															}
														}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("span", {
															className: "font-bold uppercase",
															children: [
																r.courier_code,
																" ",
																r.service_name
															]
														}), /* @__PURE__ */ jsxs("span", {
															className: "ml-2 text-[#797F85]",
															children: ["Estimasi ", r.etd]
														})] })]
													}), /* @__PURE__ */ jsx("span", {
														className: "font-bold text-[#006DEA]",
														children: formatRupiah(r.cost)
													})]
												}, `${r.courier_code}-${r.service_code}`))
											})
										] }),
										/* @__PURE__ */ jsxs("label", {
											className: "flex items-center justify-between rounded-xl border border-[#E3E8EE] p-3 text-xs",
											children: [/* @__PURE__ */ jsx("span", { children: "Tambahkan Packing Kayu / Bubble Wrap Ganda (Opsional)" }), /* @__PURE__ */ jsxs("span", {
												className: "flex items-center gap-2 font-bold",
												children: [
													"+",
													formatRupiah(shippingConfig.extra_packing_fee),
													/* @__PURE__ */ jsx("input", {
														type: "checkbox",
														checked: form.data.use_extra_packing,
														onChange: (e) => form.setData("use_extra_packing", e.target.checked)
													})
												]
											})]
										})
									]
								})
							]
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [
								/* @__PURE__ */ jsxs("h2", {
									className: "text-base font-bold text-[#19222A]",
									children: [
										"Ringkasan Barang (",
										cart.items.length,
										" Produk)"
									]
								}),
								/* @__PURE__ */ jsx("div", {
									className: "mt-3 divide-y divide-[#E3E8EE]",
									children: cart.items.map((item) => /* @__PURE__ */ jsxs("div", {
										className: "flex justify-between py-2.5 text-xs",
										children: [/* @__PURE__ */ jsxs("span", { children: [
											item.quantity,
											"x ",
											/* @__PURE__ */ jsx("strong", { children: item.product_name }),
											" (",
											item.variant_label,
											")"
										] }), /* @__PURE__ */ jsx("span", {
											className: "font-bold",
											children: formatRupiah(item.subtotal)
										})]
									}, item.id))
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4",
									children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold",
										children: "Catatan untuk Teknisi / Kurir"
									}), /* @__PURE__ */ jsx("input", {
										type: "text",
										value: form.data.notes,
										onChange: (e) => form.setData("notes", e.target.value),
										placeholder: "Mis. Tolong instal aplikasi standar sebelum dikirim...",
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2 text-xs"
									})]
								})
							]
						})
					]
				}), /* @__PURE__ */ jsx("aside", {
					className: "space-y-4 lg:col-span-4",
					children: /* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
						children: [
							/* @__PURE__ */ jsx("h2", {
								className: "text-base font-bold text-[#19222A]",
								children: "Ringkasan Pembayaran"
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 space-y-2.5 text-xs",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex justify-between",
										children: [/* @__PURE__ */ jsx("span", {
											className: "text-[#797F85]",
											children: "Subtotal"
										}), /* @__PURE__ */ jsx("span", { children: formatRupiah(cart.subtotal) })]
									}),
									cart.discount_amount > 0 && /* @__PURE__ */ jsxs("div", {
										className: "flex justify-between",
										children: [/* @__PURE__ */ jsxs("span", {
											className: "text-[#797F85]",
											children: [
												"Diskon (",
												cart.voucher?.code,
												")"
											]
										}), /* @__PURE__ */ jsxs("span", {
											className: "font-semibold text-[#1C832A]",
											children: ["-", formatRupiah(cart.discount_amount)]
										})]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "flex justify-between",
										children: [/* @__PURE__ */ jsx("span", {
											className: "text-[#797F85]",
											children: "Ongkos Kirim"
										}), /* @__PURE__ */ jsx("span", { children: form.data.fulfillment_type === "pickup" ? "GRATIS" : formatRupiah(shippingEstimate) })]
									}),
									insuranceEstimate > 0 && /* @__PURE__ */ jsxs("div", {
										className: "flex justify-between",
										children: [/* @__PURE__ */ jsx("span", {
											className: "text-[#797F85]",
											children: "Asuransi Wajib Laptop"
										}), /* @__PURE__ */ jsx("span", { children: formatRupiah(insuranceEstimate) })]
									}),
									packingEstimate > 0 && /* @__PURE__ */ jsxs("div", {
										className: "flex justify-between",
										children: [/* @__PURE__ */ jsx("span", {
											className: "text-[#797F85]",
											children: "Packing Tambahan"
										}), /* @__PURE__ */ jsx("span", { children: formatRupiah(packingEstimate) })]
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 border-t border-[#E3E8EE] pt-4",
								children: [
									/* @__PURE__ */ jsx("label", {
										htmlFor: "payment_method",
										className: "block text-xs font-bold text-[#19222A]",
										children: "Metode Pembayaran"
									}),
									paymentOptions.length > 0 ? /* @__PURE__ */ jsx("select", {
										id: "payment_method",
										value: form.data.payment_method,
										onChange: (e) => form.setData("payment_method", e.target.value),
										className: "mt-2 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2.5 text-xs font-semibold text-[#19222A] focus:border-[#006DEA] focus:outline-none",
										children: paymentOptions.map((option) => /* @__PURE__ */ jsx("option", {
											value: option.value,
											children: option.label
										}, option.value))
									}) : /* @__PURE__ */ jsx("div", {
										className: "mt-2 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]",
										children: "Semua metode pembayaran sedang dinonaktifkan oleh toko."
									}),
									form.errors.payment_method && /* @__PURE__ */ jsx("p", {
										className: "mt-1 text-[11px] text-[#C62828]",
										children: form.errors.payment_method
									}),
									form.data.payment_method === "manual" && /* @__PURE__ */ jsxs("div", {
										className: "mt-3 space-y-3 rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-[11px] text-[#46515B]",
										children: [
											paymentConfig.manual_bank_account_number ? /* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsxs("div", {
													className: "font-bold text-[#19222A]",
													children: ["Transfer ke ", paymentConfig.manual_bank_name || "Bank"]
												}),
												/* @__PURE__ */ jsxs("div", { children: [
													"No. Rekening:",
													" ",
													/* @__PURE__ */ jsx("strong", { children: paymentConfig.manual_bank_account_number })
												] }),
												paymentConfig.manual_bank_account_holder && /* @__PURE__ */ jsxs("div", { children: ["a.n. ", paymentConfig.manual_bank_account_holder] })
											] }) : /* @__PURE__ */ jsx("div", {
												className: "font-semibold text-[#19222A]",
												children: "Transfer Bank Manual (rekening tujuan dikonfirmasi di halaman pesanan)."
											}),
											/* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsx("label", {
													htmlFor: "sender_name",
													className: "block font-semibold text-[#19222A]",
													children: "Nama Pengirim / Pemilik Rekening (Opsional)"
												}),
												/* @__PURE__ */ jsx("input", {
													id: "sender_name",
													type: "text",
													value: form.data.sender_name,
													onChange: (e) => form.setData("sender_name", e.target.value),
													placeholder: "mis. Budi Santoso",
													className: "mt-1 w-full rounded-lg border border-[#E3E8EE] bg-white px-2.5 py-1.5 text-xs text-[#19222A]"
												}),
												form.errors.sender_name && /* @__PURE__ */ jsx("p", {
													className: "mt-1 text-[11px] text-[#C62828]",
													children: form.errors.sender_name
												})
											] }),
											/* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsx("label", {
													htmlFor: "payment_proof",
													className: "block font-semibold text-[#19222A]",
													children: "Upload Bukti Pembayaran (JPG/PNG/WEBP, maks. 5MB)"
												}),
												/* @__PURE__ */ jsx("input", {
													id: "payment_proof",
													type: "file",
													accept: "image/jpeg,image/png,image/webp",
													onChange: (e) => form.setData("payment_proof", e.target.files?.[0] ?? null),
													className: "mt-1 w-full rounded-lg border border-[#E3E8EE] bg-white px-2 py-1 text-[11px] file:mr-2 file:rounded file:border-0 file:bg-[#E6F4FF] file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-[#006DEA]"
												}),
												/* @__PURE__ */ jsx("p", {
													className: "mt-1 text-[10px] text-[#797F85]",
													children: "Opsional di sini — Anda juga dapat mengunggah atau mengganti bukti setelah pesanan dibuat."
												}),
												form.errors.payment_proof && /* @__PURE__ */ jsx("p", {
													className: "mt-1 text-[11px] text-[#C62828]",
													children: form.errors.payment_proof
												})
											] })
										]
									})
								]
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 flex items-center justify-between border-t border-[#E3E8EE] pt-4",
								children: [/* @__PURE__ */ jsx("span", {
									className: "text-sm font-bold",
									children: "Total Tagihan"
								}), /* @__PURE__ */ jsx("span", {
									className: "text-2xl font-bold text-[#006DEA]",
									children: formatRupiah(estimatedGrandTotal)
								})]
							}),
							Object.keys(form.errors).length > 0 && /* @__PURE__ */ jsxs("div", {
								className: "mt-4 rounded-xl border border-[#F3C6C6] bg-[#FFF2F2] p-3 text-xs text-[#C62828]",
								children: [/* @__PURE__ */ jsx("div", {
									className: "font-bold",
									children: "Periksa kembali data pesanan Anda:"
								}), /* @__PURE__ */ jsx("ul", {
									className: "mt-1 list-disc pl-4",
									children: Object.values(form.errors).map((message, idx) => /* @__PURE__ */ jsx("li", { children: message }, idx))
								})]
							}),
							/* @__PURE__ */ jsx("button", {
								type: "submit",
								disabled: form.processing || paymentOptions.length === 0,
								className: "mt-5 w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60",
								children: form.processing ? "Membuat Pesanan..." : form.data.payment_method === "manual" ? "Buat Pesanan & Upload Bukti →" : "Bayar & Proses Pesanan →"
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-4 flex items-start gap-2 rounded-xl bg-[#E6F4FF] p-3 text-[11px] text-[#006DEA]",
								children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "mt-0.5 h-4 w-4 shrink-0" }), /* @__PURE__ */ jsx("span", { children: form.data.payment_method === "manual" ? "Total akhir diverifikasi di server. Silakan transfer sesuai tagihan lalu unggah bukti transfer pada halaman pesanan untuk dikonfirmasi admin." : "Total akhir diverifikasi di server. Pembayaran otomatis diproses aman melalui payment gateway." })]
							})
						]
					})
				})]
			})]
		})]
	});
}
export { CheckoutIndex as default };
