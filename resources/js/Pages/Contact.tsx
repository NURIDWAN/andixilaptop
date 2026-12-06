import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Clock, Mail, MapPin, MessageCircle, Phone } from 'lucide-react';
import { FormEvent } from 'react';
import { SeoHead } from '@/Components/SeoHead';
import { WhatsAppIcon } from '@/Components/WhatsAppIcon';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { buildWhatsappUrl } from '@/lib/format';
import { SharedPageProps } from '@/types/storefront';

interface FaqItem {
    id: number;
    category: string;
    question: string;
    answer: string;
}

interface ContactCmsData {
    hero_badge: string;
    hero_title: string;
    hero_subtitle: string;
    whatsapp_note: string;
    address_note: string;
    hours_note: string;
    email_note: string;
    access_title: string;
    access_items: string[];
}

export default function Contact({
    faqs,
    cms,
    prefillSubject = '',
}: {
    faqs: FaqItem[];
    cms: ContactCmsData;
    prefillSubject?: string;
}) {
    const { auth, store } = usePage<SharedPageProps>().props;

    const form = useForm({
        name: auth.user?.name || '',
        phone: auth.user?.phone || auth.user?.default_address?.phone || '',
        email: auth.user?.email || '',
        subject: prefillSubject,
        service_method: 'Datang ke Workshop' as 'Datang ke Workshop' | 'Pickup Kurir' | 'Home Service',
        message: '',
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/kontak', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const whatsappHref = buildWhatsappUrl(
        store.whatsapp,
        `Halo ${store.name}, saya ${form.data.name || '[Nama]'} (${form.data.service_method}). Kebutuhan: ${
            form.data.subject || 'Service / Beli Laptop'
        }. Detail: ${form.data.message || '-'}`,
    );

    const jsonLd = {
        '@context': 'https://schema.org',
        '@type': 'ComputerStore',
        name: store.name,
        telephone: store.phone,
        email: store.email,
        address: {
            '@type': 'PostalAddress',
            streetAddress: store.address,
            addressCountry: 'ID',
        },

        openingHours: store.opening_hours,
    };

    return (
        <SiteLayout variant="company" activeNav="contact">
            <SeoHead
                title="Kontak & Lokasi Workshop"
                description={`Alamat workshop, jam operasional, formulir booking service & konsultasi, serta kontak resmi ${store.name}.`}
                jsonLd={jsonLd}
            />

            {/* Hero */}
            <section className="hero-gradient py-12 text-white">
                <div className="mx-auto grid max-w-[1200px] grid-cols-1 items-center gap-6 px-4 sm:px-6 lg:grid-cols-12">
                    <div className="lg:col-span-8">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase">
                            <MessageCircle className="h-3.5 w-3.5" />
                            {cms.hero_badge}
                        </span>
                        <h1 className="mt-3 text-3xl font-bold sm:text-4xl">{cms.hero_title}</h1>
                        <p className="mt-2.5 max-w-2xl text-sm text-[#E6F4FF]">{cms.hero_subtitle}</p>
                    </div>

                    <div className="rounded-2xl bg-white p-5 text-[#19222A] shadow-lg lg:col-span-4">
                        <div className="text-xs font-semibold text-[#797F85]">Fast Response WhatsApp</div>
                        <a
                            href={buildWhatsappUrl(store.whatsapp, 'Halo Andixi Laptop, saya butuh bantuan.')}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-1 block text-2xl font-bold text-[#006DEA] hover:underline"
                        >
                            {store.phone}
                        </a>
                        <div className="mt-1 text-[11px] text-[#797F85]">
                            Balasan cepat di jam operasional · {store.opening_hours}
                        </div>
                    </div>
                </div>
            </section>

            {/* 4 Contact Info Cards */}
            <section className="mx-auto max-w-[1200px] px-4 py-8 sm:px-6">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {[
                        {
                            icon: Phone,
                            label: 'WhatsApp & Telepon',
                            value: store.phone,
                            sub: cms.whatsapp_note,
                        },
                        {
                            icon: MapPin,
                            label: 'Lokasi Workshop',
                            value: store.address,
                            sub: cms.address_note,
                        },
                        {
                            icon: Clock,
                            label: 'Jam Operasional',
                            value: store.opening_hours,
                            sub: cms.hours_note,
                        },
                        {
                            icon: Mail,
                            label: 'Email & B2B Corporate',
                            value: store.email,
                            sub: cms.email_note,
                        },
                    ].map((card) => {
                        const Icon = card.icon;
                        return (
                            <div key={card.label} className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-[#E6F4FF] text-[#006DEA]">
                                    <Icon className="h-4 w-4" />
                                </span>
                                <div className="mt-3 text-[11px] text-[#797F85]">{card.label}</div>
                                <div className="mt-0.5 text-sm font-bold text-[#19222A]">{card.value}</div>
                                <div className="mt-1 text-[11px] text-[#797F85]">{card.sub}</div>
                            </div>
                        );
                    })}
                </div>

                {/* Form & Map */}
                <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <form
                        onSubmit={handleSubmit}
                        className="rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-6"
                    >
                        <h2 className="text-lg font-bold text-[#19222A]">Form Booking Service &amp; Konsultasi</h2>
                        <p className="mt-1 text-xs text-[#797F85]">
                            Isi detail perangkat Anda untuk mendapatkan estimasi biaya awal &amp; jadwal antrean.
                        </p>

                        <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Nama Lengkap</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="Contoh: Raka Nuridwan"
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
                                />
                                {form.errors.name && (
                                    <p className="mt-1 text-[11px] text-[#D33534]">{form.errors.name}</p>
                                )}
                            </div>
                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Nomor WhatsApp</label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.phone}
                                    onChange={(e) => form.setData('phone', e.target.value)}
                                    placeholder="0812-xxxx-xxxx"
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
                                />
                            </div>
                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">Email (Opsional)</label>
                                <input
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) => form.setData('email', e.target.value)}
                                    placeholder="nama@email.com"
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
                                />
                            </div>
                            <div>
                                <label className="text-xs font-semibold text-[#19222A]">
                                    Merek / Jenis Kebutuhan
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={form.data.subject}
                                    onChange={(e) => form.setData('subject', e.target.value)}
                                    placeholder="ThinkPad / Service / Beli"
                                    className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
                                />
                            </div>
                        </div>

                        <div className="mt-4">
                            <label className="text-xs font-semibold text-[#19222A]">Metode Layanan</label>
                            <div className="mt-2 flex flex-wrap gap-2">
                                {(['Datang ke Workshop', 'Pickup Kurir', 'Home Service'] as const).map((m) => (
                                    <button
                                        key={m}
                                        type="button"
                                        onClick={() => form.setData('service_method', m)}
                                        className={`rounded-full px-4 py-1.5 text-xs font-semibold transition ${
                                            form.data.service_method === m
                                                ? 'bg-[#006DEA] text-white'
                                                : 'border border-[#E3E8EE] bg-white text-[#797F85]'
                                        }`}
                                    >
                                        {m}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="mt-4">
                            <label className="text-xs font-semibold text-[#19222A]">Keluhan / Pesan Detail</label>
                            <textarea
                                required
                                rows={4}
                                value={form.data.message}
                                onChange={(e) => form.setData('message', e.target.value)}
                                placeholder="Ceritakan kendala atau tipe laptop yang Anda cari..."
                                className="mt-1 w-full rounded-xl border border-[#E3E8EE] bg-[#F7F8F9] px-3.5 py-2.5 text-xs outline-none focus:border-[#006DEA] focus:bg-white"
                            />
                        </div>

                        <div className="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="flex-1 rounded-full bg-[#006DEA] px-5 py-3 text-xs font-bold text-white hover:bg-[#0050BD] disabled:opacity-60"
                            >
                                {form.processing ? 'Mengirim...' : 'Kirim Pesan ke Workshop'}
                            </button>
                            <a
                                href={whatsappHref}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center justify-center gap-1.5 rounded-full border border-[#1C832A] px-5 py-3 text-center text-xs font-bold text-[#1C832A] hover:bg-[#E2EEDB]"
                            >
                                <WhatsAppIcon className="h-4 w-4" />
                                Lanjut via WhatsApp →
                            </a>
                        </div>
                    </form>

                    <div className="space-y-4 lg:col-span-6">
                        <div className="overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white p-5">
                            <div className="flex items-center justify-between">
                                <h2 className="text-base font-bold text-[#19222A]">Peta Lokasi Workshop</h2>
                                {store.maps_embed_url && (
                                    <a
                                        href={store.maps_embed_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-xs font-semibold text-[#006DEA] hover:underline"
                                    >
                                        Buka Google Maps ↗
                                    </a>
                                )}
                            </div>
                            {store.maps_embed_url ? (
                                <iframe
                                    title={`Peta ${store.name}`}
                                    src={store.maps_embed_url}
                                    className="mt-3 h-72 w-full rounded-xl border-0"
                                    loading="lazy"
                                    allowFullScreen
                                    referrerPolicy="no-referrer-when-downgrade"
                                />
                            ) : (
                                <p className="mt-3 text-sm text-[#797F85]">Peta lokasi belum dikonfigurasi.</p>
                            )}
                        </div>

                        <div className="rounded-2xl bg-[#E1F1FF] p-5">
                            <h3 className="text-sm font-bold text-[#19222A]">{cms.access_title}</h3>
                            <ul className="mt-3 space-y-2 text-xs text-[#19222A]">
                                {cms.access_items.map((item) => (
                                    <li key={item} className="flex items-center gap-2">
                                        <CheckCircle2 className="h-4 w-4 shrink-0 text-[#006DEA]" />
                                        <span>{item}</span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </div>

                {/* Quick FAQ */}
                {faqs.length > 0 && (
                    <div className="mt-8 grid grid-cols-1 gap-4 md:grid-cols-3">
                        {faqs.map((faq) => (
                            <div key={faq.id} className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                                <h3 className="text-xs font-bold text-[#19222A]">{faq.question}</h3>
                                <p className="mt-2 text-xs leading-relaxed text-[#797F85]">{faq.answer}</p>
                            </div>
                        ))}
                    </div>
                )}
            </section>
        </SiteLayout>
    );
}
