import { Link, usePage } from '@inertiajs/react';
import { SharedPageProps } from '@/types/storefront';

export function SiteFooter() {
    const { store, footerPages = [], footerServices = [] } = usePage<SharedPageProps>().props;

    return (
        <footer className="mt-16 border-t border-[#E3E8EE] bg-white">
            <div className="mx-auto grid max-w-[1200px] grid-cols-1 gap-8 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
                <div>
                    <h3 className="text-[15px] font-bold text-[#006DEA]">{store.name}</h3>
                    {store.footer_description && (
                        <p className="mt-2 text-xs leading-relaxed text-[#797F85]">{store.footer_description}</p>
                    )}
                    <p className="mt-2.5 text-xs leading-relaxed text-[#797F85]">{store.address}</p>
                    <p className="mt-1.5 text-xs text-[#797F85]">
                        Telp/WA: {store.phone} · {store.opening_hours}
                    </p>
                    <p className="mt-1 text-xs text-[#797F85]">{store.email}</p>

                    {(store.socials?.instagram || store.socials?.tiktok || store.socials?.youtube) && (
                        <div className="mt-4 flex flex-wrap items-center gap-2.5">
                            {store.socials.instagram && (
                                <a
                                    href={store.socials.instagram}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="Instagram"
                                    title="Instagram"
                                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="h-4 w-4" aria-hidden="true">
                                        <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                        <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                    </svg>
                                </a>
                            )}
                            {store.socials.tiktok && (
                                <a
                                    href={store.socials.tiktok}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="TikTok"
                                    title="TikTok"
                                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]"
                                >
                                    <svg viewBox="0 0 24 24" fill="currentColor" className="h-4 w-4" aria-hidden="true">
                                        <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.04-.1z" />
                                    </svg>
                                </a>
                            )}
                            {store.socials.youtube && (
                                <a
                                    href={store.socials.youtube}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="YouTube"
                                    title="YouTube"
                                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#E3E8EE] bg-[#F7F8F9] text-[#46515B] transition hover:border-[#006DEA] hover:bg-[#E6F4FF] hover:text-[#006DEA]"
                                >
                                    <svg viewBox="0 0 24 24" fill="currentColor" className="h-4 w-4" aria-hidden="true">
                                        <path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.52 3.55 12 3.55 12 3.55s-7.52 0-9.38.5A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.86.5 9.38.5 9.38.5s7.52 0 9.38-.5a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81zM9.75 15.52V8.48L15.82 12l-6.07 3.52z" />
                                    </svg>
                                </a>
                            )}
                        </div>
                    )}
                </div>

                <div>
                    <h4 className="text-[13px] font-bold text-[#19222A]">Layanan</h4>
                    <ul className="mt-3 space-y-2 text-xs text-[#797F85]">
                        {footerServices.length > 0 ? (
                            footerServices.map((srv) => (
                                <li key={srv.id}>
                                    <Link href="/layanan" className="hover:text-[#006DEA]">
                                        {srv.title}
                                    </Link>
                                </li>
                            ))
                        ) : (
                            <li>
                                <Link href="/layanan" className="hover:text-[#006DEA]">
                                    Semua Layanan Workshop
                                </Link>
                            </li>
                        )}
                        <li>
                            <Link href="/kontak" className="hover:text-[#006DEA]">
                                Booking Service Workshop
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 className="text-[13px] font-bold text-[#19222A]">Toko Online</h4>
                    <ul className="mt-3 space-y-2 text-xs text-[#797F85]">
                        <li>
                            <Link href="/toko" className="hover:text-[#006DEA]">
                                Semua Produk Laptop
                            </Link>
                        </li>
                        <li>
                            <Link href="/toko?condition=used" className="hover:text-[#006DEA]">
                                Laptop Bekas Grade A+
                            </Link>
                        </li>
                        <li>
                            <Link href="/toko?condition=new" className="hover:text-[#006DEA]">
                                Laptop Baru Bergaransi Resmi
                            </Link>
                        </li>
                        <li>
                            <Link href="/bandingkan" className="hover:text-[#006DEA]">
                                Bandingkan Spesifikasi
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 className="text-[13px] font-bold text-[#19222A]">Tautan Cepat</h4>
                    <ul className="mt-3 space-y-2 text-xs text-[#797F85]">
                        <li>
                            <Link href="/tentang-kami" className="hover:text-[#006DEA]">
                                Tentang Kami
                            </Link>
                        </li>
                        <li>
                            <Link href="/cek-garansi" className="hover:text-[#006DEA]">
                                Cek Garansi Produk
                            </Link>
                        </li>
                        <li>
                            <Link href="/lacak-pesanan" className="hover:text-[#006DEA]">
                                Lacak Pesanan
                            </Link>
                        </li>
                        <li>
                            <Link href="/faq" className="hover:text-[#006DEA]">
                                FAQ &amp; Kebijakan Garansi
                            </Link>
                        </li>
                        {footerPages.map((p) => (
                            <li key={p.id}>
                                <Link href={`/halaman/${p.slug}`} className="hover:text-[#006DEA]">
                                    {p.title}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>

            <div className="border-t border-[#E3E8EE]">
                <div className="mx-auto flex max-w-[1200px] flex-col items-center justify-between gap-2 px-4 py-4 text-[11px] text-[#797F85] sm:flex-row sm:px-6">
                    <span>
                        Copyright © {new Date().getFullYear()} {store.name}. Seluruh hak cipta dilindungi.
                    </span>
                    <div className="flex items-center gap-3 font-medium text-[#006DEA]">
                        <Link href="/cek-garansi">Pasti ORI</Link>
                        <span>·</span>
                        <Link href="/layanan">Diagnosa Transparan</Link>
                        <span>·</span>
                        <Link href="/faq">Garansi Toko &amp; Resmi</Link>
                    </div>
                </div>
            </div>
        </footer>
    );
}
