import { Link, usePage } from '@inertiajs/react';
import { Award, CheckCircle2, ShieldCheck, Users } from 'lucide-react';
import { HeroBanner } from '@/Components/HeroBanner';
import { SeoHead } from '@/Components/SeoHead';
import { TrustindexWidget } from '@/Components/TrustindexWidget';
import { SiteLayout } from '@/Layouts/SiteLayout';
import { SharedPageProps } from '@/types/storefront';

interface TestimonialItem {
    id: number;
    customer_name: string;
    customer_role?: string | null;
    product_bought?: string | null;
    rating: number;
    content: string;
}

interface AboutCmsData {
    hero_title: string;
    hero_subtitle: string;
    hero_image?: string;
    workshop_image: string;
    history: string;
    vision_title: string;
    vision_items: string[];
    highlights: Array<{ icon?: string; title: string; description: string }>;
    legal_title: string;
    trustindex_widget_id?: string;
}

const ABOUT_ICONS = {
    'shield-check': ShieldCheck,
    users: Users,
    award: Award,
};

export default function About({
    cms,
}: {
    testimonials?: TestimonialItem[];
    cms: AboutCmsData;
}) {
    const { store } = usePage<SharedPageProps>().props;

    return (
        <SiteLayout variant="company" activeNav="about">
            <SeoHead
                title="Tentang Kami"
                description={`Mengenal ${store.name}: profil toko, visi misi, standar QC ketat, dan garansi resmi/toko.`}
            />

            <HeroBanner
                imageSrc={cms.hero_image || '/images/template/tpl-25-4c25e9165d.png'}
                imageAlt={`Tentang ${store.name}`}
            >
                <span className="inline-block rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wide text-white uppercase">
                    Tentang {store.name}
                </span>
                <h1 className="mt-4 text-3xl leading-tight font-bold text-white sm:text-[42px] sm:leading-[48px]">
                    {cms.hero_title}
                </h1>
                <p className="mt-4 max-w-xl text-[15px] leading-relaxed text-[#E6F4FF]">
                    {cms.hero_subtitle}
                </p>
            </HeroBanner>

            <section className="mx-auto max-w-[1200px] px-4 py-12 sm:px-6">
                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                    <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 lg:col-span-6">
                        <img
                            src={cms.workshop_image}
                            alt={`Workshop ${store.name}`}
                            className="h-56 w-full rounded-xl object-cover"
                        />
                        {cms.history && (
                            <p className="mt-4 text-xs leading-relaxed text-[#797F85]">{cms.history}</p>
                        )}
                        <h2 className="mt-5 text-xl font-bold text-[#19222A]">{cms.vision_title}</h2>
                        <ul className="mt-3 space-y-2.5 text-sm text-[#797F85]">
                            {cms.vision_items.map((m) => (
                                <li key={m} className="flex items-start gap-2.5">
                                    <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-[#1C832A]" />
                                    <span>{m}</span>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="space-y-4 lg:col-span-6">
                        {cms.highlights.map((card) => {
                            const Icon =
                                ABOUT_ICONS[(card.icon || 'shield-check') as keyof typeof ABOUT_ICONS] ??
                                ShieldCheck;
                            return (
                                <div key={card.title} className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                                    <div className="flex items-center gap-3">
                                        <Icon className="h-6 w-6 text-[#006DEA]" />
                                        <h3 className="text-base font-bold">{card.title}</h3>
                                    </div>
                                    <p className="mt-2 text-xs leading-relaxed text-[#797F85]">
                                        {card.description}
                                    </p>
                                </div>
                            );
                        })}

                        <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <div className="flex items-center gap-3">
                                <Award className="h-6 w-6 text-[#006DEA]" />
                                <h3 className="text-base font-bold">{cms.legal_title}</h3>
                            </div>
                            <p className="mt-2 text-xs leading-relaxed text-[#797F85]">
                                {store.address} · {store.opening_hours} · Telp/WA: {store.phone}
                            </p>
                            <div className="mt-4 flex gap-3">
                                <Link
                                    href="/toko"
                                    className="rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white"
                                >
                                    Jelajahi Toko
                                </Link>
                                <Link
                                    href="/kontak"
                                    className="rounded-full border border-[#E3E8EE] px-5 py-2 text-xs font-semibold text-[#19222A]"
                                >
                                    Hubungi Kami
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                {cms.trustindex_widget_id && (
                    <div className="mt-10">
                        <h2 className="text-xl font-bold text-[#19222A]">Testimoni Pelanggan</h2>
                        <div className="mt-4 rounded-2xl border border-[#E3E8EE] bg-white p-6">
                            <TrustindexWidget widgetId={cms.trustindex_widget_id} className="min-h-[120px]" />
                        </div>
                    </div>
                )}
            </section>
        </SiteLayout>
    );
}
