export function formatRupiah(amount: number | null | undefined): string {
    const safe = Number.isFinite(amount) ? Number(amount) : 0;
    return `Rp${new Intl.NumberFormat('id-ID').format(Math.round(safe))}`;
}

export function discountPercent(price: number, compareAt?: number | null): number | null {
    if (!compareAt || compareAt <= price) {
        return null;
    }
    return Math.round(((compareAt - price) / compareAt) * 100);
}

export function buildWhatsappUrl(phone: string, message: string): string {
    const clean = phone.replace(/\D+/g, '');
    const normalized = clean.startsWith('0') ? `62${clean.slice(1)}` : clean;
    return `https://wa.me/${normalized}?text=${encodeURIComponent(message)}`;
}

const FALLBACK_PRODUCT_IMAGES = [
    '/images/template/tpl-06-119a45b064.jpeg',
    '/images/template/tpl-07-ee9e0c2b16.jpeg',
    '/images/template/tpl-08-5097afa564.jpeg',
    '/images/template/tpl-09-d7884fd0f9.jpeg',
];

export function productThumbnail(images: string[] | undefined, seed = 0): string {
    if (images && images.length > 0) {
        return images[0];
    }
    return FALLBACK_PRODUCT_IMAGES[Math.abs(seed) % FALLBACK_PRODUCT_IMAGES.length];
}
