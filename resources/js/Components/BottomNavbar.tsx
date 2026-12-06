import { Link, usePage } from '@inertiajs/react';
import { CalendarCheck, Home, Phone, Store } from 'lucide-react';

interface BottomNavbarProps {
    activeNav?: string;
}

interface NavItem {
    key: string;
    label: string;
    href: string;
    icon: typeof Home;
    isActive: (url: string, activeNav: string) => boolean;
}

const NAV_ITEMS: NavItem[] = [
    {
        key: 'home',
        label: 'Beranda',
        href: '/',
        icon: Home,
        isActive: (url, activeNav) => activeNav === 'home' || url === '/',
    },
    {
        key: 'booking',
        label: 'Booking Online',
        href: '/layanan#booking-service-form',
        icon: CalendarCheck,
        isActive: (url, activeNav) => activeNav === 'services' || url.startsWith('/layanan'),
    },
    {
        key: 'store',
        label: 'Toko Online',
        href: '/toko',
        icon: Store,
        isActive: (url, activeNav) =>
            activeNav === 'store' ||
            url.startsWith('/toko') ||
            url.startsWith('/produk') ||
            url.startsWith('/unit') ||
            url.startsWith('/bandingkan'),
    },
    {
        key: 'contact',
        label: 'Kontak',
        href: '/kontak',
        icon: Phone,
        isActive: (url, activeNav) => activeNav === 'contact' || url.startsWith('/kontak'),
    },
];

export function BottomNavbar({ activeNav = '' }: BottomNavbarProps) {
    const { url } = usePage();
    const currentPath = url.split('?')[0].split('#')[0] || '/';

    return (
        <nav
            aria-label="Navigasi bawah"
            className="fixed inset-x-0 bottom-0 z-40 border-t border-[#E3E8EE] bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-2px_10px_rgba(25,34,42,0.06)] backdrop-blur-md lg:hidden"
        >
            <div className="mx-auto grid max-w-[1200px] grid-cols-4">
                {NAV_ITEMS.map((item) => {
                    const active = item.isActive(currentPath, activeNav);
                    const Icon = item.icon;

                    return (
                        <Link
                            key={item.key}
                            href={item.href}
                            aria-current={active ? 'page' : undefined}
                            className={`relative flex flex-col items-center justify-center gap-1 px-1 py-2.5 text-center transition-colors ${
                                active
                                    ? 'font-semibold text-[#006DEA]'
                                    : 'font-medium text-[#797F85] hover:text-[#006DEA]'
                            }`}
                        >
                            {active && (
                                <span
                                    aria-hidden="true"
                                    className="absolute top-0 h-0.5 w-8 rounded-full bg-[#006DEA]"
                                />
                            )}
                            <span
                                className={`flex h-7 w-11 items-center justify-center rounded-full transition-colors ${
                                    active ? 'bg-[#E6F4FF]' : ''
                                }`}
                            >
                                <Icon className="h-[18px] w-[18px]" strokeWidth={active ? 2.25 : 1.9} />
                            </span>
                            <span className="truncate text-[11px] leading-tight">{item.label}</span>
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
