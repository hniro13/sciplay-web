<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Modul 1: Litar Bersiri dan Litar Selari
                </h2>
                <p class="text-sm text-gray-500">
                    Sains Tahun 5 &bull; {{ Auth::user()->class_name ?? 'Murid' }}@if (Auth::user()->group_name) &mdash; {{ Auth::user()->group_name }} @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-medium">
                <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">
                    Belum Dimulakan: {{ $statusCounts['not_started'] }}
                </span>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-800">
                    Sedang Dijalankan: {{ $statusCounts['in_progress'] }}
                </span>
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800">
                    Selesai: {{ $statusCounts['completed'] }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($experimentItems->isEmpty())
                <div class="rounded-xl border border-dashed border-gray-300 bg-white p-8 text-center">
                    <p class="text-gray-600">Tiada eksperimen Modul 1 ditemui. Sila hubungi guru anda.</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($experimentItems as $item)
                        @php
                            $experiment = $item['experiment'];
                            $status = $item['status'];

                            $statusMeta = match ($status) {
                                'completed' => [
                                    'label' => 'Selesai',
                                    'classes' => 'bg-emerald-100 text-emerald-800',
                                    'cta' => 'Buka Eksperimen & Laporan',
                                ],
                                'in_progress' => [
                                    'label' => 'Sedang Dijalankan',
                                    'classes' => 'bg-amber-100 text-amber-800',
                                    'cta' => 'Teruskan Eksperimen',
                                ],
                                default => [
                                    'label' => 'Belum Dimulakan',
                                    'classes' => 'bg-gray-100 text-gray-700',
                                    'cta' => 'Mula Eksperimen',
                                ],
                            };
                        @endphp

                        <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-indigo-300 hover:shadow-md">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center rounded-md bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700">
                                        {{ $experiment->code }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusMeta['classes'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </div>

                                <h3 class="mt-4 text-base font-semibold text-gray-900">
                                    {{ $experiment->title }}
                                </h3>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                    <span class="rounded bg-gray-100 px-2 py-0.5 font-medium text-gray-700">
                                        SP {{ $experiment->sp_code }}
                                    </span>
                                    <span class="rounded bg-blue-50 px-2 py-0.5 font-medium text-blue-700">
                                        {{ $experiment->template_type === 'short_report' ? 'Laporan Ringkas' : 'Laporan Penuh' }}
                                    </span>
                                </div>

                                <p class="mt-3 line-clamp-3 text-sm text-gray-600">
                                    {{ $experiment->experiment_notes }}
                                </p>
                            </div>

                            <div class="mt-6 border-t border-gray-100 pt-4">
                                <a
                                    href="{{ route('modul1.experiments.show', $experiment->code) }}"
                                    class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                >
                                    {{ $statusMeta['cta'] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
