import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, GitCompareArrows, X } from 'lucide-react';
import { PropsWithChildren, useEffect, useState, useSyncExternalStore } from 'react';
import { BottomNavbar } from '@/Components/BottomNavbar';
import { SiteFooter } from '@/Components/SiteFooter';
import { SiteHeader } from '@/Components/SiteHeader';
import { WhatsAppIcon } from '@/Components/WhatsAppIcon';
import { buildWhatsappUrl } from '@/lib/format';
import { SharedPageProps } from '@/types/storefront';

interface SiteLayoutProps extends PropsWithChildren {
    variant?: 'company' | 'store' | 'checkout';
    activeNav?: string;
}

const subscribeCookie = (callback: () => void): (() => void) => {
    window.addEventListener('storage', callback);
    window.addEventListener('andixi-cookie-change', callback);
    return () => {
        window.removeEventListener('storage', callback);
        window.removeEventListener('andixi-cookie-change', callback);
    };
};

export function SiteLayout({ children, variant = 'company', activeNav = '' }: SiteLayoutProps) {
    const { store, flash, compareIds, errors } = usePage<
        SharedPageProps & { errors?: Record<string, string> }
    >().props;
    const errorMessages = Object.values(errors ?? {}).filter(Boolean);
    const hasValidationErrors = errorMessages.length > 0;
    const notificationKey = `${flash.success ?? ''}|${flash.error ?? ''}|${errorMessages.join('|')}`;
    const [dismissedKey, setDismissedKey] = useState<string>('');

    const cookieAccepted = useSyncExternalStore(
        subscribeCookie,
        () => window.localStorage.getItem('andixi_cookie_ok') === '1',
        () => true,
    );

    const hasNotification = Boolean(flash.success || flash.error || hasValidationErrors);
    const showToast = hasNotification && dismissedKey !== notificationKey;

    useEffect(() => {
        if (!showToast) return;

        const timer = window.setTimeout(() => {
            setDismissedKey(notificationKey);
        }, 6000);

        return () => window.clearTimeout(timer);
    }, [showToast, notificationKey]);

    const acceptCookies = () => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem('andixi_cookie_ok', '1');
            window.dispatchEvent(new Event('andixi-cookie-change'));
        }
    };

    const isErrorToast = Boolean(flash.error || hasValidationErrors);

    const hasBottomNav = variant !== 'checkout';

    return (
        <div
            className={`flex min-h-screen flex-col bg-[#F7F8F9] text-[#19222A] ${
                hasBottomNav ? 'pb-16 lg:pb-0' : ''
            }`}
        >
            <SiteHeader variant={variant} activeNav={activeNav} />

            {showToast && (
                <div
                    role="alert"
                    aria-live="polite"
                    className={`fixed right-4 z-50 w-[calc(100%-2rem)] max-w-md sm:right-6 ${
                        hasBottomNav ? 'bottom-20 lg:bottom-6' : 'bottom-5 sm:bottom-6'
                    }`}
                >
                    <div
                        className={`flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-xs font-medium shadow-xl ${
                            isErrorToast
                                ? 'border-[#D33534]/30 bg-[#FFF2F2] text-[#B91C1C]'
                                : 'border-[#1C832A]/30 bg-[#ECFDF3] text-[#166534]'
                        }`}
                    >
                        {isErrorToast ? (
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-[#DC2626]" />
                        ) : (
                            <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#16A34A]" />
                        )}

                        <div className="flex-1 space-y-1">
                            {flash.error && <p className="font-semibold">{flash.error}</p>}
                            {flash.success && !flash.error && (
                                <p className="font-semibold">{flash.success}</p>
                            )}
                            {hasValidationErrors && (
                                <div>
                                    <p className="font-semibold">
                                        {flash.error
                                            ? 'Detail kesalahan:'
                                            : 'Gagal mengirim formulir. Periksa kembali isian Anda:'}
                                    </p>
                                    <ul className="mt-1 list-disc pl-4 font-normal">
                                        {errorMessages.slice(0, 4).map((msg, index) => (
                                            <li key={index}>{msg}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>

                        <button
                            type="button"
                            onClick={() => setDismissedKey(notificationKey)}
                            aria-label="Tutup notifikasi"
                            className="rounded-lg p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                </div>
            )}

            <main className="flex-1">{children}</main>

            <SiteFooter />

            {/* Floating Compare Bar */}
            {compareIds.length > 0 && hasBottomNav && (
                <Link
                    href="/bandingkan"
                    className="fixed right-5 bottom-36 z-40 inline-flex items-center gap-2 rounded-full bg-[#0A1E5C] px-4 py-2.5 text-xs font-semibold text-white shadow-lg hover:bg-[#0050BD] lg:bottom-20"
                >
                    <GitCompareArrows className="h-4 w-4" />
                    Bandingkan ({compareIds.length}/4)
                </Link>
            )}

            {/* Floating WhatsApp CTA */}
            {hasBottomNav && (
                <a
                    href={buildWhatsappUrl(
                        store.whatsapp,
                        'Halo Andixi Laptop, saya ingin tanya stok laptop atau booking service.',
                    )}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="fixed right-5 bottom-20 z-40 inline-flex items-center gap-2 rounded-full bg-[#1C832A] px-4 py-3 text-xs font-bold text-white shadow-lg transition-transform hover:scale-105 lg:bottom-5"
                >
                    <WhatsAppIcon className="h-4 w-4" />
                    <span className="hidden sm:inline">Chat WhatsApp</span>
                </a>
            )}

            {/* Mobile & Tablet Bottom Navbar */}
            {hasBottomNav && <BottomNavbar activeNav={activeNav} />}

            {/* Cookie Consent */}
            {!cookieAccepted && (
                <div
                    className={`fixed right-4 left-4 z-50 mx-auto flex max-w-xl flex-col items-center justify-between gap-3 rounded-2xl border border-[#E3E8EE] bg-white p-4 shadow-xl sm:flex-row ${
                        hasBottomNav ? 'bottom-20 lg:bottom-4' : 'bottom-4'
                    }`}
                >
                    <p className="text-xs text-[#797F85]">
                        Kami menggunakan cookie untuk menjaga keranjang belanja dan analitik performa situs sesuai
                        Kebijakan Privasi.
                    </p>
                    <button
                        type="button"
                        onClick={acceptCookies}
                        className="shrink-0 rounded-full bg-[#006DEA] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#0050BD]"
                    >
                        Setuju
                    </button>
                </div>
            )}
        </div>
    );
}
