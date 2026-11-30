<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class PublicContentSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            [
                'position' => 'home_hero',
                'title' => 'Service & Toko Laptop Terpercaya di Depok.',
                'subtitle' => 'Diagnosa cepat 15 menit, perbaikan hardware & logic board oleh teknisi berpengalaman, serta toko laptop baru & bekas Grade A+ lolos QC ketat dengan garansi jelas.',
                'badge' => 'Service Center & Toko Laptop Bergaransi',
                'cta_label' => 'Booking Service',
                'cta_url' => '/kontak',
                'secondary_cta_label' => 'Lihat Workshop',
                'secondary_cta_url' => '/toko',
                'trust_text' => '4.9★ Ulasan Pelanggan · Garansi Resmi & Toko · Pasti ORI',
                'image_path' => '/images/template/tpl-01-0eb0108b8f.png',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'position' => 'home_cta',
                'title' => 'Butuh Service Laptop, MacBook, atau Cari Unit Grade A+?',
                'subtitle' => 'Konsultasikan kendala atau kebutuhan spesifikasi laptop Anda bersama tim kami.',
                'cta_label' => 'Lokasi & Booking',
                'cta_url' => '/kontak',
                'secondary_cta_label' => 'Chat WhatsApp',
                'secondary_cta_url' => null,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'position' => 'store_hero',
                'title' => 'Laptop Baru Resmi, Grade A+ & Upgrade Original.',
                'subtitle' => 'Lolos QC ketat oleh teknisi berpengalaman. Bisa ambil di workshop, atau kirim aman berasuransi ke seluruh Indonesia.',
                'cta_label' => 'Belanja Sekarang',
                'cta_url' => '#katalog-produk',
                'secondary_cta_label' => 'Cek QC & Layanan Upgrade',
                'secondary_cta_url' => '/layanan',
                'trust_text' => 'Lolos QC Ketat · Kirim Berasuransi · Pembayaran QRIS, VA & Cicilan',
                'image_path' => '/images/template/tpl-11-f24fc02a08.png',
                'sort_order' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::query()->firstOrCreate(
                ['position' => $banner['position'], 'sort_order' => $banner['sort_order']],
                $banner,
            );
        }

        $services = [
            [
                'slug' => 'service-laptop-mati-total-motherboard',
                'title' => 'Service Laptop Mati Total & Motherboard',
                'category' => 'Service Laptop',
                'badge' => 'Garansi 90 Hari',
                'description' => 'Penanganan short circuit, IC power, BIOS corrupt, hingga penggantian chipset pada semua merek (ASUS, Lenovo, HP, Dell, Acer, MSI).',
                'price_from' => 250000,
                'price_label' => 'Mulai Rp250.000',
                'estimated_duration' => '1 – 3 Hari Kerja',
                'warranty_label' => '90 Hari',
                'show_in_pricing_table' => true,
                'is_cart_addon' => false,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'ganti-lcd-keyboard-baterai-original',
                'title' => 'Ganti LCD, Keyboard & Baterai Original',
                'category' => 'Service Laptop',
                'badge' => 'Garansi 90 Hari',
                'description' => 'Layar pecah, bergaris, ghosting, keyboard tidak berfungsi, dan baterai kembung/drop diganti dengan sparepart Grade Original.',
                'price_from' => 350000,
                'price_label' => 'Mulai Rp350.000',
                'estimated_duration' => '30 – 90 Menit',
                'warranty_label' => '90 Hari',
                'show_in_pricing_table' => true,
                'is_cart_addon' => false,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'service-macbook-air-pro-specialist',
                'title' => 'Service MacBook Air & Pro Specialist',
                'category' => 'Service MacBook',
                'badge' => 'Garansi 90 Hari',
                'description' => 'Perbaikan logic board, ganti baterai, layar Retina, flexgate, keyboard butterfly/scissor, serta instalasi macOS resmi.',
                'price_from' => 450000,
                'price_label' => 'Mulai Rp450.000',
                'estimated_duration' => '1 – 2 Hari Kerja',
                'warranty_label' => '90 Hari',
                'show_in_pricing_table' => true,
                'is_cart_addon' => false,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'upgrade-ram-ssd-nvme-clone-os',
                'title' => 'Upgrade RAM & SSD NVMe + Clone OS',
                'category' => 'Upgrade RAM & SSD',
                'badge' => 'Garansi Resmi',
                'description' => 'Tingkatkan kecepatan laptop lemot hingga 5x lebih kencang tanpa kehilangan data dan aplikasi kerja yang sudah terpasang.',
                'price_from' => 150000,
                'price_label' => 'Mulai Rp150.000',
                'estimated_duration' => 'Selesai 30 Menit',
                'warranty_label' => 'Garansi Part Resmi',
                'show_in_pricing_table' => true,
                'is_cart_addon' => true,
                'addon_prompt' => 'Butuh Upgrade RAM/SSD atau Deep Cleaning Sekalian? Cantumkan di catatan checkout agar teknisi memasang sebelum unit dikirim atau diambil.',
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'slug' => 'deep-cleaning-repaste-thermal-fan',
                'title' => 'Deep Cleaning, Repaste Thermal & Fan',
                'category' => 'Service Laptop',
                'badge' => 'Garansi 30 Hari',
                'description' => 'Atasi laptop cepat panas, kipas berisik, dan throttling dengan pembersihan total debu serta pasta termal high-conductivity.',
                'price_from' => 175000,
                'price_label' => 'Rp175.000',
                'estimated_duration' => 'Selesai 45 Menit',
                'warranty_label' => '30 Hari',
                'show_in_pricing_table' => true,
                'is_cart_addon' => false,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'slug' => 'home-service-antar-jemput-trade-in',
                'title' => 'Home Service, Antar-Jemput & Trade-In',
                'category' => 'Home Service & Trade-In',
                'badge' => 'Layanan Fleksibel',
                'description' => 'Teknisi datang ke lokasi atau kurir antar-jemput aman area sekitar workshop, serta layanan tukar tambah laptop.',
                'price_from' => 0,
                'price_label' => 'Gratis Pickup*',
                'estimated_duration' => 'Same Day',
                'warranty_label' => 'Sesuai Layanan',
                'show_in_pricing_table' => true,
                'is_cart_addon' => false,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($services as $service) {
            Service::query()->firstOrCreate(['slug' => $service['slug']], $service);
        }

        $testimonials = [
            [
                'customer_name' => 'Aulia DU',
                'customer_role' => 'Pelanggan Service',
                'product_bought' => 'Service Motherboard MacBook Pro',
                'rating' => 5,
                'content' => 'Cek laptop ga nyala cepat banget cuma 15 menit udah ketahuan problemnya. Estimasi biaya jelas dan pengerjaan rapi. Sangat membantu!',
                'is_featured' => true,
                'is_published' => true,
            ],
            [
                'customer_name' => 'Daniel Prasetyo',
                'customer_role' => 'Pembeli ThinkPad Grade A+',
                'product_bought' => 'Lenovo ThinkPad T14 Gen 2 Grade A+',
                'rating' => 5,
                'content' => 'Tempat terbaik untuk beli laptop kerja bergaransi. Unit mulus, baterai sehat, nomor seri tercatat dan bisa dicek langsung di halaman garansi.',
                'is_featured' => true,
                'is_published' => true,
            ],
            [
                'customer_name' => 'Nadia Putri',
                'customer_role' => 'Mahasiswa Teknik',
                'product_bought' => 'ASUS Vivobook 14 + Upgrade RAM 16GB',
                'rating' => 5,
                'content' => 'Beli laptop kuliah sekalian upgrade RAM langsung dipasangkan sebelum kirim. Packing kayu aman sampai tujuan.',
                'is_featured' => true,
                'is_published' => true,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::query()->firstOrCreate(
                ['customer_name' => $testimonial['customer_name'], 'product_bought' => $testimonial['product_bought']],
                $testimonial,
            );
        }

        $faqs = [
            [
                'category' => 'Pengiriman',
                'question' => 'Apakah pengiriman laptop ke luar kota aman?',
                'answer' => 'Setiap pengiriman laptop menggunakan pengemasan berlapis (bubble wrap tebal / packing kayu opsional) serta wajib dilengkapi asuransi pengiriman sesuai nilai barang.',
                'sort_order' => 2,
                'is_published' => true,
            ],
            [
                'category' => 'Pembayaran',
                'question' => 'Metode pembayaran apa saja yang tersedia?',
                'answer' => 'Kami menerima Virtual Account bank (BCA, BNI, BRI, Mandiri, Permata), QRIS, e-wallet (GoPay, ShopeePay, DANA), kartu kredit/debit, dan opsi ambil langsung di workshop.',
                'sort_order' => 3,
                'is_published' => true,
            ],
            [
                'category' => 'Service',
                'question' => 'Berapa lama estimasi diagnosa dan perbaikan laptop?',
                'answer' => 'Diagnosa awal selesai dalam 15 menit dan gratis. Penggantian part standar/upgrade memakan waktu 30–90 menit, sedangkan perbaikan motherboard/logic board sekitar 1–3 hari kerja.',
                'sort_order' => 4,
                'is_published' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->firstOrCreate(
                ['question' => $faq['question']],
                $faq,
            );
        }
    }
}
