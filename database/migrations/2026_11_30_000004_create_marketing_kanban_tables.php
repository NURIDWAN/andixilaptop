<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30)->default('tebar');
            $table->string('external_id', 80)->unique();
            $table->string('profile_id', 80)->nullable();
            $table->string('platform', 40)->index();
            $table->string('username', 120)->nullable();
            $table->string('display_name', 150)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->string('expired_reason')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('permission_issues')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('marketing_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('category', 80)->nullable()->index();
            $table->text('idea_description')->nullable();
            $table->text('caption')->nullable();
            $table->text('hashtags')->nullable();
            $table->string('status', 30)->default('idea')->index();
            $table->string('publication_status', 30)->default('pending')->index();
            $table->timestamp('target_date')->nullable();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->string('tebar_post_id', 80)->nullable()->index();
            $table->string('tebar_status', 30)->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('marketing_content_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketing_content_id')->constrained()->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->string('media_type', 20)->default('image');
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('tebar_media_id', 80)->nullable();
            $table->string('tebar_status', 30)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('marketing_content_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketing_content_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained('social_accounts')->cascadeOnDelete();
            $table->string('platform', 40)->index();
            $table->text('custom_caption')->nullable();
            $table->json('options')->nullable();
            $table->timestamps();

            $table->unique(['marketing_content_id', 'social_account_id'], 'mc_platform_account_unique');
        });

        Schema::create('marketing_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketing_content_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->nullable()->constrained('social_accounts')->nullOnDelete();
            $table->string('platform', 40)->index();
            $table->string('status', 30)->default('pending')->index();
            $table->string('tebar_post_id', 80)->nullable()->index();
            $table->string('tebar_target_id', 80)->nullable()->index();
            $table->string('platform_post_id', 150)->nullable();
            $table->string('permalink', 500)->nullable();
            $table->string('error_code', 80)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('marketing_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketing_content_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('description', 500);
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('tebar_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 80)->nullable()->index();
            $table->string('tebar_post_id', 80)->nullable()->index();
            $table->string('tebar_account_id', 80)->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->boolean('processed')->default(false);
            $table->text('processing_error')->nullable();
            $table->json('payload');
            $table->timestamp('received_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tebar_webhook_logs');
        Schema::dropIfExists('marketing_activity_logs');
        Schema::dropIfExists('marketing_publications');
        Schema::dropIfExists('marketing_content_platforms');
        Schema::dropIfExists('marketing_content_media');
        Schema::dropIfExists('marketing_contents');
        Schema::dropIfExists('social_accounts');
    }
};
