@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $dashboardTableRowsMeta = collect($rekapKelasOverview)->map(function (array $item): array {
        $k = $item['kelas'];
        $pFmt = (int) ($item['persen_formatif'] ?? 0);
        $pSts = (int) ($item['persen_sts'] ?? 0);
        $pSas = (int) ($item['persen_sas'] ?? 0);
        $status = ($pFmt >= 100 && $pSts >= 100 && $pSas >= 100)
            ? 'lengkap'
            : (($pFmt <= 0 && $pSts <= 0 && $pSas <= 0) ? 'belum' : 'sebagian');

        return [
            'text' => mb_strtolower(trim($k->nama . ' ' . $k->nama_wali . ' ' . ($k->fase ?? ''))),
            'status' => $status,
        ];
    })->values()->all();

    $countStatusBelum = count(array_filter($dashboardTableRowsMeta, static fn (array $r): bool => $r['status'] === 'belum'));
    $countStatusSebagian = count(array_filter($dashboardTableRowsMeta, static fn (array $r): bool => $r['status'] === 'sebagian'));
    $countStatusLengkap = count(array_filter($dashboardTableRowsMeta, static fn (array $r): bool => $r['status'] === 'lengkap'));
@endphp
<div class="space-y-5"
     x-data="{
         searchKelas: '',
         filterStatus: 'semua',
         showReminder: true,
         rows: @js($dashboardTableRowsMeta),
         matchesRow(idx) {
             const row = this.rows[idx];
             if (!row) return true;
             if (this.filterStatus !== 'semua' && row.status !== this.filterStatus) {
                 return false;
             }
             const q = this.searchKelas.trim().toLowerCase();
             if (!q) return true;
             return row.text.includes(q);
         },
         visibleRowCount() {
             const q = this.searchKelas.trim().toLowerCase();
             return this.rows.filter(row => {
                 if (this.filterStatus !== 'semua' && row.status !== this.filterStatus) return false;
                 if (!q) return true;
                 return row.text.includes(q);
             }).length;
         },
         focusBelumInput() {
             this.filterStatus = 'belum';
             this.searchKelas = '';
             this.$nextTick(() => {
                 document.getElementById('tabelStatusPenilaian')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
             });
         }
     }">

    <!-- 1. Banner Utama (Ringkas, Tanpa Redundansi Info Semester) -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl py-5 px-6 sm:px-8 text-white shadow-lg shadow-slate-950/15 border border-white/10 relative overflow-hidden flex flex-col md:flex-row md:items-center md:justify-between gap-5">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex-1">
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-200 border border-emerald-500/30">
                    <i class="fa-solid fa-circle-dot text-[8px] text-emerald-400"></i>
                    <span>
                        @if($tahunAktif)
                            TA {{ $tahunAktif->tahun }} &middot; Semester {{ ucfirst($tahunAktif->semester) }}
                        @else
                            Tahun Ajaran Belum Diatur
                        @endif
                    </span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-slate-200 border border-white/15">
                    <i class="fa-solid fa-school text-[10px] text-slate-300"></i>
                    <span>Kurikulum Merdeka</span>
                </span>
                @if($user->isKepsek())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/30 text-indigo-100 border border-indigo-400/40">
                        <i class="fa-solid fa-user-tie text-[10px] text-indigo-200"></i>
                        <span>Mode Monitoring Kepala Sekolah</span>
                    </span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                Selamat Datang, {{ $user->name }}
            </h1>
            <p class="text-slate-200 text-sm mt-1 max-w-2xl leading-relaxed">
                Sistem Informasi E-Raport SD Negeri 2 Karangsari &mdash; Kelola nilai formatif &amp; sumatif, pantau ketercapaian rombel, dan cetak dokumen resmi raport.
            </p>
        </div>

        <div class="relative z-10 flex flex-wrap items-center gap-2.5 shrink-0">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('kelas.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-emerald-950/30 transition">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Kelola Kelas</span>
                </a>
                <a href="{{ route('siswa.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/15 text-white border border-white/20 font-semibold text-xs sm:text-sm rounded-xl transition">
                    <i class="fa-solid fa-user-graduate text-slate-200"></i>
                    <span>Data Siswa</span>
                </a>
            @elseif(auth()->user()->isKepsek())
                <a href="{{ route('kelas.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-indigo-950/30 transition">
                    <i class="fa-solid fa-school"></i>
                    <span>Semua Kelas</span>
                </a>
                <a href="{{ route('siswa.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/15 text-white border border-white/20 font-semibold text-xs sm:text-sm rounded-xl transition">
                    <i class="fa-solid fa-user-graduate text-slate-200"></i>
                    <span>Data Siswa</span>
                </a>
            @else
                <a href="{{ route('kelas.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md shadow-emerald-950/30 transition">
                    <i class="fa-solid fa-chalkboard-user"></i>
                    <span>Kelas Saya</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 2. Kartu Statistik Utama (Dengan Konteks Jelas & Palet Konsisten) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Kartu 1: Total Siswa Aktif -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Total Siswa Aktif</p>
                <p class="text-3xl font-black text-slate-900 tracking-tight mt-1 tabular-nums">{{ $totalSiswa }}</p>
                <p class="text-xs text-slate-600 mt-1">
                    @if($totalKelas > 0)
                        Rata-rata ~{{ $rataSiswaPerKelas }} siswa per kelas
                    @else
                        Terdaftar di rombel aktif
                    @endif
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <!-- Kartu 2: Rombongan Belajar -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Rombongan Belajar</p>
                <p class="text-3xl font-black text-slate-900 tracking-tight mt-1 tabular-nums">{{ $totalKelas }}</p>
                <p class="text-xs text-slate-600 mt-1">
                    {{ $kelasSudahInput }} dari {{ $totalKelas }} kelas sudah mulai input
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chalkboard"></i>
            </div>
        </div>

        <!-- Kartu 3: Progres Penilaian -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Progres Penilaian</p>
                <p class="text-3xl font-black text-emerald-700 tracking-tight mt-1 tabular-nums">{{ $persenProgresSekolah }}%</p>
                <p class="text-xs text-slate-600 mt-1">
                    {{ $totalSiswaTuntas }} dari {{ $totalSiswa }} siswa lengkap semua mapel
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chart-line"></i>
            </div>
        </div>

        <!-- Kartu 4: Raport Dibuat -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-2xs hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Raport Dibuat</p>
                <p class="text-3xl font-black text-slate-900 tracking-tight mt-1 tabular-nums">{{ $totalRaportDicetak }}</p>
                <p class="text-xs text-slate-600 mt-1" data-stat-raport-context>
                    {{ $totalRaportDicetak }} dari {{ $totalSiswa }} siswa
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-file-lines"></i>
            </div>
        </div>
    </div>

    <!-- Peringatan Jika Belum Ada Tahun Ajaran Aktif -->
    @if(!$tahunAktif)
        <div data-no-tahun-aktif-alert
             role="alert"
             class="bg-rose-50 border border-rose-200 rounded-2xl px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm text-rose-950">
            <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                </span>
                <p class="leading-snug">
                    <strong class="font-bold">Belum ada Tahun Ajaran yang aktif.</strong>
                    <span class="text-rose-900">
                        @if(auth()->user()->isAdmin())
                            Silakan aktifkan atau tambahkan Tahun Ajaran terlebih dahulu agar rombel, absensi, dan penilaian berjalan sesuai periode.
                        @else
                            Hubungi Administrator Sekolah untuk mengaktifkan Tahun Ajaran terlebih dahulu.
                        @endif
                    </span>
                </p>
            </div>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('tahun-ajaran.index') }}"
                   class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition shrink-0 self-end sm:self-auto">
                    Atur Tahun Ajaran
                </a>
            @endif
        </div>
    @endif

    <!-- Notifikasi Ringkas: Kelas yang Belum Input Nilai -->
    @if(count($kelasBelumInput) > 0)
        <div x-show="showReminder"
             x-transition.opacity.duration.150ms
             data-belum-input-alert
             class="bg-amber-50/90 border border-amber-200 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm text-amber-950">
            <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bell text-sm"></i>
                </span>
                <p class="leading-snug">
                    <strong class="font-bold">{{ count($kelasBelumInput) }} kelas belum mulai input nilai:</strong>
                    <span class="text-amber-900">{{ implode(', ', $kelasBelumInput) }}.</span>
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                <button type="button"
                        @click="focusBelumInput()"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-xs transition cursor-pointer">
                    Tampilkan di Tabel
                </button>
                <button type="button"
                        @click="showReminder = false"
                        aria-label="Tutup notifikasi"
                        title="Tutup notifikasi"
                        class="w-7 h-7 rounded-lg text-amber-700 hover:bg-amber-200/60 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        </div>
    @endif

    <!-- 3. Pintasan Fitur Pelengkap (Tanpa Mengulang Tombol Input Nilai & Cetak di Tabel) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('absensi-harian.index') }}" class="group p-4 bg-white hover:bg-slate-50 rounded-2xl border border-slate-200/90 hover:border-emerald-300 shadow-2xs transition flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div class="min-w-0">
                <p class="font-bold text-sm text-slate-900 group-hover:text-emerald-700 truncate">Absensi Harian</p>
                <p class="text-xs text-slate-600 truncate">Presensi siswa hari ini</p>
            </div>
        </a>

        <a href="{{ $kelasList->isNotEmpty() ? route('rekap.kelas', $kelasList->first()) : route('kelas.index') }}" class="group p-4 bg-white hover:bg-slate-50 rounded-2xl border border-slate-200/90 hover:border-emerald-300 shadow-2xs transition flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
            <div class="min-w-0">
                <p class="font-bold text-sm text-slate-900 group-hover:text-emerald-700 truncate">Grafik &amp; Analisis</p>
                <p class="text-xs text-slate-600 truncate">Performa nilai &amp; KKM</p>
            </div>
        </a>

        <a href="{{ route('raport.riwayat') }}" class="group p-4 bg-white hover:bg-slate-50 rounded-2xl border border-slate-200/90 hover:border-emerald-300 shadow-2xs transition flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="min-w-0">
                <p class="font-bold text-sm text-slate-900 group-hover:text-emerald-700 truncate">Riwayat Cetak</p>
                <p class="text-xs text-slate-600 truncate">Arsip PDF &amp; Word rapor</p>
            </div>
        </a>

        @if(auth()->user()->isAdmin())
            <a href="{{ route('mapel.index') }}" class="group p-4 bg-white hover:bg-slate-50 rounded-2xl border border-slate-200/90 hover:border-emerald-300 shadow-2xs transition flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-sm text-slate-900 group-hover:text-emerald-700 truncate">Mapel &amp; KKM</p>
                    <p class="text-xs text-slate-600 truncate">Master mapel &amp; ekskul</p>
                </div>
            </a>
        @else
            <a href="{{ route('siswa.index') }}" class="group p-4 bg-white hover:bg-slate-50 rounded-2xl border border-slate-200/90 hover:border-emerald-300 shadow-2xs transition flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-base shrink-0 transition">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-sm text-slate-900 group-hover:text-emerald-700 truncate">Data Siswa</p>
                    <p class="text-xs text-slate-600 truncate">Buku induk &amp; profil siswa</p>
                </div>
            </a>
        @endif
    </div>

    <!-- 4. Tabel Status Pengisian Nilai & Cetak Raport -->
    <div id="tabelStatusPenilaian" class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs">
        <div class="p-5 border-b border-slate-100 space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-emerald-600"></i>
                        <span>Status Pengisian Nilai &amp; Cetak Raport</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                        Progres pengisian Formatif, STS, dan SAS per rombongan belajar beserta aksi cetak rapor.
                    </p>
                </div>

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('kelas.index') }}" class="inline-flex items-center text-xs font-bold text-slate-700 hover:text-slate-950 bg-white hover:bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200/90 transition self-start sm:self-auto shrink-0">
                        <i class="fa-solid fa-sliders mr-1.5 text-slate-500"></i>
                        <span>Kelola Rombel &amp; KKM</span>
                    </a>
                @endif
            </div>

            <!-- Bar Pencarian & Filter Status Tabel -->
            @if(count($rekapKelasOverview) > 1)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-1">
                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text"
                               x-model="searchKelas"
                               data-dashboard-search
                               placeholder="Cari kelas atau wali kelas..."
                               class="w-full pl-8 pr-8 py-1.5 text-xs sm:text-sm text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                        <button type="button"
                                x-show="searchKelas.length > 0"
                                x-cloak
                                @click="searchKelas = ''"
                                aria-label="Bersihkan pencarian"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer">
                            <i class="fa-solid fa-circle-xmark text-xs"></i>
                        </button>
                    </div>

                    <div class="inline-flex flex-wrap items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200/80 text-xs font-semibold" data-dashboard-status-filter>
                        <button type="button"
                                @click="filterStatus = 'semua'"
                                :class="filterStatus === 'semua' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                            Semua ({{ count($rekapKelasOverview) }})
                        </button>
                        <button type="button"
                                @click="filterStatus = 'belum'"
                                :class="filterStatus === 'belum' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                            Belum ({{ $countStatusBelum }})
                        </button>
                        <button type="button"
                                @click="filterStatus = 'sebagian'"
                                :class="filterStatus === 'sebagian' ? 'bg-white text-slate-900 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                            Sebagian ({{ $countStatusSebagian }})
                        </button>
                        <button type="button"
                                @click="filterStatus = 'lengkap'"
                                :class="filterStatus === 'lengkap' ? 'bg-white text-emerald-800 shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                            Lengkap ({{ $countStatusLengkap }})
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <!-- Tampilan Kartu Khusus HP / Layar Kecil -->
        <div class="block md:hidden divide-y divide-slate-100">
            @forelse($rekapKelasOverview as $rowIdx => $item)
                @php
                    $k = $item['kelas'];
                    $persen = (float) $item['persen_selesai'];
                    $pFmt = (int) ($item['persen_formatif'] ?? 0);
                    $pSts = (int) ($item['persen_sts'] ?? 0);
                    $pSas = (int) ($item['persen_sas'] ?? 0);
                    $isLengkap = ($pFmt >= 100 && $pSts >= 100 && $pSas >= 100);
                    $isKosong = ($pFmt <= 0 && $pSts <= 0 && $pSas <= 0);
                @endphp
                <div class="p-4 space-y-3" x-show="matchesRow({{ $rowIdx }})">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold shrink-0">
                                <i class="fa-solid fa-chalkboard"></i>
                            </div>
                            <div>
                                <a href="{{ route('kelas.show', $k) }}" class="font-black text-sm text-slate-900 hover:text-emerald-700">
                                    {{ $k->nama }}
                                </a>
                                <span class="inline-block text-[11px] font-bold text-slate-600 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded uppercase tracking-wider ml-1">
                                    {{ $k->fase ?? 'Fase A' }}
                                </span>
                                <div class="text-xs text-slate-600 mt-0.5">
                                    Wali: <span class="font-semibold text-slate-800">{{ $k->nama_wali }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="inline-block px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-mono font-bold text-xs border border-slate-200">
                                Rata-rata {{ $item['rata_rata'] }}
                            </span>
                            <div class="text-xs text-slate-600 mt-0.5">{{ $item['total_siswa'] }} Siswa</div>
                        </div>
                    </div>

                    <!-- Progress Bar Bersegmen (FMT | STS | SAS) -->
                    <div class="space-y-2 bg-slate-50 p-3 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-1.5">
                                @if($isLengkap)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i> Lengkap
                                    </span>
                                @elseif($isKosong)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700">
                                        <i class="fa-solid fa-clock text-[10px]"></i> Belum Diisi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                        <i class="fa-solid fa-pen-clip text-[10px]"></i> Sebagian
                                    </span>
                                @endif
                                <span class="text-xs text-slate-600 font-medium">{{ $item['siswa_selesai'] }}/{{ $item['total_siswa'] }} tuntas</span>
                            </div>
                            <span class="font-black text-sm tabular-nums {{ $isLengkap ? 'text-emerald-700' : ($isKosong ? 'text-slate-600' : 'text-amber-700') }}">
                                {{ $persen }}%
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div title="Formatif: {{ $pFmt }}%">
                                <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $pFmt >= 100 ? 'bg-emerald-600' : ($pFmt > 0 ? 'bg-amber-500' : 'bg-slate-200') }}" style="width: {{ $pFmt }}%"></div>
                                </div>
                                <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                    <span class="text-slate-600">Formatif</span>
                                    <span class="{{ $pFmt >= 100 ? 'text-emerald-700' : ($pFmt > 0 ? 'text-amber-700' : 'text-slate-500') }}">{{ $pFmt }}%</span>
                                </div>
                            </div>
                            <div title="STS: {{ $pSts }}%">
                                <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $pSts >= 100 ? 'bg-emerald-600' : ($pSts > 0 ? 'bg-amber-500' : 'bg-slate-200') }}" style="width: {{ $pSts }}%"></div>
                                </div>
                                <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                    <span class="text-slate-600">STS</span>
                                    <span class="{{ $pSts >= 100 ? 'text-emerald-700' : ($pSts > 0 ? 'text-amber-700' : 'text-slate-500') }}">{{ $pSts }}%</span>
                                </div>
                            </div>
                            <div title="SAS: {{ $pSas }}%">
                                <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                    <div class="h-2 rounded-full {{ $pSas >= 100 ? 'bg-emerald-600' : ($pSas > 0 ? 'bg-amber-500' : 'bg-slate-200') }}" style="width: {{ $pSas }}%"></div>
                                </div>
                                <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                    <span class="text-slate-600">SAS</span>
                                    <span class="{{ $pSas >= 100 ? 'text-emerald-700' : ($pSas > 0 ? 'text-amber-700' : 'text-slate-500') }}">{{ $pSas }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi HP -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $k->wali_id))
                            <a href="{{ route('kelas.input-nilai', $k) }}"
                               class="flex-1 min-w-[120px] py-2 px-3 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs flex items-center justify-center gap-1.5 transition">
                                <i class="fa-solid fa-pen-to-square"></i>
                                <span>Input Nilai</span>
                            </a>
                        @elseif(auth()->user()->isKepsek())
                            <a href="{{ route('kelas.input-nilai', $k) }}"
                               class="flex-1 min-w-[120px] py-2 px-3 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs flex items-center justify-center gap-1.5 transition">
                                <i class="fa-solid fa-eye"></i>
                                <span>Pantau Nilai</span>
                            </a>
                        @endif

                        <a href="{{ route('kelas.show', $k) }}"
                           class="py-2 px-3 rounded-xl text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center gap-1 transition">
                            <i class="fa-solid fa-users text-slate-500"></i>
                            <span>Siswa</span>
                        </a>

                        <a href="{{ route('raport.cetak.kelas', ['kelas' => $k, 'periode' => 'sts']) }}"
                           class="py-2 px-3 rounded-xl text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center gap-1 transition"
                           title="Cetak Raport STS Sekelas">
                            <i class="fa-solid fa-print text-slate-500"></i>
                            <span>STS</span>
                        </a>

                        <a href="{{ route('raport.cetak.kelas', ['kelas' => $k, 'periode' => 'sas']) }}"
                           class="py-2 px-3 rounded-xl text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center gap-1 transition"
                           title="Cetak Raport SAS Sekelas">
                            <i class="fa-solid fa-print text-slate-500"></i>
                            <span>SAS</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-600 space-y-3" data-dashboard-empty-rombel>
                    <p class="font-bold text-slate-800">
                        Belum ada rombel terdaftar{{ $tahunAktif ? ' pada periode ' . $tahunAktif->nama_lengkap : '' }}.
                    </p>
                    @if(auth()->user()->isAdmin() && $tahunAktif && $sumberRombelDefault)
                        <p class="text-xs text-slate-600 max-w-md mx-auto leading-relaxed">
                            Data rombel dan nilai dari periode <strong>{{ $sumberRombelDefault->nama_lengkap }}</strong> tetap aman tersimpan sebagai arsip. Salin rombel &amp; siswa aktif agar periode ini siap digunakan.
                        </p>
                        <form action="{{ route('tahun-ajaran.salin-rombel', $tahunAktif->id) }}" method="POST" class="pt-1">
                            @csrf
                            <input type="hidden" name="sumber_tahun_ajaran_id" value="{{ $sumberRombelDefault->id }}">
                            <input type="hidden" name="salin_siswa" value="1">
                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                                <i class="fa-solid fa-copy"></i>
                                <span>Salin {{ $sumberRombelDefault->kelas_count }} Rombel &amp; Siswa dari {{ $sumberRombelDefault->nama_lengkap }}</span>
                            </button>
                        </form>
                    @else
                        <p class="text-xs text-slate-500">Silakan tambahkan atau salin rombel di menu Data Sekolah &rarr; Rombel (Kelas).</p>
                    @endif
                </div>
            @endforelse

            @if(count($rekapKelasOverview) > 0)
                <div x-show="visibleRowCount() === 0" x-cloak class="p-8 text-center text-sm text-slate-600">
                    <p class="font-semibold text-slate-800">Tidak ada kelas yang cocok dengan filter.</p>
                    <button type="button" @click="searchKelas = ''; filterStatus = 'semua'" class="mt-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            @endif
        </div>

        <!-- Tampilan Tabel untuk Tablet & Desktop -->
        <div class="hidden md:block overflow-x-auto lg:overflow-visible">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="py-3 px-4 whitespace-nowrap">Rombel &amp; Siswa</th>
                        <th class="py-3 px-4">Wali Kelas</th>
                        <th class="py-3 px-4 min-w-[260px]">Progres Penilaian (Formatif &middot; STS &middot; SAS)</th>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Rata-rata</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekapKelasOverview as $rowIdx => $item)
                        @php
                            $k = $item['kelas'];
                            $persen = (float) $item['persen_selesai'];
                            $pFmt = (int) ($item['persen_formatif'] ?? 0);
                            $pSts = (int) ($item['persen_sts'] ?? 0);
                            $pSas = (int) ($item['persen_sas'] ?? 0);
                            $isLengkap = ($pFmt >= 100 && $pSts >= 100 && $pSas >= 100);
                            $isKosong = ($pFmt <= 0 && $pSts <= 0 && $pSas <= 0);
                            $openUpward = $loop->count > 2 && $loop->remaining < 2;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition duration-150" x-show="matchesRow({{ $rowIdx }})">
                            <!-- Rombel, Fase & Jumlah Siswa -->
                            <td class="py-4 px-4 whitespace-nowrap">
                                <a href="{{ route('kelas.show', $k) }}" class="font-bold text-sm text-slate-900 hover:text-emerald-700 inline-flex items-center gap-2.5 group transition">
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-xs shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                                        <i class="fa-solid fa-chalkboard"></i>
                                    </div>
                                    <span>{{ $k->nama }}</span>
                                </a>
                                <div class="mt-1 ml-10 flex items-center gap-1.5 text-xs text-slate-600">
                                    <span class="inline-block text-[11px] font-bold text-slate-700 bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded uppercase tracking-wider">
                                        {{ $k->fase ?? 'Fase A' }}
                                    </span>
                                    <span>&middot;</span>
                                    <span class="font-semibold">{{ $item['total_siswa'] }} Siswa</span>
                                </div>
                            </td>

                            <!-- Wali Kelas -->
                            <td class="py-4 px-4 text-slate-700">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ substr($k->nama_wali, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-slate-900 leading-tight">{{ $k->nama_wali }}</div>
                                        <div class="text-xs text-slate-500 font-mono mt-0.5">
                                            NIP: {{ $k->nip_wali !== '-' ? $k->nip_wali : '-' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Progress Bar Bersegmen (FMT | STS | SAS) -->
                            <td class="py-4 px-4" data-segmented-progress>
                                <div class="flex items-center justify-between text-xs mb-2 gap-2">
                                    <div class="flex items-center gap-1.5">
                                        @if($isLengkap)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                                <i class="fa-solid fa-circle-check text-[10px]"></i> Lengkap
                                            </span>
                                        @elseif($isKosong)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                <i class="fa-solid fa-clock text-[10px]"></i> Belum Diisi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900">
                                                <i class="fa-solid fa-pen-clip text-[10px]"></i> Sebagian
                                            </span>
                                        @endif
                                        <span class="text-xs text-slate-600 font-medium tabular-nums">{{ $item['siswa_selesai'] }}/{{ $item['total_siswa'] }} tuntas</span>
                                    </div>
                                    <span class="font-black text-sm tabular-nums {{ $isLengkap ? 'text-emerald-700' : ($isKosong ? 'text-slate-600' : 'text-amber-800') }}">
                                        {{ $persen }}%
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 gap-2" role="group" aria-label="Progres Formatif, STS, dan SAS {{ $k->nama }}">
                                    <div title="Formatif: {{ $pFmt }}% siswa/mapel terisi">
                                        <div class="w-full bg-slate-200/90 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full transition-all duration-500 {{ $pFmt >= 100 ? 'bg-emerald-600' : ($pFmt > 0 ? 'bg-amber-500' : 'bg-slate-200') }}"
                                                 style="width: {{ $pFmt }}%"></div>
                                        </div>
                                        <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                            <span class="text-slate-600">Formatif</span>
                                            <span class="{{ $pFmt >= 100 ? 'text-emerald-700' : ($pFmt > 0 ? 'text-amber-800' : 'text-slate-500') }}">{{ $pFmt }}%</span>
                                        </div>
                                    </div>

                                    <div title="Sumatif Tengah Semester (STS): {{ $pSts }}% siswa/mapel terisi">
                                        <div class="w-full bg-slate-200/90 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full transition-all duration-500 {{ $pSts >= 100 ? 'bg-emerald-600' : ($pSts > 0 ? 'bg-amber-500' : 'bg-slate-200') }}"
                                                 style="width: {{ $pSts }}%"></div>
                                        </div>
                                        <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                            <span class="text-slate-600">STS</span>
                                            <span class="{{ $pSts >= 100 ? 'text-emerald-700' : ($pSts > 0 ? 'text-amber-800' : 'text-slate-500') }}">{{ $pSts }}%</span>
                                        </div>
                                    </div>

                                    <div title="Sumatif Akhir Semester (SAS): {{ $pSas }}% siswa/mapel terisi">
                                        <div class="w-full bg-slate-200/90 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full transition-all duration-500 {{ $pSas >= 100 ? 'bg-emerald-600' : ($pSas > 0 ? 'bg-amber-500' : 'bg-slate-200') }}"
                                                 style="width: {{ $pSas }}%"></div>
                                        </div>
                                        <div class="flex items-center justify-between mt-1 text-[11px] font-semibold tabular-nums">
                                            <span class="text-slate-600">SAS</span>
                                            <span class="{{ $pSas >= 100 ? 'text-emerald-700' : ($pSas > 0 ? 'text-amber-800' : 'text-slate-500') }}">{{ $pSas }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Rata-rata Kelas -->
                            <td class="py-4 px-4 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 font-mono font-bold text-sm border border-slate-200 tabular-nums">
                                    {{ $item['rata_rata'] }}
                                </span>
                            </td>

                            <!-- Tombol Aksi: Input Nilai = Hijau Utama, Lainnya = Sekunder Netral dengan Tooltip -->
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $k->wali_id))
                                        <a href="{{ route('kelas.input-nilai', $k) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition"
                                           title="Buka Lembar Input Nilai &amp; Rapor {{ $k->nama }}">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            <span>Input Nilai</span>
                                        </a>
                                    @elseif(auth()->user()->isKepsek())
                                        <a href="{{ route('kelas.input-nilai', $k) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition"
                                           title="Pantau Nilai &amp; Rapor {{ $k->nama }} (Read-Only)">
                                            <i class="fa-solid fa-eye"></i>
                                            <span>Pantau Nilai</span>
                                        </a>
                                    @endif

                                    <!-- Ikon Sekunder dengan Hover Tooltip: Daftar Siswa -->
                                    <div class="relative inline-flex group/tip">
                                        <a href="{{ route('kelas.show', $k) }}"
                                           aria-label="Daftar Siswa {{ $k->nama }}"
                                           title="Daftar Siswa {{ $k->nama }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 border border-slate-200 transition">
                                            <i class="fa-solid fa-users"></i>
                                        </a>
                                        <span role="tooltip" class="pointer-events-none opacity-0 group-hover/tip:opacity-100 group-focus-within/tip:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 px-2 py-1 rounded-md bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-30">
                                            Daftar Siswa
                                        </span>
                                    </div>

                                    <!-- Ikon Sekunder dengan Hover Tooltip: Rekap & Leger -->
                                    <div class="relative inline-flex group/tip">
                                        <a href="{{ route('rekap.kelas', $k) }}"
                                           aria-label="Rekap & Leger {{ $k->nama }}"
                                           title="Rekapitulasi &amp; Leger {{ $k->nama }}"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 border border-slate-200 transition">
                                            <i class="fa-solid fa-chart-column"></i>
                                        </a>
                                        <span role="tooltip" class="pointer-events-none opacity-0 group-hover/tip:opacity-100 group-focus-within/tip:opacity-100 transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 px-2 py-1 rounded-md bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg z-30">
                                            Rekap &amp; Leger
                                        </span>
                                    </div>

                                    <!-- Dropdown Cetak Raport Sekelas (Sekunder Netral) -->
                                    <div class="inline-block relative"
                                         :class="{ 'z-[60]': openCetak, 'z-auto': !openCetak }"
                                         x-data="{ openCetak: false }"
                                         @keydown.escape.window="openCetak = false">
                                        <button @click="openCetak = !openCetak" type="button"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition cursor-pointer"
                                                title="Cetak atau unduh raport STS, SAS, maupun Word untuk {{ $k->nama }}">
                                            <i class="fa-solid fa-print text-slate-500"></i>
                                            <span>Cetak</span>
                                            <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition-transform" :class="{ 'rotate-180': openCetak }"></i>
                                        </button>
                                        <div x-show="openCetak"
                                             x-cloak
                                             @click.outside="openCetak = false"
                                             class="absolute right-0 {{ $openUpward ? 'bottom-full mb-1.5' : 'top-full mt-1.5' }} w-56 bg-white rounded-xl shadow-2xl border border-slate-200 z-[60] py-1.5 text-xs text-left"
                                             style="display: none;">
                                            <div class="px-3 py-1 text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-50">Tengah Semester (STS)</div>
                                            <a href="{{ route('raport.cetak.kelas', ['kelas' => $k, 'periode' => 'sts']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-print w-4 text-slate-500 mr-2"></i> Pratinjau Rapor STS (F4)
                                            </a>
                                            <a href="{{ route('kelas.lembar-sts-sas.cetak', ['kelas' => $k, 'periode' => 'sts']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-sheet-plastic w-4 text-slate-500 mr-2"></i> Lembar STS Ringkas
                                            </a>
                                            <a href="{{ route('raport.download.kelas.pdf', ['kelas' => $k, 'periode' => 'sts']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-file-pdf w-4 text-rose-600 mr-2"></i> Unduh PDF STS
                                            </a>
                                            <div class="border-t border-slate-100 my-1"></div>
                                            <div class="px-3 py-1 text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-50">Akhir Semester (SAS)</div>
                                            <a href="{{ route('raport.cetak.kelas', ['kelas' => $k, 'periode' => 'sas']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-print w-4 text-slate-500 mr-2"></i> Pratinjau Rapor SAS (F4)
                                            </a>
                                            <a href="{{ route('kelas.lembar-sts-sas.cetak', ['kelas' => $k, 'periode' => 'sas']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-sheet-plastic w-4 text-slate-500 mr-2"></i> Lembar SAS Ringkas
                                            </a>
                                            <a href="{{ route('raport.download.kelas.pdf', ['kelas' => $k, 'periode' => 'sas']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-file-pdf w-4 text-rose-600 mr-2"></i> Unduh PDF SAS
                                            </a>
                                            <div class="border-t border-slate-100 my-1"></div>
                                            <a href="{{ route('raport.download.kelas.docx', ['kelas' => $k, 'periode' => 'sts']) }}" class="flex items-center px-3 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold">
                                                <i class="fa-solid fa-file-word w-4 text-slate-500 mr-2"></i> Unduh Word (.docx)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6 text-center text-slate-600">
                                <i class="fa-solid fa-chalkboard text-4xl mb-3 block text-slate-300"></i>
                                <p class="font-bold text-slate-800 text-base">
                                    Belum ada rombongan belajar terdaftar{{ $tahunAktif ? ' pada periode ' . $tahunAktif->nama_lengkap : '' }}.
                                </p>
                                @if(auth()->user()->isAdmin() && $tahunAktif && $sumberRombelDefault)
                                    <p class="text-xs text-slate-600 mt-1.5 max-w-lg mx-auto leading-relaxed">
                                        Data rombel &amp; nilai dari periode <strong>{{ $sumberRombelDefault->nama_lengkap }}</strong> tetap aman sebagai arsip. Klik tombol di bawah untuk menyalin seluruh kelas, wali kelas, guru pengampu, KKM, dan siswa aktif ke periode ini.
                                    </p>
                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                                        <form action="{{ route('tahun-ajaran.salin-rombel', $tahunAktif->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="sumber_tahun_ajaran_id" value="{{ $sumberRombelDefault->id }}">
                                            <input type="hidden" name="salin_siswa" value="1">
                                            <button type="submit"
                                                data-dashboard-copy-rombel-btn
                                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                                                <i class="fa-solid fa-copy"></i>
                                                <span>Salin {{ $sumberRombelDefault->kelas_count }} Rombel &amp; Siswa dari {{ $sumberRombelDefault->nama_lengkap }}</span>
                                            </button>
                                        </form>
                                        <a href="{{ route('tahun-ajaran.index') }}"
                                           class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-bold text-xs transition">
                                            <i class="fa-solid fa-calendar-days text-slate-500"></i>
                                            <span>Kelola Tahun Ajaran</span>
                                        </a>
                                    </div>
                                @else
                                    <p class="text-xs text-slate-600 mt-1">Silakan tambahkan data rombel di menu Data Sekolah &rarr; Rombel (Kelas).</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse

                    @if(count($rekapKelasOverview) > 0)
                        <tr x-show="visibleRowCount() === 0" x-cloak>
                            <td colspan="5" class="py-10 text-center text-sm text-slate-600">
                                <p class="font-semibold text-slate-800">Tidak ada kelas yang cocok dengan pencarian atau filter.</p>
                                <button type="button" @click="searchKelas = ''; filterStatus = 'semua'" class="mt-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs cursor-pointer">
                                    Reset Filter
                                </button>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
