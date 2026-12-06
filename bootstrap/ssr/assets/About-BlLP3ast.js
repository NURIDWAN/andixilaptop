import { Link, usePage } from "@inertiajs/react";
import { Award, CheckCircle2, ShieldCheck, Users } from "lucide-react";
import { t as HeroBanner } from "./HeroBanner-C0aS1Xli.js";
import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { t as TrustindexWidget } from "./TrustindexWidget-DEr650Of.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/About.tsx
var ABOUT_ICONS = {
	"shield-check": ShieldCheck,
	users: Users,
	award: Award
};
function About({ cms }) {
	const { store } = usePage().props;
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		activeNav: "about",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: "Tentang Kami",
				description: `Mengenal ${store.name}: profil toko, visi misi, standar QC ketat, dan garansi resmi/toko.`
			}),
			/* @__PURE__ */ jsxs(HeroBanner, {
				imageSrc: cms.hero_image || "/images/template/tpl-25-4c25e9165d.png",
				imageAlt: `Tentang ${store.name}`,
				children: [
					/* @__PURE__ */ jsxs("span", {
						className: "inline-block rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wide text-white uppercase",
						children: ["Tentang ", store.name]
					}),
					/* @__PURE__ */ jsx("h1", {
						className: "mt-4 text-3xl leading-tight font-bold text-white sm:text-[42px] sm:leading-[48px]",
						children: cms.hero_title
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-4 max-w-xl text-[15px] leading-relaxed text-[#E6F4FF]",
						children: cms.hero_subtitle
					})
				]
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1200px] px-4 py-12 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-1 gap-8 lg:grid-cols-12",
					children: [/* @__PURE__ */ jsxs("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-6",
						children: [
							/* @__PURE__ */ jsx("img", {
								src: cms.workshop_image,
								alt: `Workshop ${store.name}`,
								className: "h-56 w-full rounded-xl object-cover"
							}),
							cms.history && /* @__PURE__ */ jsx("p", {
								className: "mt-4 text-xs leading-relaxed text-[#797F85]",
								children: cms.history
							}),
							/* @__PURE__ */ jsx("h2", {
								className: "mt-5 text-xl font-bold text-[#19222A]",
								children: cms.vision_title
							}),
							/* @__PURE__ */ jsx("ul", {
								className: "mt-3 space-y-2.5 text-sm text-[#797F85]",
								children: cms.vision_items.map((m) => /* @__PURE__ */ jsxs("li", {
									className: "flex items-start gap-2.5",
									children: [/* @__PURE__ */ jsx(CheckCircle2, { className: "mt-0.5 h-4 w-4 shrink-0 text-[#1C832A]" }), /* @__PURE__ */ jsx("span", { children: m })]
								}, m))
							})
						]
					}), /* @__PURE__ */ jsxs("div", {
						className: "space-y-4 lg:col-span-6",
						children: [cms.highlights.map((card) => {
							const Icon = ABOUT_ICONS[card.icon || "shield-check"] ?? ShieldCheck;
							return /* @__PURE__ */ jsxs("div", {
								className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
								children: [/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-3",
									children: [/* @__PURE__ */ jsx(Icon, { className: "h-6 w-6 text-[#006DEA]" }), /* @__PURE__ */ jsx("h3", {
										className: "text-base font-bold",
										children: card.title
									})]
								}), /* @__PURE__ */ jsx("p", {
									className: "mt-2 text-xs leading-relaxed text-[#797F85]",
									children: card.description
								})]
							}, card.title);
						}), /* @__PURE__ */ jsxs("div", {
							className: "rounded-2xl border border-[#E3E8EE] bg-white p-6",
							children: [
								/* @__PURE__ */ jsxs("div", {
									className: "flex items-center gap-3",
									children: [/* @__PURE__ */ jsx(Award, { className: "h-6 w-6 text-[#006DEA]" }), /* @__PURE__ */ jsx("h3", {
										className: "text-base font-bold",
										children: cms.legal_title
									})]
								}),
								/* @__PURE__ */ jsxs("p", {
									className: "mt-2 text-xs leading-relaxed text-[#797F85]",
									children: [
										store.address,
										" · ",
										store.opening_hours,
										" · Telp/WA: ",
										store.phone
									]
								}),
								/* @__PURE__ */ jsxs("div", {
									className: "mt-4 flex gap-3",
									children: [/* @__PURE__ */ jsx(Link, {
										href: "/toko",
										className: "rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white",
										children: "Jelajahi Toko"
									}), /* @__PURE__ */ jsx(Link, {
										href: "/kontak",
										className: "rounded-full border border-[#E3E8EE] px-5 py-2 text-xs font-semibold text-[#19222A]",
										children: "Hubungi Kami"
									})]
								})
							]
						})]
					})]
				}), cms.trustindex_widget_id && /* @__PURE__ */ jsxs("div", {
					className: "mt-10",
					children: [/* @__PURE__ */ jsx("h2", {
						className: "text-xl font-bold text-[#19222A]",
						children: "Testimoni Pelanggan"
					}), /* @__PURE__ */ jsx("div", {
						className: "mt-4 rounded-2xl border border-[#E3E8EE] bg-white p-6",
						children: /* @__PURE__ */ jsx(TrustindexWidget, {
							widgetId: cms.trustindex_widget_id,
							className: "min-h-[120px]"
						})
					})]
				})]
			})
		]
	});
}
export { About as default };
