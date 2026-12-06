import { Link, router, useForm, usePage } from "@inertiajs/react";
import { Check, CheckCircle2, FileText, Heart, Info, Laptop, LogOut, MapPin, MessageCircle, Package, Plus, Search, ShieldCheck, ShoppingBag, Trash2, Truck, User, Wrench } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import { t as ProductCard } from "./ProductCard-Cn8Txp9j.js";
import { a as formatRupiah, r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Account/Dashboard.tsx
var BOOKING_STATUS_LABELS = {
	pending: {
		label: "Menunggu Konfirmasi",
		badge: "bg-[#FFF3E0] text-[#E65100]"
	},
	confirmed: {
		label: "Dijadwalkan",
		badge: "bg-[#FFF3E0] text-[#E65100]"
	},
	diagnosing: {
		label: "Proses Diagnosa",
		badge: "bg-[#E6F4FF] text-[#006DEA]"
	},
	in_progress: {
		label: "Sedang Dikerjakan",
		badge: "bg-[#E6F4FF] text-[#006DEA]"
	},
	completed: {
		label: "Selesai",
		badge: "bg-[#E2EEDB] text-[#1C832A]"
	},
	cancelled: {
		label: "Dibatalkan",
		badge: "bg-[#FFE6E6] text-[#D33534]"
	}
};
var SERVICE_METHOD_LABELS = {
	workshop: "Datang ke Workshop",
	pickup: "Pickup Kurir",
	home_service: "Home Service"
};
function getInitials(name) {
	const parts = name.trim().split(/\s+/).filter(Boolean);
	if (parts.length === 0) return "M";
	if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
	return (parts[0][0] + parts[1][0]).toUpperCase();
}
function getOrderStep(status) {
	if (status === "completed") return 4;
	if (status === "shipped") return 3;
	if (status === "paid" || status === "processing") return 2;
	return 1;
}
function AccountDashboard({ orders, warranties, bookings = [], services = [], addresses, wishlistProducts, memberSince, capabilities = {
	can_check_orders: true,
	can_claim_warranties: true,
	can_book_service: true,
	is_staff: false
} }) {
	const { auth, store } = usePage().props;
	const defaultTab = capabilities.can_check_orders ? "orders" : capabilities.can_claim_warranties ? "warranties" : "bookings";
	const [tab, setTab] = useState(defaultTab);
	const [orderFilter, setOrderFilter] = useState("all");
	const [orderSearch, setOrderSearch] = useState("");
	const [claimWarrantyId, setClaimWarrantyId] = useState(null);
	const [showBookingForm, setShowBookingForm] = useState(false);
	const [showAddressForm, setShowAddressForm] = useState(false);
	const [destQuery, setDestQuery] = useState("");
	const [destinations, setDestinations] = useState([]);
	const claimForm = useForm({ issue_description: "" });
	const bookingForm = useForm({
		service_id: services[0] ? String(services[0].id) : "",
		customer_name: auth.user?.name || "",
		customer_phone: auth.user?.phone || auth.user?.default_address?.phone || "",
		customer_email: auth.user?.email || "",
		device_brand_model: "",
		service_method: "workshop",
		issue_description: ""
	});
	const profileForm = useForm({
		name: auth.user?.name || "",
		phone: auth.user?.phone || ""
	});
	const addressForm = useForm({
		label: "Rumah",
		recipient_name: auth.user?.name || "",
		phone: auth.user?.phone || "",
		province_name: "",
		city_name: "",
		district_name: "",
		postal_code: "",
		rajaongkir_destination_id: "",
		address_line: "",
		is_default: addresses.length === 0
	});
	useEffect(() => {
		if (tab !== "addresses" || destQuery.trim().length < 3) return;
		const timer = window.setTimeout(async () => {
			try {
				const res = await fetch(`/api/shipping/destinations?q=${encodeURIComponent(destQuery.trim())}`);
				if (res.ok) {
					const data = await res.json();
					setDestinations(data.destinations ?? []);
				}
			} catch {}
		}, 350);
		return () => window.clearTimeout(timer);
	}, [destQuery, tab]);
	const selectDestination = (dest) => {
		addressForm.setData((prev) => ({
			...prev,
			province_name: dest.province,
			city_name: dest.city,
			district_name: dest.district,
			postal_code: dest.postal_code || prev.postal_code,
			rajaongkir_destination_id: String(dest.id)
		}));
		setDestQuery(dest.label || `${dest.district}, ${dest.city}`);
		setDestinations([]);
	};
	const submitClaim = (e, warrantyId) => {
		e.preventDefault();
		claimForm.post(`/akun/garansi/${warrantyId}/klaim`, { onSuccess: () => {
			claimForm.reset();
			setClaimWarrantyId(null);
		} });
	};
	const submitBooking = (e) => {
		e.preventDefault();
		bookingForm.post("/layanan/booking", { onSuccess: () => {
			bookingForm.reset("device_brand_model", "issue_description");
			setShowBookingForm(false);
		} });
	};
	const submitProfile = (e) => {
		e.preventDefault();
		profileForm.patch("/akun/profil");
	};
	const submitAddress = (e) => {
		e.preventDefault();
		addressForm.post("/akun/alamat", { onSuccess: () => {
			addressForm.reset();
			setDestQuery("");
			setShowAddressForm(false);
		} });
	};
	const activeWarranties = useMemo(() => warranties.filter((w) => w.is_active), [warranties]);
	const allClaims = useMemo(() => warranties.flatMap((w) => w.claims.map((c) => ({
		...c,
		warranty_code: w.warranty_code,
		product_name: w.product_name
	}))), [warranties]);
	const activeBookings = useMemo(() => bookings.filter((b) => b.status !== "completed" && b.status !== "cancelled"), [bookings]);
	const completedBookings = useMemo(() => bookings.filter((b) => b.status === "completed" || b.status === "cancelled"), [bookings]);
	const shippedCount = useMemo(() => orders.filter((o) => o.status === "shipped").length, [orders]);
	const filteredOrders = useMemo(() => {
		const q = orderSearch.trim().toLowerCase();
		return orders.filter((o) => {
			if (orderFilter === "pending_payment" && o.status !== "pending_payment") return false;
			if (orderFilter === "processing" && !["paid", "processing"].includes(o.status)) return false;
			if (orderFilter === "shipped" && o.status !== "shipped") return false;
			if (orderFilter === "completed" && o.status !== "completed") return false;
			if (!q) return true;
			return o.order_number.toLowerCase().includes(q) || (o.tracking_number ?? "").toLowerCase().includes(q) || (o.first_item_name ?? "").toLowerCase().includes(q);
		});
	}, [
		orders,
		orderFilter,
		orderSearch
	]);
	const orderFilterCounts = useMemo(() => ({
		all: orders.length,
		pending_payment: orders.filter((o) => o.status === "pending_payment").length,
		processing: orders.filter((o) => ["paid", "processing"].includes(o.status)).length,
		shipped: orders.filter((o) => o.status === "shipped").length,
		completed: orders.filter((o) => o.status === "completed").length
	}), [orders]);
	const navItems = [];
	if (capabilities.can_check_orders) navItems.push({
		key: "orders",
		label: "Pesanan Saya",
		mobileLabel: "Pesanan",
		count: orders.length,
		icon: ShoppingBag
	});
	if (capabilities.can_claim_warranties) navItems.push({
		key: "warranties",
		label: "Garansi Saya",
		mobileLabel: "Garansi",
		count: warranties.length,
		icon: ShieldCheck
	});
	if (capabilities.can_book_service) navItems.push({
		key: "bookings",
		label: "Booking Servis",
		mobileLabel: "Servis",
		count: bookings.length,
		icon: Wrench
	});
	if (capabilities.is_staff || wishlistProducts.length > 0) navItems.push({
		key: "wishlist",
		label: "Wishlist",
		mobileLabel: "Wishlist",
		count: wishlistProducts.length,
		icon: Heart
	});
	navItems.push({
		key: "addresses",
		label: "Buku Alamat",
		mobileLabel: "Alamat",
		count: addresses.length,
		icon: MapPin
	});
	navItems.push({
		key: "profile",
		label: "Data Diri & Akun",
		mobileLabel: "Akun",
		icon: User
	});
	const activeTabTitle = navItems.find((i) => i.key === tab)?.label ?? "Dashboard Member";
	const csWhatsappUrl = buildWhatsappUrl(store.whatsapp, `Halo Andixi Laptop, saya ${auth.user?.name || "Member"} ingin konsultasi.`);
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Dashboard Member",
			description: "Kelola pesanan, garansi, booking servis, dan profil Anda."
		}), /* @__PURE__ */ jsx("div", {
			className: "min-h-screen bg-[#F7F8F9] pb-14",
			children: /* @__PURE__ */ jsxs("div", {
				className: "mx-auto max-w-[1200px] px-4 pt-5 sm:px-6",
				children: [
					/* @__PURE__ */ jsxs("nav", {
						className: "mb-4 flex items-center gap-2 text-xs text-[#797F85]",
						children: [
							/* @__PURE__ */ jsx(Link, {
								href: "/",
								className: "hover:text-[#006DEA]",
								children: "Beranda"
							}),
							/* @__PURE__ */ jsx("span", { children: "/" }),
							/* @__PURE__ */ jsx("span", {
								className: "font-semibold text-[#006DEA]",
								children: activeTabTitle
							})
						]
					}),
					/* @__PURE__ */ jsx("div", {
						className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 sm:p-6",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "flex items-center gap-4",
								children: [/* @__PURE__ */ jsx("div", {
									className: "flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-lg font-bold text-white sm:h-16 sm:w-16 sm:text-xl",
									children: getInitials(auth.user?.name || "Member")
								}), /* @__PURE__ */ jsxs("div", { children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex flex-wrap items-center gap-2",
										children: [/* @__PURE__ */ jsxs("h1", {
											className: "text-lg font-bold text-[#19222A] sm:text-xl",
											children: ["Halo, ", auth.user?.name]
										}), /* @__PURE__ */ jsxs("span", {
											className: "inline-flex items-center gap-1 rounded-full bg-[#E6F4FF] px-2.5 py-0.5 text-[11px] font-bold text-[#006DEA]",
											children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-3 w-3" }), capabilities.is_staff ? "Admin / Staf" : "Member Terverifikasi"]
										})]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "mt-1 flex flex-wrap items-center gap-2 text-xs text-[#797F85]",
										children: [/* @__PURE__ */ jsx("span", { children: auth.user?.email }), memberSince && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsx("span", { children: "•" }), /* @__PURE__ */ jsxs("span", { children: ["Bergabung sejak ", memberSince] })] })]
									}),
									capabilities.is_staff && /* @__PURE__ */ jsx("div", {
										className: "mt-2",
										children: /* @__PURE__ */ jsx("a", {
											href: "/admin",
											className: "inline-flex items-center gap-1.5 rounded-full bg-[#006DEA] px-3.5 py-1 text-[11px] font-bold text-white",
											children: "Buka Panel Admin"
										})
									})
								] })]
							}), /* @__PURE__ */ jsxs("div", {
								className: "grid grid-cols-3 gap-2.5 sm:gap-3",
								children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3",
										children: [/* @__PURE__ */ jsx("span", {
											className: "hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA] sm:flex",
											children: /* @__PURE__ */ jsx(Package, { className: "h-4 w-4" })
										}), /* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("div", {
												className: "text-[11px] text-[#797F85]",
												children: "Total Pesanan"
											}),
											/* @__PURE__ */ jsx("div", {
												className: "text-sm font-bold text-[#19222A] sm:text-base",
												children: orders.length
											}),
											shippedCount > 0 && /* @__PURE__ */ jsxs("div", {
												className: "text-[10px] font-semibold text-[#006DEA]",
												children: [shippedCount, " dikirim"]
											})
										] })]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3",
										children: [/* @__PURE__ */ jsx("span", {
											className: "hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E2EEDB] text-[#1C832A] sm:flex",
											children: /* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4" })
										}), /* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("div", {
												className: "text-[11px] text-[#797F85]",
												children: "Garansi Aktif"
											}),
											/* @__PURE__ */ jsx("div", {
												className: "text-sm font-bold text-[#19222A] sm:text-base",
												children: activeWarranties.length
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "text-[10px] font-semibold text-[#1C832A]",
												children: [warranties.length, " terdaftar"]
											})
										] })]
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3",
										children: [/* @__PURE__ */ jsx("span", {
											className: "hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFF3E0] text-[#E65100] sm:flex",
											children: /* @__PURE__ */ jsx(Wrench, { className: "h-4 w-4" })
										}), /* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("div", {
												className: "text-[11px] text-[#797F85]",
												children: "Booking Servis"
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "text-sm font-bold text-[#19222A] sm:text-base",
												children: [bookings.length, " Tiket"]
											}),
											activeBookings[0]?.scheduled_at && /* @__PURE__ */ jsx("div", {
												className: "truncate text-[10px] font-semibold text-[#E65100]",
												children: activeBookings[0].scheduled_at
											})
										] })]
									})
								]
							})]
						})
					}),
					/* @__PURE__ */ jsx("div", {
						className: "mt-4 grid grid-cols-3 gap-2 lg:hidden",
						children: navItems.map((item) => {
							const active = tab === item.key;
							return /* @__PURE__ */ jsx("button", {
								type: "button",
								onClick: () => setTab(item.key),
								className: `rounded-xl px-3 py-2 text-xs font-bold transition-colors ${active ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#19222A]"}`,
								children: item.mobileLabel
							}, item.key);
						})
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-6 grid gap-6 lg:grid-cols-[260px_1fr]",
						children: [/* @__PURE__ */ jsxs("aside", {
							className: "hidden space-y-4 lg:block",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "rounded-3xl border border-[#E3E8EE] bg-white p-3",
								children: [/* @__PURE__ */ jsx("div", {
									className: "space-y-1",
									children: navItems.map((item) => {
										const Icon = item.icon;
										const active = tab === item.key;
										return /* @__PURE__ */ jsxs("button", {
											type: "button",
											onClick: () => setTab(item.key),
											className: `flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-xs font-semibold transition-colors ${active ? "bg-[#E6F4FF] text-[#006DEA]" : "text-[#19222A] hover:bg-[#F7F8F9]"}`,
											children: [/* @__PURE__ */ jsxs("span", {
												className: "flex items-center gap-2.5",
												children: [/* @__PURE__ */ jsx(Icon, { className: "h-4 w-4" }), item.label]
											}), typeof item.count === "number" && /* @__PURE__ */ jsx("span", {
												className: `flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold ${active ? "bg-[#006DEA] text-white" : "bg-[#F1F4F7] text-[#797F85]"}`,
												children: item.count
											})]
										}, item.key);
									})
								}), /* @__PURE__ */ jsx("div", {
									className: "mt-2 border-t border-[#E3E8EE] pt-2",
									children: /* @__PURE__ */ jsxs("button", {
										type: "button",
										onClick: () => router.post("/keluar"),
										className: "flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-xs font-semibold text-[#D33534] hover:bg-[#FFF5F5]",
										children: [/* @__PURE__ */ jsx(LogOut, { className: "h-4 w-4" }), "Keluar"]
									})
								})]
							}), /* @__PURE__ */ jsxs("div", {
								className: "rounded-3xl bg-[#006DEA] p-5 text-white",
								children: [
									/* @__PURE__ */ jsx("div", {
										className: "text-sm font-bold",
										children: "Butuh Bantuan CS?"
									}),
									/* @__PURE__ */ jsx("p", {
										className: "mt-1.5 text-xs leading-relaxed text-white/90",
										children: "Konsultasi klaim garansi, cek resi, atau jadwal servis langsung via WhatsApp."
									}),
									/* @__PURE__ */ jsxs("a", {
										href: csWhatsappUrl,
										target: "_blank",
										rel: "noopener noreferrer",
										className: "mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#22C55E] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#16A34A]",
										children: [/* @__PURE__ */ jsx(MessageCircle, { className: "h-4 w-4" }), "Chat WhatsApp CS"]
									})
								]
							})]
						}), /* @__PURE__ */ jsxs("div", {
							className: "space-y-4",
							children: [
								tab === "orders" && capabilities.can_check_orders && /* @__PURE__ */ jsxs(Fragment, { children: [
									/* @__PURE__ */ jsxs("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-5",
										children: [/* @__PURE__ */ jsxs("div", {
											className: "flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between",
											children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
												className: "text-base font-bold text-[#19222A]",
												children: "Pesanan Saya"
											}), /* @__PURE__ */ jsx("p", {
												className: "text-xs text-[#797F85]",
												children: "Pantau status pesanan, resi pengiriman, dan garansi unit Anda"
											})] }), /* @__PURE__ */ jsxs("div", {
												className: "flex items-center gap-2",
												children: [/* @__PURE__ */ jsxs("div", {
													className: "relative flex-1 sm:w-56",
													children: [/* @__PURE__ */ jsx(Search, { className: "absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-[#797F85]" }), /* @__PURE__ */ jsx("input", {
														type: "text",
														value: orderSearch,
														onChange: (e) => setOrderSearch(e.target.value),
														placeholder: "Cari no. pesanan / resi...",
														className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] py-2 pr-3 pl-8 text-xs focus:border-[#006DEA] focus:bg-white focus:outline-none"
													})]
												}), /* @__PURE__ */ jsxs(Link, {
													href: "/lacak-pesanan",
													className: "inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#006DEA] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#0050BD]",
													children: [/* @__PURE__ */ jsx(Truck, { className: "h-3.5 w-3.5" }), "Lacak Resi"]
												})]
											})]
										}), /* @__PURE__ */ jsx("div", {
											className: "mt-4 flex flex-wrap gap-2",
											children: [
												["all", `Semua (${orderFilterCounts.all})`],
												["pending_payment", `Menunggu Bayar (${orderFilterCounts.pending_payment})`],
												["processing", `Diproses (${orderFilterCounts.processing})`],
												["shipped", `Dikirim (${orderFilterCounts.shipped})`],
												["completed", `Selesai (${orderFilterCounts.completed})`]
											].map(([key, label]) => /* @__PURE__ */ jsx("button", {
												type: "button",
												onClick: () => setOrderFilter(key),
												className: `rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors ${orderFilter === key ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-[#F7F8F9] text-[#797F85] hover:text-[#19222A]"}`,
												children: label
											}, key))
										})]
									}),
									filteredOrders.length === 0 ? /* @__PURE__ */ jsx("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
										children: orders.length === 0 ? "Belum ada pesanan." : "Tidak ada pesanan yang sesuai filter."
									}) : filteredOrders.map((o) => {
										const step = getOrderStep(o.status);
										const isCompleted = o.status === "completed";
										const isCancelled = o.status === "cancelled";
										return /* @__PURE__ */ jsxs("div", {
											className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
											children: [
												/* @__PURE__ */ jsxs("div", {
													className: "flex flex-wrap items-center justify-between gap-2 border-b border-[#E3E8EE] pb-3",
													children: [/* @__PURE__ */ jsxs("div", {
														className: "flex flex-wrap items-center gap-2",
														children: [
															/* @__PURE__ */ jsx(FileText, { className: "h-4 w-4 text-[#006DEA]" }),
															/* @__PURE__ */ jsx("strong", {
																className: "text-sm text-[#19222A]",
																children: o.order_number
															}),
															/* @__PURE__ */ jsxs("span", {
																className: "text-[#797F85]",
																children: ["• ", o.created_at]
															})
														]
													}), /* @__PURE__ */ jsxs("div", {
														className: "flex flex-wrap items-center gap-2",
														children: [o.tracking_number && /* @__PURE__ */ jsxs("span", {
															className: "rounded-full bg-[#F7F8F9] px-3 py-1 text-[11px] font-medium text-[#797F85]",
															children: [
																o.courier_label || "Kurir",
																" •",
																" ",
																o.tracking_number
															]
														}), /* @__PURE__ */ jsx("span", {
															className: `rounded-full px-3 py-1 text-[11px] font-bold ${isCompleted ? "bg-[#E2EEDB] text-[#1C832A]" : isCancelled ? "bg-[#FFE6E6] text-[#D33534]" : "bg-[#E6F4FF] text-[#006DEA]"}`,
															children: o.status_label
														})]
													})]
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "mt-4 flex flex-wrap items-center justify-between gap-4",
													children: [/* @__PURE__ */ jsxs("div", {
														className: "flex items-center gap-3",
														children: [/* @__PURE__ */ jsx("span", {
															className: "flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#F7F8F9] text-[#006DEA]",
															children: /* @__PURE__ */ jsx(Laptop, { className: "h-5 w-5" })
														}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
															className: "text-sm font-bold text-[#19222A]",
															children: o.first_item_name || `Pesanan ${o.order_number}`
														}), /* @__PURE__ */ jsxs("div", {
															className: "mt-0.5 text-[#797F85]",
															children: [o.items_count, " unit"]
														})] })]
													}), /* @__PURE__ */ jsxs("div", {
														className: "text-right",
														children: [/* @__PURE__ */ jsx("div", {
															className: "text-[11px] text-[#797F85]",
															children: "Total Belanja"
														}), /* @__PURE__ */ jsx("div", {
															className: "text-base font-bold text-[#19222A]",
															children: formatRupiah(o.grand_total)
														})]
													})]
												}),
												!isCancelled && !isCompleted && /* @__PURE__ */ jsx("div", {
													className: "mt-4 hidden grid-cols-4 gap-2 rounded-2xl bg-[#F7F8F9] p-3 sm:grid",
													children: [
														[1, "Dibayar"],
														[2, "QC & Packing"],
														[3, "Sedang Dikirim"],
														[4, "Pesanan Selesai"]
													].map(([idx, label]) => {
														const num = idx;
														const done = step > num;
														const current = step === num;
														return /* @__PURE__ */ jsxs("div", {
															className: "flex items-center gap-2 text-[11px]",
															children: [/* @__PURE__ */ jsx("span", {
																className: `flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold ${done ? "bg-[#1C832A] text-white" : current ? "bg-[#006DEA] text-white" : "bg-[#E3E8EE] text-[#797F85]"}`,
																children: done ? /* @__PURE__ */ jsx(Check, { className: "h-3 w-3" }) : num
															}), /* @__PURE__ */ jsx("span", {
																className: current ? "font-bold text-[#006DEA]" : done ? "font-semibold text-[#19222A]" : "text-[#797F85]",
																children: label
															})]
														}, num);
													})
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "mt-4 flex flex-wrap items-center justify-between gap-2 pt-1",
													children: [/* @__PURE__ */ jsx("span", {
														className: "text-[11px] font-medium text-[#797F85]",
														children: isCompleted ? "Pesanan selesai" : "Pantau status terbaru pesanan"
													}), /* @__PURE__ */ jsxs("div", {
														className: "flex flex-wrap items-center gap-2",
														children: [
															o.tracking_number && /* @__PURE__ */ jsx(Link, {
																href: `/lacak-pesanan?order_number=${encodeURIComponent(o.order_number)}`,
																className: "rounded-xl bg-[#E6F4FF] px-3.5 py-2 font-bold text-[#006DEA] hover:bg-[#DCEFFF]",
																children: "Lacak Pengiriman"
															}),
															isCompleted && /* @__PURE__ */ jsx("a", {
																href: `/pesanan/${o.order_number}/invoice`,
																className: "rounded-xl border border-[#E3E8EE] px-3.5 py-2 font-semibold text-[#19222A] hover:bg-[#F7F8F9]",
																children: "Unduh Invoice"
															}),
															/* @__PURE__ */ jsx(Link, {
																href: `/pesanan/${o.order_number}`,
																className: "rounded-xl bg-[#006DEA] px-4 py-2 font-bold text-white hover:bg-[#0050BD]",
																children: "Detail Pesanan"
															})
														]
													})]
												})
											]
										}, o.order_number);
									}),
									/* @__PURE__ */ jsxs("div", {
										className: "grid gap-4 md:grid-cols-2",
										children: [capabilities.can_claim_warranties && /* @__PURE__ */ jsxs("div", {
											className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
											children: [/* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between",
												children: [/* @__PURE__ */ jsx("h3", {
													className: "text-sm font-bold text-[#19222A]",
													children: "Garansi Terdaftar"
												}), /* @__PURE__ */ jsx("button", {
													type: "button",
													onClick: () => setTab("warranties"),
													className: "font-bold text-[#006DEA] hover:underline",
													children: "Lihat Semua →"
												})]
											}), /* @__PURE__ */ jsx("div", {
												className: "mt-3 space-y-2.5",
												children: warranties.length === 0 ? /* @__PURE__ */ jsx("div", {
													className: "rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]",
													children: "Belum ada garansi terdaftar."
												}) : warranties.slice(0, 3).map((w) => /* @__PURE__ */ jsxs("div", {
													className: "flex items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-3.5 py-3",
													children: [/* @__PURE__ */ jsxs("div", {
														className: "min-w-0",
														children: [/* @__PURE__ */ jsx("div", {
															className: "truncate font-bold text-[#19222A]",
															children: w.product_name
														}), /* @__PURE__ */ jsxs("div", {
															className: "mt-0.5 text-[11px] text-[#797F85]",
															children: [
																w.warranty_code && /* @__PURE__ */ jsxs("span", { children: [w.warranty_code, " • "] }),
																w.source_label,
																" • s.d. ",
																w.ends_at
															]
														})]
													}), /* @__PURE__ */ jsx("span", {
														className: `shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold ${w.is_active ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
														children: w.status_label
													})]
												}, w.id))
											})]
										}), capabilities.can_book_service && /* @__PURE__ */ jsxs("div", {
											className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
											children: [/* @__PURE__ */ jsxs("div", {
												className: "flex items-center justify-between",
												children: [/* @__PURE__ */ jsx("h3", {
													className: "text-sm font-bold text-[#19222A]",
													children: "Booking Servis Aktif"
												}), /* @__PURE__ */ jsx("button", {
													type: "button",
													onClick: () => {
														setTab("bookings");
														setShowBookingForm(true);
													},
													className: "font-bold text-[#006DEA] hover:underline",
													children: "+ Buat Booking"
												})]
											}), /* @__PURE__ */ jsx("div", {
												className: "mt-3 space-y-2.5",
												children: activeBookings.length === 0 ? /* @__PURE__ */ jsx("div", {
													className: "rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]",
													children: "Belum ada booking servis aktif."
												}) : activeBookings.slice(0, 3).map((b) => {
													const st = BOOKING_STATUS_LABELS[b.status] ?? {
														label: b.status,
														badge: "bg-[#E6F4FF] text-[#006DEA]"
													};
													return /* @__PURE__ */ jsxs("div", {
														className: "rounded-2xl bg-[#F7F8F9] px-3.5 py-3",
														children: [
															/* @__PURE__ */ jsxs("div", {
																className: "flex items-center justify-between gap-2",
																children: [/* @__PURE__ */ jsx("span", {
																	className: "font-bold text-[#006DEA]",
																	children: b.booking_code
																}), /* @__PURE__ */ jsx("span", {
																	className: `rounded-full px-2.5 py-0.5 text-[10px] font-bold ${st.badge}`,
																	children: st.label
																})]
															}),
															/* @__PURE__ */ jsxs("div", {
																className: "mt-1 font-bold text-[#19222A]",
																children: [b.device_brand_model, b.service_title && ` — ${b.service_title}`]
															}),
															/* @__PURE__ */ jsx("div", {
																className: "mt-0.5 text-[11px] text-[#797F85]",
																children: b.scheduled_at ? `Jadwal: ${b.scheduled_at}` : SERVICE_METHOD_LABELS[b.service_method] || b.service_method
															})
														]
													}, b.booking_code);
												})
											})]
										})]
									})
								] }),
								tab === "warranties" && capabilities.can_claim_warranties && /* @__PURE__ */ jsxs(Fragment, { children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5",
										children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
											className: "text-base font-bold text-[#19222A]",
											children: "Garansi Saya"
										}), /* @__PURE__ */ jsx("p", {
											className: "text-xs text-[#797F85]",
											children: "Kelola garansi produk maupun layanan terdaftar dan ajukan klaim garansi resmi atau toko"
										})] }), /* @__PURE__ */ jsxs(Link, {
											href: "/cek-garansi",
											className: "inline-flex items-center gap-1.5 rounded-xl bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA] hover:bg-[#DCEFFF]",
											children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-4 w-4" }), " Cek Garansi Lain"]
										})]
									}),
									warranties.length === 0 ? /* @__PURE__ */ jsx("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
										children: "Belum ada garansi terdaftar."
									}) : warranties.map((w) => /* @__PURE__ */ jsxs("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [
											/* @__PURE__ */ jsxs("div", {
												className: "flex flex-wrap items-start justify-between gap-3",
												children: [/* @__PURE__ */ jsxs("div", {
													className: "flex items-start gap-3",
													children: [/* @__PURE__ */ jsx("span", {
														className: "flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#F7F8F9] text-[#006DEA]",
														children: /* @__PURE__ */ jsx(ShieldCheck, { className: "h-5 w-5" })
													}), /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
														className: "text-sm font-bold text-[#19222A]",
														children: w.product_name
													}), /* @__PURE__ */ jsxs("div", {
														className: "mt-0.5 text-[#797F85]",
														children: [w.warranty_code && /* @__PURE__ */ jsxs(Fragment, { children: [
															"ID Garansi:",
															" ",
															/* @__PURE__ */ jsx("strong", {
																className: "text-[#19222A]",
																children: w.warranty_code
															}),
															" ",
															"•",
															" "
														] }), /* @__PURE__ */ jsxs("span", { children: ["Sumber: ", w.source_label || "Produk"] })]
													})] })]
												}), /* @__PURE__ */ jsxs("span", {
													className: `inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-bold ${w.is_active ? "bg-[#E2EEDB] text-[#1C832A]" : "bg-[#FFE6E6] text-[#D33534]"}`,
													children: [/* @__PURE__ */ jsx(Check, { className: "h-3 w-3" }), w.is_active ? "Garansi Aktif" : w.status_label]
												})]
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "mt-4 grid gap-3 rounded-2xl bg-[#F7F8F9] p-4 sm:grid-cols-4",
												children: [
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
														className: "text-[11px] text-[#797F85]",
														children: "Jenis Garansi"
													}), /* @__PURE__ */ jsx("div", {
														className: "mt-0.5 font-bold text-[#19222A]",
														children: w.warranty_type_label
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
														className: "text-[11px] text-[#797F85]",
														children: "Garansi Dibuat"
													}), /* @__PURE__ */ jsx("div", {
														className: "mt-0.5 font-bold text-[#19222A]",
														children: w.generated_at || w.starts_at || "-"
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
														className: "text-[11px] text-[#797F85]",
														children: "Berlaku Hingga"
													}), /* @__PURE__ */ jsxs("div", {
														className: "mt-0.5 font-bold text-[#19222A]",
														children: [
															w.starts_at,
															" – ",
															w.ends_at
														]
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
														className: "text-[11px] text-[#797F85]",
														children: "Pemakaian Garansi"
													}), /* @__PURE__ */ jsx("div", {
														className: "mt-0.5 font-bold text-[#19222A]",
														children: w.claims.length > 0 ? `Dipakai ${w.claims_count ?? w.claims.length}x` : "Belum pernah dipakai"
													})] })
												]
											}),
											w.claims.length > 0 && /* @__PURE__ */ jsx("div", {
												className: "mt-3 space-y-1.5 border-t border-[#E3E8EE] pt-3 text-[11px] text-[#797F85]",
												children: w.claims.map((c) => /* @__PURE__ */ jsxs("div", {
													className: "rounded-xl bg-[#F7F8F9] px-3 py-2",
													children: [
														/* @__PURE__ */ jsxs("div", {
															className: "flex flex-wrap items-center justify-between gap-2",
															children: [/* @__PURE__ */ jsxs("span", { children: [
																"Klaim",
																" ",
																/* @__PURE__ */ jsx("strong", {
																	className: "text-[#19222A]",
																	children: c.claim_number
																}),
																c.created_at && ` · Dipakai: ${c.created_at}`,
																c.resolved_at && ` · Selesai: ${c.resolved_at}`
															] }), /* @__PURE__ */ jsx("span", {
																className: "font-bold text-[#19222A]",
																children: c.status_label
															})]
														}),
														c.resolution_notes && /* @__PURE__ */ jsxs("div", {
															className: "mt-1 text-[#1C832A]",
															children: ["Penyelesaian: ", c.resolution_notes]
														}),
														c.rejection_reason && /* @__PURE__ */ jsxs("div", {
															className: "mt-1 text-[#D33534]",
															children: ["Alasan penolakan: ", c.rejection_reason]
														})
													]
												}, c.claim_number))
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "mt-4 flex flex-wrap items-center justify-between gap-3",
												children: [/* @__PURE__ */ jsx("span", {
													className: "text-[11px] text-[#797F85]",
													children: w.coverage_summary || "Simpan bukti transaksi & segel garansi tetap utuh untuk proses klaim cepat."
												}), w.is_active && /* @__PURE__ */ jsx("button", {
													type: "button",
													onClick: () => setClaimWarrantyId(claimWarrantyId === w.id ? null : w.id),
													className: "rounded-xl bg-[#006DEA] px-4 py-2 font-bold text-white hover:bg-[#0050BD]",
													children: "Ajukan Klaim"
												})]
											}),
											claimWarrantyId === w.id && /* @__PURE__ */ jsxs("form", {
												onSubmit: (e) => submitClaim(e, w.id),
												className: "mt-4 space-y-3 border-t border-[#E3E8EE] pt-4",
												children: [/* @__PURE__ */ jsx("textarea", {
													required: true,
													rows: 3,
													placeholder: "Jelaskan kendala perangkat atau layanan secara detail...",
													value: claimForm.data.issue_description,
													onChange: (e) => claimForm.setData("issue_description", e.target.value),
													className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-xs"
												}), /* @__PURE__ */ jsxs("div", {
													className: "flex justify-end gap-2",
													children: [/* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => setClaimWarrantyId(null),
														className: "rounded-xl border border-[#E3E8EE] px-4 py-2 font-semibold text-[#797F85]",
														children: "Batal"
													}), /* @__PURE__ */ jsx("button", {
														type: "submit",
														disabled: claimForm.processing,
														className: "rounded-xl bg-[#006DEA] px-5 py-2 font-bold text-white",
														children: claimForm.processing ? "Mengirim..." : "Kirim Klaim Garansi"
													})]
												})]
											})
										]
									}, w.id)),
									/* @__PURE__ */ jsxs("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [/* @__PURE__ */ jsx("h3", {
											className: "text-sm font-bold text-[#19222A]",
											children: "Riwayat Klaim Garansi"
										}), allClaims.length === 0 ? /* @__PURE__ */ jsxs("div", {
											className: "mt-3 flex items-center gap-2 rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]",
											children: [/* @__PURE__ */ jsx(Info, { className: "h-4 w-4 shrink-0 text-[#006DEA]" }), "Belum ada pengajuan klaim garansi. Semua unit dan layanan Anda dalam kondisi prima."]
										}) : /* @__PURE__ */ jsx("div", {
											className: "mt-3 space-y-2",
											children: allClaims.map((c) => /* @__PURE__ */ jsxs("div", {
												className: "flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3",
												children: [/* @__PURE__ */ jsxs("div", { children: [
													/* @__PURE__ */ jsx("strong", {
														className: "text-[#19222A]",
														children: c.claim_number
													}),
													" ",
													"• ",
													c.product_name,
													c.warranty_code && ` (${c.warranty_code})`,
													/* @__PURE__ */ jsxs("div", {
														className: "text-[11px] text-[#797F85]",
														children: ["Diajukan: ", c.created_at || "-"]
													})
												] }), /* @__PURE__ */ jsx("span", {
													className: "rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]",
													children: c.status_label
												})]
											}, c.claim_number))
										})]
									})
								] }),
								tab === "bookings" && capabilities.can_book_service && /* @__PURE__ */ jsxs(Fragment, { children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5",
										children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
											className: "text-base font-bold text-[#19222A]",
											children: "Booking Servis & Perawatan"
										}), /* @__PURE__ */ jsx("p", {
											className: "text-xs text-[#797F85]",
											children: "Jadwalkan servis laptop, upgrade SSD/RAM, atau pembersihan berkala di toko"
										})] }), /* @__PURE__ */ jsxs("button", {
											type: "button",
											onClick: () => setShowBookingForm((prev) => !prev),
											className: "inline-flex items-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white hover:bg-[#0050BD]",
											children: [/* @__PURE__ */ jsx(Plus, { className: "h-4 w-4" }), showBookingForm ? "Tutup Form" : "Buat Booking Baru"]
										})]
									}),
									showBookingForm && /* @__PURE__ */ jsxs("form", {
										onSubmit: submitBooking,
										className: "space-y-3 rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [
											/* @__PURE__ */ jsx("h3", {
												className: "text-sm font-bold text-[#19222A]",
												children: "Form Booking Servis"
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "grid gap-3 sm:grid-cols-2",
												children: [
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
														className: "text-[11px] font-semibold",
														children: "Pilih Layanan"
													}), /* @__PURE__ */ jsx("select", {
														required: true,
														value: bookingForm.data.service_id,
														onChange: (e) => bookingForm.setData("service_id", e.target.value),
														className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2",
														children: services.map((s) => /* @__PURE__ */ jsx("option", {
															value: s.id,
															children: s.title
														}, s.id))
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
														className: "text-[11px] font-semibold",
														children: "Metode Layanan"
													}), /* @__PURE__ */ jsxs("select", {
														value: bookingForm.data.service_method,
														onChange: (e) => bookingForm.setData("service_method", e.target.value),
														className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2",
														children: [
															/* @__PURE__ */ jsx("option", {
																value: "workshop",
																children: "Datang ke Workshop"
															}),
															/* @__PURE__ */ jsx("option", {
																value: "pickup",
																children: "Pickup Kurir"
															}),
															/* @__PURE__ */ jsx("option", {
																value: "home_service",
																children: "Home Service"
															})
														]
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
														className: "text-[11px] font-semibold",
														children: "Nama Pemesan"
													}), /* @__PURE__ */ jsx("input", {
														type: "text",
														required: true,
														value: bookingForm.data.customer_name,
														onChange: (e) => bookingForm.setData("customer_name", e.target.value),
														className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
													})] }),
													/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
														className: "text-[11px] font-semibold",
														children: "No. WhatsApp"
													}), /* @__PURE__ */ jsx("input", {
														type: "text",
														required: true,
														value: bookingForm.data.customer_phone,
														onChange: (e) => bookingForm.setData("customer_phone", e.target.value),
														className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
													})] })
												]
											}),
											/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
												className: "text-[11px] font-semibold",
												children: "Merek & Tipe Laptop"
											}), /* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												placeholder: "Mis. Lenovo ThinkPad T14 Gen 2",
												value: bookingForm.data.device_brand_model,
												onChange: (e) => bookingForm.setData("device_brand_model", e.target.value),
												className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
											})] }),
											/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
												className: "text-[11px] font-semibold",
												children: "Keluhan / Kebutuhan"
											}), /* @__PURE__ */ jsx("textarea", {
												required: true,
												rows: 3,
												placeholder: "Jelaskan keluhan laptop atau kebutuhan servis/upgrade...",
												value: bookingForm.data.issue_description,
												onChange: (e) => bookingForm.setData("issue_description", e.target.value),
												className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3"
											})] }),
											/* @__PURE__ */ jsx("div", {
												className: "flex justify-end",
												children: /* @__PURE__ */ jsx("button", {
													type: "submit",
													disabled: bookingForm.processing,
													className: "rounded-xl bg-[#006DEA] px-5 py-2.5 font-bold text-white",
													children: bookingForm.processing ? "Mengirim..." : "Kirim Booking Servis"
												})
											})
										]
									}),
									activeBookings.length === 0 ? /* @__PURE__ */ jsx("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
										children: "Belum ada booking servis aktif. Klik \"Buat Booking Baru\" untuk menjadwalkan servis."
									}) : activeBookings.map((b) => {
										const st = BOOKING_STATUS_LABELS[b.status] ?? {
											label: b.status,
											badge: "bg-[#E6F4FF] text-[#006DEA]"
										};
										const cost = b.final_cost || b.estimated_cost;
										return /* @__PURE__ */ jsxs("div", {
											className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
											children: [
												/* @__PURE__ */ jsxs("div", {
													className: "flex flex-wrap items-center justify-between gap-2",
													children: [/* @__PURE__ */ jsxs("div", {
														className: "flex items-center gap-2",
														children: [
															/* @__PURE__ */ jsx(Wrench, { className: "h-4 w-4 text-[#006DEA]" }),
															/* @__PURE__ */ jsxs("strong", {
																className: "text-sm text-[#19222A]",
																children: ["Tiket #", b.booking_code]
															}),
															/* @__PURE__ */ jsxs("span", {
																className: "text-[#797F85]",
																children: ["• Dibuat ", b.created_at]
															})
														]
													}), /* @__PURE__ */ jsx("span", {
														className: `rounded-full px-3 py-1 text-[11px] font-bold ${st.badge}`,
														children: st.label
													})]
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "mt-4 grid gap-3 rounded-2xl bg-[#F7F8F9] p-4 sm:grid-cols-4",
													children: [
														/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
															className: "text-[11px] text-[#797F85]",
															children: "Perangkat"
														}), /* @__PURE__ */ jsx("div", {
															className: "mt-0.5 font-bold text-[#19222A]",
															children: b.device_brand_model
														})] }),
														/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
															className: "text-[11px] text-[#797F85]",
															children: "Layanan"
														}), /* @__PURE__ */ jsx("div", {
															className: "mt-0.5 font-bold text-[#19222A]",
															children: b.service_title || "Servis Laptop"
														})] }),
														/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
															className: "text-[11px] text-[#797F85]",
															children: "Jadwal / Metode"
														}), /* @__PURE__ */ jsx("div", {
															className: "mt-0.5 font-bold text-[#19222A]",
															children: b.scheduled_at || SERVICE_METHOD_LABELS[b.service_method] || b.service_method
														})] }),
														/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
															className: "text-[11px] text-[#797F85]",
															children: "Estimasi Biaya"
														}), /* @__PURE__ */ jsx("div", {
															className: "mt-0.5 font-bold text-[#19222A]",
															children: cost ? formatRupiah(cost) : "Menunggu cek"
														})] })
													]
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "mt-4 flex flex-wrap items-center justify-between gap-2",
													children: [/* @__PURE__ */ jsxs("span", {
														className: "text-[11px] text-[#797F85]",
														children: [
															"Lokasi: ",
															store.name,
															" (",
															store.address,
															")"
														]
													}), /* @__PURE__ */ jsx("a", {
														href: buildWhatsappUrl(store.whatsapp, `Halo teknisi Andixi Laptop, saya ingin menanyakan tiket ${b.booking_code}.`),
														target: "_blank",
														rel: "noopener noreferrer",
														className: "rounded-xl bg-[#E6F4FF] px-4 py-2 font-bold text-[#006DEA] hover:bg-[#DCEFFF]",
														children: "Chat Teknisi"
													})]
												})
											]
										}, b.booking_code);
									}),
									completedBookings.length > 0 && /* @__PURE__ */ jsxs("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [/* @__PURE__ */ jsx("h3", {
											className: "text-sm font-bold text-[#19222A]",
											children: "Riwayat Servis Selesai"
										}), /* @__PURE__ */ jsx("div", {
											className: "mt-3 space-y-2.5",
											children: completedBookings.map((b) => {
												const st = BOOKING_STATUS_LABELS[b.status] ?? {
													label: b.status,
													badge: "bg-[#E2EEDB] text-[#1C832A]"
												};
												return /* @__PURE__ */ jsxs("div", {
													className: "flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3",
													children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
														className: "font-bold text-[#19222A]",
														children: [
															b.booking_code,
															" •",
															" ",
															b.service_title || "Servis",
															" —",
															" ",
															b.device_brand_model
														]
													}), /* @__PURE__ */ jsxs("div", {
														className: "mt-0.5 text-[11px] text-[#797F85]",
														children: ["Dibuat ", b.created_at]
													})] }), /* @__PURE__ */ jsx("span", {
														className: `rounded-full px-3 py-1 text-[11px] font-bold ${st.badge}`,
														children: st.label
													})]
												}, b.booking_code);
											})
										})]
									})
								] }),
								tab === "wishlist" && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsxs("div", {
									className: "flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5",
									children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("h2", {
										className: "text-base font-bold text-[#19222A]",
										children: [
											"Wishlist Saya (",
											wishlistProducts.length,
											")"
										]
									}), /* @__PURE__ */ jsx("p", {
										className: "text-xs text-[#797F85]",
										children: "Simpan laptop incaran Anda dan pantau ketersediaan stok terbaru"
									})] }), /* @__PURE__ */ jsx(Link, {
										href: "/toko",
										className: "rounded-xl bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA] hover:bg-[#DCEFFF]",
										children: "Jelajahi Katalog →"
									})]
								}), wishlistProducts.length === 0 ? /* @__PURE__ */ jsx("div", {
									className: "rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
									children: "Wishlist Anda masih kosong."
								}) : /* @__PURE__ */ jsx("div", {
									className: "grid gap-4 sm:grid-cols-2",
									children: wishlistProducts.map((p) => /* @__PURE__ */ jsx(ProductCard, { product: p }, p.id))
								})] }),
								tab === "addresses" && /* @__PURE__ */ jsxs(Fragment, { children: [
									/* @__PURE__ */ jsxs("div", {
										className: "flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5",
										children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("h2", {
											className: "text-base font-bold text-[#19222A]",
											children: [
												"Buku Alamat (",
												addresses.length,
												")"
											]
										}), /* @__PURE__ */ jsx("p", {
											className: "text-xs text-[#797F85]",
											children: "Kelola alamat pengiriman terverifikasi kecamatan & kode pos untuk checkout cepat"
										})] }), /* @__PURE__ */ jsxs("button", {
											type: "button",
											onClick: () => setShowAddressForm((prev) => !prev),
											className: "inline-flex items-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white hover:bg-[#0050BD]",
											children: [/* @__PURE__ */ jsx(Plus, { className: "h-4 w-4" }), showAddressForm ? "Tutup Form" : "Tambah Alamat"]
										})]
									}),
									showAddressForm && /* @__PURE__ */ jsxs("form", {
										onSubmit: submitAddress,
										className: "space-y-3 rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [
											/* @__PURE__ */ jsx("h3", {
												className: "text-sm font-bold text-[#19222A]",
												children: "Tambah Alamat Baru"
											}),
											/* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsx("label", {
													className: "text-[11px] font-semibold",
													children: "Cari Kecamatan / Kota (Opsional, untuk otomatis hitung ongkir)"
												}),
												/* @__PURE__ */ jsx("input", {
													type: "text",
													placeholder: "Ketik kecamatan atau kota...",
													value: destQuery,
													onChange: (e) => {
														const val = e.target.value;
														setDestQuery(val);
														if (val.trim().length < 3) setDestinations([]);
													},
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
												}),
												destinations.length > 0 && /* @__PURE__ */ jsx("div", {
													className: "mt-1 max-h-40 overflow-y-auto rounded-xl border border-[#E3E8EE] bg-white shadow",
													children: destinations.map((dest) => /* @__PURE__ */ jsx("button", {
														type: "button",
														onClick: () => selectDestination(dest),
														className: "block w-full px-3 py-2 text-left text-[11px] hover:bg-[#E6F4FF]",
														children: dest.label || `${dest.district}, ${dest.city}, ${dest.province}`
													}, dest.id))
												})
											] }),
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
														placeholder: "Kota",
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
												placeholder: "Alamat lengkap (jalan, RT/RW, patokan)",
												value: addressForm.data.address_line,
												onChange: (e) => addressForm.setData("address_line", e.target.value),
												className: "w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3"
											}),
											/* @__PURE__ */ jsx("div", {
												className: "flex justify-end",
												children: /* @__PURE__ */ jsx("button", {
													type: "submit",
													disabled: addressForm.processing,
													className: "rounded-xl bg-[#006DEA] px-5 py-2.5 font-bold text-white",
													children: addressForm.processing ? "Menyimpan..." : "Simpan Alamat"
												})
											})
										]
									}),
									addresses.length === 0 ? /* @__PURE__ */ jsx("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]",
										children: "Belum ada alamat tersimpan."
									}) : addresses.map((a) => /* @__PURE__ */ jsxs("div", {
										className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs",
										children: [
											/* @__PURE__ */ jsxs("div", {
												className: "flex flex-wrap items-center justify-between gap-2",
												children: [/* @__PURE__ */ jsxs("div", {
													className: "flex items-center gap-2",
													children: [
														/* @__PURE__ */ jsx(MapPin, { className: "h-4 w-4 text-[#006DEA]" }),
														/* @__PURE__ */ jsx("strong", {
															className: "text-sm text-[#19222A]",
															children: a.label
														}),
														a.is_default && /* @__PURE__ */ jsx("span", {
															className: "rounded-full bg-[#E6F4FF] px-2.5 py-0.5 text-[11px] font-bold text-[#006DEA]",
															children: "Alamat Utama"
														})
													]
												}), /* @__PURE__ */ jsxs("button", {
													type: "button",
													onClick: () => router.delete(`/akun/alamat/${a.id}`),
													className: "inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[#D33534] hover:bg-[#FFF5F5]",
													"aria-label": "Hapus alamat",
													children: [/* @__PURE__ */ jsx(Trash2, { className: "h-3.5 w-3.5" }), "Hapus"]
												})]
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "mt-2 font-bold text-[#19222A]",
												children: [
													a.recipient_name,
													" • ",
													a.phone
												]
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "mt-1 leading-relaxed text-[#797F85]",
												children: [
													a.address_line,
													/* @__PURE__ */ jsx("br", {}),
													"Kec. ",
													a.district_name,
													", ",
													a.city_name,
													", ",
													a.province_name,
													" ",
													a.postal_code
												]
											}),
											!a.is_default && /* @__PURE__ */ jsx("div", {
												className: "mt-3",
												children: /* @__PURE__ */ jsx("button", {
													type: "button",
													onClick: () => router.patch(`/akun/alamat/${a.id}/utama`),
													className: "rounded-xl bg-[#E6F4FF] px-3.5 py-1.5 font-bold text-[#006DEA] hover:bg-[#DCEFFF]",
													children: "Jadikan Utama"
												})
											})
										]
									}, a.id))
								] }),
								tab === "profile" && /* @__PURE__ */ jsxs(Fragment, { children: [/* @__PURE__ */ jsxs("form", {
									onSubmit: submitProfile,
									className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs sm:p-6",
									children: [
										/* @__PURE__ */ jsx("h2", {
											className: "text-base font-bold text-[#19222A]",
											children: "Data Diri & Kontak"
										}),
										/* @__PURE__ */ jsxs("div", {
											className: "mt-4 grid gap-4 sm:grid-cols-2",
											children: [
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
													className: "text-[11px] font-semibold text-[#797F85]",
													children: "Nama Lengkap"
												}), /* @__PURE__ */ jsx("input", {
													type: "text",
													required: true,
													value: profileForm.data.name,
													onChange: (e) => profileForm.setData("name", e.target.value),
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs font-medium text-[#19222A]"
												})] }),
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
													className: "text-[11px] font-semibold text-[#797F85]",
													children: "Email"
												}), /* @__PURE__ */ jsx("input", {
													type: "email",
													disabled: true,
													value: auth.user?.email || "",
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F1F4F7] px-3.5 py-2.5 text-xs text-[#797F85]"
												})] }),
												/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
													className: "text-[11px] font-semibold text-[#797F85]",
													children: "Nomor WhatsApp"
												}), /* @__PURE__ */ jsx("input", {
													type: "text",
													required: true,
													value: profileForm.data.phone,
													onChange: (e) => profileForm.setData("phone", e.target.value),
													className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs font-medium text-[#19222A]"
												})] })
											]
										}),
										/* @__PURE__ */ jsx("div", {
											className: "mt-5",
											children: /* @__PURE__ */ jsx("button", {
												type: "submit",
												disabled: profileForm.processing,
												className: "rounded-xl bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD]",
												children: profileForm.processing ? "Menyimpan..." : "Simpan Perubahan"
											})
										})
									]
								}), /* @__PURE__ */ jsxs("div", {
									className: "rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs sm:p-6",
									children: [/* @__PURE__ */ jsx("h3", {
										className: "text-sm font-bold text-[#19222A]",
										children: "Keamanan Akun & Notifikasi"
									}), /* @__PURE__ */ jsx("div", {
										className: "mt-3 space-y-2.5",
										children: /* @__PURE__ */ jsxs("div", {
											className: "flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3",
											children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
												className: "font-bold text-[#19222A]",
												children: "Notifikasi Email & WhatsApp Pesanan"
											}), /* @__PURE__ */ jsx("div", {
												className: "text-[11px] text-[#797F85]",
												children: "Terima update resi, garansi, dan jadwal servis otomatis"
											})] }), /* @__PURE__ */ jsx("span", {
												className: "rounded-full bg-[#E2EEDB] px-3 py-1 text-[11px] font-bold text-[#1C832A]",
												children: "Aktif"
											})]
										})
									})]
								})] })
							]
						})]
					})
				]
			})
		})]
	});
}
export { AccountDashboard as default };
