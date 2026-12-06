import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/LegalPage.tsx
function LegalPage({ page }) {
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "company",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: page.seo_title || page.title,
			description: page.seo_description || `${page.title} resmi Andixi Laptop.`
		}), /* @__PURE__ */ jsx("section", {
			className: "mx-auto max-w-[900px] px-4 py-12 sm:px-6",
			children: /* @__PURE__ */ jsxs("div", {
				className: "rounded-2xl border border-[#E3E8EE] bg-white p-6 sm:p-10",
				children: [
					/* @__PURE__ */ jsx("h1", {
						className: "text-2xl font-bold text-[#19222A] sm:text-3xl",
						children: page.title
					}),
					page.updated_at && /* @__PURE__ */ jsxs("p", {
						className: "mt-1 text-xs text-[#797F85]",
						children: ["Diperbarui pada ", page.updated_at]
					}),
					/* @__PURE__ */ jsx("div", {
						className: "article-prose mt-6",
						dangerouslySetInnerHTML: { __html: page.content }
					})
				]
			})
		})]
	});
}
export { LegalPage as default };
