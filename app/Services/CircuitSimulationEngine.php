<?php

namespace App\Services;

class CircuitSimulationEngine
{
    private const CELL_VOLTAGE = 1.5;

    /**
     * Evaluate a Sains Tahun 5 circuit configuration and compute consistent bulb states,
     * brightness levels, warnings, and a structured observation row.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function evaluate(array $config, ?string $experimentCode = null): array
    {
        $code = strtoupper((string) ($experimentCode ?? $config['experiment_code'] ?? 'E1.1'));
        $circuitType = ($config['circuit_type'] ?? 'series') === 'parallel' ? 'parallel' : 'series';
        $dryCells = max(1, min(3, (int) ($config['dry_cells'] ?? 2)));
        $bulbsCount = max(1, min(3, (int) ($config['bulbs'] ?? 2)));
        $mainSwitchClosed = array_key_exists('main_switch_closed', $config)
            ? (bool) $config['main_switch_closed']
            : true;
        $shortCircuit = (bool) ($config['short_circuit'] ?? false);

        $rawBranchSwitches = is_array($config['branch_switches'] ?? null) ? $config['branch_switches'] : [];
        $branchSwitches = [];

        for ($i = 0; $i < $bulbsCount; $i++) {
            $branchSwitches[$i] = array_key_exists($i, $rawBranchSwitches)
                ? (bool) $rawBranchSwitches[$i]
                : true;
        }

        $totalVoltage = round($dryCells * self::CELL_VOLTAGE, 2);
        $bulbs = [];
        $warning = null;

        if ($shortCircuit && $mainSwitchClosed) {
            $circuitStatus = 'short_circuit';
            $currentFlowing = true;
            $warning = 'Amaran Litar Pintas! Arus elektrik mengalir melalui laluan pintas tanpa melalui mentol. Semua mentol padam dan wayar boleh menjadi sangat panas.';

            for ($i = 0; $i < $bulbsCount; $i++) {
                $bulbs[] = $this->buildBulbState($i + 1, false, 0.0, $branchSwitches[$i], 'Padam (Litar Pintas)');
            }
        } elseif (! $mainSwitchClosed) {
            $circuitStatus = 'open';
            $currentFlowing = false;

            for ($i = 0; $i < $bulbsCount; $i++) {
                $bulbs[] = $this->buildBulbState($i + 1, false, 0.0, $branchSwitches[$i]);
            }
        } elseif ($circuitType === 'series') {
            $allSeriesSwitchesClosed = ! in_array(false, $branchSwitches, true);

            if (! $allSeriesSwitchesClosed) {
                $circuitStatus = 'open';
                $currentFlowing = false;

                for ($i = 0; $i < $bulbsCount; $i++) {
                    $bulbs[] = $this->buildBulbState($i + 1, false, 0.0, $branchSwitches[$i]);
                }
            } else {
                $circuitStatus = 'closed';
                $currentFlowing = true;
                $voltagePerBulb = round($totalVoltage / $bulbsCount, 2);

                for ($i = 0; $i < $bulbsCount; $i++) {
                    $bulbs[] = $this->buildBulbState($i + 1, true, $voltagePerBulb, $branchSwitches[$i]);
                }
            }
        } else {
            $litCount = 0;

            for ($i = 0; $i < $bulbsCount; $i++) {
                $isBranchLit = $branchSwitches[$i];

                if ($isBranchLit) {
                    $litCount++;
                    $bulbs[] = $this->buildBulbState($i + 1, true, $totalVoltage, true);
                } else {
                    $bulbs[] = $this->buildBulbState($i + 1, false, 0.0, false);
                }
            }

            $circuitStatus = $litCount > 0 ? 'closed' : 'open';
            $currentFlowing = $litCount > 0;
        }

        $litBulbs = array_values(array_filter($bulbs, fn (array $bulb): bool => $bulb['is_lit']));
        $averageBrightnessScore = count($litBulbs) > 0
            ? round(array_sum(array_column($litBulbs, 'brightness_score')) / count($litBulbs), 2)
            : 0.0;

        $overallBrightnessLabel = $shortCircuit && $mainSwitchClosed
            ? 'Padam (Litar Pintas)'
            : (count($litBulbs) > 0 ? $litBulbs[0]['brightness_label'] : 'Padam');

        $normalizedConfig = [
            'experiment_code' => $code,
            'circuit_type' => $circuitType,
            'dry_cells' => $dryCells,
            'bulbs' => $bulbsCount,
            'main_switch_closed' => $mainSwitchClosed,
            'branch_switches' => $branchSwitches,
            'short_circuit' => $shortCircuit,
        ];

        $result = [
            'config' => $normalizedConfig,
            'circuit_status' => $circuitStatus,
            'current_flowing' => $currentFlowing,
            'is_short_circuit' => $shortCircuit && $mainSwitchClosed,
            'total_voltage' => $totalVoltage,
            'lit_bulbs_count' => count($litBulbs),
            'average_brightness_score' => $averageBrightnessScore,
            'overall_brightness_label' => $overallBrightnessLabel,
            'bulbs' => $bulbs,
            'warning' => $warning,
            'summary_text' => $this->buildSummaryText($normalizedConfig, $bulbs, $circuitStatus),
        ];

        $result['observation_row'] = $this->buildObservationRow($code, $result);

        return $result;
    }

    /**
     * Return default circuit settings, allowed controls, and observation table schema per experiment.
     *
     * @return array<string, mixed>
     */
    public function presetForExperiment(string $code): array
    {
        $normalized = strtoupper($code);

        return match ($normalized) {
            'E1.1' => [
                'code' => 'E1.1',
                'default_config' => [
                    'circuit_type' => 'series',
                    'dry_cells' => 2,
                    'bulbs' => 2,
                    'main_switch_closed' => false,
                    'branch_switches' => [true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => true,
                    'allow_dry_cells' => false,
                    'allow_bulbs' => false,
                    'allow_branch_switches' => false,
                    'allow_short_circuit' => false,
                ],
                'observation_columns' => ['Jenis Litar', 'Sel Kering', 'Mentol', 'Kecerahan Mentol'],
                'focus_variable' => 'Jenis susunan litar (Bersiri vs Selari)',
            ],
            'E1.2' => [
                'code' => 'E1.2',
                'default_config' => [
                    'circuit_type' => 'series',
                    'dry_cells' => 1,
                    'bulbs' => 2,
                    'main_switch_closed' => true,
                    'branch_switches' => [true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => false,
                    'allow_dry_cells' => true,
                    'allow_bulbs' => false,
                    'allow_branch_switches' => false,
                    'allow_short_circuit' => false,
                ],
                'observation_columns' => ['Bilangan Sel Kering', 'Bilangan Mentol', 'Voltan / Mentol', 'Kecerahan Mentol'],
                'focus_variable' => 'Bilangan sel kering (1, 2, 3) dalam litar bersiri',
            ],
            'E1.3' => [
                'code' => 'E1.3',
                'default_config' => [
                    'circuit_type' => 'series',
                    'dry_cells' => 2,
                    'bulbs' => 1,
                    'main_switch_closed' => true,
                    'branch_switches' => [true, true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => false,
                    'allow_dry_cells' => false,
                    'allow_bulbs' => true,
                    'allow_branch_switches' => false,
                    'allow_short_circuit' => false,
                ],
                'observation_columns' => ['Bilangan Mentol', 'Bilangan Sel Kering', 'Voltan / Mentol', 'Kecerahan Mentol'],
                'focus_variable' => 'Bilangan mentol (1, 2, 3) dalam litar bersiri',
            ],
            'E1.4' => [
                'code' => 'E1.4',
                'default_config' => [
                    'circuit_type' => 'parallel',
                    'dry_cells' => 1,
                    'bulbs' => 2,
                    'main_switch_closed' => true,
                    'branch_switches' => [true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => false,
                    'allow_dry_cells' => true,
                    'allow_bulbs' => false,
                    'allow_branch_switches' => false,
                    'allow_short_circuit' => false,
                ],
                'observation_columns' => ['Bilangan Sel Kering', 'Bilangan Mentol', 'Voltan / Mentol', 'Kecerahan Mentol'],
                'focus_variable' => 'Bilangan sel kering (1, 2, 3) dalam litar selari',
            ],
            'E1.5' => [
                'code' => 'E1.5',
                'default_config' => [
                    'circuit_type' => 'parallel',
                    'dry_cells' => 2,
                    'bulbs' => 1,
                    'main_switch_closed' => true,
                    'branch_switches' => [true, true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => false,
                    'allow_dry_cells' => false,
                    'allow_bulbs' => true,
                    'allow_branch_switches' => false,
                    'allow_short_circuit' => false,
                ],
                'observation_columns' => ['Bilangan Mentol', 'Bilangan Sel Kering', 'Voltan / Mentol', 'Kecerahan Mentol'],
                'focus_variable' => 'Bilangan mentol (1, 2, 3) dalam litar selari',
            ],
            default => [
                'code' => 'E1.6',
                'default_config' => [
                    'circuit_type' => 'series',
                    'dry_cells' => 2,
                    'bulbs' => 2,
                    'main_switch_closed' => true,
                    'branch_switches' => [true, true],
                    'short_circuit' => false,
                ],
                'controls' => [
                    'allow_circuit_type' => true,
                    'allow_dry_cells' => false,
                    'allow_bulbs' => false,
                    'allow_branch_switches' => true,
                    'allow_short_circuit' => true,
                ],
                'observation_columns' => ['Jenis Litar', 'Keadaan Suis', 'Mentol 1', 'Mentol 2'],
                'focus_variable' => 'Keadaan suis (buka/tutup) & kesan litar pintas',
            ],
        };
    }

    /**
     * Build a single bulb state array from its effective voltage.
     *
     * @return array{
     *     index: int,
     *     label: string,
     *     switch_closed: bool,
     *     is_lit: bool,
     *     voltage: float,
     *     brightness_score: float,
     *     brightness_level: string,
     *     brightness_label: string
     * }
     */
    private function buildBulbState(
        int $index,
        bool $isLit,
        float $voltage,
        bool $switchClosed,
        ?string $overrideLabel = null,
    ): array {
        $brightness = $this->mapVoltageToBrightness($isLit ? $voltage : 0.0);

        return [
            'index' => $index,
            'label' => "Mentol {$index}",
            'switch_closed' => $switchClosed,
            'is_lit' => $isLit,
            'voltage' => $isLit ? $voltage : 0.0,
            'brightness_score' => $brightness['score'],
            'brightness_level' => $brightness['level'],
            'brightness_label' => $overrideLabel ?? $brightness['label'],
        ];
    }

    /**
     * Map effective bulb voltage to a deterministic Sains Tahun 5 brightness descriptor.
     *
     * @return array{score: float, level: string, label: string}
     */
    private function mapVoltageToBrightness(float $voltage): array
    {
        if ($voltage <= 0.0) {
            return ['score' => 0.0, 'level' => 'padam', 'label' => 'Padam'];
        }

        if ($voltage <= 0.85) {
            return ['score' => 0.22, 'level' => 'sangat_malap', 'label' => 'Sangat Malap'];
        }

        if ($voltage <= 1.15) {
            return ['score' => 0.32, 'level' => 'paling_malap', 'label' => 'Paling Malap'];
        }

        if ($voltage <= 1.65) {
            return ['score' => 0.50, 'level' => 'malap', 'label' => 'Malap'];
        }

        if ($voltage <= 2.40) {
            return ['score' => 0.72, 'level' => 'sederhana_cerah', 'label' => 'Sederhana Cerah'];
        }

        if ($voltage <= 3.20) {
            return ['score' => 0.88, 'level' => 'cerah', 'label' => 'Cerah'];
        }

        return ['score' => 1.0, 'level' => 'paling_cerah', 'label' => 'Paling Cerah'];
    }

    /**
     * Build a child-friendly Bahasa Melayu explanation of the current simulation state.
     *
     * @param  array<string, mixed>  $config
     * @param  list<array<string, mixed>>  $bulbs
     */
    private function buildSummaryText(array $config, array $bulbs, string $circuitStatus): string
    {
        $circuitLabel = $config['circuit_type'] === 'parallel' ? 'Litar Selari' : 'Litar Bersiri';

        if ($circuitStatus === 'short_circuit') {
            return "{$circuitLabel}: Litar pintas berlaku! Semua mentol padam kerana arus melalui laluan pintas.";
        }

        if ($circuitStatus === 'open') {
            return "{$circuitLabel}: Litar terbuka (suis dibuka). Tiada arus elektrik mengalir, jadi semua mentol padam.";
        }

        $litCount = count(array_filter($bulbs, fn (array $bulb): bool => $bulb['is_lit']));
        $firstLit = array_values(array_filter($bulbs, fn (array $bulb): bool => $bulb['is_lit']))[0] ?? null;
        $label = $firstLit['brightness_label'] ?? 'Menyala';

        return "{$circuitLabel} ({$config['dry_cells']} sel kering, {$config['bulbs']} mentol): {$litCount}/{$config['bulbs']} mentol menyala pada tahap {$label}.";
    }

    /**
     * Build a structured observation table row matching the active experiment.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function buildObservationRow(string $code, array $result): array
    {
        $config = $result['config'];
        $circuitLabel = $config['circuit_type'] === 'parallel' ? 'Litar Selari' : 'Litar Bersiri';
        $bulbs = $result['bulbs'];
        $firstLit = array_values(array_filter($bulbs, fn (array $bulb): bool => $bulb['is_lit']))[0] ?? null;
        $voltageText = $firstLit !== null ? number_format((float) $firstLit['voltage'], 2).' V' : '0.00 V';

        if ($code === 'E1.6') {
            $switchParts = [
                'Utama: '.($config['main_switch_closed'] ? 'Tutup' : 'Buka'),
            ];

            foreach ($config['branch_switches'] as $index => $isClosed) {
                $switchParts[] = 'S'.($index + 1).': '.($isClosed ? 'Tutup' : 'Buka');
            }

            if ($config['short_circuit']) {
                $switchParts[] = 'Litar Pintas: Aktif';
            }

            return [
                'circuit_type' => $circuitLabel,
                'switch_state' => implode(', ', $switchParts),
                'bulb_1' => ($bulbs[0]['is_lit'] ?? false) ? 'Menyala ('.$bulbs[0]['brightness_label'].')' : $bulbs[0]['brightness_label'] ?? 'Padam',
                'bulb_2' => ($bulbs[1]['is_lit'] ?? false) ? 'Menyala ('.$bulbs[1]['brightness_label'].')' : $bulbs[1]['brightness_label'] ?? 'Padam',
                'is_short_circuit' => $result['is_short_circuit'],
            ];
        }

        return [
            'circuit_type' => $circuitLabel,
            'dry_cells' => $config['dry_cells'],
            'bulbs' => $config['bulbs'],
            'voltage_per_bulb' => $voltageText,
            'brightness_label' => $result['overall_brightness_label'],
            'brightness_score' => $result['average_brightness_score'],
        ];
    }
}
