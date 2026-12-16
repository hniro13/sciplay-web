<?php

namespace Tests\Feature;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\StudentPermission;
use App\Models\User;
use Database\Seeders\SciPlayModul1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Modul1AccessAndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_user_is_logged_out_and_redirected_with_error(): void
    {
        $student = User::factory()->student()->inactive()->create();

        $response = $this->actingAs($student)->get('/modul-1');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_inactive_user_cannot_complete_login(): void
    {
        $student = User::factory()->student()->inactive()->create();

        $response = $this->post('/login', [
            'email' => $student->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_student_accessing_teacher_dashboard_is_redirected_to_modul1(): void
    {
        $student = User::factory()->student()->create();
        StudentPermission::factory()->for($student)->create();

        $response = $this->actingAs($student)->get('/guru/dashboard');

        $response->assertRedirect(route('modul1.index'));
    }

    public function test_teacher_accessing_student_pages_is_redirected_to_teacher_dashboard(): void
    {
        $teacher = User::factory()->teacher()->create();
        $experiment = Experiment::factory()->create(['code' => 'E1.1']);

        $this->actingAs($teacher)
            ->get('/modul-1')
            ->assertRedirect(route('guru.dashboard'));

        $this->actingAs($teacher)
            ->get('/eksperimen/'.$experiment->code)
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_student_with_modul1_disabled_is_blocked_on_modul1_and_experiment_pages(): void
    {
        $student = User::factory()->student()->create();
        StudentPermission::factory()->for($student)->modul1Disabled()->create();
        $experiment = Experiment::factory()->create(['code' => 'E1.1']);

        $this->actingAs($student)
            ->get('/modul-1')
            ->assertForbidden()
            ->assertSee('Modul 1 Belum Diaktifkan');

        $this->actingAs($student)
            ->get('/eksperimen/'.$experiment->code)
            ->assertForbidden();
    }

    public function test_dashboard_redirects_based_on_user_role(): void
    {
        $student = User::factory()->student()->create();
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertRedirect(route('modul1.index'));

        $this->actingAs($teacher)
            ->get('/dashboard')
            ->assertRedirect(route('guru.dashboard'));
    }

    public function test_student_sees_all_six_modul1_experiments_and_attempt_statuses(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();
        $exp1 = Experiment::query()->where('code', 'E1.1')->firstOrFail();
        $exp2 = Experiment::query()->where('code', 'E1.2')->firstOrFail();

        ExperimentAttempt::factory()->for($student)->for($exp1)->completed()->create();
        ExperimentAttempt::factory()->for($student)->for($exp2)->inProgress()->create();

        $response = $this->actingAs($student)->get('/modul-1');

        $response->assertOk();
        $response->assertSee('E1.1');
        $response->assertSee('E1.6');
        $response->assertSee('Selesai');
        $response->assertSee('Sedang Dijalankan');
        $response->assertSee('Belum Dimulakan');
    }

    public function test_experiment_report_tab_is_locked_until_simulation_is_completed(): void
    {
        $student = User::factory()->student()->create();
        StudentPermission::factory()->for($student)->create();
        $experiment = Experiment::factory()->create(['code' => 'E1.1']);

        $attempt = ExperimentAttempt::factory()
            ->for($student)
            ->for($experiment)
            ->inProgress()
            ->create();

        $lockedResponse = $this->actingAs($student)->get('/eksperimen/E1.1?tab=laporan');

        $lockedResponse->assertOk();
        $lockedResponse->assertViewHas('isReportUnlocked', false);
        $lockedResponse->assertViewHas('activeTab', 'simulasi');
        $lockedResponse->assertSee('Terkunci');

        $attempt->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $unlockedResponse = $this->actingAs($student)->get('/eksperimen/E1.1?tab=laporan');

        $unlockedResponse->assertOk();
        $unlockedResponse->assertViewHas('isReportUnlocked', true);
        $unlockedResponse->assertViewHas('activeTab', 'laporan');
        $unlockedResponse->assertSee('Ruangan Laporan Eksperimen E1.1');
    }

    public function test_teacher_dashboard_displays_student_groups_and_updates_permissions(): void
    {
        $this->seed(SciPlayModul1Seeder::class);

        $teacher = User::query()->where('username', 'guru_sains')->firstOrFail();
        $student = User::query()->where('username', 'kumpulan1')->firstOrFail();

        $this->actingAs($teacher)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertSee('5 Bestari - Kumpulan 1')
            ->assertSee('5 Bestari - Kumpulan 2')
            ->assertSee('E1.1')
            ->assertSee('E1.6');

        $this->actingAs($teacher)
            ->patch(route('guru.permissions.update', $student), [
                'is_active' => '1',
                'modul1_enabled' => '0',
                'ai_access' => '1',
                'can_export_pdf' => '0',
            ])
            ->assertRedirect(route('guru.dashboard'));

        $permission = StudentPermission::query()->where('user_id', $student->id)->firstOrFail();
        $this->assertFalse($permission->modul1_enabled);
        $this->assertTrue($permission->ai_access);
        $this->assertFalse($permission->can_export_pdf);
    }
}
