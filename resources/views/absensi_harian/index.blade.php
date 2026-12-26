@extends('layouts.app')

@php
    $namaTipe = match ($tipe) {
        'agama' => 'Pendidikan Agama',
        'pjok' => 'PJOK',
        default => 'Wali Kelas',
    };

    $badgeTipeColor = match ($tipe) {
        'agama' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'pjok' => 'bg-sky-50 text-sky-800 border-sky-200',
        default => 'bg-amber-50 text-amber-900 border-amber-200',
    };

    $namaGuru = match ($tipe) {
        'agama' => $guruPengampu?->nama ?: ($guruPengampu?->user?->name ?? 'Guru Pendidikan Agama'),
        'pjok' => $guruPengampu?->nama ?: ($guruPengampu?->user?->name ?? 'Guru PJOK'),
        default => $kelas->nama_wali,
    };

    $labelKelas = str_starts_with(mb_strtolower(trim($kelas->nama)), 'kelas ')
        ? trim($kelas->nama)
        : 'Kelas ' . trim($kelas->nama);

    $hasJenisKelamin = $kelasSiswaList->contains(
        static fn ($ks): bool => filled($ks->siswa->jenis_kelamin ?? null)
    );

    $canWali = auth()->user()->canInputAbsensi($kelas, 'wali');
    $canAgama = auth()->user()->canInputAbsensi($kelas, 'agama');
    $canPjok = auth()->user()->canInputAbsensi($kelas, 'pjok');
    $canEditCurrent = auth()->user()->canInputAbsensi($kelas, $tipe);

    $yesterday = \Carbon\Carbon::parse($tanggal)->subDay()->format('Y-m-d');
    $tomorrow = \Carbon\Carbon::parse($tanggal)->addDay()->format('Y-m-d');
    $today = now()->format('Y-m-d');
    $isSunday = $tanggalObj->isSunday();
    $isSaturday = $tanggalObj->isSaturday();
@endphp

@section('title', "Absensi Harian {$labelKelas} ({$namaTipe})")

@section('content')
<div class="space-y-4 pb-20 md:pb-8" x-data="{ activeTab: 'harian' }">

    <!-- 1. Header & Control Bar (Ringkas, Tanpa Judul Ganda "Kelas Kelas 1", Dropdown Cetak & Ujian) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs divide-y divide-slate-100">
        <!-- Baris 1: Judul + Info + Date Navigator -->
        <div class="p-4 sm:px-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('absensi-harian.index', ['tanggal' => $tanggal]) }}"
                   class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition shrink-0"
                   title="Kembali ke Pusat Absensi Harian">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                            Absensi Harian {{ $labelKelas }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $badgeTipeColor }}">
                            {{ $namaTipe }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5 flex items-center gap-x-2 gap-y-0.5 flex-wrap">
                        <span>Pengampu: <strong class="text-slate-800">{{ $namaGuru }}</strong></span>
                        <span class="text-slate-300">&middot;</span>
                        <span><strong class="text-slate-800">{{ $kelasSiswaList->count() }}</strong> Siswa</span>
                        <span class="text-slate-300">&middot;</span>
                        <span>{{ $kelas->tahunAjaran->nama_lengkap ?? ($kelas->tahunAjaran->nama ?? 'Tahun Ajaran Aktif') }}</span>
                    </p>
                </div>
            </div>

            <!-- Date Picker & Quick Navigator -->
            <form method="GET" action="{{ route('kelas.absensi-harian.index', $kelas->id) }}" class="flex items-center gap-2 flex-wrap shrink-0">
                <input type="hidden" name="tipe" value="{{ $tipe }}">
                <label for="tanggal" class="text-xs font-bold text-slate-700 shrink-0 flex items-center gap-1">
                    <i class="fa-regular fa-calendar text-slate-500"></i>
                    <span>Tanggal:</span>
                </label>
                <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}"
                       onchange="this.form.submit()"
                       class="px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">

                <div class="inline-flex rounded-xl overflow-hidden border border-slate-200 bg-white">
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $yesterday, 'tipe' => $tipe]) }}"
                       title="Hari sebelumnya" class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-700 text-xs border-r border-slate-200 transition">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $today, 'tipe' => $tipe]) }}"
                       title="Lompat ke hari ini" class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-800 text-xs font-bold border-r border-slate-200 transition">
                        Hari Ini
                    </a>
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $tomorrow, 'tipe' => $tipe]) }}"
                       title="Hari berikutnya" class="px-2.5 py-1.5 hover:bg-slate-100 text-slate-700 text-xs transition">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Baris 2: Switcher Peran + Dropdown Cetak & Ujian -->
        <div class="px-4 sm:px-5 py-2.5 bg-slate-50/60 rounded-b-2xl flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-xs font-bold text-slate-600 mr-1">Peran:</span>

                @if($canWali)
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'tipe' => 'wali']) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 border {{ $tipe === 'wali' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                        <i class="fa-solid fa-chalkboard-user {{ $tipe === 'wali' ? 'text-emerald-400' : 'text-slate-500' }}"></i>
                        <span>Wali Kelas</span>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200 cursor-not-allowed flex items-center gap-1.5 opacity-75"
                          title="Khusus Wali {{ $labelKelas }} atau Admin">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                        <span>Wali Kelas</span>
                    </span>
                @endif

                @if($canAgama)
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'tipe' => 'agama']) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 border {{ $tipe === 'agama' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                        <i class="fa-solid fa-book-quran {{ $tipe === 'agama' ? 'text-emerald-400' : 'text-slate-500' }}"></i>
                        <span>Pendidikan Agama</span>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200 cursor-not-allowed flex items-center gap-1.5 opacity-75"
                          title="Khusus Guru Pengampu Agama {{ $labelKelas }}">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                        <span>Agama</span>
                    </span>
                @endif

                @if($canPjok)
                    <a href="{{ route('kelas.absensi-harian.index', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'tipe' => 'pjok']) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 border {{ $tipe === 'pjok' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                        <i class="fa-solid fa-person-running {{ $tipe === 'pjok' ? 'text-emerald-400' : 'text-slate-500' }}"></i>
                        <span>PJOK</span>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200 cursor-not-allowed flex items-center gap-1.5 opacity-75"
                          title="Khusus Guru Pengampu PJOK {{ $labelKelas }}">
                        <i class="fa-solid fa-lock text-[10px]"></i>
                        <span>PJOK</span>
                    </span>
                @endif
            </div>

            <!-- Dropdown Terpadu: Cetak Presensi & Dokumen Ujian -->
            <div class="flex items-center gap-2">
                @if($tipe === 'wali')
                    <form action="{{ route('kelas.absensi-harian.sync-bulanan', $kelas->id) }}" method="POST"
                          onsubmit="return confirm('Perbarui ulang akumulasi presensi harian bulan {{ $tanggalObj->translatedFormat('F Y') }} ke Rekap SIA Rapor?')">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <button type="submit"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition flex items-center gap-1.5 cursor-pointer"
                                title="Absensi harian Wali Kelas otomatis masuk ke SIA Rapor saat disimpan; klik tombol ini jika ingin menyegarkan ulang rekap bulan ini">
                            <i class="fa-solid fa-rotate text-emerald-600"></i>
                            <span class="hidden sm:inline">Masukkan ke Rapor (SIA)</span>
                        </button>
                    </form>
                @endif

                <div class="dropdown relative inline-block text-left"
                     :class="{ 'z-[60]': openCetakUjian, 'z-auto': !openCetakUjian }"
                     x-data="{ openCetakUjian: false }"
                     @keydown.escape.window="openCetakUjian = false"
                     @click.outside="openCetakUjian = false">
                    <button type="button"
                            @click="openCetakUjian = !openCetakUjian"
                            data-absensi-cetak-dropdown
                            class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-print text-slate-600"></i>
                        <span>Cetak &amp; Ujian</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-500 transition-transform" :class="{ 'rotate-180': openCetakUjian }"></i>
                    </button>

                    <!-- Backdrop Mobile -->
                    <div x-show="openCetakUjian" x-cloak @click="openCetakUjian = false"
                         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[55] sm:hidden" style="display: none;"></div>

                    <!-- Panel Dropdown -->
                    <div x-show="openCetakUjian"
                         x-cloak
                         x-transition.opacity.duration.150ms
                         class="dropdown-menu absolute right-0 mt-2 w-64 bg-white rounded-2xl border border-slate-200 shadow-2xl py-1.5 z-[60] divide-y divide-slate-100 text-xs"
                         style="display: none;">
                        <div class="sm:hidden px-4 pt-2 pb-2 bg-slate-50/90">
                            <div class="w-10 h-1 bg-slate-300 rounded-full mx-auto mb-2"></div>
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">Cetak Presensi &amp; Ujian</span>
                                <button type="button" @click="openCetakUjian = false" class="text-slate-500 p-1">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>

                        <div class="py-1">
                            <div class="px-3.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-50">
                                Cetak Presensi
                            </div>
                            <a href="{{ route('kelas.absensi-harian.cetak', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'mode' => 'harian', 'tipe' => $tipe]) }}"
                               target="_blank"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold transition">
                                <i class="fa-solid fa-print text-slate-500 w-4 text-center"></i>
                                <span>Cetak Lembar Harian</span>
                            </a>
                            <a href="{{ route('kelas.absensi-harian.cetak', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'mode' => 'bulanan', 'tipe' => $tipe]) }}"
                               target="_blank"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold transition">
                                <i class="fa-solid fa-calendar-days text-slate-500 w-4 text-center"></i>
                                <span>Cetak Rekap Bulan (F4)</span>
                            </a>
                        </div>

                        <div class="py-1">
                            <div class="px-3.5 py-1 text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-50">
                                Dokumen Ujian (STS / SAS)
                            </div>
                            <a href="{{ route('kelas.daftar-hadir', ['kelas' => $kelas->id, 'periode' => 'sts']) }}"
                               target="_blank"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold transition">
                                <i class="fa-solid fa-clipboard-user text-slate-500 w-4 text-center"></i>
                                <span>Absen / Daftar Hadir Ujian</span>
                            </a>
                            <a href="{{ route('kelas.kartu-peserta', ['kelas' => $kelas->id, 'periode' => 'sts']) }}"
                               target="_blank"
                               class="flex items-center gap-2.5 px-3.5 py-2 text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold transition">
                                <i class="fa-solid fa-id-card text-slate-500 w-4 text-center"></i>
                                <span>Kartu Peserta Ujian</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Peringatan Hari Libur / Akhir Pekan -->
    @if($isSunday)
        <div data-weekend-warning class="px-4 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-xs sm:text-sm flex items-center gap-3">
            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-calendar-xmark"></i>
            </span>
            <p>
                <strong>Peringatan Hari Libur:</strong> Tanggal <strong>{{ $tanggalObj->translatedFormat('l, d F Y') }}</strong> adalah hari Minggu (akhir pekan). Pastikan tanggal presensi sudah benar sebelum menyimpan.
            </p>
        </div>
    @elseif($isSaturday)
        <div data-weekend-warning class="px-4 py-2.5 rounded-2xl bg-slate-100 border border-slate-200 text-slate-700 text-xs flex items-center gap-2.5">
            <i class="fa-solid fa-circle-info text-slate-500 shrink-0"></i>
            <span>Tanggal <strong>{{ $tanggalObj->translatedFormat('l, d F Y') }}</strong> adalah hari Sabtu.</span>
        </div>
    @endif

    @if(! $canEditCurrent)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-xs sm:text-sm flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                <i class="fa-solid fa-lock text-xs"></i>
            </div>
            <div>
                <p class="font-bold">Mode Hanya Lihat (Bukan Pengampu)</p>
                <p class="text-amber-800 text-xs mt-0.5">Anda tidak terdaftar sebagai pengampu sesi <strong>{{ $namaTipe }}</strong> di {{ $labelKelas }}. Anda tetap dapat memantau rekap dan mencetak lembar.</p>
            </div>
        </div>
    @endif

    <!-- 2. Kartu Ringkasan Real-Time (Angka & % Berubah Langsung Saat Guru Menekan Tombol) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3" data-absensi-kpi>
        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/90 shadow-2xs">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Total Siswa</span>
            <span id="kpiTotal" class="text-2xl font-black text-slate-900 tabular-nums mt-0.5 block">{{ $summary['total'] }}</span>
            <span class="text-xs text-slate-500 block mt-0.5">Rombel aktif</span>
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-emerald-200/80 shadow-2xs">
            <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider block">Hadir (H)</span>
            <span id="kpiHadir" class="text-2xl font-black text-emerald-700 tabular-nums mt-0.5 block">{{ $summary['hadir'] }}</span>
            <span id="kpiPersenHadir" class="text-xs text-slate-600 font-medium block mt-0.5 tabular-nums">
                {{ $summary['total'] > 0 ? round(($summary['hadir'] / $summary['total']) * 100, 1) : 0 }}% hadir
            </span>
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-amber-200/80 shadow-2xs">
            <span class="text-xs font-bold text-amber-700 uppercase tracking-wider block">Sakit (S)</span>
            <span id="kpiSakit" class="text-2xl font-black text-amber-700 tabular-nums mt-0.5 block">{{ $summary['sakit'] }}</span>
            <span class="text-xs text-slate-600 block mt-0.5">Izin sakit</span>
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-blue-200/80 shadow-2xs">
            <span class="text-xs font-bold text-blue-700 uppercase tracking-wider block">Izin (I)</span>
            <span id="kpiIzin" class="text-2xl font-black text-blue-700 tabular-nums mt-0.5 block">{{ $summary['izin'] }}</span>
            <span class="text-xs text-slate-600 block mt-0.5">Izin terencana</span>
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-rose-200/80 shadow-2xs">
            <span class="text-xs font-bold text-rose-700 uppercase tracking-wider block">Alpa (A)</span>
            <span id="kpiAlpa" class="text-2xl font-black text-rose-700 tabular-nums mt-0.5 block">{{ $summary['alpa'] }}</span>
            <span class="text-xs text-slate-600 block mt-0.5">Tanpa keterangan</span>
        </div>

        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/90 shadow-2xs">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block">Belum Diisi</span>
            <span id="kpiBelumDiisi" class="text-2xl font-black tabular-nums mt-0.5 block {{ $summary['belum_diisi'] > 0 ? 'text-amber-700' : 'text-slate-600' }}">
                {{ $summary['belum_diisi'] }}
            </span>
            <span id="kpiBelumSub" class="text-xs text-slate-600 block mt-0.5">
                {{ $summary['belum_diisi'] > 0 ? 'Menunggu dipilih' : 'Semua terisi' }}
            </span>
        </div>
    </div>

    <!-- 3. Tab Mode: Input Harian vs Matriks Kalender -->
    <div class="flex items-center justify-between border-b border-slate-200">
        <div class="flex items-center gap-1">
            <button type="button" @click="activeTab = 'harian'"
                    class="px-4 py-2.5 border-b-2 text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer"
                    :class="activeTab === 'harian' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-600 hover:text-slate-900'">
                <i class="fa-solid fa-list-check"></i>
                <span>Input Presensi ({{ $tanggalObj->translatedFormat('d M Y') }})</span>
            </button>

            <button type="button" @click="activeTab = 'kalender'"
                    class="px-4 py-2.5 border-b-2 text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer"
                    :class="activeTab === 'kalender' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-600 hover:text-slate-900'">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Rekap Kalender ({{ $tanggalObj->translatedFormat('F Y') }})</span>
            </button>
        </div>
    </div>

    <!-- TAB 1: FORM INPUT PRESENSI HARIAN -->
    <div x-show="activeTab === 'harian'" class="space-y-4">
        <form action="{{ route('kelas.absensi-harian.simpan', $kelas->id) }}" method="POST" id="formAbsensiHarian">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <input type="hidden" name="tipe" value="{{ $tipe }}">

            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden relative z-0">
                <!-- Toolbar Tabel: Aksi Cepat + Cari Siswa + Pintasan Keyboard -->
                <div class="p-3.5 sm:px-4 bg-slate-50/70 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($canEditCurrent)
                            <button type="button" onclick="setSemuaHadir()"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-check-double"></i>
                                <span>Semua Hadir (H)</span>
                            </button>

                            @if(! empty($salinSumberMap) && $salinSumberLabel)
                                <button type="button" onclick="salinDariSebelumnya()" data-btn-salin-kemarin
                                        class="px-3 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition flex items-center gap-1.5 cursor-pointer"
                                        title="Salin status kehadiran dari presensi terakhir ({{ $salinSumberLabel }})">
                                    <i class="fa-solid fa-copy text-slate-500"></i>
                                    <span>Salin dari {{ $salinSumberLabel }}</span>
                                </button>
                            @endif

                            @if($absenHariIni->isNotEmpty())
                                <button type="button" onclick="document.getElementById('modalKonfirmasiHapusAbsensi').classList.remove('hidden')"
                                        class="px-3 py-2 rounded-xl text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition flex items-center gap-1.5 cursor-pointer"
                                        title="Hapus presensi tanggal {{ $tanggalObj->translatedFormat('d F Y') }}">
                                    <i class="fa-solid fa-trash-can text-rose-600"></i>
                                    <span>Hapus Tanggal Ini</span>
                                </button>
                            @endif
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Pencarian Nama / NISN Siswa -->
                        <div class="relative flex-1 sm:flex-initial sm:w-60">
                            <i class="fa-solid fa-magnifying-glass text-slate-500 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input type="text"
                                   id="searchAbsensiSiswa"
                                   data-absensi-search
                                   oninput="filterSiswaAbsensi(this.value)"
                                   placeholder="Cari nama atau NISN siswa..."
                                   autocomplete="off"
                                   class="w-full pl-8 pr-8 py-1.5 text-xs sm:text-sm text-slate-800 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                            <button type="button"
                                    id="btnClearSearchSiswa"
                                    onclick="clearSearchSiswa()"
                                    aria-label="Bersihkan pencarian"
                                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer">
                                <i class="fa-solid fa-circle-xmark text-xs"></i>
                            </button>
                        </div>

                        <span class="hidden xl:inline-flex items-center gap-1 text-[11px] font-medium text-slate-500"
                              title="Klik baris/tombol siswa lalu tekan huruf H, S, I, atau A untuk input cepat; Ctrl+S untuk simpan">
                            <i class="fa-regular fa-keyboard text-slate-400"></i>
                            <span>H/S/I/A &middot; Ctrl+S</span>
                        </span>
                    </div>
                </div>

                <!-- Hidden Inputs Utama per Siswa (Satu Sumber Kebenaran untuk Mobile & Desktop) -->
                @foreach($kelasSiswaList as $ks)
                    @php
                        $absen = $absenHariIni->get($ks->id);
                        $currentStatus = $absen ? $absen->status : '';
                        $currentKet = $absen ? ($absen->keterangan ?? '') : '';
                    @endphp
                    <input type="hidden" name="status[{{ $ks->id }}]" id="status_input_{{ $ks->id }}" value="{{ $currentStatus }}" class="real-status-input" data-ks-id="{{ $ks->id }}">
                    <input type="hidden" name="keterangan[{{ $ks->id }}]" id="keterangan_input_{{ $ks->id }}" value="{{ $currentKet }}">
                @endforeach

                <!-- Tampilan Mobile Card List -->
                <div class="block md:hidden divide-y divide-slate-100">
                    @forelse($kelasSiswaList as $index => $ks)
                        @php
                            $absen = $absenHariIni->get($ks->id);
                            $currentStatus = $absen ? $absen->status : '';
                            $currentKet = $absen ? ($absen->keterangan ?? '') : '';
                            $showNoteInit = in_array($currentStatus, ['S', 'I', 'A'], true) || $currentKet !== '';
                            $searchKey = mb_strtolower(trim($ks->siswa->nama . ' ' . ($ks->siswa->nisn ?? '') . ' ' . ($ks->siswa->nis ?? '')));
                        @endphp
                        <div class="p-3.5 space-y-2.5 bg-white absensi-row-mobile" data-search="{{ $searchKey }}" data-ks-id="{{ $ks->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <h4 class="font-bold text-sm text-slate-900 truncate">{{ $ks->siswa->nama }}</h4>
                                        <p class="text-xs text-slate-500 font-mono">NISN: {{ $ks->siswa->nisn ?? '-' }}</p>
                                    </div>
                                </div>
                                @if($hasJenisKelamin)
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $ks->siswa->jenis_kelamin === 'L' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-pink-50 text-pink-700 border border-pink-200' }}">
                                        {{ $ks->siswa->jenis_kelamin ?? '-' }}
                                    </span>
                                @endif
                            </div>

                            <!-- Tombol H / S / I / A (Netral Sampai Dipilih) -->
                            <div class="grid grid-cols-4 gap-1.5 p-1 bg-slate-100 rounded-xl border border-slate-200">
                                <button type="button" {{ $canEditCurrent ? '' : 'disabled' }} onclick="pilihStatus({{ $ks->id }}, 'H')" id="btn_m_{{ $ks->id }}_H"
                                        class="w-full py-2.5 rounded-lg text-xs font-black transition flex flex-col items-center justify-center cursor-pointer {{ $currentStatus === 'H' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                                    <span>H</span>
                                    <span class="text-[10px] font-medium sub-label {{ $currentStatus === 'H' ? 'text-emerald-100' : 'text-slate-500' }}">Hadir</span>
                                </button>
                                <button type="button" {{ $canEditCurrent ? '' : 'disabled' }} onclick="pilihStatus({{ $ks->id }}, 'S')" id="btn_m_{{ $ks->id }}_S"
                                        class="w-full py-2.5 rounded-lg text-xs font-black transition flex flex-col items-center justify-center cursor-pointer {{ $currentStatus === 'S' ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                                    <span>S</span>
                                    <span class="text-[10px] font-medium sub-label {{ $currentStatus === 'S' ? 'text-amber-100' : 'text-slate-500' }}">Sakit</span>
                                </button>
                                <button type="button" {{ $canEditCurrent ? '' : 'disabled' }} onclick="pilihStatus({{ $ks->id }}, 'I')" id="btn_m_{{ $ks->id }}_I"
                                        class="w-full py-2.5 rounded-lg text-xs font-black transition flex flex-col items-center justify-center cursor-pointer {{ $currentStatus === 'I' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                                    <span>I</span>
                                    <span class="text-[10px] font-medium sub-label {{ $currentStatus === 'I' ? 'text-blue-100' : 'text-slate-500' }}">Izin</span>
                                </button>
                                <button type="button" {{ $canEditCurrent ? '' : 'disabled' }} onclick="pilihStatus({{ $ks->id }}, 'A')" id="btn_m_{{ $ks->id }}_A"
                                        class="w-full py-2.5 rounded-lg text-xs font-black transition flex flex-col items-center justify-center cursor-pointer {{ $currentStatus === 'A' ? 'bg-rose-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                                    <span>A</span>
                                    <span class="text-[10px] font-medium sub-label {{ $currentStatus === 'A' ? 'text-rose-100' : 'text-slate-500' }}">Alpa</span>
                                </button>
                            </div>

                            <!-- Input Keterangan Kondisional Mobile -->
                            <div id="note_wrap_m_{{ $ks->id }}" class="{{ $showNoteInit ? '' : 'hidden' }}">
                                <input type="text" id="keterangan_m_{{ $ks->id }}" value="{{ $currentKet }}"
                                       {{ $canEditCurrent ? '' : 'disabled' }}
                                       oninput="syncKeterangan({{ $ks->id }}, this.value)"
                                       placeholder="{{ $tipe === 'pjok' ? 'cth: cedera ringan / batuk...' : ($tipe === 'agama' ? 'cth: baca iqro / hafalan...' : 'cth: surat dokter / izin keluarga...') }}"
                                       class="w-full px-3 py-2 text-xs text-slate-800 bg-slate-50 border border-slate-300 rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                            </div>
                            @if($canEditCurrent)
                                <button type="button" id="note_toggle_m_{{ $ks->id }}" onclick="bukaCatatan({{ $ks->id }}, 'm')"
                                        class="{{ $showNoteInit ? 'hidden' : '' }} text-xs font-semibold text-slate-500 hover:text-slate-800 inline-flex items-center gap-1 cursor-pointer">
                                    <i class="fa-regular fa-note-sticky text-[11px]"></i>
                                    <span>Tambah catatan</span>
                                </button>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-600 text-sm">
                            Belum ada siswa yang ditempatkan pada rombel ini.
                        </div>
                    @endforelse
                </div>

                <!-- Tampilan Tabel Desktop & Tablet (Kolom Sejajar Sempurna, Tanpa L/P Kosong) -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead class="bg-slate-100 text-slate-700 uppercase tracking-wider font-bold text-xs border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3 w-12 text-center">No</th>
                                <th class="py-3 px-3 w-32">NISN</th>
                                <th class="py-3 px-4 min-w-[200px]">Nama Siswa</th>
                                @if($hasJenisKelamin)
                                    <th class="py-3 px-3 w-16 text-center">L/P</th>
                                @endif
                                <th class="py-3 px-4 w-56 text-center">Status Kehadiran</th>
                                <th class="py-3 px-4 min-w-[220px]">
                                    @if($tipe === 'pjok')
                                        Catatan Fisik / Olahraga
                                    @elseif($tipe === 'agama')
                                        Catatan Ibadah / Pembiasaan
                                    @else
                                        Catatan / Keterangan
                                    @endif
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($kelasSiswaList as $index => $ks)
                                @php
                                    $absen = $absenHariIni->get($ks->id);
                                    $currentStatus = $absen ? $absen->status : '';
                                    $currentKet = $absen ? ($absen->keterangan ?? '') : '';
                                    $showNoteInit = in_array($currentStatus, ['S', 'I', 'A'], true) || $currentKet !== '';
                                    $searchKey = mb_strtolower(trim($ks->siswa->nama . ' ' . ($ks->siswa->nisn ?? '') . ' ' . ($ks->siswa->nis ?? '')));
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition absensi-row-desktop focus-within:bg-emerald-50/30"
                                    tabindex="0"
                                    data-row-index="{{ $index }}"
                                    data-ks-id="{{ $ks->id }}"
                                    data-search="{{ $searchKey }}">
                                    <td class="py-2.5 px-3 text-center text-slate-600 font-mono text-xs">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-xs text-slate-600">
                                        {{ $ks->siswa->nisn ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-4 font-bold text-slate-900">
                                        {{ $ks->siswa->nama }}
                                    </td>
                                    @if($hasJenisKelamin)
                                        <td class="py-2.5 px-3 text-center font-bold text-xs {{ $ks->siswa->jenis_kelamin === 'L' ? 'text-blue-700' : 'text-pink-700' }}">
                                            {{ $ks->siswa->jenis_kelamin ?? '-' }}
                                        </td>
                                    @endif

                                    <!-- Status Kehadiran: Tepat Sejajar di Bawah Header "Status Kehadiran" -->
                                    <td class="py-2.5 px-4 text-center">
                                        <div class="inline-flex rounded-xl p-1 bg-slate-100 border border-slate-200 gap-1">
                                            <button type="button" {{ $canEditCurrent ? '' : 'disabled' }}
                                                    onclick="pilihStatus({{ $ks->id }}, 'H')"
                                                    id="btn_d_{{ $ks->id }}_H"
                                                    title="Hadir (Pintasan: H)"
                                                    class="w-9 py-1.5 rounded-lg text-xs font-black transition cursor-pointer {{ $currentStatus === 'H' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200/80' }}">
                                                H
                                            </button>
                                            <button type="button" {{ $canEditCurrent ? '' : 'disabled' }}
                                                    onclick="pilihStatus({{ $ks->id }}, 'S')"
                                                    id="btn_d_{{ $ks->id }}_S"
                                                    title="Sakit (Pintasan: S)"
                                                    class="w-9 py-1.5 rounded-lg text-xs font-black transition cursor-pointer {{ $currentStatus === 'S' ? 'bg-amber-500 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200/80' }}">
                                                S
                                            </button>
                                            <button type="button" {{ $canEditCurrent ? '' : 'disabled' }}
                                                    onclick="pilihStatus({{ $ks->id }}, 'I')"
                                                    id="btn_d_{{ $ks->id }}_I"
                                                    title="Izin (Pintasan: I)"
                                                    class="w-9 py-1.5 rounded-lg text-xs font-black transition cursor-pointer {{ $currentStatus === 'I' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200/80' }}">
                                                I
                                            </button>
                                            <button type="button" {{ $canEditCurrent ? '' : 'disabled' }}
                                                    onclick="pilihStatus({{ $ks->id }}, 'A')"
                                                    id="btn_d_{{ $ks->id }}_A"
                                                    title="Alpa (Pintasan: A)"
                                                    class="w-9 py-1.5 rounded-lg text-xs font-black transition cursor-pointer {{ $currentStatus === 'A' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200/80' }}">
                                                A
                                            </button>
                                        </div>
                                    </td>

                                    <!-- Kolom Catatan: Otomatis Muncul saat S/I/A Dipilih, atau via "+ Catatan" -->
                                    <td class="py-2.5 px-4">
                                        <div id="note_wrap_d_{{ $ks->id }}" class="{{ $showNoteInit ? '' : 'hidden' }}">
                                            <input type="text" id="keterangan_d_{{ $ks->id }}" value="{{ $currentKet }}"
                                                   {{ $canEditCurrent ? '' : 'disabled' }}
                                                   oninput="syncKeterangan({{ $ks->id }}, this.value)"
                                                   placeholder="{{ $tipe === 'pjok' ? 'cth: cedera lutut / kurang sehat' : ($tipe === 'agama' ? 'cth: baca iqro / hafalan doa' : 'cth: surat dokter / izin keluarga') }}"
                                                   class="w-full px-3 py-1.5 text-xs text-slate-800 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none transition">
                                        </div>
                                        @if($canEditCurrent)
                                            <button type="button" id="note_toggle_d_{{ $ks->id }}" onclick="bukaCatatan({{ $ks->id }}, 'd')"
                                                    class="{{ $showNoteInit ? 'hidden' : '' }} text-xs font-medium text-slate-500 hover:text-slate-800 inline-flex items-center gap-1.5 px-2 py-1 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                                                <i class="fa-regular fa-note-sticky text-[11px]"></i>
                                                <span>Tambah catatan</span>
                                            </button>
                                        @else
                                            <span id="note_empty_d_{{ $ks->id }}" class="{{ $showNoteInit ? 'hidden' : '' }} text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $hasJenisKelamin ? 6 : 5 }}" class="py-8 text-center text-slate-600 text-sm">
                                        Belum ada siswa yang ditempatkan pada rombel ini.
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="rowEmptySearchAbsensi" class="hidden">
                                <td colspan="{{ $hasJenisKelamin ? 6 : 5 }}" class="py-8 text-center text-slate-600 text-sm">
                                    Tidak ada siswa yang cocok dengan pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. Sticky Save Bar Desktop & Tablet (Selalu Terjangkau Tanpa Scroll Bolak-Balik) -->
            <div data-sticky-save-bar
                 class="hidden md:flex sticky bottom-3 z-30 mt-3 bg-white/95 backdrop-blur-md rounded-2xl border border-slate-200/90 shadow-lg shadow-slate-900/10 px-5 py-3 items-center justify-between gap-4">
                <div class="flex items-center gap-3 text-xs">
                    <span id="unsavedBadgeDesktop" class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-bold">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <span>Belum disimpan</span>
                    </span>
                    <span id="savedBadgeDesktop" class="inline-flex items-center gap-1.5 text-slate-600 font-medium">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>{{ $absenHariIni->isNotEmpty() ? 'Data tanggal ini tersimpan di sistem' : 'Pilih status kehadiran siswa lalu klik Simpan' }}</span>
                    </span>
                    <span id="stickySummaryDesktop" class="text-slate-500 font-mono font-semibold tabular-nums">
                        ({{ $summary['total'] - $summary['belum_diisi'] }}/{{ $summary['total'] }} terisi)
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    @if($canEditCurrent)
                        <button type="button" onclick="setSemuaHadir()"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-check-double text-emerald-600"></i>
                            <span>Semua Hadir</span>
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Absensi Harian</span>
                        </button>
                    @else
                        <button type="button" disabled
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-200 text-slate-500 cursor-not-allowed flex items-center gap-2">
                            <i class="fa-solid fa-lock"></i>
                            <span>Mode Hanya Lihat</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>

        <!-- Floating Sticky Action Bar Khusus HP -->
        <div class="md:hidden fixed bottom-[72px] left-3 right-3 z-30 bg-white/95 backdrop-blur-md border border-slate-200 rounded-2xl px-3.5 py-2.5 shadow-xl space-y-1.5">
            <div id="unsavedBadgeMobile" class="hidden text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1 flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Perubahan belum disimpan</span>
                </span>
                <span id="stickySummaryMobile" class="font-mono tabular-nums"></span>
            </div>
            <div class="flex items-center gap-2">
                @if($canEditCurrent)
                    @if($absenHariIni->isNotEmpty())
                        <button type="button" onclick="document.getElementById('modalKonfirmasiHapusAbsensi').classList.remove('hidden')"
                                class="px-3 py-2.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 transition flex items-center justify-center"
                                title="Hapus Presensi Tanggal Ini">
                            <i class="fa-solid fa-trash-can text-rose-600"></i>
                        </button>
                    @endif
                    <button type="button" onclick="setSemuaHadir()"
                            class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-check-double text-emerald-600"></i>
                        <span>Semua Hadir</span>
                    </button>
                    <button type="submit" form="formAbsensiHarian"
                            class="flex-1 py-2.5 rounded-xl text-xs font-black bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Absen</span>
                    </button>
                @else
                    <div class="flex-1 py-2 text-center text-xs font-bold text-slate-500 bg-slate-100 rounded-xl">
                        <i class="fa-solid fa-lock mr-1"></i> Mode Hanya Lihat
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- TAB 2: MATRIKS REKAP KALENDER BULANAN (TANGGAL 1 - 31) -->
    <div x-show="activeTab === 'kalender'" class="space-y-4" style="display: none;">
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden relative z-0">
            <div class="p-4 bg-slate-50/80 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-calendar-check text-emerald-600"></i>
                        <span>Matriks Kehadiran Bulan {{ $tanggalObj->translatedFormat('F Y') }}</span>
                    </h3>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Rekap visual harian tanggal 1 s.d. {{ $jumlahHariBulan }} {{ $tanggalObj->translatedFormat('F Y') }}.
                    </p>
                </div>

                <div class="flex items-center gap-3 text-xs flex-wrap font-semibold text-slate-700">
                    <span class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-emerald-500 inline-block"></span> H (Hadir)</span>
                    <span class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-amber-500 inline-block"></span> S (Sakit)</span>
                    <span class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-blue-500 inline-block"></span> I (Izin)</span>
                    <span class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 rounded-sm bg-rose-500 inline-block"></span> A (Alpa)</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-center border-collapse">
                    <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-2 w-8 text-center border-r border-slate-200 sm:sticky sm:left-0 bg-slate-100 sm:z-10">No</th>
                            <th class="py-2.5 px-2.5 sm:px-3 text-left min-w-[135px] sm:w-48 border-r border-slate-200 sticky left-0 sm:left-8 bg-slate-100 z-10 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Nama Siswa</th>
                            @for($d = 1; $d <= $jumlahHariBulan; $d++)
                                @php
                                    $colDate = \Carbon\Carbon::createFromDate($tahun, $bulan, $d);
                                    $isColSunday = $colDate->isSunday();
                                    $isColToday = $colDate->isToday();
                                @endphp
                                <th class="py-2 w-7 border-r border-slate-200 {{ $isColSunday ? 'bg-rose-50 text-rose-700' : ($isColToday ? 'bg-amber-100 text-amber-900 font-black' : '') }}"
                                    title="{{ $colDate->translatedFormat('l, d F Y') }}">
                                    {{ $d }}
                                </th>
                            @endfor
                            <th class="py-2 px-1 w-8 bg-emerald-50 text-emerald-800 border-r border-slate-200" title="Total Hadir">H</th>
                            <th class="py-2 px-1 w-8 bg-amber-50 text-amber-800 border-r border-slate-200" title="Total Sakit">S</th>
                            <th class="py-2 px-1 w-8 bg-blue-50 text-blue-800 border-r border-slate-200" title="Total Izin">I</th>
                            <th class="py-2 px-1 w-8 bg-rose-50 text-rose-800 border-r border-slate-200" title="Total Alpa">A</th>
                            <th class="py-2 px-1.5 w-12 bg-slate-200 text-slate-800" title="Persentase Kehadiran">% H</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($kelasSiswaList as $index => $ks)
                            @php
                                $byDay = $matriksBulan[$ks->id] ?? [];
                                $rekap = $rekapTotalPerSiswa[$ks->id] ?? ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0, 'total_tidak_hadir' => 0];
                                $totalHariTercatat = $rekap['H'] + $rekap['S'] + $rekap['I'] + $rekap['A'];
                                $persenHadir = $totalHariTercatat > 0 ? round(($rekap['H'] / $totalHariTercatat) * 100) : 100;
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-2 px-1 text-center font-mono text-slate-600 border-r border-slate-200 sm:sticky sm:left-0 sm:z-10 bg-white">
                                    {{ $index + 1 }}
                                </td>
                                <td class="py-2 px-2.5 sm:px-3 text-left font-bold text-slate-900 border-r border-slate-200 sticky left-0 sm:left-8 z-10 bg-white truncate max-w-[135px] sm:max-w-[210px] shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                    {{ $ks->siswa->nama }}
                                </td>
                                @for($d = 1; $d <= $jumlahHariBulan; $d++)
                                    @php
                                        $colDate = \Carbon\Carbon::createFromDate($tahun, $bulan, $d);
                                        $isColSunday = $colDate->isSunday();
                                        $cell = $byDay[$d] ?? null;
                                        $st = $cell ? $cell['status'] : null;
                                        $ket = $cell ? $cell['keterangan'] : null;

                                        $cellClass = match ($st) {
                                            'H' => 'bg-emerald-500 text-white font-black',
                                            'S' => 'bg-amber-500 text-white font-black',
                                            'I' => 'bg-blue-500 text-white font-black',
                                            'A' => 'bg-rose-500 text-white font-black',
                                            default => $isColSunday ? 'bg-rose-50/50 text-rose-300' : 'text-slate-300',
                                        };
                                    @endphp
                                    <td class="py-1 px-0 border-r border-slate-200 {{ $cellClass }}"
                                        title="{{ $d }} {{ $tanggalObj->translatedFormat('F') }}: {{ $st ? ($st . ($ket ? " ({$ket})" : '')) : ($isColSunday ? 'Hari Libur' : 'Belum diisi') }}">
                                        {{ $st ?? ($isColSunday ? '•' : '-') }}
                                    </td>
                                @endfor
                                <td class="py-2 px-1 font-bold text-emerald-700 bg-emerald-50/40 border-r border-slate-200 font-mono">{{ $rekap['H'] }}</td>
                                <td class="py-2 px-1 font-bold text-amber-700 bg-amber-50/40 border-r border-slate-200 font-mono">{{ $rekap['S'] }}</td>
                                <td class="py-2 px-1 font-bold text-blue-700 bg-blue-50/40 border-r border-slate-200 font-mono">{{ $rekap['I'] }}</td>
                                <td class="py-2 px-1 font-bold text-rose-700 bg-rose-50/40 border-r border-slate-200 font-mono">{{ $rekap['A'] }}</td>
                                <td class="py-2 px-1 font-black text-slate-800 bg-slate-100 font-mono">{{ $persenHadir }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $jumlahHariBulan + 7 }}" class="py-8 text-center text-slate-600">
                                    Tidak ada data siswa pada rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs text-slate-600">
                    Format dokumen cetak resmi dapat diunduh melalui tombol <strong>Cetak &amp; Ujian</strong> di bagian atas.
                </span>
                <a href="{{ route('kelas.absensi-harian.cetak', ['kelas' => $kelas->id, 'tanggal' => $tanggal, 'mode' => 'bulanan', 'tipe' => $tipe]) }}"
                   target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-print"></i>
                    <span>Buka Lembar Rekap Bulanan (F4)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Data Presensi Tanggal Ini -->
    @if($canEditCurrent && $absenHariIni->isNotEmpty())
        <div id="modalKonfirmasiHapusAbsensi" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto shadow-2xl p-6 border border-slate-100">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 text-xl">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-base font-bold text-slate-900">Hapus Presensi Tanggal Ini?</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Anda akan menghapus catatan presensi <strong>{{ $namaTipe }}</strong> di <strong>{{ $labelKelas }}</strong> untuk tanggal <strong>{{ $tanggalObj->translatedFormat('d F Y') }}</strong> ({{ $absenHariIni->count() }} siswa).
                        </p>
                        <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 leading-relaxed font-medium">
                            Status kehadiran tanggal ini akan kembali menjadi <em>Belum Diisi</em>.
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modalKonfirmasiHapusAbsensi').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                        Batal
                    </button>
                    <form action="{{ route('kelas.absensi-harian.hapus-tanggal', $kelas->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                        <input type="hidden" name="tipe" value="{{ $tipe }}">
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Ya, Hapus Data Ini</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
    const CAN_EDIT_ABSENSI = {{ $canEditCurrent ? 'true' : 'false' }};
    const SALIN_SUMBER_MAP = @js($salinSumberMap ?? []);
    const STATUS_MAP = {
        'H': { bg: 'bg-emerald-600', text: 'text-white', sub: 'text-emerald-100', shadow: 'shadow-sm', shadowD: 'shadow-xs' },
        'S': { bg: 'bg-amber-500', text: 'text-white', sub: 'text-amber-100', shadow: 'shadow-sm', shadowD: 'shadow-xs' },
        'I': { bg: 'bg-blue-600', text: 'text-white', sub: 'text-blue-100', shadow: 'shadow-sm', shadowD: 'shadow-xs' },
        'A': { bg: 'bg-rose-600', text: 'text-white', sub: 'text-rose-100', shadow: 'shadow-sm', shadowD: 'shadow-xs' },
    };

    let absensiDirty = false;
    let absensiSubmitting = false;

    function markAbsensiDirty() {
        if (!CAN_EDIT_ABSENSI) return;
        absensiDirty = true;
        document.getElementById('unsavedBadgeDesktop')?.classList.remove('hidden');
        document.getElementById('savedBadgeDesktop')?.classList.add('hidden');
        document.getElementById('unsavedBadgeMobile')?.classList.remove('hidden');
    }

    function updateSummaryCards() {
        const inputs = document.querySelectorAll('.real-status-input');
        const total = inputs.length;
        let h = 0, s = 0, i = 0, a = 0, belum = 0;

        inputs.forEach(inp => {
            const val = (inp.value || '').trim().toUpperCase();
            if (val === 'H') h++;
            else if (val === 'S') s++;
            else if (val === 'I') i++;
            else if (val === 'A') a++;
            else belum++;
        });

        const persen = total > 0 ? Math.round((h / total) * 1000) / 10 : 0;
        const terisi = total - belum;

        const setEl = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };

        setEl('kpiTotal', total);
        setEl('kpiHadir', h);
        setEl('kpiPersenHadir', persen + '% hadir');
        setEl('kpiSakit', s);
        setEl('kpiIzin', i);
        setEl('kpiAlpa', a);
        setEl('kpiBelumDiisi', belum);
        setEl('kpiBelumSub', belum > 0 ? 'Menunggu dipilih' : 'Semua terisi');
        setEl('stickySummaryDesktop', `(${terisi}/${total} terisi)`);
        setEl('stickySummaryMobile', `${terisi}/${total} terisi`);

        const belumEl = document.getElementById('kpiBelumDiisi');
        if (belumEl) {
            belumEl.classList.toggle('text-amber-700', belum > 0);
            belumEl.classList.toggle('text-slate-600', belum === 0);
        }
    }

    function updateNoteVisibility(ksId, status) {
        const ketVal = (document.getElementById('keterangan_input_' + ksId)?.value || '').trim();
        const shouldShow = ['S', 'I', 'A'].includes(status) || ketVal !== '';

        ['d', 'm'].forEach(prefix => {
            const wrap = document.getElementById(`note_wrap_${prefix}_${ksId}`);
            const toggle = document.getElementById(`note_toggle_${prefix}_${ksId}`);
            if (wrap) wrap.classList.toggle('hidden', !shouldShow);
            if (toggle) toggle.classList.toggle('hidden', shouldShow);
        });
    }

    function bukaCatatan(ksId, prefix) {
        const wrap = document.getElementById(`note_wrap_${prefix}_${ksId}`);
        const toggle = document.getElementById(`note_toggle_${prefix}_${ksId}`);
        const inp = document.getElementById(`keterangan_${prefix}_${ksId}`);
        if (wrap) wrap.classList.remove('hidden');
        if (toggle) toggle.classList.add('hidden');
        if (inp) inp.focus();
    }

    function pilihStatus(ksId, status, options = {}) {
        if (!CAN_EDIT_ABSENSI) return;

        const hiddenInp = document.getElementById('status_input_' + ksId);
        if (hiddenInp) {
            hiddenInp.value = status;
        }

        ['H', 'S', 'I', 'A'].forEach(s => {
            const btnM = document.getElementById(`btn_m_${ksId}_${s}`);
            if (btnM) {
                btnM.classList.remove('bg-emerald-600', 'bg-amber-500', 'bg-blue-600', 'bg-rose-600', 'text-white', 'shadow-sm', 'bg-white', 'text-slate-700', 'hover:bg-slate-50');
                const subSpan = btnM.querySelector('.sub-label');
                if (subSpan) subSpan.classList.remove('text-emerald-100', 'text-amber-100', 'text-blue-100', 'text-rose-100', 'text-slate-500');

                if (s === status) {
                    btnM.classList.add(STATUS_MAP[s].bg, STATUS_MAP[s].text, STATUS_MAP[s].shadow);
                    if (subSpan) subSpan.classList.add(STATUS_MAP[s].sub);
                } else {
                    btnM.classList.add('bg-white', 'text-slate-700', 'hover:bg-slate-50');
                    if (subSpan) subSpan.classList.add('text-slate-500');
                }
            }

            const btnD = document.getElementById(`btn_d_${ksId}_${s}`);
            if (btnD) {
                btnD.classList.remove('bg-emerald-600', 'bg-amber-500', 'bg-blue-600', 'bg-rose-600', 'text-white', 'shadow-xs', 'bg-white', 'text-slate-700', 'hover:bg-slate-50', 'border', 'border-slate-200/80');
                if (s === status) {
                    btnD.classList.add(STATUS_MAP[s].bg, STATUS_MAP[s].text, STATUS_MAP[s].shadowD);
                } else {
                    btnD.classList.add('bg-white', 'text-slate-700', 'hover:bg-slate-50', 'border', 'border-slate-200/80');
                }
            }
        });

        updateNoteVisibility(ksId, status);

        if (!options.silent) {
            markAbsensiDirty();
            updateSummaryCards();
        }
    }

    function syncKeterangan(ksId, val) {
        const hiddenInp = document.getElementById('keterangan_input_' + ksId);
        if (hiddenInp) {
            hiddenInp.value = val;
        }
        const inpM = document.getElementById('keterangan_m_' + ksId);
        if (inpM && inpM !== document.activeElement) {
            inpM.value = val;
        }
        const inpD = document.getElementById('keterangan_d_' + ksId);
        if (inpD && inpD !== document.activeElement) {
            inpD.value = val;
        }
        markAbsensiDirty();
    }

    function setSemuaHadir() {
        if (!CAN_EDIT_ABSENSI) return;
        document.querySelectorAll('.real-status-input').forEach(inp => {
            const ksId = inp.getAttribute('data-ks-id');
            if (ksId) {
                pilihStatus(ksId, 'H', { silent: true });
            }
        });
        markAbsensiDirty();
        updateSummaryCards();
    }

    function salinDariSebelumnya() {
        if (!CAN_EDIT_ABSENSI || !SALIN_SUMBER_MAP) return;
        let applied = 0;
        document.querySelectorAll('.real-status-input').forEach(inp => {
            const ksId = inp.getAttribute('data-ks-id');
            const prev = ksId ? SALIN_SUMBER_MAP[ksId] : null;
            if (prev && prev.status) {
                syncKeterangan(ksId, prev.keterangan || '');
                pilihStatus(ksId, prev.status, { silent: true });
                applied++;
            }
        });
        if (applied > 0) {
            markAbsensiDirty();
            updateSummaryCards();
        }
    }

    function filterSiswaAbsensi(query) {
        const q = (query || '').trim().toLowerCase();
        const clearBtn = document.getElementById('btnClearSearchSiswa');
        if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);

        let visibleDesktop = 0;
        document.querySelectorAll('.absensi-row-desktop').forEach(row => {
            const match = !q || (row.dataset.search || '').includes(q);
            row.classList.toggle('hidden', !match);
            if (match) visibleDesktop++;
        });

        document.querySelectorAll('.absensi-row-mobile').forEach(card => {
            const match = !q || (card.dataset.search || '').includes(q);
            card.classList.toggle('hidden', !match);
        });

        const emptyRow = document.getElementById('rowEmptySearchAbsensi');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', visibleDesktop > 0 || document.querySelectorAll('.absensi-row-desktop').length === 0);
        }
    }

    function clearSearchSiswa() {
        const inp = document.getElementById('searchAbsensiSiswa');
        if (inp) {
            inp.value = '';
            filterSiswaAbsensi('');
            inp.focus();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('formAbsensiHarian');
        if (form) {
            form.addEventListener('submit', () => {
                absensiSubmitting = true;
            });
        }

        window.addEventListener('beforeunload', (e) => {
            if (absensiDirty && !absensiSubmitting) {
                e.preventDefault();
                e.returnValue = 'Ada perubahan absensi yang belum disimpan!';
            }
        });

        // Pintasan Keyboard: H/S/I/A pada baris aktif + otomatis lanjut ke baris berikutnya, Ctrl+S untuk simpan
        document.addEventListener('keydown', (e) => {
            if (!CAN_EDIT_ABSENSI) return;

            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                if (form) {
                    absensiSubmitting = true;
                    form.submit();
                }
                return;
            }

            const tag = (e.target?.tagName || '').toUpperCase();
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
                return;
            }

            const key = e.key.toUpperCase();
            if (!['H', 'S', 'I', 'A'].includes(key)) return;

            const activeRow = e.target?.closest?.('.absensi-row-desktop');
            if (!activeRow) return;

            e.preventDefault();
            const ksId = activeRow.dataset.ksId;
            if (ksId) {
                pilihStatus(ksId, key);
                const visibleRows = Array.from(document.querySelectorAll('.absensi-row-desktop:not(.hidden)'));
                const curPos = visibleRows.indexOf(activeRow);
                if (curPos >= 0 && curPos + 1 < visibleRows.length) {
                    visibleRows[curPos + 1].focus();
                }
            }
        });
    });
</script>
@endpush
@endsection
