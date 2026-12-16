<x-app-layout>
    @php
        $statusBadge = match ($attemptStatus) {
            'completed' => ['label' => 'Selesai', 'classes' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'in_progress' => ['label' => 'Sedang Dibuat', 'classes' => 'bg-amber-100 text-amber-900 border-amber-200'],
            default => ['label' => 'Belum Mula', 'classes' => 'bg-sky-100 text-sky-800 border-sky-200'],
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
        $discussionAnswer = old('answers_json.discussion', $savedAnswers['discussion'] ?? '');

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
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <a
                    href="{{ route('modul1.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-3.5 py-1 text-xs font-extrabold text-sky-800 transition hover:bg-sky-200"
                >
                    <span>&larr;</span>
                    <span>Kembali ke Modul 1</span>
                </a>
                <h1 class="text-xl font-bold leading-tight text-slate-900 sm:text-2xl">
                    <span class="text-sky-600">{{ $experiment->code }}:</span> {{ $experiment->title }}
                </h1>
                <p class="text-xs font-bold text-slate-500">
                    Standard Pembelajaran: SP {{ $experiment->sp_code }} &bull;
                    {{ $experiment->isShortReport() ? 'Templat Laporan Ringkas' : 'Templat Laporan Penuh' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($report?->confirmed_tp)
                    <span class="inline-flex items-center rounded-full bg-gradient-to-r from-amber-400 to-orange-500 px-3.5 py-1.5 text-xs font-extrabold text-white shadow-sm">
                        TP Disahkan: TP {{ $report->confirmed_tp }}
                    </span>
                @elseif ($report?->suggested_tp)
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3.5 py-1.5 text-xs font-extrabold text-amber-900">
                        Cadangan TP: TP {{ $report->suggested_tp }}
                    </span>
                @endif
                <span class="inline-flex items-center rounded-full border px-3.5 py-1.5 text-xs font-extrabold {{ $statusBadge['classes'] }}">
                    {{ $statusBadge['label'] }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="sciplayExperimentWorkspace(@js($workspacePayload))">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-bold text-emerald-800 shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-bold text-amber-900 shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div x-show="savingMessage" x-cloak class="rounded-2xl border-2 border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-bold text-emerald-800 shadow-sm" x-text="savingMessage"></div>
            <div x-show="errorMessage" x-cloak class="rounded-2xl border-2 border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-bold text-amber-900 shadow-sm" x-text="errorMessage"></div>

            @if ($errors->any())
                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900 shadow-sm">
                    <p class="font-bold">Jom lengkapkan maklumat berikut sebelum menghantar laporan:</p>
                    <ul class="mt-1.5 list-disc space-y-0.5 ps-5 font-medium">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-3xl border-2 border-sky-100 bg-white shadow-md">
                {{-- 3 Tab Utama --}}
                <div class="border-b-2 border-sky-100 bg-sky-50/70 p-3 sm:px-6">
                    <nav class="grid grid-cols-3 gap-2 sm:flex sm:gap-3" aria-label="Tab Eksperimen">
                        <button
                            type="button"
                            @click="activeTab = 'nota'"
                            :class="activeTab === 'nota'
                                ? 'bg-sky-500 text-white shadow-md'
                                : 'bg-white text-slate-700 hover:bg-sky-100/80 border border-sky-200'"
                            class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-extrabold transition"
                        >
                            <span>1. Nota</span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'simulasi'"
                            :class="activeTab === 'simulasi'
                                ? 'bg-sky-500 text-white shadow-md'
                                : 'bg-white text-slate-700 hover:bg-sky-100/80 border border-sky-200'"
                            class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-extrabold transition"
                        >
                            <span>2. Simulasi</span>
                        </button>

                        <button
                            type="button"
                            @click="if (reportUnlocked) { activeTab = 'laporan'; }"
                            :disabled="! reportUnlocked"
                            :aria-disabled="! reportUnlocked"
                            :class="activeTab === 'laporan'
                                ? 'bg-emerald-500 text-white shadow-md'
                                : (reportUnlocked
                                    ? 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 border border-emerald-300'
                                    : 'cursor-not-allowed bg-slate-100 text-slate-400 border border-slate-200')"
                            class="flex items-center justify-center gap-2 rounded-2xl px-4 py-3 text-sm font-extrabold transition"
                            title="{{ $canUnlockReport ? 'Buka tab Laporan' : 'Selesaikan simulasi dahulu untuk membuka tab Laporan' }}"
                        >
                            <span>3. Laporan</span>
                            <span x-show="! reportUnlocked" class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-extrabold uppercase text-slate-600">
                                Terkunci
                            </span>
                        </button>
                    </nav>
                </div>

                <div x-show="! reportUnlocked" class="border-b border-amber-200 bg-amber-50/90 px-6 py-3 text-sm font-semibold text-amber-900">
                    Tab <strong>Laporan</strong> masih terkunci. Lengkapkan langkah dan titik semak pada tab <strong>Simulasi</strong> untuk membuka tab Laporan secara automatik!
                </div>

                <div class="p-5 sm:p-8">
                    {{-- TAB 1: NOTA --}}
                    <section x-show="activeTab === 'nota'" x-cloak class="space-y-6">
                        @if ($experiment->intro_notes)
                            <div class="rounded-3xl border-2 border-sky-200 bg-sky-50/70 p-6">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-2xl bg-sky-500 text-sm font-extrabold text-white">
                                        i
                                    </span>
                                    <h2 class="text-lg font-bold text-sky-900">
                                        Nota Pengenalan Asas Litar Elektrik
                                    </h2>
                                </div>
                                <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700 sm:text-base">
                                    {{ $experiment->intro_notes }}
                                </div>
                            </div>
                        @endif

                        <div class="rounded-3xl border-2 border-amber-200 bg-amber-50/40 p-6">
                            <h2 class="text-lg font-bold text-slate-900">
                                Panduan Eksperimen {{ $experiment->code }}
                            </h2>
                            <div class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 sm:text-base">
                                {{ $experiment->experiment_notes }}
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button
                                type="button"
                                @click="activeTab = 'simulasi'"
                                class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-7 py-3.5 text-base font-extrabold text-white shadow-md transition hover:from-amber-500 hover:to-orange-600"
                            >
                                <span>Mula Simulasi Sekarang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                        </div>
                    </section>

                    {{-- TAB 2: SIMULASI --}}
                    <section x-show="activeTab === 'simulasi'" x-cloak class="space-y-7">
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {{-- Papan Simulasi 3D Three.js & Bacaan --}}
                            <div class="space-y-4 lg:col-span-8">
                                <div
                                    id="sciplay-simulation-canvas"
                                    x-ref="canvasHost"
                                    class="h-[340px] w-full overflow-hidden rounded-3xl border-2 border-sky-200 bg-slate-900 shadow-inner"
                                >
                                    <div class="flex h-full items-center justify-center p-6 text-center text-sm font-semibold text-sky-200">
                                        Memuatkan papan simulasi 3D litar elektrik {{ $experiment->code }}...
                                    </div>
                                </div>

                                <div
                                    x-show="simulation?.warning"
                                    x-cloak
                                    class="rounded-2xl border-2 border-red-300 bg-red-50 px-4 py-3 text-sm font-bold text-red-800"
                                    x-text="simulation?.warning"
                                ></div>

                                <div class="rounded-2xl border-2 border-sky-100 bg-sky-50/60 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900" x-text="simulation?.summary_text"></p>
                                        <span class="rounded-full bg-amber-100 px-3.5 py-1 text-xs font-extrabold text-amber-900">
                                            Jumlah Voltan: <span x-text="(simulation?.total_voltage ?? 0).toFixed(1)"></span> V
                                        </span>
                                    </div>

                                    <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                        <template x-for="bulb in (simulation?.bulbs || [])" :key="bulb.index">
                                            <div class="flex items-center justify-between rounded-2xl border border-sky-200 bg-white px-3.5 py-2.5 text-xs shadow-sm">
                                                <span class="font-extrabold text-slate-800" x-text="bulb.label"></span>
                                                <span
                                                    :class="bulb.is_lit ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600'"
                                                    class="rounded-full px-2.5 py-0.5 font-extrabold"
                                                    x-text="bulb.brightness_label + ' (' + bulb.voltage.toFixed(2) + 'V)'"
                                                ></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Panel Kawalan Komponen Asas --}}
                            <div class="space-y-4 rounded-3xl border-2 border-sky-100 bg-sky-50/60 p-5 lg:col-span-4">
                                <div>
                                    <h2 class="text-base font-bold text-sky-950">
                                        Kawalan Komponen Litar
                                    </h2>
                                    <p class="mt-0.5 text-xs font-semibold text-sky-700">
                                        Fokus: {{ $simulationPreset['focus_variable'] ?? 'Litar Elektrik' }}
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide text-slate-600">Jenis Litar</label>
                                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="setCircuitType('series')"
                                            :disabled="! controls.allow_circuit_type"
                                            :class="circuitConfig.circuit_type === 'series' ? 'bg-sky-500 text-white shadow-sm' : 'bg-white text-slate-700 border border-sky-200'"
                                            class="rounded-xl px-3 py-2.5 text-xs font-extrabold transition disabled:opacity-60"
                                        >
                                            Litar Bersiri
                                        </button>
                                        <button
                                            type="button"
                                            @click="setCircuitType('parallel')"
                                            :disabled="! controls.allow_circuit_type"
                                            :class="circuitConfig.circuit_type === 'parallel' ? 'bg-sky-500 text-white shadow-sm' : 'bg-white text-slate-700 border border-sky-200'"
                                            class="rounded-xl px-3 py-2.5 text-xs font-extrabold transition disabled:opacity-60"
                                        >
                                            Litar Selari
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide text-slate-600">
                                        Bilangan Sel Kering: <span class="text-sky-700" x-text="circuitConfig.dry_cells"></span>
                                    </label>
                                    <div class="mt-1.5 grid grid-cols-3 gap-2">
                                        <template x-for="n in [1, 2, 3]" :key="'cell-' + n">
                                            <button
                                                type="button"
                                                @click="setDryCells(n)"
                                                :disabled="! controls.allow_dry_cells"
                                                :class="circuitConfig.dry_cells === n ? 'bg-sky-500 text-white shadow-sm' : 'bg-white text-slate-700 border border-sky-200'"
                                                class="rounded-xl px-2 py-2 text-xs font-extrabold transition disabled:opacity-60"
                                                x-text="n + ' Sel'"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide text-slate-600">
                                        Bilangan Mentol: <span class="text-sky-700" x-text="circuitConfig.bulbs"></span>
                                    </label>
                                    <div class="mt-1.5 grid grid-cols-3 gap-2">
                                        <template x-for="n in [1, 2, 3]" :key="'bulb-' + n">
                                            <button
                                                type="button"
                                                @click="setBulbs(n)"
                                                :disabled="! controls.allow_bulbs"
                                                :class="circuitConfig.bulbs === n ? 'bg-sky-500 text-white shadow-sm' : 'bg-white text-slate-700 border border-sky-200'"
                                                class="rounded-xl px-2 py-2 text-xs font-extrabold transition disabled:opacity-60"
                                                x-text="n + ' Mentol'"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-extrabold uppercase tracking-wide text-slate-600">Suis Utama</label>
                                    <button
                                        type="button"
                                        @click="toggleMainSwitch()"
                                        :class="circuitConfig.main_switch_closed ? 'bg-emerald-500 text-white hover:bg-emerald-600' : 'bg-amber-500 text-white hover:bg-amber-600'"
                                        class="mt-1.5 w-full rounded-xl px-3 py-2.5 text-xs font-extrabold shadow-sm transition"
                                        x-text="circuitConfig.main_switch_closed ? 'Suis Utama: TUTUP (Hidup)' : 'Suis Utama: BUKA (Padam)'"
                                    ></button>
                                </div>

                                <div x-show="controls.allow_branch_switches" x-cloak class="space-y-1.5">
                                    <label class="block text-xs font-extrabold uppercase tracking-wide text-slate-600">Suis Cabang (S1 &amp; S2)</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <template x-for="idx in [0, 1]" :key="'sw-' + idx">
                                            <button
                                                type="button"
                                                @click="toggleBranchSwitch(idx)"
                                                :class="circuitConfig.branch_switches[idx] ? 'bg-emerald-100 text-emerald-900 border-emerald-300' : 'bg-amber-100 text-amber-900 border-amber-300'"
                                                class="rounded-xl border px-2 py-2 text-xs font-extrabold"
                                                x-text="'Suis S' + (idx + 1) + ': ' + (circuitConfig.branch_switches[idx] ? 'Tutup' : 'Buka')"
                                            ></button>
                                        </template>
                                    </div>
                                </div>

                                <div x-show="controls.allow_short_circuit" x-cloak>
                                    <button
                                        type="button"
                                        @click="toggleShortCircuit()"
                                        :class="circuitConfig.short_circuit ? 'bg-red-500 text-white' : 'bg-white text-red-700 border border-red-300'"
                                        class="w-full rounded-xl px-3 py-2 text-xs font-extrabold transition"
                                        x-text="circuitConfig.short_circuit ? 'Hentikan Ujian Litar Pintas' : 'Uji Kesan Litar Pintas'"
                                    ></button>
                                </div>

                                <div class="border-t border-sky-200 pt-3">
                                    <button
                                        type="button"
                                        @click="recordAndSaveObservation()"
                                        :disabled="isBusy"
                                        class="w-full rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-4 py-3 text-xs font-extrabold text-white shadow-md transition hover:from-amber-500 hover:to-orange-600 disabled:opacity-50"
                                    >
                                        + Rekod ke Jadual Pemerhatian
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Jadual Pemerhatian Interaktif --}}
                        <div class="rounded-3xl border-2 border-sky-100 bg-white p-5 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-slate-900">
                                    Jadual Pemerhatian Simulasi
                                </h3>
                                <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-extrabold text-sky-800">
                                    Rekod Tersimpan: <span x-text="observationRows.length"></span>
                                </span>
                            </div>

                            <div class="mt-3 overflow-x-auto">
                                <table class="min-w-full divide-y divide-sky-100 text-xs">
                                    <thead class="bg-sky-50">
                                        <tr>
                                            <th class="px-3 py-2.5 text-left font-extrabold text-sky-900">#</th>
                                            @foreach ($simulationPreset['observation_columns'] ?? [] as $column)
                                                <th class="px-3 py-2.5 text-left font-extrabold text-sky-900">{{ $column }}</th>
                                            @endforeach
                                            <th class="px-3 py-2.5 text-right font-extrabold text-sky-900">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-sky-100">
                                        <template x-if="observationRows.length === 0">
                                            <tr>
                                                <td colspan="6" class="px-3 py-5 text-center font-medium text-slate-500">
                                                    Belum ada rekod pemerhatian. Laraskan litar di atas dan klik <strong>"+ Rekod ke Jadual Pemerhatian"</strong>!
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-for="(row, rowIndex) in observationRows" :key="rowIndex">
                                            <tr class="hover:bg-sky-50/40">
                                                <td class="px-3 py-2.5 font-bold text-slate-500" x-text="rowIndex + 1"></td>
                                                @if ($experiment->code === 'E1.6')
                                                    <td class="px-3 py-2.5 font-semibold" x-text="row.circuit_type"></td>
                                                    <td class="px-3 py-2.5" x-text="row.switch_state"></td>
                                                    <td class="px-3 py-2.5 font-bold text-sky-800" x-text="row.bulb_1"></td>
                                                    <td class="px-3 py-2.5 font-bold text-sky-800" x-text="row.bulb_2"></td>
                                                @elseif (in_array($experiment->code, ['E1.3', 'E1.5'], true))
                                                    <td class="px-3 py-2.5 font-semibold" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2.5" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2.5" x-text="row.voltage_per_bulb"></td>
                                                    <td class="px-3 py-2.5 font-extrabold text-amber-700" x-text="row.brightness_label"></td>
                                                @elseif (in_array($experiment->code, ['E1.2', 'E1.4'], true))
                                                    <td class="px-3 py-2.5 font-semibold" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2.5" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2.5" x-text="row.voltage_per_bulb"></td>
                                                    <td class="px-3 py-2.5 font-extrabold text-amber-700" x-text="row.brightness_label"></td>
                                                @else
                                                    <td class="px-3 py-2.5 font-semibold" x-text="row.circuit_type"></td>
                                                    <td class="px-3 py-2.5" x-text="row.dry_cells"></td>
                                                    <td class="px-3 py-2.5" x-text="row.bulbs"></td>
                                                    <td class="px-3 py-2.5 font-extrabold text-amber-700" x-text="row.brightness_label"></td>
                                                @endif
                                                <td class="px-3 py-2.5 text-right">
                                                    <button
                                                        type="button"
                                                        @click="removeObservation(rowIndex)"
                                                        class="font-bold text-red-500 hover:text-red-700"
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

                        {{-- Titik Semak & Petunjuk 3 Tahap --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-base font-bold text-slate-900">
                                    Langkah Simulasi, Titik Semak &amp; Petunjuk 3 Tahap
                                </h3>
                                <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold">
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">
                                        Titik Semak Selesai: <span x-text="completedSteps"></span> / <span x-text="totalSteps"></span>
                                    </span>
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-900">
                                        Petunjuk Digunakan: <span x-text="totalHintsUsed"></span>
                                    </span>
                                </div>
                            </div>

                            @foreach ($steps as $step)
                                @php
                                    $cpCode = $step['checkpoint']['code'] ?? ('STEP-'.$loop->iteration);
                                    $stepNum = (int) ($step['step'] ?? $loop->iteration);
                                @endphp
                                <div class="rounded-2xl border-2 border-sky-100 bg-sky-50/40 p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-base font-bold text-slate-900">
                                            Langkah {{ $stepNum }}: {{ $step['title'] ?? '' }}
                                        </h4>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-xl bg-sky-100 px-2.5 py-1 text-xs font-extrabold text-sky-800">
                                                {{ $cpCode }}
                                            </span>
                                            <span
                                                x-show="isCheckpointCompleted('{{ $cpCode }}')"
                                                x-cloak
                                                class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800"
                                            >
                                                Selesai &check;
                                            </span>
                                        </div>
                                    </div>

                                    <p class="mt-2 text-sm leading-relaxed text-slate-700">
                                        {{ $step['instruction'] ?? '' }}
                                    </p>

                                    @if (! empty($step['checkpoint']['prompt']))
                                        <p class="mt-2.5 text-xs font-extrabold text-sky-900">
                                            Soalan Titik Semak: {{ $step['checkpoint']['prompt'] }}
                                        </p>
                                    @endif

                                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                        <input
                                            type="text"
                                            x-model="checkpointAnswers['{{ $cpCode }}']"
                                            placeholder="Taip pemerhatian atau jawapan kamu di sini..."
                                            class="block w-full rounded-xl border-sky-200 bg-white text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >
                                        <button
                                            type="button"
                                            @click="checkCheckpoint({{ $stepNum }}, '{{ $cpCode }}')"
                                            :disabled="isBusy"
                                            class="inline-flex shrink-0 items-center justify-center rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:from-amber-500 hover:to-orange-600 disabled:opacity-50"
                                        >
                                            Semak Jawapan
                                        </button>
                                    </div>

                                    <div
                                        x-show="checkpointFeedback['{{ $cpCode }}']"
                                        x-cloak
                                        :class="checkpointFeedback['{{ $cpCode }}']?.is_correct ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-900'"
                                        class="mt-2.5 rounded-xl border-2 px-4 py-2.5 text-xs font-bold"
                                        x-text="checkpointFeedback['{{ $cpCode }}']?.message"
                                    ></div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-extrabold text-slate-500">Perlukan petunjuk?</span>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 1)"
                                            class="rounded-xl border border-sky-200 bg-white px-3 py-1.5 text-xs font-bold text-sky-800 transition hover:bg-sky-100"
                                        >
                                            Tahap 1
                                        </button>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 2)"
                                            class="rounded-xl border border-amber-200 bg-white px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-50"
                                        >
                                            Tahap 2
                                        </button>
                                        <button
                                            type="button"
                                            @click="requestTierHint('{{ $cpCode }}', 3)"
                                            class="rounded-xl border border-emerald-200 bg-white px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-50"
                                        >
                                            Tahap 3
                                        </button>
                                    </div>

                                    <div x-show="openedHints['{{ $cpCode }}']" x-cloak class="mt-3 space-y-2 text-xs text-slate-700">
                                        <template x-for="[level, hint] in Object.entries(openedHints['{{ $cpCode }}'] || {})" :key="level">
                                            <div class="rounded-xl border border-sky-200 bg-white p-3 shadow-sm">
                                                <strong class="text-sky-800" x-text="hint.tier_label + ':'"></strong>
                                                <span x-text="hint.hint_text"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            @endforeach

                            <div x-show="reportUnlocked" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-emerald-300 bg-emerald-50 p-5 text-sm font-bold text-emerald-900">
                                <span>Tahniah! Semua syarat simulasi selesai — Tab <strong>Laporan</strong> kini terbuka!</span>
                                <button
                                    type="button"
                                    @click="activeTab = 'laporan'"
                                    class="rounded-2xl bg-emerald-500 px-5 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-600"
                                >
                                    Buka Tab Laporan &rarr;
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- TAB 3: LAPORAN --}}
                    <section x-show="activeTab === 'laporan'" x-cloak>
                        <div x-show="reportUnlocked" class="space-y-6">
                            <div class="flex flex-col gap-3 rounded-2xl border-2 border-emerald-200 bg-emerald-50 p-5 text-sm font-semibold text-emerald-900 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    Syabas! Lengkapkan dan hantar <strong>{{ $experiment->isShortReport() ? 'Laporan Ringkas' : 'Laporan Penuh' }}</strong> eksperimen {{ $experiment->code }} untuk mendapatkan cadangan Tahap Penguasaan (TP).
                                </div>
                                @if ($report && $canExportPdf)
                                    <a
                                        href="{{ route('modul1.experiments.report.export', $experiment->code) }}"
                                        target="_blank"
                                        class="inline-flex shrink-0 items-center justify-center rounded-2xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-700"
                                    >
                                        Cetak / Eksport PDF
                                    </a>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('modul1.experiments.report.store', $experiment->code) }}" class="space-y-5 rounded-3xl border-2 border-sky-100 bg-white p-6 shadow-sm">
                                @csrf

                                <h3 class="text-lg font-bold text-slate-900">
                                    Ruangan Laporan Eksperimen {{ $experiment->code }}
                                </h3>

                                @if ($experiment->isFullReport())
                                    <div>
                                        <label for="hypothesis" class="block text-sm font-bold text-slate-700">1. Hipotesis</label>
                                        <textarea
                                            id="hypothesis"
                                            name="hypothesis"
                                            rows="3"
                                            required
                                            class="mt-1.5 block w-full rounded-2xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            placeholder="Contoh: Semakin bertambah..., semakin..."
                                        >{{ old('hypothesis', $report?->hypothesis) }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4 rounded-2xl bg-sky-50/60 p-4 md:grid-cols-3">
                                        <div>
                                            <label for="var_manipulated" class="block text-xs font-extrabold uppercase text-sky-900">Pemboleh Ubah Dimanipulasi</label>
                                            <input
                                                id="var_manipulated"
                                                name="var_manipulated"
                                                type="text"
                                                required
                                                value="{{ old('var_manipulated', $report?->var_manipulated) }}"
                                                class="mt-1.5 block w-full rounded-xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            >
                                        </div>
                                        <div>
                                            <label for="var_responding" class="block text-xs font-extrabold uppercase text-sky-900">Pemboleh Ubah Bergerak Balas</label>
                                            <input
                                                id="var_responding"
                                                name="var_responding"
                                                type="text"
                                                required
                                                value="{{ old('var_responding', $report?->var_responding) }}"
                                                class="mt-1.5 block w-full rounded-xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            >
                                        </div>
                                        <div>
                                            <label for="var_fixed" class="block text-xs font-extrabold uppercase text-sky-900">Pemboleh Ubah Dimalarkan</label>
                                            <input
                                                id="var_fixed"
                                                name="var_fixed"
                                                type="text"
                                                required
                                                value="{{ old('var_fixed', $report?->var_fixed) }}"
                                                class="mt-1.5 block w-full rounded-xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label for="discussion" class="block text-sm font-bold text-slate-700">Soalan Perbincangan (Pilihan)</label>
                                        <textarea
                                            id="discussion"
                                            name="answers_json[discussion]"
                                            rows="2"
                                            class="mt-1.5 block w-full rounded-2xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            placeholder="Terangkan sebab perubahan kecerahan mentol berdasarkan pemerhatian simulasi kamu..."
                                        >{{ $discussionAnswer }}</textarea>
                                    </div>
                                @else
                                    <div class="space-y-3">
                                        <h4 class="text-sm font-bold text-slate-800">Jadual Pemerhatian Suis dan Nyalaan Mentol</h4>
                                        <div class="overflow-x-auto rounded-2xl border border-sky-200">
                                            <table class="min-w-full divide-y divide-sky-100 text-sm">
                                                <thead class="bg-sky-50">
                                                    <tr>
                                                        <th class="px-4 py-2.5 text-left text-xs font-extrabold text-sky-900">Keadaan Suis</th>
                                                        <th class="px-4 py-2.5 text-left text-xs font-extrabold text-sky-900">Keadaan Mentol 1</th>
                                                        <th class="px-4 py-2.5 text-left text-xs font-extrabold text-sky-900">Keadaan Mentol 2</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-sky-100 bg-white">
                                                    @foreach ($switchTable as $index => $row)
                                                        <tr>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][condition]"
                                                                    value="{{ $row['condition'] ?? '' }}"
                                                                    required
                                                                    class="w-full rounded-xl border-sky-200 text-xs shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                                                >
                                                            </td>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][bulb_1]"
                                                                    value="{{ $row['bulb_1'] ?? '' }}"
                                                                    placeholder="Menyala / Padam"
                                                                    required
                                                                    class="w-full rounded-xl border-sky-200 text-xs shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                                                >
                                                            </td>
                                                            <td class="px-4 py-2">
                                                                <input
                                                                    type="text"
                                                                    name="answers_json[switch_table][{{ $index }}][bulb_2]"
                                                                    value="{{ $row['bulb_2'] ?? '' }}"
                                                                    placeholder="Menyala / Padam"
                                                                    required
                                                                    class="w-full rounded-xl border-sky-200 text-xs shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                                                >
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="space-y-3 rounded-2xl bg-sky-50/60 p-4">
                                        <h4 class="text-sm font-bold text-sky-950">Soalan Litar Pintas &amp; KBAT</h4>
                                        <div>
                                            <label for="kbat_1" class="block text-sm font-bold text-slate-700">
                                                1. Mengapakah mentol lain masih menyala apabila satu suis cabang dibuka dalam litar selari?
                                            </label>
                                            <textarea
                                                id="kbat_1"
                                                name="answers_json[kbat_answers][kbat_1]"
                                                rows="2"
                                                required
                                                class="mt-1.5 block w-full rounded-xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            >{{ $kbatAnswers['kbat_1'] ?? '' }}</textarea>
                                        </div>
                                        <div>
                                            <label for="kbat_2" class="block text-sm font-bold text-slate-700">
                                                2. Mengapakah peralatan elektrik di rumah dipasang secara litar selari dan apakah bahaya litar pintas?
                                            </label>
                                            <textarea
                                                id="kbat_2"
                                                name="answers_json[kbat_answers][kbat_2]"
                                                rows="2"
                                                required
                                                class="mt-1.5 block w-full rounded-xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                            >{{ $kbatAnswers['kbat_2'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                @endif

                                <div>
                                    <label for="conclusion" class="block text-sm font-bold text-slate-700">
                                        {{ $experiment->isShortReport() ? 'Kesimpulan / Inferens' : 'Kesimpulan' }}
                                    </label>
                                    <textarea
                                        id="conclusion"
                                        name="conclusion"
                                        rows="3"
                                        required
                                        class="mt-1.5 block w-full rounded-2xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        placeholder="Tuliskan kesimpulan berdasarkan pemerhatian eksperimen kamu..."
                                    >{{ old('conclusion', $report?->conclusion) }}</textarea>
                                </div>

                                <div class="flex items-center justify-end gap-3 border-t border-sky-100 pt-4">
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-7 py-3 text-sm font-extrabold text-white shadow-md transition hover:from-amber-500 hover:to-orange-600 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                                    >
                                        <span>Hantar Laporan &amp; Kira TP</span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div x-show="! reportUnlocked" class="rounded-3xl border-2 border-dashed border-sky-200 bg-sky-50/40 p-8 text-center text-sm font-bold text-slate-600">
                            Tab Laporan terkunci sehingga semua titik semak simulasi selesai.
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
