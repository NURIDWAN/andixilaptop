<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('badge', 120)->nullable()->after('subtitle');
            $table->string('secondary_cta_label', 100)->nullable()->after('cta_url');
            $table->string('secondary_cta_url')->nullable()->after('secondary_cta_label');
            $table->string('trust_text')->nullable()->after('secondary_cta_url');
            $table->string('image_path')->nullable()->after('trust_text');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->boolean('show_in_footer')->default(true)->after('is_published');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('service_method', 60)->nullable()->after('subject');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn('service_method');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('show_in_footer');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn([
                'badge',
                'secondary_cta_label',
                'secondary_cta_url',
                'trust_text',
                'image_path',
            ]);
        });
    }
};
