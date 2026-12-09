<?php

namespace Database\Factories;

use App\Models\CollaborationResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<CollaborationResult>
 */
class CollaborationResultFactory extends Factory
{
    protected $model = CollaborationResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collaboration_proposal_id' => static fn (): int => throw new LogicException('Provide collaboration_proposal_id when using CollaborationResultFactory.'),
            'recorded_by' => User::factory(),
            'updated_by' => null,
            'result_summary' => 'Realisasi kemitraan berjalan lancar dengan peningkatan kapasitas operasional usaha.',
            'activity_realization' => 'Seluruh agenda pendampingan dan integrasi alur kerja telah dilaksanakan.',
            'target_achievement' => 'Target utama kesepakatan kolaborasi berhasil dipenuhi pada periode berjalan.',
            'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            'achievement_percentage' => 100,
            'evaluation_note' => 'Kolaborasi siap dilanjutkan pada tahap pengembangan berikutnya.',
            'recorded_at' => now(),
        ];
    }
}
