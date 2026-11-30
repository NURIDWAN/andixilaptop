import { createInertiaApp } from "@inertiajs/react";
import createServer from "@inertiajs/react/server";
import ReactDOMServer from "react-dom/server";
import { jsx } from "react/jsx-runtime";
// node_modules/laravel-vite-plugin/inertia-helpers/index.js
async function resolvePageComponent(path, pages) {
	for (const p of Array.isArray(path) ? path : [path]) {
		const page = pages[p];
		if (typeof page === "undefined") continue;
		return typeof page === "function" ? page() : page;
	}
	throw new Error(`Page not found: ${path}`);
}
// resources/js/ssr.tsx
var appName = "andixi-laptop";
createServer((page) => createInertiaApp({
	page,
	render: ReactDOMServer.renderToString,
	title: (title) => title ? `${title} — ${appName}` : appName,
	resolve: (name) => resolvePageComponent(`./Pages/${name}.tsx`, /* #__PURE__ */ Object.assign({
		"./Pages/About.tsx": () => import("./assets/About-DpaNx3z_.js"),
		"./Pages/Account/Dashboard.tsx": () => import("./assets/Dashboard-DtoLt_bA.js"),
		"./Pages/Auth/Login.tsx": () => import("./assets/Login-pVBH2Loc.js"),
		"./Pages/Auth/Register.tsx": () => import("./assets/Register-BiXq7k49.js"),
		"./Pages/Blog/Index.tsx": () => import("./assets/Index-D2CGjoWG.js"),
		"./Pages/Blog/Show.tsx": () => import("./assets/Show-MqvpeXvE.js"),
		"./Pages/Cart/Index.tsx": () => import("./assets/Index-BMsQ84VF.js"),
		"./Pages/Catalog/Compare.tsx": () => import("./assets/Compare-BqeDOHCE.js"),
		"./Pages/Catalog/Index.tsx": () => import("./assets/Index-CPtY498g.js"),
		"./Pages/Catalog/ProductShow.tsx": () => import("./assets/ProductShow-DDCIyq4u.js"),
		"./Pages/Catalog/UnitShow.tsx": () => import("./assets/UnitShow-BRIHPXVk.js"),
		"./Pages/Checkout/Index.tsx": () => import("./assets/Index-C0VzqNt6.js"),
		"./Pages/Contact.tsx": () => import("./assets/Contact-DpLf5g3Z.js"),
		"./Pages/FaqWarranty.tsx": () => import("./assets/FaqWarranty-COO5qnVF.js"),
		"./Pages/Home.tsx": () => import("./assets/Home-Bd1d7nSZ.js"),
		"./Pages/LegalPage.tsx": () => import("./assets/LegalPage-D7EdWEyN.js"),
		"./Pages/Orders/Show.tsx": () => import("./assets/Show-TpwpzhLT.js"),
		"./Pages/Orders/Track.tsx": () => import("./assets/Track-DNT1vHqm.js"),
		"./Pages/Services.tsx": () => import("./assets/Services-B4M_SseB.js"),
		"./Pages/Warranty/Check.tsx": () => import("./assets/Check-bhyVuIh-.js")
	})),
	setup: ({ App, props }) => /* @__PURE__ */ jsx(App, { ...props })
}));
export {};
