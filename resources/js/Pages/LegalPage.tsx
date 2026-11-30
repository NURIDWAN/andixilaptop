import { SeoHead } from '@/Components/SeoHead';
import { SiteLayout } from '@/Layouts/SiteLayout';

interface LegalPageProps {
    page: {
        title: string;
        slug: string;
        content: string;
        seo_title?: string | null;
        seo_description?: string | null;
        updated_at?: string | null;
    };
}

export default function LegalPage({ page }: LegalPageProps) {
    return (
        <SiteLayout variant="company">
            <SeoHead
                title={page.seo_title || page.title}
                description={page.seo_description || `${page.title} resmi Andixi Laptop.`}
            />

            <section className="mx-auto max-w-[900px] px-4 py-12 sm:px-6">
                <div className="rounded-2xl border border-[#E3E8EE] bg-white p-6 sm:p-10">
                    <h1 className="text-2xl font-bold text-[#19222A] sm:text-3xl">{page.title}</h1>
                    {page.updated_at && (
                        <p className="mt-1 text-xs text-[#797F85]">Diperbarui pada {page.updated_at}</p>
                    )}

                    <div
                        className="article-prose mt-6"
                        dangerouslySetInnerHTML={{ __html: page.content }}
                    />
                </div>
            </section>
        </SiteLayout>
    );
}
