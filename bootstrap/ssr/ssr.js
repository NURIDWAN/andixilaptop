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
	title: (title) => title || appName,
	resolve: (name) => resolvePageComponent(`./Pages/${name}.tsx`, /* #__PURE__ */ Object.assign({
		"./Pages/About.tsx": () => import("./assets/About-BlLP3ast.js"),
		"./Pages/Account/Dashboard.tsx": () => import("./assets/Dashboard-CVRQk-91.js"),
		"./Pages/Auth/Login.tsx": () => import("./assets/Login-DVnJb9xb.js"),
		"./Pages/Auth/Register.tsx": () => import("./assets/Register-DAE4X35Y.js"),
		"./Pages/Blog/Index.tsx": () => import("./assets/Index-C0l0-LXO.js"),
		"./Pages/Blog/Show.tsx": () => import("./assets/Show-ChYHOBOB.js"),
		"./Pages/Cart/Index.tsx": () => import("./assets/Index-B_bL0mYI.js"),
		"./Pages/Catalog/Compare.tsx": () => import("./assets/Compare-DEALygOt.js"),
		"./Pages/Catalog/Index.tsx": () => import("./assets/Index-vZsePs5v.js"),
		"./Pages/Catalog/ProductShow.tsx": () => import("./assets/ProductShow-sAgdYsuY.js"),
		"./Pages/Catalog/UnitShow.tsx": () => import("./assets/UnitShow-B4l_9oQp.js"),
		"./Pages/Checkout/Index.tsx": () => import("./assets/Index-CCMy_NSy.js"),
		"./Pages/Contact.tsx": () => import("./assets/Contact-D0hUfUyY.js"),
		"./Pages/FaqWarranty.tsx": () => import("./assets/FaqWarranty-CmH1oVoW.js"),
		"./Pages/Home.tsx": () => import("./assets/Home-BaifT_qe.js"),
		"./Pages/LegalPage.tsx": () => import("./assets/LegalPage-dP3lOusV.js"),
		"./Pages/Orders/Show.tsx": () => import("./assets/Show-BSeW93_e.js"),
		"./Pages/Orders/Track.tsx": () => import("./assets/Track-C-9g66w7.js"),
		"./Pages/Services.tsx": () => import("./assets/Services-CqB_sEUm.js"),
		"./Pages/Warranty/Check.tsx": () => import("./assets/Check-DnVhl9oZ.js")
	})),
	setup: ({ App, props }) => /* @__PURE__ */ jsx(App, { ...props })
}));
export {};
