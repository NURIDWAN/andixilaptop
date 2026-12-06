import { Link, useForm, usePage } from "@inertiajs/react";
import { CheckCircle2, Cpu, Laptop, Play, Sparkles, Truck, Wrench } from "lucide-react";
import { useState } from "react";
import { t as HeroBanner } from "./HeroBanner-C0aS1Xli.js";
import { r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Services.tsx
var CATEGORY_ICON_MAP = {
	"Service Laptop": Wrench,
	"Service MacBook": Laptop,
	"Upgrade RAM & SSD": Cpu,
	"Home Service & Trade-In": Truck
};
function Services({ services, categories, cms }) {
	const { auth, store } = usePage().props;
	const [activeCategory, setActiveCategory] = useState("Semua Layanan");
	const tabs = ["Semua Layanan", ...categories];
	const bookingForm = useForm({
		service_id: services[0]?.id ? String(services[0].id) : "",
		customer_name: auth.user?.name || "",
		customer_phone: auth.user?.phone || auth.user?.default_address?.phone || "",
		customer_email: auth.user?.email || "",
		device_brand_model: "",
		service_method: "workshop",
		issue_description: ""
	});
	const filtered = activeCategory === "Semua Layanan" ? services : services.filter((s) => s.category === activeCategory);
	const pricingServices = services.filter((s) => s.show_in_pricing_table);
	const handleBookService = (e) => {
		e.preventDefault();
		bookingForm.post("/layanan/booking", {
			preserveScroll: true,
			onSuccess: () => bookingForm.reset("device_brand_model", "issue_description")
		});
	};
	const selectServiceForBooking = (serviceId) => {
		bookingForm.setData("service_id", String(serviceId));
		document.getElementById("booking-service-form")?.scrollIntoView({ behavior: "smooth" });
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "services",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: "Layanan Service, Upgrade RAM/SSD & Trade-In",
				description: `Service laptop & MacBook bergaransi, upgrade RAM & SSD NVMe instan, deep cleaning, serta tukar tambah di workshop ${store.name}.`
			}),
			/* @__PURE__ */ jsxs(HeroBanner, {
				imageSrc: cms.hero_image,
				imageAlt: `Layanan Service dan Upgrade ${store.name}`,
				children: [
					/* @__PURE__ */ jsxs("span", {
						className: "inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur",
						children: [/* @__PURE__ */ jsx(Wrench, { className: "h-3.5 w-3.5" }), cms.hero_badge]
					}),
					/* @__PURE__ */ jsx("h1", {
						className: "mt-4 text-3xl font-bold text-white sm:text-4xl",
						children: cms.hero_title
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-3 text-sm leading-relaxed text-[#E6F4FF]",
						children: cms.hero_subtitle
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-6 flex flex-wrap items-center gap-4",
						children: [/* @__PURE__ */ jsx("a", {
							href: "#booking-service-form",
							className: "rounded-full bg-[#0A1E5C] px-6 py-3 text-xs font-bold text-white hover:bg-[#001440]",
							children: "Booking Service"
						}), /* @__PURE__ */ jsxs("a", {
							href: buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya ingin tanya estimasi biaya service/upgrade.`),
							target: "_blank",
							rel: "noopener noreferrer",
							className: "inline-flex items-center gap-2 rounded-full bg-white/15 px-5 py-3 text-xs font-semibold text-white hover:bg-white/25",
							children: [/* @__PURE__ */ jsx(Play, { className: "h-3.5 w-3.5 fill-current" }), "Tanya Estimasi Biaya →"]
						})]
					}),
					cms.hero_trust && /* @__PURE__ */ jsxs("div", {
						className: "mt-5 inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-[#19222A] shadow-sm",
						children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-4 w-4 text-[#1C832A]" }), cms.hero_trust]
					})
				]
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-10 sm:px-6",
				children: [/* @__PURE__ */ jsx("div", {
					className: "flex flex-wrap gap-3 border-b border-[#E3E8EE] pb-3",
					children: tabs.map((tab) => /* @__PURE__ */ jsx("button", {
						type: "button",
						onClick: () => setActiveCategory(tab),
						className: `rounded-full px-4 py-1.5 text-xs font-semibold transition ${activeCategory === tab ? "bg-[#006DEA] text-white" : "text-[#797F85] hover:bg-[#E6F4FF] hover:text-[#006DEA]"}`,
						children: tab
					}, tab))
				}), /* @__PURE__ */ jsx("div", {
					className: "mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3",
					children: filtered.map((srv) => {
						const Icon = CATEGORY_ICON_MAP[srv.category] ?? Sparkles;
						return /* @__PURE__ */ jsxs("div", {
							className: "flex flex-col rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex items-center justify-between",
									children: [/* @__PURE__ */ jsx("span", {
										className: "flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]",
										children: /* @__PURE__ */ jsx(Icon, { className: "h-5 w-5" })
									}), srv.badge && /* @__PURE__ */ jsx("span", {
										className: "rounded-full bg-[#E2EEDB] px-3 py-1 text-[11px] font-bold text-[#1C832A]",
										children: srv.badge
									})]
								}),
								/* @__PURE__ */ jsx("h2", {
									className: "mt-4 text-base font-bold text-[#19222A]",
									children: srv.title
								}),
								/* @__PURE__ */ jsx("p", {
									className: "mt-2 flex-1 text-xs leading-relaxed text-[#797F85]",
									children: srv.description
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-5 flex items-center justify-between border-t border-[#E3E8EE] pt-4",
									children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
										className: "text-sm font-bold text-[#006DEA]",
										children: srv.price_label || "Hubungi Teknisi"
									}), srv.estimated_duration && /* @__PURE__ */ jsxs("div", {
										className: "text-[11px] text-[#797F85]",
										children: ["Estimasi: ", srv.estimated_duration]
									})] }), /* @__PURE__ */ jsx("button", {
										type: "button",
										onClick: () => selectServiceForBooking(srv.id),
										className: "rounded-full border border-[#006DEA] px-4 py-1.5 text-xs font-semibold text-[#006DEA] hover:bg-[#006DEA] hover:text-white",
										children: "Pesan Layanan"
									})]
								})
							]
						}, srv.id);
					})
				})]
			}),
			cms.workflow_steps.length > 0 && /* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-6 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "rounded-3xl bg-[#E1F1FF] p-6 sm:p-8",
					children: [/* @__PURE__ */ jsxs("h2", {
						className: "text-xl font-bold text-[#19222A]",
						children: [
							cms.workflow_title,
							" di ",
							store.name
						]
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
						children: cms.workflow_steps.map((step) => /* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl bg-white p-5",
							children: [
								/* @__PURE__ */ jsx("div", {
									className: "text-lg font-bold text-[#006DEA]",
									children: step.number
								}),
								/* @__PURE__ */ jsx("h3", {
									className: "mt-2 text-sm font-bold text-[#19222A]",
									children: step.title
								}),
								/* @__PURE__ */ jsx("p", {
									className: "mt-1.5 text-xs leading-relaxed text-[#797F85]",
									children: step.description
								})
							]
						}, step.number))
					})]
				})
			}),
			pricingServices.length > 0 && /* @__PURE__ */ jsx("section", {
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap items-center justify-between gap-2",
						children: [/* @__PURE__ */ jsx("h2", {
							className: "text-lg font-bold text-[#19222A]",
							children: cms.pricing_title
						}), cms.pricing_note && /* @__PURE__ */ jsx("span", {
							className: "text-[11px] text-[#797F85]",
							children: cms.pricing_note
						})]
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-4 overflow-x-auto",
						children: /* @__PURE__ */ jsxs("table", {
							className: "w-full text-left text-xs",
							children: [/* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", {
								className: "border-b border-[#E3E8EE] text-[#797F85]",
								children: [
									/* @__PURE__ */ jsx("th", {
										className: "py-3 pr-4 font-semibold",
										children: "JENIS LAYANAN / PERBAIKAN"
									}),
									/* @__PURE__ */ jsx("th", {
										className: "py-3 pr-4 font-semibold",
										children: "ESTIMASI WAKTU"
									}),
									/* @__PURE__ */ jsx("th", {
										className: "py-3 pr-4 font-semibold",
										children: "BIAYA MULAI DARI"
									}),
									/* @__PURE__ */ jsx("th", {
										className: "py-3 font-semibold",
										children: "GARANSI"
									})
								]
							}) }), /* @__PURE__ */ jsx("tbody", {
								className: "divide-y divide-[#E3E8EE]",
								children: pricingServices.map((srv) => /* @__PURE__ */ jsxs("tr", { children: [
									/* @__PURE__ */ jsx("td", {
										className: "py-3 pr-4 font-medium text-[#19222A]",
										children: srv.title
									}),
									/* @__PURE__ */ jsx("td", {
										className: "py-3 pr-4 text-[#797F85]",
										children: srv.estimated_duration || "-"
									}),
									/* @__PURE__ */ jsx("td", {
										className: "py-3 pr-4 font-bold text-[#006DEA]",
										children: srv.price_label || "-"
									}),
									/* @__PURE__ */ jsx("td", {
										className: "py-3 text-[#19222A]",
										children: srv.warranty_label || srv.badge || "-"
									})
								] }, srv.id))
							})]
						})
					})]
				})
			}),
			/* @__PURE__ */ jsx("section", {
				id: "booking-service-form",
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: /* @__PURE__ */ jsxs("div", {
					className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "flex flex-wrap items-center justify-between gap-4",
						children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("h2", {
							className: "text-xl font-bold text-[#19222A]",
							children: "Form Booking Antrean Service"
						}), /* @__PURE__ */ jsx("p", {
							className: "mt-1 text-xs text-[#797F85]",
							children: "Dapatkan kode booking langsung untuk penanganan prioritas di workshop kami."
						})] }), /* @__PURE__ */ jsx(Link, {
							href: "/kontak",
							className: "text-xs font-semibold text-[#006DEA] hover:underline",
							children: "Lihat Alamat & Peta Workshop →"
						})]
					}), /* @__PURE__ */ jsxs("form", {
						onSubmit: handleBookService,
						className: "mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2",
						children: [
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Pilih Layanan"
							}), /* @__PURE__ */ jsxs("select", {
								value: bookingForm.data.service_id,
								onChange: (e) => bookingForm.setData("service_id", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs",
								children: [/* @__PURE__ */ jsx("option", {
									value: "",
									children: "Diagnosa / Konsultasi Umum"
								}), services.map((srv) => /* @__PURE__ */ jsxs("option", {
									value: srv.id,
									children: [
										srv.title,
										" (",
										srv.price_label,
										")"
									]
								}, srv.id))]
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Metode Layanan"
							}), /* @__PURE__ */ jsxs("select", {
								value: bookingForm.data.service_method,
								onChange: (e) => bookingForm.setData("service_method", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs",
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
								className: "text-xs font-semibold text-[#19222A]",
								children: "Nama Lengkap"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: bookingForm.data.customer_name,
								onChange: (e) => bookingForm.setData("customer_name", e.target.value),
								placeholder: "Nama Anda",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Nomor WhatsApp"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: bookingForm.data.customer_phone,
								onChange: (e) => bookingForm.setData("customer_phone", e.target.value),
								placeholder: "0812-xxxx-xxxx",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Merek & Tipe Laptop / MacBook"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: bookingForm.data.device_brand_model,
								onChange: (e) => bookingForm.setData("device_brand_model", e.target.value),
								placeholder: "Contoh: MacBook Pro M1 / ThinkPad T14",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold text-[#19222A]",
								children: "Email (Opsional)"
							}), /* @__PURE__ */ jsx("input", {
								type: "email",
								value: bookingForm.data.customer_email,
								onChange: (e) => bookingForm.setData("customer_email", e.target.value),
								placeholder: "nama@email.com",
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("div", {
								className: "sm:col-span-2",
								children: [/* @__PURE__ */ jsx("label", {
									className: "text-xs font-semibold text-[#19222A]",
									children: "Keluhan / Kebutuhan Upgrade"
								}), /* @__PURE__ */ jsx("textarea", {
									required: true,
									rows: 3,
									value: bookingForm.data.issue_description,
									onChange: (e) => bookingForm.setData("issue_description", e.target.value),
									placeholder: "Jelaskan kendala perangkat atau komponen yang ingin di-upgrade...",
									className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
								})]
							}),
							/* @__PURE__ */ jsx("div", {
								className: "sm:col-span-2",
								children: /* @__PURE__ */ jsx("button", {
									type: "submit",
									disabled: bookingForm.processing,
									className: "rounded-full bg-[#006DEA] px-7 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60",
									children: bookingForm.processing ? "Mengirim Booking..." : "Kirim Booking Service"
								})
							})
						]
					})]
				})
			})
		]
	});
}
export { Services as default };
