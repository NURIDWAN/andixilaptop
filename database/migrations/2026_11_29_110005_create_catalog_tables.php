<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->json('spec_template')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->string('stock_mode', 20)->default('quantity')->index();
            $table->string('condition', 20)->default('new')->index();
            $table->string('status', 30)->default('draft')->index();
            $table->string('discontinued_redirect_url')->nullable();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->text('suitable_for')->nullable();
            $table->boolean('is_laptop')->default(true);
            $table->string('warranty_type', 20)->default('official');
            $table->unsignedSmallInteger('warranty_duration_months')->default(12);
            $table->unsignedBigInteger('base_price')->default(0)->index();
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sales_count')->default(0)->index();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('processor_brand', 50)->nullable()->index();
            $table->string('processor_model')->nullable();
            $table->unsignedSmallInteger('ram_gb')->nullable()->index();
            $table->string('ram_type', 40)->nullable();
            $table->unsignedInteger('storage_gb')->nullable()->index();
            $table->string('storage_type', 40)->nullable();
            $table->decimal('screen_size_inch', 4, 1)->nullable()->index();
            $table->string('screen_resolution', 60)->nullable();
            $table->string('gpu_brand', 50)->nullable()->index();
            $table->string('gpu_model')->nullable();
            $table->string('battery_wh', 40)->nullable();
            $table->string('os', 80)->nullable();
            $table->unsignedInteger('weight_grams')->nullable();
            $table->json('extra_specs')->nullable();
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique();
            $table->string('name');
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->unsignedBigInteger('cost_price')->default(0);
            $table->unsignedInteger('weight_grams');
            $table->unsignedInteger('stock_qty')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(2);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('unit_code')->unique();
            $table->string('serial_number')->unique();
            $table->string('slug')->unique();
            $table->string('grade', 10)->index();
            $table->unsignedTinyInteger('battery_health_percent')->nullable()->index();
            $table->unsignedSmallInteger('battery_cycle_count')->nullable();
            $table->json('accessories_included')->nullable();
            $table->text('minus_notes')->nullable();
            $table->json('spec_overrides')->nullable();
            $table->string('source_type', 30)->default('supplier');
            $table->unsignedBigInteger('cost_price')->default(0);
            $table->unsignedBigInteger('selling_price')->index();
            $table->unsignedInteger('weight_grams');
            $table->unsignedSmallInteger('warranty_duration_months')->default(3);
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('reserved_until')->nullable()->index();
            $table->string('reserved_token')->nullable();
            $table->timestamps();
        });

        Schema::create('unit_qc_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('checklist');
            $table->boolean('passed')->default(false)->index();
            $table->text('notes')->nullable();
            $table->timestamp('checked_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('unit_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->integer('quantity_delta');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 80);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('post_products', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['post_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_products');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('unit_status_histories');
        Schema::dropIfExists('unit_qc_results');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_specs');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
