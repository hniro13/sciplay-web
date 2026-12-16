<?php

namespace Tests\Feature;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\ExperimentReport;
use App\Models\StudentPermission;
use App\Models\User;
use Database\Seeders\SciPlayModul1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Modul1AttemptAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_experiment_creates_attempt_and_advances_status_to_in_progress(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $this->assertDatabaseMissing('experiment_attempts', [
            'user_id' => $student->id,
            'experiment_id' => $experiment->id,
        ]);

        $response = $this->actingAs($student)->get('/eksperimen/E1.1');

        $response->assertOk();
        $response->assertViewHas('attemptStatus', 'in_progress');
        $response->assertViewHas('canUnlockReport', false);

        $attempt = ExperimentAttempt::query()
            ->where('user_id', $student->id)
            ->where('experiment_id', $experiment->id)
            ->firstOrFail();

        $this->assertSame('in_progress', $attempt->status);
        $this->assertNotNull($attempt->started_at);
    }

    public function test_student_can_save_observation_data_and_checkpoint_logs_via_json(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $observationResponse = $this->actingAs($student)
            ->postJson('/eksperimen/E1.1/pemerhatian', [
                'observation_data' => [
                    'rows' => [
                        ['circuit' => 'Litar Bersiri', 'cells' => 2, 'bulbs' => 2, 'brightness' => 'Malap'],
                        ['circuit' => 'Litar Selari', 'cells' => 2, 'bulbs' => 2, 'brightness' => 'Cerah'],
                    ],
                ],
            ]);

        $observationResponse->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('can_unlock_report', false);

        foreach (['E1.1-CP1', 'E1.1-CP2', 'E1.1-CP3'] as $index => $checkpointCode) {
            $this->actingAs($student)
                ->postJson('/eksperimen/E1.1/titik-semak', [
                    'checkpoint_code' => $checkpointCode,
                    'step' => $index + 1,
                    'answer' => 'Jawapan betul',
                    'is_correct' => true,
                    'hints_used' => 0,
                ])
                ->assertOk()
                ->assertJsonPath('can_unlock_report', false);
        }

        $finalCheckpointResponse = $this->actingAs($student)
            ->postJson('/eksperimen/E1.1/titik-semak', [
                'checkpoint_code' => 'E1.1-CP4',
                'step' => 4,
                'answer' => 'Mentol dalam litar selari lebih cerah.',
                'is_correct' => true,
                'hints_used' => 1,
            ]);

        $finalCheckpointResponse->assertOk()
            ->assertJsonPath('completed_steps', 4)
            ->assertJsonPath('total_steps', 4)
            ->assertJsonPath('total_hints_used', 1)
            ->assertJsonPath('can_unlock_report', true);

        $attempt = ExperimentAttempt::query()
            ->where('user_id', $student->id)
            ->where('experiment_id', $experiment->id)
            ->firstOrFail();

        $this->assertTrue($attempt->canUnlockReport($experiment));
        $this->assertCount(2, $attempt->observation_data_json['rows']);
    }

    public function test_complete_simulation_endpoint_unlocks_report_tab(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $response = $this->actingAs($student)
            ->postJson('/eksperimen/E1.2/selesai-simulasi', [
                'observation_data' => [
                    'rows' => [
                        ['cells' => 1, 'brightness' => 'Malap'],
                        ['cells' => 3, 'brightness' => 'Paling cerah'],
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('can_unlock_report', true)
            ->assertJsonPath('status', 'in_progress');

        $this->actingAs($student)
            ->get('/eksperimen/E1.2?tab=laporan')
            ->assertOk()
            ->assertViewHas('canUnlockReport', true)
            ->assertViewHas('activeTab', 'laporan');
    }

    public function test_student_cannot_submit_report_before_simulation_is_completed(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $response = $this->actingAs($student)
            ->post('/eksperimen/E1.1/laporan', [
                'hypothesis' => 'Mentol dalam litar selari lebih cerah daripada litar bersiri.',
                'var_manipulated' => 'Jenis susunan litar',
                'var_responding' => 'Kecerahan mentol',
                'var_fixed' => 'Bilangan sel kering dan mentol',
                'conclusion' => 'Mentol dalam litar selari menyala lebih cerah berbanding litar bersiri.',
            ]);

        $response->assertRedirect(route('modul1.experiments.show', ['code' => 'E1.1', 'tab' => 'simulasi']));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('experiment_reports', 0);
    }

    public function test_student_can_submit_full_report_with_suggested_tp_and_complete_attempt(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $this->actingAs($student)->postJson('/eksperimen/E1.1/pemerhatian', [
            'observation_data' => [
                'rows' => [
                    ['circuit' => 'Litar Bersiri', 'brightness' => 'Malap'],
                    ['circuit' => 'Litar Selari', 'brightness' => 'Cerah'],
                ],
            ],
        ]);

        foreach (['E1.1-CP1', 'E1.1-CP2', 'E1.1-CP3', 'E1.1-CP4'] as $index => $code) {
            $this->actingAs($student)->postJson('/eksperimen/E1.1/titik-semak', [
                'checkpoint_code' => $code,
                'step' => $index + 1,
                'answer' => 'Betul',
                'is_correct' => true,
                'hints_used' => 0,
            ]);
        }

        $response = $this->actingAs($student)->post('/eksperimen/E1.1/laporan', [
            'hypothesis' => 'Mentol dalam litar selari menyala lebih cerah berbanding mentol dalam litar bersiri.',
            'var_manipulated' => 'Jenis susunan litar elektrik',
            'var_responding' => 'Kecerahan nyalaan mentol',
            'var_fixed' => 'Bilangan sel kering dan bilangan mentol',
            'conclusion' => 'Mentol dalam litar selari lebih cerah kerana mempunyai lebih daripada satu laluan arus.',
        ]);

        $response->assertRedirect(route('modul1.experiments.show', ['code' => 'E1.1', 'tab' => 'laporan']));
        $response->assertSessionHas('status');

        $attempt = ExperimentAttempt::query()
            ->where('user_id', $student->id)
            ->where('experiment_id', $experiment->id)
            ->with('report')
            ->firstOrFail();

        $this->assertSame('completed', $attempt->status);
        $this->assertNotNull($attempt->completed_at);
        $this->assertNotNull($attempt->report);
        $this->assertSame(6, $attempt->report->suggested_tp);
    }

    public function test_heavy_hint_usage_reduces_suggested_tp(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan2')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.2')->firstOrFail();

        foreach (['E1.2-CP1', 'E1.2-CP2', 'E1.2-CP3', 'E1.2-CP4'] as $index => $code) {
            $this->actingAs($student)->postJson('/eksperimen/E1.2/titik-semak', [
                'checkpoint_code' => $code,
                'step' => $index + 1,
                'answer' => 'Cuba semula',
                'is_correct' => $index === 0,
                'hints_used' => 3,
                'completed' => true,
            ]);
        }

        $this->actingAs($student)->post('/eksperimen/E1.2/laporan', [
            'hypothesis' => 'Sel kering tambah mentol cerah.',
            'var_manipulated' => 'Bilangan sel kering',
            'var_responding' => 'Kecerahan mentol',
            'var_fixed' => 'Bilangan mentol',
            'conclusion' => 'Semakin banyak sel kering semakin cerah mentol.',
        ])->assertRedirect();

        $report = ExperimentReport::query()
            ->whereHas('attempt', fn ($query) => $query->where('user_id', $student->id)->where('experiment_id', $experiment->id))
            ->firstOrFail();

        $this->assertGreaterThanOrEqual(1, $report->suggested_tp);
        $this->assertLessThanOrEqual(3, $report->suggested_tp);
    }

    public function test_student_can_submit_short_report_for_e1_6(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.6')->firstOrFail();

        $this->actingAs($student)->postJson('/eksperimen/E1.6/selesai-simulasi')->assertOk();

        $response = $this->actingAs($student)->post('/eksperimen/E1.6/laporan', [
            'conclusion' => 'Dalam litar selari, membuka satu suis cabang hanya memadamkan mentol pada cabang tersebut.',
            'answers_json' => [
                'switch_table' => [
                    ['condition' => 'Litar Bersiri - S1 dibuka', 'bulb_1' => 'Padam', 'bulb_2' => 'Padam'],
                    ['condition' => 'Litar Selari - S1 dibuka', 'bulb_1' => 'Padam', 'bulb_2' => 'Menyala'],
                ],
                'kbat_answers' => [
                    'kbat_1' => 'Kerana cabang lain masih mempunyai laluan arus elektrik yang lengkap.',
                    'kbat_2' => 'Supaya peralatan elektrik boleh dikawal berasingan dan mengelakkan bahaya litar pintas.',
                ],
            ],
        ]);

        $response->assertRedirect(route('modul1.experiments.show', ['code' => 'E1.6', 'tab' => 'laporan']));
        $response->assertSessionHas('status');

        $attempt = ExperimentAttempt::query()
            ->where('user_id', $student->id)
            ->where('experiment_id', $experiment->id)
            ->with('report')
            ->firstOrFail();

        $this->assertSame('completed', $attempt->status);
        $this->assertNotNull($attempt->report);
        $this->assertGreaterThanOrEqual(4, $attempt->report->suggested_tp);
        $this->assertCount(2, $attempt->report->answers_json['switch_table']);
    }

    public function test_students_cannot_modify_another_students_attempt_or_report(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student1 = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $student2 = User::query()->where('username', 'kumpulan2')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $this->actingAs($student1)->postJson('/eksperimen/E1.1/selesai-simulasi', [
            'observation_data' => ['note' => 'Milik Kumpulan 1'],
        ])->assertOk();

        $this->actingAs($student2)->postJson('/eksperimen/E1.1/pemerhatian', [
            'observation_data' => ['note' => 'Milik Kumpulan 2'],
        ])->assertOk();

        $attempt1 = ExperimentAttempt::query()
            ->where('user_id', $student1->id)
            ->where('experiment_id', $experiment->id)
            ->firstOrFail();

        $attempt2 = ExperimentAttempt::query()
            ->where('user_id', $student2->id)
            ->where('experiment_id', $experiment->id)
            ->firstOrFail();

        $this->assertNotSame($attempt1->id, $attempt2->id);
        $this->assertSame('Milik Kumpulan 1', $attempt1->observation_data_json['note']);
        $this->assertSame('Milik Kumpulan 2', $attempt2->observation_data_json['note']);
    }

    public function test_export_report_respects_can_export_pdf_permission(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $attempt = ExperimentAttempt::factory()->for($student)->for($experiment)->completed()->create();
        ExperimentReport::factory()->for($attempt, 'attempt')->create([
            'suggested_tp' => 5,
            'conclusion' => 'Mentol dalam litar selari menyala lebih cerah.',
        ]);

        $this->actingAs($student)
            ->get('/eksperimen/E1.1/laporan/cetak')
            ->assertOk()
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('TP 5');

        StudentPermission::query()
            ->where('user_id', $student->id)
            ->update(['can_export_pdf' => false]);

        $this->actingAs($student->fresh())
            ->get('/eksperimen/E1.1/laporan/cetak')
            ->assertForbidden();
    }
}
