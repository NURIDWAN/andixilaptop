import { Link, useForm } from "@inertiajs/react";
import { s as SeoHead, t as SiteLayout } from "./SiteLayout-Cw9Ofqqu.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/Pages/Auth/Register.tsx
function Register({ googleEnabled }) {
	const form = useForm({
		name: "",
		email: "",
		phone: "",
		password: "",
		password_confirmation: ""
	});
	const handleSubmit = (e) => {
		e.preventDefault();
		form.post("/daftar");
	};
	return /* @__PURE__ */ jsxs(SiteLayout, {
		variant: "store",
		children: [/* @__PURE__ */ jsx(SeoHead, {
			title: "Daftar Akun Baru",
			noindex: true
		}), /* @__PURE__ */ jsx("div", {
			className: "mx-auto max-w-[460px] px-4 py-12 sm:px-6",
			children: /* @__PURE__ */ jsxs("div", {
				className: "rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8",
				children: [
					/* @__PURE__ */ jsx("h1", {
						className: "text-xl font-bold text-[#19222A]",
						children: "Daftar Akun Pelanggan"
					}),
					/* @__PURE__ */ jsx("p", {
						className: "mt-1 text-xs text-[#797F85]",
						children: "Simpan riwayat pembelian, garansi unit, dan buku alamat pengiriman."
					}),
					/* @__PURE__ */ jsxs("form", {
						onSubmit: handleSubmit,
						className: "mt-6 space-y-3.5",
						children: [
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold",
								children: "Nama Lengkap"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.name,
								onChange: (e) => form.setData("name", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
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
								children: "Nomor WhatsApp"
							}), /* @__PURE__ */ jsx("input", {
								type: "text",
								required: true,
								value: form.data.phone,
								onChange: (e) => form.setData("phone", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsxs("div", { children: [
								/* @__PURE__ */ jsx("label", {
									className: "text-xs font-semibold",
									children: "Kata Sandi (Min. 8 karakter)"
								}),
								/* @__PURE__ */ jsx("input", {
									type: "password",
									required: true,
									value: form.data.password,
									onChange: (e) => form.setData("password", e.target.value),
									className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
								}),
								form.errors.password && /* @__PURE__ */ jsx("p", {
									className: "mt-1 text-[11px] text-[#D33534]",
									children: form.errors.password
								})
							] }),
							/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsx("label", {
								className: "text-xs font-semibold",
								children: "Konfirmasi Kata Sandi"
							}), /* @__PURE__ */ jsx("input", {
								type: "password",
								required: true,
								value: form.data.password_confirmation,
								onChange: (e) => form.setData("password_confirmation", e.target.value),
								className: "mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
							})] }),
							/* @__PURE__ */ jsx("button", {
								type: "submit",
								disabled: form.processing,
								className: "w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white",
								children: "Buat Akun"
							})
						]
					}),
					googleEnabled && /* @__PURE__ */ jsx("a", {
						href: "/auth/google",
						className: "mt-3 block w-full rounded-full border border-[#E3E8EE] py-2.5 text-center text-xs font-bold text-[#19222A]",
						children: "Daftar dengan Google"
					}),
					/* @__PURE__ */ jsxs("p", {
						className: "mt-5 text-center text-xs text-[#797F85]",
						children: [
							"Sudah punya akun?",
							" ",
							/* @__PURE__ */ jsx(Link, {
								href: "/masuk",
								className: "font-bold text-[#006DEA]",
								children: "Masuk"
							})
						]
					})
				]
			})
		})]
	});
}
export { Register as default };
