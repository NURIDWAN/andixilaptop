import { useForm, usePage } from "@inertiajs/react";
import { CheckCircle2, Clock, Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import { n as WhatsAppIcon, r as buildWhatsappUrl, s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Contact.tsx
function Contact({ faqs, cms, prefillSubject = "" }) {
	const { auth, store } = usePage().props;
	const form = useForm({
		name: auth.user?.name || "",
		phone: auth.user?.phone || auth.user?.default_address?.phone || "",
		email: auth.user?.email || "",
		subject: prefillSubject,
		service_method: "Datang ke Workshop",
		message: ""
	});
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/kontak", {
			preserveScroll: true,
			onSuccess: () => form.reset()
		});
	};
	const whatsappHref = buildWhatsappUrl(store.whatsapp, `Halo ${store.name}, saya ${form.data.name || "[Nama]"} (${form.data.service_method}). Kebutuhan: ${form.data.subject || "Service / Beli Laptop"}. Detail: ${form.data.message || "-"}`);
	const jsonLd = {
		"@context": "https://schema.org",
		"@type": "ComputerStore",
		name: store.name,
		telephone: store.phone,
		email: store.email,
		address: {
			"@type": "PostalAddress",
			streetAddress: store.address,
			addressCountry: "ID"
		},
		openingHours: store.opening_hours
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "contact",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: "Kontak & Lokasi Workshop",
				description: `Alamat workshop, jam operasional, formulir booking service & konsultasi, serta kontak resmi ${store.name}.`,
				jsonLd
			}),
			/* @__PURE__ */ jsx("section", {
				className: "hero-gradient py-12 text-white",
				children: /* @__PURE__ */ jsxs("div", {
					className: "mx-auto grid max-w-[1200px] grid-cols-1 items-center gap-6 px-4 sm:px-6 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "lg:col-span-8",
						children: [
							/* @__PURE__ */ jsxs("span", {
								className: "inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase",
								children: [/* @__PURE__ */ jsx(MessageCircle, { className: "h-3.5 w-3.5" }), cms.hero_badge]
							}),
							/* @__PURE__ */ jsx("h1", {
								className: "mt-3 text-3xl font-bold sm:text-4xl",
								children: cms.hero_title
							}),
							/* @__PURE__ */ jsx("p", {
								className: "mt-2.5 max-w-2xl text-sm text-[#E6F4FF]",
								children: cms.hero_subtitle
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl bg-white p-5 text-[#19222A] shadow-lg lg:col-span-4",
						children: [
							/* @__PURE__ */ jsx("div", {
								className: "text-xs font-semibold text-[#797F85]",
								children: "Fast Response WhatsApp"
							}),
							/* @__PURE__ */ jsx("a", {
								href: buildWhatsappUrl(store.whatsapp, "Halo Andixi Laptop, saya butuh bantuan."),
								target: "_blank",
								rel: "noopener noreferrer",
								className: "mt-1 block text-2xl font-bold text-[#006DEA] hover:underline",
								children: store.phone
							}),
							/* @__PURE__ */ jsxs("div", {
								className: "mt-1 text-[11px] text-[#797F85]",
								children: ["Balasan cepat di jam operasional · ", store.opening_hours]
							})
						]
					})]
				})
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-8 sm:px-6",
				children: [
					/* @__PURE__ */ jsx("div", {
						className: "grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4",
						children: [
							{
								icon: Phone,
								label: "WhatsApp & Telepon",
								value: store.phone,
								sub: cms.whatsapp_note
							},
							{
								icon: MapPin,
								label: "Lokasi Workshop",
								value: store.address,
								sub: cms.address_note
							},
							{
								icon: Clock,
								label: "Jam Operasional",
								value: store.opening_hours,
								sub: cms.hours_note
							},
							{
								icon: Mail,
								label: "Email & B2B Corporate",
								value: store.email,
								sub: cms.email_note
							}
						].map((card) => {
							const Icon = card.icon;
							return /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
								children: [
									/* @__PURE__ */ jsx("span", {
										className: "flex h-9 w-9 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]",
										children: /* @__PURE__ */ jsx(Icon, { className: "h-4 w-4" })
									}),
									/* @__PURE__ */ jsx("div", {
										className: "mt-3 text-[11px] text-[#797F85]",
										children: card.label
									}),
									/* @__PURE__ */ jsx("div", {
										className: "mt-0.5 text-sm font-bold text-[#19222A]",
										children: card.value
									}),
									/* @__PURE__ */ jsx("div", {
										className: "mt-1 text-[11px] text-[#797F85]",
										children: card.sub
									})
								]
							}, card.label);
						})
					}),
					/* @__PURE__ */ jsxs("div", {
						className: "mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12",
						children: [/* @__PURE__ */ jsxs("form", {
							onSubmit: handleSubmit,
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-6",
							children: [
								/* @__PURE__ */ jsx("h2", {
									className: "text-lg font-bold text-[#19222A]",
									children: "Form Booking Service & Konsultasi"
								}),
								/* @__PURE__ */ jsx("p", {
									className: "mt-1 text-xs text-[#797F85]",
									children: "Isi detail perangkat Anda untuk mendapatkan estimasi biaya awal & jadwal antrean."
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2",
									children: [
										/* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("label", {
												className: "text-xs font-semibold text-[#19222A]",
												children: "Nama Lengkap"
											}),
											/* @__PURE__ */ jsx("input", {
												type: "text",
												required: true,
												value: form.data.name,
												onChange: (e) => form.setData("name", e.target.value),
												placeholder: "Contoh: Raka Nuridwan",
												className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
											}),
											form.errors.name && /* @__PURE__ */ jsx("p", {
												className: "mt-1 text-[11px] text-[#D33534]",
												children: form.errors.name
											})
										] }),
										/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
											className: "text-xs font-semibold text-[#19222A]",
											children: "Nomor WhatsApp"
										}), /* @__PURE__ */ jsx("input", {
											type: "text",
											required: true,
											value: form.data.phone,
											onChange: (e) => form.setData("phone", e.target.value),
											placeholder: "0812-xxxx-xxxx",
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
										})] }),
										/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
											className: "text-xs font-semibold text-[#19222A]",
											children: "Email (Opsional)"
										}), /* @__PURE__ */ jsx("input", {
											type: "email",
											value: form.data.email,
											onChange: (e) => form.setData("email", e.target.value),
											placeholder: "nama@email.com",
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
										})] }),
										/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
											className: "text-xs font-semibold text-[#19222A]",
											children: "Merek / Jenis Kebutuhan"
										}), /* @__PURE__ */ jsx("input", {
											type: "text",
											required: true,
											value: form.data.subject,
											onChange: (e) => form.setData("subject", e.target.value),
											placeholder: "ThinkPad / Service / Beli",
											className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
										})] })
									]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4",
									children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Metode Layanan"
									}), /* @__PURE__ */ jsx("div", {
										className: "mt-2 flex flex-wrap gap-2",
										children: [
											"Datang ke Workshop",
											"Pickup Kurir",
											"Home Service"
										].map((m) => /* @__PURE__ */ jsx("button", {
											type: "button",
											onClick: () => form.setData("service_method", m),
											className: `rounded-full px-4 py-1.5 text-xs font-semibold transition ${form.data.service_method === m ? "bg-[#006DEA] text-white" : "border border-[#E3E8EE] bg-white text-[#797F85]"}`,
											children: m
										}, m))
									})]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4",
									children: [/* @__PURE__ */ jsx("label", {
										className: "text-xs font-semibold text-[#19222A]",
										children: "Keluhan / Pesan Detail"
									}), /* @__PURE__ */ jsx("textarea", {
										required: true,
										rows: 4,
										value: form.data.message,
										onChange: (e) => form.setData("message", e.target.value),
										placeholder: "Ceritakan kendala atau tipe laptop yang Anda cari...",
										className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
									})]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-5 flex flex-col gap-2.5 sm:flex-row",
									children: [/* @__PURE__ */ jsx("button", {
										type: "submit",
										disabled: form.processing,
										className: "flex-1 rounded-full bg-[#006DEA] px-5 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60",
										children: form.processing ? "Mengirim..." : "Kirim Pesan ke Workshop"
									}), /* @__PURE__ */ jsxs("a", {
										href: whatsappHref,
										target: "_blank",
										rel: "noopener noreferrer",
										className: "inline-flex items-center justify-center gap-1.5 rounded-full border border-[#1C832A] px-5 py-3 text-center text-xs font-bold text-[#1C832A] hover:bg-[#E2EEDB]",
										children: [/* @__PURE__ */ jsx(WhatsAppIcon, { className: "h-4 w-4" }), "Lanjut via WhatsApp →"]
									})]
								})
							]
						}), /* @__PURE__ */ jsxs("div", {
							className: "space-y-4 lg:col-span-6",
							children: [/* @__PURE__ */ jsxs("div", {
								className: "overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white p-5",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex items-center justify-between",
									children: [/* @__PURE__ */ jsx("h2", {
										className: "text-base font-bold text-[#19222A]",
										children: "Peta Lokasi Workshop"
									}), store.maps_embed_url && /* @__PURE__ */ jsx("a", {
										href: store.maps_embed_url,
										target: "_blank",
										rel: "noopener noreferrer",
										className: "text-xs font-semibold text-[#006DEA] hover:underline",
										children: "Buka Google Maps ↗"
									})]
								}), store.maps_embed_url ? /* @__PURE__ */ jsx("iframe", {
									title: `Peta ${store.name}`,
									src: store.maps_embed_url,
									className: "mt-3 h-72 w-full rounded-xl border-0",
									loading: "lazy",
									allowFullScreen: true,
									referrerPolicy: "no-referrer-when-downgrade"
								}) : /* @__PURE__ */ jsx("p", {
									className: "mt-3 text-sm text-[#797F85]",
									children: "Peta lokasi belum dikonfigurasi."
								})]
							}), /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl bg-[#E1F1FF] p-5",
								children: [/* @__PURE__ */ jsx("h3", {
									className: "text-sm font-bold text-[#19222A]",
									children: cms.access_title
								}), /* @__PURE__ */ jsx("ul", {
									className: "mt-3 space-y-2 text-xs text-[#19222A]",
									children: cms.access_items.map((item) => /* @__PURE__ */ jsxs("li", {
										className: "flex items-center gap-2",
										children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "h-4 w-4 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsx("span", { children: item })]
									}, item))
								})]
							})]
						})]
					}),
					faqs.length > 0 && /* @__PURE__ */ jsx("div", {
						className: "mt-8 grid grid-cols-1 gap-4 md:grid-cols-3",
						children: faqs.map((faq) => /* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
							children: [/* @__PURE__ */ jsx("h3", {
								className: "text-xs font-bold text-[#19222A]",
								children: faq.question
							}), /* @__PURE__ */ jsx("p", {
								className: "mt-2 text-xs leading-relaxed text-[#797F85]",
								children: faq.answer
							})]
						}, faq.id))
					})
				]
			})
		]
	});
}
export { Contact as default };
