import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';

export default function Login({ googleEnabled }: { googleEnabled: boolean }) {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/masuk');
    };

    return (
        <SiteLayout variant="store">
            <SeoHead title="Masuk Akun Pelanggan" noindex />

            <div className="mx-auto max-w-[440px] px-4 py-12 sm:px-6">
                <div className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <h1 className="text-xl font-bold text-[#19222A]">Masuk ke Andixi Laptop</h1>
                    <p className="mt-1 text-xs text-[#797F85]">
                        Kelola pesanan, buku alamat, wishlist, dan pengajuan klaim garansi Anda.
                    </p>

                    <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                        <div>
                            <label className="text-xs font-semibold">Email</label>
                            <input
                                type="email"
                                required
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                            {form.errors.email && (
                                <p className="mt-1 text-[11px] text-[#D33534]">{form.errors.email}</p>
                            )}
                        </div>
                        <div>
                            <label className="text-xs font-semibold">Kata Sandi</label>
                            <input
                                type="password"
                                required
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
                        <label className="flex items-center gap-2 text-xs text-[#797F85]">
                            <input
                                type="checkbox"
                                checked={form.data.remember}
                                onChange={(e) => form.setData('remember', e.target.checked)}
                            />
                            Ingat saya
                        </label>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white"
                        >
                            Masuk
                        </button>
                    </form>

                    {googleEnabled && (
                        <a
                            href="/auth/google"
                            className="mt-3 block w-full rounded-full border border-[#E3E8EE] py-2.5 text-center text-xs font-bold text-[#19222A] hover:bg-[#F7F8F9]"
                        >
                            Masuk dengan Google
                        </a>
                    )}

                    <p className="mt-5 text-center text-xs text-[#797F85]">
                        Belum punya akun?{' '}
                        <Link href="/daftar" className="font-bold text-[#006DEA]">
                            Daftar di sini
                        </Link>
                    </p>
                </div>
            </div>
        </SiteLayout>
    );
}
