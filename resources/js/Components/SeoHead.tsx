import { useEffect } from 'react';
import { usePage } from '@inertiajs/react';

interface SeoMetadata {
    title: string;
    description: string;
    image: string;
    url: string;
    type: string;
    noindex: boolean;
    jsonLd: Array<Record<string, unknown>>;
}

interface SeoHeadProps {
    title?: string;
    description?: string | null;
    image?: string | null;
    url?: string | null;
    type?: string;
    noindex?: boolean;
    canonical?: string | null;
    ogImage?: string | null;
    jsonLd?: Record<string, unknown> | Array<Record<string, unknown>>;
}

function updateMeta(selector: string, content: string | null): void {
    const element = document.head.querySelector<HTMLMetaElement>(selector);
    if (element && content !== null) element.content = content;
}

export function SeoHead(props: SeoHeadProps) {
    void props;
    const { props: pageProps } = usePage<{ seo?: SeoMetadata }>();

    useEffect(() => {
        const seo = pageProps.seo;
        if (!seo) return;

        document.title = seo.title;
        const canonical = document.head.querySelector<HTMLLinkElement>('link[rel="canonical"][inertia]');
        if (canonical) canonical.href = seo.url;
        updateMeta('meta[name="description"][inertia]', seo.description);
        updateMeta('meta[property="og:title"][inertia]', seo.title);
        updateMeta('meta[property="og:description"][inertia]', seo.description);
        updateMeta('meta[property="og:image"][inertia]', seo.image);
        updateMeta('meta[property="og:url"][inertia]', seo.url);
        updateMeta('meta[property="og:type"][inertia]', seo.type);
        updateMeta('meta[name="twitter:title"][inertia]', seo.title);
        updateMeta('meta[name="twitter:description"][inertia]', seo.description);
        updateMeta('meta[name="twitter:image"][inertia]', seo.image);

        const robots = document.head.querySelector<HTMLMetaElement>('meta[name="robots"][inertia]');
        if (seo.noindex && !robots) {
            const tag = document.createElement('meta');
            tag.name = 'robots';
            tag.content = 'noindex,nofollow';
            tag.setAttribute('inertia', '');
            document.head.appendChild(tag);
        } else if (!seo.noindex && robots) {
            robots.remove();
        }
    }, [pageProps.seo]);

    return null;
}
