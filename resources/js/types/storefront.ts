export interface StoreConfig {
    name: string;
    logo_url?: string | null;
    favicon_url?: string | null;
    tagline: string;
    phone: string;
    whatsapp: string;
    email: string;
    address: string;
    opening_hours: string;
    maps_embed_url?: string;
    announcement?: string;
    footer_description?: string;
    socials?: {
        instagram?: string;
        tiktok?: string;
        youtube?: string;
    };
}

export interface FooterPageLink {
    id: number;
    title: string;
    slug: string;
}

export interface FooterServiceLink {
    id: number;
    title: string;
    slug: string;
}

export interface HeaderCategoryLink {
    id: number;
    name: string;
    slug: string;
}

export interface BannerData {
    id: number;
    position?: string;
    badge?: string | null;
    title: string;
    subtitle?: string | null;
    cta_label?: string | null;
    cta_url?: string | null;
    secondary_cta_label?: string | null;
    secondary_cta_url?: string | null;
    trust_text?: string | null;
    image_url?: string | null;
}

export interface ServiceData {
    id: number;
    title: string;
    slug: string;
    category: string;
    badge?: string | null;
    description?: string | null;
    price_from?: number;
    price_label?: string | null;
    estimated_duration?: string | null;
    warranty_label?: string | null;
    show_in_pricing_table?: boolean;
}

export interface DestinationItem {
    id: string;
    label: string;
    province: string;
    city: string;
    district: string;
    postal_code?: string | null;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    avatar_url?: string | null;
    roles?: string[];
    permissions?: string[];
    is_staff?: boolean;
    is_member?: boolean;
    default_address?: {
        id: number;
        label: string;
        recipient_name: string;
        phone: string;
        province_name: string;
        city_name: string;
        district_name: string;
        postal_code: string;
        rajaongkir_destination_id?: string | null;
        address_line: string;
    } | null;
}

export interface SharedPageProps {
    [key: string]: unknown;
    auth: {
        user: AuthUser | null;
    };
    store: StoreConfig;
    footerPages?: FooterPageLink[];
    footerServices?: FooterServiceLink[];
    headerCategories?: HeaderCategoryLink[];
    cartCount: number;
    compareIds: number[];
    flash: {
        success?: string | null;
        error?: string | null;
    };
}

export interface ProductSpecData {
    processor_brand?: string | null;
    processor_model?: string | null;
    ram_gb?: number | null;
    ram_type?: string | null;
    storage_gb?: number | null;
    storage_type?: string | null;
    screen_size_inch?: number | null;
    screen_resolution?: string | null;
    gpu_brand?: string | null;
    gpu_model?: string | null;
    battery_wh?: string | null;
    os?: string | null;
    weight_grams?: number | null;
    extra_specs?: Record<string, string> | null;
}

export interface ProductVariantData {
    id: number;
    sku: string;
    name: string;
    price: number;
    compare_at_price?: number | null;
    weight_grams: number;
    stock_qty: number;
}

export interface ProductUnitData {
    id: number;
    unit_code: string;
    slug: string;
    grade: string;
    grade_label: string;
    battery_health_percent?: number | null;
    battery_cycle_count?: number | null;
    accessories_included: string[];
    minus_notes?: string | null;
    spec_overrides: Record<string, string>;
    selling_price: number;
    weight_grams: number;
    warranty_duration_months: number;
    status: string;
    status_label: string;
    qc_passed: boolean;
    latest_qc?: {
        checklist: Record<string, boolean>;
        passed: boolean;
        notes?: string | null;
        checked_at?: string | null;
    } | null;
}

export interface ProductData {
    id: number;
    name: string;
    slug: string;
    sku: string;
    stock_mode: 'quantity' | 'per_unit';
    condition: 'new' | 'used';
    condition_label: string;
    status: string;
    status_label: string;
    short_description?: string | null;
    description?: string | null;
    suitable_for?: string | null;
    is_laptop: boolean;
    warranty_type: string;
    warranty_type_label: string;
    warranty_duration_months: number;
    base_price: number;
    compare_at_price?: number | null;
    is_featured: boolean;
    sales_count: number;
    total_stock: number;
    rating_avg?: number | null;
    reviews_count: number;
    seo_title?: string | null;
    seo_description?: string | null;
    images: string[];
    brand?: { id: number; name: string; slug: string } | null;
    category?: { id: number; name: string; slug: string } | null;
    spec?: ProductSpecData | null;
    variants: ProductVariantData[];
    units: ProductUnitData[];
}

export interface PostData {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    content: string;
    is_sticky: boolean;
    published_at?: string | null;
    updated_at?: string | null;
    published_at_formatted?: string | null;
    reading_time_minutes: number;
    seo_title?: string | null;
    seo_description?: string | null;
    canonical_url?: string | null;
    noindex: boolean;
    featured_image?: string | null;
    open_graph_image?: string | null;
    featured_image_alt?: string;
    author?: { name: string; avatar_url?: string | null } | null;
    categories: Array<{ id: number; name: string; slug: string }>;
    tags: Array<{ id: number; name: string; slug: string }>;
    products: ProductData[];
}

export interface CartItemData {
    id: number;
    product_id: number;
    product_name: string;
    product_slug: string;
    brand_name?: string | null;
    variant_id?: number | null;
    unit_id?: number | null;
    variant_label: string;
    unit_price: number;
    compare_at_price?: number | null;
    quantity: number;
    max_qty: number;
    subtotal: number;
    weight_grams: number;
    warranty_label: string;
    is_laptop: boolean;
    available: boolean;
    image?: string | null;
}

export interface CartSummaryData {
    items: CartItemData[];
    subtotal: number;
    compare_savings: number;
    discount_amount: number;
    voucher?: { code: string; name: string; discount_amount: number } | null;
    total_weight_grams: number;
    laptop_subtotal: number;
    total_after_discount: number;
}
