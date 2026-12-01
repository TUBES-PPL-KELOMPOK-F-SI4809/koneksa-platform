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
        Schema::table('program_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('business_id')->nullable()->change();
            $table->foreignId('partner_profile_id')
                ->nullable()
                ->after('business_id')
                ->constrained('partner_profiles')
                ->restrictOnDelete();
            $table->string('entry_type', 20)
                ->default('application')
                ->after('partner_profile_id');
            $table->foreignId('invited_by')
                ->nullable()
                ->after('entry_type')
                ->constrained('users')
                ->nullOnDelete();

            $table->unique(['program_id', 'partner_profile_id'], 'program_applications_program_partner_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_applications', function (Blueprint $table) {
            $table->dropUnique('program_applications_program_partner_unique');
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn('entry_type');
            $table->dropConstrainedForeignId('partner_profile_id');
            $table->unsignedBigInteger('business_id')->nullable(false)->change();
        });
    }
};
