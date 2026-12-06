<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranties', function (Blueprint $table) {
            $table->dropUnique('warranties_serial_number_unique');
            $table->string('serial_number')->nullable()->change();
        });

        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->string('serial_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('warranty_claims', function (Blueprint $table) {
            $table->string('serial_number')->nullable(false)->change();
        });

        Schema::table('warranties', function (Blueprint $table) {
            $table->string('serial_number')->nullable(false)->unique()->change();
        });
    }
};
