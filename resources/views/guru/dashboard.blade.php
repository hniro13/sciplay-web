<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex rounded-full bg-sky-100 px-3 py-0.5 text-xs font-extrabold uppercase tracking-wide text-sky-800">
                    Panel Guru &bull; Sains Tahun 5
                </span>
                <h1 class="mt-1 text-2xl font-bold leading-tight text-slate-900">
                    Dashboard Guru &mdash; SciPlay Modul 1
                </h1>
                <p class="text-sm font-medium text-slate-500">
                    Pantau kelas dan kumpulan murid, semak titik semak serta petunjuk, sahkan TP, dan urus kebenaran akses.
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

            {{-- Penapis Kelas & Carian --}}
            <form method="GET" action="{{ route('guru.dashboard') }}" class="rounded-3xl border-2 border-sky-100 bg-white p-5 shadow-sm">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
                    <div class="sm:col-span-4">
                        <label for="class_name" class="block text-xs font-extrabold uppercase tracking-wide text-sky-900">
                            Tapis Mengikut Kelas
                        </label>
                        <select
                            id="class_name"
                            name="class_name"
                            class="mt-1.5 block w-full rounded-2xl border-sky-200 text-sm font-semibold shadow-sm focus:border-sky-500 focus:ring-sky-500"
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
                        <label for="search" class="block text-xs font-extrabold uppercase tracking-wide text-sky-900">
                            Carian Nama / Kumpulan / Username
                        </label>
                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ $filters['search'] }}"
                            placeholder="Contoh: 5 Bestari atau Kumpulan 1"
                            class="mt-1.5 block w-full rounded-2xl border-sky-200 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                        >
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-3 sm:justify-end">
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-2xl bg-sky-500 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-600"
                        >
                            Tapis
                        </button>
                        @if ($filters['class_name'] !== '' || $filters['search'] !== '')
                            <a
                                href="{{ route('guru.dashboard') }}"
                                class="inline-flex items-center rounded-2xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm font-bold text-sky-800 hover:bg-sky-100"
                            >
                                Set Semula
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Kad Ringkasan Statistik --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-3xl border-2 border-sky-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-sky-700">Kumpulan Murid</p>
                    <p class="font-display mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_students'] }}</p>
                </div>
                <div class="rounded-3xl border-2 border-emerald-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-emerald-700">Akaun Aktif</p>
                    <p class="font-display mt-2 text-3xl font-bold text-emerald-600">{{ $stats['active_students'] }}</p>
                </div>
                <div class="rounded-3xl border-2 border-amber-100 bg-white p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-amber-700">Sedang Dibuat</p>
                    <p class="font-display mt-2 text-3xl font-bold text-amber-500">{{ $stats['in_progress_attempts'] }}</p>
                </div>
                <div class="rounded-3xl border-2 border-emerald-200 bg-emerald-50/50 p-5 shadow-sm">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-emerald-800">Percubaan Selesai</p>
                    <p class="font-display mt-2 text-3xl font-bold text-emerald-700">{{ $stats['completed_attempts'] }}</p>
                </div>
            </div>

            {{-- Jadual Status E1.1–E1.6 & Pautan Semakan Checkpoint/TP --}}
            <div class="overflow-hidden rounded-3xl border-2 border-sky-100 bg-white shadow-sm">
                <div class="border-b border-sky-100 bg-sky-50/50 px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        Kemajuan Eksperimen Murid (E1.1&ndash;E1.6)
                    </h2>
                    <p class="mt-0.5 text-xs font-semibold text-slate-500">
                        Klik pada mana-mana lencana percubaan untuk menyemak titik semak, penggunaan petunjuk, dan mengesahkan TP.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sky-100 text-sm">
                        <thead class="bg-sky-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-extrabold uppercase tracking-wider text-sky-900">
                                    Kumpulan / Kelas
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-extrabold uppercase tracking-wider text-sky-900">
                                    Ringkasan &amp; Petunjuk
                                </th>
                                @foreach ($experiments as $experiment)
                                    <th class="px-3 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-sky-900">
                                        {{ $experiment->code }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-100 bg-white">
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
                                <tr class="hover:bg-sky-50/30">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="font-bold text-slate-900">{{ $student->name }}</div>
                                        <div class="text-xs font-semibold text-slate-500">
                                            {{ $student->class_name ?? '-' }} &bull; {{ $student->group_name ?? '-' }} &bull; {{ $student->username ?? $student->email }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs">
                                        <div class="flex flex-wrap gap-1.5 font-extrabold">
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-emerald-800">
                                                Selesai: {{ $summary['completed'] }}
                                            </span>
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-amber-900">
                                                Dibuat: {{ $summary['in_progress'] }}
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-600">
                                                Belum: {{ $summary['not_started'] }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-[11px] font-bold text-slate-500">
                                            Petunjuk digunakan: {{ $summary['total_hints_used'] }}
                                        </div>
                                    </td>
                                    @foreach ($experiments as $experiment)
                                        @php
                                            $attempt = $attemptsByExperiment->get($experiment->id);
                                            $status = $attempt?->status ?? 'not_started';
                                            $badge = match ($status) {
                                                'completed' => ['Selesai', 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200 border-emerald-200'],
                                                'in_progress' => ['Dibuat', 'bg-amber-100 text-amber-900 hover:bg-amber-200 border-amber-200'],
                                                default => ['Belum', 'bg-slate-100 text-slate-500 border-slate-200'],
                                            };
                                            $report = $attempt?->report;
                                        @endphp
                                        <td class="whitespace-nowrap px-3 py-4 text-center">
                                            @if ($attempt)
                                                <a
                                                    href="{{ route('guru.attempts.show', $attempt) }}"
                                                    class="inline-flex flex-col items-center gap-0.5 rounded-xl border px-2.5 py-1.5 text-xs font-extrabold transition {{ $badge[1] }}"
                                                >
                                                    <span>{{ $badge[0] }}</span>
                                                    @if ($report?->confirmed_tp)
                                                        <span class="text-[10px] font-extrabold text-emerald-900">TP {{ $report->confirmed_tp }} &check;</span>
                                                    @elseif ($report?->suggested_tp)
                                                        <span class="text-[10px] font-bold text-amber-800">Cad. TP {{ $report->suggested_tp }}</span>
                                                    @endif
                                                </a>
                                            @else
                                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-bold {{ $badge[1] }}">
                                                    {{ $badge[0] }}
                                                </span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $experiments->count() + 2 }}" class="px-6 py-8 text-center font-semibold text-slate-500">
                                        Tiada rekod kumpulan murid yang sepadan dengan tapisan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pengesahan TP Pantas untuk Laporan Dihantar --}}
            @php
                $submittedAttempts = $students->flatMap(fn ($student) => $student->experimentAttempts->filter(fn ($attempt) => $attempt->report !== null));
            @endphp
            @if ($submittedAttempts->isNotEmpty())
                <div class="overflow-hidden rounded-3xl border-2 border-amber-200 bg-white shadow-sm">
                    <div class="border-b border-amber-100 bg-amber-50/70 px-6 py-4">
                        <h2 class="text-lg font-bold text-slate-900">
                            Pengesahan Tahap Penguasaan (TP) Laporan Murid
                        </h2>
                        <p class="mt-0.5 text-xs font-semibold text-amber-900">
                            Semak cadangan TP sistem dan sahkan atau laraskan `confirmed_tp` (TP 1&ndash;6) mengikut pertimbangan profesional guru.
                        </p>
                    </div>
                    <div class="divide-y divide-amber-100">
                        @foreach ($submittedAttempts as $attempt)
                            @php
                                $report = $attempt->report;
                            @endphp
                            <div class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="text-sm font-bold text-slate-900">
                                        {{ $attempt->user?->name ?? 'Murid' }} &bull;
                                        <span class="text-sky-700">{{ $attempt->experiment?->code }}</span>
                                    </div>
                                    <div class="mt-0.5 text-xs font-semibold text-slate-500">
                                        Cadangan Sistem: <strong class="text-amber-700">TP {{ $report->suggested_tp ?? '-' }}</strong> &bull;
                                        Status Pengesahan:
                                        @if ($report->confirmed_tp)
                                            <strong class="text-emerald-700">TP {{ $report->confirmed_tp }} (Disahkan)</strong>
                                        @else
                                            <strong class="text-amber-700">Menunggu Pengesahan</strong>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ route('guru.attempts.show', $attempt) }}"
                                        class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-extrabold text-sky-800 hover:bg-sky-100"
                                    >
                                        Semak Butiran
                                    </a>
                                    <form method="POST" action="{{ route('guru.reports.confirm-tp', $report) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="confirmed_tp"
                                            aria-label="Pilih TP"
                                            class="rounded-xl border-amber-300 py-1.5 text-xs font-bold shadow-sm focus:border-amber-500 focus:ring-amber-500"
                                        >
                                            @foreach (range(1, 6) as $tp)
                                                <option value="{{ $tp }}" @selected((int) ($report->confirmed_tp ?? $report->suggested_tp ?? 3) === $tp)>
                                                    TP {{ $tp }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button
                                            type="submit"
                                            class="rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm hover:from-amber-500 hover:to-orange-600"
                                        >
                                            Sahkan TP
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Suis Kawalan Kebenaran & Status Akaun --}}
            <div class="overflow-hidden rounded-3xl border-2 border-sky-100 bg-white shadow-sm">
                <div class="border-b border-sky-100 bg-sky-50/50 px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">
                        Suis Kawalan Kebenaran &amp; Status Akaun Murid
                    </h2>
                    <p class="mt-0.5 text-xs font-semibold text-slate-500">
                        Aktifkan atau matikan status akaun, akses Modul 1, pembantu AI, dan eksport PDF bagi setiap kumpulan.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sky-100 text-sm">
                        <thead class="bg-sky-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-extrabold uppercase tracking-wider text-sky-900">Kumpulan</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-sky-900">Akaun Aktif</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-sky-900">Modul 1</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-sky-900">Akses AI</th>
                                <th class="px-4 py-3 text-center text-xs font-extrabold uppercase tracking-wider text-sky-900">Eksport PDF</th>
                                <th class="px-6 py-3 text-right text-xs font-extrabold uppercase tracking-wider text-sky-900">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-100 bg-white">
                            @forelse ($students as $student)
                                @php
                                    $permission = $student->permission;
                                    $modul1Enabled = $permission ? $permission->modul1_enabled : true;
                                    $aiAccess = $permission ? $permission->ai_access : true;
                                    $canExportPdf = $permission ? $permission->can_export_pdf : true;
                                    $formId = 'permission-form-'.$student->id;

                                    $toggles = [
                                        ['name' => 'is_active', 'checked' => $student->is_active, 'label' => 'Akaun Aktif'],
                                        ['name' => 'modul1_enabled', 'checked' => $modul1Enabled, 'label' => 'Modul 1'],
                                        ['name' => 'ai_access', 'checked' => $aiAccess, 'label' => 'Akses AI'],
                                        ['name' => 'can_export_pdf', 'checked' => $canExportPdf, 'label' => 'Eksport PDF'],
                                    ];
                                @endphp
                                <tr class="hover:bg-sky-50/30">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="font-bold text-slate-900">{{ $student->name }}</div>
                                        <div class="text-xs font-semibold text-slate-500">{{ $student->class_name ?? '-' }} &bull; {{ $student->username ?? $student->email }}</div>
                                    </td>
                                    @foreach ($toggles as $toggle)
                                        <td class="whitespace-nowrap px-4 py-4 text-center">
                                            <input type="hidden" form="{{ $formId }}" name="{{ $toggle['name'] }}" value="0">
                                            <label class="relative inline-flex cursor-pointer items-center">
                                                <input
                                                    type="checkbox"
                                                    form="{{ $formId }}"
                                                    name="{{ $toggle['name'] }}"
                                                    value="1"
                                                    aria-label="{{ $toggle['label'] }} - {{ $student->name }}"
                                                    @checked($toggle['checked'])
                                                    class="peer sr-only"
                                                >
                                                <div class="h-6 w-11 rounded-full bg-slate-200 transition after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-all peer-checked:bg-emerald-500 peer-checked:after:translate-x-full peer-focus:ring-2 peer-focus:ring-sky-300"></div>
                                            </label>
                                        </td>
                                    @endforeach
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <form id="{{ $formId }}" method="POST" action="{{ route('guru.permissions.update', $student) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 px-4 py-2 text-xs font-extrabold text-white shadow-sm transition hover:from-amber-500 hover:to-orange-600"
                                            >
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center font-semibold text-slate-500">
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
