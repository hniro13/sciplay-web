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

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_filter_students_by_class_and_search_and_see_status_summaries(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $teacher = User::query()->where('username', 'guru_sains')->firstOrFail();
        $student1 = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $otherClassStudent = User::factory()->student('5 Cekal', 'Kumpulan A')->create([
            'name' => '5 Cekal - Kumpulan A',
            'username' => 'cekal_a',
        ]);
        StudentPermission::factory()->for($otherClassStudent)->create();

        $exp1 = Experiment::query()->where('code', 'E1.1')->firstOrFail();
        $exp2 = Experiment::query()->where('code', 'E1.2')->firstOrFail();

        ExperimentAttempt::factory()->for($student1)->for($exp1)->completed()->create([
            'checkpoint_logs_json' => [
                'checkpoints' => [
                    'E1.1-CP1' => ['is_correct' => true, 'hints_used' => 2, 'completed' => true],
                ],
                'simulation_completed' => true,
            ],
        ]);
        ExperimentAttempt::factory()->for($student1)->for($exp2)->inProgress()->create();

        $filteredByClass = $this->actingAs($teacher)->get('/guru/dashboard?class_name=5+Bestari');

        $filteredByClass->assertOk()
            ->assertSee('5 Bestari - Kumpulan 1')
            ->assertSee('5 Bestari - Kumpulan 2')
            ->assertDontSee('5 Cekal - Kumpulan A');

        $filteredBySearch = $this->actingAs($teacher)->getJson('/guru/dashboard?search=Kumpulan+1');

        $filteredBySearch->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath("student_summaries.{$student1->id}.completed", 1)
            ->assertJsonPath("student_summaries.{$student1->id}.in_progress", 1)
            ->assertJsonPath("student_summaries.{$student1->id}.not_started", 4)
            ->assertJsonPath("student_summaries.{$student1->id}.total_hints_used", 2);
    }

    public function test_teacher_can_view_attempt_details_with_checkpoints_hints_observations_and_report(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $teacher = User::query()->where('username', 'guru_sains')->firstOrFail();
        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $attempt = ExperimentAttempt::factory()->for($student)->for($experiment)->completed()->create([
            'observation_data_json' => [
                'rows' => [
                    ['circuit' => 'Litar Selari', 'brightness' => 'Cerah'],
                ],
            ],
            'checkpoint_logs_json' => [
                'checkpoints' => [
                    'E1.1-CP1' => [
                        'checkpoint_code' => 'E1.1-CP1',
                        'step' => 1,
                        'answer' => 'Mentol menyala malap.',
                        'is_correct' => true,
                        'hints_used' => 1,
                        'completed' => true,
                        'attempts' => 1,
                    ],
                ],
                'simulation_completed' => true,
            ],
        ]);

        ExperimentReport::factory()->for($attempt, 'attempt')->create([
            'hypothesis' => 'Mentol dalam litar selari lebih cerah.',
            'suggested_tp' => 5,
            'confirmed_tp' => null,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.attempts.show', $attempt))
            ->assertOk()
            ->assertSee('E1.1-CP1')
            ->assertSee('Mentol menyala malap.')
            ->assertSee('Litar Selari')
            ->assertSee('Mentol dalam litar selari lebih cerah.')
            ->assertSee('TP 5');

        $this->actingAs($teacher)
            ->getJson(route('guru.attempts.show', $attempt))
            ->assertOk()
            ->assertJsonPath('summary.total_hints_used', 1)
            ->assertJsonPath('summary.correct_checkpoints', 1)
            ->assertJsonPath('report.suggested_tp', 5);
    }

    public function test_teacher_can_confirm_or_adjust_tp_within_range_1_to_6(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $teacher = User::query()->where('username', 'guru_sains')->firstOrFail();
        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $attempt = ExperimentAttempt::factory()->for($student)->for($experiment)->completed()->create();
        $report = ExperimentReport::factory()->for($attempt, 'attempt')->create([
            'suggested_tp' => 4,
            'confirmed_tp' => null,
        ]);

        $this->actingAs($teacher)
            ->patch(route('guru.reports.confirm-tp', $report), ['confirmed_tp' => 6])
            ->assertRedirect(route('guru.attempts.show', $attempt))
            ->assertSessionHas('status');

        $this->assertSame(6, $report->fresh()->confirmed_tp);

        $this->actingAs($teacher)
            ->patchJson(route('guru.reports.confirm-tp', $report), ['confirmed_tp' => 5])
            ->assertOk()
            ->assertJsonPath('confirmed_tp', 5);

        $this->actingAs($teacher)
            ->patchJson(route('guru.reports.confirm-tp', $report), ['confirmed_tp' => 7])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('confirmed_tp');
    }

    public function test_teacher_can_update_student_permissions_and_active_status_via_html_and_json(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $teacher = User::query()->where('username', 'guru_sains')->firstOrFail();
        $student = User::query()->where('username', 'kumpulan2')->firstOrFail();

        $this->actingAs($teacher)
            ->patchJson(route('guru.permissions.update', $student), [
                'is_active' => false,
                'ai_access' => false,
            ])
            ->assertOk()
            ->assertJsonPath('student.is_active', false)
            ->assertJsonPath('permission.ai_access', false)
            ->assertJsonPath('permission.modul1_enabled', true)
            ->assertJsonPath('permission.can_export_pdf', true);

        $student->refresh()->load('permission');
        $this->assertFalse($student->is_active);
        $this->assertFalse($student->permission->ai_access);
        $this->assertTrue($student->permission->modul1_enabled);
        $this->assertTrue($student->permission->can_export_pdf);
    }

    public function test_student_cannot_access_teacher_attempt_tp_or_permission_endpoints(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $otherStudent = User::query()->where('username', 'kumpulan2')->firstOrFail();
        $experiment = Experiment::query()->where('code', 'E1.1')->firstOrFail();

        $attempt = ExperimentAttempt::factory()->for($otherStudent)->for($experiment)->completed()->create();
        $report = ExperimentReport::factory()->for($attempt, 'attempt')->create(['suggested_tp' => 4]);

        $this->actingAs($student)
            ->get(route('guru.attempts.show', $attempt))
            ->assertRedirect(route('modul1.index'));

        $this->actingAs($student)
            ->patch(route('guru.reports.confirm-tp', $report), ['confirmed_tp' => 6])
            ->assertRedirect(route('modul1.index'));

        $this->actingAs($student)
            ->patch(route('guru.permissions.update', $otherStudent), ['is_active' => '0'])
            ->assertRedirect(route('modul1.index'));

        $this->assertNull($report->fresh()->confirmed_tp);
        $this->assertTrue($otherStudent->fresh()->is_active);
    }
}
