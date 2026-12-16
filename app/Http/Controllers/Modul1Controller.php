<?php

namespace App\Http\Controllers;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;
use Illuminate\Http\Request;
use Illuminate\View\View;

class Modul1Controller extends Controller
{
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
     */
    public function show(Request $request, string $code): View
    {
        $user = $request->user();

        $experiment = Experiment::query()
            ->where('code', strtoupper($code))
            ->firstOrFail();

        $attempt = ExperimentAttempt::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($experiment)
            ->with('report')
            ->first();

        $attemptStatus = $attempt?->status ?? 'not_started';
        $isReportUnlocked = $attemptStatus === 'completed';

        $requestedTab = $request->string('tab', 'nota')->lower()->toString();
        $allowedTabs = ['nota', 'simulasi', 'laporan'];

        if (! in_array($requestedTab, $allowedTabs, true)) {
            $activeTab = 'nota';
        } elseif ($requestedTab === 'laporan' && ! $isReportUnlocked) {
            $activeTab = 'simulasi';
        } else {
            $activeTab = $requestedTab;
        }

        $stepsData = $experiment->steps_json ?? [];
        $steps = is_array($stepsData['steps'] ?? null) ? $stepsData['steps'] : [];

        return view('modul1.show', [
            'experiment' => $experiment,
            'attempt' => $attempt,
            'attemptStatus' => $attemptStatus,
            'isReportUnlocked' => $isReportUnlocked,
            'activeTab' => $activeTab,
            'steps' => $steps,
            'permission' => $user->permission,
        ]);
    }
}
