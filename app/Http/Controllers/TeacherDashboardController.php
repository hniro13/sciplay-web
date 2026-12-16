<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStudentPermissionRequest;
use App\Models\Experiment;
use App\Models\StudentPermission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    /**
     * Display the teacher dashboard with student groups, attempt statuses, and permission controls.
     */
    public function index(): View
    {
        $experiments = Experiment::query()
            ->orderBy('code')
            ->get();

        $students = User::query()
            ->where('role', 'student')
            ->with(['permission', 'experimentAttempts.report'])
            ->orderBy('class_name')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        $completedAttemptsCount = $students->sum(function (User $student): int {
            return $student->experimentAttempts
                ->where('status', 'completed')
                ->count();
        });

        return view('guru.dashboard', [
            'students' => $students,
            'experiments' => $experiments,
            'stats' => [
                'total_students' => $students->count(),
                'active_students' => $students->where('is_active', true)->count(),
                'total_experiments' => $experiments->count(),
                'completed_attempts' => $completedAttemptsCount,
            ],
        ]);
    }

    /**
     * Update a student group's module permissions and account active status.
     */
    public function updatePermission(UpdateStudentPermissionRequest $request, User $student): RedirectResponse
    {
        if (! $student->isStudent()) {
            abort(404);
        }

        $validated = $request->validated();

        StudentPermission::query()->updateOrCreate(
            ['user_id' => $student->id],
            [
                'ai_access' => (bool) ($validated['ai_access'] ?? false),
                'modul1_enabled' => (bool) ($validated['modul1_enabled'] ?? false),
                'can_export_pdf' => (bool) ($validated['can_export_pdf'] ?? false),
            ],
        );

        if (array_key_exists('is_active', $validated)) {
            $student->update([
                'is_active' => (bool) $validated['is_active'],
            ]);
        }

        return redirect()
            ->route('guru.dashboard')
            ->with('status', "Kebenaran untuk {$student->name} berjaya dikemaskini.");
    }
}
