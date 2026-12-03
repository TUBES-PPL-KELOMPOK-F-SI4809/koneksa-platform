<?php

namespace Database\Factories;

use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DigitalOffering>
 */
class DigitalOfferingFactory extends Factory
{
    protected $model = DigitalOffering::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'partner_profile_id' => PartnerProfile::factory(),
            'title' => 'Solusi '.fake()->words(3, true),
            'description' => fake()->paragraph(2),
            'published_at' => now(),
            'archived_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'published_at' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'archived_at' => now(),
        ]);
    }
}
