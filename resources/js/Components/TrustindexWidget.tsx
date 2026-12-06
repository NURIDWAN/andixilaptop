import { useEffect, useRef } from 'react';

interface TrustindexWidgetProps {
    widgetId: string;
    className?: string;
}

export function TrustindexWidget({ widgetId, className = 'mt-5 min-h-[120px]' }: TrustindexWidgetProps) {
    const containerRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const container = containerRef.current;
        if (!container || !widgetId) return;

        container.innerHTML = '';

        const script = document.createElement('script');
        script.src = `https://cdn.trustindex.io/loader.js?${encodeURIComponent(widgetId)}`;
        script.defer = true;
        script.async = true;
        container.appendChild(script);

        return () => {
            container.innerHTML = '';
        };
    }, [widgetId]);

    return <div ref={containerRef} className={className} />;
}
