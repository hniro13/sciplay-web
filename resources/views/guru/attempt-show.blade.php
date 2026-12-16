<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('guru.dashboard') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">
                    &larr; Kembali ke Dashboard Guru
                </a>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-gray-800">
                    Semakan Percubaan: {{ $experiment->code }} &mdash; {{ $student->name }}
                </h2>
                <p class="text-xs text-gray-500">
                    {{ $experiment->title }} (SP {{ $experiment->sp_code }}) &bull; Kelas: {{ $student->class_name ?? '-' }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc space-y-0.5 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan Percubaan --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Status Percubaan</p>
                    <p class="mt-2 text-lg font-bold text-gray-900">
                        {{ match ($attempt->status) {
                            'completed' => 'Selesai',
                            'in_progress' => 'Sedang Dijalankan',
                            default => 'Belum Dimulakan',
                        } }}
                    </p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Titik Semak Betul</p>
                    <p class="mt-2 text-lg font-bold text-emerald-600">
                        {{ $attemptSummary['correct_checkpoints'] }} / {{ $attemptSummary['total_steps'] }}
                    </p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Jumlah Petunjuk Digunakan</p>
                    <p class="mt-2 text-lg font-bold text-amber-600">{{ $attemptSummary['total_hints_used'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Tahap Penguasaan (TP)</p>
                    <p class="mt-2 text-lg font-bold text-indigo-600">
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
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Semakan Titik Semak &amp; Penggunaan Petunjuk</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Kod</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Langkah &amp; Soalan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Jawapan Murid</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-600">Status</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-600">Petunjuk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach ($checkpointDetails as $detail)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-indigo-700">
                                        {{ $detail['checkpoint_code'] }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $detail['title'] }}</div>
                                        @if ($detail['prompt'] !== '')
                                            <div class="text-xs text-gray-500">{{ $detail['prompt'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $detail['answer'] ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center">
                                        @if ($detail['is_correct'] === true)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Betul</span>
                                        @elseif ($detail['is_correct'] === false)
                                            <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Kurang Tepat</span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600">Belum Direkod</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-center font-semibold text-gray-700">
                                        {{ $detail['hints_used'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Data Pemerhatian Simulasi --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-gray-900">Data Pemerhatian Simulasi</h3>
                @if (! empty($attempt->observation_data_json))
                    <pre class="mt-3 overflow-x-auto rounded-lg bg-gray-50 p-4 text-xs text-gray-800">{{ json_encode($attempt->observation_data_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <p class="mt-2 text-sm text-gray-500">Tiada data pemerhatian simulasi direkodkan setakat ini.</p>
                @endif
            </div>

            {{-- Laporan Murid & Pengesahan TP --}}
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-gray-900">Laporan Murid &amp; Pengesahan Tahap Penguasaan (TP)</h3>

                @if ($report)
                    <div class="mt-4 space-y-4 text-sm">
                        @if ($experiment->isFullReport())
                            <div>
                                <p class="text-xs font-semibold uppercase text-gray-500">Hipotesis</p>
                                <p class="mt-1 text-gray-900">{{ $report->hypothesis ?? '-' }}</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 rounded-lg bg-gray-50 p-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase text-gray-500">Dimanipulasi</p>
                                    <p class="mt-1 text-gray-900">{{ $report->var_manipulated ?? '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase text-gray-500">Bergerak Balas</p>
                                    <p class="mt-1 text-gray-900">{{ $report->var_responding ?? '-' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase text-gray-500">Dimalarkan</p>
                                    <p class="mt-1 text-gray-900">{{ $report->var_fixed ?? '-' }}</p>
                                </div>
                            </div>
                        @elseif (! empty($report->answers_json))
                            <div>
                                <p class="text-xs font-semibold uppercase text-gray-500">Jawapan Jadual Suis &amp; KBAT</p>
                                <pre class="mt-2 overflow-x-auto rounded-lg bg-gray-50 p-4 text-xs text-gray-800">{{ json_encode($report->answers_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        @endif

                        <div>
                            <p class="text-xs font-semibold uppercase text-gray-500">Kesimpulan / Inferens</p>
                            <p class="mt-1 text-gray-900">{{ $report->conclusion ?? '-' }}</p>
                        </div>

                        <form method="POST" action="{{ route('guru.reports.confirm-tp', $report) }}" class="mt-6 flex flex-wrap items-end gap-4 border-t border-gray-200 pt-5">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="confirmed_tp" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                    Sahkan / Laraskan TP (Cadangan Sistem: TP {{ $report->suggested_tp ?? '-' }})
                                </label>
                                <select
                                    id="confirmed_tp"
                                    name="confirmed_tp"
                                    class="mt-1 block w-48 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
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
                                class="inline-flex items-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Sahkan TP
                            </button>
                        </form>
                    </div>
                @else
                    <p class="mt-2 text-sm text-gray-500">Murid belum menghantar laporan bagi eksperimen ini.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
