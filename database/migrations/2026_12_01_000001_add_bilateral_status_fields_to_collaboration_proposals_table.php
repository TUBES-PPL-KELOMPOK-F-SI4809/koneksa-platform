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
        Schema::table('collaboration_proposals', function (Blueprint $table) {
            if (! Schema::hasColumn('collaboration_proposals', 'agreement_summary')) {
                $table->text('agreement_summary')->nullable()->after('responded_at');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'target_goals')) {
                $table->text('target_goals')->nullable()->after('agreement_summary');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'period_start')) {
                $table->date('period_start')->nullable()->after('target_goals');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'period_end')) {
                $table->date('period_end')->nullable()->after('period_start');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'terminated_at')) {
                $table->timestamp('terminated_at')->nullable()->after('completed_at');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'pending_transition_status')) {
                $table->string('pending_transition_status', 20)->nullable()->after('terminated_at');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'transition_requested_by')) {
                $table->foreignId('transition_requested_by')
                    ->nullable()
                    ->after('pending_transition_status')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('collaboration_proposals', 'transition_requested_at')) {
                $table->timestamp('transition_requested_at')->nullable()->after('transition_requested_by');
            }
            if (! Schema::hasColumn('collaboration_proposals', 'transition_note')) {
                $table->text('transition_note')->nullable()->after('transition_requested_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('collaboration_proposals', function (Blueprint $table) {
            if (Schema::hasColumn('collaboration_proposals', 'transition_requested_by')) {
                $table->dropConstrainedForeignId('transition_requested_by');
            }

            $columns = array_filter([
                'agreement_summary',
                'target_goals',
                'period_start',
                'period_end',
                'terminated_at',
                'pending_transition_status',
                'transition_requested_at',
                'transition_note',
            ], fn (string $column): bool => Schema::hasColumn('collaboration_proposals', $column));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
