<x-app-layout>
    @php
        $statusBadge = match ($attemptStatus) {
            'completed' => ['label' => 'Simulasi Selesai', 'classes' => 'bg-emerald-100 text-emerald-800'],
            'in_progress' => ['label' => 'Sedang Dijalankan', 'classes' => 'bg-amber-100 text-amber-800'],
            default => ['label' => 'Belum Dimulakan', 'classes' => 'bg-gray-100 text-gray-700'],
        };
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
                    {{ $experiment->template_type === 'short_report' ? 'Laporan Ringkas' : 'Laporan Penuh' }}
                </p>
            </div>
            <div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge['classes'] }}">
                    {{ $statusBadge['label'] }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ activeTab: @js($activeTab), reportUnlocked: @js($isReportUnlocked) }">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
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
                            title="{{ $isReportUnlocked ? 'Buka tab Laporan' : 'Selesaikan simulasi dahulu untuk membuka tab Laporan' }}"
                        >
                            <span>3. Laporan</span>
                            @unless ($isReportUnlocked)
                                <span class="rounded bg-gray-200 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-600">
                                    Terkunci
                                </span>
                            @endunless
                        </button>
                    </nav>
                </div>

                @unless ($isReportUnlocked)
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
                        @if ($isReportUnlocked)
                            <div class="space-y-4">
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                                    Tahniah! Simulasi telah selesai. Tab <strong>Laporan</strong> kini dibuka untuk melengkapkan {{ $experiment->template_type === 'short_report' ? 'Laporan Ringkas' : 'Laporan Penuh' }}.
                                </div>

                                <div class="rounded-lg border border-gray-200 bg-white p-5">
                                    <h3 class="text-base font-semibold text-gray-900">
                                        Ruangan Laporan Eksperimen {{ $experiment->code }}
                                    </h3>
                                    @if ($attempt?->report)
                                        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                                            @if ($attempt->report->hypothesis)
                                                <div class="sm:col-span-2">
                                                    <dt class="font-medium text-gray-500">Hipotesis</dt>
                                                    <dd class="mt-1 text-gray-900">{{ $attempt->report->hypothesis }}</dd>
                                                </div>
                                            @endif
                                            @if ($attempt->report->conclusion)
                                                <div class="sm:col-span-2">
                                                    <dt class="font-medium text-gray-500">Kesimpulan</dt>
                                                    <dd class="mt-1 text-gray-900">{{ $attempt->report->conclusion }}</dd>
                                                </div>
                                            @endif
                                        </dl>
                                    @else
                                        <p class="mt-2 text-sm text-gray-600">
                                            Borang laporan interaktif sedia untuk diisi bagi eksperimen ini.
                                        </p>
                                    @endif
                                </div>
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
