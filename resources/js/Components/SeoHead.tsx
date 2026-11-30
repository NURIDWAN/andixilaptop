import { Head } from '@inertiajs/react';

interface SeoHeadProps {
    title: string;
    description?: string | null;
    canonical?: string | null;
    noindex?: boolean;
    ogImage?: string | null;
    jsonLd?: Record<string, unknown> | Array<Record<string, unknown>>;
}

export function SeoHead({
    title,
    description,
    canonical,
    noindex = false,
    ogImage,
    jsonLd,
}: SeoHeadProps) {
    const schemas = jsonLd ? (Array.isArray(jsonLd) ? jsonLd : [jsonLd]) : [];

    return (
        <Head title={title}>
            {description && <meta name="description" content={description} />}
            {canonical && <link rel="canonical" href={canonical} />}
            {noindex && <meta name="robots" content="noindex,nofollow" />}
            <meta property="og:title" content={title} />
            {description && <meta property="og:description" content={description} />}
            {ogImage && <meta property="og:image" content={ogImage} />}
            <meta property="og:type" content="website" />
            {schemas.map((schema, idx) => (
                <script
                    key={idx}
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: JSON.stringify(schema) }}
                />
            ))}
        </Head>
    );
}
