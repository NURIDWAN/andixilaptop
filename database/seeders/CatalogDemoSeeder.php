<?php

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\UnitGrade;
use App\Enums\UnitStatus;
use App\Enums\WarrantyType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $asus = Brand::query()->firstOrCreate(
            ['slug' => 'asus'],
            ['name' => 'ASUS', 'description' => 'Laptop ASUS resmi untuk kerja, kuliah, dan gaming.', 'is_active' => true],
        );
        $lenovo = Brand::query()->firstOrCreate(
            ['slug' => 'lenovo'],
            ['name' => 'Lenovo', 'description' => 'ThinkPad, IdeaPad, dan Legion.', 'is_active' => true],
        );

        $laptopKuliah = Category::query()->firstOrCreate(
            ['slug' => 'laptop-kuliah'],
            ['name' => 'Laptop Kuliah & Kerja', 'description' => 'Laptop ringan dan hemat daya.', 'is_active' => true, 'sort_order' => 1],
        );
        $laptopBekas = Category::query()->firstOrCreate(
            ['slug' => 'laptop-bekas-berkualitas'],
            ['name' => 'Laptop Bekas Berkualitas', 'description' => 'Unit laptop bekas lulus QC ketat dengan garansi toko.', 'is_active' => true, 'sort_order' => 2],
        );

        $vivobook = Product::query()->firstOrCreate(
            ['slug' => 'asus-vivobook-14-a1404'],
            [
                'brand_id' => $asus->id,
                'category_id' => $laptopKuliah->id,
                'name' => 'ASUS Vivobook 14 A1404',
                'sku' => 'ASUS-V14-A1404',
                'stock_mode' => StockMode::Quantity,
                'condition' => ProductCondition::New,
                'status' => ProductStatus::Published,
                'short_description' => 'Laptop tipis 14 inci dengan prosesor Intel Core generasi terbaru.',
                'description' => '<p>ASUS Vivobook 14 A1404 cocok untuk mahasiswa dan pekerja kantoran yang membutuhkan performa responsif dan bobot ringan.</p>',
                'suitable_for' => 'Mahasiswa, pekerja kantoran, dan pemrograman dasar.',
                'is_laptop' => true,
                'warranty_type' => WarrantyType::Official,
                'warranty_duration_months' => 24,
                'base_price' => 8499000,
                'is_featured' => true,
            ],
        );

        $vivobook->spec()->firstOrCreate([], [
            'processor_brand' => 'Intel',
            'processor_model' => 'Intel Core i5-1335U',
            'ram_gb' => 16,
            'ram_type' => 'DDR4',
            'storage_gb' => 512,
            'storage_type' => 'NVMe SSD',
            'screen_size_inch' => 14.0,
            'screen_resolution' => '1920x1080 FHD IPS',
            'gpu_brand' => 'Intel',
            'gpu_model' => 'Intel Iris Xe Graphics',
            'battery_wh' => '42Wh',
            'os' => 'Windows 11 Home + OHS',
            'weight_grams' => 1400,
        ]);

        $vivobook->variants()->firstOrCreate(
            ['sku' => 'ASUS-V14-I5-16-512'],
            [
                'name' => 'Core i5 / 16GB / 512GB SSD / Quiet Blue',
                'price' => 8499000,
                'cost_price' => 7800000,
                'weight_grams' => 2200,
                'stock_qty' => 5,
                'low_stock_threshold' => 2,
                'is_active' => true,
            ],
        );

        $thinkpad = Product::query()->firstOrCreate(
            ['slug' => 'lenovo-thinkpad-t14-gen2-bekas'],
            [
                'brand_id' => $lenovo->id,
                'category_id' => $laptopBekas->id,
                'name' => 'Lenovo ThinkPad T14 Gen 2 (Bekas)',
                'sku' => 'LNV-T14G2-USED',
                'stock_mode' => StockMode::PerUnit,
                'condition' => ProductCondition::Used,
                'status' => ProductStatus::Published,
                'short_description' => 'ThinkPad seri bisnis tangguh, lulus QC 8 poin di Andixi Laptop.',
                'description' => '<p>Unit bekas pilihan dengan bodi kokoh dan keyboard nyaman, cocok untuk kerja intensif.</p>',
                'suitable_for' => 'Developer, analis data, pekerja remote.',
                'is_laptop' => true,
                'warranty_type' => WarrantyType::Store,
                'warranty_duration_months' => 3,
                'base_price' => 6750000,
                'is_featured' => true,
            ],
        );

        $thinkpad->spec()->firstOrCreate([], [
            'processor_brand' => 'Intel',
            'processor_model' => 'Intel Core i5-1145G7',
            'ram_gb' => 16,
            'ram_type' => 'DDR4',
            'storage_gb' => 512,
            'storage_type' => 'NVMe SSD',
            'screen_size_inch' => 14.0,
            'screen_resolution' => '1920x1080 FHD IPS',
            'gpu_brand' => 'Intel',
            'gpu_model' => 'Intel Iris Xe Graphics',
            'battery_wh' => '50Wh',
            'os' => 'Windows 11 Pro',
            'weight_grams' => 1470,
        ]);

        $unit = ProductUnit::query()->firstOrCreate(
            ['serial_number' => 'PF3T14DEMO001'],
            [
                'product_id' => $thinkpad->id,
                'unit_code' => 'UNIT-T14G2-001',
                'slug' => 'lenovo-thinkpad-t14-gen2-unit-001',
                'grade' => UnitGrade::A,
                'battery_health_percent' => 89,
                'battery_cycle_count' => 142,
                'accessories_included' => ['Charger Original 65W', 'Tas Laptop'],
                'minus_notes' => 'Pemakaian wajar halus di tutup atas, layar bersih.',
                'source_type' => 'supplier',
                'cost_price' => 5500000,
                'selling_price' => 6750000,
                'weight_grams' => 2300,
                'warranty_duration_months' => 3,
                'status' => UnitStatus::Available,
            ],
        );

        $unit->qcResults()->firstOrCreate([], [
            'checklist' => [
                'screen' => true,
                'keyboard' => true,
                'trackpad' => true,
                'ports' => true,
                'camera' => true,
                'wifi' => true,
                'battery' => true,
                'ssd_health' => true,
            ],
            'passed' => true,
            'notes' => 'Semua komponen berfungsi normal, SSD health 97%.',
            'checked_at' => now(),
        ]);

        Faq::query()->firstOrCreate(
            ['question' => 'Bagaimana ketentuan garansi di Andixi Laptop?'],
            [
                'category' => 'Garansi',
                'answer' => 'Laptop baru mendapatkan garansi resmi distributor sesuai merek. Laptop bekas mendapatkan garansi toko sesuai durasi pada halaman unit dan dapat dicek lewat halaman Cek Garansi.',
                'sort_order' => 1,
                'is_published' => true,
            ],
        );

        foreach ([
            ['syarat-ketentuan', 'Syarat & Ketentuan', '<p>Syarat dan ketentuan berbelanja di Andixi Laptop.</p>'],
            ['kebijakan-privasi', 'Kebijakan Privasi', '<p>Kebijakan privasi pelanggan sesuai UU Pelindungan Data Pribadi.</p>'],
            ['kebijakan-pengembalian', 'Kebijakan Pengembalian', '<p>Prosedur retur dan klaim garansi dengan bukti video unboxing.</p>'],
        ] as [$slug, $title, $content]) {
            Page::query()->firstOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'content' => $content, 'is_published' => true, 'published_at' => now()],
            );
        }

        $author = User::query()->first();
        if ($author) {
            $blogCat = PostCategory::query()->firstOrCreate(
                ['slug' => 'panduan-memilih-laptop'],
                ['name' => 'Panduan Memilih Laptop'],
            );

            $post = Post::query()->firstOrCreate(
                ['slug' => 'tips-memilih-laptop-kuliah-tahan-lama'],
                [
                    'author_id' => $author->id,
                    'title' => 'Tips Memilih Laptop Kuliah yang Tahan Lama',
                    'content' => '<h2>Perhatikan RAM dan SSD</h2><p>Pilih minimal RAM 16GB dan SSD NVMe agar nyaman dipakai 4 tahun kuliah.</p>',
                    'status' => PostStatus::Published,
                    'is_sticky' => true,
                    'published_at' => now(),
                ],
            );
            $post->categories()->syncWithoutDetaching([$blogCat->id]);
            $post->products()->syncWithoutDetaching([$vivobook->id]);
        }
    }
}
