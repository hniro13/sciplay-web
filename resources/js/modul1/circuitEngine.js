const CELL_VOLTAGE = 1.5;

/**
 * Map effective voltage across a bulb to a consistent Sains Tahun 5 brightness descriptor.
 * Mirrors App\Services\CircuitSimulationEngine::mapVoltageToBrightness().
 */
export function mapVoltageToBrightness(voltage) {
    if (voltage <= 0) {
        return { score: 0, level: 'padam', label: 'Padam' };
    }
    if (voltage <= 0.85) {
        return { score: 0.22, level: 'sangat_malap', label: 'Sangat Malap' };
    }
    if (voltage <= 1.15) {
        return { score: 0.32, level: 'paling_malap', label: 'Paling Malap' };
    }
    if (voltage <= 1.65) {
        return { score: 0.5, level: 'malap', label: 'Malap' };
    }
    if (voltage <= 2.4) {
        return { score: 0.72, level: 'sederhana_cerah', label: 'Sederhana Cerah' };
    }
    if (voltage <= 3.2) {
        return { score: 0.88, level: 'cerah', label: 'Cerah' };
    }

    return { score: 1.0, level: 'paling_cerah', label: 'Paling Cerah' };
}

function buildBulbState(index, isLit, voltage, switchClosed, overrideLabel = null) {
    const brightness = mapVoltageToBrightness(isLit ? voltage : 0);

    return {
        index,
        label: `Mentol ${index}`,
        switch_closed: Boolean(switchClosed),
        is_lit: Boolean(isLit),
        voltage: isLit ? Number(voltage.toFixed(2)) : 0,
        brightness_score: brightness.score,
        brightness_level: brightness.level,
        brightness_label: overrideLabel ?? brightness.label,
    };
}

/**
 * Evaluate a Sains Tahun 5 circuit configuration identically to the PHP backend engine.
 */
export function evaluateCircuit(rawConfig, experimentCode = 'E1.1') {
    const code = String(experimentCode || rawConfig?.experiment_code || 'E1.1').toUpperCase();
    const circuitType = rawConfig?.circuit_type === 'parallel' ? 'parallel' : 'series';
    const dryCells = Math.max(1, Math.min(3, Number(rawConfig?.dry_cells ?? 2)));
    const bulbsCount = Math.max(1, Math.min(3, Number(rawConfig?.bulbs ?? 2)));
    const mainSwitchClosed = rawConfig?.main_switch_closed !== undefined ? Boolean(rawConfig.main_switch_closed) : true;
    const shortCircuit = Boolean(rawConfig?.short_circuit ?? false);

    const rawBranches = Array.isArray(rawConfig?.branch_switches) ? rawConfig.branch_switches : [];
    const branchSwitches = [];
    for (let i = 0; i < bulbsCount; i += 1) {
        branchSwitches.push(rawBranches[i] !== undefined ? Boolean(rawBranches[i]) : true);
    }

    const totalVoltage = Number((dryCells * CELL_VOLTAGE).toFixed(2));
    const bulbs = [];
    let circuitStatus = 'open';
    let currentFlowing = false;
    let warning = null;

    if (shortCircuit && mainSwitchClosed) {
        circuitStatus = 'short_circuit';
        currentFlowing = true;
        warning =
            'Amaran Litar Pintas! Arus elektrik mengalir melalui laluan pintas tanpa melalui mentol. Semua mentol padam dan wayar boleh menjadi sangat panas.';

        for (let i = 0; i < bulbsCount; i += 1) {
            bulbs.push(buildBulbState(i + 1, false, 0, branchSwitches[i], 'Padam (Litar Pintas)'));
        }
    } else if (!mainSwitchClosed) {
        circuitStatus = 'open';
        currentFlowing = false;

        for (let i = 0; i < bulbsCount; i += 1) {
            bulbs.push(buildBulbState(i + 1, false, 0, branchSwitches[i]));
        }
    } else if (circuitType === 'series') {
        const allClosed = branchSwitches.every(Boolean);

        if (!allClosed) {
            circuitStatus = 'open';
            currentFlowing = false;

            for (let i = 0; i < bulbsCount; i += 1) {
                bulbs.push(buildBulbState(i + 1, false, 0, branchSwitches[i]));
            }
        } else {
            circuitStatus = 'closed';
            currentFlowing = true;
            const voltagePerBulb = Number((totalVoltage / bulbsCount).toFixed(2));

            for (let i = 0; i < bulbsCount; i += 1) {
                bulbs.push(buildBulbState(i + 1, true, voltagePerBulb, branchSwitches[i]));
            }
        }
    } else {
        let litCount = 0;

        for (let i = 0; i < bulbsCount; i += 1) {
            if (branchSwitches[i]) {
                litCount += 1;
                bulbs.push(buildBulbState(i + 1, true, totalVoltage, true));
            } else {
                bulbs.push(buildBulbState(i + 1, false, 0, false));
            }
        }

        circuitStatus = litCount > 0 ? 'closed' : 'open';
        currentFlowing = litCount > 0;
    }

    const litBulbs = bulbs.filter((bulb) => bulb.is_lit);
    const averageBrightnessScore =
        litBulbs.length > 0
            ? Number((litBulbs.reduce((acc, b) => acc + b.brightness_score, 0) / litBulbs.length).toFixed(2))
            : 0;

    const overallBrightnessLabel =
        shortCircuit && mainSwitchClosed
            ? 'Padam (Litar Pintas)'
            : litBulbs.length > 0
              ? litBulbs[0].brightness_label
              : 'Padam';

    const circuitLabel = circuitType === 'parallel' ? 'Litar Selari' : 'Litar Bersiri';
    let summaryText = `${circuitLabel}: Litar terbuka (suis dibuka). Tiada arus elektrik mengalir, jadi semua mentol padam.`;

    if (circuitStatus === 'short_circuit') {
        summaryText = `${circuitLabel}: Litar pintas berlaku! Semua mentol padam kerana arus melalui laluan pintas.`;
    } else if (circuitStatus === 'closed') {
        summaryText = `${circuitLabel} (${dryCells} sel kering, ${bulbsCount} mentol): ${litBulbs.length}/${bulbsCount} mentol menyala pada tahap ${overallBrightnessLabel}.`;
    }

    const firstLit = litBulbs[0] ?? null;
    const voltageText = firstLit ? `${firstLit.voltage.toFixed(2)} V` : '0.00 V';

    let observationRow;
    if (code === 'E1.6') {
        const switchParts = [`Utama: ${mainSwitchClosed ? 'Tutup' : 'Buka'}`];
        branchSwitches.forEach((isClosed, idx) => {
            switchParts.push(`S${idx + 1}: ${isClosed ? 'Tutup' : 'Buka'}`);
        });
        if (shortCircuit) {
            switchParts.push('Litar Pintas: Aktif');
        }

        observationRow = {
            circuit_type: circuitLabel,
            switch_state: switchParts.join(', '),
            bulb_1: bulbs[0]?.is_lit ? `Menyala (${bulbs[0].brightness_label})` : (bulbs[0]?.brightness_label ?? 'Padam'),
            bulb_2: bulbs[1]?.is_lit ? `Menyala (${bulbs[1].brightness_label})` : (bulbs[1]?.brightness_label ?? 'Padam'),
            is_short_circuit: shortCircuit && mainSwitchClosed,
        };
    } else {
        observationRow = {
            circuit_type: circuitLabel,
            dry_cells: dryCells,
            bulbs: bulbsCount,
            voltage_per_bulb: voltageText,
            brightness_label: overallBrightnessLabel,
            brightness_score: averageBrightnessScore,
        };
    }

    return {
        config: {
            experiment_code: code,
            circuit_type: circuitType,
            dry_cells: dryCells,
            bulbs: bulbsCount,
            main_switch_closed: mainSwitchClosed,
            branch_switches: branchSwitches,
            short_circuit: shortCircuit,
        },
        circuit_status: circuitStatus,
        current_flowing: currentFlowing,
        is_short_circuit: shortCircuit && mainSwitchClosed,
        total_voltage: totalVoltage,
        lit_bulbs_count: litBulbs.length,
        average_brightness_score: averageBrightnessScore,
        overall_brightness_label: overallBrightnessLabel,
        bulbs,
        warning,
        summary_text: summaryText,
        observation_row: observationRow,
    };
}
