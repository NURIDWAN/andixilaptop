import { Link } from '@inertiajs/react';
import { HelpCircle, ShieldCheck } from 'lucide-react';
import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';

interface FaqItem {
    id: number;
    category: string;
    question: string;
    answer: string;
}

interface FaqCmsData {
    hero_badge: string;
    hero_title: string;
    hero_subtitle: string;
    cta_title: string;
    cta_subtitle: string;
}

export default function FaqWarranty({ faqs, cms }: { faqs: FaqItem[]; cms: FaqCmsData }) {
    const jsonLd = {
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        mainEntity: faqs.map((f) => ({
            '@type': 'Question',
            name: f.question,
            acceptedAnswer: {
                '@type': 'Answer',
                text: f.answer,
            },
        })),
    };

    return (
        <SiteLayout variant="company">
            <SeoHead
                title={cms.hero_title}
                description={cms.hero_subtitle}
                jsonLd={jsonLd}
            />

            <section className="hero-gradient py-12 text-white">
                <div className="mx-auto max-w-[1200px] px-4 sm:px-6">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase">
                        <ShieldCheck className="h-3.5 w-3.5" />
                        {cms.hero_badge}
                    </span>
                    <h1 className="mt-3 text-3xl font-bold">{cms.hero_title}</h1>
                    <p className="mt-2 max-w-2xl text-sm text-[#E6F4FF]">{cms.hero_subtitle}</p>
                </div>
            </section>

            <section className="mx-auto max-w-[1000px] px-4 py-10 sm:px-6">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#E1F1FF] p-5">
                    <div>
                        <div className="text-sm font-bold text-[#19222A]">{cms.cta_title}</div>
                        <div className="text-xs text-[#797F85]">{cms.cta_subtitle}</div>
                    </div>
                    <Link
                        href="/cek-garansi"
                        className="rounded-full bg-[#006DEA] px-5 py-2 text-xs font-bold text-white"
                    >
                        Cek Garansi Sekarang →
                    </Link>
                </div>

                <div className="space-y-4">
                    {faqs.map((faq) => (
                        <div key={faq.id} className="rounded-2xl border border-[#E3E8EE] bg-white p-5">
                            <div className="flex items-start gap-3">
                                <HelpCircle className="mt-0.5 h-5 w-5 shrink-0 text-[#006DEA]" />
                                <div>
                                    <span className="text-[11px] font-bold text-[#006DEA] uppercase">
                                        {faq.category}
                                    </span>
                                    <h2 className="mt-0.5 text-sm font-bold text-[#19222A]">{faq.question}</h2>
                                    <p className="mt-2 text-xs leading-relaxed text-[#797F85]">{faq.answer}</p>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            </section>
        </SiteLayout>
    );
}
