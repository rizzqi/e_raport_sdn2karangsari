<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - E-Raport SDN 2 Karangsari</title>
    @php
        try {
            $navSekolah = \Illuminate\Support\Facades\Schema::hasTable('sekolah') ? \App\Models\Sekolah::first() : null;
        } catch (\Throwable $e) {
            $navSekolah = null;
        }
        $navLogo = ($navSekolah && $navSekolah->logo_kanan && file_exists(public_path('storage/' . $navSekolah->logo_kanan)))
            ? asset('storage/' . $navSekolah->logo_kanan)
            : (($navSekolah && $navSekolah->logo && file_exists(public_path('storage/' . $navSekolah->logo))) ? asset('storage/' . $navSekolah->logo) : null);
        if (!$navLogo && file_exists(public_path('storage/sekolah/logo_kanan_6ace3397cbcc5.png'))) {
            $navLogo = asset('storage/sekolah/logo_kanan_6ace3397cbcc5.png');
        }
    @endphp
    @if($navLogo)
        <link rel="icon" type="image/png" href="{{ $navLogo }}">
    @endif
    
    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                        },
                        school: {
                            blue: '#1e3a8a',
                            darkblue: '#172554',
                            accent: '#f59e0b',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Inter', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white !important; color: black !important; }
        }
        /* Mobile safe-area padding */
        .pb-safe {
            padding-bottom: env(safe-area-inset-bottom, 0.75rem);
        }
        /* Mobile friendly scrollbars */
        .scrollbar-thin::-webkit-scrollbar {
            height: 4px;
            width: 4px;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }

        /* Kompatibilitas utilitas Tailwind v4 pada Tailwind v3 CDN */
        .shadow-2xs {
            box-shadow: 0 1px 0 0 rgb(0 0 0 / 0.05);
        }
        .shadow-xs {
            box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        }
        .backdrop-blur-xs {
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
        }

        /* Unified Dropdown & Mobile Bottom Sheet */
        .dropdown {
            position: relative;
        }
        .dropdown-menu {
            z-index: 50;
        }
        @media (max-width: 639.98px) {
            .dropdown-menu {
                position: fixed !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                top: auto !important;
                width: 100% !important;
                max-width: 100vw !important;
                max-height: 75vh !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
                padding-bottom: calc(76px + env(safe-area-inset-bottom, 0px)) !important;
                z-index: 60 !important;
                border-radius: 1.25rem 1.25rem 0 0 !important;
                margin: 0 !important;
                border-left: none !important;
                border-right: none !important;
                border-bottom: none !important;
                box-shadow: 0 -10px 30px -5px rgba(0, 0, 0, 0.3) !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-[#f8fafc] text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    <!-- Top Navigation Bar (Elegan & Modern) -->
    @php
        $isNavInputNilai = request()->routeIs('input-nilai')
            || request()->routeIs('kelas.input-nilai')
            || (request()->routeIs('kelas.mapel.nilai') && request('tab', 'mapel') !== 'formatif');
        $isNavAbsensi = request()->routeIs('absensi-harian.*')
            || request()->routeIs('kelas.absensi-harian.*')
            || request()->routeIs('kelas.kartu-peserta')
            || request()->routeIs('kelas.daftar-hadir')
            || request()->routeIs('kelas.daftar-hadir.*');
        $isNavRombel = (request()->routeIs('kelas.*') || request()->routeIs('nilai.*'))
            && ! $isNavAbsensi
            && ! $isNavInputNilai;
        $isNavDataSekolah = $isNavRombel || request()->routeIs('siswa.*');
    @endphp
    <header class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white shadow-lg shadow-slate-950/25 sticky top-0 z-40 no-print border-b border-indigo-500/20 backdrop-blur-md" x-data="{ mobileMenuOpen: false }" @toggle-mobile-menu.window="mobileMenuOpen = !mobileMenuOpen" @keydown.escape.window="mobileMenuOpen = false">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-2">
                <!-- Brand & Logo -->
                <div class="flex items-center space-x-2.5 sm:space-x-3 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 sm:space-x-3 group">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md shadow-emerald-500/20 ring-2 ring-emerald-400/30 group-hover:scale-105 transition-all duration-200 shrink-0">
                            @if($navLogo)
                                <img src="{{ $navLogo }}" alt="Logo SDN 2 Karangsari" class="w-full h-full object-contain">
                            @else
                                <i class="fa-solid fa-graduation-cap text-emerald-700 text-lg"></i>
                            @endif
                        </div>
                        <div>
                            <span class="font-black text-sm lg:text-base tracking-tight block leading-tight text-white group-hover:text-emerald-300 transition-colors">E-RAPORT</span>
                            <span class="text-[9.5px] lg:text-[10px] text-emerald-400 font-bold block leading-none tracking-widest mt-0.5 uppercase">SDN 2 KARANGSARI</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <nav class="hidden md:flex items-center space-x-1 lg:space-x-1.5 text-[11px] lg:text-xs font-semibold">
                    <!-- 1. Dashboard -->
                    <a href="{{ route('dashboard') }}" class="px-2.5 lg:px-3.5 py-2 rounded-xl whitespace-nowrap transition-all duration-150 flex items-center gap-1.5 lg:gap-2 {{ request()->routeIs('dashboard') ? 'bg-white/15 text-white font-bold shadow-xs border border-white/20 ring-1 ring-white/10' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                        <i class="fa-solid fa-house w-4 text-center {{ request()->routeIs('dashboard') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <!-- 2. Tombol Cepat: Input Nilai Langsung Sesuai Kelas Wali yang Login -->
                    <a href="{{ route('input-nilai') }}" class="px-2.5 lg:px-3.5 py-2 rounded-xl whitespace-nowrap transition-all duration-150 flex items-center gap-1.5 lg:gap-2 {{ $isNavInputNilai ? 'bg-emerald-600 text-white font-black shadow-md border border-emerald-400/40 ring-1 ring-emerald-300/30' : 'text-emerald-300 hover:text-white hover:bg-white/10 font-bold' }}" title="Langsung Buka Lembar Nilai Rapor Kelas Saya">
                        <i class="fa-solid fa-pen-to-square w-4 text-center {{ $isNavInputNilai ? 'text-white' : 'text-emerald-400' }}"></i>
                        <span>Input Nilai</span>
                    </a>

                    <!-- 3. Absensi Harian -->
                    <a href="{{ route('absensi-harian.index') }}" class="px-2.5 lg:px-3.5 py-2 rounded-xl whitespace-nowrap transition-all duration-150 flex items-center gap-1.5 lg:gap-2 {{ $isNavAbsensi ? 'bg-white/15 text-white font-bold shadow-xs border border-white/20 ring-1 ring-white/10' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                        <i class="fa-solid fa-calendar-check w-4 text-center {{ $isNavAbsensi ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                        <span>Absensi Harian</span>
                    </a>

                    <!-- 4. Dropdown Data Sekolah (Gabungan Kelas & Data Siswa) -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click="open = !open" type="button"
                            class="px-2.5 lg:px-3.5 py-2 rounded-xl whitespace-nowrap transition-all duration-150 flex items-center gap-1.5 lg:gap-2 focus:outline-none select-none {{ $isNavDataSekolah ? 'bg-white/15 text-white font-bold shadow-xs border border-white/20 ring-1 ring-white/10' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-school w-4 text-center {{ $isNavDataSekolah ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                            <span>Data Sekolah</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-75 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                        </button>
                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute left-0 mt-2 w-64 bg-white rounded-2xl shadow-2xl py-1.5 text-slate-800 text-xs border border-slate-100 z-50 divide-y divide-slate-100"
                             style="display: none;">
                            <div class="py-1">
                                <a href="{{ route('kelas.index') }}" @click="open = false"
                                   class="flex items-center px-4 py-2.5 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ $isNavRombel ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center mr-3 shrink-0 shadow-xs">
                                        <i class="fa-solid fa-chalkboard-user text-sm"></i>
                                    </div>
                                    <div>
                                        <span class="block font-bold">Rombel (Kelas)</span>
                                        <span class="text-[10px] text-slate-400 font-normal">Daftar kelas, rombel & wali</span>
                                    </div>
                                </a>
                                <a href="{{ route('siswa.index') }}" @click="open = false"
                                   class="flex items-center px-4 py-2.5 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('siswa.*') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                    <div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center mr-3 shrink-0 shadow-xs">
                                        <i class="fa-solid fa-user-graduate text-sm"></i>
                                    </div>
                                    <div>
                                        <span class="block font-bold">Data Siswa</span>
                                        <span class="text-[10px] text-slate-400 font-normal">Buku induk & data mutasi</span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Dropdown Menu Lainnya (Riwayat Cetak & Ringkasan Administrator) -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button @click="open = !open" type="button"
                            class="px-2.5 lg:px-3.5 py-2 rounded-xl whitespace-nowrap transition-all duration-150 flex items-center gap-1.5 lg:gap-2 focus:outline-none select-none {{ request()->routeIs('raport.riwayat') || request()->routeIs('sekolah.*') || request()->routeIs('tahun-ajaran.*') || request()->routeIs('mapel.*') || request()->routeIs('users.*') ? 'bg-white/15 text-white font-bold shadow-xs border border-white/20 ring-1 ring-white/10' : 'text-slate-300 hover:text-white hover:bg-white/10' }}">
                            <i class="fa-solid fa-ellipsis w-4 text-center {{ request()->routeIs('raport.riwayat') || request()->routeIs('sekolah.*') || request()->routeIs('tahun-ajaran.*') || request()->routeIs('mapel.*') || request()->routeIs('users.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                            <span>Lainnya</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-75 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                        </button>
                        <div x-show="open"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute right-0 mt-2 {{ auth()->user()->isAdmin() ? 'w-72' : 'w-64' }} bg-white rounded-2xl shadow-2xl py-2 text-slate-800 text-xs border border-slate-100 z-50 divide-y divide-slate-100"
                             style="display: none;">
                            
                            <!-- Riwayat Cetak -->
                            <div class="py-1">
                                <a href="{{ route('raport.riwayat') }}" @click="open = false"
                                   class="flex items-center px-4 py-2.5 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('raport.riwayat') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center mr-3 shrink-0 shadow-xs">
                                        <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                                    </div>
                                    <div>
                                        <span class="block font-bold">Riwayat Cetak</span>
                                        <span class="text-[10px] text-slate-400 font-normal">Arsip cetak &amp; unduh rapor</span>
                                    </div>
                                </a>
                            </div>

                            @if(auth()->user()->isAdmin())
                                <!-- Bagian Ringkas Administrator -->
                                <div class="py-1.5">
                                    <div class="px-4 py-1 text-[10px] font-black uppercase text-slate-400 bg-slate-50 tracking-wider flex items-center justify-between">
                                        <span>Administrator</span>
                                        <span class="text-[9px] font-bold text-emerald-600 bg-emerald-100 px-1.5 py-0.5 rounded">Sistem</span>
                                    </div>
                                    <div class="mt-1 space-y-0.5">
                                        <a href="{{ route('sekolah.edit') }}" @click="open = false"
                                           class="flex items-center px-4 py-2 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('sekolah.*') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                            <i class="fa-solid fa-school text-emerald-600 w-5 text-center mr-2.5 text-xs"></i>
                                            <span class="font-semibold">Identitas Sekolah</span>
                                        </a>
                                        <a href="{{ route('tahun-ajaran.index') }}" @click="open = false"
                                           class="flex items-center px-4 py-2 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('tahun-ajaran.*') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                            <i class="fa-solid fa-calendar text-blue-600 w-5 text-center mr-2.5 text-xs"></i>
                                            <span class="font-semibold">Tahun Ajaran</span>
                                        </a>
                                        <a href="{{ route('mapel.index') }}" @click="open = false"
                                           class="flex items-center px-4 py-2 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('mapel.*') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                            <i class="fa-solid fa-book text-amber-600 w-5 text-center mr-2.5 text-xs"></i>
                                            <span class="font-semibold">Mapel, Pembiasaan &amp; Ekskul</span>
                                        </a>
                                        <a href="{{ route('users.index') }}" @click="open = false"
                                           class="flex items-center px-4 py-2 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 transition font-medium {{ request()->routeIs('users.*') ? 'bg-emerald-50/70 text-emerald-800 font-bold' : '' }}">
                                            <i class="fa-solid fa-users text-purple-600 w-5 text-center mr-2.5 text-xs"></i>
                                            <span class="font-semibold">Kelola Pengguna</span>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </nav>

                <!-- User Profile & Action Buttons -->
                <div class="flex items-center space-x-2 shrink-0">
                    <!-- User Pill Badge -->
                    <a href="{{ route('profil.edit') }}" title="Pengaturan Profil & Sandi" class="flex items-center gap-2 py-1 px-2 lg:px-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 transition group">
                        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-emerald-500 to-teal-400 group-hover:from-emerald-400 group-hover:to-teal-300 text-white font-black text-xs flex items-center justify-center shadow-xs transition shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                        <div class="hidden lg:block text-left">
                            <span class="block text-xs font-bold leading-none text-white truncate max-w-[130px] group-hover:text-emerald-200 transition">{{ auth()->user()->name }}</span>
                            <span class="inline-block text-[10px] uppercase font-extrabold tracking-wider text-emerald-300 mt-0.5">
                                {{ match (auth()->user()->role) {
                                    'admin' => 'Administrator',
                                    'kepsek' => 'Kepala Sekolah',
                                    'guru' => 'Guru Mapel',
                                    default => 'Wali Kelas',
                                } }}
                            </span>
                        </div>
                    </a>

                    <form action="{{ route('logout') }}" method="POST"
                          onsubmit="return window.confirmFormSubmit(event, { title: 'Keluar dari Aplikasi?', message: 'Pastikan seluruh perubahan nilai atau absensi sudah tersimpan sebelum keluar.', confirmText: 'Ya, Keluar', tone: 'danger', icon: 'fa-arrow-right-from-bracket' })">
                        @csrf
                        <button type="submit" title="Keluar dari Aplikasi" class="w-8 h-8 rounded-xl bg-rose-500/15 hover:bg-rose-600 text-rose-300 hover:text-white transition-all duration-150 flex items-center justify-center border border-rose-500/20 shadow-2xs hover:scale-105 cursor-pointer">
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                        </button>
                    </form>

                    <!-- Mobile Hamburger Button -->
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button" class="md:hidden w-8 h-8 rounded-xl hover:bg-white/10 text-slate-200 transition flex items-center justify-center focus:outline-none" title="Menu Navigasi">
                        <i class="fa-solid text-sm" :class="mobileMenuOpen ? 'fa-xmark' : 'fa-bars'"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation Menu (Drawer Khusus HP) -->
        <div x-show="mobileMenuOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-3"
             class="md:hidden border-t border-white/10 bg-[#0f172a] px-4 pt-3.5 pb-5 space-y-2 text-xs font-semibold max-h-[calc(100vh-4rem)] overflow-y-auto"
             style="display: none;">

            <!-- Mobile User Profile Card -->
            <div class="p-3 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 mb-2">
                <a href="{{ route('profil.edit') }}" class="flex items-center gap-3 min-w-0 flex-1 hover:opacity-80 transition">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-white font-black text-sm flex items-center justify-center shrink-0 shadow-md">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold text-white truncate">{{ auth()->user()->name }}</span>
                        <span class="inline-block text-[9px] uppercase font-extrabold tracking-wider text-emerald-300 mt-0.5">
                            {{ match (auth()->user()->role) {
                                'admin' => 'Administrator',
                                'kepsek' => 'Kepala Sekolah',
                                'guru' => 'Guru Mapel',
                                default => 'Wali Kelas',
                            } }} &bull; Ubah Profil
                        </span>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="shrink-0"
                      onsubmit="return window.confirmFormSubmit(event, { title: 'Keluar dari Aplikasi?', message: 'Pastikan seluruh perubahan nilai atau absensi sudah tersimpan sebelum keluar.', confirmText: 'Ya, Keluar', tone: 'danger', icon: 'fa-arrow-right-from-bracket' })">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-600 text-rose-300 hover:text-white transition text-[11px] font-bold border border-rose-500/30 flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>

            <div class="space-y-1">
                <!-- 1. Dashboard -->
                <a href="{{ route('dashboard') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10' }}">
                    <i class="fa-solid fa-house w-6 text-center mr-2 text-sm {{ request()->routeIs('dashboard') ? 'text-white' : 'text-emerald-400' }}"></i>
                    <span>Dashboard</span>
                </a>

                <!-- 2. Input Nilai Langsung Sesuai Kelas Wali -->
                <a href="{{ route('input-nilai') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2.5 rounded-xl transition {{ $isNavInputNilai ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-emerald-300 hover:bg-white/10 font-bold' }}">
                    <i class="fa-solid fa-pen-to-square w-6 text-center mr-2 text-sm text-emerald-400"></i>
                    <span>Input Nilai (Kelas Saya)</span>
                </a>

                <!-- 3. Absensi Harian -->
                <a href="{{ route('absensi-harian.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2.5 rounded-xl transition {{ $isNavAbsensi ? 'bg-amber-500 text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10' }}">
                    <i class="fa-solid fa-calendar-check w-6 text-center mr-2 text-sm {{ $isNavAbsensi ? 'text-white' : 'text-amber-400' }}"></i>
                    <span>Absensi Harian</span>
                </a>

                <!-- 4. Data Sekolah (Gabungan Kelas & Data Siswa) -->
                <div class="pt-2">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-school text-emerald-400 text-xs"></i>
                        <span>Data Sekolah</span>
                    </p>
                    <div class="pl-2 space-y-1 border-l-2 border-emerald-500/30 ml-3">
                        <a href="{{ route('kelas.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2 rounded-xl transition {{ $isNavRombel ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10' }}">
                            <i class="fa-solid fa-chalkboard-user w-5 text-center mr-2 text-xs text-emerald-400"></i>
                            <span>Rombel (Kelas)</span>
                        </a>
                        <a href="{{ route('siswa.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('siswa.*') ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10' }}">
                            <i class="fa-solid fa-user-graduate w-5 text-center mr-2 text-xs text-teal-400"></i>
                            <span>Data Siswa</span>
                        </a>
                    </div>
                </div>

                <!-- 5. Lainnya (Riwayat Cetak & Administrator) -->
                <div class="pt-2">
                    <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-ellipsis text-emerald-400 text-xs"></i>
                        <span>Lainnya</span>
                    </p>
                    <div class="pl-2 space-y-1 border-l-2 border-slate-700 ml-3">
                        <a href="{{ route('raport.riwayat') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-2 rounded-xl transition {{ request()->routeIs('raport.riwayat') ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10' }}">
                            <i class="fa-solid fa-clock-rotate-left w-5 text-center mr-2 text-xs text-blue-400"></i>
                            <span>Riwayat Cetak Raport</span>
                        </a>

                        @if(auth()->user()->isAdmin())
                            <div class="pt-2 mt-1 border-t border-white/5 space-y-1">
                                <span class="px-3 text-[9px] font-bold uppercase tracking-wider text-slate-400 block">Pengaturan Administrator</span>
                                <a href="{{ route('sekolah.edit') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-1.5 rounded-xl hover:bg-white/10 transition text-slate-300 {{ request()->routeIs('sekolah.*') ? 'bg-white/10 text-white font-bold' : '' }}">
                                    <i class="fa-solid fa-school w-5 text-center mr-2 text-xs text-emerald-400"></i>
                                    <span>Identitas Sekolah</span>
                                </a>
                                <a href="{{ route('tahun-ajaran.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-1.5 rounded-xl hover:bg-white/10 transition text-slate-300 {{ request()->routeIs('tahun-ajaran.*') ? 'bg-white/10 text-white font-bold' : '' }}">
                                    <i class="fa-solid fa-calendar w-5 text-center mr-2 text-xs text-blue-400"></i>
                                    <span>Tahun Ajaran</span>
                                </a>
                                <a href="{{ route('mapel.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-1.5 rounded-xl hover:bg-white/10 transition text-slate-300 {{ request()->routeIs('mapel.*') ? 'bg-white/10 text-white font-bold' : '' }}">
                                    <i class="fa-solid fa-book w-5 text-center mr-2 text-xs text-amber-400"></i>
                                    <span>Mapel, Pembiasaan &amp; Ekskul</span>
                                </a>
                                <a href="{{ route('users.index') }}" @click="mobileMenuOpen = false" class="flex items-center px-3 py-1.5 rounded-xl hover:bg-white/10 transition text-slate-300 {{ request()->routeIs('users.*') ? 'bg-white/10 text-white font-bold' : '' }}">
                                    <i class="fa-solid fa-users w-5 text-center mr-2 text-xs text-purple-400"></i>
                                    <span>Kelola Pengguna</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Global Floating Toast Notification System (Modern, Auto-dismiss, Pause-on-hover, Context-aware) -->
    <div id="appToastContainer" class="fixed top-20 left-4 right-4 sm:left-auto sm:right-6 z-50 flex flex-col gap-3 sm:max-w-sm sm:w-full pointer-events-none no-print">
        @if(session('success'))
            @php
                $msg = session('success');
                $isDelete = preg_match('/hapus|kosongkan/i', $msg);
                $isLogin = preg_match('/selamat datang|masuk/i', $msg);
            @endphp
            <div x-data="{ show: true, progress: 100, paused: false }"
                 x-init="
                    let timer = setInterval(() => { if (paused) return; progress -= 2; if (progress <= 0) { show = false; clearInterval(timer); } }, 100);
                 "
                 @mouseenter="paused = true"
                 @mouseleave="paused = false"
                 x-show="show"
                 x-transition:enter="transform ease-out duration-300 transition"
                 x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
                 x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 role="status"
                 class="pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border border-slate-200 overflow-hidden">
                <div class="p-4 flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl {{ $isDelete ? 'bg-rose-100 text-rose-600' : ($isLogin ? 'bg-emerald-100 text-emerald-600' : 'bg-emerald-100 text-emerald-700') }} flex items-center justify-center shrink-0 text-sm shadow-xs">
                        @if($isDelete)
                            <i class="fa-solid fa-trash-can"></i>
                        @elseif($isLogin)
                            <i class="fa-solid fa-user-check"></i>
                        @else
                            <i class="fa-solid fa-circle-check"></i>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <p class="text-xs font-bold text-slate-900">
                            @if($isDelete)
                                Data Berhasil Dihapus
                            @elseif($isLogin)
                                Autentikasi Berhasil
                            @else
                                Data Berhasil Disimpan
                            @endif
                        </p>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed break-words">{{ $msg }}</p>
                    </div>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <!-- Progress bar timer -->
                <div class="h-1 bg-slate-100 w-full">
                    <div class="h-full {{ $isDelete ? 'bg-rose-500' : 'bg-emerald-500' }} transition-all duration-100 ease-linear" :style="`width: ${progress}%`"></div>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true, progress: 100, paused: false }"
                 x-init="
                    let timer = setInterval(() => { if (paused) return; progress -= 1.25; if (progress <= 0) { show = false; clearInterval(timer); } }, 100);
                 "
                 @mouseenter="paused = true"
                 @mouseleave="paused = false"
                 x-show="show"
                 x-transition:enter="transform ease-out duration-300 transition"
                 x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
                 x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 role="alert"
                 class="pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border border-rose-200 overflow-hidden">
                <div class="p-4 flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-sm shadow-xs">
                        <i class="fa-solid fa-circle-xmark"></i>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <p class="text-xs font-bold text-rose-900">Terjadi Kesalahan</p>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed break-words">{{ session('error') }}</p>
                    </div>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="h-1 bg-slate-100 w-full">
                    <div class="h-full bg-rose-500 transition-all duration-100 ease-linear" :style="`width: ${progress}%`"></div>
                </div>
            </div>
        @endif

        @if(session('info'))
            <div x-data="{ show: true, progress: 100, paused: false }"
                 x-init="
                    let timer = setInterval(() => { if (paused) return; progress -= 2; if (progress <= 0) { show = false; clearInterval(timer); } }, 100);
                 "
                 @mouseenter="paused = true"
                 @mouseleave="paused = false"
                 x-show="show"
                 x-transition:enter="transform ease-out duration-300 transition"
                 x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
                 x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 role="status"
                 class="pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border border-blue-200 overflow-hidden">
                <div class="p-4 flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0 text-sm shadow-xs">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <p class="text-xs font-bold text-blue-900">Informasi</p>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed break-words">{{ session('info') }}</p>
                    </div>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="h-1 bg-slate-100 w-full">
                    <div class="h-full bg-blue-500 transition-all duration-100 ease-linear" :style="`width: ${progress}%`"></div>
                </div>
            </div>
        @endif

        @if(session('warning'))
            <div x-data="{ show: true, progress: 100, paused: false }"
                 x-init="
                    let timer = setInterval(() => { if (paused) return; progress -= 1.25; if (progress <= 0) { show = false; clearInterval(timer); } }, 100);
                 "
                 @mouseenter="paused = true"
                 @mouseleave="paused = false"
                 x-show="show"
                 x-transition:enter="transform ease-out duration-300 transition"
                 x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
                 x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 role="alert"
                 class="pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border border-amber-200 overflow-hidden">
                <div class="p-4 flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0 text-sm shadow-xs">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <p class="text-xs font-bold text-amber-900">Peringatan</p>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed break-words">{{ session('warning') }}</p>
                    </div>
                    <button @click="show = false" class="text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer" aria-label="Tutup notifikasi">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="h-1 bg-slate-100 w-full">
                    <div class="h-full bg-amber-500 transition-all duration-100 ease-linear" :style="`width: ${progress}%`"></div>
                </div>
            </div>
        @endif
    </div>

    @if($errors->any())
        <!-- Flash Notifications (Validation Errors Container — Auto-dismiss & Pause on Hover) -->
        <div x-data="{ show: true, progress: 100, paused: false }"
             x-init="
                let timer = setInterval(() => { if (paused) return; progress -= 1.1; if (progress <= 0) { show = false; clearInterval(timer); } }, 100);
             "
             @mouseenter="paused = true"
             @mouseleave="paused = false"
             x-show="show"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             role="alert"
             class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full no-print">
            <div class="bg-rose-50 border border-rose-200 rounded-2xl shadow-xs overflow-hidden">
                <div class="p-4 flex items-start justify-between gap-3">
                    <div class="flex items-start">
                        <div class="w-8 h-8 rounded-xl bg-rose-500/15 border border-rose-500/20 text-rose-700 flex items-center justify-center mr-3 shrink-0 mt-0.5">
                            <i class="fa-solid fa-circle-exclamation text-sm"></i>
                        </div>
                        <div>
                            <p class="text-xs sm:text-sm font-bold text-rose-900">Mohon perbaiki kesalahan berikut:</p>
                            <ul class="list-disc list-inside text-xs text-rose-700 mt-1 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" @click="show = false" class="text-rose-400 hover:text-rose-700 transition p-1 rounded-lg shrink-0 cursor-pointer" aria-label="Tutup peringatan">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
                <div class="h-1 bg-rose-100 w-full">
                    <div class="h-full bg-rose-500 transition-all duration-100 ease-linear" :style="`width: ${progress}%`"></div>
                </div>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 lg:px-8 py-4 sm:py-6 pb-24 md:pb-8">
        @yield('content')
    </main>

    <!-- Footer Elegan & Profesional -->
    <footer class="bg-white border-t border-slate-200/80 py-4 text-center text-xs text-slate-500 no-print mt-auto mb-16 md:mb-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-slate-500">
            <div class="flex items-center gap-2">
                <div class="w-5 h-5 rounded-md bg-emerald-600 text-white flex items-center justify-center text-[10px] font-black">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <span class="font-medium">&copy; {{ date('Y') }} SD Negeri 2 Karangsari &bull; E-Raport Kurikulum Merdeka</span>
            </div>
            <div class="flex items-center gap-2 text-[11px] text-slate-400">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-semibold border border-slate-200/60">Versi 2.0</span>
                <span>Banyuwangi, Jawa Timur</span>
            </div>
        </div>
    </footer>

    <!-- Mobile Bottom Navigation Bar (Khusus Tampilan HP / Smartphone) -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-slate-900/95 backdrop-blur-lg border-t border-slate-800 text-slate-300 no-print pb-safe shadow-[0_-4px_25px_rgba(0,0,0,0.35)]">
        <div class="grid grid-cols-5 h-16 max-w-md mx-auto items-center">
            <!-- 1. Beranda / Dashboard -->
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center py-1 transition duration-150 {{ request()->routeIs('dashboard') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-house text-base {{ request()->routeIs('dashboard') ? 'scale-110' : '' }}"></i>
                <span class="text-[9.5px] mt-1 tracking-tight">Beranda</span>
            </a>

            <!-- 2. Input Nilai Langsung -->
            <a href="{{ route('input-nilai') }}" class="flex flex-col items-center justify-center py-1 transition duration-150 {{ $isNavInputNilai ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-pen-to-square text-base {{ $isNavInputNilai ? 'scale-110 text-emerald-400' : '' }}"></i>
                <span class="text-[9.5px] mt-1 tracking-tight">Input Nilai</span>
            </a>

            <!-- 3. Tombol Tengah Menonjol: Absensi Harian Guru -->
            <a href="{{ route('absensi-harian.index') }}" class="flex flex-col items-center justify-center -mt-4 group">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-500 via-amber-400 to-orange-500 text-slate-950 flex items-center justify-center shadow-lg shadow-amber-500/35 ring-4 ring-slate-900 group-active:scale-95 transition-transform duration-150 font-black">
                    <i class="fa-solid fa-calendar-check text-lg text-slate-950"></i>
                </div>
                <span class="text-[9.5px] font-extrabold mt-1 {{ $isNavAbsensi ? 'text-amber-400' : 'text-slate-300' }}">Absensi</span>
            </a>

            <!-- 4. Data Sekolah (Gabungan Kelas & Siswa) -->
            <a href="{{ route('kelas.index') }}" class="flex flex-col items-center justify-center py-1 transition duration-150 {{ $isNavDataSekolah ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-school text-base {{ $isNavDataSekolah ? 'scale-110 text-emerald-400' : '' }}"></i>
                <span class="text-[9.5px] mt-1 tracking-tight">Data Sekolah</span>
            </a>

            <!-- 5. Menu Lainnya (Buka Drawer Navigasi Lengkap: Siswa, Riwayat Cetak, Profil & Admin) -->
            <button type="button" x-data @click="$dispatch('toggle-mobile-menu')" class="flex flex-col items-center justify-center py-1 transition duration-150 focus:outline-none {{ request()->routeIs('raport.riwayat') || request()->routeIs('sekolah.*') || request()->routeIs('tahun-ajaran.*') || request()->routeIs('mapel.*') || request()->routeIs('users.*') || request()->routeIs('profil.*') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-bars text-base {{ request()->routeIs('raport.riwayat') || request()->routeIs('sekolah.*') || request()->routeIs('tahun-ajaran.*') || request()->routeIs('mapel.*') || request()->routeIs('users.*') || request()->routeIs('profil.*') ? 'scale-110 text-emerald-400' : '' }}"></i>
                <span class="text-[9.5px] mt-1 tracking-tight">Menu</span>
            </button>
        </div>
    </nav>

    <!-- Global Modern Confirmation Modal (Pengganti confirm() bawaan browser) -->
    <div id="appConfirmModal"
         class="fixed inset-0 z-[80] hidden items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs no-print"
         role="dialog"
         aria-modal="true"
         aria-labelledby="appConfirmTitle">
        <div id="appConfirmCard" class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200/90 overflow-hidden transition-all duration-200 scale-95 opacity-0">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div id="appConfirmIconWrap" class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-lg shadow-xs">
                        <i id="appConfirmIcon" class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 id="appConfirmTitle" class="text-base font-bold text-slate-900 leading-snug">Konfirmasi Tindakan</h3>
                        <p id="appConfirmMessage" class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed"></p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" id="appConfirmCancelBtn"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition cursor-pointer">
                    Batal
                </button>
                <button type="button" id="appConfirmOkBtn"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i id="appConfirmOkIcon" class="fa-solid fa-check text-[11px]"></i>
                    <span id="appConfirmOkText">Ya, Lanjutkan</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            let pendingForm = null;
            const modal = document.getElementById('appConfirmModal');
            const card = document.getElementById('appConfirmCard');
            const titleEl = document.getElementById('appConfirmTitle');
            const msgEl = document.getElementById('appConfirmMessage');
            const iconWrap = document.getElementById('appConfirmIconWrap');
            const iconEl = document.getElementById('appConfirmIcon');
            const okBtn = document.getElementById('appConfirmOkBtn');
            const okIcon = document.getElementById('appConfirmOkIcon');
            const okText = document.getElementById('appConfirmOkText');
            const cancelBtn = document.getElementById('appConfirmCancelBtn');

            const tonePresets = {
                danger: {
                    iconBg: 'bg-rose-100 text-rose-600',
                    btn: 'bg-rose-600 hover:bg-rose-700 text-white',
                    icon: 'fa-triangle-exclamation',
                },
                warning: {
                    iconBg: 'bg-amber-100 text-amber-700',
                    btn: 'bg-amber-600 hover:bg-amber-700 text-white',
                    icon: 'fa-triangle-exclamation',
                },
                primary: {
                    iconBg: 'bg-emerald-100 text-emerald-700',
                    btn: 'bg-emerald-600 hover:bg-emerald-700 text-white',
                    icon: 'fa-circle-check',
                },
            };

            function closeConfirmModal() {
                if (!modal || !card) {
                    return;
                }
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    pendingForm = null;
                }, 160);
            }

            window.confirmFormSubmit = function (event, options = {}) {
                const form = event?.target;
                if (!form || !modal || !card) {
                    return true;
                }
                if (form.dataset.confirmed === '1') {
                    delete form.dataset.confirmed;
                    return true;
                }

                event.preventDefault();
                pendingForm = form;

                const tone = tonePresets[options.tone || 'warning'] || tonePresets.warning;
                const iconClass = options.icon || tone.icon;

                titleEl.textContent = options.title || 'Konfirmasi Tindakan';
                msgEl.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                iconWrap.className = `w-12 h-12 rounded-2xl ${tone.iconBg} flex items-center justify-center shrink-0 text-lg shadow-xs`;
                iconEl.className = `fa-solid ${iconClass}`;
                okBtn.className = `px-4 py-2.5 rounded-xl text-xs font-bold ${tone.btn} shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer`;
                okIcon.className = `fa-solid ${iconClass} text-[11px]`;
                okText.textContent = options.confirmText || 'Ya, Lanjutkan';

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                requestAnimationFrame(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    okBtn.focus();
                });

                return false;
            };

            if (okBtn) {
                okBtn.addEventListener('click', () => {
                    const formToSubmit = pendingForm;
                    closeConfirmModal();
                    if (formToSubmit) {
                        formToSubmit.dataset.confirmed = '1';
                        formToSubmit.submit();
                    }
                });
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', closeConfirmModal);
            }

            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        closeConfirmModal();
                    }
                });
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeConfirmModal();
                }
            });
        })();

        window.showAppToast = function (message, type = 'warning', durationMs = 6000) {
            const container = document.getElementById('appToastContainer');
            if (!container) {
                return;
            }

            const presets = {
                success: { title: 'Berhasil', border: 'border-emerald-200', iconBg: 'bg-emerald-100 text-emerald-700', icon: 'fa-circle-check', titleCls: 'text-slate-900', bar: 'bg-emerald-500' },
                error: { title: 'Terjadi Kesalahan', border: 'border-rose-200', iconBg: 'bg-rose-100 text-rose-600', icon: 'fa-circle-xmark', titleCls: 'text-rose-900', bar: 'bg-rose-500' },
                info: { title: 'Informasi', border: 'border-blue-200', iconBg: 'bg-blue-100 text-blue-600', icon: 'fa-circle-info', titleCls: 'text-blue-900', bar: 'bg-blue-500' },
                warning: { title: 'Peringatan', border: 'border-amber-200', iconBg: 'bg-amber-100 text-amber-600', icon: 'fa-triangle-exclamation', titleCls: 'text-amber-900', bar: 'bg-amber-500' },
            };
            const cfg = presets[type] || presets.warning;

            const card = document.createElement('div');
            card.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
            card.className = `pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border ${cfg.border} overflow-hidden transition-all duration-200 opacity-0 translate-y-2`;

            const body = document.createElement('div');
            body.className = 'p-4 flex items-start gap-3';

            const iconWrap = document.createElement('div');
            iconWrap.className = `w-9 h-9 rounded-xl ${cfg.iconBg} flex items-center justify-center shrink-0 text-sm shadow-xs`;
            iconWrap.innerHTML = `<i class="fa-solid ${cfg.icon}"></i>`;

            const textWrap = document.createElement('div');
            textWrap.className = 'flex-1 min-w-0 pt-0.5';
            const titleEl = document.createElement('p');
            titleEl.className = `text-xs font-bold ${cfg.titleCls}`;
            titleEl.textContent = cfg.title;
            const msgEl = document.createElement('p');
            msgEl.className = 'text-xs text-slate-600 mt-0.5 leading-relaxed break-words';
            msgEl.textContent = String(message || '');
            textWrap.appendChild(titleEl);
            textWrap.appendChild(msgEl);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer';
            closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
            closeBtn.innerHTML = '<i class="fa-solid fa-xmark text-xs"></i>';

            const barTrack = document.createElement('div');
            barTrack.className = 'h-1 bg-slate-100 w-full';
            const barFill = document.createElement('div');
            barFill.className = `h-full ${cfg.bar} transition-all duration-100 ease-linear`;
            barFill.style.width = '100%';
            barTrack.appendChild(barFill);

            body.appendChild(iconWrap);
            body.appendChild(textWrap);
            body.appendChild(closeBtn);
            card.appendChild(body);
            card.appendChild(barTrack);
            container.appendChild(card);

            requestAnimationFrame(() => {
                card.classList.remove('opacity-0', 'translate-y-2');
            });

            let progress = 100;
            let paused = false;
            const step = 100 / Math.max(10, Math.round(durationMs / 100));
            const dismiss = () => {
                clearInterval(timer);
                card.classList.add('opacity-0', 'scale-95');
                setTimeout(() => card.remove(), 220);
            };

            const timer = setInterval(() => {
                if (paused) {
                    return;
                }
                progress -= step;
                barFill.style.width = Math.max(0, progress) + '%';
                if (progress <= 0) {
                    dismiss();
                }
            }, 100);

            card.addEventListener('mouseenter', () => { paused = true; });
            card.addEventListener('mouseleave', () => { paused = false; });
            closeBtn.addEventListener('click', dismiss);
        };
    </script>
    @stack('scripts')
</body>
</html>
