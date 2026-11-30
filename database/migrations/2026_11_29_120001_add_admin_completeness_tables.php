<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 80)->index();
            $table->string('badge', 60)->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_from')->default(0);
            $table->string('price_label', 80)->nullable();
            $table->string('estimated_duration', 80)->nullable();
            $table->string('warranty_label', 80)->nullable();
            $table->boolean('show_in_pricing_table')->default(true);
            $table->boolean('is_cart_addon')->default(false);
            $table->string('addon_prompt')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->index();
            $table->string('customer_email')->nullable();
            $table->string('device_brand_model');
            $table->string('service_method', 30)->default('workshop');
            $table->text('issue_description');
            $table->unsignedBigInteger('estimated_cost')->nullable();
            $table->unsignedBigInteger('final_cost')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('technician_notes')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_related', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['product_id', 'related_product_id']);
        });

        Schema::table('promotion_product', function (Blueprint $table) {
            $table->unsignedBigInteger('promo_price')->nullable()->after('product_id');
            $table->unsignedInteger('stock_quota')->nullable()->after('promo_price');
            $table->unsignedInteger('sold_count')->default(0)->after('stock_quota');
        });
    }

    public function down(): void
    {
        Schema::table('promotion_product', function (Blueprint $table) {
            $table->dropColumn(['promo_price', 'stock_quota', 'sold_count']);
        });

        Schema::dropIfExists('product_related');
        Schema::dropIfExists('service_bookings');
        Schema::dropIfExists('services');
    }
};
