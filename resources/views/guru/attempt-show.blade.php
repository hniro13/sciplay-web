<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a
                    href="{{ route('guru.dashboard') }}"
                    class="inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-3.5 py-1 text-xs font-extrabold text-sky-800 transition hover:bg-sky-200"
                >
                    <span>&larr;</span>
                    <span>Kembali ke Dashboard Guru</span>
                </a>
                <h1 class="mt-2 text-2xl font-bold leading-tight text-slate-900">
                    Semakan Percubaan: <span class="text-sky-600">{{ $experiment->code }}</span> &mdash; {{ $student->name }}
                </h1>
                <p class="text-xs font-bold text-slate-500">
                    {{ $experiment->title }} (SP {{ $experiment->sp_code }}) &bull; Kelas: {{ $student->class_name ?? '-' }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-bold text-emerald-800 shadow-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-semibold text-amber-900">
                    <ul class="list-disc space-y-0.5 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan Percubaan --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-3xl border-2 border-sky-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Status Percubaan</p>
                    <p class="font-display mt-2 text-xl font-bold text-slate-900">
                        {{ match ($attempt->status) {
                            'completed' => 'Selesai',
                            'in_progress' => 'Sedang Dibuat',
                            default => 'Belum Mula',
                        } }}
                    </p>
                </div>
                <div class="rounded-3xl border-2 border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-emerald-700">Titik Semak Betul</p>
                    <p class="font-display mt-2 text-2xl font-bold text-emerald-600">
                        {{ $attemptSummary['correct_checkpoints'] }} / {{ $attemptSummary['total_steps'] }}
                    </p>
                </div>
                <div class="rounded-3xl border-2 border-amber-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-amber-700">Petunjuk Digunakan</p>
                    <p class="font-display mt-2 text-2xl font-bold text-amber-600">{{ $attemptSummary['total_hints_used'] }}</p>
                </div>
                <div class="rounded-3xl border-2 border-amber-200 bg-amber-50/50 p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-amber-800">Tahap Penguasaan (TP)</p>
                    <p class="font-display mt-2 text-xl font-bold text-amber-700">
                        @if ($report?->confirmed_tp)
                            TP {{ $report->confirmed_tp }} (Disahkan)
                        @elseif ($report?->suggested_tp)
                            TP {{ $report->suggested_tp }} (Cadangan)
                        @else
                            Belum dinilai
                        @endif
                    </p>
                </div>
            </div>

            {{-- Log Titik Semak & Petunjuk --}}
            <div class="overflow-hidden rounded-3xl border-2 border-sky-100 bg-white shadow-sm">
                <div class="border-b border-sky-100 bg-sky-50/50 px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">Semakan Titik Semak &amp; Penggunaan Petunjuk</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sky-100 text-sm">
                        <thead class="bg-sky-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-extrabold uppercase text-sky-900">Kod</th>
                                <th class="px-4 py-3 text-left text-xs font-extrabold uppercase text-sky-900">Langkah &amp; Soalan</th>
                                <th class="px-4 py-3 text-left text-xs font-extrabold uppercase text-sky-900">Jawapan Murid</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase text-sky-900">Status</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase text-sky-900">Petunjuk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-100 bg-white">
                            @foreach ($checkpointDetails as $detail)
                                <tr class="hover:bg-sky-50/30">
                                    <td class="whitespace-nowrap px-4 py-3 font-extrabold text-sky-700">
                                        {{ $detail['checkpoint_code'] }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $detail['title'] }}</div>
                                        @if ($detail['prompt'] !== '')
                                            <div class="text-xs text-slate-500">{{ $detail['prompt'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">
                                        {{ $detail['answer'] ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($detail['is_correct'] === true)
                                            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-extrabold text-emerald-800">Tepat &check;</span>
                                        @elseif ($detail['is_correct'] === false)
                                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold text-amber-900">Perlu Bimbingan</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-500">Belum Direkod</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-extrabold text-slate-700">
                                        {{ $detail['hints_used'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Data Pemerhatian Simulasi --}}
            <div class="rounded-3xl border-2 border-sky-100 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Data Pemerhatian Simulasi</h2>
                @if (! empty($attempt->observation_data_json))
                    <pre class="mt-3 overflow-x-auto rounded-2xl bg-sky-50/70 p-4 text-xs text-slate-800">{{ json_encode($attempt->observation_data_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <p class="mt-2 text-sm text-slate-500">Tiada data pemerhatian simulasi direkodkan setakat ini.</p>
                @endif
            </div>

            {{-- Laporan Murid & Pengesahan TP --}}
            <div class="rounded-3xl border-2 border-amber-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Laporan Murid &amp; Pengesahan Tahap Penguasaan (TP)</h2>

                @if ($report)
                    <div class="mt-4 space-y-4 text-sm">
                        @if ($experiment->isFullReport())
                            <div>
                                <p class="text-xs font-extrabold uppercase text-sky-700">Hipotesis</p>
                                <p class="mt-1 text-slate-900">{{ $report->hypothesis ?? '-' }}</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-2xl bg-sky-50/70 p-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-xs font-extrabold uppercase text-sky-800">Dimanipulasi</p>
                                    <p class="mt-1 text-slate-900">{{ $report->var_manipulated ?? '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-extrabold uppercase text-sky-800">Bergerak Balas</p>
                                    <p class="mt-1 text-slate-900">{{ $report->var_responding ?? '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-extrabold uppercase text-sky-800">Dimalarkan</p>
                                    <p class="mt-1 text-slate-900">{{ $report->var_fixed ?? '-' }}</p>
                                </div>
                            </div>
                        @elseif (! empty($report->answers_json))
                            <div>
                                <p class="text-xs font-extrabold uppercase text-sky-700">Jawapan Jadual Suis &amp; KBAT</p>
                                <pre class="mt-2 overflow-x-auto rounded-2xl bg-sky-50/70 p-4 text-xs text-slate-800">{{ json_encode($report->answers_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        @endif

                        <div>
                            <p class="text-xs font-extrabold uppercase text-sky-700">Kesimpulan / Inferens</p>
                            <p class="mt-1 text-slate-900">{{ $report->conclusion ?? '-' }}</p>
                        </div>

                        <form method="POST" action="{{ route('guru.reports.confirm-tp', $report) }}" class="mt-6 flex flex-wrap items-end gap-4 border-t border-amber-100 pt-5">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="confirmed_tp" class="block text-xs font-extrabold uppercase tracking-wide text-amber-900">
                                    Sahkan / Laraskan TP (Cadangan Sistem: TP {{ $report->suggested_tp ?? '-' }})
                                </label>
                                <select
                                    id="confirmed_tp"
                                    name="confirmed_tp"
                                    class="mt-1.5 block w-48 rounded-2xl border-amber-300 text-sm font-bold shadow-sm focus:border-amber-500 focus:ring-amber-500"
                                >
                                    @foreach (range(1, 6) as $tp)
                                        <option value="{{ $tp }}" @selected((int) old('confirmed_tp', $report->confirmed_tp ?? $report->suggested_tp ?? 3) === $tp)>
                                            TP {{ $tp }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <button
                                type="submit"
                                class="inline-flex items-center rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-6 py-2.5 text-sm font-extrabold text-white shadow-md transition hover:from-amber-500 hover:to-orange-600"
                            >
                                Sahkan TP
                            </button>
                        </form>
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">Murid belum menghantar laporan bagi eksperimen ini.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
