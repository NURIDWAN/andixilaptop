import { Link, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Cpu, Laptop, Play, Sparkles, Truck, Wrench } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { HeroBanner } from '@/Components/HeroBanner';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl } from '@/lib/format';
import { ServiceData, SharedPageProps } from '@/types/storefront';

interface ServicesCmsData {
    hero_badge: string;
    hero_title: string;
    hero_subtitle: string;
    hero_image: string;
    hero_trust: string;
    workflow_title: string;
    workflow_steps: Array<{ number: string; title: string; description: string }>;
    pricing_title: string;
    pricing_note: string;
}

interface ServicesPageProps {
    services: ServiceData[];
    categories: string[];
    cms: ServicesCmsData;
}

const CATEGORY_ICON_MAP: Record<string, typeof Wrench> = {
    'Service Laptop': Wrench,
    'Service MacBook': Laptop,
    'Upgrade RAM & SSD': Cpu,
    'Home Service & Trade-In': Truck,
};

export default function Services({ services, categories, cms }: ServicesPageProps) {
    const { auth, store } = usePage<SharedPageProps>().props;
    const [activeCategory, setActiveCategory] = useState('Semua Layanan');
    const tabs = ['Semua Layanan', ...categories];

    const bookingForm = useForm({
        service_id: services[0]?.id ? String(services[0].id) : '',
        customer_name: auth.user?.name || '',
        customer_phone: auth.user?.phone || auth.user?.default_address?.phone || '',
        customer_email: auth.user?.email || '',
        device_brand_model: '',
        service_method: 'workshop',
        issue_description: '',
    });

    const filtered =
        activeCategory === 'Semua Layanan'
            ? services
            : services.filter((s) => s.category === activeCategory);

    const pricingServices = services.filter((s) => s.show_in_pricing_table);

    const handleBookService = (e: FormEvent) => {
        e.preventDefault();
        bookingForm.post('/layanan/booking', {
            preserveScroll: true,
            onSuccess: () => bookingForm.reset('device_brand_model', 'issue_description'),
        });
    };

    const selectServiceForBooking = (serviceId: number) => {
        bookingForm.setData('service_id', String(serviceId));
        document.getElementById('booking-service-form')?.scrollIntoView({ behavior: 'smooth' });
    };

    return (
        <SiteLayout variant="company" activeNav="services">
            <SeoHead
                title="Layanan Service, Upgrade RAM/SSD & Trade-In"
                description={`Service laptop & MacBook bergaransi, upgrade RAM & SSD NVMe instan, deep cleaning, serta tukar tambah di workshop ${store.name}.`}
            />

            {/* Hero */}
            <HeroBanner imageSrc={cms.hero_image} imageAlt={`Layanan Service dan Upgrade ${store.name}`}>
                <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white uppercase backdrop-blur">
                    <Wrench className="h-3.5 w-3.5" />
                    {cms.hero_badge}
                </span>
                <h1 className="mt-4 text-3xl font-bold text-white sm:text-4xl">{cms.hero_title}</h1>
                <p className="mt-3 text-sm leading-relaxed text-[#E6F4FF]">{cms.hero_subtitle}</p>

                <div className="mt-6 flex flex-wrap items-center gap-4">
                    <a
                        href="#booking-service-form"
                        className="rounded-full bg-[#0A1E5C] px-6 py-3 text-xs font-bold text-white hover:bg-[#001440]"
                    >
                        Booking Service
                    </a>
                    <a
                        href={buildWhatsappUrl(
                            store.whatsapp,
                            `Halo ${store.name}, saya ingin tanya estimasi biaya service/upgrade.`,
                        )}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-2 rounded-full bg-white/15 px-5 py-3 text-xs font-semibold text-white hover:bg-white/25"
                    >
                        <Play className="h-3.5 w-3.5 fill-current" />
                        Tanya Estimasi Biaya →
                    </a>
                </div>

                {cms.hero_trust && (
                    <div className="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-[#19222A] shadow-sm">
                        <CheckCircle2 className="h-4 w-4 text-[#1C832A]" />
                        {cms.hero_trust}
                    </div>
                )}
            </HeroBanner>

            {/* Category Tabs & Service Grid */}
            <section className="mx-auto max-w-[1200px] px-4 py-10 sm:px-6">
                <div className="flex flex-wrap gap-3 border-b border-[#E3E8EE] pb-3">
                    {tabs.map((tab) => (
                        <button
                            key={tab}
                            type="button"
                            onClick={() => setActiveCategory(tab)}
                            className={`rounded-full px-4 py-1.5 text-xs font-semibold transition ${
                                activeCategory === tab
                                    ? 'bg-[#006DEA] text-white'
                                    : 'text-[#797F85] hover:bg-[#E6F4FF] hover:text-[#006DEA]'
                            }`}
                        >
                            {tab}
                        </button>
                    ))}
                </div>

                <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    {filtered.map((srv) => {
                        const Icon = CATEGORY_ICON_MAP[srv.category] ?? Sparkles;
                        return (
                            <div
                                key={srv.id}
                                className="flex flex-col rounded-2xl border border-[#E3E8EE] bg-white p-6"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]">
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    {srv.badge && (
                                        <span className="rounded-full bg-[#E2EEDB] px-3 py-1 text-[11px] font-bold text-[#1C832A]">
                                            {srv.badge}
                                        </span>
                                    )}
                                </div>

                                <h2 className="mt-4 text-base font-bold text-[#19222A]">{srv.title}</h2>
                                <p className="mt-2 flex-1 text-xs leading-relaxed text-[#797F85]">
                                    {srv.description}
                                </p>

                                <div className="mt-5 flex items-center justify-between border-t border-[#E3E8EE] pt-4">
                                    <div>
                                        <div className="text-sm font-bold text-[#006DEA]">
                                            {srv.price_label || 'Hubungi Teknisi'}
                                        </div>
                                        {srv.estimated_duration && (
                                            <div className="text-[11px] text-[#797F85]">
                                                Estimasi: {srv.estimated_duration}
                                            </div>
                                        )}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => selectServiceForBooking(srv.id)}
                                        className="rounded-full border border-[#006DEA] px-4 py-1.5 text-xs font-semibold text-[#006DEA] hover:bg-[#006DEA] hover:text-white"
                                    >
                                        Pesan Layanan
                                    </button>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </section>

            {/* Workflow Steps 01-04 */}
            {cms.workflow_steps.length > 0 && (
                <section className="mx-auto max-w-[1200px] px-4 py-6 sm:px-6">
                    <div className="rounded-3xl bg-[#E1F1FF] p-6 sm:p-8">
                        <h2 className="text-xl font-bold text-[#19222A]">
                            {cms.workflow_title} di {store.name}
                        </h2>
                        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {cms.workflow_steps.map((step) => (
                                <div key={step.number} className="rounded-2xl bg-white p-5">
                                    <div className="text-lg font-bold text-[#006DEA]">{step.number}</div>
                                    <h3 className="mt-2 text-sm font-bold text-[#19222A]">{step.title}</h3>
                                    <p className="mt-1.5 text-xs leading-relaxed text-[#797F85]">
                                        {step.description}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* Transparent Pricing Table */}
            {pricingServices.length > 0 && (
                <section className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                    <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-lg font-bold text-[#19222A]">{cms.pricing_title}</h2>
                            {cms.pricing_note && (
                                <span className="text-[11px] text-[#797F85]">{cms.pricing_note}</span>
                            )}
                        </div>

                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b border-[#E3E8EE] text-[#797F85]">
                                        <th className="py-3 pr-4 font-semibold">JENIS LAYANAN / PERBAIKAN</th>
                                        <th className="py-3 pr-4 font-semibold">ESTIMASI WAKTU</th>
                                        <th className="py-3 pr-4 font-semibold">BIAYA MULAI DARI</th>
                                        <th className="py-3 font-semibold">GARANSI</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-[#E3E8EE]">
                                    {pricingServices.map((srv) => (
                                        <tr key={srv.id}>
                                            <td className="py-3 pr-4 font-medium text-[#19222A]">{srv.title}</td>
                                            <td className="py-3 pr-4 text-[#797F85]">
                                                {srv.estimated_duration || '-'}
                                            </td>
                                            <td className="py-3 pr-4 font-bold text-[#006DEA]">
                                                {srv.price_label || '-'}
                                            </td>
                                            <td className="py-3 text-[#19222A]">
                                                {srv.warranty_label || srv.badge || '-'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            )}

            {/* Interactive Service Booking Form */}
            <section id="booking-service-form" className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="rounded-3xl border border-[#E3E8EE] bg-white p-6 sm:p-8">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-xl font-bold text-[#19222A]">Form Booking Antrean Service</h2>
                            <p className="mt-1 text-xs text-[#797F85]">
                                Dapatkan kode booking langsung untuk penanganan prioritas di workshop kami.
                            </p>
                        </div>
                        <Link
                            href="/kontak"
                            className="text-xs font-semibold text-[#006DEA] hover:underline"
                        >
                            Lihat Alamat &amp; Peta Workshop →
                        </Link>
                    </div>

                    <form onSubmit={handleBookService} className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Pilih Layanan</label>
                            <select
                                value={bookingForm.data.service_id}
                                onChange={(e) => bookingForm.setData('service_id', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            >
                                <option value="">Diagnosa / Konsultasi Umum</option>
                                {services.map((srv) => (
                                    <option key={srv.id} value={srv.id}>
                                        {srv.title} ({srv.price_label})
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Metode Layanan</label>
                            <select
                                value={bookingForm.data.service_method}
                                onChange={(e) => bookingForm.setData('service_method', e.target.value)}
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            >
                                <option value="workshop">Datang ke Workshop</option>
                                <option value="pickup">Pickup Kurir</option>
                                <option value="home_service">Home Service</option>
                            </select>
                        </div>

                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Nama Lengkap</label>
                            <input
                                type="text"
                                required
                                value={bookingForm.data.customer_name}
                                onChange={(e) => bookingForm.setData('customer_name', e.target.value)}
                                placeholder="Nama Anda"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>

                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Nomor WhatsApp</label>
                            <input
                                type="text"
                                required
                                value={bookingForm.data.customer_phone}
                                onChange={(e) => bookingForm.setData('customer_phone', e.target.value)}
                                placeholder="0812-xxxx-xxxx"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>

                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">
                                Merek &amp; Tipe Laptop / MacBook
                            </label>
                            <input
                                type="text"
                                required
                                value={bookingForm.data.device_brand_model}
                                onChange={(e) => bookingForm.setData('device_brand_model', e.target.value)}
                                placeholder="Contoh: MacBook Pro M1 / ThinkPad T14"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>

                        <div>
                            <label className="text-xs font-semibold text-[#19222A]">Email (Opsional)</label>
                            <input
                                type="email"
                                value={bookingForm.data.customer_email}
                                onChange={(e) => bookingForm.setData('customer_email', e.target.value)}
                                placeholder="nama@email.com"
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="text-xs font-semibold text-[#19222A]">
                                Keluhan / Kebutuhan Upgrade
                            </label>
                            <textarea
                                required
                                rows={3}
                                value={bookingForm.data.issue_description}
                                onChange={(e) => bookingForm.setData('issue_description', e.target.value)}
                                placeholder="Jelaskan kendala perangkat atau komponen yang ingin di-upgrade..."
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <button
                                type="submit"
                                disabled={bookingForm.processing}
                                className="rounded-full bg-[#006DEA] px-7 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60"
                            >
                                {bookingForm.processing ? 'Mengirim Booking...' : 'Kirim Booking Service'}
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </SiteLayout>
    );
}
