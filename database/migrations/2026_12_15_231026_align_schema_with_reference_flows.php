<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perluasan aditif agar data mendukung alur UI referensi (koneksa-app-main):
 * slug & kota organisasi, profil Mitra yang dapat dipublikasikan, detail produk dagang,
 * kebutuhan kerja sama terstruktur, rincian proposal, serta kesepakatan berversi yang
 * disetujui dua pihak. Semua kolom nullable/berdefault; migrasi lama tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->unique()->after('name');
            $table->string('city', 60)->nullable()->after('address');
            $table->string('production_capacity', 100)->nullable()->after('contact_phone');
            $table->unsignedSmallInteger('founded_year')->nullable()->after('production_capacity');
            $table->timestamp('verified_at')->nullable()->after('published_at');
        });

        Schema::table('partner_profiles', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->unique()->after('organization_name');
            $table->string('city', 60)->nullable()->after('address');
            $table->string('partner_kind', 30)->nullable()->after('industry');
            $table->text('support_offered')->nullable()->after('description');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('verified_at')->nullable();
        });

        Schema::table('cooperation_types', function (Blueprint $table) {
            $table->string('slug', 30)->nullable()->unique()->after('name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('min_order_qty')->nullable()->after('unit');
            $table->decimal('wholesale_price', 15, 2)->nullable()->after('min_order_qty');
            $table->string('net_content', 40)->nullable()->after('wholesale_price');
            $table->string('shelf_life', 40)->nullable()->after('net_content');
            $table->unsignedSmallInteger('lead_time_days')->nullable()->after('shelf_life');
        });

        Schema::create('business_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('cooperation_type_id')->constrained('cooperation_types')->restrictOnDelete();
            $table->string('title', 120);
            $table->text('description');
            $table->string('volume', 160)->nullable();
            $table->string('region', 120)->nullable();
            $table->string('budget', 120)->nullable();
            $table->date('deadline')->nullable();
            $table->string('status', 10)->default('open');
            $table->timestamps();

            $table->index(['cooperation_type_id', 'status']);
        });

        Schema::table('collaboration_proposals', function (Blueprint $table) {
            $table->foreignId('business_need_id')->nullable()->after('digital_offering_id')
                ->constrained('business_needs')->nullOnDelete();
            $table->string('region', 120)->nullable()->after('description');
            $table->string('volume', 160)->nullable()->after('region');
            $table->string('pricing_terms', 300)->nullable()->after('volume');
            $table->unsignedSmallInteger('duration_months')->nullable()->after('pricing_terms');
            $table->date('target_start')->nullable()->after('duration_months');
            $table->foreignId('responded_by')->nullable()->after('response_note')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable()->after('responded_at');
            $table->unsignedInteger('current_agreement_version')->default(0);
            $table->unsignedInteger('completion_round')->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
        });

        Schema::table('collaboration_results', function (Blueprint $table) {
            $table->unsignedBigInteger('declared_value')->default(0)->after('activity_realization');
        });

        Schema::create('agreement_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_proposal_id')->constrained('collaboration_proposals')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('summary');
            $table->text('scope');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('targets');
            $table->string('created_by_party', 10);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['collaboration_proposal_id', 'version']);
        });

        Schema::create('partnership_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_proposal_id')->constrained('collaboration_proposals')->cascadeOnDelete();
            $table->string('subject', 12);
            $table->unsignedInteger('version');
            $table->string('party', 10);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['collaboration_proposal_id', 'subject', 'version', 'party'], 'partnership_approvals_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partnership_approvals');
        Schema::dropIfExists('agreement_versions');

        Schema::table('collaboration_results', function (Blueprint $table) {
            $table->dropColumn('declared_value');
        });

        Schema::table('collaboration_proposals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_need_id');
            $table->dropConstrainedForeignId('responded_by');
            $table->dropColumn(['region', 'volume', 'pricing_terms', 'duration_months', 'target_start',
                'withdrawn_at', 'current_agreement_version', 'completion_round', 'cancelled_at', 'last_activity_at']);
        });

        Schema::dropIfExists('business_needs');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['min_order_qty', 'wholesale_price', 'net_content', 'shelf_life', 'lead_time_days']);
        });

        Schema::table('cooperation_types', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });

        Schema::table('partner_profiles', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'city', 'partner_kind', 'support_offered', 'published_at', 'verified_at']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'city', 'production_capacity', 'founded_year', 'verified_at']);
        });
    }
};
