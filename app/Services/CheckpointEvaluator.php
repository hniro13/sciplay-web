<?php

namespace App\Services;

use App\Models\Experiment;

class CheckpointEvaluator
{
    public function __construct(
        private readonly CircuitSimulationEngine $circuitEngine,
    ) {}

    /**
     * Evaluate a student's checkpoint action and/or written answer against steps_json rules.
     *
     * @param  ?array<string, mixed>  $simulationState
     * @return array{
     *     checkpoint_code: string,
     *     is_correct: bool,
     *     feedback: string,
     *     recommended_hint_level: ?int,
     *     recommended_hint: ?string
     * }
     */
    public function evaluate(
        Experiment $experiment,
        string $checkpointCode,
        ?string $answer = null,
        ?array $simulationState = null,
        int $hintsUsed = 0,
    ): array {
        $step = $this->findStepByCheckpointCode($experiment, $checkpointCode);
        $normalizedAnswer = mb_strtolower(trim((string) $answer));

        $evaluatedSim = null;
        if ($simulationState !== null && $simulationState !== []) {
            $evaluatedSim = $this->circuitEngine->evaluate($simulationState, $experiment->code);
        }

        $isCorrect = $this->checkCheckpointCriteria($checkpointCode, $normalizedAnswer, $evaluatedSim);

        if ($isCorrect) {
            return [
                'checkpoint_code' => $checkpointCode,
                'is_correct' => true,
                'feedback' => 'Syabas! Jawapan dan konfigurasi simulasi kamu tepat untuk titik semak '.$checkpointCode.'.',
                'recommended_hint_level' => null,
                'recommended_hint' => null,
            ];
        }

        $nextHintLevel = min(3, max(1, $hintsUsed + 1));
        $hint = $this->getHint($experiment, $checkpointCode, $nextHintLevel);

        $defaultGuidance = $step !== null && is_string($step['checkpoint']['prompt'] ?? null)
            ? 'Semak semula soalan titik semak: '.$step['checkpoint']['prompt']
            : 'Cuba semak semula susunan litar atau jawapan kamu.';

        return [
            'checkpoint_code' => $checkpointCode,
            'is_correct' => false,
            'feedback' => 'Cuba lagi, hampir tepat! '.$defaultGuidance.' Jangan risau — kamu boleh buka petunjuk bertahap di bawah untuk bantuan.',
            'recommended_hint_level' => $nextHintLevel,
            'recommended_hint' => $hint['hint_text'],
        ];
    }

    /**
     * Retrieve a specific tier hint (1–3) for a checkpoint from steps_json.
     *
     * @return array{
     *     checkpoint_code: string,
     *     level: int,
     *     tier_label: string,
     *     hint_text: string
     * }
     */
    public function getHint(Experiment $experiment, string $checkpointCode, int $level): array
    {
        $clampedLevel = max(1, min(3, $level));
        $step = $this->findStepByCheckpointCode($experiment, $checkpointCode);

        $tierLabel = match ($clampedLevel) {
            1 => 'Tahap 1: Pembayang Umum',
            2 => 'Tahap 2: Fokus Pemboleh Ubah & Konsep',
            default => 'Tahap 3: Panduan Langkah Jelas',
        };

        $hintKey = "hint_level_{$clampedLevel}";
        $hintText = is_string($step[$hintKey] ?? null) && trim($step[$hintKey]) !== ''
            ? $step[$hintKey]
            : 'Perhatikan sambungan komponen, suis, dan kecerahan mentol pada simulasi litar kamu.';

        return [
            'checkpoint_code' => $checkpointCode,
            'level' => $clampedLevel,
            'tier_label' => $tierLabel,
            'hint_text' => $hintText,
        ];
    }

    /**
     * Find a step entry in steps_json matching the given checkpoint code.
     *
     * @return ?array<string, mixed>
     */
    private function findStepByCheckpointCode(Experiment $experiment, string $checkpointCode): ?array
    {
        foreach ($experiment->steps() as $step) {
            if (($step['checkpoint']['code'] ?? null) === $checkpointCode) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Evaluate checkpoint-specific simulation state and/or answer criteria for E1.1–E1.6.
     *
     * @param  ?array<string, mixed>  $evaluatedSim
     */
    private function checkCheckpointCriteria(string $checkpointCode, string $answer, ?array $evaluatedSim): bool
    {
        $config = is_array($evaluatedSim['config'] ?? null) ? $evaluatedSim['config'] : null;
        $status = $evaluatedSim['circuit_status'] ?? null;

        return match (strtoupper($checkpointCode)) {
            'E1.1-CP1' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['malap', 'sederhana', 'bersiri', 'kurang cerah']),

            'E1.1-CP2' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['cerah', 'lebih cerah', 'selari']),

            'E1.1-CP3' => $this->containsAny($answer, ['selari', 'lebih cerah']),
            'E1.1-CP4' => $this->containsAny($answer, ['laluan', 'cabang', 'selari', 'kongsi', 'tenaga']),

            'E1.2-CP1' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 1
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['malap', 'sangat malap', 'redup']),

            'E1.2-CP2' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['cerah', 'bertambah', 'sederhana']),

            'E1.2-CP3' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 3
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['paling cerah', 'bertambah', 'semakin cerah']),

            'E1.2-CP4' => $this->containsAny($answer, ['bertambah', 'semakin cerah', 'sel kering']),

            'E1.3-CP1' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 1
                && $status === 'closed')
                || $this->containsAny($answer, ['cerah', 'paling cerah']),

            'E1.3-CP2' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['malap', 'kurang cerah', 'berkurang']),

            'E1.3-CP3' => ($config !== null
                && $config['circuit_type'] === 'series'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 3
                && $status === 'closed')
                || $this->containsAny($answer, ['paling malap', 'sangat malap', 'malap']),

            'E1.3-CP4' => $this->containsAny($answer, ['malap', 'berkurang', 'mentol']),

            'E1.4-CP1' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 1
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['malap', 'rendah', 'kurang cerah']),

            'E1.4-CP2' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['lebih cerah', 'cerah', 'bertambah']),

            'E1.4-CP3' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 3
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['3', 'tiga', 'paling cerah']),

            'E1.4-CP4' => $this->containsAny($answer, ['bertambah', 'semakin cerah', 'sel kering']),

            'E1.5-CP1' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 1
                && $status === 'closed')
                || $this->containsAny($answer, ['cerah', 'terang']),

            'E1.5-CP2' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 2
                && $status === 'closed')
                || $this->containsAny($answer, ['sama', 'kekal', 'tidak berubah']),

            'E1.5-CP3' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['dry_cells'] === 2
                && $config['bulbs'] === 3
                && $status === 'closed')
                || $this->containsAny($answer, ['sama', 'kekal', 'tidak berubah']),

            'E1.5-CP4' => $this->containsAny($answer, ['sama', 'kekal', 'tidak berubah', 'selari']),

            'E1.6-CP1' => ($config !== null
                && $config['circuit_type'] === 'series'
                && ($config['branch_switches'][0] ?? true) === false
                && $status === 'open')
                || $this->containsAny($answer, ['padam', 'dua-dua padam', 'semua padam', 'terputus']),

            'E1.6-CP2' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && $config['main_switch_closed'] === true
                && ($config['branch_switches'][0] ?? true) === false
                && ($config['branch_switches'][1] ?? false) === true)
                || ($this->containsAny($answer, ['padam']) && $this->containsAny($answer, ['menyala'])),

            'E1.6-CP3' => ($config !== null
                && $config['circuit_type'] === 'parallel'
                && (($config['main_switch_closed'] === false)
                    || (($config['branch_switches'][0] ?? false) === true && ($config['branch_switches'][1] ?? true) === false)))
                || $this->containsAny($answer, ['padam', 'menyala', 'suis utama']),

            'E1.6-CP4' => $this->containsAny($answer, ['asing', 'berasingan', 'sendiri', 'cabang', 'kawal', 'selari']),

            default => mb_strlen($answer) >= 5,
        };
    }

    /**
     * Check if the haystack contains any of the provided Malay science keywords.
     *
     * @param  list<string>  $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        if ($haystack === '') {
            return false;
        }

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
