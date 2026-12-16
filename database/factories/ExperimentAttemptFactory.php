<?php

namespace Database\Factories;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExperimentAttempt>
 */
class ExperimentAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'experiment_id' => Experiment::factory(),
            'status' => 'not_started',
            'observation_data_json' => null,
            'checkpoint_logs_json' => null,
            'started_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Mark the attempt as in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    /**
     * Mark the attempt as completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'started_at' => now()->subMinutes(10),
            'completed_at' => now(),
        ]);
    }
}
