<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Laporan {{ $experiment->code }} &mdash; {{ $student->name }} | SciPlay</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fredoka:500,600,700|nunito:400,600,700,800&display=swap" rel="stylesheet" />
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
    <body class="bg-sky-50 font-sans text-slate-900 antialiased">
        <div class="mx-auto max-w-4xl px-4 py-8">
            <div class="no-print mb-6 flex items-center justify-between">
                <a
                    href="{{ route('modul1.experiments.show', ['code' => $experiment->code, 'tab' => 'laporan']) }}"
                    class="rounded-full bg-sky-100 px-4 py-2 text-sm font-bold text-sky-800 hover:bg-sky-200"
                >
                    &larr; Kembali ke Eksperimen {{ $experiment->code }}
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:from-amber-500 hover:to-orange-600"
                >
                    Cetak / Simpan PDF
                </button>
            </div>

            <article class="rounded-3xl border-2 border-sky-100 bg-white p-8 shadow-sm">
                <header class="border-b-2 border-sky-100 pb-6">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-sky-600">
                        SciPlay &bull; Sains Tahun 5 &bull; Modul 1: Litar Bersiri dan Litar Selari
                    </p>
                    <h1 class="mt-2 text-2xl font-bold text-slate-900">
                        {{ $experiment->code }}: {{ $experiment->title }}
                    </h1>

                    <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-bold uppercase text-slate-500">Kumpulan / Murid</dt>
                            <dd class="font-extrabold text-slate-900">{{ $student->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-slate-500">Kelas</dt>
                            <dd class="font-extrabold text-slate-900">{{ $student->class_name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-slate-500">Standard Pembelajaran</dt>
                            <dd class="font-extrabold text-slate-900">SP {{ $experiment->sp_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase text-slate-500">Tahap Penguasaan (TP)</dt>
                            <dd class="font-extrabold text-amber-700">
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
                            <h2 class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Hipotesis</h2>
                            <p class="mt-1 whitespace-pre-line text-slate-900">{{ $report->hypothesis }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 rounded-2xl bg-sky-50/70 p-4 sm:grid-cols-3">
                            <div>
                                <h3 class="text-xs font-extrabold uppercase text-sky-800">Pemboleh Ubah Dimanipulasi</h3>
                                <p class="mt-1 text-slate-900">{{ $report->var_manipulated }}</p>
                            </div>
                            <div>
                                <h3 class="text-xs font-extrabold uppercase text-sky-800">Pemboleh Ubah Bergerak Balas</h3>
                                <p class="mt-1 text-slate-900">{{ $report->var_responding }}</p>
                            </div>
                            <div>
                                <h3 class="text-xs font-extrabold uppercase text-sky-800">Pemboleh Ubah Dimalarkan</h3>
                                <p class="mt-1 text-slate-900">{{ $report->var_fixed }}</p>
                            </div>
                        </div>

                        @if (! empty($report->answers_json['discussion']))
                            <div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Perbincangan</h2>
                                <p class="mt-1 whitespace-pre-line text-slate-900">{{ $report->answers_json['discussion'] }}</p>
                            </div>
                        @endif
                    @else
                        @php
                            $answers = is_array($report->answers_json) ? $report->answers_json : [];
                            $switchRows = is_array($answers['switch_table'] ?? null) ? $answers['switch_table'] : [];
                            $kbatList = is_array($answers['kbat_answers'] ?? null) ? $answers['kbat_answers'] : [];
                        @endphp

                        @if ($switchRows !== [])
                            <div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Jadual Pemerhatian Suis &amp; Mentol</h2>
                                <table class="mt-2 min-w-full divide-y divide-sky-100 border border-sky-200 text-xs">
                                    <thead class="bg-sky-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-extrabold text-sky-900">Keadaan Suis</th>
                                            <th class="px-3 py-2 text-left font-extrabold text-sky-900">Mentol 1</th>
                                            <th class="px-3 py-2 text-left font-extrabold text-sky-900">Mentol 2</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-sky-100">
                                        @foreach ($switchRows as $row)
                                            <tr>
                                                <td class="px-3 py-2">{{ $row['condition'] ?? '-' }}</td>
                                                <td class="px-3 py-2 font-semibold">{{ $row['bulb_1'] ?? '-' }}</td>
                                                <td class="px-3 py-2 font-semibold">{{ $row['bulb_2'] ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($kbatList !== [])
                            <div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Jawapan Soalan Litar Pintas / KBAT</h2>
                                <ol class="mt-2 list-decimal space-y-2 ps-5 text-slate-900">
                                    @foreach ($kbatList as $answer)
                                        <li>{{ is_string($answer) ? $answer : '' }}</li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    @endif

                    <div>
                        <h2 class="text-xs font-extrabold uppercase tracking-wide text-sky-700">
                            {{ $experiment->isShortReport() ? 'Kesimpulan / Inferens' : 'Kesimpulan' }}
                        </h2>
                        <p class="mt-1 whitespace-pre-line text-slate-900">{{ $report->conclusion }}</p>
                    </div>
                </section>

                <footer class="mt-8 border-t border-sky-100 pt-4 text-xs font-semibold text-slate-500">
                    Tarikh siap: {{ $attempt->completed_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i') }}
                    &bull; Petunjuk digunakan: {{ $attempt->totalHintsUsed() }}
                </footer>
            </article>
        </div>
    </body>
</html>
