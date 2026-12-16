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

    <div class="py-8" x-data="{ activeTab: @js($activeTab), reportUnlocked: @js($canUnlockReport) }">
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
                            @unless ($canUnlockReport)
                                <span class="rounded bg-gray-200 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-600">
                                    Terkunci
                                </span>
                            @endunless
                        </button>
                    </nav>
                </div>

                @unless ($canUnlockReport)
                    <div class="border-b border-amber-200 bg-amber-50 px-6 py-3 text-sm text-amber-800">
                        Tab <strong>Laporan</strong> masih terkunci. Selesaikan semua langkah pada tab <strong>Simulasi</strong> terlebih dahulu untuk membuka tab Laporan.
                    </div>
                @endunless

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
                        <div
                            id="sciplay-simulation-canvas"
                            data-experiment-code="{{ $experiment->code }}"
                            data-observation-url="{{ route('modul1.experiments.observation.store', $experiment->code) }}"
                            data-checkpoint-url="{{ route('modul1.experiments.checkpoint.store', $experiment->code) }}"
                            data-complete-url="{{ route('modul1.experiments.simulation.complete', $experiment->code) }}"
                            class="flex min-h-[280px] flex-col items-center justify-center rounded-xl border-2 border-dashed border-indigo-200 bg-slate-900 p-6 text-center text-white"
                        >
                            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-300">
                                Ruang Simulasi Interaktif 3D (Three.js)
                            </p>
                            <h3 class="mt-2 text-lg font-bold">
                                {{ $experiment->code }} &mdash; {{ $experiment->title }}
                            </h3>
                            <p class="mt-2 max-w-xl text-sm text-slate-300">
                                Ikuti langkah simulasi dan titik semak di bawah untuk menyempurnakan penyiasatan litar elektrik ini.
                            </p>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-base font-semibold text-gray-900">
                                Langkah Simulasi &amp; Titik Semak
                            </h3>

                            @foreach ($steps as $step)
                                <div x-data="{ hintLevel: 0 }" class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="text-sm font-bold text-gray-900">
                                            Langkah {{ $step['step'] ?? $loop->iteration }}: {{ $step['title'] ?? '' }}
                                        </h4>
                                        @if (! empty($step['checkpoint']['code']))
                                            <span class="rounded bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-800">
                                                Titik Semak: {{ $step['checkpoint']['code'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-2 text-sm text-gray-700">
                                        {{ $step['instruction'] ?? '' }}
                                    </p>

                                    @if (! empty($step['checkpoint']['prompt']))
                                        <p class="mt-2 text-xs font-medium text-indigo-900">
                                            Semakan: {{ $step['checkpoint']['prompt'] }}
                                        </p>
                                    @endif

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            @click="hintLevel = hintLevel < 3 ? hintLevel + 1 : 0"
                                            class="rounded-md border border-indigo-200 bg-white px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50"
                                        >
                                            <span x-text="hintLevel === 0 ? 'Tunjuk Petunjuk (Tahap 1)' : (hintLevel < 3 ? 'Petunjuk Seterusnya (Tahap ' + (hintLevel + 1) + ')' : 'Sembunyikan Petunjuk')"></span>
                                        </button>
                                    </div>

                                    <div x-show="hintLevel >= 1" x-cloak class="mt-3 space-y-2 text-xs text-gray-700">
                                        @if (! empty($step['hint_level_1']))
                                            <div class="rounded border border-blue-100 bg-blue-50 p-2.5">
                                                <strong>Petunjuk Tahap 1:</strong> {{ $step['hint_level_1'] }}
                                            </div>
                                        @endif
                                        @if (! empty($step['hint_level_2']))
                                            <div x-show="hintLevel >= 2" x-cloak class="rounded border border-amber-100 bg-amber-50 p-2.5">
                                                <strong>Petunjuk Tahap 2:</strong> {{ $step['hint_level_2'] }}
                                            </div>
                                        @endif
                                        @if (! empty($step['hint_level_3']))
                                            <div x-show="hintLevel >= 3" x-cloak class="rounded border border-emerald-100 bg-emerald-50 p-2.5">
                                                <strong>Petunjuk Tahap 3:</strong> {{ $step['hint_level_3'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Tab 3: Laporan --}}
                    <section x-show="activeTab === 'laporan'" x-cloak>
                        @if ($canUnlockReport)
                            <div class="space-y-6">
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
                                        {{-- Short Report (E1.6): Jadual Pemerhatian Suis/Mentol & Soalan KBAT --}}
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
                        @else
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-6 text-center text-sm text-gray-600">
                                Tab Laporan terkunci sehingga status simulasi selesai.
                            </div>
                        @endif
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
