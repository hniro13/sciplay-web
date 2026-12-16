<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmTpRequest;
use App\Http\Requests\UpdateStudentPermissionRequest;
use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\ExperimentReport;
use App\Models\StudentPermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    /**
     * Display the teacher dashboard with class/search filtering,
     * per-group E1.1–E1.6 status summaries, and permission controls.
     */
    public function index(Request $request): View|JsonResponse
    {
        $selectedClass = trim($request->string('class_name')->toString());
        $search = trim($request->string('search')->toString());

        $availableClasses = User::query()
            ->where('role', 'student')
            ->whereNotNull('class_name')
            ->distinct()
            ->orderBy('class_name')
            ->pluck('class_name');

        $experiments = Experiment::query()
            ->orderBy('code')
            ->get();

        $students = User::query()
            ->where('role', 'student')
            ->when($selectedClass !== '', function (Builder $query) use ($selectedClass): void {
                $query->where('class_name', $selectedClass);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery
                        ->where('name', 'like', $pattern)
                        ->orWhere('group_name', 'like', $pattern)
                        ->orWhere('username', 'like', $pattern)
                        ->orWhere('class_name', 'like', $pattern);
                });
            })
            ->with([
                'permission',
                'experimentAttempts.experiment',
                'experimentAttempts.report',
            ])
            ->orderBy('class_name')
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        $studentSummaries = [];
        $totalCompleted = 0;
        $totalInProgress = 0;
        $totalNotStarted = 0;

        foreach ($students as $student) {
            $attemptsByExperiment = $student->experimentAttempts->keyBy('experiment_id');

            $summary = [
                'not_started' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'total_hints_used' => 0,
            ];

            foreach ($experiments as $experiment) {
                /** @var ?ExperimentAttempt $attempt */
                $attempt = $attemptsByExperiment->get($experiment->id);
                $status = $attempt?->status ?? 'not_started';

                if (array_key_exists($status, $summary)) {
                    $summary[$status]++;
                }

                if ($attempt !== null) {
                    $summary['total_hints_used'] += $attempt->totalHintsUsed();
                }
            }

            $totalCompleted += $summary['completed'];
            $totalInProgress += $summary['in_progress'];
            $totalNotStarted += $summary['not_started'];

            $studentSummaries[$student->id] = $summary;
        }

        $stats = [
            'total_students' => $students->count(),
            'active_students' => $students->where('is_active', true)->count(),
            'total_experiments' => $experiments->count(),
            'completed_attempts' => $totalCompleted,
            'in_progress_attempts' => $totalInProgress,
            'not_started_attempts' => $totalNotStarted,
        ];

        $filters = [
            'class_name' => $selectedClass,
            'search' => $search,
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'filters' => $filters,
                'available_classes' => $availableClasses,
                'stats' => $stats,
                'experiments' => $experiments,
                'students' => $students,
                'student_summaries' => $studentSummaries,
            ]);
        }

        return view('guru.dashboard', [
            'students' => $students,
            'experiments' => $experiments,
            'studentSummaries' => $studentSummaries,
            'availableClasses' => $availableClasses,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    /**
     * Display detailed simulation observations, checkpoint logs, hint usage,
     * and submitted report for a student's experiment attempt.
     */
    public function showAttempt(Request $request, ExperimentAttempt $attempt): View|JsonResponse
    {
        $attempt->load(['user.permission', 'experiment', 'report']);

        if ($attempt->user === null || ! $attempt->user->isStudent() || $attempt->experiment === null) {
            abort(404);
        }

        $experiment = $attempt->experiment;
        $logs = is_array($attempt->checkpoint_logs_json) ? $attempt->checkpoint_logs_json : [];
        $loggedCheckpoints = is_array($logs['checkpoints'] ?? null) ? $logs['checkpoints'] : [];

        $checkpointDetails = [];
        $matchedCodes = [];

        foreach ($experiment->steps() as $index => $step) {
            $checkpoint = is_array($step['checkpoint'] ?? null) ? $step['checkpoint'] : [];
            $code = (string) ($checkpoint['code'] ?? ('STEP-'.($index + 1)));
            $logged = is_array($loggedCheckpoints[$code] ?? null) ? $loggedCheckpoints[$code] : null;
            $matchedCodes[] = $code;

            $checkpointDetails[] = [
                'step' => (int) ($step['step'] ?? ($index + 1)),
                'title' => (string) ($step['title'] ?? ''),
                'checkpoint_code' => $code,
                'prompt' => (string) ($checkpoint['prompt'] ?? ''),
                'expected' => (string) ($checkpoint['expected'] ?? ''),
                'answer' => $logged['answer'] ?? null,
                'is_correct' => $logged !== null ? (bool) ($logged['is_correct'] ?? false) : null,
                'hints_used' => $logged !== null ? max(0, (int) ($logged['hints_used'] ?? 0)) : 0,
                'completed' => $logged !== null && (bool) ($logged['completed'] ?? false),
                'attempts' => $logged !== null ? max(0, (int) ($logged['attempts'] ?? 0)) : 0,
                'updated_at' => $logged['updated_at'] ?? null,
            ];
        }

        foreach ($loggedCheckpoints as $code => $logged) {
            if (! in_array((string) $code, $matchedCodes, true) && is_array($logged)) {
                $checkpointDetails[] = [
                    'step' => (int) ($logged['step'] ?? 0),
                    'title' => 'Titik Semak Tambahan',
                    'checkpoint_code' => (string) $code,
                    'prompt' => '',
                    'expected' => '',
                    'answer' => $logged['answer'] ?? null,
                    'is_correct' => (bool) ($logged['is_correct'] ?? false),
                    'hints_used' => max(0, (int) ($logged['hints_used'] ?? 0)),
                    'completed' => (bool) ($logged['completed'] ?? false),
                    'attempts' => max(0, (int) ($logged['attempts'] ?? 0)),
                    'updated_at' => $logged['updated_at'] ?? null,
                ];
            }
        }

        $attemptSummary = [
            'total_steps' => count($experiment->checkpointCodes()),
            'completed_checkpoints' => $attempt->completedCheckpointsCount(),
            'correct_checkpoints' => $attempt->correctCheckpointsCount(),
            'total_hints_used' => $attempt->totalHintsUsed(),
            'can_unlock_report' => $attempt->canUnlockReport($experiment),
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'attempt' => $attempt,
                'student' => $attempt->user,
                'experiment' => $experiment,
                'report' => $attempt->report,
                'observation_data' => $attempt->observation_data_json,
                'checkpoint_details' => $checkpointDetails,
                'summary' => $attemptSummary,
            ]);
        }

        return view('guru.attempt-show', [
            'attempt' => $attempt,
            'student' => $attempt->user,
            'experiment' => $experiment,
            'report' => $attempt->report,
            'checkpointDetails' => $checkpointDetails,
            'attemptSummary' => $attemptSummary,
        ]);
    }

    /**
     * Confirm or adjust confirmed_tp (1 to 6) on a student's experiment report.
     */
    public function confirmTp(ConfirmTpRequest $request, ExperimentReport $report): RedirectResponse|JsonResponse
    {
        $report->load(['attempt.user', 'attempt.experiment']);

        $attempt = $report->attempt;
        $student = $attempt?->user;

        if ($attempt === null || $student === null || ! $student->isStudent()) {
            abort(404);
        }

        $confirmedTp = (int) $request->validated('confirmed_tp');

        $report->update([
            'confirmed_tp' => $confirmedTp,
        ]);

        $experimentCode = $attempt->experiment?->code ?? 'Eksperimen';
        $message = "Tahap Penguasaan (TP {$confirmedTp}) untuk {$student->name} ({$experimentCode}) berjaya disahkan.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'report_id' => $report->id,
                'attempt_id' => $attempt->id,
                'suggested_tp' => $report->suggested_tp,
                'confirmed_tp' => $report->confirmed_tp,
            ]);
        }

        return redirect()
            ->route('guru.attempts.show', $attempt)
            ->with('status', $message);
    }

    /**
     * Update a student group's module permissions and account active status.
     */
    public function updatePermissions(UpdateStudentPermissionRequest $request, User $student): RedirectResponse|JsonResponse
    {
        if (! $student->isStudent()) {
            abort(404);
        }

        $validated = $request->validated();

        /** @var StudentPermission $permission */
        $permission = DB::transaction(function () use ($student, $validated): StudentPermission {
            $existing = $student->permission;

            $savedPermission = StudentPermission::query()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'ai_access' => array_key_exists('ai_access', $validated)
                        ? (bool) $validated['ai_access']
                        : ($existing ? $existing->ai_access : true),
                    'modul1_enabled' => array_key_exists('modul1_enabled', $validated)
                        ? (bool) $validated['modul1_enabled']
                        : ($existing ? $existing->modul1_enabled : true),
                    'can_export_pdf' => array_key_exists('can_export_pdf', $validated)
                        ? (bool) $validated['can_export_pdf']
                        : ($existing ? $existing->can_export_pdf : true),
                ],
            );

            if (array_key_exists('is_active', $validated)) {
                $student->update([
                    'is_active' => (bool) $validated['is_active'],
                ]);
            }

            return $savedPermission;
        });

        $student->refresh()->load('permission');
        $message = "Kebenaran dan status akaun untuk {$student->name} berjaya dikemaskini.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'is_active' => $student->is_active,
                ],
                'permission' => $permission,
            ]);
        }

        return redirect()
            ->route('guru.dashboard')
            ->with('status', $message);
    }
}
