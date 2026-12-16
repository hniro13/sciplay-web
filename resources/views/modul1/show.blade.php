<x-app-layout>
    @php
        $statusBadge = match ($attemptStatus) {
            'completed' => ['label' => 'Selesai', 'classes' => 'bg-emerald-100 text-emerald-800'],
            'in_progress' => ['label' => 'Sedang Dijalankan', 'classes' => 'bg-amber-100 text-amber-800'],
            default => ['label' => 'Belum Dimulakan', 'classes' => 'bg-gray-100 text-gray-700'],
        };

        $report = $attempt->report;
        $savedAnswers = is_array($report?->answers_json) ? $report->answers_json : [];
        $switchTable = old('answers_json.switch_table', $savedAnswers['switch_table'] ?? [
            ['condition' => 'Litar Bersiri — Suis S1 dibuka, S2 ditutup', 'bulb_1' => '', 'bulb_2' => ''],
            ['condition' => 'Litar Selari — Suis S1 dibuka, S2 ditutup', 'bulb_1' => '', 'bulb_2' => ''],
            ['condition' => 'Litar Selari — Suis S1 ditutup, S2 dibuka', 'bulb_1' => '', 'bulb_2' => ''],
        ]);
        $kbatAnswers = old('answers_json.kbat_answers', $savedAnswers['kbat_answers'] ?? [
            'kbat_1' => '',
            'kbat_2' => '',
        ]);

        $workspacePayload = [
            'experimentCode' => $experiment->code,
            'activeTab' => $activeTab,
            'canUnlockReport' => $canUnlockReport,
            'preset' => $simulationPreset,
            'initialSimulation' => $initialSimulation,
            'savedObservations' => $attempt->observation_data_json,
            'savedCheckpointLogs' => $attempt->checkpoint_logs_json,
            'totalSteps' => count($experiment->checkpointCodes()),
            'completedSteps' => $attempt->completedCheckpointsCount(),
            'totalHintsUsed' => $attempt->totalHintsUsed(),
            'csrfToken' => csrf_token(),
            'endpoints' => [
                'evaluate' => route('modul1.experiments.simulation.evaluate', $experiment->code),
                'observation' => route('modul1.experiments.observation.store', $experiment->code),
                'checkpoint' => route('modul1.experiments.checkpoint.store', $experiment->code),
                'hint' => route('modul1.experiments.hint.request', $experiment->code),
                'complete' => route('modul1.experiments.simulation.complete', $experiment->code),
            ],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('modul1.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                    &larr; Kembali ke Senarai Eksperimen Modul 1
                </a>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-800">
                    {{ $experiment->code }}: {{ $experiment->title }}
                </h2>
                <p class="text-xs text-gray-500">
                    Standard Pembelajaran: SP {{ $experiment->sp_code }} &bull;
                    {{ $experiment->isShortReport() ? 'Laporan Ringkas' : 'Laporan Penuh' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if ($report?->suggested_tp)
                    <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-800">
                        Cadangan TP: TP {{ $report->suggested_tp }}
                    </span>
                @endif
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge['classes'] }}">
                    {{ $statusBadge['label'] }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="sciplayExperimentWorkspace(@js($workspacePayload))">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div x-show="savingMessage" x-cloak class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" x-text="savingMessage"></div>
            <div x-show="errorMessage" x-cloak class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" x-text="errorMessage"></div>

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <p class="font-semibold">Sila semak ralat berikut sebelum menghantar laporan:</p>
                    <ul class="mt-1 list-disc space-y-0.5 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 bg-gray-50 px-4 sm:px-6">
                    <nav class="-mb-px flex space-x-6" aria-label="Tab Eksperimen">
                        <button
                            type="button"
                            @click="activeTab = 'nota'"
                            :class="activeTab === 'nota' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                            class="whitespace-nowrap border-b-2 px-1 py-4 text-sm font-semibold transition"
                        >
                            1. Nota
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'simulasi'"
                            :class="activeTab === 'simulasi' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                            class="whitespace-nowrap border-b-2 px-1 py-4 text-sm font-semibold transition"
                        >
                            2. Simulasi
                        </button>

                        <button
                            type="button"
                            @click="if (reportUnlocked) { activeTab = 'laporan'; }"
                            :disabled="! reportUnlocked"
                            :aria-disabled="! reportUnlocked"
                            :class="activeTab === 'laporan'
                                ? 'border-indigo-600 text-indigo-600'
                                : (reportUnlocked
                                    ? 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                    : 'cursor-not-allowed border-transparent text-gray-400')"
                            class="inline-flex items-center gap-1.5 whitespace-nowrap border-b-2 px-1 py-4 text-sm font-semibold transition"
                            title="{{ $canUnlockReport ? 'Buka tab Laporan' : 'Selesaikan simulasi dahulu untuk membuka tab Laporan' }}"
                        >
                            <span>3. Laporan</span>
                            <span x-show="! reportUnlocked" class="rounded bg-gray-200 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-600">
                                Terkunci
                            </span>
                        </button>
                    </nav>
                </div>

                <div x-show="! reportUnlocked" class="border-b border-amber-200 bg-amber-50 px-6 py-3 text-sm text-amber-800">
                    Tab <strong>Laporan</strong> masih terkunci. Selesaikan semua titik semak pada tab <strong>Simulasi</strong> terlebih dahulu untuk membuka tab Laporan secara automatik.
                </div>

                <div class="p-6">
                    {{-- Tab 1: Nota --}}
                    <section x-show="activeTab === 'nota'" x-cloak class="space-y-6">
                        @if ($experiment->intro_notes)
                            <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 p-5">
                                <h3 class="text-base font-semibold text-indigo-900">
                                    Nota Pengenalan Asas
                                </h3>
                                <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-800">
                                    {{ $experiment->intro_notes }}
                                </div>
                            </div>
                        @endif

                        <div class="rounded-lg border border-gray-200 bg-white p-5">
                            <h3 class="text-base font-semibold text-gray-900">
                                Nota Eksperimen {{ $experiment->code }}
                            </h3>
                            <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gray-700">
                                {{ $experiment->experiment_notes }}
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                @click="activeTab = 'simulasi'"
                                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Teruskan ke Simulasi &rarr;
                            </button>
                        </div>
                    </section>

                    {{-- Tab 2: Simulasi --}}
                    <section x-show="activeTab === 'simulasi'" x-cloak class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {{-- Kanvas 3D Three.js & Bacaan Semasa --}}
                            <div class="space-y-4 lg:col-span-8">
                                <div
                                    id="sciplay-simulation-canvas"
                                    x-ref="canvasHost"
                                    class="h-[320px] w-full overflow-hidden rounded-xl border border-slate-700 bg-slate-900 shadow-inner"
                                >
                                    <div class="flex h-full items-center justify-center p-6 text-center text-sm text-slate-300">
                                        Memuatkan simulasi 3D litar elektrik {{ $experiment->code }}...
                                    </div>
                                </div>

                                <div
                                    x-show="simulation?.warning"
                                    x-cloak
                                    class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800"
                                    x-text="simulation?.warning"
                                ></div>

                                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-900" x-text="simulation?.summary_text"></p>
                                        <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-800">
                                            Jumlah Voltan: <span x-text="(simulation?.total_voltage ?? 0).toFixed(1)"></span> V
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-3">
                                        <template x-for="bulb in (simulation?.bulbs || [])" :key="bulb.index">
                                            <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs">
                                                <span class="font-semibold text-gray-800" x-text="bulb.label"></span>
                                                <span
                                                    :class="bulb.is_lit ? 'bg-amber-100 text-amber-900' : 'bg-gray-100 text-gray-600'"
                                                    class="rounded-full px-2 py-0.5 font-semibold"
                                                    x-text="bulb.brightness_label + ' (' + bulb.voltage.toFixed(2) + 'V)'"
                                                ></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Panel Kawalan Komponen Litar --}}
                            <div class="space-y-4 rounded-xl border border-gray-200 bg-gray-50 p-5 lg:col-span-4">
                                <div>
                                    <h3 class="text-sm font-bold uppercase tracking-wide text-gray-800">
                                        Kawalan Komponen Litar
                                    </h3>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Fokus: {{ $simulationPreset['focus_variable'] ?? 'Litar Elektrik' }}
                                    </p>
                                </div>

                                {{-- Jenis Litar --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">Jenis Susunan Litar</label>
                                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="setCircuitType('series')"
                                            :disabled="! controls.allow_circuit_type"
                                            :class="circuitConfig.circuit_type === 'series' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300'"
                                            class="rounded-lg px-3 py-2 text-xs font-semibold transition disabled:opacity-60"
                                        >
                                            Litar Bersiri
                                        </button>
                                        <button
                                            type="button"
                                            @click="setCircuitType('parallel')"
                                            :disabled="! controls.allow_circuit_type"
                                            :class="circuitConfig.circuit_type === 'parallel' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300'"
                                            class="rounded-lg px-3 py-2 text-xs font-semibold transition disabled:opacity-60"
                                        >
                                            Litar Selari
                                        </button>
                                    </div>
                                </div>

                                {{-- Bilangan Sel Kering --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">
                                        Bilangan Sel Kering: <span class="text-indigo-700" x-text="circuitConfig.dry_cells"></span>
                                    </label>
                                    <div class="mt-1.5 grid grid-cols-3 gap-2">
                                        <template x-for="n in [1, 2, 3]" :key="'cell-' + n">
                                            <button
                                                type="button"
                                                @click="setDryCells(n)"
                                                :disabled="! controls.allow_dry_cells"
                                                :class="circuitConfig.dry_cells === n ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300'"
                                                class="rounded-lg px-2 py-1.5 text-xs font-semibold transition disabled:opacity-60"
                                                x-text="n + ' Sel'"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Bilangan Mentol --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">
                                        Bilangan Mentol: <span class="text-indigo-700" x-text="circuitConfig.bulbs"></span>
                                    </label>
                                    <div class="mt-1.5 grid grid-cols-3 gap-2">
                                        <template x-for="n in [1, 2, 3]" :key="'bulb-' + n">
                                            <button
                                                type="button"
                                                @click="setBulbs(n)"
                                                :disabled="! controls.allow_bulbs"
                                                :class="circuitConfig.bulbs === n ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-300'"
                                                class="rounded-lg px-2 py-1.5 text-xs font-semibold transition disabled:opacity-60"
                                                x-text="n + ' Mentol'"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Suis Utama --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700">Suis Utama</label>
                                    <button
                                        type="button"
                                        @click="toggleMainSwitch()"
                                        :class="circuitConfig.main_switch_closed ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-orange-500 text-white hover:bg-orange-600'"
                                        class="mt-1.5 w-full rounded-lg px-3 py-2 text-xs font-semibold transition"
                                        x-text="circuitConfig.main_switch_closed ? 'Suis Utama: TUTUP (Arus Mengalir)' : 'Suis Utama: BUKA (Litar Terputus)'"
                                    ></button>
                                </div>

                                {{-- Suis Cabang (E1.6) --}}
                                <div x-show="controls.allow_branch_switches" x-cloak class="space-y-2">
                                    <label class="block text-xs font-semibold text-gray-700">Suis Cabang (S1 &amp; S2)</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <template x-for="idx in [0, 1]" :key="'sw-' + idx">
                                            <button
                                                type="button"
                                                @click="toggleBranchSwitch(idx)"
                                                :class="circuitConfig.branch_switches[idx] ? 'bg-emerald-100 text-emerald-900 border-emerald-300' : 'bg-red-100 text-red-900 border-red-300'"
                                                class="rounded-lg border px-2 py-1.5 text-xs font-semibold"
                                                x-text="'Suis S' + (idx + 1) + ': ' + (circuitConfig.branch_switches[idx] ? 'Tutup' : 'Buka')"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Simulasi Litar Pintas (E1.6) --}}
                                <div x-show="controls.allow_short_circuit" x-cloak>
                                    <button
                                        type="button"
                                        @click="toggleShortCircuit()"
                                        :class="circuitConfig.short_circuit ? 'bg-red-600 text-white' : 'bg-white text-red-700 border border-red-300'"
                                        class="w-full rounded-lg px-3 py-2 text-xs font-semibold transition"
                                        x-text="circuitConfig.short_circuit ? 'Hentikan Simulasi Litar Pintas' : 'Uji Kesan Litar Pintas'"
                                    ></button>
                                </div>

                                <div class="border-t border-gray-200 pt-3">
                                    <button
                                        type="button"
                                        @click="recordAndSaveObservation()"
                                        :disabled="isBusy"
                                        class="w-full rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                                    >
                                        + Rekod ke Jadual Pemerhatian
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Jadual Pemerhatian Berstruktur --}}
                        <div class="rounded-xl border border-gray-200 bg-white p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-semibold text-gray-900">
                                    Jadual Pemerhatian Simulasi
                                </h3>
                                <span class="text-xs text-gray-500">
                                    Rekod tersimpan: <strong x-text="observationRows.length"></strong>
                                </span>
                            </div>

                            <div class="mt-3 overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-semibold text-gray-600">#</th>
                                            @foreach ($simulationPreset['observation_columns'] ?? [] as $column)
                                                <th class="px-3 py-2 text-left font-semibold text-gray-600">{{ $column }}</th>
                                            @endforeach
                                            <th class="px-3 py-2 text-right font-semibold text-gray-600">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <template x-if="observationRows.length === 0">
                                            <tr>
                                                <td colspan="6" class="px-3 py-4 text-center text-gray-500">
                                                    Belum ada rekod pemerhatian. Laraskan litar dan klik "+ Rekod ke Jadual Pemerhatian".
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-for="(row, rowIndex) in observationRows" :key="rowIndex">
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-gray-500" x-text="rowIndex + 1"></td>
                                                @if ($experiment->code === 'E1.6')
                                                    <td class="px-3 py-2" x-text="row.circuit_type"></td>
                                                    <td class="px-3 py-2" x-text="row.switch_state"></td>
                                                    <td class="px-3 py-2" x-text="row.bulb_1"></td>
                                                    <td class="px-3 py-2" x-text="row.bulb_2"></td>
                                                @elseif (in_array($experiment->code, ['E1.3', 'E1.5'], true))
                                                    <td class="px-3 py-2" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2" x-text="row.voltage_per_bulb"></td>
                                                    <td class="px-3 py-2 font-semibold text-indigo-700" x-text="row.brightness_label"></td>
                                                @elseif (in_array($experiment->code, ['E1.2', 'E1.4'], true))
                                                    <td class="px-3 py-2" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2" x-text="row.voltage_per_bulb"></td>
                                                    <td class="px-3 py-2 font-semibold text-indigo-700" x-text="row.brightness_label"></td>
                                                @else
                                                    <td class="px-3 py-2" x-text="row.circuit_type"></td>
                                                    <td class="px-3 py-2" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2 font-semibold text-indigo-700" x-text="row.brightness_label"></td>
                                                @endif
                                                <td class="px-3 py-2 text-right">
                                                    <button
                                                        type="button"
                                                        @click="removeObservation(rowIndex)"
                                                        class="text-red-600 hover:text-red-800"
                                                    >
                                                        Padam
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Langkah Simulasi, Titik Semak & Petunjuk 3 Tahap --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-semibold text-gray-900">
                                    Langkah Simulasi, Titik Semak &amp; Petunjuk 3 Tahap
                                </h3>
                                <div class="flex items-center gap-3 text-xs font-semibold">
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">
                                        Titik Semak Selesai: <span x-text="completedSteps"></span> / <span x-text="totalSteps"></span>
                                    </span>
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-800">
                                        Petunjuk Digunakan: <span x-text="totalHintsUsed"></span>
                                    </span>
                                </div>
                            </div>

                            @foreach ($steps as $step)
                                @php
                                    $cpCode = $step['checkpoint']['code'] ?? ('STEP-'.$loop->iteration);
                                    $stepNum = (int) ($step['step'] ?? $loop->iteration);
                                @endphp
                                <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-sm font-bold text-gray-900">
                                            Langkah {{ $stepNum }}: {{ $step['title'] ?? '' }}
                                        </h4>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-800">
                                                {{ $cpCode }}
                                            </span>
                                            <span
                                                x-show="isCheckpointCompleted('{{ $cpCode }}')"
                                                x-cloak
                                                class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800"
                                            >
                                                Selesai &check;
                                            </span>
                                        </div>
                                    </div>

                                    <p class="mt-2 text-sm text-gray-700">
                                        {{ $step['instruction'] ?? '' }}
                                    </p>

                                    @if (! empty($step['checkpoint']['prompt']))
                                        <p class="mt-2 text-xs font-semibold text-indigo-900">
                                            Soalan Titik Semak: {{ $step['checkpoint']['prompt'] }}
                                        </p>
                                    @endif

                                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                        <input
                                            type="text"
                                            x-model="checkpointAnswers['{{ $cpCode }}']"
                                            placeholder="Taip pemerhatian atau jawapan kamu di sini..."
                                            class="block w-full rounded-lg border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                        <button
                                            type="button"
                                            @click="checkCheckpoint({{ $stepNum }}, '{{ $cpCode }}')"
                                            :disabled="isBusy"
                                            class="inline-flex shrink-0 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                        >
                                            Semak Titik Semak
                                        </button>
                                    </div>

                                    <div
                                        x-show="checkpointFeedback['{{ $cpCode }}']"
                                        x-cloak
                                        :class="checkpointFeedback['{{ $cpCode }}']?.is_correct ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900'"
                                        class="mt-2 rounded-lg border px-3 py-2 text-xs font-medium"
                                        x-text="checkpointFeedback['{{ $cpCode }}']?.message"
                                    ></div>

                                    {{-- Petunjuk 3 Tahap --}}
                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-semibold uppercase text-gray-500">Petunjuk:</span>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 1)"
                                            class="rounded-md border border-blue-200 bg-white px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50"
                                        >
                                            Tahap 1 (Umum)
                                        </button>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 2)"
                                            class="rounded-md border border-amber-200 bg-white px-2.5 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-50"
                                        >
                                            Tahap 2 (Konsep)
                                        </button>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 3)"
                                            class="rounded-md border border-emerald-200 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                                        >
                                            Tahap 3 (Langkah Jelas)
                                        </button>
                                    </div>

                                    <div x-show="openedHints['{{ $cpCode }}']" x-cloak class="mt-3 space-y-2 text-xs text-gray-700">
                                        <template x-for="[level, hint] in Object.entries(openedHints['{{ $cpCode }}'] || {})" :key="level">
                                            <div class="rounded-lg border border-indigo-100 bg-white p-2.5">
                                                <strong class="text-indigo-800" x-text="hint.tier_label + ':'"></strong>
                                                <span x-text="hint.hint_text"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            @endforeach

                            <div x-show="reportUnlocked" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                                <span>Semua syarat simulasi dipenuhi! Tab <strong>Laporan</strong> kini dibuka.</span>
                                <button
                                    type="button"
                                    @click="activeTab = 'laporan'"
                                    class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800"
                                >
                                    Buka Tab Laporan &rarr;
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- Tab 3: Laporan --}}
                    <section x-show="activeTab === 'laporan'" x-cloak>
                        <div x-show="reportUnlocked" class="space-y-6">
                            <div class="flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    Simulasi selesai! Lengkapkan dan hantar <strong>{{ $experiment->isShortReport() ? 'Laporan Ringkas' : 'Laporan Penuh' }}</strong> eksperimen {{ $experiment->code }}.
                                </div>
                                @if ($report && $canExportPdf)
                                    <a
                                        href="{{ route('modul1.experiments.report.export', $experiment->code) }}"
                                        target="_blank"
                                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800"
                                    >
                                        Cetak / Eksport PDF
                                    </a>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('modul1.experiments.report.store', $experiment->code) }}" class="space-y-5 rounded-lg border border-gray-200 bg-white p-6">
                                @csrf

                                <h3 class="text-base font-semibold text-gray-900">
                                    Ruangan Laporan Eksperimen {{ $experiment->code }}
                                </h3>

                                @if ($experiment->isFullReport())
                                    <div>
                                        <label for="hypothesis" class="block text-sm font-medium text-gray-700">Hipotesis</label>
                                        <textarea
                                            id="hypothesis"
                                            name="hypothesis"
                                            rows="3"
                                            required
                                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            placeholder="Contoh: Semakin bertambah..., semakin..."
                                        >{{ old('hypothesis', $report?->hypothesis) }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                        <div>
                                            <label for="var_manipulated" class="block text-sm font-medium text-gray-700">Pemboleh Ubah Dimanipulasi</label>
                                            <input
                                                id="var_manipulated"
                                                name="var_manipulated"
                                                type="text"
                                                required
                                                value="{{ old('var_manipulated', $report?->var_manipulated) }}"
                                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                        </div>
                                        <div>
                                            <label for="var_responding" class="block text-sm font-medium text-gray-700">Pemboleh Ubah Bergerak Balas</label>
                                            <input
                                                id="var_responding"
                                                name="var_responding"
                                                type="text"
                                                required
                                                value="{{ old('var_responding', $report?->var_responding) }}"
                                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                        </div>
                                        <div>
                                            <label for="var_fixed" class="block text-sm font-medium text-gray-700">Pemboleh Ubah Dimalarkan</label>
                                            <input
                                                id="var_fixed"
                                                name="var_fixed"
                                                type="text"
                                                required
                                                value="{{ old('var_fixed', $report?->var_fixed) }}"
                                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                        </div>
                                    </div>
                                @else
                                    <div class="space-y-3">
                                        <h4 class="text-sm font-semibold text-gray-800">Jadual Pemerhatian Suis dan Nyalaan Mentol</h4>
                                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                                <thead class="bg-gray-50">
                                                    <tr>
                                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">Keadaan Suis</th>
                                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">Keadaan Mentol 1</th>
                                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-600">Keadaan Mentol 2</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200 bg-white">
                                                    @foreach ($switchTable as $index => $row)
                                                        <tr>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][condition]"
                                                                    value="{{ $row['condition'] ?? '' }}"
                                                                    required
                                                                    class="w-full rounded border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                                >
                                                            </td>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][bulb_1]"
                                                                    value="{{ $row['bulb_1'] ?? '' }}"
                                                                    placeholder="Menyala / Padam"
                                                                    required
                                                                    class="w-full rounded border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                                >
                                                            </td>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][bulb_2]"
                                                                    value="{{ $row['bulb_2'] ?? '' }}"
                                                                    placeholder="Menyala / Padam"
                                                                    required
                                                                    class="w-full rounded border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                                >
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <h4 class="text-sm font-semibold text-gray-800">Soalan Litar Pintas &amp; KBAT</h4>
                                        <div>
                                            <label for="kbat_1" class="block text-sm font-medium text-gray-700">
                                                1. Mengapakah mentol lain masih menyala apabila satu suis cabang dibuka dalam litar selari?
                                            </label>
                                            <textarea
                                                id="kbat_1"
                                                name="answers_json[kbat_answers][kbat_1]"
                                                rows="2"
                                                required
                                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >{{ $kbatAnswers['kbat_1'] ?? '' }}</textarea>
                                        </div>
                                        <div>
                                            <label for="kbat_2" class="block text-sm font-medium text-gray-700">
                                                2. Mengapakah peralatan elektrik di rumah dipasang secara litar selari dan apakah bahaya litar pintas?
                                            </label>
                                            <textarea
                                                id="kbat_2"
                                                name="answers_json[kbat_answers][kbat_2]"
                                                rows="2"
                                                required
                                                class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >{{ $kbatAnswers['kbat_2'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                @endif

                                <div>
                                    <label for="conclusion" class="block text-sm font-medium text-gray-700">
                                        {{ $experiment->isShortReport() ? 'Kesimpulan / Inferens' : 'Kesimpulan' }}
                                    </label>
                                    <textarea
                                        id="conclusion"
                                        name="conclusion"
                                        rows="3"
                                        required
                                        class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        placeholder="Tuliskan kesimpulan berdasarkan pemerhatian eksperimen kamu..."
                                    >{{ old('conclusion', $report?->conclusion) }}</textarea>
                                </div>

                                <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                    >
                                        Hantar Laporan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div x-show="! reportUnlocked" class="rounded-lg border border-gray-200 bg-gray-50 p-6 text-center text-sm text-gray-600">
                            Tab Laporan terkunci sehingga semua titik semak simulasi selesai.
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
