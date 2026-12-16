<?php

namespace App\Http\Controllers;

use App\Http\Requests\EvaluateSimulationRequest;
use App\Http\Requests\RequestHintRequest;
use App\Http\Requests\SaveCheckpointRequest;
use App\Http\Requests\SaveObservationRequest;
use App\Http\Requests\SubmitExperimentReportRequest;
use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use App\Models\ExperimentReport;
use App\Models\User;
use App\Services\CheckpointEvaluator;
use App\Services\CircuitSimulationEngine;
use App\Services\SuggestedTpCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class Modul1Controller extends Controller
{
    public function __construct(
        private readonly SuggestedTpCalculator $tpCalculator,
        private readonly CircuitSimulationEngine $circuitEngine,
        private readonly CheckpointEvaluator $checkpointEvaluator,
    ) {}

    /**
     * Display the Modul 1 experiment list (E1.1 to E1.6) with the student's attempt statuses.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $experiments = Experiment::query()
            ->orderBy('code')
            ->get();

        $attemptsByExperiment = ExperimentAttempt::query()
            ->whereBelongsTo($user)
            ->get()
            ->keyBy('experiment_id');

        $statusCounts = [
            'not_started' => 0,
            'in_progress' => 0,
            'completed' => 0,
        ];

        $experimentItems = $experiments->map(function (Experiment $experiment) use ($attemptsByExperiment, &$statusCounts): array {
            /** @var ?ExperimentAttempt $attempt */
            $attempt = $attemptsByExperiment->get($experiment->id);
            $status = $attempt?->status ?? 'not_started';

            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status]++;
            }

            return [
                'experiment' => $experiment,
                'attempt' => $attempt,
                'status' => $status,
            ];
        });

        return view('modul1.index', [
            'experimentItems' => $experimentItems,
            'statusCounts' => $statusCounts,
            'permission' => $user->permission,
        ]);
    }

    /**
     * Display a single Modul 1 experiment with 3 tabs (Nota, Simulasi, Laporan).
     * Creates or retrieves the student's attempt and advances 'not_started' to 'in_progress'.
     */
    public function show(Request $request, string $code): View
    {
        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);
        $attempt->load('report');

        $attemptStatus = $attempt->status;
        $canUnlockReport = $attempt->canUnlockReport($experiment);

        $requestedTab = $request->string('tab', 'nota')->lower()->toString();
        $allowedTabs = ['nota', 'simulasi', 'laporan'];

        if (! in_array($requestedTab, $allowedTabs, true)) {
            $activeTab = 'nota';
        } elseif ($requestedTab === 'laporan' && ! $canUnlockReport) {
            $activeTab = 'simulasi';
        } else {
            $activeTab = $requestedTab;
        }

        $permission = $user->permission;
        $canExportPdf = $permission ? $permission->can_export_pdf : true;
        $simulationPreset = $this->circuitEngine->presetForExperiment($experiment->code);
        $initialSimulation = $this->circuitEngine->evaluate($simulationPreset['default_config'], $experiment->code);

        return view('modul1.show', [
            'experiment' => $experiment,
            'attempt' => $attempt,
            'attemptStatus' => $attemptStatus,
            'canUnlockReport' => $canUnlockReport,
            'isReportUnlocked' => $canUnlockReport,
            'activeTab' => $activeTab,
            'steps' => $experiment->steps(),
            'permission' => $permission,
            'canExportPdf' => $canExportPdf,
            'simulationPreset' => $simulationPreset,
            'initialSimulation' => $initialSimulation,
        ]);
    }

    /**
     * Evaluate a circuit configuration deterministically via the PHP simulation engine.
     */
    public function evaluateSimulation(EvaluateSimulationRequest $request, string $code): JsonResponse
    {
        $experiment = $this->findExperimentByCode($code);
        $result = $this->circuitEngine->evaluate($request->validated(), $experiment->code);

        return response()->json([
            'experiment_code' => $experiment->code,
            'simulation' => $result,
        ]);
    }

    /**
     * Save simulation observation table data (AJAX/fetch JSON endpoint).
     */
    public function saveObservation(SaveObservationRequest $request, string $code): JsonResponse
    {
        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);

        $validated = $request->validated();
        $incomingData = $validated['observation_data'];
        $shouldMerge = (bool) ($validated['merge'] ?? false);

        if ($shouldMerge && is_array($attempt->observation_data_json)) {
            $observationData = array_replace_recursive($attempt->observation_data_json, $incomingData);
        } else {
            $observationData = $incomingData;
        }

        $attempt->update([
            'observation_data_json' => $observationData,
        ]);

        return response()->json([
            'message' => 'Data pemerhatian simulasi berjaya disimpan.',
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'observation_data' => $attempt->observation_data_json,
            'can_unlock_report' => $attempt->canUnlockReport($experiment),
        ]);
    }

    /**
     * Evaluate and/or save a simulation checkpoint answer and hint usage log (AJAX/fetch JSON endpoint).
     */
    public function saveCheckpoint(SaveCheckpointRequest $request, string $code): JsonResponse
    {
        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);

        $validated = $request->validated();
        $checkpointCode = $validated['checkpoint_code'];

        $logs = is_array($attempt->checkpoint_logs_json) ? $attempt->checkpoint_logs_json : [];
        $checkpoints = is_array($logs['checkpoints'] ?? null) ? $logs['checkpoints'] : [];
        $previous = is_array($checkpoints[$checkpointCode] ?? null) ? $checkpoints[$checkpointCode] : [];

        $previousAttempts = (int) ($previous['attempts'] ?? 0);
        $previousHints = (int) ($previous['hints_used'] ?? 0);
        $hintsUsed = max($previousHints, (int) ($validated['hints_used'] ?? $previousHints));

        $evaluation = null;

        if (array_key_exists('is_correct', $validated)) {
            $isCorrect = (bool) $validated['is_correct'];
            $feedback = $isCorrect
                ? 'Log titik semak berjaya disimpan.'
                : 'Jawapan titik semak direkodkan. Cuba semak semula atau gunakan petunjuk.';
            $recommendedHintLevel = $isCorrect ? null : min(3, max(1, $hintsUsed + 1));
            $recommendedHint = $recommendedHintLevel !== null
                ? $this->checkpointEvaluator->getHint($experiment, $checkpointCode, $recommendedHintLevel)['hint_text']
                : null;
        } else {
            $evaluation = $this->checkpointEvaluator->evaluate(
                $experiment,
                $checkpointCode,
                $validated['answer'] ?? null,
                $validated['simulation_state'] ?? null,
                $hintsUsed,
            );
            $isCorrect = $evaluation['is_correct'];
            $feedback = $evaluation['feedback'];
            $recommendedHintLevel = $evaluation['recommended_hint_level'];
            $recommendedHint = $evaluation['recommended_hint'];
        }

        $isCompleted = array_key_exists('completed', $validated)
            ? (bool) $validated['completed']
            : ($isCorrect || (bool) ($previous['completed'] ?? false));

        $checkpoints[$checkpointCode] = [
            'checkpoint_code' => $checkpointCode,
            'step' => $validated['step'] ?? ($previous['step'] ?? null),
            'answer' => $validated['answer'] ?? ($previous['answer'] ?? null),
            'is_correct' => $isCorrect,
            'hints_used' => $hintsUsed,
            'completed' => $isCompleted,
            'attempts' => $previousAttempts + 1,
            'updated_at' => now()->toIso8601String(),
        ];

        $totalHintsUsed = $this->sumHintsUsed($checkpoints);
        $logs['checkpoints'] = $checkpoints;
        $logs['total_hints_used'] = $totalHintsUsed;

        if ((bool) ($validated['simulation_completed'] ?? false)) {
            $logs['simulation_completed'] = true;
            $logs['simulation_completed_at'] = $logs['simulation_completed_at'] ?? now()->toIso8601String();
        }

        $attempt->checkpoint_logs_json = $logs;

        if ($attempt->canUnlockReport($experiment) && ($logs['simulation_completed'] ?? false) !== true) {
            $logs['simulation_completed'] = true;
            $logs['simulation_completed_at'] = now()->toIso8601String();
            $attempt->checkpoint_logs_json = $logs;
        }

        $attempt->save();

        $canUnlockReport = $attempt->canUnlockReport($experiment);

        return response()->json([
            'message' => $feedback,
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'checkpoint_code' => $checkpointCode,
            'is_correct' => $isCorrect,
            'completed' => $isCompleted,
            'recommended_hint_level' => $recommendedHintLevel,
            'recommended_hint' => $recommendedHint,
            'checkpoint_logs' => $attempt->checkpoint_logs_json,
            'completed_steps' => $attempt->completedCheckpointsCount(),
            'total_steps' => count($experiment->checkpointCodes()),
            'total_hints_used' => $attempt->totalHintsUsed(),
            'can_unlock_report' => $canUnlockReport,
        ]);
    }

    /**
     * Retrieve a 3-tier hint (level 1–3) for a checkpoint and record hint usage in checkpoint_logs_json.
     */
    public function requestHint(RequestHintRequest $request, string $code): JsonResponse
    {
        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);

        $validated = $request->validated();
        $checkpointCode = $validated['checkpoint_code'];
        $level = (int) $validated['level'];

        $hint = $this->checkpointEvaluator->getHint($experiment, $checkpointCode, $level);

        $logs = is_array($attempt->checkpoint_logs_json) ? $attempt->checkpoint_logs_json : [];
        $checkpoints = is_array($logs['checkpoints'] ?? null) ? $logs['checkpoints'] : [];
        $previous = is_array($checkpoints[$checkpointCode] ?? null) ? $checkpoints[$checkpointCode] : [];

        $updatedHintsUsed = max((int) ($previous['hints_used'] ?? 0), $level);

        $checkpoints[$checkpointCode] = [
            'checkpoint_code' => $checkpointCode,
            'step' => $previous['step'] ?? null,
            'answer' => $previous['answer'] ?? null,
            'is_correct' => (bool) ($previous['is_correct'] ?? false),
            'hints_used' => $updatedHintsUsed,
            'completed' => (bool) ($previous['completed'] ?? false),
            'attempts' => (int) ($previous['attempts'] ?? 0),
            'updated_at' => now()->toIso8601String(),
        ];

        $logs['checkpoints'] = $checkpoints;
        $logs['total_hints_used'] = $this->sumHintsUsed($checkpoints);

        $attempt->update([
            'checkpoint_logs_json' => $logs,
        ]);

        return response()->json([
            'checkpoint_code' => $hint['checkpoint_code'],
            'level' => $hint['level'],
            'tier_label' => $hint['tier_label'],
            'hint_text' => $hint['hint_text'],
            'hints_used' => $updatedHintsUsed,
            'total_hints_used' => $attempt->totalHintsUsed(),
        ]);
    }

    /**
     * Mark all simulation steps as completed so the Laporan tab is unlocked (AJAX/fetch JSON endpoint).
     */
    public function completeSimulation(Request $request, string $code): JsonResponse
    {
        $validated = $request->validate([
            'observation_data' => ['nullable', 'array'],
            'checkpoint_logs' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);

        $logs = is_array($attempt->checkpoint_logs_json) ? $attempt->checkpoint_logs_json : [];

        if (is_array($validated['checkpoint_logs'] ?? null)) {
            $logs = array_replace_recursive($logs, $validated['checkpoint_logs']);
        }

        $logs['simulation_completed'] = true;
        $logs['simulation_completed_at'] = $logs['simulation_completed_at'] ?? now()->toIso8601String();

        $updates = [
            'checkpoint_logs_json' => $logs,
        ];

        if (is_array($validated['observation_data'] ?? null)) {
            $updates['observation_data_json'] = $validated['observation_data'];
        }

        $attempt->update($updates);

        return response()->json([
            'message' => 'Simulasi selesai! Tab Laporan kini dibuka.',
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'can_unlock_report' => true,
            'report_url' => route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'laporan']),
        ]);
    }

    /**
     * Submit the student's experiment report (full_report or short_report),
     * calculate suggested_tp (1–6), and mark the attempt as completed.
     */
    public function submitReport(SubmitExperimentReportRequest $request, string $code): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $experiment = $this->findExperimentByCode($code);
        $attempt = $this->findOrStartAttempt($user, $experiment);

        if (! $attempt->canUnlockReport($experiment)) {
            $lockedMessage = 'Sila selesaikan langkah simulasi terlebih dahulu sebelum menghantar laporan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $lockedMessage,
                    'can_unlock_report' => false,
                ], 422);
            }

            return redirect()
                ->route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'simulasi'])
                ->with('error', $lockedMessage);
        }

        $validated = $request->validated();
        $suggestedTp = $this->tpCalculator->calculate($experiment, $attempt, $validated);

        /** @var ExperimentReport $report */
        $report = DB::transaction(function () use ($attempt, $validated, $suggestedTp): ExperimentReport {
            $savedReport = ExperimentReport::query()->updateOrCreate(
                ['attempt_id' => $attempt->id],
                [
                    'hypothesis' => $validated['hypothesis'] ?? null,
                    'var_manipulated' => $validated['var_manipulated'] ?? null,
                    'var_responding' => $validated['var_responding'] ?? null,
                    'var_fixed' => $validated['var_fixed'] ?? null,
                    'conclusion' => $validated['conclusion'],
                    'answers_json' => $validated['answers_json'] ?? null,
                    'suggested_tp' => $suggestedTp,
                ],
            );

            $attempt->update([
                'status' => 'completed',
                'completed_at' => $attempt->completed_at ?? now(),
            ]);

            return $savedReport;
        });

        $successMessage = "Laporan eksperimen {$experiment->code} berjaya dihantar! Cadangan Tahap Penguasaan (TP): TP {$suggestedTp}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'attempt_id' => $attempt->id,
                'status' => $attempt->status,
                'suggested_tp' => $suggestedTp,
                'report' => $report,
            ]);
        }

        return redirect()
            ->route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'laporan'])
            ->with('status', $successMessage);
    }

    /**
     * Display a print-ready / PDF export view for the student's own submitted report
     * when permitted by student_permissions.can_export_pdf.
     */
    public function exportReport(Request $request, string $code): View|RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $permission = $user->permission;

        if ($permission !== null && $permission->can_export_pdf === false) {
            $blockedMessage = 'Akses eksport atau cetak laporan PDF telah disekat oleh guru anda.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $blockedMessage], 403);
            }

            abort(403, $blockedMessage);
        }

        $experiment = $this->findExperimentByCode($code);

        $attempt = ExperimentAttempt::query()
            ->where('user_id', Auth::id())
            ->where('experiment_id', $experiment->id)
            ->with('report')
            ->first();

        if ($attempt === null || $attempt->report === null) {
            $missingMessage = 'Sila hantar laporan terlebih dahulu sebelum mencetak atau mengeksport PDF.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $missingMessage], 422);
            }

            return redirect()
                ->route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'laporan'])
                ->with('error', $missingMessage);
        }

        return view('modul1.report-print', [
            'student' => $user,
            'experiment' => $experiment,
            'attempt' => $attempt,
            'report' => $attempt->report,
        ]);
    }

    /**
     * Find a Modul 1 experiment by its code (case-insensitive).
     */
    private function findExperimentByCode(string $code): Experiment
    {
        return Experiment::query()
            ->where('code', strtoupper($code))
            ->firstOrFail();
    }

    /**
     * Retrieve or create the authenticated student's attempt and mark it in progress on first open.
     */
    private function findOrStartAttempt(User $user, Experiment $experiment): ExperimentAttempt
    {
        $attempt = ExperimentAttempt::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'experiment_id' => $experiment->id,
            ],
            [
                'status' => 'not_started',
            ],
        );

        abort_unless($attempt->isOwnedBy($user), 403);

        if ($attempt->status === 'not_started') {
            $attempt->update([
                'status' => 'in_progress',
                'started_at' => $attempt->started_at ?? now(),
            ]);
        }

        return $attempt;
    }

    /**
     * Sum hints_used across all logged checkpoints.
     *
     * @param  array<string, mixed>  $checkpoints
     */
    private function sumHintsUsed(array $checkpoints): int
    {
        $total = 0;

        foreach ($checkpoints as $entry) {
            if (is_array($entry)) {
                $total += max(0, (int) ($entry['hints_used'] ?? 0));
            }
        }

        return $total;
    }
}
