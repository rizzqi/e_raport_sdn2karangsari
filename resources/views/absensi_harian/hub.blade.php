@extends('layouts.app')

@section('title', 'Pusat Absensi Harian')

@section('content')
@php
    $yesterday = \Carbon\Carbon::parse($tanggal)->subDay()->format('Y-m-d');
    $tomorrow = \Carbon\Carbon::parse($tanggal)->addDay()->format('Y-m-d');
    $today = now()->format('Y-m-d');
@endphp
<div class="space-y-4" x-data="{ showPanduan: false }">

    <!-- 1. Header Ringkas + Filter Tanggal + Toggle Petunjuk (Dilipat Default) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs shrink-0">
                    <i class="fa-solid fa-calendar-check text-base"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                            Pusat Absensi Harian
                        </h1>
                        @if($user->isAdmin())
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $kelasList->count() }} Rombel
                            </span>
                        @elseif($user->isKepsek())
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                Mode Pantau ({{ $kelasList->count() }} Rombel)
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                {{ $kelasList->count() }} Rombel Diampu
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">
                        <strong class="text-slate-800">{{ $tanggalObj->translatedFormat('l, d F Y') }}</strong>
                        <span class="text-slate-300 mx-1">&middot;</span>
                        Presensi Wali Kelas, Pendidikan Agama, &amp; PJOK
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap shrink-0">
                <!-- Filter Tanggal Harian -->
                <form method="GET" action="{{ route('absensi-harian.index') }}" class="flex items-center gap-2 flex-wrap">
                    <label for="tanggal" class="sr-only">Tanggal Presensi</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}"
                           onchange="this.form.submit()"
                           class="px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">

                    <div class="inline-flex rounded-xl overflow-hidden border border-slate-200 bg-white">
                        <a href="{{ route('absensi-harian.index', ['tanggal' => $yesterday]) }}" title="Kemarin"
                           class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-700 text-xs border-r border-slate-200 transition">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                        <a href="{{ route('absensi-harian.index', ['tanggal' => $today]) }}" title="Hari Ini"
                           class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-800 text-xs font-bold border-r border-slate-200 transition">
                            Hari Ini
                        </a>
                        <a href="{{ route('absensi-harian.index', ['tanggal' => $tomorrow]) }}" title="Besok"
                           class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-700 text-xs transition">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>
                </form>

                <!-- Toggle Petunjuk (Dilipat Default agar Pekerjaan Langsung Muncul di Atas) -->
                <button type="button"
                        @click="showPanduan = !showPanduan"
                        :aria-expanded="showPanduan.toString()"
                        data-hub-panduan-toggle
                        class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-circle-info text-slate-500"></i>
                    <span>Petunjuk</span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-500 transition-transform" :class="{ 'rotate-180': showPanduan }"></i>
                </button>
            </div>
        </div>

        <!-- Kotak Petunjuk Terlipat (Hanya Muncul Saat Dibuka) -->
        <div x-show="showPanduan"
             x-cloak
             x-transition.opacity.duration.150ms
             data-hub-panduan-panel
             class="px-4 sm:px-5 py-3.5 bg-slate-50 border-t border-slate-200 text-xs text-slate-700 space-y-2.5"
             style="display: none;">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                    <strong class="text-slate-900 flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-chalkboard-user text-emerald-600"></i> 1. Wali Kelas
                    </strong>
                    <p class="text-slate-600 leading-relaxed">Presensi rombel harian yang dapat disinkronkan langsung ke rekap SIA rapor semester.</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                    <strong class="text-slate-900 flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-book-quran text-emerald-600"></i> 2. Pendidikan Agama
                    </strong>
                    <p class="text-slate-600 leading-relaxed">Presensi per sesi jam pelajaran Agama lengkap dengan catatan pembiasaan/ibadah.</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200/80">
                    <strong class="text-slate-900 flex items-center gap-1.5 mb-1">
                        <i class="fa-solid fa-person-running text-emerald-600"></i> 3. PJOK
                    </strong>
                    <p class="text-slate-600 leading-relaxed">Presensi praktik lapangan PJOK beserta catatan kondisi fisik siswa.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 pt-1">
                @if($user->isKepsek())
                    <span><i class="fa-solid fa-eye text-indigo-600 mr-1"></i> Klik tombol <strong>Wali / Agama / PJOK</strong> pada tiap kelas untuk memantau &amp; mencetak presensi (Mode Pantau).</span>
                @else
                    <span><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i> Tombol aktif = berwenang mengisi</span>
                    <span><i class="fa-solid fa-lock text-slate-500 mr-1"></i> Terkunci = pengampu lain</span>
                @endif
            </div>
        </div>
    </div>

    <!-- 2. Kartu Ringkasan KPI -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3" data-hub-kpi>
        <div class="bg-white rounded-2xl p-4 shadow-2xs border {{ ($stats['belum_diisi'] ?? 0) > 0 ? 'border-amber-200' : 'border-slate-200/90' }} flex items-center justify-between col-span-2 sm:col-span-1">
            <div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Belum Diisi</span>
                <span class="text-2xl font-black tabular-nums mt-0.5 block {{ ($stats['belum_diisi'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-900' }}">
                    {{ $stats['belum_diisi'] ?? 0 }}
                </span>
                <span class="text-xs text-slate-600 block mt-0.5">
                    dari {{ $stats['total_siswa'] ?? 0 }} siswa
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl {{ ($stats['belum_diisi'] ?? 0) > 0 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200' }} flex items-center justify-center text-base border shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 shadow-2xs border border-slate-200/90 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Hadir (H)</span>
                <span class="text-2xl font-black text-emerald-700 tabular-nums mt-0.5 block">{{ $stats['hadir'] }}</span>
                <span class="text-xs text-slate-600 block mt-0.5">Siswa hadir</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-base border border-emerald-200 shrink-0">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 shadow-2xs border border-slate-200/90 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Sakit (S)</span>
                <span class="text-2xl font-black text-amber-700 tabular-nums mt-0.5 block">{{ $stats['sakit'] }}</span>
                <span class="text-xs text-slate-600 block mt-0.5">Izin sakit</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-base border border-amber-200 shrink-0">
                <i class="fa-solid fa-notes-medical"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 shadow-2xs border border-slate-200/90 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Izin (I)</span>
                <span class="text-2xl font-black text-blue-700 tabular-nums mt-0.5 block">{{ $stats['izin'] }}</span>
                <span class="text-xs text-slate-600 block mt-0.5">Izin resmi</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center text-base border border-blue-200 shrink-0">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 shadow-2xs border border-slate-200/90 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Alpa (A)</span>
                <span class="text-2xl font-black text-rose-700 tabular-nums mt-0.5 block">{{ $stats['alpa'] }}</span>
                <span class="text-xs text-slate-600 block mt-0.5">Tanpa keterangan</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center text-base border border-rose-200 shrink-0">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
        </div>
    </div>

    <!-- 3. Kartu Rombel (Langsung di Posisi Utama dengan Ringkasan Progres "0/30 terisi") -->
    @if($kelasList->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-2.5">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-folder-open"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm">Tidak Ada Rombel Yang Anda Ampu</h3>
            <p class="text-xs text-slate-600 max-w-md mx-auto">
                Akun Anda saat ini belum tercatat sebagai Wali Kelas maupun Guru Pengampu pada rombel mana pun. Silakan hubungi Administrator Sekolah jika memerlukan penugasan kelas.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" data-hub-rombel-grid>
            @foreach($kelasList as $k)
                @php
                    $totalSiswaK = (int) ($k->kelas_siswa_count ?? $k->kelasSiswa->count());
                    $statusK = $statusKelasHariIni[$k->id] ?? [
                        'total_siswa' => $totalSiswaK,
                        'wali_terisi' => false,
                        'wali_terisi_count' => 0,
                        'wali_hadir' => 0,
                        'wali_absen' => 0,
                        'agama_terisi' => false,
                        'agama_terisi_count' => 0,
                        'pjok_terisi' => false,
                        'pjok_terisi_count' => 0,
                    ];
                    $waliCount = (int) ($statusK['wali_terisi_count'] ?? 0);
                    $agamaCount = (int) ($statusK['agama_terisi_count'] ?? 0);
                    $pjokCount = (int) ($statusK['pjok_terisi_count'] ?? 0);
                    $persenWali = $totalSiswaK > 0 ? min(100, (int) round(($waliCount / $totalSiswaK) * 100)) : 0;

                    $canWali = $user->canInputAbsensi($k, 'wali');
                    $canAgama = $user->canInputAbsensi($k, 'agama');
                    $canPjok = $user->canInputAbsensi($k, 'pjok');
                    $hasAnyAccess = $canWali || $canAgama || $canPjok;
                    $isWaliUser = auth()->user()->isWali() && (int) auth()->user()->id === (int) $k->wali_id;
                    $namaKelasLabel = str_starts_with(strtolower($k->nama), 'kelas') ? $k->nama : 'Kelas ' . $k->nama;
                @endphp
                <div class="kartu-kelas bg-white rounded-2xl border shadow-2xs hover:shadow-md transition flex flex-col justify-between overflow-hidden {{ $isWaliUser ? 'border-emerald-300 ring-1 ring-emerald-300/60' : 'border-slate-200/90' }}">
                    <div>
                        <!-- Header Kartu Kelas + Ringkasan Progres 0/30 terisi -->
                        <div class="p-4 border-b border-slate-100 bg-slate-50/60 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-slate-900 text-white font-black flex items-center justify-center text-sm shrink-0">
                                        {{ $k->tingkat ?? substr($k->nama, 0, 2) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="font-black text-slate-900 text-sm flex items-center gap-1.5 flex-wrap">
                                            <span>{{ $namaKelasLabel }}</span>
                                            @if($isWaliUser)
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    Kelas Anda
                                                </span>
                                            @elseif($canAgama && $canPjok && ! $user->isAdmin())
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    Agama &amp; PJOK
                                                </span>
                                            @elseif($canAgama && ! $user->isAdmin())
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                                    Agama
                                                </span>
                                            @elseif($canPjok && ! $user->isAdmin())
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-100 text-sky-800">
                                                    PJOK
                                                </span>
                                            @endif
                                        </h3>
                                        <p class="text-xs text-slate-600 font-medium truncate mt-0.5">
                                            {{ $k->nama_wali }}
                                        </p>
                                    </div>
                                </div>

                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold tabular-nums shrink-0 {{ $persenWali >= 100 ? 'bg-emerald-100 text-emerald-800' : ($waliCount > 0 ? 'bg-amber-100 text-amber-900' : 'bg-slate-200/80 text-slate-700') }}"
                                      data-rombel-progress>
                                    {{ $waliCount }}/{{ $totalSiswaK }} terisi
                                </span>
                            </div>

                            <!-- Progress Bar Ringkas Rombel -->
                            <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-1.5 rounded-full transition-all duration-300 {{ $persenWali >= 100 ? 'bg-emerald-600' : ($waliCount > 0 ? 'bg-amber-500' : 'bg-slate-200') }}"
                                     style="width: {{ $persenWali }}%"></div>
                            </div>
                        </div>

                        <!-- Status Presensi Per Peran -->
                        <div class="p-4 space-y-2">
                            <div class="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="font-semibold text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-chalkboard-user text-slate-500 w-3.5 text-center"></i>
                                    <span>Wali Kelas</span>
                                </span>
                                @if($statusK['wali_terisi'])
                                    <span class="font-mono font-bold text-emerald-700 tabular-nums">
                                        {{ $waliCount }}/{{ $totalSiswaK }} ({{ $statusK['wali_hadir'] }}H{{ $statusK['wali_absen'] > 0 ? ', ' . $statusK['wali_absen'] . ' SIA' : '' }})
                                    </span>
                                @else
                                    <span class="font-mono font-semibold text-slate-600 tabular-nums">0/{{ $totalSiswaK }} terisi</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="font-semibold text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-book-quran text-slate-500 w-3.5 text-center"></i>
                                    <span>Pendidikan Agama</span>
                                </span>
                                @if($statusK['agama_terisi'])
                                    <span class="font-mono font-bold text-emerald-700 tabular-nums">{{ $agamaCount }}/{{ $totalSiswaK }} terisi</span>
                                @else
                                    <span class="font-mono font-semibold text-slate-600 tabular-nums">0/{{ $totalSiswaK }} terisi</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between text-xs py-1.5 px-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="font-semibold text-slate-700 flex items-center gap-2">
                                    <i class="fa-solid fa-person-running text-slate-500 w-3.5 text-center"></i>
                                    <span>PJOK</span>
                                </span>
                                @if($statusK['pjok_terisi'])
                                    <span class="font-mono font-bold text-emerald-700 tabular-nums">{{ $pjokCount }}/{{ $totalSiswaK }} terisi</span>
                                @else
                                    <span class="font-mono font-semibold text-slate-600 tabular-nums">0/{{ $totalSiswaK }} terisi</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi Rombel -->
                    <div class="px-4 pb-4 space-y-2.5">
                        <div class="grid grid-cols-3 gap-1.5 pt-2.5 border-t border-slate-100">
                            {{-- Tombol Wali --}}
                            @if($canWali)
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'wali']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition shadow-xs text-center"
                                   title="Input Presensi Wali {{ $namaKelasLabel }}">
                                    <i class="fa-solid fa-chalkboard-user text-xs mb-0.5"></i>
                                    <span>Wali</span>
                                </a>
                            @elseif($user->isKepsek())
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'wali']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 font-bold text-xs transition text-center"
                                   title="Pantau Presensi Wali {{ $namaKelasLabel }} (Read-Only)">
                                    <i class="fa-solid fa-eye text-xs mb-0.5 text-indigo-600"></i>
                                    <span>Wali</span>
                                </a>
                            @else
                                <button type="button" disabled
                                        class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-slate-100 text-slate-500 font-semibold text-xs border border-slate-200 cursor-not-allowed text-center opacity-70"
                                        title="Terkunci: Khusus Wali {{ $namaKelasLabel }} atau Admin">
                                    <i class="fa-solid fa-lock text-[10px] mb-0.5"></i>
                                    <span>Wali</span>
                                </button>
                            @endif

                            {{-- Tombol Agama --}}
                            @if($canAgama)
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'agama']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-white hover:bg-emerald-50 text-slate-800 hover:text-emerald-800 border border-slate-200 hover:border-emerald-300 font-bold text-xs transition text-center"
                                   title="Input Presensi Agama {{ $namaKelasLabel }}">
                                    <i class="fa-solid fa-book-quran text-xs mb-0.5 text-emerald-600"></i>
                                    <span>Agama</span>
                                </a>
                            @elseif($user->isKepsek())
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'agama']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 font-bold text-xs transition text-center"
                                   title="Pantau Presensi Agama {{ $namaKelasLabel }} (Read-Only)">
                                    <i class="fa-solid fa-eye text-xs mb-0.5 text-indigo-600"></i>
                                    <span>Agama</span>
                                </a>
                            @else
                                <button type="button" disabled
                                        class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-slate-100 text-slate-500 font-semibold text-xs border border-slate-200 cursor-not-allowed text-center opacity-70"
                                        title="Terkunci: Khusus Guru Agama {{ $namaKelasLabel }}">
                                    <i class="fa-solid fa-lock text-[10px] mb-0.5"></i>
                                    <span>Agama</span>
                                </button>
                            @endif

                            {{-- Tombol PJOK --}}
                            @if($canPjok)
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'pjok']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-white hover:bg-emerald-50 text-slate-800 hover:text-emerald-800 border border-slate-200 hover:border-emerald-300 font-bold text-xs transition text-center"
                                   title="Input Presensi PJOK {{ $namaKelasLabel }}">
                                    <i class="fa-solid fa-person-running text-xs mb-0.5 text-emerald-600"></i>
                                    <span>PJOK</span>
                                </a>
                            @elseif($user->isKepsek())
                                <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $k->id, 'tanggal' => $tanggal, 'tipe' => 'pjok']) }}"
                                   class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 font-bold text-xs transition text-center"
                                   title="Pantau Presensi PJOK {{ $namaKelasLabel }} (Read-Only)">
                                    <i class="fa-solid fa-eye text-xs mb-0.5 text-indigo-600"></i>
                                    <span>PJOK</span>
                                </a>
                            @else
                                <button type="button" disabled
                                        class="flex flex-col items-center justify-center py-2 px-1 rounded-xl bg-slate-100 text-slate-500 font-semibold text-xs border border-slate-200 cursor-not-allowed text-center opacity-70"
                                        title="Terkunci: Khusus Guru PJOK {{ $namaKelasLabel }}">
                                    <i class="fa-solid fa-lock text-[10px] mb-0.5"></i>
                                    <span>PJOK</span>
                                </button>
                            @endif
                        </div>

                        @if($hasAnyAccess || $user->isAdmin() || $user->isKepsek())
                            @php
                                $defaultCetakTipe = $canWali ? 'wali' : ($canAgama ? 'agama' : 'pjok');
                            @endphp
                            <div class="flex items-center justify-between text-xs text-slate-600 pt-1">
                                <a href="{{ route('kelas.absensi-harian.cetak', ['kelas' => $k->id, 'tanggal' => $tanggal, 'mode' => 'harian', 'tipe' => $defaultCetakTipe]) }}"
                                   target="_blank" class="hover:text-slate-950 inline-flex items-center gap-1.5 font-semibold transition">
                                    <i class="fa-solid fa-print text-slate-500"></i> Cetak Harian
                                </a>
                                <a href="{{ route('kelas.absensi-harian.cetak', ['kelas' => $k->id, 'tanggal' => $tanggal, 'mode' => 'bulanan', 'tipe' => $defaultCetakTipe]) }}"
                                   target="_blank" class="hover:text-slate-950 inline-flex items-center gap-1.5 font-semibold transition">
                                    <i class="fa-solid fa-calendar-days text-slate-500"></i> Rekap Bulan (F4)
                                </a>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-600 font-semibold">Absen Ujian:</span>
                                    <a href="{{ route('kelas.daftar-hadir', ['kelas' => $k->id, 'periode' => 'sts']) }}" target="_blank"
                                       class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 font-bold transition">STS</a>
                                    <a href="{{ route('kelas.daftar-hadir', ['kelas' => $k->id, 'periode' => 'sas']) }}" target="_blank"
                                       class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 font-bold transition">SAS</a>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-600 font-semibold">Kartu:</span>
                                    <a href="{{ route('kelas.kartu-peserta', ['kelas' => $k->id, 'periode' => 'sts']) }}" target="_blank"
                                       class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 font-bold transition">STS</a>
                                    <a href="{{ route('kelas.kartu-peserta', ['kelas' => $k->id, 'periode' => 'sas']) }}" target="_blank"
                                       class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 font-bold transition">SAS</a>
                                </div>
                            </div>
                        @else
                            <div class="text-xs text-slate-500 italic pt-1">
                                <i class="fa-solid fa-ban text-slate-400 mr-1"></i> Tidak memiliki akses rombel ini
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
