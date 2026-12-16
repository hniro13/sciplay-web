<?php

namespace Database\Factories;

use App\Models\StudentPermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentPermission>
 */
class StudentPermissionFactory extends Factory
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
            'ai_access' => true,
            'modul1_enabled' => true,
            'can_export_pdf' => true,
        ];
    }

    /**
     * Indicate that Modul 1 access is disabled.
     */
    public function modul1Disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'modul1_enabled' => false,
        ]);
    }
}
