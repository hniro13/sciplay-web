<?php

namespace Database\Factories;

use App\Models\ExperimentAttempt;
use App\Models\ExperimentReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExperimentReport>
 */
class ExperimentReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => ExperimentAttempt::factory()->completed(),
            'hypothesis' => fake()->sentence(),
            'var_manipulated' => 'Bilangan sel kering',
            'var_responding' => 'Kecerahan mentol',
            'var_fixed' => 'Bilangan mentol',
            'conclusion' => fake()->sentence(),
            'answers_json' => null,
            'suggested_tp' => 4,
            'confirmed_tp' => null,
        ];
    }
}
