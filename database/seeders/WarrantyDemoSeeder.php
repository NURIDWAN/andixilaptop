<?php

namespace Database\Seeders;

use App\Enums\WarrantyClaimStatus;
use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Database\Seeder;

class WarrantyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $member = User::query()->where('email', 'member@andixilaptop.test')->first();

        if (! $member) {
            return;
        }

        if (blank($member->phone)) {
            $member->forceFill(['phone' => '081234567890'])->save();
        }

        $products = Product::query()->orderBy('id')->take(2)->get();
        $primaryProduct = $products->first();
        $secondaryProduct = $products->get(1) ?? $primaryProduct;
        $service = Service::query()->orderBy('id')->first();

        if ($primaryProduct) {
            $w1CreatedAt = now()->subDays(15)->setTime(10, 15);
            $w1 = Warranty::query()->firstOrCreate(
                ['serial_number' => 'SN-ANDX-DEMO-001'],
                [
                    'warranty_code' => 'WRN-20261115-DEMO1',
                    'source_type' => WarrantySource::Product,
                    'product_id' => $primaryProduct->id,
                    'user_id' => $member->id,
                    'warranty_type' => WarrantyType::Official,
                    'duration_months' => 12,
                    'generated_at' => $w1CreatedAt,
                    'starts_at' => $w1CreatedAt->toDateString(),
                    'ends_at' => $w1CreatedAt->copy()->addMonths(12)->toDateString(),
                    'coverage_summary' => 'Garansi resmi hardware, motherboard, dan layar.',
                    'status' => WarrantyStatus::Active,
                ],
            );

            $c1UsedAt = now()->subDays(6)->setTime(14, 20);
            $c1 = WarrantyClaim::query()->firstOrCreate(
                ['claim_number' => 'CLM-20261125-DEMO1'],
                [
                    'warranty_id' => $w1->id,
                    'user_id' => $member->id,
                    'serial_number' => $w1->serial_number,
                    'issue_description' => 'Suhu laptop cepat panas saat digunakan untuk meeting video.',
                    'status' => WarrantyClaimStatus::Completed,
                    'resolution_notes' => 'Thermal paste diganti dan kipas pendingin dibersihkan.',
                    'resolved_at' => now()->subDays(4)->setTime(16, 45),
                ],
            );

            if ($c1->wasRecentlyCreated) {
                $c1->forceFill(['created_at' => $c1UsedAt])->save();
            }
        }

        if ($secondaryProduct) {
            $w2CreatedAt = now()->subDays(3)->setTime(9, 30);
            Warranty::query()->firstOrCreate(
                ['serial_number' => 'SN-ANDX-DEMO-002'],
                [
                    'warranty_code' => 'WRN-20261128-DEMO2',
                    'source_type' => WarrantySource::Product,
                    'product_id' => $secondaryProduct->id,
                    'user_id' => $member->id,
                    'warranty_type' => WarrantyType::Store,
                    'duration_months' => 3,
                    'generated_at' => $w2CreatedAt,
                    'starts_at' => $w2CreatedAt->toDateString(),
                    'ends_at' => $w2CreatedAt->copy()->addMonths(3)->toDateString(),
                    'coverage_summary' => 'Garansi toko unit bekas meliputi motherboard, RAM, SSD, dan layar.',
                    'status' => WarrantyStatus::Active,
                ],
            );
        }

        if ($service) {
            $w3CreatedAt = now()->subDays(11)->setTime(13, 10);
            $w3 = Warranty::query()->firstOrCreate(
                ['serial_number' => 'SN-ANDX-SRV-003'],
                [
                    'warranty_code' => 'WRN-20261120-DEMO3',
                    'source_type' => WarrantySource::Service,
                    'service_id' => $service->id,
                    'user_id' => $member->id,
                    'warranty_type' => WarrantyType::Store,
                    'duration_months' => 3,
                    'generated_at' => $w3CreatedAt,
                    'starts_at' => $w3CreatedAt->toDateString(),
                    'ends_at' => $w3CreatedAt->copy()->addMonths(3)->toDateString(),
                    'coverage_summary' => 'Garansi pengerjaan servis komponen yang sama.',
                    'status' => WarrantyStatus::Active,
                ],
            );

            $c2UsedAt = now()->subDay()->setTime(11, 5);
            $c2 = WarrantyClaim::query()->firstOrCreate(
                ['claim_number' => 'CLM-20261130-DEMO2'],
                [
                    'warranty_id' => $w3->id,
                    'user_id' => $member->id,
                    'serial_number' => $w3->serial_number,
                    'issue_description' => 'Port USB-C kembali longgar setelah pemakaian.',
                    'status' => WarrantyClaimStatus::Inspecting,
                ],
            );

            if ($c2->wasRecentlyCreated) {
                $c2->forceFill(['created_at' => $c2UsedAt])->save();
            }
        }
    }
}
