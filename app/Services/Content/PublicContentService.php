<?php

namespace App\Services\Content;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicContentService
{
    /**
     * Default CMS definitions: key => [type, defaultValue, description].
     *
     * @return array<string, array{0: string, 1: mixed, 2: string}>
     */
    public static function definitions(): array
    {
        return [
            // Home Page
            'cms_home_hero_badge' => ['string', 'SERVICE CENTER & TOKO LAPTOP BERGARANSI', 'Badge hero halaman Beranda'],
            'cms_home_hero_title' => ['string', 'Service & Toko Laptop Terpercaya di Depok.', 'Judul utama hero halaman Beranda'],
            'cms_home_hero_subtitle' => [
                'string',
                'Diagnosa cepat 15 menit, perbaikan hardware & logic board oleh teknisi berpengalaman, serta toko laptop baru & bekas Grade A+ lolos QC ketat dengan garansi jelas.',
                'Subjudul hero halaman Beranda',
            ],
            'cms_home_hero_cta_label' => ['string', 'Booking Service', 'Label tombol utama hero Beranda'],
            'cms_home_hero_cta_url' => ['string', '/kontak', 'URL tombol utama hero Beranda'],
            'cms_home_hero_secondary_cta_label' => ['string', 'Toko Online', 'Label tombol kedua hero Beranda'],
            'cms_home_hero_secondary_cta_url' => ['string', '/toko', 'URL tombol kedua hero Beranda'],
            'cms_home_hero_trust_text' => ['string', '4.9★ Ulasan Pelanggan · Garansi Resmi & Toko · Pasti ORI', 'Teks badge kepercayaan hero Beranda'],
            'cms_home_hero_image' => ['string', '/images/template/tpl-01-0eb0108b8f.png', 'Gambar hero halaman Beranda'],
            'cms_home_quick_highlights' => [
                'json',
                [
                    [
                        'icon' => 'wrench',
                        'title' => 'Service Laptop & MacBook',
                        'description' => 'Menangani hardware hingga software dengan alat lengkap dan diagnosa akurat.',
                        'href' => '/layanan',
                    ],
                    [
                        'icon' => 'cpu',
                        'title' => 'Upgrade RAM & SSD Instan',
                        'description' => 'Laptop lemot? Tingkatkan performa dalam hitungan menit sesuai budget.',
                        'href' => '/layanan',
                    ],
                    [
                        'icon' => 'shopping-bag',
                        'title' => 'Toko Laptop Baru & Grade A+',
                        'description' => 'Unit pilihan lolos QC ketat dengan nomor seri tercatat & bergaransi toko.',
                        'href' => '/toko?condition=used',
                    ],
                ],
                '3 kartu highlight cepat di beranda',
            ],
            'cms_home_about_badge' => ['string', 'Tentang Kami', 'Badge seksi tentang kami di beranda'],
            'cms_home_about_title' => ['string', 'Mitra Terbaik untuk Service & Belanja Laptop Bergaransi', 'Judul seksi tentang kami di beranda'],
            'cms_home_about_description' => [
                'string',
                'Setiap perangkat melalui diagnosa dan QC menyeluruh terlebih dahulu agar spesifikasi, kondisi baterai, dan estimasi biaya transparan sejak awal. Kami melayani kunjungan langsung di workshop maupun pengiriman aman berasuransi ke seluruh Indonesia.',
                'Deskripsi seksi tentang kami di beranda',
            ],
            'cms_home_about_exp_value' => ['string', '10+ Thn', 'Angka pengalaman pada kartu biru beranda'],
            'cms_home_about_exp_label' => ['string', 'Mitra IT, Service & Penjualan Laptop Terpercaya', 'Label pengalaman pada kartu biru beranda'],
            'cms_home_about_badges' => [
                'json',
                [
                    ['label' => 'Teknisi Profesional'],
                    ['label' => 'Diagnosa Tepat Waktu'],
                    ['label' => '100% Produk Original'],
                ],
                'Chip keunggulan seksi tentang kami di beranda',
            ],
            'cms_home_about_images' => [
                'json',
                [
                    'image_1' => '/images/template/tpl-03-9af718b2c5.png',
                    'image_2' => '/images/template/tpl-04-e2f63cd601.png',
                    'image_3' => '/images/template/tpl-05-7975f4a054.png',
                ],
                'Foto kolase workshop di beranda',
            ],
            'cms_home_stats' => [
                'json',
                [
                    ['value' => '10+', 'label' => 'Tahun Berpengalaman'],
                    ['value' => '1.999+', 'label' => 'Pelanggan Puas'],
                    ['value' => '1.999+', 'label' => 'Unit Terselesaikan'],
                    ['value' => '99%', 'label' => 'Kepuasan Pelanggan'],
                ],
                'Statistik toko di beranda',
            ],
            'cms_home_services_badge' => ['string', 'Layanan Kami', 'Badge seksi layanan di beranda'],
            'cms_home_services_title' => ['string', 'Solusi Lengkap Perbaikan & Upgrade Perangkat', 'Judul seksi layanan di beranda'],
            'cms_home_store_title' => ['string', 'Toko Online: Laptop Baru, Grade A+ & Upgrade Kit', 'Judul seksi toko di beranda'],
            'cms_home_store_subtitle' => ['string', 'Siap kirim seluruh Indonesia berasuransi atau ambil langsung di workshop.', 'Subjudul seksi toko di beranda'],
            'cms_home_vision_title' => ['string', 'Visi & Misi Andixi Laptop', 'Judul visi & misi di beranda'],
            'cms_home_vision_image' => ['string', '/images/template/tpl-10-223a3d503a.png', 'Foto visi & misi di beranda'],
            'cms_home_vision_items' => [
                'json',
                [
                    ['text' => 'Memberikan solusi tepat & estimasi biaya jujur sejak diagnosa awal.'],
                    ['text' => 'Mengutamakan kualitas pengerjaan dan kepuasan pelanggan di atas segalanya.'],
                    ['text' => 'Bertanggung jawab penuh atas keamanan data & garansi setiap perangkat.'],
                    ['text' => 'Menghadirkan laptop baru & Grade A+ siap pakai dengan harga transparan.'],
                ],
                'Daftar poin visi & misi di beranda',
            ],
            'cms_home_reviews_title' => ['string', 'Ulasan Pelanggan', 'Judul blok ulasan di beranda'],
            'cms_home_reviews_subtitle' => ['string', '4.9★ · Testimoni Pelanggan Terverifikasi', 'Subjudul blok ulasan di beranda'],
            'cms_home_trustindex_id' => ['string', '5de8d5d862379520e3564c4d6b1', 'ID/Index widget Trustindex untuk ulasan di beranda'],
            'cms_home_location_badge' => ['string', 'Lokasi & Peta Workshop', 'Badge blok lokasi di beranda'],
            'cms_home_location_title' => ['string', 'Kunjungi Workshop Kami', 'Judul blok lokasi di beranda'],

            // About Page (/tentang-kami)
            'cms_about_hero_title' => ['string', 'Transparan dalam Diagnosa, Jujur dalam Kondisi Unit & Garansi.', 'Judul hero halaman Tentang Kami'],
            'cms_about_hero_subtitle' => [
                'string',
                'Kami menggabungkan workshop service spesialis laptop & MacBook dengan toko online laptop baru bergaransi resmi dan unit bekas Grade A+ yang teruji QC ketat.',
                'Subjudul hero halaman Tentang Kami',
            ],
            'cms_about_hero_image' => ['string', '/images/template/tpl-25-4c25e9165d.png', 'Gambar hero halaman Tentang Kami'],
            'cms_about_workshop_image' => ['string', '/images/template/tpl-10-223a3d503a.png', 'Foto workshop halaman Tentang Kami'],
            'cms_about_history' => [
                'string',
                'Berawal dari workshop perbaikan laptop dan pengadaan perangkat kerja di Depok, kami berkomitmen memberikan standar diagnosa yang jelas, harga jujur, serta unit bergaransi dengan nomor seri terlacak.',
                'Sejarah & profil singkat toko di halaman Tentang Kami',
            ],
            'cms_about_vision_title' => ['string', 'Visi & Misi', 'Judul kartu visi & misi di halaman Tentang Kami'],
            'cms_about_vision_items' => [
                'json',
                [
                    ['text' => 'Menyediakan pilihan laptop baru dan bekas berkualitas dengan informasi kondisi jujur.'],
                    ['text' => 'Memberikan estimasi biaya perbaikan sejak awal tanpa biaya tersembunyi.'],
                    ['text' => 'Mencatat nomor seri dan masa berlaku garansi agar klaim mudah dan transparan.'],
                    ['text' => 'Menjaga kerahasiaan data pelanggan di setiap unit yang masuk workshop.'],
                ],
                'Poin visi & misi di halaman Tentang Kami',
            ],
            'cms_about_highlights' => [
                'json',
                [
                    [
                        'icon' => 'shield-check',
                        'title' => 'Standar QC & Garansi Terlacak',
                        'description' => 'Setiap laptop bekas wajib lulus daftar periksa QC (layar, keyboard, trackpad, port, kamera, Wi-Fi, baterai, kesehatan SSD) sebelum tampil di toko. Semua laptop tercatat nomor serinya dan bisa dicek di halaman Cek Garansi.',
                    ],
                    [
                        'icon' => 'users',
                        'title' => 'Tim Teknisi & Konsultan Produk',
                        'description' => 'Anda dapat berkonsultasi langsung sebelum membeli agar mendapatkan spesifikasi yang sesuai kebutuhan kuliah, kerja kantor, coding, maupun kreator konten.',
                    ],
                ],
                'Kartu kredibilitas di halaman Tentang Kami',
            ],
            'cms_about_legal_title' => ['string', 'Lokasi Fisik Nyata & Legalitas', 'Judul kartu lokasi & legalitas di Tentang Kami'],

            // Services Page (/layanan)
            'cms_services_hero_badge' => ['string', 'Layanan Service, Upgrade & Trade-In Laptop', 'Badge hero halaman Layanan'],
            'cms_services_hero_title' => ['string', 'Service Cepat, Upgrade Instan & Garansi Resmi.', 'Judul hero halaman Layanan'],
            'cms_services_hero_subtitle' => [
                'string',
                'Diagnosa transparan 15 menit, perbaikan motherboard & logic board MacBook, serta upgrade RAM & SSD tanpa kehilangan data.',
                'Subjudul hero halaman Layanan',
            ],
            'cms_services_hero_image' => ['string', '/images/template/tpl-25-4c25e9165d.png', 'Gambar hero halaman Layanan'],
            'cms_services_hero_trust' => ['string', 'Gratis Cek Kerusakan · Selesai 15 Mnt – 2 Hari · Garansi 90 Hari', 'Badge kepercayaan hero halaman Layanan'],
            'cms_services_workflow_title' => ['string', 'Alur Pengerjaan Service', 'Judul alur pengerjaan di halaman Layanan'],
            'cms_services_workflow_steps' => [
                'json',
                [
                    ['number' => '01', 'title' => 'Konsultasi & Drop Unit', 'description' => 'Chat WhatsApp atau antar unit langsung ke workshop / request pickup.'],
                    ['number' => '02', 'title' => 'Diagnosa Cepat 15 Menit', 'description' => 'Teknisi mengecek hardware & software untuk menemukan akar kerusakan.'],
                    ['number' => '03', 'title' => 'Persetujuan Biaya Awal', 'description' => 'Estimasi biaya & durasi dikonfirmasi di awal sebelum tindakan dilakukan.'],
                    ['number' => '04', 'title' => 'QC Ketat & Garansi', 'description' => 'Unit diuji menyeluruh sebelum diserahkan beserta garansi tercatat.'],
                ],
                'Langkah alur pengerjaan service',
            ],
            'cms_services_pricing_title' => ['string', 'Daftar Estimasi Biaya Layanan Transparan', 'Judul tabel estimasi biaya layanan'],
            'cms_services_pricing_note' => ['string', '*Harga final dikonfirmasi setelah pengecekan teknisi', 'Catatan kaki tabel estimasi biaya layanan'],

            // Contact Page (/kontak)
            'cms_contact_hero_badge' => ['string', 'Hubungi Kami & Booking Antrean', 'Badge hero halaman Kontak'],
            'cms_contact_hero_title' => ['string', 'Konsultasi Teknisi, Booking Service & Lokasi Workshop.', 'Judul hero halaman Kontak'],
            'cms_contact_hero_subtitle' => [
                'string',
                'Tim kami siap membantu diagnosa awal gratis, estimasi biaya, pemesanan laptop baru & Grade A+, hingga pengadaan kantor.',
                'Subjudul hero halaman Kontak',
            ],
            'cms_contact_whatsapp_note' => ['string', 'Chat cepat & kirim foto kendala', 'Subteks kartu WhatsApp di Kontak'],
            'cms_contact_address_note' => ['string', 'Kunjungi langsung atau pickup kurir', 'Subteks kartu alamat di Kontak'],
            'cms_contact_hours_note' => ['string', 'Buka sesuai jadwal operasional', 'Subteks kartu jam operasional di Kontak'],
            'cms_contact_email_note' => ['string', 'Penawaran & pengadaan kantor', 'Subteks kartu email di Kontak'],
            'cms_contact_access_title' => ['string', 'Kemudahan Akses & Layanan', 'Judul kotak akses di halaman Kontak'],
            'cms_contact_access_items' => [
                'json',
                [
                    ['text' => 'Lokasi strategis mudah dijangkau transportasi umum maupun kendaraan pribadi.'],
                    ['text' => 'Pengecekan unit & konsultasi spesifikasi langsung dengan teknisi.'],
                    ['text' => 'Gratis pickup pesanan online langsung di workshop.'],
                ],
                'Daftar keunggulan akses di halaman Kontak',
            ],

            // Catalog (/toko), Blog (/blog), FAQ (/faq)
            'cms_catalog_trust_badges' => [
                'json',
                [
                    ['icon' => 'shield-check', 'label' => 'Lolos QC Ketat'],
                    ['icon' => 'truck', 'label' => 'Kirim Berasuransi & Pickup'],
                    ['icon' => 'credit-card', 'label' => 'VA, QRIS, E-Wallet & Kartu'],
                    ['icon' => 'wrench', 'label' => 'Dukungan Garansi Terlacak'],
                ],
                '4 badge kepercayaan di halaman Toko Online',
            ],
            'cms_blog_hero_badge' => ['string', 'Blog & Panduan Teknologi', 'Badge header halaman Blog'],
            'cms_blog_hero_title' => ['string', 'Artikel Service, Upgrade & Panduan Memilih Laptop', 'Judul header halaman Blog'],
            'cms_blog_hero_subtitle' => [
                'string',
                'Ditulis tim teknisi kami untuk membantu Anda merawat, meng-upgrade, dan memilih laptop sesuai kebutuhan.',
                'Subjudul header halaman Blog',
            ],
            'cms_faq_hero_badge' => ['string', 'Bantuan & Informasi Garansi', 'Badge hero halaman FAQ'],
            'cms_faq_hero_title' => ['string', 'FAQ & Kebijakan Garansi', 'Judul hero halaman FAQ'],
            'cms_faq_hero_subtitle' => [
                'string',
                'Penjelasan jelas mengenai cakupan garansi, prosedur klaim, pengemasan aman, dan metode pembayaran.',
                'Subjudul hero halaman FAQ',
            ],
            'cms_faq_cta_title' => ['string', 'Sudah punya nomor seri unit dari kami?', 'Judul kotak cek garansi di halaman FAQ'],
            'cms_faq_cta_subtitle' => ['string', 'Periksa masa berlaku garansi Anda secara langsung.', 'Subjudul kotak cek garansi di halaman FAQ'],
        ];
    }

    public static function resolveAssetUrl(?string $path, ?string $fallback = null): ?string
    {
        if (blank($path)) {
            return $fallback;
        }

        $value = (string) $path;
        if (Str::startsWith($value, ['http://', 'https://', '/'])) {
            return $value;
        }

        return Storage::disk('public')->url($value);
    }

    /**
     * @return array<string, mixed>
     */
    public function home(): array
    {
        $images = $this->get('cms_home_about_images');
        if (! is_array($images)) {
            $images = [];
        }

        return [
            'hero_badge' => $this->get('cms_home_hero_badge'),
            'hero_title' => $this->get('cms_home_hero_title'),
            'hero_subtitle' => $this->get('cms_home_hero_subtitle'),
            'hero_cta_label' => $this->get('cms_home_hero_cta_label'),
            'hero_cta_url' => $this->get('cms_home_hero_cta_url'),
            'hero_secondary_cta_label' => $this->get('cms_home_hero_secondary_cta_label'),
            'hero_secondary_cta_url' => $this->get('cms_home_hero_secondary_cta_url'),
            'hero_trust_text' => $this->get('cms_home_hero_trust_text'),
            'hero_image' => self::resolveAssetUrl((string) $this->get('cms_home_hero_image'), '/images/template/tpl-01-0eb0108b8f.png'),
            'quick_highlights' => $this->get('cms_home_quick_highlights'),
            'about_badge' => $this->get('cms_home_about_badge'),
            'about_title' => $this->get('cms_home_about_title'),
            'about_description' => $this->get('cms_home_about_description'),
            'about_exp_value' => $this->get('cms_home_about_exp_value'),
            'about_exp_label' => $this->get('cms_home_about_exp_label'),
            'about_badges' => $this->normalizeTextList($this->get('cms_home_about_badges'), 'label'),
            'about_images' => [
                'image_1' => self::resolveAssetUrl($images['image_1'] ?? null, '/images/template/tpl-03-9af718b2c5.png'),
                'image_2' => self::resolveAssetUrl($images['image_2'] ?? null, '/images/template/tpl-04-e2f63cd601.png'),
                'image_3' => self::resolveAssetUrl($images['image_3'] ?? null, '/images/template/tpl-05-7975f4a054.png'),
            ],
            'stats' => $this->get('cms_home_stats'),
            'services_badge' => $this->get('cms_home_services_badge'),
            'services_title' => $this->get('cms_home_services_title'),
            'store_title' => $this->get('cms_home_store_title'),
            'store_subtitle' => $this->get('cms_home_store_subtitle'),
            'vision_title' => $this->get('cms_home_vision_title'),
            'vision_image' => self::resolveAssetUrl((string) $this->get('cms_home_vision_image'), '/images/template/tpl-10-223a3d503a.png'),
            'vision_items' => $this->normalizeTextList($this->get('cms_home_vision_items'), 'text'),
            'reviews_title' => $this->get('cms_home_reviews_title'),
            'reviews_subtitle' => $this->get('cms_home_reviews_subtitle'),
            'trustindex_widget_id' => $this->normalizeTrustindexId((string) $this->get('cms_home_trustindex_id')),
            'location_badge' => $this->get('cms_home_location_badge'),
            'location_title' => $this->get('cms_home_location_title'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function about(): array
    {
        return [
            'hero_title' => $this->get('cms_about_hero_title'),
            'hero_subtitle' => $this->get('cms_about_hero_subtitle'),
            'hero_image' => self::resolveAssetUrl((string) $this->get('cms_about_hero_image'), '/images/template/tpl-25-4c25e9165d.png'),
            'workshop_image' => self::resolveAssetUrl((string) $this->get('cms_about_workshop_image'), '/images/template/tpl-10-223a3d503a.png'),
            'history' => $this->get('cms_about_history'),
            'vision_title' => $this->get('cms_about_vision_title'),
            'vision_items' => $this->normalizeTextList($this->get('cms_about_vision_items'), 'text'),
            'highlights' => $this->get('cms_about_highlights'),
            'legal_title' => $this->get('cms_about_legal_title'),
            'trustindex_widget_id' => $this->normalizeTrustindexId((string) $this->get('cms_home_trustindex_id')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function services(): array
    {
        return [
            'hero_badge' => $this->get('cms_services_hero_badge'),
            'hero_title' => $this->get('cms_services_hero_title'),
            'hero_subtitle' => $this->get('cms_services_hero_subtitle'),
            'hero_image' => self::resolveAssetUrl((string) $this->get('cms_services_hero_image'), '/images/template/tpl-25-4c25e9165d.png'),
            'hero_trust' => $this->get('cms_services_hero_trust'),
            'workflow_title' => $this->get('cms_services_workflow_title'),
            'workflow_steps' => $this->get('cms_services_workflow_steps'),
            'pricing_title' => $this->get('cms_services_pricing_title'),
            'pricing_note' => $this->get('cms_services_pricing_note'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function contact(): array
    {
        return [
            'hero_badge' => $this->get('cms_contact_hero_badge'),
            'hero_title' => $this->get('cms_contact_hero_title'),
            'hero_subtitle' => $this->get('cms_contact_hero_subtitle'),
            'whatsapp_note' => $this->get('cms_contact_whatsapp_note'),
            'address_note' => $this->get('cms_contact_address_note'),
            'hours_note' => $this->get('cms_contact_hours_note'),
            'email_note' => $this->get('cms_contact_email_note'),
            'access_title' => $this->get('cms_contact_access_title'),
            'access_items' => $this->normalizeTextList($this->get('cms_contact_access_items'), 'text'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function catalog(): array
    {
        return [
            'trust_badges' => $this->get('cms_catalog_trust_badges'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function blog(): array
    {
        return [
            'hero_badge' => $this->get('cms_blog_hero_badge'),
            'hero_title' => $this->get('cms_blog_hero_title'),
            'hero_subtitle' => $this->get('cms_blog_hero_subtitle'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function faq(): array
    {
        return [
            'hero_badge' => $this->get('cms_faq_hero_badge'),
            'hero_title' => $this->get('cms_faq_hero_title'),
            'hero_subtitle' => $this->get('cms_faq_hero_subtitle'),
            'cta_title' => $this->get('cms_faq_cta_title'),
            'cta_subtitle' => $this->get('cms_faq_cta_subtitle'),
        ];
    }

    private function get(string $key): mixed
    {
        $defs = self::definitions();
        $default = $defs[$key][1] ?? null;

        return Setting::getValue($key, $default);
    }

    /**
     * @return list<string>
     */
    private function normalizeTextList(mixed $items, string $field): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (is_string($item) && trim($item) !== '') {
                $result[] = $item;
            } elseif (is_array($item) && filled($item[$field] ?? null)) {
                $result[] = (string) $item[$field];
            }
        }

        return $result;
    }

    private function normalizeTrustindexId(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/cdn\.trustindex\.io\/loader\.js\?([a-zA-Z0-9_-]+)/', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/^[a-zA-Z0-9_-]+$/', $trimmed) === 1) {
            return $trimmed;
        }

        return '';
    }
}
