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
        Schema::create('collaboration_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_proposal_id')
                ->constrained('collaboration_proposals')
                ->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('activity_title', 200);
            $table->text('progress_note');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->string('attachment_path', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['collaboration_proposal_id', 'created_at'], 'collab_updates_proposal_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collaboration_updates');
    }
};
