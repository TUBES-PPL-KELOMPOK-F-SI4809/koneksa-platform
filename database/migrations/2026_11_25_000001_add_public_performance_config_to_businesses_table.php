<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * KSA-80 / KSA-81 / FR-22: Kontrol Publikasi & Visibilitas Performa Bisnis UMKM
     */
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->json('public_performance_config')->nullable()->after('business_needs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('public_performance_config');
        });
    }
};
