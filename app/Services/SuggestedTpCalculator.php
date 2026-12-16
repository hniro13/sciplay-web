<?php

namespace App\Services;

use App\Models\Experiment;
use App\Models\ExperimentAttempt;

class SuggestedTpCalculator
{
    /**
     * Calculate a suggested Tahap Penguasaan (TP 1–6) based on checkpoint accuracy,
     * report completeness/relevance, observation data, and hint usage.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function calculate(Experiment $experiment, ExperimentAttempt $attempt, array $reportData): int
    {
        $score = 0.0;
        $score += $this->calculateCheckpointScore($experiment, $attempt);
        $score += $this->calculateReportScore($experiment, $reportData);
        $score += $this->calculateObservationScore($attempt);

        $totalHintsUsed = $attempt->totalHintsUsed();
        $hintPenalty = min(24.0, $totalHintsUsed * 3.0);
        $finalScore = max(0.0, min(100.0, $score - $hintPenalty));

        if ($finalScore >= 90.0 && $totalHintsUsed <= 1) {
            return 6;
        }

        if ($finalScore >= 78.0) {
            return 5;
        }

        if ($finalScore >= 64.0) {
            return 4;
        }

        if ($finalScore >= 48.0) {
            return 3;
        }

        if ($finalScore >= 30.0) {
            return 2;
        }

        return 1;
    }

    /**
     * Compute up to 45 points from simulation checkpoint accuracy.
     */
    private function calculateCheckpointScore(Experiment $experiment, ExperimentAttempt $attempt): float
    {
        $totalSteps = count($experiment->checkpointCodes());
        $checkpoints = $attempt->checkpoint_logs_json['checkpoints'] ?? [];

        if ($totalSteps > 0 && is_array($checkpoints) && $checkpoints !== []) {
            $correctCount = $attempt->correctCheckpointsCount();
            $accuracyRatio = min(1.0, $correctCount / $totalSteps);

            return round($accuracyRatio * 45.0, 2);
        }

        if (($attempt->checkpoint_logs_json['simulation_completed'] ?? false) === true) {
            return 32.0;
        }

        return 15.0;
    }

    /**
     * Compute up to 45 points from report completeness and scientific keyword relevance.
     *
     * @param  array<string, mixed>  $reportData
     */
    private function calculateReportScore(Experiment $experiment, array $reportData): float
    {
        if ($experiment->isShortReport()) {
            return $this->calculateShortReportScore($reportData);
        }

        return $this->calculateFullReportScore($experiment, $reportData);
    }

    /**
     * Score full report templates (E1.1–E1.5) up to 45 points.
     *
     * @param  array<string, mixed>  $reportData
     */
    private function calculateFullReportScore(Experiment $experiment, array $reportData): float
    {
        $points = 0.0;

        $fieldWeights = [
            'hypothesis' => 10.0,
            'var_manipulated' => 7.0,
            'var_responding' => 7.0,
            'var_fixed' => 6.0,
            'conclusion' => 10.0,
        ];

        foreach ($fieldWeights as $field => $weight) {
            $value = trim((string) ($reportData[$field] ?? ''));
            $length = mb_strlen($value);

            if ($length >= 15) {
                $points += $weight;
            } elseif ($length >= 5) {
                $points += $weight * 0.7;
            } elseif ($length > 0) {
                $points += $weight * 0.4;
            }
        }

        $combinedText = mb_strtolower(
            implode(' ', [
                (string) ($reportData['hypothesis'] ?? ''),
                (string) ($reportData['var_manipulated'] ?? ''),
                (string) ($reportData['var_responding'] ?? ''),
                (string) ($reportData['var_fixed'] ?? ''),
                (string) ($reportData['conclusion'] ?? ''),
            ]),
        );

        $keywords = $this->keywordsForExperiment($experiment->code);
        $matched = 0;

        foreach ($keywords as $keyword) {
            if (str_contains($combinedText, $keyword)) {
                $matched++;
            }
        }

        if ($keywords !== []) {
            $points += min(5.0, ($matched / max(1, min(3, count($keywords)))) * 5.0);
        }

        return min(45.0, round($points, 2));
    }

    /**
     * Score short report template (E1.6) up to 45 points.
     *
     * @param  array<string, mixed>  $reportData
     */
    private function calculateShortReportScore(array $reportData): float
    {
        $points = 0.0;
        $answers = is_array($reportData['answers_json'] ?? null) ? $reportData['answers_json'] : [];

        $switchTable = is_array($answers['switch_table'] ?? null) ? $answers['switch_table'] : [];
        if (count($switchTable) >= 2) {
            $points += 15.0;
        } elseif (count($switchTable) === 1) {
            $points += 9.0;
        }

        $kbatAnswers = is_array($answers['kbat_answers'] ?? null) ? $answers['kbat_answers'] : [];
        $nonEmptyKbat = 0;
        $kbatTextParts = [];

        foreach ($kbatAnswers as $answer) {
            $text = is_string($answer) ? trim($answer) : '';

            if (mb_strlen($text) >= 8) {
                $nonEmptyKbat++;
                $kbatTextParts[] = $text;
            }
        }

        if ($nonEmptyKbat >= 2) {
            $points += 15.0;
        } elseif ($nonEmptyKbat === 1) {
            $points += 10.0;
        }

        $conclusion = trim((string) ($reportData['conclusion'] ?? ''));
        if (mb_strlen($conclusion) >= 15) {
            $points += 10.0;
        } elseif (mb_strlen($conclusion) >= 5) {
            $points += 7.0;
        }

        $combinedText = mb_strtolower($conclusion.' '.implode(' ', $kbatTextParts));
        $keywords = ['suis', 'bersiri', 'selari', 'padam', 'menyala', 'laluan', 'cabang', 'litar pintas'];
        $matched = 0;

        foreach ($keywords as $keyword) {
            if (str_contains($combinedText, $keyword)) {
                $matched++;
            }
        }

        $points += min(5.0, ($matched / 3.0) * 5.0);

        return min(45.0, round($points, 2));
    }

    /**
     * Compute up to 10 points for recorded simulation observation data.
     */
    private function calculateObservationScore(ExperimentAttempt $attempt): float
    {
        $observations = $attempt->observation_data_json;

        if (! is_array($observations) || $observations === []) {
            return 0.0;
        }

        $rows = is_array($observations['rows'] ?? null) ? $observations['rows'] : $observations;

        if (count($rows) >= 2) {
            return 10.0;
        }

        return 6.0;
    }

    /**
     * Return relevant Malay science keywords per Modul 1 experiment code.
     *
     * @return list<string>
     */
    private function keywordsForExperiment(string $code): array
    {
        return match (strtoupper($code)) {
            'E1.1' => ['bersiri', 'selari', 'cerah', 'malap', 'mentol', 'laluan'],
            'E1.2' => ['sel kering', 'cerah', 'mentol', 'bersiri', 'bertambah'],
            'E1.3' => ['mentol', 'malap', 'bersiri', 'bertambah', 'berkurang'],
            'E1.4' => ['sel kering', 'cerah', 'mentol', 'selari', 'bertambah'],
            'E1.5' => ['mentol', 'sama', 'kekal', 'selari', 'cerah'],
            default => ['mentol', 'litar', 'arus'],
        };
    }
}
