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
        Schema::create('collaboration_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_proposal_id')
                ->unique()
                ->constrained('collaboration_proposals')
                ->cascadeOnDelete();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('result_summary');
            $table->text('activity_realization');
            $table->text('target_achievement');
            $table->string('achievement_status', 30)->default('achieved');
            $table->unsignedTinyInteger('achievement_percentage')->nullable();
            $table->text('evaluation_note')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->index(['achievement_status', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaboration_results');
    }
};
