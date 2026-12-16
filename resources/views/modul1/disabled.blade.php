<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Akses Modul 1 Disekat
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-red-200 bg-white p-8 text-center shadow-sm">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                    </svg>
                </div>

                <h3 class="mt-4 text-lg font-semibold text-gray-900">
                    Modul 1 Belum Diaktifkan untuk Kumpulan Anda
                </h3>
                <p class="mt-2 text-sm text-gray-600">
                    Akses ke Modul 1 (Litar Bersiri dan Litar Selari) telah disekat buat sementara waktu oleh guru anda. Sila hubungi guru Sains anda untuk mengaktifkan semula akses.
                </p>

                <div class="mt-6 flex justify-center">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-lg bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700"
                        >
                            Log Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
