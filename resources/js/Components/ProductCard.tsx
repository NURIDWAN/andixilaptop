import { Link, router, usePage } from '@inertiajs/react';
import { GitCompareArrows, Star } from 'lucide-react';
import { discountPercent, formatRupiah, productThumbnail } from '@/lib/format';
import { ProductData, SharedPageProps } from '@/types/storefront';

interface ProductCardProps {
    product: ProductData;
    index?: number;
}

export function ProductCard({ product, index = 0 }: ProductCardProps) {
    const { compareIds } = usePage<SharedPageProps>().props;
    const isCompared = compareIds.includes(product.id);
    const pct = discountPercent(product.base_price, product.compare_at_price);
    const thumb = productThumbnail(product.images, product.id + index);

    const toggleCompare = () => {
        router.post('/bandingkan/toggle', { product_id: product.id }, { preserveScroll: true });
    };

    return (
        <div className="group flex flex-col overflow-hidden rounded-2xl border border-[#E3E8EE] bg-white transition-all hover:-translate-y-0.5 hover:shadow-md">
            <Link href={`/produk/${product.slug}`} className="relative block aspect-[4/3] overflow-hidden bg-[#F7F8F9]">
                <img
                    src={thumb}
                    alt={product.name}
                    loading="lazy"
                    className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
                {pct !== null && (
                    <span className="absolute top-2.5 left-2.5 rounded-md bg-[#D33534] px-2 py-0.5 text-[10px] font-bold text-white">
                        Promo
                    </span>
                )}
                {product.condition === 'used' && (
                    <span className="absolute top-2.5 right-2.5 rounded-md bg-[#0A1E5C]/90 px-2 py-0.5 text-[10px] font-semibold text-white">
                        Bekas QC
                    </span>
                )}
                {product.total_stock <= 0 && (
                    <span className="absolute inset-x-0 bottom-0 bg-[#19222A]/80 py-1 text-center text-[11px] font-semibold text-white">
                        Stok Habis
                    </span>
                )}
            </Link>

            <div className="flex flex-1 flex-col p-3.5">
                <Link
                    href={`/produk/${product.slug}`}
                    className="line-clamp-2 text-[13px] leading-snug font-semibold text-[#19222A] hover:text-[#006DEA]"
                >
                    {product.name}
                </Link>

                {product.spec?.processor_model && (
                    <p className="mt-1 truncate text-[11px] text-[#797F85]">
                        {product.spec.processor_model}
                        {product.spec.ram_gb ? ` · ${product.spec.ram_gb}GB` : ''}
                        {product.spec.storage_gb ? ` / ${product.spec.storage_gb}GB` : ''}
                    </p>
                )}

                <div className="mt-2.5">
                    <div className="text-[15px] font-bold text-[#19222A]">
                        {formatRupiah(product.base_price)}
                    </div>
                    {pct !== null && product.compare_at_price && (
                        <div className="mt-0.5 flex items-center gap-1.5 text-[11px]">
                            <span className="rounded bg-[#FFE6E6] px-1.5 py-0.5 font-bold text-[#D33534]">
                                {pct}%
                            </span>
                            <span className="text-[#797F85] line-through">
                                {formatRupiah(product.compare_at_price)}
                            </span>
                        </div>
                    )}
                </div>

                <div className="mt-auto flex items-center justify-between pt-3 text-[11px]">
                    <div className="flex items-center gap-1 text-[#797F85]">
                        {product.rating_avg ? (
                            <>
                                <Star className="h-3 w-3 fill-[#FDB813] text-[#FDB813]" />
                                <span className="font-semibold text-[#19222A]">{product.rating_avg}</span>
                                <span>·</span>
                            </>
                        ) : null}
                        <span>Terjual {product.sales_count}</span>
                    </div>

                    {product.is_laptop && (
                        <button
                            type="button"
                            onClick={toggleCompare}
                            title="Bandingkan"
                            className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold transition-colors ${
                                isCompared
                                    ? 'bg-[#006DEA] text-white'
                                    : 'bg-[#F7F8F9] text-[#797F85] hover:bg-[#E6F4FF] hover:text-[#006DEA]'
                            }`}
                        >
                            <GitCompareArrows className="h-3 w-3" />
                            {isCompared ? 'Dibandingkan' : 'Bandingkan'}
                        </button>
                    )}
                </div>

                <div className="mt-1.5 text-[11px] font-semibold text-[#1C832A]">
                    {product.brand?.name ?? 'Andixi Official'} · {product.warranty_duration_months} Bln Garansi
                </div>
            </div>
        </div>
    );
}
