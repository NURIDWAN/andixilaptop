import { Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Check,
    CheckCircle2,
    FileText,
    Heart,
    Info,
    Laptop,
    LogOut,
    MapPin,
    MessageCircle,
    Package,
    Plus,
    Search,
    ShieldCheck,
    ShoppingBag,
    Trash2,
    Truck,
    User as UserIcon,
    Wrench,
} from 'lucide-react';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { ProductCard } from '@/Components/ProductCard';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl, formatRupiah } from '@/lib/format';
import type { DestinationItem, ProductData, SharedPageProps } from '@/types/storefront';

type DashboardTab = 'orders' | 'warranties' | 'bookings' | 'wishlist' | 'addresses' | 'profile';
type OrderFilter = 'all' | 'pending_payment' | 'processing' | 'shipped' | 'completed';

interface DashboardProps {
    orders: Array<{
        order_number: string;
        status: string;
        status_label: string;
        grand_total: number;
        items_count: number;
        first_item_name?: string | null;
        courier_label?: string | null;
        tracking_number?: string | null;
        created_at?: string | null;
    }>;
    warranties: Array<{
        id: number;
        warranty_code?: string | null;
        source_label?: string | null;
        product_name: string;
        warranty_type_label: string;
        status?: string;
        status_label: string;
        generated_at?: string | null;
        starts_at?: string | null;
        ends_at?: string | null;
        coverage_summary?: string | null;
        is_active: boolean;
        claims_count?: number;
        last_used_at?: string | null;
        claims: Array<{
            claim_number: string;
            status?: string;
            status_label: string;
            created_at?: string | null;
            resolved_at?: string | null;
            resolution_notes?: string | null;
            rejection_reason?: string | null;
        }>;
    }>;
    bookings?: Array<{
        booking_code: string;
        service_title?: string | null;
        device_brand_model: string;
        service_method: string;
        status: string;
        estimated_cost?: number | null;
        final_cost?: number | null;
        scheduled_at?: string | null;
        created_at?: string | null;
    }>;
    services?: Array<{
        id: number;
        title: string;
    }>;
    addresses: Array<{
        id: number;
        label: string;
        recipient_name: string;
        phone: string;
        province_name: string;
        city_name: string;
        district_name: string;
        postal_code: string;
        rajaongkir_destination_id?: string | null;
        address_line: string;
        is_default: boolean;
    }>;
    wishlistProducts: ProductData[];
    memberSince?: string | null;
    capabilities?: {
        can_check_orders: boolean;
        can_claim_warranties: boolean;
        can_book_service: boolean;
        is_staff: boolean;
    };
}

const BOOKING_STATUS_LABELS: Record<string, { label: string; badge: string }> = {
    pending: { label: 'Menunggu Konfirmasi', badge: 'bg-[#FFF3E0] text-[#E65100]' },
    confirmed: { label: 'Dijadwalkan', badge: 'bg-[#FFF3E0] text-[#E65100]' },
    diagnosing: { label: 'Proses Diagnosa', badge: 'bg-[#E6F4FF] text-[#006DEA]' },
    in_progress: { label: 'Sedang Dikerjakan', badge: 'bg-[#E6F4FF] text-[#006DEA]' },
    completed: { label: 'Selesai', badge: 'bg-[#E2EEDB] text-[#1C832A]' },
    cancelled: { label: 'Dibatalkan', badge: 'bg-[#FFE6E6] text-[#D33534]' },
};

const SERVICE_METHOD_LABELS: Record<string, string> = {
    workshop: 'Datang ke Workshop',
    pickup: 'Pickup Kurir',
    home_service: 'Home Service',
};

function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'M';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[1][0]).toUpperCase();
}

function getOrderStep(status: string): number {
    if (status === 'completed') {
        return 4;
    }
    if (status === 'shipped') {
        return 3;
    }
    if (status === 'paid' || status === 'processing') {
        return 2;
    }
    return 1;
}

export default function AccountDashboard({
    orders,
    warranties,
    bookings = [],
    services = [],
    addresses,
    wishlistProducts,
    memberSince,
    capabilities = {
        can_check_orders: true,
        can_claim_warranties: true,
        can_book_service: true,
        is_staff: false,
    },
}: DashboardProps) {
    const { auth, store } = usePage<SharedPageProps>().props;
    const defaultTab: DashboardTab = capabilities.can_check_orders
        ? 'orders'
        : capabilities.can_claim_warranties
          ? 'warranties'
          : 'bookings';

    const [tab, setTab] = useState<DashboardTab>(defaultTab);
    const [orderFilter, setOrderFilter] = useState<OrderFilter>('all');
    const [orderSearch, setOrderSearch] = useState('');
    const [claimWarrantyId, setClaimWarrantyId] = useState<number | null>(null);
    const [showBookingForm, setShowBookingForm] = useState(false);
    const [showAddressForm, setShowAddressForm] = useState(false);
    const [destQuery, setDestQuery] = useState('');
    const [destinations, setDestinations] = useState<DestinationItem[]>([]);

    const claimForm = useForm({
        issue_description: '',
    });

    const bookingForm = useForm({
        service_id: services[0] ? String(services[0].id) : '',
        customer_name: auth.user?.name || '',
        customer_phone: auth.user?.phone || auth.user?.default_address?.phone || '',
        customer_email: auth.user?.email || '',
        device_brand_model: '',
        service_method: 'workshop',
        issue_description: '',
    });

    const profileForm = useForm({
        name: auth.user?.name || '',
        phone: auth.user?.phone || '',
    });

    const addressForm = useForm({
        label: 'Rumah',
        recipient_name: auth.user?.name || '',
        phone: auth.user?.phone || '',
        province_name: '',
        city_name: '',
        district_name: '',
        postal_code: '',
        rajaongkir_destination_id: '',
        address_line: '',
        is_default: addresses.length === 0,
    });

    useEffect(() => {
        if (tab !== 'addresses' || destQuery.trim().length < 3) {
            return;
        }

        const timer = window.setTimeout(async () => {
            try {
                const res = await fetch(
                    `/api/shipping/destinations?q=${encodeURIComponent(destQuery.trim())}`,
                );
                if (res.ok) {
                    const data = (await res.json()) as { destinations: DestinationItem[] };
                    setDestinations(data.destinations ?? []);
                }
            } catch {
                // ignore
            }
        }, 350);

        return () => window.clearTimeout(timer);
    }, [destQuery, tab]);

    const selectDestination = (dest: DestinationItem) => {
        addressForm.setData((prev) => ({
            ...prev,
            province_name: dest.province,
            city_name: dest.city,
            district_name: dest.district,
            postal_code: dest.postal_code || prev.postal_code,
            rajaongkir_destination_id: String(dest.id),
        }));
        setDestQuery(dest.label || `${dest.district}, ${dest.city}`);
        setDestinations([]);
    };

    const submitClaim = (e: FormEvent, warrantyId: number) => {
        e.preventDefault();
        claimForm.post(`/akun/garansi/${warrantyId}/klaim`, {
            onSuccess: () => {
                claimForm.reset();
                setClaimWarrantyId(null);
            },
        });
    };

    const submitBooking = (e: FormEvent) => {
        e.preventDefault();
        bookingForm.post('/layanan/booking', {
            onSuccess: () => {
                bookingForm.reset('device_brand_model', 'issue_description');
                setShowBookingForm(false);
            },
        });
    };

    const submitProfile = (e: FormEvent) => {
        e.preventDefault();
        profileForm.patch('/akun/profil');
    };

    const submitAddress = (e: FormEvent) => {
        e.preventDefault();
        addressForm.post('/akun/alamat', {
            onSuccess: () => {
                addressForm.reset();
                setDestQuery('');
                setShowAddressForm(false);
            },
        });
    };

    const activeWarranties = useMemo(() => warranties.filter((w) => w.is_active), [warranties]);
    const allClaims = useMemo(
        () =>
            warranties.flatMap((w) =>
                w.claims.map((c) => ({
                    ...c,
                    warranty_code: w.warranty_code,
                    product_name: w.product_name,
                })),
            ),
        [warranties],
    );

    const activeBookings = useMemo(
        () => bookings.filter((b) => b.status !== 'completed' && b.status !== 'cancelled'),
        [bookings],
    );
    const completedBookings = useMemo(
        () => bookings.filter((b) => b.status === 'completed' || b.status === 'cancelled'),
        [bookings],
    );

    const shippedCount = useMemo(
        () => orders.filter((o) => o.status === 'shipped').length,
        [orders],
    );

    const filteredOrders = useMemo(() => {
        const q = orderSearch.trim().toLowerCase();
        return orders.filter((o) => {
            if (orderFilter === 'pending_payment' && o.status !== 'pending_payment') {
                return false;
            }
            if (orderFilter === 'processing' && !['paid', 'processing'].includes(o.status)) {
                return false;
            }
            if (orderFilter === 'shipped' && o.status !== 'shipped') {
                return false;
            }
            if (orderFilter === 'completed' && o.status !== 'completed') {
                return false;
            }
            if (!q) {
                return true;
            }
            return (
                o.order_number.toLowerCase().includes(q) ||
                (o.tracking_number ?? '').toLowerCase().includes(q) ||
                (o.first_item_name ?? '').toLowerCase().includes(q)
            );
        });
    }, [orders, orderFilter, orderSearch]);

    const orderFilterCounts = useMemo(
        () => ({
            all: orders.length,
            pending_payment: orders.filter((o) => o.status === 'pending_payment').length,
            processing: orders.filter((o) => ['paid', 'processing'].includes(o.status)).length,
            shipped: orders.filter((o) => o.status === 'shipped').length,
            completed: orders.filter((o) => o.status === 'completed').length,
        }),
        [orders],
    );

    const navItems: Array<{
        key: DashboardTab;
        label: string;
        mobileLabel: string;
        count?: number;
        icon: typeof ShoppingBag;
    }> = [];

    if (capabilities.can_check_orders) {
        navItems.push({
            key: 'orders',
            label: 'Pesanan Saya',
            mobileLabel: 'Pesanan',
            count: orders.length,
            icon: ShoppingBag,
        });
    }
    if (capabilities.can_claim_warranties) {
        navItems.push({
            key: 'warranties',
            label: 'Garansi Saya',
            mobileLabel: 'Garansi',
            count: warranties.length,
            icon: ShieldCheck,
        });
    }
    if (capabilities.can_book_service) {
        navItems.push({
            key: 'bookings',
            label: 'Booking Servis',
            mobileLabel: 'Servis',
            count: bookings.length,
            icon: Wrench,
        });
    }
    if (capabilities.is_staff || wishlistProducts.length > 0) {
        navItems.push({
            key: 'wishlist',
            label: 'Wishlist',
            mobileLabel: 'Wishlist',
            count: wishlistProducts.length,
            icon: Heart,
        });
    }
    navItems.push({
        key: 'addresses',
        label: 'Buku Alamat',
        mobileLabel: 'Alamat',
        count: addresses.length,
        icon: MapPin,
    });
    navItems.push({
        key: 'profile',
        label: 'Data Diri & Akun',
        mobileLabel: 'Akun',
        icon: UserIcon,
    });

    const activeTabTitle = navItems.find((i) => i.key === tab)?.label ?? 'Dashboard Member';
    const csWhatsappUrl = buildWhatsappUrl(
        store.whatsapp,
        `Halo Andixi Laptop, saya ${auth.user?.name || 'Member'} ingin konsultasi.`,
    );

    return (
        <SiteLayout variant="store">
            <SeoHead title="Dashboard Member" description="Kelola pesanan, garansi, booking servis, dan profil Anda." />

            <div className="min-h-screen bg-[#F7F8F9] pb-14">
                <div className="mx-auto max-w-[1200px] px-4 pt-5 sm:px-6">
                    {/* Breadcrumb */}
                    <nav className="mb-4 flex items-center gap-2 text-xs text-[#797F85]">
                        <Link href="/" className="hover:text-[#006DEA]">
                            Beranda
                        </Link>
                        <span>/</span>
                        <span className="font-semibold text-[#006DEA]">{activeTabTitle}</span>
                    </nav>

                    {/* Top Profile & Stats Card */}
                    <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 sm:p-6">
                        <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div className="flex items-center gap-4">
                                <div className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#006DEA] text-lg font-bold text-white sm:h-16 sm:w-16 sm:text-xl">
                                    {getInitials(auth.user?.name || 'Member')}
                                </div>
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h1 className="text-lg font-bold text-[#19222A] sm:text-xl">
                                            Halo, {auth.user?.name}
                                        </h1>
                                        <span className="inline-flex items-center gap-1 rounded-full bg-[#E6F4FF] px-2.5 py-0.5 text-[11px] font-bold text-[#006DEA]">
                                            <CheckCircle2 className="h-3 w-3" />
                                            {capabilities.is_staff ? 'Admin / Staf' : 'Member Terverifikasi'}
                                        </span>
                                    </div>
                                    <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-[#797F85]">
                                        <span>{auth.user?.email}</span>
                                        {memberSince && (
                                            <>
                                                <span>•</span>
                                                <span>Bergabung sejak {memberSince}</span>
                                            </>
                                        )}
                                    </div>
                                    {capabilities.is_staff && (
                                        <div className="mt-2">
                                            <a
                                                href="/admin"
                                                className="inline-flex items-center gap-1.5 rounded-full bg-[#006DEA] px-3.5 py-1 text-[11px] font-bold text-white"
                                            >
                                                Buka Panel Admin
                                            </a>
                                        </div>
                                    )}
                                </div>
                            </div>

                            <div className="grid grid-cols-3 gap-2.5 sm:gap-3">
                                <div className="flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3">
                                    <span className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA] sm:flex">
                                        <Package className="h-4 w-4" />
                                    </span>
                                    <div>
                                        <div className="text-[11px] text-[#797F85]">Total Pesanan</div>
                                        <div className="text-sm font-bold text-[#19222A] sm:text-base">
                                            {orders.length}
                                        </div>
                                        {shippedCount > 0 && (
                                            <div className="text-[10px] font-semibold text-[#006DEA]">
                                                {shippedCount} dikirim
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3">
                                    <span className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#E2EEDB] text-[#1C832A] sm:flex">
                                        <ShieldCheck className="h-4 w-4" />
                                    </span>
                                    <div>
                                        <div className="text-[11px] text-[#797F85]">Garansi Aktif</div>
                                        <div className="text-sm font-bold text-[#19222A] sm:text-base">
                                            {activeWarranties.length}
                                        </div>
                                        <div className="text-[10px] font-semibold text-[#1C832A]">
                                            {warranties.length} terdaftar
                                        </div>
                                    </div>
                                </div>

                                <div className="flex items-center gap-3 rounded-2xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-3">
                                    <span className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FFF3E0] text-[#E65100] sm:flex">
                                        <Wrench className="h-4 w-4" />
                                    </span>
                                    <div>
                                        <div className="text-[11px] text-[#797F85]">Booking Servis</div>
                                        <div className="text-sm font-bold text-[#19222A] sm:text-base">
                                            {bookings.length} Tiket
                                        </div>
                                        {activeBookings[0]?.scheduled_at && (
                                            <div className="truncate text-[10px] font-semibold text-[#E65100]">
                                                {activeBookings[0].scheduled_at}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Mobile 2x3 Tab Grid */}
                    <div className="mt-4 grid grid-cols-3 gap-2 lg:hidden">
                        {navItems.map((item) => {
                            const active = tab === item.key;
                            return (
                                <button
                                    key={item.key}
                                    type="button"
                                    onClick={() => setTab(item.key)}
                                    className={`rounded-xl px-3 py-2 text-xs font-bold transition-colors ${
                                        active
                                            ? 'bg-[#006DEA] text-white'
                                            : 'border border-[#E3E8EE] bg-white text-[#19222A]'
                                    }`}
                                >
                                    {item.mobileLabel}
                                </button>
                            );
                        })}
                    </div>

                    {/* Main 2-Column Body */}
                    <div className="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
                        {/* Desktop Left Sidebar */}
                        <aside className="hidden space-y-4 lg:block">
                            <div className="rounded-3xl border border-[#E3E8EE] bg-white p-3">
                                <div className="space-y-1">
                                    {navItems.map((item) => {
                                        const Icon = item.icon;
                                        const active = tab === item.key;
                                        return (
                                            <button
                                                key={item.key}
                                                type="button"
                                                onClick={() => setTab(item.key)}
                                                className={`flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-xs font-semibold transition-colors ${
                                                    active
                                                        ? 'bg-[#E6F4FF] text-[#006DEA]'
                                                        : 'text-[#19222A] hover:bg-[#F7F8F9]'
                                                }`}
                                            >
                                                <span className="flex items-center gap-2.5">
                                                    <Icon className="h-4 w-4" />
                                                    {item.label}
                                                </span>
                                                {typeof item.count === 'number' && (
                                                    <span
                                                        className={`flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-bold ${
                                                            active
                                                                ? 'bg-[#006DEA] text-white'
                                                                : 'bg-[#F1F4F7] text-[#797F85]'
                                                        }`}
                                                    >
                                                        {item.count}
                                                    </span>
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>

                                <div className="mt-2 border-t border-[#E3E8EE] pt-2">
                                    <button
                                        type="button"
                                        onClick={() => router.post('/keluar')}
                                        className="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-left text-xs font-semibold text-[#D33534] hover:bg-[#FFF5F5]"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        Keluar
                                    </button>
                                </div>
                            </div>

                            {/* Help CS Card */}
                            <div className="rounded-3xl bg-[#006DEA] p-5 text-white">
                                <div className="text-sm font-bold">Butuh Bantuan CS?</div>
                                <p className="mt-1.5 text-xs leading-relaxed text-white/90">
                                    Konsultasi klaim garansi, cek resi, atau jadwal servis langsung via
                                    WhatsApp.
                                </p>
                                <a
                                    href={csWhatsappUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-[#22C55E] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#16A34A]"
                                >
                                    <MessageCircle className="h-4 w-4" />
                                    Chat WhatsApp CS
                                </a>
                            </div>
                        </aside>

                        {/* Right Content */}
                        <div className="space-y-4">
                            {/* ORDERS TAB */}
                            {tab === 'orders' && capabilities.can_check_orders && (
                                <>
                                    <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5">
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                            <div>
                                                <h2 className="text-base font-bold text-[#19222A]">
                                                    Pesanan Saya
                                                </h2>
                                                <p className="text-xs text-[#797F85]">
                                                    Pantau status pesanan, resi pengiriman, dan garansi unit
                                                    Anda
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <div className="relative flex-1 sm:w-56">
                                                    <Search className="absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-[#797F85]" />
                                                    <input
                                                        type="text"
                                                        value={orderSearch}
                                                        onChange={(e) => setOrderSearch(e.target.value)}
                                                        placeholder="Cari no. pesanan / resi..."
                                                        className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] py-2 pr-3 pl-8 text-xs focus:border-[#006DEA] focus:bg-white focus:outline-none"
                                                    />
                                                </div>
                                                <Link
                                                    href="/lacak-pesanan"
                                                    className="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#006DEA] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#0050BD]"
                                                >
                                                    <Truck className="h-3.5 w-3.5" />
                                                    Lacak Resi
                                                </Link>
                                            </div>
                                        </div>

                                        <div className="mt-4 flex flex-wrap gap-2">
                                            {(
                                                [
                                                    ['all', `Semua (${orderFilterCounts.all})`],
                                                    [
                                                        'pending_payment',
                                                        `Menunggu Bayar (${orderFilterCounts.pending_payment})`,
                                                    ],
                                                    [
                                                        'processing',
                                                        `Diproses (${orderFilterCounts.processing})`,
                                                    ],
                                                    ['shipped', `Dikirim (${orderFilterCounts.shipped})`],
                                                    [
                                                        'completed',
                                                        `Selesai (${orderFilterCounts.completed})`,
                                                    ],
                                                ] as Array<[OrderFilter, string]>
                                            ).map(([key, label]) => (
                                                <button
                                                    key={key}
                                                    type="button"
                                                    onClick={() => setOrderFilter(key)}
                                                    className={`rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                                                        orderFilter === key
                                                            ? 'bg-[#006DEA] text-white'
                                                            : 'border border-[#E3E8EE] bg-[#F7F8F9] text-[#797F85] hover:text-[#19222A]'
                                                    }`}
                                                >
                                                    {label}
                                                </button>
                                            ))}
                                        </div>
                                    </div>

                                    {filteredOrders.length === 0 ? (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                            {orders.length === 0
                                                ? 'Belum ada pesanan.'
                                                : 'Tidak ada pesanan yang sesuai filter.'}
                                        </div>
                                    ) : (
                                        filteredOrders.map((o) => {
                                            const step = getOrderStep(o.status);
                                            const isCompleted = o.status === 'completed';
                                            const isCancelled = o.status === 'cancelled';

                                            return (
                                                <div
                                                    key={o.order_number}
                                                    className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                                >
                                                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#E3E8EE] pb-3">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <FileText className="h-4 w-4 text-[#006DEA]" />
                                                            <strong className="text-sm text-[#19222A]">
                                                                {o.order_number}
                                                            </strong>
                                                            <span className="text-[#797F85]">
                                                                • {o.created_at}
                                                            </span>
                                                        </div>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            {o.tracking_number && (
                                                                <span className="rounded-full bg-[#F7F8F9] px-3 py-1 text-[11px] font-medium text-[#797F85]">
                                                                    {o.courier_label || 'Kurir'} •{' '}
                                                                    {o.tracking_number}
                                                                </span>
                                                            )}
                                                            <span
                                                                className={`rounded-full px-3 py-1 text-[11px] font-bold ${
                                                                    isCompleted
                                                                        ? 'bg-[#E2EEDB] text-[#1C832A]'
                                                                        : isCancelled
                                                                          ? 'bg-[#FFE6E6] text-[#D33534]'
                                                                          : 'bg-[#E6F4FF] text-[#006DEA]'
                                                                }`}
                                                            >
                                                                {o.status_label}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-4">
                                                        <div className="flex items-center gap-3">
                                                            <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#F7F8F9] text-[#006DEA]">
                                                                <Laptop className="h-5 w-5" />
                                                            </span>
                                                            <div>
                                                                <div className="text-sm font-bold text-[#19222A]">
                                                                    {o.first_item_name ||
                                                                        `Pesanan ${o.order_number}`}
                                                                </div>
                                                                <div className="mt-0.5 text-[#797F85]">
                                                                    {o.items_count} unit
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div className="text-right">
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Total Belanja
                                                            </div>
                                                            <div className="text-base font-bold text-[#19222A]">
                                                                {formatRupiah(o.grand_total)}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {!isCancelled && !isCompleted && (
                                                        <div className="mt-4 hidden grid-cols-4 gap-2 rounded-2xl bg-[#F7F8F9] p-3 sm:grid">
                                                            {[
                                                                [1, 'Dibayar'],
                                                                [2, 'QC & Packing'],
                                                                [3, 'Sedang Dikirim'],
                                                                [4, 'Pesanan Selesai'],
                                                            ].map(([idx, label]) => {
                                                                const num = idx as number;
                                                                const done = step > num;
                                                                const current = step === num;
                                                                return (
                                                                    <div
                                                                        key={num}
                                                                        className="flex items-center gap-2 text-[11px]"
                                                                    >
                                                                        <span
                                                                            className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold ${
                                                                                done
                                                                                    ? 'bg-[#1C832A] text-white'
                                                                                    : current
                                                                                      ? 'bg-[#006DEA] text-white'
                                                                                      : 'bg-[#E3E8EE] text-[#797F85]'
                                                                            }`}
                                                                        >
                                                                            {done ? (
                                                                                <Check className="h-3 w-3" />
                                                                            ) : (
                                                                                num
                                                                            )}
                                                                        </span>
                                                                        <span
                                                                            className={
                                                                                current
                                                                                    ? 'font-bold text-[#006DEA]'
                                                                                    : done
                                                                                      ? 'font-semibold text-[#19222A]'
                                                                                      : 'text-[#797F85]'
                                                                            }
                                                                        >
                                                                            {label}
                                                                        </span>
                                                                    </div>
                                                                );
                                                            })}
                                                        </div>
                                                    )}

                                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2 pt-1">
                                                        <span className="text-[11px] font-medium text-[#797F85]">
                                                            {isCompleted
                                                                ? 'Pesanan selesai'
                                                                : 'Pantau status terbaru pesanan'}
                                                        </span>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            {o.tracking_number && (
                                                                <Link
                                                                    href={`/lacak-pesanan?order_number=${encodeURIComponent(o.order_number)}`}
                                                                    className="rounded-xl bg-[#E6F4FF] px-3.5 py-2 font-bold text-[#006DEA] hover:bg-[#DCEFFF]"
                                                                >
                                                                    Lacak Pengiriman
                                                                </Link>
                                                            )}
                                                            {isCompleted && (
                                                                <a
                                                                    href={`/pesanan/${o.order_number}/invoice`}
                                                                    className="rounded-xl border border-[#E3E8EE] px-3.5 py-2 font-semibold text-[#19222A] hover:bg-[#F7F8F9]"
                                                                >
                                                                    Unduh Invoice
                                                                </a>
                                                            )}
                                                            <Link
                                                                href={`/pesanan/${o.order_number}`}
                                                                className="rounded-xl bg-[#006DEA] px-4 py-2 font-bold text-white hover:bg-[#0050BD]"
                                                            >
                                                                Detail Pesanan
                                                            </Link>
                                                        </div>
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}

                                    {/* Bottom 2-Column Summary on Orders Tab */}
                                    <div className="grid gap-4 md:grid-cols-2">
                                        {capabilities.can_claim_warranties && (
                                            <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs">
                                                <div className="flex items-center justify-between">
                                                    <h3 className="text-sm font-bold text-[#19222A]">
                                                        Garansi Terdaftar
                                                    </h3>
                                                    <button
                                                        type="button"
                                                        onClick={() => setTab('warranties')}
                                                        className="font-bold text-[#006DEA] hover:underline"
                                                    >
                                                        Lihat Semua →
                                                    </button>
                                                </div>
                                                <div className="mt-3 space-y-2.5">
                                                    {warranties.length === 0 ? (
                                                        <div className="rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]">
                                                            Belum ada garansi terdaftar.
                                                        </div>
                                                    ) : (
                                                        warranties.slice(0, 3).map((w) => (
                                                            <div
                                                                key={w.id}
                                                                className="flex items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-3.5 py-3"
                                                            >
                                                                <div className="min-w-0">
                                                                    <div className="truncate font-bold text-[#19222A]">
                                                                        {w.product_name}
                                                                    </div>
                                                                    <div className="mt-0.5 text-[11px] text-[#797F85]">
                                                                        {w.warranty_code && (
                                                                            <span>{w.warranty_code} • </span>
                                                                        )}
                                                                        {w.source_label} • s.d. {w.ends_at}
                                                                    </div>
                                                                </div>
                                                                <span
                                                                    className={`shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                                                        w.is_active
                                                                            ? 'bg-[#E2EEDB] text-[#1C832A]'
                                                                            : 'bg-[#FFE6E6] text-[#D33534]'
                                                                    }`}
                                                                >
                                                                    {w.status_label}
                                                                </span>
                                                            </div>
                                                        ))
                                                    )}
                                                </div>
                                            </div>
                                        )}

                                        {capabilities.can_book_service && (
                                            <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs">
                                                <div className="flex items-center justify-between">
                                                    <h3 className="text-sm font-bold text-[#19222A]">
                                                        Booking Servis Aktif
                                                    </h3>
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setTab('bookings');
                                                            setShowBookingForm(true);
                                                        }}
                                                        className="font-bold text-[#006DEA] hover:underline"
                                                    >
                                                        + Buat Booking
                                                    </button>
                                                </div>
                                                <div className="mt-3 space-y-2.5">
                                                    {activeBookings.length === 0 ? (
                                                        <div className="rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]">
                                                            Belum ada booking servis aktif.
                                                        </div>
                                                    ) : (
                                                        activeBookings.slice(0, 3).map((b) => {
                                                            const st =
                                                                BOOKING_STATUS_LABELS[b.status] ?? {
                                                                    label: b.status,
                                                                    badge: 'bg-[#E6F4FF] text-[#006DEA]',
                                                                };
                                                            return (
                                                                <div
                                                                    key={b.booking_code}
                                                                    className="rounded-2xl bg-[#F7F8F9] px-3.5 py-3"
                                                                >
                                                                    <div className="flex items-center justify-between gap-2">
                                                                        <span className="font-bold text-[#006DEA]">
                                                                            {b.booking_code}
                                                                        </span>
                                                                        <span
                                                                            className={`rounded-full px-2.5 py-0.5 text-[10px] font-bold ${st.badge}`}
                                                                        >
                                                                            {st.label}
                                                                        </span>
                                                                    </div>
                                                                    <div className="mt-1 font-bold text-[#19222A]">
                                                                        {b.device_brand_model}
                                                                        {b.service_title &&
                                                                            ` — ${b.service_title}`}
                                                                    </div>
                                                                    <div className="mt-0.5 text-[11px] text-[#797F85]">
                                                                        {b.scheduled_at
                                                                            ? `Jadwal: ${b.scheduled_at}`
                                                                            : SERVICE_METHOD_LABELS[
                                                                                  b.service_method
                                                                              ] || b.service_method}
                                                                    </div>
                                                                </div>
                                                            );
                                                        })
                                                    )}
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                </>
                            )}

                            {/* WARRANTIES TAB */}
                            {tab === 'warranties' && capabilities.can_claim_warranties && (
                                <>
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5">
                                        <div>
                                            <h2 className="text-base font-bold text-[#19222A]">
                                                Garansi Saya
                                            </h2>
                                            <p className="text-xs text-[#797F85]">
                                                Kelola garansi produk maupun layanan terdaftar dan ajukan
                                                klaim garansi resmi atau toko
                                            </p>
                                        </div>
                                        <Link
                                            href="/cek-garansi"
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA] hover:bg-[#DCEFFF]"
                                        >
                                            <ShieldCheck className="h-4 w-4" /> Cek Garansi Lain
                                        </Link>
                                    </div>

                                    {warranties.length === 0 ? (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                            Belum ada garansi terdaftar.
                                        </div>
                                    ) : (
                                        warranties.map((w) => (
                                            <div
                                                key={w.id}
                                                className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                            >
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div className="flex items-start gap-3">
                                                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#F7F8F9] text-[#006DEA]">
                                                            <ShieldCheck className="h-5 w-5" />
                                                        </span>
                                                        <div>
                                                            <div className="text-sm font-bold text-[#19222A]">
                                                                {w.product_name}
                                                            </div>
                                                            <div className="mt-0.5 text-[#797F85]">
                                                                {w.warranty_code && (
                                                                    <>
                                                                        ID Garansi:{' '}
                                                                        <strong className="text-[#19222A]">
                                                                            {w.warranty_code}
                                                                        </strong>{' '}
                                                                        •{' '}
                                                                    </>
                                                                )}
                                                                <span>Sumber: {w.source_label || 'Produk'}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <span
                                                        className={`inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-bold ${
                                                            w.is_active
                                                                ? 'bg-[#E2EEDB] text-[#1C832A]'
                                                                : 'bg-[#FFE6E6] text-[#D33534]'
                                                        }`}
                                                    >
                                                        <Check className="h-3 w-3" />
                                                        {w.is_active ? 'Garansi Aktif' : w.status_label}
                                                    </span>
                                                </div>

                                                <div className="mt-4 grid gap-3 rounded-2xl bg-[#F7F8F9] p-4 sm:grid-cols-4">
                                                    <div>
                                                        <div className="text-[11px] text-[#797F85]">
                                                            Jenis Garansi
                                                        </div>
                                                        <div className="mt-0.5 font-bold text-[#19222A]">
                                                            {w.warranty_type_label}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div className="text-[11px] text-[#797F85]">
                                                            Garansi Dibuat
                                                        </div>
                                                        <div className="mt-0.5 font-bold text-[#19222A]">
                                                            {w.generated_at || w.starts_at || '-'}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div className="text-[11px] text-[#797F85]">
                                                            Berlaku Hingga
                                                        </div>
                                                        <div className="mt-0.5 font-bold text-[#19222A]">
                                                            {w.starts_at} – {w.ends_at}
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div className="text-[11px] text-[#797F85]">
                                                            Pemakaian Garansi
                                                        </div>
                                                        <div className="mt-0.5 font-bold text-[#19222A]">
                                                            {w.claims.length > 0
                                                                ? `Dipakai ${w.claims_count ?? w.claims.length}x`
                                                                : 'Belum pernah dipakai'}
                                                        </div>
                                                    </div>
                                                </div>

                                                {w.claims.length > 0 && (
                                                    <div className="mt-3 space-y-1.5 border-t border-[#E3E8EE] pt-3 text-[11px] text-[#797F85]">
                                                        {w.claims.map((c) => (
                                                            <div
                                                                key={c.claim_number}
                                                                className="rounded-xl bg-[#F7F8F9] px-3 py-2"
                                                            >
                                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                                    <span>
                                                                        Klaim{' '}
                                                                        <strong className="text-[#19222A]">
                                                                            {c.claim_number}
                                                                        </strong>
                                                                        {c.created_at &&
                                                                            ` · Dipakai: ${c.created_at}`}
                                                                        {c.resolved_at &&
                                                                            ` · Selesai: ${c.resolved_at}`}
                                                                    </span>
                                                                    <span className="font-bold text-[#19222A]">
                                                                        {c.status_label}
                                                                    </span>
                                                                </div>
                                                                {c.resolution_notes && (
                                                                    <div className="mt-1 text-[#1C832A]">
                                                                        Penyelesaian: {c.resolution_notes}
                                                                    </div>
                                                                )}
                                                                {c.rejection_reason && (
                                                                    <div className="mt-1 text-[#D33534]">
                                                                        Alasan penolakan: {c.rejection_reason}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        ))}
                                                    </div>
                                                )}

                                                <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                                                    <span className="text-[11px] text-[#797F85]">
                                                        {w.coverage_summary ||
                                                            'Simpan bukti transaksi & segel garansi tetap utuh untuk proses klaim cepat.'}
                                                    </span>
                                                    {w.is_active && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setClaimWarrantyId(
                                                                    claimWarrantyId === w.id ? null : w.id,
                                                                )
                                                            }
                                                            className="rounded-xl bg-[#006DEA] px-4 py-2 font-bold text-white hover:bg-[#0050BD]"
                                                        >
                                                            Ajukan Klaim
                                                        </button>
                                                    )}
                                                </div>

                                                {claimWarrantyId === w.id && (
                                                    <form
                                                        onSubmit={(e) => submitClaim(e, w.id)}
                                                        className="mt-4 space-y-3 border-t border-[#E3E8EE] pt-4"
                                                    >
                                                        <textarea
                                                            required
                                                            rows={3}
                                                            placeholder="Jelaskan kendala perangkat atau layanan secara detail..."
                                                            value={claimForm.data.issue_description}
                                                            onChange={(e) =>
                                                                claimForm.setData(
                                                                    'issue_description',
                                                                    e.target.value,
                                                                )
                                                            }
                                                            className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3 text-xs"
                                                        />
                                                        <div className="flex justify-end gap-2">
                                                            <button
                                                                type="button"
                                                                onClick={() => setClaimWarrantyId(null)}
                                                                className="rounded-xl border border-[#E3E8EE] px-4 py-2 font-semibold text-[#797F85]"
                                                            >
                                                                Batal
                                                            </button>
                                                            <button
                                                                type="submit"
                                                                disabled={claimForm.processing}
                                                                className="rounded-xl bg-[#006DEA] px-5 py-2 font-bold text-white"
                                                            >
                                                                {claimForm.processing
                                                                    ? 'Mengirim...'
                                                                    : 'Kirim Klaim Garansi'}
                                                            </button>
                                                        </div>
                                                    </form>
                                                )}
                                            </div>
                                        ))
                                    )}

                                    {/* Riwayat Klaim Garansi Card */}
                                    <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs">
                                        <h3 className="text-sm font-bold text-[#19222A]">
                                            Riwayat Klaim Garansi
                                        </h3>
                                        {allClaims.length === 0 ? (
                                            <div className="mt-3 flex items-center gap-2 rounded-2xl bg-[#F7F8F9] p-4 text-[#797F85]">
                                                <Info className="h-4 w-4 shrink-0 text-[#006DEA]" />
                                                Belum ada pengajuan klaim garansi. Semua unit dan layanan Anda
                                                dalam kondisi prima.
                                            </div>
                                        ) : (
                                            <div className="mt-3 space-y-2">
                                                {allClaims.map((c) => (
                                                    <div
                                                        key={c.claim_number}
                                                        className="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3"
                                                    >
                                                        <div>
                                                            <strong className="text-[#19222A]">
                                                                {c.claim_number}
                                                            </strong>{' '}
                                                            • {c.product_name}
                                                            {c.warranty_code && ` (${c.warranty_code})`}
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Diajukan: {c.created_at || '-'}
                                                            </div>
                                                        </div>
                                                        <span className="rounded-full bg-[#E6F4FF] px-3 py-1 text-[11px] font-bold text-[#006DEA]">
                                                            {c.status_label}
                                                        </span>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                </>
                            )}

                            {/* BOOKINGS TAB */}
                            {tab === 'bookings' && capabilities.can_book_service && (
                                <>
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5">
                                        <div>
                                            <h2 className="text-base font-bold text-[#19222A]">
                                                Booking Servis &amp; Perawatan
                                            </h2>
                                            <p className="text-xs text-[#797F85]">
                                                Jadwalkan servis laptop, upgrade SSD/RAM, atau pembersihan
                                                berkala di toko
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setShowBookingForm((prev) => !prev)}
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white hover:bg-[#0050BD]"
                                        >
                                            <Plus className="h-4 w-4" />
                                            {showBookingForm ? 'Tutup Form' : 'Buat Booking Baru'}
                                        </button>
                                    </div>

                                    {showBookingForm && (
                                        <form
                                            onSubmit={submitBooking}
                                            className="space-y-3 rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                        >
                                            <h3 className="text-sm font-bold text-[#19222A]">
                                                Form Booking Servis
                                            </h3>
                                            <div className="grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label className="text-[11px] font-semibold">
                                                        Pilih Layanan
                                                    </label>
                                                    <select
                                                        required
                                                        value={bookingForm.data.service_id}
                                                        onChange={(e) =>
                                                            bookingForm.setData('service_id', e.target.value)
                                                        }
                                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                    >
                                                        {services.map((s) => (
                                                            <option key={s.id} value={s.id}>
                                                                {s.title}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                                <div>
                                                    <label className="text-[11px] font-semibold">
                                                        Metode Layanan
                                                    </label>
                                                    <select
                                                        value={bookingForm.data.service_method}
                                                        onChange={(e) =>
                                                            bookingForm.setData(
                                                                'service_method',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                    >
                                                        <option value="workshop">Datang ke Workshop</option>
                                                        <option value="pickup">Pickup Kurir</option>
                                                        <option value="home_service">Home Service</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label className="text-[11px] font-semibold">
                                                        Nama Pemesan
                                                    </label>
                                                    <input
                                                        type="text"
                                                        required
                                                        value={bookingForm.data.customer_name}
                                                        onChange={(e) =>
                                                            bookingForm.setData(
                                                                'customer_name',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                    />
                                                </div>
                                                <div>
                                                    <label className="text-[11px] font-semibold">
                                                        No. WhatsApp
                                                    </label>
                                                    <input
                                                        type="text"
                                                        required
                                                        value={bookingForm.data.customer_phone}
                                                        onChange={(e) =>
                                                            bookingForm.setData(
                                                                'customer_phone',
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                    />
                                                </div>
                                            </div>
                                            <div>
                                                <label className="text-[11px] font-semibold">
                                                    Merek &amp; Tipe Laptop
                                                </label>
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Mis. Lenovo ThinkPad T14 Gen 2"
                                                    value={bookingForm.data.device_brand_model}
                                                    onChange={(e) =>
                                                        bookingForm.setData(
                                                            'device_brand_model',
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                            </div>
                                            <div>
                                                <label className="text-[11px] font-semibold">
                                                    Keluhan / Kebutuhan
                                                </label>
                                                <textarea
                                                    required
                                                    rows={3}
                                                    placeholder="Jelaskan keluhan laptop atau kebutuhan servis/upgrade..."
                                                    value={bookingForm.data.issue_description}
                                                    onChange={(e) =>
                                                        bookingForm.setData(
                                                            'issue_description',
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3"
                                                />
                                            </div>
                                            <div className="flex justify-end">
                                                <button
                                                    type="submit"
                                                    disabled={bookingForm.processing}
                                                    className="rounded-xl bg-[#006DEA] px-5 py-2.5 font-bold text-white"
                                                >
                                                    {bookingForm.processing
                                                        ? 'Mengirim...'
                                                        : 'Kirim Booking Servis'}
                                                </button>
                                            </div>
                                        </form>
                                    )}

                                    {activeBookings.length === 0 ? (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                            Belum ada booking servis aktif. Klik &quot;Buat Booking Baru&quot;
                                            untuk menjadwalkan servis.
                                        </div>
                                    ) : (
                                        activeBookings.map((b) => {
                                            const st = BOOKING_STATUS_LABELS[b.status] ?? {
                                                label: b.status,
                                                badge: 'bg-[#E6F4FF] text-[#006DEA]',
                                            };
                                            const cost = b.final_cost || b.estimated_cost;
                                            return (
                                                <div
                                                    key={b.booking_code}
                                                    className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                                >
                                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                                        <div className="flex items-center gap-2">
                                                            <Wrench className="h-4 w-4 text-[#006DEA]" />
                                                            <strong className="text-sm text-[#19222A]">
                                                                Tiket #{b.booking_code}
                                                            </strong>
                                                            <span className="text-[#797F85]">
                                                                • Dibuat {b.created_at}
                                                            </span>
                                                        </div>
                                                        <span
                                                            className={`rounded-full px-3 py-1 text-[11px] font-bold ${st.badge}`}
                                                        >
                                                            {st.label}
                                                        </span>
                                                    </div>

                                                    <div className="mt-4 grid gap-3 rounded-2xl bg-[#F7F8F9] p-4 sm:grid-cols-4">
                                                        <div>
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Perangkat
                                                            </div>
                                                            <div className="mt-0.5 font-bold text-[#19222A]">
                                                                {b.device_brand_model}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Layanan
                                                            </div>
                                                            <div className="mt-0.5 font-bold text-[#19222A]">
                                                                {b.service_title || 'Servis Laptop'}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Jadwal / Metode
                                                            </div>
                                                            <div className="mt-0.5 font-bold text-[#19222A]">
                                                                {b.scheduled_at ||
                                                                    SERVICE_METHOD_LABELS[
                                                                        b.service_method
                                                                    ] ||
                                                                    b.service_method}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <div className="text-[11px] text-[#797F85]">
                                                                Estimasi Biaya
                                                            </div>
                                                            <div className="mt-0.5 font-bold text-[#19222A]">
                                                                {cost ? formatRupiah(cost) : 'Menunggu cek'}
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                                        <span className="text-[11px] text-[#797F85]">
                                                            Lokasi: {store.name} ({store.address})
                                                        </span>
                                                        <a
                                                            href={buildWhatsappUrl(
                                                                store.whatsapp,
                                                                `Halo teknisi Andixi Laptop, saya ingin menanyakan tiket ${b.booking_code}.`,
                                                            )}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="rounded-xl bg-[#E6F4FF] px-4 py-2 font-bold text-[#006DEA] hover:bg-[#DCEFFF]"
                                                        >
                                                            Chat Teknisi
                                                        </a>
                                                    </div>
                                                </div>
                                            );
                                        })
                                    )}

                                    {completedBookings.length > 0 && (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs">
                                            <h3 className="text-sm font-bold text-[#19222A]">
                                                Riwayat Servis Selesai
                                            </h3>
                                            <div className="mt-3 space-y-2.5">
                                                {completedBookings.map((b) => {
                                                    const st = BOOKING_STATUS_LABELS[b.status] ?? {
                                                        label: b.status,
                                                        badge: 'bg-[#E2EEDB] text-[#1C832A]',
                                                    };
                                                    return (
                                                        <div
                                                            key={b.booking_code}
                                                            className="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3"
                                                        >
                                                            <div>
                                                                <div className="font-bold text-[#19222A]">
                                                                    {b.booking_code} •{' '}
                                                                    {b.service_title || 'Servis'} —{' '}
                                                                    {b.device_brand_model}
                                                                </div>
                                                                <div className="mt-0.5 text-[11px] text-[#797F85]">
                                                                    Dibuat {b.created_at}
                                                                </div>
                                                            </div>
                                                            <span
                                                                className={`rounded-full px-3 py-1 text-[11px] font-bold ${st.badge}`}
                                                            >
                                                                {st.label}
                                                            </span>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    )}
                                </>
                            )}

                            {/* WISHLIST TAB */}
                            {tab === 'wishlist' && (
                                <>
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5">
                                        <div>
                                            <h2 className="text-base font-bold text-[#19222A]">
                                                Wishlist Saya ({wishlistProducts.length})
                                            </h2>
                                            <p className="text-xs text-[#797F85]">
                                                Simpan laptop incaran Anda dan pantau ketersediaan stok
                                                terbaru
                                            </p>
                                        </div>
                                        <Link
                                            href="/toko"
                                            className="rounded-xl bg-[#E6F4FF] px-4 py-2 text-xs font-bold text-[#006DEA] hover:bg-[#DCEFFF]"
                                        >
                                            Jelajahi Katalog →
                                        </Link>
                                    </div>

                                    {wishlistProducts.length === 0 ? (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                            Wishlist Anda masih kosong.
                                        </div>
                                    ) : (
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            {wishlistProducts.map((p) => (
                                                <ProductCard key={p.id} product={p} />
                                            ))}
                                        </div>
                                    )}
                                </>
                            )}

                            {/* ADDRESSES TAB */}
                            {tab === 'addresses' && (
                                <>
                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-[#E3E8EE] bg-white p-5">
                                        <div>
                                            <h2 className="text-base font-bold text-[#19222A]">
                                                Buku Alamat ({addresses.length})
                                            </h2>
                                            <p className="text-xs text-[#797F85]">
                                                Kelola alamat pengiriman terverifikasi kecamatan &amp; kode
                                                pos untuk checkout cepat
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setShowAddressForm((prev) => !prev)}
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-[#006DEA] px-4 py-2 text-xs font-bold text-white hover:bg-[#0050BD]"
                                        >
                                            <Plus className="h-4 w-4" />
                                            {showAddressForm ? 'Tutup Form' : 'Tambah Alamat'}
                                        </button>
                                    </div>

                                    {showAddressForm && (
                                        <form
                                            onSubmit={submitAddress}
                                            className="space-y-3 rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                        >
                                            <h3 className="text-sm font-bold text-[#19222A]">
                                                Tambah Alamat Baru
                                            </h3>
                                            <div>
                                                <label className="text-[11px] font-semibold">
                                                    Cari Kecamatan / Kota (Opsional, untuk otomatis hitung
                                                    ongkir)
                                                </label>
                                                <input
                                                    type="text"
                                                    placeholder="Ketik kecamatan atau kota..."
                                                    value={destQuery}
                                                    onChange={(e) => {
                                                        const val = e.target.value;
                                                        setDestQuery(val);
                                                        if (val.trim().length < 3) {
                                                            setDestinations([]);
                                                        }
                                                    }}
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                {destinations.length > 0 && (
                                                    <div className="mt-1 max-h-40 overflow-y-auto rounded-xl border border-[#E3E8EE] bg-white shadow">
                                                        {destinations.map((dest) => (
                                                            <button
                                                                key={dest.id}
                                                                type="button"
                                                                onClick={() => selectDestination(dest)}
                                                                className="block w-full px-3 py-2 text-left text-[11px] hover:bg-[#E6F4FF]"
                                                            >
                                                                {dest.label ||
                                                                    `${dest.district}, ${dest.city}, ${dest.province}`}
                                                            </button>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                            <div className="grid grid-cols-2 gap-3">
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Label (Rumah/Kantor)"
                                                    value={addressForm.data.label}
                                                    onChange={(e) =>
                                                        addressForm.setData('label', e.target.value)
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Penerima"
                                                    value={addressForm.data.recipient_name}
                                                    onChange={(e) =>
                                                        addressForm.setData(
                                                            'recipient_name',
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Telepon"
                                                    value={addressForm.data.phone}
                                                    onChange={(e) =>
                                                        addressForm.setData('phone', e.target.value)
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Kode Pos"
                                                    value={addressForm.data.postal_code}
                                                    onChange={(e) =>
                                                        addressForm.setData('postal_code', e.target.value)
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Provinsi"
                                                    value={addressForm.data.province_name}
                                                    onChange={(e) =>
                                                        addressForm.setData(
                                                            'province_name',
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                                <input
                                                    type="text"
                                                    required
                                                    placeholder="Kota"
                                                    value={addressForm.data.city_name}
                                                    onChange={(e) =>
                                                        addressForm.setData('city_name', e.target.value)
                                                    }
                                                    className="rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                                />
                                            </div>
                                            <input
                                                type="text"
                                                required
                                                placeholder="Kecamatan"
                                                value={addressForm.data.district_name}
                                                onChange={(e) =>
                                                    addressForm.setData('district_name', e.target.value)
                                                }
                                                className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3 py-2"
                                            />
                                            <textarea
                                                required
                                                rows={2}
                                                placeholder="Alamat lengkap (jalan, RT/RW, patokan)"
                                                value={addressForm.data.address_line}
                                                onChange={(e) =>
                                                    addressForm.setData('address_line', e.target.value)
                                                }
                                                className="w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] p-3"
                                            />
                                            <div className="flex justify-end">
                                                <button
                                                    type="submit"
                                                    disabled={addressForm.processing}
                                                    className="rounded-xl bg-[#006DEA] px-5 py-2.5 font-bold text-white"
                                                >
                                                    {addressForm.processing
                                                        ? 'Menyimpan...'
                                                        : 'Simpan Alamat'}
                                                </button>
                                            </div>
                                        </form>
                                    )}

                                    {addresses.length === 0 ? (
                                        <div className="rounded-3xl border border-[#E3E8EE] bg-white p-8 text-center text-xs text-[#797F85]">
                                            Belum ada alamat tersimpan.
                                        </div>
                                    ) : (
                                        addresses.map((a) => (
                                            <div
                                                key={a.id}
                                                className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs"
                                            >
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2">
                                                        <MapPin className="h-4 w-4 text-[#006DEA]" />
                                                        <strong className="text-sm text-[#19222A]">
                                                            {a.label}
                                                        </strong>
                                                        {a.is_default && (
                                                            <span className="rounded-full bg-[#E6F4FF] px-2.5 py-0.5 text-[11px] font-bold text-[#006DEA]">
                                                                Alamat Utama
                                                            </span>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => router.delete(`/akun/alamat/${a.id}`)}
                                                        className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[#D33534] hover:bg-[#FFF5F5]"
                                                        aria-label="Hapus alamat"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Hapus
                                                    </button>
                                                </div>
                                                <div className="mt-2 font-bold text-[#19222A]">
                                                    {a.recipient_name} • {a.phone}
                                                </div>
                                                <div className="mt-1 leading-relaxed text-[#797F85]">
                                                    {a.address_line}
                                                    <br />
                                                    Kec. {a.district_name}, {a.city_name}, {a.province_name}{' '}
                                                    {a.postal_code}
                                                </div>
                                                {!a.is_default && (
                                                    <div className="mt-3">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                router.patch(`/akun/alamat/${a.id}/utama`)
                                                            }
                                                            className="rounded-xl bg-[#E6F4FF] px-3.5 py-1.5 font-bold text-[#006DEA] hover:bg-[#DCEFFF]"
                                                        >
                                                            Jadikan Utama
                                                        </button>
                                                    </div>
                                                )}
                                            </div>
                                        ))
                                    )}
                                </>
                            )}

                            {/* PROFILE TAB */}
                            {tab === 'profile' && (
                                <>
                                    <form
                                        onSubmit={submitProfile}
                                        className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs sm:p-6"
                                    >
                                        <h2 className="text-base font-bold text-[#19222A]">
                                            Data Diri &amp; Kontak
                                        </h2>
                                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                            <div>
                                                <label className="text-[11px] font-semibold text-[#797F85]">
                                                    Nama Lengkap
                                                </label>
                                                <input
                                                    type="text"
                                                    required
                                                    value={profileForm.data.name}
                                                    onChange={(e) =>
                                                        profileForm.setData('name', e.target.value)
                                                    }
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs font-medium text-[#19222A]"
                                                />
                                            </div>
                                            <div>
                                                <label className="text-[11px] font-semibold text-[#797F85]">
                                                    Email
                                                </label>
                                                <input
                                                    type="email"
                                                    disabled
                                                    value={auth.user?.email || ''}
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F1F4F7] px-3.5 py-2.5 text-xs text-[#797F85]"
                                                />
                                            </div>
                                            <div>
                                                <label className="text-[11px] font-semibold text-[#797F85]">
                                                    Nomor WhatsApp
                                                </label>
                                                <input
                                                    type="text"
                                                    required
                                                    value={profileForm.data.phone}
                                                    onChange={(e) =>
                                                        profileForm.setData('phone', e.target.value)
                                                    }
                                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs font-medium text-[#19222A]"
                                                />
                                            </div>
                                        </div>
                                        <div className="mt-5">
                                            <button
                                                type="submit"
                                                disabled={profileForm.processing}
                                                className="rounded-xl bg-[#006DEA] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#0050BD]"
                                            >
                                                {profileForm.processing
                                                    ? 'Menyimpan...'
                                                    : 'Simpan Perubahan'}
                                            </button>
                                        </div>
                                    </form>

                                    <div className="rounded-3xl border border-[#E3E8EE] bg-white p-5 text-xs sm:p-6">
                                        <h3 className="text-sm font-bold text-[#19222A]">
                                            Keamanan Akun &amp; Notifikasi
                                        </h3>
                                        <div className="mt-3 space-y-2.5">
                                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-[#F7F8F9] px-4 py-3">
                                                <div>
                                                    <div className="font-bold text-[#19222A]">
                                                        Notifikasi Email &amp; WhatsApp Pesanan
                                                    </div>
                                                    <div className="text-[11px] text-[#797F85]">
                                                        Terima update resi, garansi, dan jadwal servis
                                                        otomatis
                                                    </div>
                                                </div>
                                                <span className="rounded-full bg-[#E2EEDB] px-3 py-1 text-[11px] font-bold text-[#1C832A]">
                                                    Aktif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </SiteLayout>
    );
}
