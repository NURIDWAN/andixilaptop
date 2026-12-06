import { Link } from "@inertiajs/react";
import { HelpCircle, ShieldCheck } from "lucide-react";
import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/FaqWarranty.tsx
function FaqWarranty({ faqs, cms }) {
	const jsonLd = {
		"@context": "https://schema.org",
		"@type": "FAQPage",
		mainEntity: faqs.map((f) => ({
			"@type": "Question",
			name: f.question,
			acceptedAnswer: {
				"@type": "Answer",
				text: f.answer
			}
		}))
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		children: [
			/* @__PURE__ */ jsx(SeoHead, {
				title: cms.hero_title,
				description: cms.hero_subtitle,
				jsonLd
			}),
			/* @__PURE__ */ jsx("section", {
				className: "hero-gradient py-12 text-white",
				children: /* @__PURE__ */ jsxs("div", {
					className: "mx-auto max-w-[1200px] px-4 sm:px-6",
					children: [
						/* @__PURE__ */ jsxs("span", {
							className: "inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase",
							children: [/* @__PURE__ */ jsx(ShieldCheck, { className: "h-3.5 w-3.5" }), cms.hero_badge]
						}),
						/* @__PURE__ */ jsx("h1", {
							className: "mt-3 text-3xl font-bold",
							children: cms.hero_title
						}),
						/* @__PURE__ */ jsx("p", {
							className: "mt-2 max-w-2xl text-sm text-[#E6F4FF]",
							children: cms.hero_subtitle
						})
					]
				})
			}),
			/* @__PURE__ */ jsxs("section", {
				className: "mx-auto max-w-[1000px] px-4 py-10 sm:px-6",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#E1F1FF] p-5",
					children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("div", {
						className: "text-sm font-bold text-[#19222A]",
						children: cms.cta_title
					}), /* @__PURE__ */ jsx("div", {
						className: "text-xs text-[#797F85]",
						children: cms.cta_subtitle
					})] }), /* @__PURE__ */ jsx(Link, {
						href: "/cek-garansi",
						className: "rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white",
						children: "Cek Garansi Sekarang →"
					})]
				}), /* @__PURE__ */ jsx("div", {
					className: "space-y-4",
					children: faqs.map((faq) => /* @__PURE__ */ jsx("div", {
						className: "rounded-2xl border border-[#E3E8EE] bg-white p-5",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex items-start gap-3",
							children: [/* @__PURE__ */ jsx(HelpCircle, { className: "mt-0.5 h-5 w-5 shrink-0 text-[#006DEA]" }), /* @__PURE__ */ jsxs("div", { children: [
								/* @__PURE__ */ jsx("span", {
									className: "text-[11px] font-bold text-[#006DEA] uppercase",
									children: faq.category
								}),
								/* @__PURE__ */ jsx("h2", {
									className: "mt-0.5 text-sm font-bold text-[#19222A]",
									children: faq.question
								}),
								/* @__PURE__ */ jsx("p", {
									className: "mt-2 text-xs leading-relaxed text-[#797F85]",
									children: faq.answer
								})
							] })]
						})
					}, faq.id))
				})]
			})
		]
	});
}
export { FaqWarranty as default };
