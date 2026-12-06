<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\Content\PublicContentService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Store Identity & Local SEO (LS-02, AD-12)
            ['store', 'store_name', 'Andixi Laptop', 'string', 'Nama resmi toko'],
            ['store', 'store_tagline', 'Service & Grade A+ Store', 'string', 'Tagline toko'],
            ['store', 'store_phone', '0812-8021-5558', 'string', 'Nomor telepon/WhatsApp toko'],
            ['store', 'store_whatsapp', '6281280215558', 'string', 'Nomor WhatsApp format 62...'],
            ['store', 'store_email', 'halo@andixilaptop.id', 'string', 'Email kontak toko'],
            ['store', 'store_address', 'Rukan Margonda Raya, Depok', 'string', 'Alamat lengkap toko fisik'],
            ['store', 'store_opening_hours', 'Senin–Minggu 09.30–19.30 WIB', 'string', 'Jam operasional toko'],
            ['store', 'store_latitude', '-6.3686', 'string', 'Koordinat lintang toko'],
            ['store', 'store_longitude', '106.8330', 'string', 'Koordinat bujur toko'],
            ['store', 'store_maps_embed_url', '', 'string', 'URL embed Google Maps lokasi toko'],
            ['store', 'store_announcement', 'Garansi Unit Grade A+ & Resmi · Bisa Ambil di Workshop atau Kirim Seluruh Indonesia', 'string', 'Teks pengumuman utility bar toko'],
            ['store', 'store_footer_description', 'Service center spesialis laptop & MacBook serta toko online laptop baru resmi dan bekas Grade A+ bergaransi.', 'string', 'Deskripsi singkat toko di footer'],
            ['store', 'social_instagram', '', 'string', 'URL Instagram toko'],
            ['store', 'social_tiktok', '', 'string', 'URL TikTok toko'],
            ['store', 'social_youtube', '', 'string', 'URL YouTube toko'],

            // Shipping (SH-01, SH-03, SH-04, SH-07, SH-08)
            ['shipping', 'origin_destination_id', '17473', 'string', 'ID lokasi asal toko pada RajaOngkir Komerce v1'],
            ['shipping', 'active_couriers', ['jne', 'jnt', 'pos'], 'json', 'Daftar kode kurir aktif'],
            ['shipping', 'packaging_weight_grams', '500', 'integer', 'Berat tambahan kemasan (gram)'],
            ['shipping', 'extra_packing_fee', '25000', 'integer', 'Biaya packing kayu/bubble ganda opsional (Rp)'],
            ['shipping', 'insurance_rate_percent', '0.5', 'float', 'Persentase biaya asuransi wajib laptop (%)'],
            ['shipping', 'insurance_min_fee', '10000', 'integer', 'Biaya minimum asuransi pengiriman (Rp)'],
            ['shipping', 'free_shipping_min_subtotal', '0', 'integer', 'Minimal belanja gratis ongkir (0 = nonaktif)'],
            ['shipping', 'free_shipping_max_subsidy', '0', 'integer', 'Maksimal subsidi ongkir (Rp)'],
            ['shipping', 'pickup_enabled', '1', 'boolean', 'Aktifkan opsi ambil di toko'],

            // Payment (PY-02, PY-06, PY-09)
            ['payment', 'active_payment_methods', ['bca_va', 'bni_va', 'bri_va', 'mandiri_va', 'qris', 'gopay', 'credit_card'], 'json', 'Metode pembayaran Midtrans aktif'],
            ['payment', 'payment_expiry_hours_va', '24', 'integer', 'Batas waktu bayar VA (jam)'],
            ['payment', 'payment_expiry_hours_qris', '2', 'integer', 'Batas waktu bayar QRIS/e-wallet (jam)'],
            ['payment', 'gateway_fee_bearer', 'store', 'string', 'Penanggung biaya gateway: store atau customer'],
            ['payment', 'gateway_fee_flat', '0', 'integer', 'Biaya tetap gateway jika dibebankan ke pembeli (Rp)'],
            ['payment', 'qrisly_qris_id', '', 'string', 'ID QRIS statis terdaftar di QRISLY'],
            ['payment', 'qrisly_merchant_name', '', 'string', 'Nama merchant QRISLY'],
            ['payment', 'qrisly_label', 'Andixi Laptop', 'string', 'Label nama QRIS untuk QRISLY'],
            ['payment', 'qrisly_static_qris_image', '', 'string', 'Path gambar QRIS statis di disk public'],

            // Warranty & Used Units (SN-02, UN-03)
            ['warranty', 'warranty_start_trigger', 'shipped', 'string', 'Mulai garansi: invoice, shipped, atau delivered'],
            ['warranty', 'default_store_warranty_months', '3', 'integer', 'Durasi default garansi toko (bulan)'],
            ['warranty', 'unit_min_photos', '4', 'integer', 'Jumlah minimal foto per unit bekas'],
            ['warranty', 'require_serial_on_new_laptops', '1', 'boolean', 'Wajib isi nomor seri untuk laptop baru sebelum kirim'],

            // Email Notifications
            ['notification', 'notify_store_on_order_received', '1', 'boolean', 'Kirim notifikasi email ke toko saat pesanan diterima'],
            ['notification', 'notify_customer_on_order_received', '1', 'boolean', 'Kirim email konfirmasi ke pelanggan saat pesanan diterima'],
            ['notification', 'order_notification_emails', [], 'json', 'Daftar email toko penerima terusan notifikasi pesanan'],
        ];

        foreach (PublicContentService::definitions() as $key => [$type, $value, $description]) {
            $defaults[] = ['cms', $key, $value, $type, $description];
        }

        foreach ($defaults as [$group, $key, $value, $type, $description]) {
            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::setValue($key, $value, $group, $type, $description);
            }
        }
    }
}
