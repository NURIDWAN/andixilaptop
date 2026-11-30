<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_content_platforms', function (Blueprint $table) {
            $table->text('custom_hashtags')->nullable()->after('custom_caption');
            $table->json('media_ids')->nullable()->after('custom_hashtags');
        });

        Schema::table('marketing_publications', function (Blueprint $table) {
            $table->foreignId('marketing_content_platform_id')
                ->nullable()
                ->after('social_account_id')
                ->constrained('marketing_content_platforms')
                ->nullOnDelete();
            $table->timestamp('submitted_at')->nullable()->after('scheduled_at');
        });

        Schema::table('marketing_activity_logs', function (Blueprint $table) {
            $table->text('old_value')->nullable()->after('description');
            $table->text('new_value')->nullable()->after('old_value');
        });
    }

    public function down(): void
    {
        Schema::table('marketing_activity_logs', function (Blueprint $table) {
            $table->dropColumn(['old_value', 'new_value']);
        });

        Schema::table('marketing_publications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('marketing_content_platform_id');
            $table->dropColumn('submitted_at');
        });

        Schema::table('marketing_content_platforms', function (Blueprint $table) {
            $table->dropColumn(['custom_hashtags', 'media_ids']);
        });
    }
};
