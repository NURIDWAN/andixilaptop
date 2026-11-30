import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Components/HeroBanner.tsx
function HeroBanner({ imageSrc, imageAlt, children }) {
	return /* @__PURE__ */ jsxs("section", {
		className: "relative flex min-h-[calc(100svh-104px)] items-center overflow-x-clip bg-[#F7F8F9]",
		children: [/* @__PURE__ */ jsxs("div", {
			className: "pointer-events-none absolute inset-0 overflow-hidden [background-image:linear-gradient(-99deg,#006DEA_6%,#0084FF_54%,#00CDC7_94%)]",
			children: [/* @__PURE__ */ jsxs("svg", {
				viewBox: "0 0 960 495",
				preserveAspectRatio: "none",
				xmlns: "http://www.w3.org/2000/svg",
				"aria-hidden": "true",
				className: "absolute top-0 left-0 h-full w-full lg:w-[68%]",
				children: [/* @__PURE__ */ jsx("defs", { children: /* @__PURE__ */ jsxs("linearGradient", {
					id: "andixi-hero-wedge",
					x1: "-1",
					x2: "1",
					gradientUnits: "userSpaceOnUse",
					gradientTransform: "matrix(-480 0 0 -247.5 480 247.5)",
					children: [/* @__PURE__ */ jsx("stop", {
						offset: "0",
						stopColor: "#0bc4ff",
						stopOpacity: "0.33"
					}), /* @__PURE__ */ jsx("stop", {
						offset: "1",
						stopColor: "#00cdc7",
						stopOpacity: "0.16"
					})]
				}) }), /* @__PURE__ */ jsx("path", {
					d: "M0 0l960 248-960 247z",
					fill: "url(#andixi-hero-wedge)"
				})]
			}), /* @__PURE__ */ jsx("div", {
				"aria-hidden": "true",
				className: "animate-hero-glow absolute top-2 right-[3%] hidden h-[430px] w-[560px] rounded-full [background-image:radial-gradient(ellipse_50%_50%_at_50%_50%,#FFFFFF48_0%,#0BC4FF00_100%)] lg:block"
			})]
		}), /* @__PURE__ */ jsx("div", {
			className: "relative z-10 mx-auto w-full max-w-[1200px] px-5 py-12 sm:px-8 lg:py-16",
			children: /* @__PURE__ */ jsxs("div", {
				className: "grid grid-cols-1 items-center gap-10 lg:grid-cols-12",
				children: [/* @__PURE__ */ jsx("div", {
					className: "lg:col-span-6",
					children
				}), /* @__PURE__ */ jsxs("div", {
					className: "relative flex items-center justify-center lg:col-span-6",
					children: [
						/* @__PURE__ */ jsx("span", {
							"aria-hidden": "true",
							className: "animate-hero-orb-a pointer-events-none absolute top-32 -left-4 z-20 hidden h-14 w-14 rounded-full shadow-[0_6px_14px_rgba(0,38,102,0.28)] [background-image:linear-gradient(-135deg,#FFFFFF_15%,#58A6FF_85%)] lg:block"
						}),
						/* @__PURE__ */ jsx("span", {
							"aria-hidden": "true",
							className: "animate-hero-orb-b pointer-events-none absolute top-2 right-2 z-20 hidden h-9 w-9 rounded-full shadow-[0_4px_10px_rgba(0,38,102,0.25)] [background-image:linear-gradient(-135deg,#FFFFFF_15%,#3B82F6_85%)] lg:block"
						}),
						/* @__PURE__ */ jsx("span", {
							"aria-hidden": "true",
							className: "animate-hero-orb-c pointer-events-none absolute right-6 bottom-20 z-20 hidden h-10 w-10 rounded-full shadow-[0_4px_10px_rgba(0,38,102,0.25)] [background-image:linear-gradient(-135deg,#FFFFFF_15%,#38BDF8_85%)] lg:block"
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "relative w-full max-w-[560px] lg:-mr-4",
							children: [/* @__PURE__ */ jsx("img", {
								src: imageSrc,
								alt: imageAlt,
								className: "animate-hero-float relative z-10 w-full object-contain drop-shadow-[0_24px_30px_rgba(0,38,102,0.32)]"
							}), /* @__PURE__ */ jsx("div", {
								"aria-hidden": "true",
								className: "animate-hero-shadow mx-auto mt-2 h-9 w-[78%] rounded-full [background-image:radial-gradient(ellipse_50%_50%_at_50%_50%,#00123348_0%,#00123300_100%)]"
							})]
						})
					]
				})]
			})
		})]
	});
}
export { HeroBanner as t };
