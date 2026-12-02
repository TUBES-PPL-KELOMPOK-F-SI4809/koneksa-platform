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
        Schema::create('collaborations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_proposal_id')
                ->unique()
                ->constrained('collaboration_proposals')
                ->cascadeOnDelete();
            $table->foreignId('cooperation_type_id')
                ->nullable()
                ->constrained('cooperation_types')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('agreement_summary');
            $table->date('period_start');
            $table->date('period_end');
            $table->text('target_kpi')->nullable();
            $table->text('target_goals')->nullable();
            $table->string('status', 20)->default('ongoing');
            $table->timestamps();

            $table->index(['collaboration_proposal_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaborations');
    }
};
