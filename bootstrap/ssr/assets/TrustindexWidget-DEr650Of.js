import { useEffect, useRef } from "react";
import { jsx } from "react/jsx-runtime";
// resources/js/Components/TrustindexWidget.tsx
function TrustindexWidget({ widgetId, className = "mt-5 min-h-[120px]" }) {
	const containerRef = useRef(null);
	useEffect(() => {
		const container = containerRef.current;
		if (!container || !widgetId) return;
		container.innerHTML = "";
		const script = document.createElement("script");
		script.src = `https://cdn.trustindex.io/loader.js?${encodeURIComponent(widgetId)}`;
		script.defer = true;
		script.async = true;
		container.appendChild(script);
		return () => {
			container.innerHTML = "";
		};
	}, [widgetId]);
	return /* @__PURE__ */ jsx("div", {
		ref: containerRef,
		className
	});
}
export { TrustindexWidget as t };
