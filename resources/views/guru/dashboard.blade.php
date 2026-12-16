<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Dashboard Guru &mdash; SciPlay Modul 1
                </h2>
                <p class="text-sm text-gray-500">
                    Pemantauan kelas &amp; kumpulan murid, semakan titik semak/petunjuk, pengesahan TP, dan kawalan kebenaran.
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

            {{-- Penapis Kelas & Carian --}}
            <form method="GET" action="{{ route('guru.dashboard') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-4">
                        <label for="class_name" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">
                            Tapis Mengikut Kelas
                        </label>
                        <select
                            id="class_name"
                            name="class_name"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua Kelas</option>
                            @foreach ($availableClasses as $className)
                                <option value="{{ $className }}" @selected($filters['class_name'] === $className)>
                                    {{ $className }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-5">
                        <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-gray-600">
                            Carian Nama / Kumpulan / Username
                        </label>
                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ $filters['search'] }}"
                            placeholder="Contoh: Kumpulan 1 atau 5 Bestari"
                            class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-3 sm:justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                        >
                            Tapis
                        </button>
                        @if ($filters['class_name'] !== '' || $filters['search'] !== '')
                            <a
                                href="{{ route('guru.dashboard') }}"
                                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Set Semula
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Ringkasan Statistik --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Kumpulan Murid</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ $stats['total_students'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Akaun Aktif</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $stats['active_students'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Sedang Dijalankan</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['in_progress_attempts'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Percubaan Selesai</p>
                    <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $stats['completed_attempts'] }}</p>
                </div>
            </div>

            {{-- Jadual Status Percubaan Eksperimen --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Status Percubaan Eksperimen Murid (E1.1&ndash;E1.6)
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Klik pada lencana status percubaan yang aktif/selesai untuk menyemak titik semak, penggunaan petunjuk, dan mengesahkan TP.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Kumpulan / Kelas
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                                    Ringkasan Status
                                </th>
                                @foreach ($experiments as $experiment)
                                    <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">
                                        {{ $experiment->code }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($students as $student)
                                @php
                                    $attemptsByExperiment = $student->experimentAttempts->keyBy('experiment_id');
                                    $summary = $studentSummaries[$student->id] ?? [
                                        'not_started' => $experiments->count(),
                                        'in_progress' => 0,
                                        'completed' => 0,
                                        'total_hints_used' => 0,
                                    ];
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="font-semibold text-gray-900">{{ $student->name }}</div>
                                        <div class="text-xs text-gray-500">
                                            {{ $student->class_name ?? '-' }} &bull; {{ $student->group_name ?? '-' }} &bull; {{ $student->username ?? $student->email }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span class="rounded bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">
                                                Selesai: {{ $summary['completed'] }}
                                            </span>
                                            <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">
                                                Berjalan: {{ $summary['in_progress'] }}
                                            </span>
                                            <span class="rounded bg-gray-100 px-2 py-0.5 font-medium text-gray-700">
                                                Belum: {{ $summary['not_started'] }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[11px] text-gray-500">
                                            Jumlah petunjuk digunakan: {{ $summary['total_hints_used'] }}
                                        </div>
                                    </td>
                                    @foreach ($experiments as $experiment)
                                        @php
                                            $attempt = $attemptsByExperiment->get($experiment->id);
                                            $status = $attempt?->status ?? 'not_started';
                                            $badge = match ($status) {
                                                'completed' => ['Selesai', 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200'],
                                                'in_progress' => ['Berjalan', 'bg-amber-100 text-amber-800 hover:bg-amber-200'],
                                                default => ['Belum', 'bg-gray-100 text-gray-600'],
                                            };
                                            $report = $attempt?->report;
                                        @endphp
                                        <td class="whitespace-nowrap px-3 py-4 text-center">
                                            @if ($attempt)
                                                <a
                                                    href="{{ route('guru.attempts.show', $attempt) }}"
                                                    class="inline-flex flex-col items-center gap-0.5 rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ $badge[1] }}"
                                                >
                                                    <span>{{ $badge[0] }}</span>
                                                    @if ($report?->confirmed_tp)
                                                        <span class="text-[10px] font-bold">TP {{ $report->confirmed_tp }} &check;</span>
                                                    @elseif ($report?->suggested_tp)
                                                        <span class="text-[10px]">Cad. TP {{ $report->suggested_tp }}</span>
                                                    @endif
                                                </a>
                                            @else
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge[1] }}">
                                                    {{ $badge[0] }}
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $experiments->count() + 2 }}" class="px-6 py-6 text-center text-gray-500">
                                        Tiada rekod kumpulan murid yang sepadan dengan tapisan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Kawalan Kebenaran Murid --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Kawalan Kebenaran &amp; Status Akaun Murid
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Aktifkan atau sekat status akaun (`is_active`), Modul 1, pembantu AI, dan eksport PDF.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">Kumpulan</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Akaun Aktif</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Modul 1</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Akses AI</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-600">Eksport PDF</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($students as $student)
                                @php
                                    $permission = $student->permission;
                                    $modul1Enabled = $permission ? $permission->modul1_enabled : true;
                                    $aiAccess = $permission ? $permission->ai_access : true;
                                    $canExportPdf = $permission ? $permission->can_export_pdf : true;
                                    $formId = 'permission-form-'.$student->id;
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="font-semibold text-gray-900">{{ $student->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $student->class_name ?? '-' }} &bull; {{ $student->username ?? $student->email }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        <input type="hidden" form="{{ $formId }}" name="is_active" value="0">
                                        <input
                                            type="checkbox"
                                            form="{{ $formId }}"
                                            name="is_active"
                                            value="1"
                                            @checked($student->is_active)
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        <input type="hidden" form="{{ $formId }}" name="modul1_enabled" value="0">
                                        <input
                                            type="checkbox"
                                            form="{{ $formId }}"
                                            name="modul1_enabled"
                                            value="1"
                                            @checked($modul1Enabled)
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        <input type="hidden" form="{{ $formId }}" name="ai_access" value="0">
                                        <input
                                            type="checkbox"
                                            form="{{ $formId }}"
                                            name="ai_access"
                                            value="1"
                                            @checked($aiAccess)
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-center">
                                        <input type="hidden" form="{{ $formId }}" name="can_export_pdf" value="0">
                                        <input
                                            type="checkbox"
                                            form="{{ $formId }}"
                                            name="can_export_pdf"
                                            value="1"
                                            @checked($canExportPdf)
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <form id="{{ $formId }}" method="POST" action="{{ route('guru.permissions.update', $student) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                            >
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-6 text-center text-gray-500">
                                        Tiada rekod murid untuk diuruskan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
