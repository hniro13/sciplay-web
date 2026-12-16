<?php

namespace Tests\Feature;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\User;
use Database\Seeders\SciPlayModul1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulationAndCheckpointFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_evaluate_simulation_configuration_and_receive_observation_row(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $response = $this->actingAs($student)->postJson('/eksperimen/E1.6/simulasi/nilai', [
            'circuit_type' => 'parallel',
            'dry_cells' => 2,
            'bulbs' => 2,
            'main_switch_closed' => true,
            'branch_switches' => [false, true],
            'short_circuit' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('experiment_code', 'E1.6')
            ->assertJsonPath('simulation.circuit_status', 'closed')
            ->assertJsonPath('simulation.bulbs.0.is_lit', false)
            ->assertJsonPath('simulation.bulbs.1.is_lit', true)
            ->assertJsonPath('simulation.observation_row.bulb_1', 'Padam');
    }

    public function test_three_tier_hints_are_served_from_steps_json_and_logged_to_attempt(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $hint1 = $this->actingAs($student)->postJson('/eksperimen/E1.1/petunjuk', [
            'checkpoint_code' => 'E1.1-CP1',
            'level' => 1,
        ]);

        $hint1->assertOk()
            ->assertJsonPath('level', 1)
            ->assertJsonPath('tier_label', 'Tahap 1: Pembayang Umum')
            ->assertJsonPath('hints_used', 1)
            ->assertJsonPath('total_hints_used', 1);

        $hint3 = $this->actingAs($student)->postJson('/eksperimen/E1.1/petunjuk', [
            'checkpoint_code' => 'E1.1-CP1',
            'level' => 3,
        ]);

        $hint3->assertOk()
            ->assertJsonPath('level', 3)
            ->assertJsonPath('tier_label', 'Tahap 3: Panduan Langkah Jelas')
            ->assertJsonPath('hints_used', 3)
            ->assertJsonPath('total_hints_used', 3);

        $attempt = ExperimentAttempt::query()
            ->where('user_id', $student->id)
            ->where('experiment_id', $experiment->id)
            ->firstOrFail();

        $this->assertSame(3, $attempt->totalHintsUsed());
    }

    public function test_auto_evaluated_checkpoints_guide_student_and_unlock_report_automatically(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $wrongAttempt = $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
            'checkpoint_code' => 'E1.1-CP1',
            'step' => 1,
            'answer' => 'Tidak pasti',
            'simulation_state' => [
                'circuit_type' => 'parallel',
                'dry_cells' => 2,
                'bulbs' => 2,
                'main_switch_closed' => false,
            ],
        ]);

        $wrongAttempt->assertOk()
            ->assertJsonPath('is_correct', false)
            ->assertJsonPath('completed', false)
            ->assertJsonPath('recommended_hint_level', 1)
            ->assertJsonPath('can_unlock_report', false);

        $this->assertStringContainsString('Cuba lagi, hampir tepat!', (string) $wrongAttempt->json('message'));

        $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
            'checkpoint_code' => 'E1.1-CP1',
            'step' => 1,
            'answer' => 'Kedua-dua mentol menyala malap dalam litar bersiri.',
            'simulation_state' => [
                'circuit_type' => 'series',
                'dry_cells' => 2,
                'bulbs' => 2,
                'main_switch_closed' => true,
            ],
        ])->assertOk()->assertJsonPath('is_correct', true)->assertJsonPath('completed', true);

        $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
            'checkpoint_code' => 'E1.1-CP2',
            'step' => 2,
            'answer' => 'Mentol menyala lebih cerah dalam litar selari.',
            'simulation_state' => [
                'circuit_type' => 'parallel',
                'dry_cells' => 2,
                'bulbs' => 2,
                'main_switch_closed' => true,
            ],
        ])->assertOk()->assertJsonPath('is_correct', true);

        $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
            'checkpoint_code' => 'E1.1-CP3',
            'step' => 3,
            'answer' => 'Litar selari menghasilkan mentol lebih cerah.',
        ])->assertOk()->assertJsonPath('is_correct', true)->assertJsonPath('can_unlock_report', false);

        $finalStep = $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
            'checkpoint_code' => 'E1.1-CP4',
            'step' => 4,
            'answer' => 'Kerana litar selari mempunyai lebih daripada satu laluan arus elektrik.',
        ]);

        $finalStep->assertOk()
            ->assertJsonPath('is_correct', true)
            ->assertJsonPath('completed_steps', 4)
            ->assertJsonPath('total_steps', 4)
            ->assertJsonPath('can_unlock_report', true);
    }
}
