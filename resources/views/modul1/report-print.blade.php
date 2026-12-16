<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Laporan {{ $experiment->code }} &mdash; {{ $student->name }} | SciPlay</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @media print {
                .no-print {
                    display: none !important;
                }
                body {
                    background: #ffffff !important;
                }
            }
        </style>
    </head>
    <body class="bg-gray-100 font-sans text-gray-900 antialiased">
        <div class="mx-auto max-w-4xl px-4 py-8">
            <div class="no-print mb-6 flex items-center justify-between">
                <a
                    href="{{ route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'laporan']) }}"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                >
                    &larr; Kembali ke Eksperimen {{ $experiment->code }}
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
                >
                    Cetak / Simpan PDF
                </button>
            </div>

            <article class="rounded-xl border border-gray-200 bg-white p-8 shadow-sm">
                <header class="border-b border-gray-200 pb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">
                        SciPlay &bull; Sains Tahun 5 &bull; Modul 1: Litar Bersiri dan Litar Selari
                    </p>
                    <h1 class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $experiment->code }}: {{ $experiment->title }}
                    </h1>

                    <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase text-gray-500">Kumpulan / Murid</dt>
                            <dd class="font-semibold text-gray-900">{{ $student->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase text-gray-500">Kelas</dt>
                            <dd class="font-semibold text-gray-900">{{ $student->class_name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase text-gray-500">Standard Pembelajaran</dt>
                            <dd class="font-semibold text-gray-900">SP {{ $experiment->sp_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase text-gray-500">Tahap Penguasaan (TP)</dt>
                            <dd class="font-semibold text-indigo-700">
                                @if ($report->confirmed_tp)
                                    TP {{ $report->confirmed_tp }} (Disahkan Guru)
                                @elseif ($report->suggested_tp)
                                    TP {{ $report->suggested_tp }} (Cadangan Sistem)
                                @else
                                    Belum dinilai
                                @endif
                            </dd>
                        </div>
                    </dl>
                </header>

                <section class="mt-6 space-y-5 text-sm">
                    @if ($experiment->isFullReport())
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">Hipotesis</h2>
                            <p class="mt-1 whitespace-pre-line text-gray-900">{{ $report->hypothesis }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 rounded-lg bg-gray-50 p-4 sm:grid-cols-3">
                            <div>
                                <h3 class="text-xs font-bold uppercase text-gray-500">Pemboleh Ubah Dimanipulasi</h3>
                                <p class="mt-1 text-gray-900">{{ $report->var_manipulated }}</p>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold uppercase text-gray-500">Pemboleh Ubah Bergerak Balas</h3>
                                <p class="mt-1 text-gray-900">{{ $report->var_responding }}</p>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold uppercase text-gray-500">Pemboleh Ubah Dimalarkan</h3>
                                <p class="mt-1 text-gray-900">{{ $report->var_fixed }}</p>
                            </div>
                        </div>
                    @else
                        @php
                            $answers = is_array($report->answers_json) ? $report->answers_json : [];
                            $switchRows = is_array($answers['switch_table'] ?? null) ? $answers['switch_table'] : [];
                            $kbatList = is_array($answers['kbat_answers'] ?? null) ? $answers['kbat_answers'] : [];
                        @endphp

                        @if ($switchRows !== [])
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">Jadual Pemerhatian Suis &amp; Mentol</h2>
                                <table class="mt-2 min-w-full divide-y divide-gray-200 border border-gray-200 text-xs">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Keadaan Suis</th>
                                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Mentol 1</th>
                                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Mentol 2</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @foreach ($switchRows as $row)
                                            <tr>
                                                <td class="px-3 py-2">{{ $row['condition'] ?? '-' }}</td>
                                                <td class="px-3 py-2">{{ $row['bulb_1'] ?? '-' }}</td>
                                                <td class="px-3 py-2">{{ $row['bulb_2'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($kbatList !== [])
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">Jawapan Soalan Litar Pintas / KBAT</h2>
                                <ol class="mt-2 list-decimal space-y-2 ps-5 text-gray-900">
                                    @foreach ($kbatList as $answer)
                                        <li>{{ is_string($answer) ? $answer : '' }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    @endif

                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">
                            {{ $experiment->isShortReport() ? 'Kesimpulan / Inferens' : 'Kesimpulan' }}
                        </h2>
                        <p class="mt-1 whitespace-pre-line text-gray-900">{{ $report->conclusion }}</p>
                    </div>
                </section>

                <footer class="mt-8 border-t border-gray-200 pt-4 text-xs text-gray-500">
                    Tarikh siap: {{ $attempt->completed_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
                    &bull; Petunjuk digunakan: {{ $attempt->totalHintsUsed() }}
                </footer>
            </article>
        </div>
    </body>
</html>
