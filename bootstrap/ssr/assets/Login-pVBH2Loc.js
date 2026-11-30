import { Link, useForm } from "@inertiajs/react";
import { o as SeoHead, t as SiteLayout } from "./SiteLayout-CSO4gkPi.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Auth/Login.tsx
function Login({ googleEnabled }) {
	const form = useForm({
		email: "",
		password: "",
		remember: false
	});
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/masuk");
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Masuk Akun Pelanggan",
			noindex: true
		}), /* @__PURE__ */ jsx("div", {
			className: "mx-auto max-w-[440px] px-4 py-12 sm:px-6",
			children: /* @__PURE__ */ jsxs("div", {
				className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
				children: [
					/* @__PURE__ */ jsx("h1", {
						className: "text-xl font-bold text-[#19222A]",
						children: "Masuk ke Andixi Laptop"
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-1 text-xs text-[#797F85]",
						children: "Kelola pesanan, buku alamat, wishlist, dan pengajuan klaim garansi Anda."
					}),
					/* @__PURE__ */ jsxs("form", {
						onSubmit: handleSubmit,
						className: "mt-6 space-y-4",
						children: [
							/* @__PURE__ */ jsxs("div", { children: [
								/* @__PURE__ */ jsx("label", {
									className: "text-xs font-semibold",
									children: "Email"
								}),
								/* @__PURE__ */ jsx("input", {
									type: "email",
									required: true,
									value: form.data.email,
									onChange: (e) => form.setData("email", e.target.value),
									className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
								}),
								form.errors.email && /* @__PURE__ */ jsx("p", {
									className: "mt-1 text-[11px] text-[#D33534]",
									children: form.errors.email
								})
							] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold",
								children: "Kata Sandi"
							}), /* @__PURE__ */ jsx("input", {
								type: "password",
								required: true,
								value: form.data.password,
								onChange: (e) => form.setData("password", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("label", {
								className: "flex items-center gap-2 text-xs text-[#797F85]",
								children: [/* @__PURE__ */ jsx("input", {
									type: "checkbox",
									checked: form.data.remember,
									onChange: (e) => form.setData("remember", e.target.checked)
								}), "Ingat saya"]
							}),
							/* @__PURE__ */ jsx("button", {
								type: "submit",
								disabled: form.processing,
								className: "w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white",
								children: "Masuk"
							})
						]
					}),
					googleEnabled && /* @__PURE__ */ jsx("a", {
						href: "/auth/google",
						className: "mt-3 block w-full rounded-full border border-[#E3E8EE] py-2.5 text-center text-xs font-bold text-[#19222A] hover:bg-[#F7F8F9]",
						children: "Masuk dengan Google"
					}),
					/* @__PURE__ */ jsxs("p", {
						className: "mt-5 text-center text-xs text-[#797F85]",
						children: [
							"Belum punya akun?",
							" ",
							/* @__PURE__ */ jsx(Link, {
								href: "/daftar",
								className: "font-bold text-[#006DEA]",
								children: "Daftar di sini"
							})
						]
					})
				]
			})
		})]
	});
}
export { Login as default };
