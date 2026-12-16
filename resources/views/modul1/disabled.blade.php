<x-app-layout>
    <div class="py-14">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl border-2 border-amber-200 bg-white p-8 text-center shadow-lg sm:p-10">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-amber-100 text-amber-600">
                    <svg class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>

                <span class="mt-4 inline-block rounded-full bg-sky-100 px-3.5 py-1 text-xs font-extrabold uppercase tracking-wide text-sky-800">
                    Notis Modul 1
                </span>

                <h1 class="mt-3 text-2xl font-bold text-slate-900">
                    Modul 1 Belum Diaktifkan untuk Kumpulan Anda
                </h1>

                <p class="mt-3 text-base leading-relaxed text-slate-600">
                    Akses ke <strong>Modul 1: Litar Bersiri dan Litar Selari</strong> sedang ditutup buat sementara waktu oleh Cikgu Sains. Jangan risau — beritahu guru kamu untuk mengaktifkan semula akses apabila kelas bersedia.
                </p>

                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-2xl bg-gradient-to-r from-amber-400 to-orange-500 px-6 py-3 text-sm font-extrabold text-white shadow-md transition hover:from-amber-500 hover:to-orange-600"
                        >
                            Log Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
