<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('category', 100)->nullable()->after('title');
            $table->string('target_participant', 20)->default('umkm')->after('description');

            $table->index(['status', 'target_participant'], 'programs_status_target_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex('programs_status_target_idx');
            $table->dropColumn(['category', 'target_participant']);
        });
    }
};
