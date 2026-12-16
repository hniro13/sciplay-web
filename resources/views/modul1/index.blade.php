<x-app-layout>
    @php
        $totalExperiments = $experimentItems->count();
        $completedCount = $statusCounts['completed'] ?? 0;
        $inProgressCount = $statusCounts['in_progress'] ?? 0;
        $notStartedCount = $statusCounts['not_started'] ?? 0;
        $progressPercent = $totalExperiments > 0 ? (int) round(($completedCount / $totalExperiments) * 100) : 0;
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            {{-- Notis Mesra jika Modul 1 disekat --}}
            @if ($permission && $permission->modul1_enabled === false)
                <div class="rounded-3xl border-2 border-amber-300 bg-amber-50 p-6 text-amber-900 shadow-sm">
                    <h2 class="text-lg font-bold">Modul 1 Belum Diaktifkan Buat Masa Ini</h2>
                    <p class="mt-1 text-sm font-medium">
                        Guru kamu sedang menyekat akses Modul 1 buat sementara waktu. Sila tunggu arahan Cikgu Sains sebelum memulakan eksperimen.
                    </p>
                </div>
            @endif

            {{-- Hero Modul 1 + Bar Kemajuan Keseluruhan --}}
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-500 via-sky-500 to-sky-600 p-6 text-white shadow-lg sm:p-8">
                <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-amber-300/25 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-12 left-10 h-36 w-36 rounded-full bg-white/15 blur-xl"></div>

                <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3.5 py-1 text-xs font-extrabold uppercase tracking-wider text-white backdrop-blur-sm">
                            Sains Tahun 5 &bull; DSKP 5.2
                        </span>
                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                            Modul 1: Litar Bersiri dan Litar Selari
                        </h1>
                        <p class="mt-2 text-sm font-semibold text-sky-50 sm:text-base">
                            Hai, {{ Auth::user()->name }}! Terokai 6 eksperimen interaktif (E1.1&ndash;E1.6), uji kecerahan mentol secara 3D, dan lengkapkan laporan sains kamu.
                        </p>
                    </div>

                    {{-- Kad Kemajuan Keseluruhan --}}
                    <div class="w-full rounded-2xl bg-white/95 p-5 text-slate-800 shadow-md lg:w-96">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wide text-sky-700">
                                Kemajuan Modul 1 (E1.1&ndash;E1.6)
                            </span>
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-extrabold text-amber-800">
                                {{ $progressPercent }}%
                            </span>
                        </div>

                        <div class="mt-2.5 h-4 w-full overflow-hidden rounded-full bg-sky-100 p-0.5">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-amber-400 via-orange-400 to-emerald-500 transition-all duration-500"
                                style="width: {{ max($progressPercent, $completedCount > 0 ? 12 : 4) }}%"
                            ></div>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs font-bold">
                            <div class="rounded-xl bg-slate-100 px-2 py-2 text-slate-700">
                                <span class="block text-base font-extrabold text-slate-900">{{ $notStartedCount }}</span>
                                Belum Mula
                            </div>
                            <div class="rounded-xl bg-amber-100 px-2 py-2 text-amber-900">
                                <span class="block text-base font-extrabold text-amber-900">{{ $inProgressCount }}</span>
                                Sedang Dibuat
                            </div>
                            <div class="rounded-xl bg-emerald-100 px-2 py-2 text-emerald-900">
                                <span class="block text-base font-extrabold text-emerald-800">{{ $completedCount }}</span>
                                Selesai
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Grid Kad Eksperimen E1.1–E1.6 --}}
            @if ($experimentItems->isEmpty())
                <div class="rounded-3xl border-2 border-dashed border-sky-200 bg-white p-10 text-center shadow-sm">
                    <p class="text-base font-bold text-slate-700">Tiada eksperimen Modul 1 ditemui buat masa ini.</p>
                    <p class="mt-1 text-sm text-slate-500">Sila hubungi guru Sains anda untuk bantuan.</p>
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
                                    'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'cardBorder' => 'border-emerald-200 hover:border-emerald-400',
                                    'codeBadge' => 'bg-emerald-500 text-white',
                                    'cta' => 'Lihat Semula & Laporan',
                                    'ctaClasses' => 'bg-emerald-500 hover:bg-emerald-600 text-white shadow-emerald-200',
                                ],
                                'in_progress' => [
                                    'label' => 'Sedang Dibuat',
                                    'badge' => 'bg-amber-100 text-amber-900 border-amber-200',
                                    'cardBorder' => 'border-amber-200 hover:border-amber-400',
                                    'codeBadge' => 'bg-amber-500 text-white',
                                    'cta' => 'Teruskan Eksperimen',
                                    'ctaClasses' => 'bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-white shadow-amber-200',
                                ],
                                default => [
                                    'label' => 'Belum Mula',
                                    'badge' => 'bg-sky-100 text-sky-800 border-sky-200',
                                    'cardBorder' => 'border-sky-100 hover:border-sky-300',
                                    'codeBadge' => 'bg-sky-500 text-white',
                                    'cta' => 'Mula Eksperimen',
                                    'ctaClasses' => 'bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-white shadow-amber-200',
                                ],
                            };
                        @endphp

                        <article class="flex flex-col justify-between rounded-3xl border-2 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md {{ $statusMeta['cardBorder'] }}">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-display inline-flex items-center rounded-2xl px-3.5 py-1.5 text-sm font-bold shadow-sm {{ $statusMeta['codeBadge'] }}">
                                        {{ $experiment->code }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-extrabold {{ $statusMeta['badge'] }}">
                                        @if ($status === 'completed')
                                            <span>&check;</span>
                                        @endif
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </div>

                                <h2 class="mt-4 text-lg font-bold leading-snug text-slate-900">
                                    {{ $experiment->title }}
                                </h2>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-bold">
                                    <span class="rounded-xl bg-sky-50 px-2.5 py-1 text-sky-800">
                                        SP {{ $experiment->sp_code }}
                                    </span>
                                    <span class="rounded-xl bg-amber-50 px-2.5 py-1 text-amber-800">
                                        {{ $experiment->template_type === 'short_report' ? 'Laporan Ringkas' : 'Laporan Penuh' }}
                                    </span>
                                </div>

                                <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                    {{ $experiment->experiment_notes }}
                                </p>
                            </div>

                            <div class="mt-6 pt-2">
                                <a
                                    href="{{ route('modul1.experiments.show', $experiment->code) }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-2xl px-5 py-3 text-sm font-extrabold shadow-md transition focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 {{ $statusMeta['ctaClasses'] }}"
                                >
                                    <span>{{ $statusMeta['cta'] }}</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
