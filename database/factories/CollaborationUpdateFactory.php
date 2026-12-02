<?php

namespace Database\Factories;

use App\Models\CollaborationUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<CollaborationUpdate>
 */
class CollaborationUpdateFactory extends Factory
{
    protected $model = CollaborationUpdate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'collaboration_proposal_id' => static fn (): int => throw new LogicException('Provide collaboration_proposal_id when using CollaborationUpdateFactory.'),
            'created_by' => User::factory(),
            'activity_title' => 'Progres '.fake()->words(3, true),
            'progress_note' => fake()->paragraph(2),
            'progress_percentage' => fake()->numberBetween(10, 100),
            'attachment_path' => null,
            'created_at' => now(),
        ];
    }
}
