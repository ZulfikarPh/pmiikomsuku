@php
    use App\Models\ProfilKomisariat;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Storage;

    $komisariat = $komisariat ?? ProfilKomisariat::utama();
    $namaKomisariat = $komisariat?->nama_komisariat ?? 'Sahabat Sunan Kudus';
    $logoKomisariatPath = $komisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $logoKomisariatUrl = $hasLogoKomisariat ? Storage::disk('public')->url($logoKomisariatPath) : null;
    $authUser = Auth::user();
@endphp

<nav x-data="{ open: false }" class="bg-white/95 backdrop-blur border-b border-slate-200 sticky top-0 z-40">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <!-- Logo Komisariat -->
                <div class="shrink-0 flex items-center gap-2.5">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        @if ($logoKomisariatUrl)
                            <img
                                src="{{ $logoKomisariatUrl }}"
                                alt="Logo {{ $namaKomisariat }}"
                                class="block h-9 w-9 rounded-lg object-contain bg-slate-100 p-1 border border-slate-200/80 shrink-0"
                            >
                        @else
                            <div class="h-9 w-9 rounded-lg bg-blue-950 text-amber-300 font-extrabold flex items-center justify-center text-xs shrink-0">
                                PK
                            </div>
                        @endif
                        <span class="hidden lg:inline-block text-sm font-extrabold tracking-tight text-blue-950">
                            {{ $namaKomisariat }}
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-6 sm:-my-px sm:ms-8 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    <x-nav-link :href="route('kaderisasi.index')" :active="request()->routeIs('kaderisasi.*')">
                        {{ __('Kaderisasi') }}
                    </x-nav-link>

                    <x-nav-link :href="route('publikasi.index')" :active="request()->routeIs('publikasi.*')">
                        {{ __('Publikasi') }}
                    </x-nav-link>

                    <x-nav-link :href="route('administrasi.index')" :active="request()->routeIs('administrasi.*')">
                        {{ __('Administrasi') }}
                    </x-nav-link>

                    @hasanyrole('superadmin|admin_komisariat|admin_rayon')
                        <x-nav-link :href="route('anggota.index')" :active="request()->routeIs('anggota.*')">
                            {{ __('Anggota') }}
                        </x-nav-link>

                        <x-nav-link :href="route('organisasi.kelola')" :active="request()->routeIs('organisasi.*')">
                            {{ __('Organisasi') }}
                        </x-nav-link>
                    @endhasanyrole
                </div>
            </div>

            <!-- Settings Dropdown -->
            @if ($authUser)
                <div class="hidden sm:flex sm:items-center sm:ms-6">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 px-3 py-1.5 border border-slate-200 text-sm leading-4 font-semibold rounded-lg text-slate-700 bg-slate-50 hover:bg-slate-100 hover:text-blue-950 focus:outline-none transition ease-in-out duration-150">
                                <span>{{ $authUser->name }}</span>
                                <svg class="fill-current h-4 w-4 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profil.edit')">
                                {{ __('Profil Anggota') }}
                            </x-dropdown-link>

                            @if (Route::has('profile.edit'))
                                <x-dropdown-link :href="route('profile.edit')">
                                    {{ __('Pengaturan Akun') }}
                                </x-dropdown-link>
                            @endif

                            @if (Route::has('beranda'))
                                <x-dropdown-link :href="route('beranda')" target="_blank">
                                    {{ __('Lihat Portal Publik') }}
                                </x-dropdown-link>
                            @endif

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault();
                                                    this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            @endif

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-lg text-slate-500 hover:text-blue-950 hover:bg-slate-100 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-white border-t border-slate-100">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('kaderisasi.index')" :active="request()->routeIs('kaderisasi.*')">
                {{ __('Kaderisasi') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('publikasi.index')" :active="request()->routeIs('publikasi.*')">
                {{ __('Publikasi') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('administrasi.index')" :active="request()->routeIs('administrasi.*')">
                {{ __('Administrasi') }}
            </x-responsive-nav-link>

            @hasanyrole('superadmin|admin_komisariat|admin_rayon')
                <x-responsive-nav-link :href="route('anggota.index')" :active="request()->routeIs('anggota.*')">
                    {{ __('Anggota') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('organisasi.kelola')" :active="request()->routeIs('organisasi.*')">
                    {{ __('Organisasi') }}
                </x-responsive-nav-link>
            @endhasanyrole
        </div>

        @if ($authUser)
            <!-- Responsive Settings Options -->
            <div class="pt-4 pb-3 border-t border-slate-200">
                <div class="px-4">
                    <div class="font-semibold text-base text-slate-800">{{ $authUser->name }}</div>
                    <div class="font-medium text-xs text-slate-500">{{ $authUser->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profil.edit')">
                        {{ __('Profil Anggota') }}
                    </x-responsive-nav-link>

                    @if (Route::has('profile.edit'))
                        <x-responsive-nav-link :href="route('profile.edit')">
                            {{ __('Pengaturan Akun') }}
                        </x-responsive-nav-link>
                    @endif

                    @if (Route::has('beranda'))
                        <x-responsive-nav-link :href="route('beranda')">
                            {{ __('Lihat Portal Publik') }}
                        </x-responsive-nav-link>
                    @endif

                    <!-- Authentication -->
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault();
                                            this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @endif
    </div>
</nav>
