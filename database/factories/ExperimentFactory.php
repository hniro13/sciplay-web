<?php

namespace Database\Factories;

use App\Models\Experiment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Experiment>
 */
class ExperimentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'E1.'.fake()->unique()->numberBetween(1, 99),
            'title' => fake()->sentence(6),
            'sp_code' => '5.2.3',
            'template_type' => 'full_report',
            'intro_notes' => null,
            'experiment_notes' => fake()->paragraph(),
            'steps_json' => [
                'circuit_type' => 'series',
                'steps' => [
                    [
                        'step' => 1,
                        'title' => 'Langkah 1',
                        'instruction' => 'Bina litar elektrik lengkap.',
                        'checkpoint' => [
                            'code' => 'CP1',
                            'prompt' => 'Adakah mentol menyala?',
                            'expected' => 'Mentol menyala.',
                        ],
                        'hint_level_1' => 'Semak sambungan wayar.',
                        'hint_level_2' => 'Pastikan suis ditutup.',
                        'hint_level_3' => 'Sambungkan sel kering kepada mentol dan tutup suis.',
                    ],
                ],
            ],
        ];
    }
}
