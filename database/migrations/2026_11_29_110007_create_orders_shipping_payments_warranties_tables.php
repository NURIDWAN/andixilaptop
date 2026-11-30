<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable()->index();
            $table->string('guest_phone', 30)->nullable()->index();
            $table->string('status', 30)->default('waiting_payment')->index();
            $table->string('fulfillment_type', 20)->default('delivery');
            $table->json('shipping_address_snapshot')->nullable();
            $table->string('shipping_courier', 40)->nullable();
            $table->string('shipping_service', 80)->nullable();
            $table->string('shipping_etd', 40)->nullable();
            $table->unsignedInteger('total_weight_grams')->default(0);
            $table->unsignedBigInteger('subtotal_amount');
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('shipping_amount')->default(0);
            $table->unsignedBigInteger('shipping_subsidy_amount')->default(0);
            $table->unsignedBigInteger('insurance_amount')->default(0);
            $table->unsignedBigInteger('packing_amount')->default(0);
            $table->unsignedBigInteger('payment_fee_amount')->default(0);
            $table->unsignedBigInteger('grand_total');
            $table->string('voucher_code', 60)->nullable();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamp('payment_expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('variant_name_snapshot')->nullable();
            $table->string('sku_snapshot');
            $table->string('serial_number')->nullable()->index();
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('weight_grams');
            $table->string('warranty_type', 20)->default('official');
            $table->unsignedSmallInteger('warranty_duration_months')->default(12);
            $table->boolean('is_laptop')->default(true);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('courier', 40);
            $table->string('service', 80);
            $table->string('tracking_number', 100)->nullable()->index();
            $table->string('tracking_status', 60)->nullable();
            $table->json('tracking_payload')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_tracked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 30)->default('midtrans');
            $table->string('gateway_order_id', 80)->unique();
            $table->string('payment_method', 60)->nullable();
            $table->string('snap_token')->nullable();
            $table->string('redirect_url')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 30);
            $table->string('gateway_order_id', 80)->nullable()->index();
            $table->string('event_id', 120)->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->boolean('processed')->default(false);
            $table->text('processing_error')->nullable();
            $table->json('payload');
            $table->timestamp('received_at')->useCurrent();
        });

        Schema::create('warranties', function (Blueprint $table) {
            $table->id();
            $table->string('serial_number')->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('warranty_type', 20)->default('official');
            $table->unsignedSmallInteger('duration_months');
            $table->date('starts_at');
            $table->date('ends_at')->index();
            $table->text('coverage_summary')->nullable();
            $table->text('exclusions')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('void_reason')->nullable();
            $table->foreignId('replaced_from_warranty_id')->nullable()->constrained('warranties')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warranty_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 40)->unique();
            $table->foreignId('warranty_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('serial_number')->index();
            $table->text('issue_description');
            $table->string('status', 30)->default('submitted')->index();
            $table->text('rejection_reason')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warranty_claim_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->string('status', 30)->default('requested')->index();
            $table->unsignedBigInteger('refund_amount')->default(0);
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('body');
            $table->boolean('is_approved')->default(false)->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('warranties');
        Schema::dropIfExists('payment_webhook_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
