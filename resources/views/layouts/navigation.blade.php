<nav x-data="{ open: false }" class="sticky top-0 z-30 border-b-2 border-sky-100 bg-white/95 shadow-sm backdrop-blur">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex items-center">
                <!-- Brand Logo -->
                <div class="flex shrink-0 items-center">
                    <a
                        href="{{ Auth::user()->isTeacher() ? route('guru.dashboard') : route('modul1.index') }}"
                        class="flex items-center gap-2.5 rounded-2xl px-2 py-1 transition hover:bg-sky-50"
                    >
                        <span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-sm">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </span>
                        <div class="leading-tight">
                            <span class="font-display block text-lg font-bold tracking-tight text-sky-900">SciPlay</span>
                            <span class="block text-[11px] font-bold text-sky-600">Sains Tahun 5</span>
                        </div>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden items-center space-x-2 sm:ms-8 sm:flex">
                    @if (Auth::user()->isTeacher())
                        <a
                            href="{{ route('guru.dashboard') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold transition {{ request()->routeIs('guru.*') ? 'bg-sky-100 text-sky-800 shadow-sm' : 'text-slate-600 hover:bg-sky-50 hover:text-sky-700' }}"
                        >
                            <span>Dashboard Guru</span>
                        </a>
                    @else
                        <a
                            href="{{ route('modul1.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-sm font-bold transition {{ request()->routeIs('modul1.*') ? 'bg-sky-100 text-sky-800 shadow-sm' : 'text-slate-600 hover:bg-sky-50 hover:text-sky-700' }}"
                        >
                            <span>Modul 1: Litar Elektrik</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:ms-6 sm:flex sm:items-center sm:gap-3">
                <span class="rounded-full px-3 py-1 text-xs font-extrabold {{ Auth::user()->isTeacher() ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ Auth::user()->isTeacher() ? 'Guru' : (Auth::user()->class_name ?? 'Murid') }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-2 text-sm font-bold text-sky-900 transition hover:bg-sky-100 focus:outline-none">
                            <div>{{ Auth::user()->name }}</div>
                            <svg class="h-4 w-4 fill-current text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil Akaun
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link
                                :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();"
                            >
                                Log Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-xl p-2 text-sky-700 transition hover:bg-sky-100 focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-sky-100 bg-white sm:hidden">
        <div class="space-y-1 px-4 pb-3 pt-2">
            @if (Auth::user()->isTeacher())
                <a href="{{ route('guru.dashboard') }}" class="block rounded-xl px-3 py-2 text-sm font-bold {{ request()->routeIs('guru.*') ? 'bg-sky-100 text-sky-900' : 'text-slate-700 hover:bg-sky-50' }}">
                    Dashboard Guru
                </a>
            @else
                <a href="{{ route('modul1.index') }}" class="block rounded-xl px-3 py-2 text-sm font-bold {{ request()->routeIs('modul1.*') ? 'bg-sky-100 text-sky-900' : 'text-slate-700 hover:bg-sky-50' }}">
                    Modul 1: Litar Elektrik
                </a>
            @endif
        </div>

        <div class="border-t border-sky-100 pb-3 pt-3">
            <div class="px-4">
                <div class="text-base font-bold text-slate-800">{{ Auth::user()->name }}</div>
                <div class="text-xs font-semibold text-slate-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1 px-2">
                <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-sky-50">
                    Profil Akaun
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="block w-full rounded-xl px-3 py-2 text-left text-sm font-semibold text-red-600 hover:bg-red-50">
                        Log Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
