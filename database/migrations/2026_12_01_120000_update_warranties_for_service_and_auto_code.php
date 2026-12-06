<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->string('warranty_code', 40)->nullable()->unique()->after('id');
            $table->timestamp('generated_at')->nullable()->after('warranty_code');
            $table->string('source_type', 20)->default('product')->index()->after('generated_at');
            $table->foreignId('service_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->foreignId('service_booking_id')->nullable()->after('service_id')->constrained()->nullOnDelete();

            $table->foreignId('order_id')->nullable()->change();
            $table->foreignId('order_item_id')->nullable()->change();
            $table->foreignId('product_id')->nullable()->change();
        });

        DB::table('warranties')
            ->whereNull('warranty_code')
            ->orderBy('id')
            ->each(function (object $row): void {
                $createdAt = $row->created_at ? now()->parse($row->created_at) : now();
                $code = 'WRN-'.$createdAt->format('Ymd').'-'.strtoupper(Str::random(5));

                while (DB::table('warranties')->where('warranty_code', $code)->exists()) {
                    $code = 'WRN-'.$createdAt->format('Ymd').'-'.strtoupper(Str::random(5));
                }

                DB::table('warranties')
                    ->where('id', $row->id)
                    ->update([
                        'warranty_code' => $code,
                        'generated_at' => $row->generated_at ?? $row->created_at ?? now(),
                    ]);
            });

        Schema::table('warranties', function (Blueprint $table) {
            $table->string('warranty_code', 40)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_booking_id');
            $table->dropConstrainedForeignId('service_id');
            $table->dropColumn(['warranty_code', 'generated_at', 'source_type']);
        });
    }
};
