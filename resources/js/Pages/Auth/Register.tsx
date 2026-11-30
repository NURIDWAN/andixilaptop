import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';

export default function Register({ googleEnabled }: { googleEnabled: boolean }) {
    const form = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/daftar');
    };

    return (
        <SiteLayout variant="store">
            <SeoHead title="Daftar Akun Baru" noindex />

            <div className="mx-auto max-w-[460px] px-4 py-12 sm:px-6">
                <div className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <h1 className="text-xl font-bold text-[#19222A]">Daftar Akun Pelanggan</h1>
                    <p className="mt-1 text-xs text-[#797F85]">
                        Simpan riwayat pembelian, garansi unit, dan buku alamat pengiriman.
                    </p>

                    <form onSubmit={handleSubmit} className="mt-6 space-y-3.5">
                        <div>
                            <label className="text-xs font-semibold">Nama Lengkap</label>
                            <input
                                type="text"
                                required
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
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
                            <label className="text-xs font-semibold">Nomor WhatsApp</label>
                            <input
                                type="text"
                                required
                                value={form.data.phone}
                                onChange={(e) => form.setData('phone', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
                        <div>
                            <label className="text-xs font-semibold">Kata Sandi (Min. 8 karakter)</label>
                            <input
                                type="password"
                                required
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                            {form.errors.password && (
                                <p className="mt-1 text-[11px] text-[#D33534]">{form.errors.password}</p>
                            )}
                        </div>
                        <div>
                            <label className="text-xs font-semibold">Konfirmasi Kata Sandi</label>
                            <input
                                type="password"
                                required
                                value={form.data.password_confirmation}
                                onChange={(e) => form.setData('password_confirmation', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-full bg-[#006DEA] py-3 text-xs font-bold text-white"
                        >
                            Buat Akun
                        </button>
                    </form>

                    {googleEnabled && (
                        <a
                            href="/auth/google"
                            className="mt-3 block w-full rounded-full border border-[#E3E8EE] py-2.5 text-center text-xs font-bold text-[#19222A]"
                        >
                            Daftar dengan Google
                        </a>
                    )}

                    <p className="mt-5 text-center text-xs text-[#797F85]">
                        Sudah punya akun?{' '}
                        <Link href="/masuk" className="font-bold text-[#006DEA]">
                            Masuk
                        </Link>
                    </p>
                </div>
            </div>
        </SiteLayout>
    );
}
