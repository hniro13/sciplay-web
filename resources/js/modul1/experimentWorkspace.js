import { evaluateCircuit } from './circuitEngine';
import { CircuitScene3D } from './circuitScene3d';

/**
 * Alpine.js workspace controller for Modul 1 experiments (E1.1–E1.6).
 * Manages circuit state, 3D scene rendering, observation table syncing,
 * checkpoint evaluation, 3-tier hint logging, and automatic Laporan tab unlocking.
 */
export function createExperimentWorkspace(initialPayload) {
    return {
        experimentCode: initialPayload.experimentCode,
        activeTab: initialPayload.activeTab || 'nota',
        reportUnlocked: Boolean(initialPayload.canUnlockReport),
        controls: initialPayload.preset?.controls || {},
        observationColumns: initialPayload.preset?.observation_columns || [],
        endpoints: initialPayload.endpoints || {},
        csrfToken: initialPayload.csrfToken || '',

        circuitConfig: {
            circuit_type: initialPayload.preset?.default_config?.circuit_type ?? 'series',
            dry_cells: Number(initialPayload.preset?.default_config?.dry_cells ?? 2),
            bulbs: Number(initialPayload.preset?.default_config?.bulbs ?? 2),
            main_switch_closed: Boolean(initialPayload.preset?.default_config?.main_switch_closed ?? true),
            branch_switches: [...(initialPayload.preset?.default_config?.branch_switches ?? [true, true, true])],
            short_circuit: Boolean(initialPayload.preset?.default_config?.short_circuit ?? false),
        },

        simulation: initialPayload.initialSimulation || null,
        observationRows: Array.isArray(initialPayload.savedObservations?.rows)
            ? [...initialPayload.savedObservations.rows]
            : [],
        checkpointLogs: { ...(initialPayload.savedCheckpointLogs?.checkpoints || {}) },
        checkpointAnswers: {},
        checkpointFeedback: {},
        openedHints: {},

        totalSteps: Number(initialPayload.totalSteps ?? 0),
        completedSteps: Number(initialPayload.completedSteps ?? 0),
        totalHintsUsed: Number(initialPayload.totalHintsUsed ?? 0),
        savingMessage: '',
        errorMessage: '',
        isBusy: false,
        scene3d: null,

        init() {
            Object.entries(this.checkpointLogs).forEach(([code, entry]) => {
                if (entry?.answer) {
                    this.checkpointAnswers[code] = entry.answer;
                }
            });

            this.recalculateCircuit();

            this.$watch('activeTab', (tab) => {
                if (tab === 'simulasi') {
                    this.$nextTick(() => this.mountOrResize3dScene());
                }
            });

            if (this.activeTab === 'simulasi') {
                this.$nextTick(() => this.mountOrResize3dScene());
            }
        },

        mountOrResize3dScene() {
            const host = this.$refs.canvasHost;
            if (!host) {
                return;
            }

            if (!this.scene3d) {
                this.scene3d = new CircuitScene3D(host);
            } else {
                this.scene3d.resize();
            }

            if (this.simulation) {
                this.scene3d.update(this.simulation);
            }
        },

        recalculateCircuit() {
            while (this.circuitConfig.branch_switches.length < this.circuitConfig.bulbs) {
                this.circuitConfig.branch_switches.push(true);
            }

            this.simulation = evaluateCircuit(this.circuitConfig, this.experimentCode);

            if (this.scene3d) {
                this.scene3d.update(this.simulation);
            }
        },

        setCircuitType(type) {
            this.circuitConfig.circuit_type = type;
            this.recalculateCircuit();
        },

        setDryCells(count) {
            this.circuitConfig.dry_cells = Number(count);
            this.recalculateCircuit();
        },

        setBulbs(count) {
            this.circuitConfig.bulbs = Number(count);
            this.recalculateCircuit();
        },

        toggleMainSwitch() {
            this.circuitConfig.main_switch_closed = !this.circuitConfig.main_switch_closed;
            this.recalculateCircuit();
        },

        toggleBranchSwitch(index) {
            this.circuitConfig.branch_switches[index] = !this.circuitConfig.branch_switches[index];
            this.recalculateCircuit();
        },

        toggleShortCircuit() {
            this.circuitConfig.short_circuit = !this.circuitConfig.short_circuit;
            this.recalculateCircuit();
        },

        async recordAndSaveObservation() {
            if (!this.simulation?.observation_row) {
                return;
            }

            this.observationRows.push({ ...this.simulation.observation_row });
            await this.persistObservations();
        },

        async removeObservation(index) {
            this.observationRows.splice(index, 1);
            if (this.observationRows.length > 0) {
                await this.persistObservations();
            }
        },

        async persistObservations() {
            if (!this.endpoints.observation || this.observationRows.length === 0) {
                return;
            }

            this.isBusy = true;
            this.errorMessage = '';

            try {
                const response = await fetch(this.endpoints.observation, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        observation_data: {
                            experiment_code: this.experimentCode,
                            rows: this.observationRows,
                        },
                    }),
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Gagal menyimpan data pemerhatian.';
                    return;
                }

                this.savingMessage = data.message || 'Data pemerhatian disimpan.';
                if (data.can_unlock_report) {
                    this.reportUnlocked = true;
                }
            } catch {
                this.errorMessage = 'Ralat rangkaian semasa menyimpan pemerhatian.';
            } finally {
                this.isBusy = false;
            }
        },

        async requestTierHint(checkpointCode, level) {
            if (!this.endpoints.hint) {
                return;
            }

            this.isBusy = true;
            this.errorMessage = '';

            try {
                const response = await fetch(this.endpoints.hint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        checkpoint_code: checkpointCode,
                        level,
                    }),
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Gagal mendapatkan petunjuk.';
                    return;
                }

                if (!this.openedHints[checkpointCode]) {
                    this.openedHints[checkpointCode] = {};
                }
                this.openedHints[checkpointCode][data.level] = {
                    tier_label: data.tier_label,
                    hint_text: data.hint_text,
                };
                this.totalHintsUsed = Number(data.total_hints_used ?? this.totalHintsUsed);
            } catch {
                this.errorMessage = 'Ralat rangkaian semasa mendapatkan petunjuk.';
            } finally {
                this.isBusy = false;
            }
        },

        async checkCheckpoint(stepNumber, checkpointCode) {
            if (!this.endpoints.checkpoint) {
                return;
            }

            this.isBusy = true;
            this.errorMessage = '';

            const openedMap = this.openedHints[checkpointCode] || {};
            const localHintsUsed = Object.keys(openedMap).reduce((max, key) => Math.max(max, Number(key)), 0);

            try {
                const response = await fetch(this.endpoints.checkpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        checkpoint_code: checkpointCode,
                        step: stepNumber,
                        answer: this.checkpointAnswers[checkpointCode] || '',
                        hints_used: localHintsUsed,
                        simulation_state: this.circuitConfig,
                    }),
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Gagal menyemak titik semak.';
                    return;
                }

                this.checkpointLogs = { ...(data.checkpoint_logs?.checkpoints || this.checkpointLogs) };
                this.completedSteps = Number(data.completed_steps ?? this.completedSteps);
                this.totalSteps = Number(data.total_steps ?? this.totalSteps);
                this.totalHintsUsed = Number(data.total_hints_used ?? this.totalHintsUsed);

                this.checkpointFeedback[checkpointCode] = {
                    is_correct: Boolean(data.is_correct),
                    message: data.message,
                    recommended_hint_level: data.recommended_hint_level,
                };

                if (data.can_unlock_report) {
                    this.reportUnlocked = true;
                    this.savingMessage = 'Tahniah! Semua titik semak selesai. Tab Laporan kini dibuka secara automatik.';
                }
            } catch {
                this.errorMessage = 'Ralat rangkaian semasa menyemak titik semak.';
            } finally {
                this.isBusy = false;
            }
        },

        isCheckpointCompleted(checkpointCode) {
            return Boolean(this.checkpointLogs[checkpointCode]?.completed);
        },

        highestHintLevel(checkpointCode) {
            const opened = this.openedHints[checkpointCode] || {};
            const openedMax = Object.keys(opened).reduce((max, k) => Math.max(max, Number(k)), 0);
            const loggedMax = Number(this.checkpointLogs[checkpointCode]?.hints_used ?? 0);

            return Math.max(openedMax, loggedMax);
        },
    };
}
