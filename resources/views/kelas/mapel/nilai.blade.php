@extends('layouts.app')

@section('title', $tab === 'pembiasaan' ? 'Pembiasaan & Kehadiran - ' . $kelas->nama : 'Nilai ' . ($mapel->nama ?? 'Mapel') . ' - ' . $kelas->nama)

@section('content')
@php
    $pageTitleMap = [
        'pembiasaan' => 'Pembiasaan & Kehadiran (SIA)',
        'ekstrakurikuler' => 'Nilai Ekstrakurikuler',
        'sekaligus' => 'Isi Cepat Sekaligus (1 Nilai → Semua Komponen)',
        'formatif' => 'Input Nilai Formatif Bulanan',
        'sts' => 'Input Nilai STS (Tengah Semester)',
        'sas' => 'Input Nilai SAS (Akhir Semester)',
        'rapor' => 'Catatan Guru (Otomatis)',
        'mapel' => 'Rekap Nilai Rapor (Otomatis)',
    ];
    $pageTitle = $pageTitleMap[$tab] ?? $pageTitleMap['mapel'];

    $mapelSwitchTab = in_array($tab, ['sekaligus', 'formatif', 'sts', 'sas', 'rapor', 'mapel'], true) ? $tab : 'mapel';
    $isNonMapelTab = in_array($tab, ['pembiasaan', 'ekstrakurikuler'], true);
    $nilaiMapelItems = $allMapel->map(function ($m) use ($kelas, $mapel, $mapelSwitchTab, $isNonMapelTab, $tahun, $progressMapel, $totalSiswa) {
        $doneCount = $progressMapel[$m->id] ?? 0;
        $isCompleted = ($totalSiswa > 0 && $doneCount >= $totalSiswa);
        $kkmMapel = $kelas->getKkmForMapel($m);

        return [
            'id' => $m->id,
            'nama' => $m->nama,
            'url' => route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $m->id, 'tab' => $mapelSwitchTab, 'tahun' => $tahun]),
            'active' => ! $isNonMapelTab && $mapel && $m->id === $mapel->id,
            'badge' => $doneCount . '/' . $totalSiswa,
            'badge_title' => 'Progres terisi ' . $doneCount . ' dari ' . $totalSiswa . ' siswa',
            'badge_tone' => $isCompleted ? 'emerald' : ($doneCount > 0 ? 'amber' : 'slate'),
            'badge_completed' => $isCompleted,
            'sub_label' => 'KKM ' . $kkmMapel,
        ];
    })->all();
    $canManageKelas = auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id);
@endphp
<div class="space-y-3 pb-20">

    <!-- SHELL 3 LAPISAN: (1) HEADER + (2) TOOLBAR KONTEKS + (3) FILTER STATUS -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm divide-y divide-slate-100">

        <!-- LAPISAN 1: HEADER 1 BARIS (Judul + Info Guru/Panduan + Kelas + TP | Aksi Kanan) -->
        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('kelas.show', $kelas->id) }}"
                   class="w-8 h-8 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition flex items-center justify-center shrink-0"
                   title="Kembali ke Kelas">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0 text-xs">
                    <h1 class="text-sm sm:text-base font-black text-slate-900 tracking-tight">
                        {{ $pageTitle }}
                    </h1>

                    <!-- Ikon Info: Guru Pengampu, Wali Kelas, & Panduan Read-Only -->
                    <div class="relative inline-flex items-center"
                         :class="{ 'z-[60]': openInfo, 'z-auto': !openInfo }"
                         x-data="{ openInfo: false }"
                         @keydown.escape.window="openInfo = false"
                         @click.outside="openInfo = false">
                        <button type="button"
                                @click="openInfo = !openInfo"
                                :aria-expanded="openInfo.toString()"
                                aria-label="Informasi guru pengampu, wali kelas, dan panduan"
                                title="Info guru pengampu, wali kelas, &amp; panduan"
                                data-nilai-info-trigger
                                class="w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition flex items-center justify-center cursor-pointer">
                            <i class="fa-solid fa-circle-info text-xs"></i>
                        </button>

                        <div x-show="openInfo"
                             x-cloak
                             x-transition.opacity.duration.150ms
                             data-nilai-info-popover
                             class="fixed left-4 right-4 top-20 sm:absolute sm:left-0 sm:right-auto sm:top-full sm:mt-2 sm:w-80 bg-white rounded-2xl border border-slate-200 shadow-xl p-3.5 z-[60] text-xs space-y-2.5"
                             style="display: none;">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-[11px] font-bold text-slate-900">Informasi Rombel &amp; Alur Nilai</span>
                                <button type="button" @click="openInfo = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                </button>
                            </div>

                            <div class="space-y-1.5 text-[11px] text-slate-600">
                                @if(! $isNonMapelTab)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 flex items-center gap-1.5">
                                            <i class="fa-solid fa-chalkboard-user w-3.5 text-center"></i>
                                            Guru Pengampu
                                        </span>
                                        <strong class="text-slate-800 text-right">{{ $guruPengampu ? $guruPengampu->nama : ($kelas->nama_wali ?? 'Belum ditentukan') }}</strong>
                                    </div>
                                @endif
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400 flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-tie w-3.5 text-center"></i>
                                        Wali Kelas
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <strong class="text-slate-800">{{ $kelas->nama_wali }}</strong>
                                        @if($canManageKelas)
                                            <button type="button"
                                                    @click="openInfo = false; document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                                    class="px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition cursor-pointer"
                                                    title="Ubah Nama atau NIP Wali Kelas">
                                                Edit
                                            </button>
                                        @endif
                                    </span>
                                </div>
                            </div>

                            @if($tab === 'mapel')
                                <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 leading-relaxed">
                                    Tampilan ini bersifat <strong class="text-slate-700">rekap otomatis</strong> (tidak diketik langsung di tabel). Nilai Formatif ({{ $bobotFormatif }}%) menggabungkan rata-rata <strong class="text-slate-700">Tugas Harian</strong> &amp; <strong class="text-slate-700">Ulangan Bulanan</strong> + STS ({{ $bobotUts }}%) + SAS ({{ $bobotUas }}%). Pilih tab langkah di atas atau tombol <strong class="text-slate-700">Input Nilai &#9662;</strong> untuk mengisi nilai.
                                </div>
                            @elseif($tab === 'pembiasaan')
                                <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500 leading-relaxed">
                                    Catatan kehadiran (SIA) dan karakter pembiasaan terhubung otomatis ke rapor siswa.
                                </div>
                            @endif
                        </div>
                    </div>

                    @if(isset($kelasList) && $kelasList->count() > 1)
                        <div class="relative inline-block text-left"
                             :class="{ 'z-[60]': open, 'z-auto': !open }"
                             x-data="{
                                 open: false,
                                 id: 'dropdown_ganti_kelas',
                                 toggle() {
                                     this.open = !this.open;
                                     if (this.open) {
                                         window.dispatchEvent(new CustomEvent('close-dropdowns', { detail: { except: this.id } }));
                                     }
                                 }
                             }"
                             @close-dropdowns.window="if ($event.detail.except !== id) open = false"
                             @keydown.escape.window="open = false"
                             @click.outside="open = false">
                            <button type="button" @click="toggle()" aria-label="Ganti Kelas"
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-slate-100 hover:bg-slate-200/80 text-slate-800 border border-slate-200/90 transition cursor-pointer">
                                <span>{{ $kelas->nama }}</span>
                                <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition-transform duration-150" :class="{ 'rotate-180': open }"></i>
                            </button>

                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                 class="absolute left-0 mt-1.5 w-48 bg-white rounded-xl shadow-xl border border-slate-200/90 py-1.5 z-[60]"
                                 style="display: none;">
                                <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 mb-1">
                                    Pindah Kelas
                                </div>
                                <div class="max-h-60 overflow-y-auto px-1 space-y-0.5">
                                    @foreach($kelasList as $kOpt)
                                        @php $isActiveKelas = $kOpt->id === $kelas->id; @endphp
                                        <a href="{{ route('kelas.input-nilai', ['kelas' => $kOpt->id, 'mapel_id' => $mapel->id ?? null, 'tab' => $tab, 'tahun' => $tahun]) }}"
                                           class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition {{ $isActiveKelas ? 'bg-slate-100 text-slate-950 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                                            <span class="flex items-center gap-2">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $isActiveKelas ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                                                <span>{{ $kOpt->nama }}</span>
                                            </span>
                                            @if($isActiveKelas)
                                                <i class="fa-solid fa-check text-emerald-600 text-[10px]"></i>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                            {{ $kelas->nama }}
                        </span>
                    @endif

                    <span class="text-slate-300">&middot;</span>
                    <span class="font-medium text-slate-500">
                        {{ $tahunAjaran->nama_lengkap ?? ('Semester ' . ucfirst($semester) . ' · TP ' . $tahun) }}
                    </span>

                    @if($isAnyLocked)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            <i class="fa-solid fa-lock text-[9px] text-slate-500"></i> Terkunci
                        </span>
                    @endif
                </div>
            </div>

            <!-- Tombol Aksi Kanan: Cetak (Netral), Lainnya (Netral), Input Nilai (Utama - Hijau) -->
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                @include('partials.dropdown_cetak_menu', [
                    'label' => 'Cetak',
                    'buttonClass' => 'px-3 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 transition flex items-center gap-1.5 cursor-pointer',
                ])

                <!-- DROPDOWN "⋯ LAINNYA" -->
                <div class="dropdown relative inline-block text-left"
                     :class="{ 'z-[60]': open, 'z-auto': !open }"
                     x-data="{
                         open: false,
                         alignRight: true,
                         id: 'dropdown_alat_bantu',
                         toggle() {
                             this.open = !this.open;
                             if (this.open) {
                                 this.alignRight = this.$el.getBoundingClientRect().right >= 304;
                                 window.dispatchEvent(new CustomEvent('close-dropdowns', { detail: { except: this.id } }));
                             }
                         }
                     }"
                     @close-dropdowns.window="if ($event.detail.except !== id) open = false"
                     @keydown.escape.window="open = false"
                     @click.outside="open = false">
                    <button type="button" @click="toggle()"
                            title="Menu &amp; Alat Bantu"
                            class="px-3 py-2 rounded-xl text-xs font-bold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-ellipsis text-slate-500"></i>
                        <span class="hidden sm:inline">Lainnya</span>
                        <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition-transform" :class="{ 'rotate-180': open }"></i>
                    </button>

                    <!-- Backdrop Gelap di Layar HP (<= 640px) -->
                    <div x-show="open"
                         x-transition:enter="transition-opacity ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition-opacity ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         @click="open = false"
                         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[55] sm:hidden"
                         style="display: none;"></div>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                         x-transition:enter-end="translate-y-0 sm:opacity-100 sm:scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="translate-y-0 sm:opacity-100 sm:scale-100"
                         x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                         :class="alignRight ? 'sm:right-0 sm:left-auto' : 'sm:left-0 sm:right-auto'"
                         class="dropdown-menu absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 z-[60] divide-y divide-slate-100 max-h-[70vh] sm:max-h-[80vh] overflow-y-auto scrollbar-thin"
                         style="display: none;">

                        <!-- Mobile Header & Drag Handle -->
                        <div class="sm:hidden px-4 pt-2.5 pb-2 border-b border-slate-100 bg-slate-50/80">
                            <div class="w-10 h-1 bg-slate-300 rounded-full mx-auto mb-2"></div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                                    <i class="fa-solid fa-ellipsis text-slate-600"></i>
                                    <span>Menu &amp; Alat Bantu</span>
                                </span>
                                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                                    <i class="fa-solid fa-xmark text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Grup 1: Impor & Template Excel/PDF -->
                        <div class="py-1">
                            <div class="px-3.5 py-1 text-[10px] font-black uppercase text-slate-400 bg-slate-50 tracking-wider">
                                Impor &amp; Template Excel
                            </div>
                            <button type="button" @click="open = false; document.getElementById('modalImportNilai').classList.remove('hidden')"
                                    class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 transition cursor-pointer">
                                <i class="fa-solid fa-file-arrow-up text-emerald-600 w-4 text-center"></i>
                                <span>Impor Nilai (Excel / PDF)</span>
                            </button>
                            <a href="{{ route('nilai.template.excel', ['kelas' => $kelas->id, 'mode' => 'mapel', 'mapel_id' => $mapel ? $mapel->id : null, 'periode' => ($semester === 'genap' ? 'sas' : 'sts')]) }}"
                               class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-emerald-700 transition">
                                <i class="fa-solid fa-file-excel text-emerald-600 w-4 text-center"></i>
                                <span>Unduh Template Mapel Ini (.xlsx)</span>
                            </a>
                            <a href="{{ route('nilai.template.excel', ['kelas' => $kelas->id, 'mode' => 'semua', 'periode' => ($semester === 'genap' ? 'sas' : 'sts')]) }}"
                               class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-emerald-700 transition">
                                <i class="fa-solid fa-table-list text-slate-500 w-4 text-center"></i>
                                <span>Unduh Template Semua Mapel</span>
                            </a>
                            <a href="{{ route('kelas.sia-pembiasaan.template', ['kelas' => $kelas->id, 'format' => 'xlsx']) }}"
                               class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition">
                                <i class="fa-solid fa-star text-slate-400 w-4 text-center"></i>
                                <span>Unduh Template Pembiasaan (SIA)</span>
                            </a>
                        </div>

                        <!-- Grup 2: Pengaturan KKM & Reset Nilai -->
                        @if($canManageKelas)
                            <div class="py-1">
                                <div class="px-3.5 py-1 text-[10px] font-black uppercase text-slate-400 bg-slate-50 tracking-wider">
                                    Pengaturan &amp; Reset
                                </div>
                                <button type="button" @click="open = false; document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                    <i class="fa-solid fa-user-pen text-slate-500 w-4 text-center"></i>
                                    <span>Edit Wali Kelas &amp; NIP</span>
                                </button>
                                <button type="button" @click="open = false; document.getElementById('modalEditKkmKelas').classList.remove('hidden')"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                    <i class="fa-solid fa-sliders text-slate-500 w-4 text-center"></i>
                                    <span>Atur KKM Mandiri Rombel</span>
                                </button>
                                <button type="button" @click="open = false; document.getElementById('modalKosongkanNilai').classList.remove('hidden')"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition cursor-pointer">
                                    <i class="fa-solid fa-trash-can text-rose-600 w-4 text-center"></i>
                                    <span>Kosongkan / Reset Nilai</span>
                                </button>
                            </div>
                        @endif

                        <!-- Grup 4: Kunci Nilai Rapor -->
                        <div class="py-1">
                            @if($isAnyLocked)
                                @if(auth()->user()->isAdmin())
                                    <form action="{{ route('kelas.mapel.nilai.buka-kunci', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" onsubmit="return confirm('Buka kunci nilai rapor mata pelajaran ini?')">
                                        @csrf
                                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                                        <input type="hidden" name="semester" value="{{ $semester }}">
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                            <i class="fa-solid fa-lock-open text-slate-500 w-4 text-center"></i>
                                            <span>Buka Kunci Nilai Rapor</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <form action="{{ route('kelas.mapel.nilai.kunci', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" onsubmit="return confirm('Kunci nilai rapor mata pelajaran ini?')">
                                    @csrf
                                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                                    <input type="hidden" name="semester" value="{{ $semester }}">
                                    <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                        <i class="fa-solid fa-lock text-slate-500 w-4 text-center"></i>
                                        <span>Kunci Nilai Rapor</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- SATU-SATUNYA TOMBOL AKSI UTAMA (HIJAU) -->
                @include('kelas.mapel.partials.input_nilai_dropdown', ['activeMode' => $tab])
            </div>
        </div>

        <!-- BAR TAB LANGKAH PENGISIAN NILAI (TERLIHAT LANGSUNG TANPA HARUS BUKA DROPDOWN) -->
        <nav aria-label="Langkah Pengisian Nilai" data-nilai-step-tabs class="px-4 py-2 bg-white overflow-x-auto scrollbar-thin">
            <div class="flex items-center gap-1.5 min-w-max text-xs">
                @if($mapel)
                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-bold transition inline-flex items-center gap-1.5 border {{ $tab === 'mapel' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200/80' }}">
                        <i class="fa-solid fa-table-list text-[11px] {{ $tab === 'mapel' ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                        <span>Rekap Rapor</span>
                    </a>

                    @if(! auth()->user()->isKepsek() && ! $isAnyLocked)
                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sekaligus', 'tahun' => $tahun]) }}"
                           class="px-3 py-1.5 rounded-xl font-bold transition inline-flex items-center gap-1.5 border {{ $tab === 'sekaligus' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-emerald-50/70 hover:bg-emerald-100 text-emerald-800 border-emerald-200' }}"
                           title="Isi 1 nilai per siswa agar otomatis mengisi Formatif, STS, dan SAS sekaligus">
                            <i class="fa-solid fa-bolt text-[10px]"></i>
                            <span>Isi Cepat</span>
                        </a>
                    @endif

                    <span class="h-4 w-px bg-slate-200 mx-0.5" aria-hidden="true"></span>

                    <a href="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80"
                       title="Input nilai tugas / penilaian harian (TP)">
                        <span class="w-4 h-4 rounded bg-emerald-100 text-emerald-700 text-[10px] font-black inline-flex items-center justify-center">1</span>
                        <span>Harian</span>
                    </a>

                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'formatif' ? 'bg-blue-600 text-white border-blue-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
                       title="Input nilai formatif per bulan">
                        <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $tab === 'formatif' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-700' }}">2</span>
                        <span>Bulanan</span>
                    </a>

                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'sts' ? 'bg-amber-500 text-slate-950 border-amber-500 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
                       title="Input nilai Sumatif Tengah Semester (STS)">
                        <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $tab === 'sts' ? 'bg-slate-950/15 text-slate-950' : 'bg-amber-100 text-amber-800' }}">3</span>
                        <span>STS</span>
                    </a>

                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sas', 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'sas' ? 'bg-indigo-600 text-white border-indigo-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
                       title="Input nilai Sumatif Akhir Semester (SAS)">
                        <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $tab === 'sas' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-700' }}">4</span>
                        <span>SAS</span>
                    </a>

                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'rapor', 'tahun' => $tahun]) }}"
                       class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'rapor' ? 'bg-indigo-600 text-white border-indigo-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
                       title="Lihat atau sunting catatan capaian guru">
                        <i class="fa-solid fa-wand-magic-sparkles text-[10px] {{ $tab === 'rapor' ? 'text-white' : 'text-indigo-500' }}"></i>
                        <span>Catatan Guru</span>
                    </a>

                    <span class="h-4 w-px bg-slate-200 mx-0.5" aria-hidden="true"></span>
                @endif

                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'pembiasaan', 'tahun' => $tahun]) }}"
                   class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'pembiasaan' ? 'bg-slate-900 text-white border-slate-900 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}">
                    <i class="fa-solid fa-star-half-stroke text-[10px] {{ $tab === 'pembiasaan' ? 'text-amber-400' : 'text-amber-500' }}"></i>
                    <span>Pembiasaan &amp; Kehadiran</span>
                    <span class="font-mono text-[10px] tabular-nums {{ $tab === 'pembiasaan' ? 'text-slate-300' : 'text-slate-400' }}">{{ $countPembiasaan }}/{{ $totalSiswa }}</span>
                </a>

                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'ekstrakurikuler', 'tahun' => $tahun]) }}"
                   class="px-3 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $tab === 'ekstrakurikuler' ? 'bg-slate-900 text-white border-slate-900 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}">
                    <i class="fa-solid fa-campground text-[10px] {{ $tab === 'ekstrakurikuler' ? 'text-emerald-400' : 'text-teal-600' }}"></i>
                    <span>Ekstrakurikuler</span>
                    @if(isset($countEkskulSiswa) && $kelasSiswaList->count() > 0)
                        <span class="font-mono text-[10px] tabular-nums {{ $tab === 'ekstrakurikuler' ? 'text-slate-300' : 'text-slate-400' }}">{{ $countEkskulSiswa }}/{{ $kelasSiswaList->count() }}</span>
                    @endif
                </a>
            </div>
        </nav>

        <!-- LAPISAN 2: TOOLBAR 1 BARIS (Mapel + KKM + Bobot Jelas) -->
        <div class="px-4 py-2.5 bg-slate-50/60 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs {{ $tab !== 'mapel' ? 'rounded-b-2xl' : '' }}">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2 min-w-0">
                @include('partials.mapel_dropdown', [
                    'items' => $nilaiMapelItems,
                    'labelPrefix' => 'Mapel:',
                    'placeholder' => 'Pilih Mata Pelajaran',
                    'accent' => 'slate',
                    'align' => 'left',
                ])

                @if(! $isNonMapelTab)
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-medium text-slate-500 tabular-nums" data-nilai-meta-inline>
                        @if($canManageKelas)
                            <button type="button"
                                    onclick="document.getElementById('modalEditKkmKelas').classList.remove('hidden')"
                                    title="Klik untuk ubah KKM rombel ini"
                                    class="inline-flex items-center gap-1 hover:text-slate-900 transition cursor-pointer group">
                                <span>KKM <strong class="font-bold text-slate-700 font-mono group-hover:text-slate-950">{{ $kkm }}</strong></span>
                                <i class="fa-solid fa-pen text-[9px] text-slate-400 group-hover:text-slate-700"></i>
                            </button>
                        @else
                            <span>KKM <strong class="font-bold text-slate-700 font-mono">{{ $kkm }}</strong></span>
                        @endif

                        <span class="text-slate-300">&middot;</span>

                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('sekolah.edit') }}#bobot_formatif"
                               title="Proporsi bobot: Formatif {{ $bobotFormatif }}%, STS {{ $bobotUts }}%, SAS {{ $bobotUas }}% — klik untuk ubah"
                               class="inline-flex items-center gap-1 hover:text-slate-900 transition group">
                                <span>Bobot: <strong class="font-bold text-slate-700 font-mono group-hover:text-slate-950">Formatif {{ $bobotFormatif }}% · STS {{ $bobotUts }}% · SAS {{ $bobotUas }}%</strong></span>
                                <i class="fa-solid fa-sliders text-[9px] text-slate-400 group-hover:text-slate-700"></i>
                            </a>
                        @else
                            <span title="Proporsi bobot nilai rapor">
                                Bobot: <strong class="font-bold text-slate-700 font-mono">Formatif {{ $bobotFormatif }}% · STS {{ $bobotUts }}% · SAS {{ $bobotUas }}%</strong>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if($tab === 'mapel')
            <!-- LAPISAN 3: FILTER STATUS 1 BARIS (Semua / Belum / Lengkap | Ringkasan Formatif · STS · SAS) -->
            <div class="px-4 py-2 bg-white rounded-b-2xl flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs"
                 aria-label="Kelengkapan Nilai Siswa"
                 data-nilai-filter-bar>
                <span class="sr-only">
                    Kelengkapan Nilai Siswa: {{ $countBelumLengkap > 0 ? $countBelumLengkap . ' Belum Lengkap' : 'Semua Lengkap' }}
                </span>

                <!-- Segmented Filter Status -->
                <div class="inline-flex items-center gap-0.5 bg-slate-100 p-0.5 rounded-lg border border-slate-200/80 text-[11px] font-semibold">
                    <button type="button" onclick="setFilterKelengkapan('semua')" id="btnFilterSemua"
                            class="filter-pill-btn px-2.5 py-1 rounded-md transition-all shadow-xs bg-white text-slate-900 font-bold cursor-pointer">
                        <span>Semua</span>
                        <span class="ml-1 font-mono text-[10px] text-slate-500 tabular-nums" id="badgeFilterSemua">{{ $totalSiswa }}</span>
                    </button>

                    <button type="button" onclick="setFilterKelengkapan('belum')" id="btnFilterBelum"
                            title="Tampilkan siswa Belum Lengkap"
                            class="filter-pill-btn px-2.5 py-1 rounded-md transition-all text-slate-600 hover:text-slate-900 hover:bg-white/60 cursor-pointer">
                        <span>Belum</span>
                        <span class="ml-1 font-mono text-[10px] text-slate-500 tabular-nums" id="badgeFilterBelum">{{ $countBelumLengkap }}</span>
                    </button>

                    <button type="button" onclick="setFilterKelengkapan('lengkap')" id="btnFilterLengkap"
                            title="Tampilkan siswa Lengkap"
                            class="filter-pill-btn px-2.5 py-1 rounded-md transition-all text-slate-600 hover:text-slate-900 hover:bg-white/60 cursor-pointer">
                        <span>Lengkap</span>
                        <span class="ml-1 font-mono text-[10px] text-slate-500 tabular-nums" id="badgeFilterLengkap">{{ $countLengkap }}</span>
                    </button>
                </div>

                <!-- Ringkasan Komponen (Teks Kecil Satu Baris, Klik untuk Langsung Input) -->
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-medium text-slate-500 tabular-nums" data-nilai-component-summary>
                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                       class="hover:text-slate-900 transition"
                       title="Buka input Formatif Bulanan">
                        Formatif <strong class="font-bold text-slate-700 font-mono">{{ $countFormatifFilled ?? 0 }}/{{ $totalSiswa }}</strong>
                    </a>
                    <span class="text-slate-300">&middot;</span>
                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun]) }}"
                       class="hover:text-slate-900 transition"
                       title="Buka input Nilai STS">
                        STS <strong class="font-bold text-slate-700 font-mono" id="statStsFilled">{{ $countStsFilled ?? 0 }}/{{ $totalSiswa }}</strong>
                    </a>
                    <span class="text-slate-300">&middot;</span>
                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sas', 'tahun' => $tahun]) }}"
                       class="hover:text-slate-900 transition"
                       title="Buka input Nilai SAS">
                        SAS <strong class="font-bold text-slate-700 font-mono" id="statSasFilled">{{ $countSasFilled ?? 0 }}/{{ $totalSiswa }}</strong>
                    </a>
                    @if(! auth()->user()->isKepsek() && ! $isAnyLocked)
                        <span class="text-slate-300">&middot;</span>
                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sekaligus', 'tahun' => $tahun]) }}"
                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] transition"
                           title="Isi 1 nilai per siswa agar otomatis terisi ke Formatif Harian, Bulanan, STS, dan SAS sekaligus">
                            <i class="fa-solid fa-bolt text-[9px]"></i>
                            <span>Isi Sekaligus</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @if(auth()->user()->isKepsek())
        <div class="px-3.5 py-2 rounded-xl bg-slate-100 border border-slate-200/90 text-slate-700 text-xs flex items-center gap-2">
            <i class="fa-solid fa-eye text-slate-500 text-[11px] shrink-0"></i>
            <span><strong class="text-slate-900">Mode Pantau Kepala Sekolah (Read-Only)</strong> &mdash; Memantau seluruh kelas, mata pelajaran, dan progres guru tanpa mengubah data nilai.</span>
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- TAB 1: LEMBAR NILAI RAPOR (READ-ONLY — TIDAK ADA KOLOM YANG BISA DIKETIK)                 -->
    <!-- ========================================================================================= -->
    @if($tab === 'mapel')
        <div class="space-y-3">
            @if(! auth()->user()->isKepsek() && ! $isAnyLocked && $mapel)
                <!-- Petunjuk Singkat Ramah Guru: Rekap Otomatis & Tombol Mulai Isi -->
                <div data-rekap-guide-banner
                     class="bg-emerald-50/70 border border-emerald-200/90 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-emerald-950">
                    <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-circle-info text-xs"></i>
                        </span>
                        <p class="leading-relaxed">
                            <strong class="font-bold">Tampilan Rekap Otomatis</strong> &mdash; Nilai di tabel bawah dihitung otomatis (tidak perlu diketik di sini). Untuk mengisi atau mengubah nilai, klik tab di atas atau pilih cara pengisian:
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sekaligus', 'tahun' => $tahun]) }}"
                           class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-2xs transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-bolt text-[10px]"></i>
                            <span>Mulai Isi Cepat</span>
                        </a>
                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                           class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold text-xs transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-pen text-[10px] text-blue-600"></i>
                            <span>Isi Per Tahap</span>
                        </a>
                    </div>
                </div>
            @endif

            <!-- TABEL READ-ONLY LEMBAR NILAI RAPOR -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden relative z-0">
                <div class="overflow-x-auto max-h-[70vh]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="py-2.5 px-3 w-12 text-center border-r border-slate-200/80">No</th>
                                <th class="py-2.5 px-3 sm:px-4 min-w-[140px] max-w-[175px] sm:min-w-[220px] sm:max-w-none sticky left-0 z-20 bg-slate-50 border-r border-slate-200/80 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Nama Peserta Didik</th>
                                <th class="py-2.5 px-3 w-32 text-center border-r border-slate-200/80 whitespace-nowrap" title="Nilai Formatif otomatis dari rata-rata penilaian harian &amp; bulanan">
                                    Formatif ({{ $bobotFormatif }}%)
                                </th>
                                <th class="py-2.5 px-3 w-28 text-center border-r border-slate-200/80 whitespace-nowrap" title="Sumatif Tengah Semester">
                                    STS ({{ $bobotUts }}%)
                                </th>
                                <th class="py-2.5 px-3 w-28 text-center border-r border-slate-200/80 whitespace-nowrap" title="Sumatif Akhir Semester">
                                    SAS ({{ $bobotUas }}%)
                                </th>
                                <th class="py-2.5 px-3 w-28 text-center border-r border-slate-200/80 whitespace-nowrap bg-emerald-50/40 text-emerald-900" title="Nilai Rapor dihitung otomatis setelah seluruh komponen lengkap">
                                    Nilai Rapor
                                </th>
                                <th class="py-2.5 px-3 w-24 text-center border-r border-slate-200/80 whitespace-nowrap bg-emerald-50/40 text-emerald-900" title="Predikat (A/B/C/D) ditentukan otomatis setelah Nilai Rapor lengkap">
                                    Predikat
                                </th>
                                <th class="py-2.5 px-4 min-w-[200px] text-left whitespace-nowrap" title="Ringkasan capaian pembelajaran siswa (otomatis)">
                                    Catatan Guru
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($kelasSiswaList as $idx => $ks)
                                @php
                                    $d = $siswaData[$ks->id] ?? null;
                                    $valFmt = $d['rataFormatif'] ?? null;
                                    $valUts = $d['nilaiUts'] ?? null;
                                    $valUas = $d['nilaiUas'] ?? null;
                                    $valRap = $d['nilaiRapor'] ?? null;
                                    $pred = $d['predikat'] ?? null;
                                    $catatan = trim((string) ($d['catatan'] ?? ''));
                                    $hasCatatan = $catatan !== '';
                                    $isComplete = (bool) ($d['isLengkap'] ?? false);
                                    $butuhFmt = $bobotFormatif > 0 && $valFmt === null;
                                    $butuhSts = $bobotUts > 0 && $valUts === null;
                                    $butuhSas = $bobotUas > 0 && $valUas === null;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition student-grade-row" id="row_student_{{ $ks->id }}" data-ks-id="{{ $ks->id }}" data-complete="{{ $isComplete ? 'true' : 'false' }}">
                                    <td class="py-3 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                        {{ $idx + 1 }}
                                    </td>

                                    <!-- Nama Siswa & Badge Kelengkapan yang Bisa Diklik -->
                                    <td class="py-3 px-3 sm:px-4 border-r border-slate-200 sticky left-0 z-10 bg-white max-w-[175px] sm:max-w-none shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                        <div class="flex items-center justify-between gap-1.5 sm:gap-2">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm truncate sm:whitespace-normal" title="{{ $ks->siswa->nama }}">{{ $ks->siswa->nama }}</div>
                                            <div id="badge_status_{{ $ks->id }}" class="shrink-0">
                                                @if($isComplete)
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Semua komponen nilai sudah lengkap">
                                                        <i class="fa-solid fa-circle-check text-[9px]"></i> Lengkap
                                                    </span>
                                                @elseif($butuhFmt && $butuhSts && $butuhSas)
                                                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun, 'focus_ks' => $ks->id]) }}#row_formatif_{{ $ks->id }}"
                                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition"
                                                       title="Klik untuk mengisi nilai mulai dari Formatif Bulanan">
                                                        <i class="fa-solid fa-clock text-[9px]"></i> Belum Lengkap
                                                    </a>
                                                @elseif($butuhFmt)
                                                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun, 'focus_ks' => $ks->id]) }}#row_formatif_{{ $ks->id }}"
                                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-300 transition"
                                                       title="Klik langsung untuk mengisi Formatif Bulanan siswa ini">
                                                        <i class="fa-solid fa-pen text-[9px]"></i> Perlu Formatif
                                                    </a>
                                                @elseif($butuhSts && $butuhSas)
                                                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun, 'focus_ks' => $ks->id]) }}#row_sts_{{ $ks->id }}"
                                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition"
                                                       title="Klik untuk mengisi STS terlebih dahulu">
                                                        <i class="fa-solid fa-clock text-[9px]"></i> Belum STS &amp; SAS
                                                    </a>
                                                @elseif($butuhSts)
                                                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun, 'focus_ks' => $ks->id]) }}#row_sts_{{ $ks->id }}"
                                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition"
                                                       title="Klik langsung ke Form STS untuk mengisi nilai siswa ini">
                                                        <i class="fa-solid fa-pen text-[9px]"></i> Perlu STS
                                                    </a>
                                                @else
                                                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sas', 'tahun' => $tahun, 'focus_ks' => $ks->id]) }}#row_sas_{{ $ks->id }}"
                                                       class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-300 transition"
                                                       title="Klik langsung ke Form SAS untuk mengisi nilai siswa ini">
                                                        <i class="fa-solid fa-pen text-[9px]"></i> Perlu SAS
                                                    </a>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                            NIS: {{ $ks->siswa->nis ?? '-' }} &bull; NISN: {{ $ks->siswa->nisn ?? '-' }}
                                        </div>
                                    </td>

                                    <!-- Formatif (Read-Only) -->
                                    <td class="py-3 px-3 text-center border-r border-slate-200 bg-slate-50/50">
                                        @if($valFmt !== null)
                                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs {{ $valFmt < $kkm ? 'text-rose-700 bg-rose-50 border border-rose-200' : 'text-slate-800 bg-slate-100 border border-slate-200' }}">
                                                {{ \App\Services\HitungNilaiService::formatAngka($valFmt) }}
                                            </span>
                                        @else
                                            <span class="font-mono text-slate-400 font-bold">–</span>
                                        @endif
                                    </td>

                                    <!-- STS (Read-Only) -->
                                    <td class="py-3 px-3 text-center border-r border-slate-200 bg-amber-50/20">
                                        @if($valUts !== null)
                                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs {{ $valUts < $kkm ? 'text-rose-700 bg-rose-50 border border-rose-200' : 'text-amber-950 bg-amber-50 border border-amber-200' }}">
                                                {{ \App\Services\HitungNilaiService::formatAngka($valUts) }}
                                            </span>
                                        @else
                                            <span class="font-mono text-slate-400 font-bold">–</span>
                                        @endif
                                    </td>

                                    <!-- SAS (Read-Only) -->
                                    <td class="py-3 px-3 text-center border-r border-slate-200 bg-blue-50/20">
                                        @if($valUas !== null)
                                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs {{ $valUas < $kkm ? 'text-rose-700 bg-rose-50 border border-rose-200' : 'text-blue-950 bg-blue-50 border border-blue-200' }}">
                                                {{ \App\Services\HitungNilaiService::formatAngka($valUas) }}
                                            </span>
                                        @else
                                            <span class="font-mono text-slate-400 font-bold">–</span>
                                        @endif
                                    </td>

                                    <!-- Nilai Rapor (Hanya Tampil Jika Komponen Lengkap, Jika Belum = –) -->
                                    <td class="py-3 px-3 text-center border-r border-slate-200 bg-emerald-50/30">
                                        @if($valRap !== null)
                                            <span id="rapor_val_{{ $ks->id }}" class="font-mono font-black text-sm px-2.5 py-1 rounded-lg {{ $valRap < $kkm ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">{{ \App\Services\HitungNilaiService::formatAngka($valRap) }}</span>
                                        @else
                                            <span id="rapor_val_{{ $ks->id }}" class="font-mono font-black text-sm text-slate-400" title="Menunggu komponen lengkap">–</span>
                                        @endif
                                    </td>

                                    <!-- Predikat (Hanya Tampil Jika Komponen Lengkap, Jika Belum = –) -->
                                    <td class="py-3 px-3 text-center border-r border-slate-200 bg-emerald-50/30">
                                        @php
                                            $badgeColors = [
                                                'A' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                                                'B' => 'bg-blue-100 text-blue-800 border-blue-300',
                                                'C' => 'bg-amber-100 text-amber-800 border-amber-300',
                                                'D' => 'bg-rose-100 text-rose-800 border-rose-300',
                                            ];
                                            $cls = ($valRap !== null && $pred) ? ($badgeColors[$pred] ?? 'bg-slate-100 text-slate-700') : '';
                                        @endphp
                                        @if($valRap !== null && $pred)
                                            <span id="predikat_badge_{{ $ks->id }}" class="inline-block px-2.5 py-0.5 rounded-md font-mono font-black text-xs border {{ $cls }}">{{ $pred }}</span>
                                        @else
                                            <span id="predikat_badge_{{ $ks->id }}" class="text-slate-400 font-bold">–</span>
                                        @endif
                                    </td>

                                    <!-- Catatan Guru (Read-Only Preview Otomatis) -->
                                    <td class="py-3 px-4 text-left">
                                        @if($hasCatatan)
                                            <p class="text-[11px] text-slate-700 line-clamp-2 leading-snug" title="{{ $catatan }}">
                                                {{ \Illuminate\Support\Str::limit($catatan, 85) }}
                                            </p>
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                                    <i class="fa-solid fa-wand-magic-sparkles text-[8px]"></i> Otomatis{{ $pred ? ' (' . $pred . ')' : '' }}
                                                </span>
                                            </div>
                                        @else
                                            <span class="text-slate-400 text-xs font-bold">–</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 text-center text-slate-400">
                                        Belum ada data siswa terdaftar pada kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="rowEmptyFilter" style="display: none;">
                                <td colspan="8" class="py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <i class="fa-solid fa-filter-circle-xmark text-3xl text-slate-300 mb-2"></i>
                                        <p class="font-bold text-slate-700 text-sm">Tidak ada siswa pada kategori filter ini</p>
                                        <p class="text-xs text-slate-400 mt-0.5">Semua data siswa pada filter yang dipilih tidak ditemukan.</p>
                                        <button type="button" onclick="setFilterKelengkapan('semua')" class="mt-3 px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                            Tampilkan Semua Siswa
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- FORM STS & FORM SAS TERPISAH                                                              -->
    <!-- ========================================================================================= -->
    @if($tab === 'sekaligus')
        <div class="relative z-0">
            @include('kelas.mapel.partials.form_isi_sekaligus')
        </div>
    @endif

    @if($tab === 'sts')
        <div class="relative z-0">
            @include('kelas.mapel.partials.form_sts_sas', ['mode' => 'sts'])
        </div>
    @endif

    @if($tab === 'sas')
        <div class="relative z-0">
            @include('kelas.mapel.partials.form_sts_sas', ['mode' => 'sas'])
        </div>
    @endif

    @if($tab === 'rapor')
        <div class="relative z-0">
            @include('kelas.mapel.partials.form_catatan_rapor')
        </div>
    @endif

    @if($tab === 'ekstrakurikuler')
        <div class="relative z-0">
            @include('kelas.mapel.partials.form_ekstrakurikuler')
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- TAB 2: PEMBIASAAN & KEHADIRAN (SIA) PADA HALAMAN YANG SAMA                                -->
    <!-- ========================================================================================= -->
    @if($tab === 'pembiasaan')
        <div class="space-y-4">
            <!-- Alert Petunjuk Pembiasaan -->
            <div class="bg-amber-50/90 border border-amber-200 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-amber-950">
                <div class="flex items-start space-x-3">
                    <i class="fa-solid fa-star text-amber-600 text-base mt-0.5 shrink-0"></i>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-bold text-sm text-amber-950">Penilaian Pembiasaan Karakter &amp; Absensi Siswa (SIA)</p>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/80 text-amber-900 border border-amber-300/80">
                                <i class="fa-solid fa-layer-group text-[10px] text-amber-600"></i>
                                <span>1 Input &middot; Berlaku untuk Semua Raport</span>
                            </span>
                            @if(! auth()->user()->isKepsek())
                                <span data-autosave-top-badge
                                      class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-cloud-arrow-up text-[10px]"></i>
                                    <span>Simpan Otomatis Aktif</span>
                                </span>
                            @endif
                        </div>
                        <p class="text-amber-800 mt-0.5">
                            Cukup diisi <strong>satu kali</strong> per semester (otomatis tampil di cetak raport STS maupun SAS). Predikat: <strong>SB</strong> (Sangat Baik), <strong>B</strong> (Baik), <strong>C</strong> (Cukup), <strong>K</strong> (Kurang).
                            Data dari <strong>Absensi Harian Wali Kelas</strong> otomatis masuk ke kolom S/I/A di sini, dan setiap perubahan langsung <strong>tersimpan otomatis</strong>.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
                    <button type="button" onclick="isiSemuaPembiasaanSekelasBaik()"
                            class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-wand-sparkles"></i>
                        <span>Isi Semua Pembiasaan 'Baik'</span>
                    </button>
                    <!-- Tarik dari Absensi Harian / Bulanan -->
                    <form action="{{ route('kelas.sia-pembiasaan.tarik-absensi', $kelas->id) }}" method="POST" onsubmit="return confirm('Tarik ulang akumulasi data Absensi Harian/Bulanan semester ini ke kolom SIA kehadiran rapor?')">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-down text-blue-600"></i>
                            <span>Tarik dari Absensi</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- FORM PEMBIASAAN & SIA -->
            <form id="formSiaPembiasaan"
                  action="{{ route('kelas.sia-pembiasaan.simpan', $kelas->id) }}"
                  method="POST"
                  data-autosave-pembiasaan-url="{{ route('kelas.mapel.nilai.autosave-pembiasaan', $kelas->id, false) }}">
                @csrf

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden relative z-0">
                    <div class="overflow-x-auto max-h-[70vh]">
                        <table class="w-full text-left text-xs border-collapse">
                            <!-- STICKY TABLE HEADER -->
                            <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur border-b border-slate-200 shadow-xs text-xs font-bold text-slate-700 uppercase tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-3 w-12 text-center border-r border-slate-200">No</th>
                                    <th class="py-3.5 px-3 sm:px-4 min-w-[135px] max-w-[165px] sm:min-w-[200px] sm:max-w-none sticky left-0 z-20 bg-slate-100 border-r border-slate-200 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Nama Peserta Didik</th>
                                    <th class="py-2 px-2 w-[72px] text-center border-r border-slate-200 bg-amber-50/50">
                                        <div>Sakit (S)</div>
                                        <div class="text-[9px] text-slate-400 lowercase font-medium">hari</div>
                                    </th>
                                    <th class="py-2 px-2 w-[72px] text-center border-r border-slate-200 bg-blue-50/50">
                                        <div>Izin (I)</div>
                                        <div class="text-[9px] text-slate-400 lowercase font-medium">hari</div>
                                    </th>
                                    <th class="py-2 px-2 w-[72px] text-center border-r border-slate-200 bg-rose-50/50">
                                        <div>Alpa (A)</div>
                                        <div class="text-[9px] text-slate-400 lowercase font-medium">hari</div>
                                    </th>
                                    <!-- Kolom Butir Pembiasaan -->
                                    @foreach($pembiasaans as $p)
                                        <th class="py-2 px-3 min-w-[150px] text-center border-r border-slate-200 bg-slate-50/80">
                                            <div class="font-bold text-slate-800 text-[11px] leading-tight">{{ $p->nama }}</div>
                                            <button type="button" onclick="isiSemuaBaik({{ $p->id }})"
                                                    class="mt-1 px-2 py-0.5 rounded-md bg-blue-100 hover:bg-blue-200 text-blue-800 text-[10px] font-bold block mx-auto transition cursor-pointer">
                                                Isi semua Baik
                                            </button>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($kelasSiswaList as $idx => $ks)
                                    @php
                                        $kh = $kehadiranList->get($ks->id);
                                        $sakit = $kh ? $kh->sakit : 0;
                                        $izin = $kh ? $kh->izin : 0;
                                        $alpa = $kh ? $kh->alpa : 0;
                                        $pemSiswa = $nilaiPemGroup->get($ks->id, collect())->keyBy('pembiasaan_id');
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                            {{ $idx + 1 }}
                                        </td>
                                        <td class="py-3 px-3 sm:px-4 border-r border-slate-200 sticky left-0 z-10 bg-white max-w-[165px] sm:max-w-none shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm truncate sm:whitespace-normal" title="{{ $ks->siswa->nama }}">{{ $ks->siswa->nama }}</div>
                                            <div class="text-[10px] sm:text-[11px] text-slate-400 font-mono mt-0.5 truncate">
                                                NIS: {{ $ks->siswa->nis ?? '-' }}
                                            </div>
                                        </td>
                                        <!-- Sakit -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-amber-50/20">
                                            <input type="number" min="0" name="sakit[{{ $ks->id }}]" value="{{ old('sakit.' . $ks->id, $sakit) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="sakit"
                                                   data-row-index="{{ $idx }}"
                                                   class="input-sia-kehadiran w-14 text-center font-mono font-bold text-sm px-1.5 py-1 border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-400 focus:outline-none transition">
                                        </td>
                                        <!-- Izin -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-blue-50/20">
                                            <input type="number" min="0" name="izin[{{ $ks->id }}]" value="{{ old('izin.' . $ks->id, $izin) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="izin"
                                                   data-row-index="{{ $idx }}"
                                                   class="input-sia-kehadiran w-14 text-center font-mono font-bold text-sm px-1.5 py-1 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none transition">
                                        </td>
                                        <!-- Alpa -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-rose-50/20">
                                            <input type="number" min="0" name="alpa[{{ $ks->id }}]" value="{{ old('alpa.' . $ks->id, $alpa) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="alpa"
                                                   data-row-index="{{ $idx }}"
                                                   class="input-sia-kehadiran w-14 text-center font-mono font-bold text-sm px-1.5 py-1 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-400 focus:outline-none transition">
                                        </td>
                                        <!-- Pilihan Predikat Butir Pembiasaan -->
                                        @foreach($pembiasaans as $p)
                                            @php
                                                $recP = $pemSiswa->get($p->id);
                                                $curPred = $recP ? $recP->predikat : 'Baik';
                                            @endphp
                                            <td class="py-2 px-2 text-center border-r border-slate-200">
                                                <select name="predikat[{{ $ks->id }}][{{ $p->id }}]"
                                                        data-ks-id="{{ $ks->id }}"
                                                        data-pembiasaan-id="{{ $p->id }}"
                                                        class="select-pembiasaan-{{ $p->id }} select-pembiasaan-autosave font-bold text-xs py-1 px-2 border border-slate-300 rounded-lg bg-white focus:ring-2 focus:ring-amber-400 focus:outline-none transition">
                                                    <option value="Sangat Baik" {{ $curPred === 'Sangat Baik' ? 'selected' : '' }}>SB (Sangat Baik)</option>
                                                    <option value="Baik" {{ ($curPred === 'Baik' || empty($curPred)) ? 'selected' : '' }}>B (Baik)</option>
                                                    <option value="Cukup" {{ $curPred === 'Cukup' ? 'selected' : '' }}>C (Cukup)</option>
                                                    <option value="Perlu Bimbingan" {{ $curPred === 'Perlu Bimbingan' ? 'selected' : '' }}>K (Kurang)</option>
                                                </select>
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 5 + $pembiasaans->count() }}" class="py-12 text-center text-slate-400">
                                            Belum ada data siswa.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Status Simpan Otomatis Pembiasaan & SIA -->
                    <div class="p-3.5 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-cloud-arrow-up text-emerald-600"></i>
                                <span>Simpan otomatis aktif &mdash; kehadiran (S, I, A) &amp; predikat pembiasaan langsung tersimpan tanpa perlu tekan Simpan.</span>
                            </span>
                            @if(! auth()->user()->isKepsek())
                                <span data-autosave-footer-badge
                                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i>
                                    <span>Siap simpan otomatis</span>
                                </span>
                                <button type="button"
                                        data-autosave-retry-btn
                                        onclick="window.retryNilaiAutosave && window.retryNilaiAutosave()"
                                        class="hidden px-3 py-1 rounded-full text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-right mr-1"></i>Coba Simpan Ulang
                                </button>
                            @endif
                        </div>
                        @if($mapel)
                            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                               data-flush-before-nav
                               class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold text-xs shadow-2xs transition flex items-center justify-center gap-1.5 shrink-0">
                                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                                <span>Kembali ke Nilai Rapor</span>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- TAB 3: FORMATIF BULANAN (ULANGAN BULANAN + PILIHAN PRAKTIKUM, TERPISAH DARI TUGAS HARIAN) -->
    <!-- ========================================================================================= -->
    @if($tab === 'formatif')
        @php
            $defaultTabBulan = array_key_first($bulanSemester);
            $requestedBulan = (int) request('bulan', 0);
            $currMonthNum = now()->month;
            if ($requestedBulan > 0 && isset($bulanSemester[$requestedBulan])) {
                $defaultTabBulan = $requestedBulan;
            } elseif (isset($bulanSemester[$currMonthNum])) {
                $defaultTabBulan = $currMonthNum;
            }
            $harianBaseUrl = route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun]);
            $isiSeragamUrl = route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false);
            $salinBulanUrl = route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false);

            // Tentukan status pengisian & kolom aktif per bulan:
            // Ulangan Bulanan (fmt) langsung siap diisi; Praktikum (prak) otomatis aktif jika sudah ada nilai atau mapel PJOK
            $kolomBulanInit = [];
            $terisiBulanInit = [];
            foreach ($bulanSemester as $bNum => $bNama) {
                $hasFmtData = false;
                $hasPrakData = false;
                foreach ($kelasSiswaList as $ksItem) {
                    $dItem = $siswaData[$ksItem->id] ?? null;
                    if (($dItem['bulanNilai'][$bNum] ?? null) !== null && ($dItem['bulanNilai'][$bNum] ?? '') !== '') {
                        $hasFmtData = true;
                    }
                    if (($dItem['bulanPraktik'][$bNum] ?? null) !== null && ($dItem['bulanPraktik'][$bNum] ?? '') !== '') {
                        $hasPrakData = true;
                    }
                    if ($hasFmtData && $hasPrakData) {
                        break;
                    }
                }
                $kolomBulanInit[$bNum] = [
                    'fmt' => $hasFmtData || ! $hasPrakData,
                    'prak' => $hasPrakData || $isPjok,
                ];
                $terisiBulanInit[$bNum] = $hasFmtData || $hasPrakData;
            }

            $hasPrak1Init = false;
            $hasPrak2Init = false;
            if ($isAgama) {
                foreach ($kelasSiswaList as $ksItem) {
                    $dItem = $siswaData[$ksItem->id] ?? null;
                    if (($dItem['praktik_1'] ?? null) !== null && ($dItem['praktik_1'] ?? '') !== '') {
                        $hasPrak1Init = true;
                    }
                    if (($dItem['praktik_2'] ?? null) !== null && ($dItem['praktik_2'] ?? '') !== '') {
                        $hasPrak2Init = true;
                    }
                    if ($hasPrak1Init && $hasPrak2Init) {
                        break;
                    }
                }
            }
            $bulanLabelsJson = collect($bulanSemester)->mapWithKeys(fn ($nama, $num) => [$num => $nama])->all();
            $bulanOrderJson = array_values(array_map('intval', array_keys($bulanSemester)));
            $harianCountInit = [];
            foreach ($bulanSemester as $bNum => $bNama) {
                $harianCountInit[$bNum] = (int) ($harianCountPerBulan[$bNum] ?? 0);
            }
            $formatifSiswaListJson = $kelasSiswaList->values()->map(function ($ks, $idx) use ($siswaData) {
                $dItem = $siswaData[$ks->id] ?? null;

                return [
                    'id' => (int) $ks->id,
                    'no' => $idx + 1,
                    'nama' => \Illuminate\Support\Str::title(mb_strtolower(trim((string) $ks->siswa->nama))),
                    'locked' => (bool) ($dItem['isLocked'] ?? false),
                ];
            })->all();
        @endphp
        <div class="space-y-3"
             x-data="{
                 activeBulan: {{ (int) $defaultTabBulan }},
                 kolomBulan: @js($kolomBulanInit),
                 terisiBulan: @js($terisiBulanInit),
                 harianCountPerBulan: @js($harianCountInit),
                 showPrak1: {{ $hasPrak1Init ? 'true' : 'false' }},
                 showPrak2: {{ $hasPrak2Init ? 'true' : 'false' }},
                 bulanOrder: @js($bulanOrderJson),
                 bulanLabels: @js($bulanLabelsJson),
                 siswaList: @js($formatifSiswaListJson),
                 modalIsiSeragam: false,
                 seragamNilai: '',
                 seragamKomponen: 'teori',
                 seragamMode: 'kosong_saja',
                 seragamSelectedIds: [],
                 seragamSearch: '',
                 seragamSemuaBulan: true,
                 seragamIsiHarian: false,
                 seragamIsiBulanan: true,
                 seragamIsiSts: false,
                 seragamIsiSas: false,
                 seragamLoading: false,
                 seragamError: '',
                 modalSamakanBulan: false,
                 salinTargets: [],
                 salinUlangan: true,
                 salinPraktik: false,
                 salinHarian: false,
                 salinPrakAgama: false,
                 salinMode: 'kosong_saja',
                 salinLoading: false,
                 salinError: '',
                 salinSourceInfo: { ulangan: 0, praktik: 0, prakAgama: 0, siswaAdaNilai: 0, harianCols: 0 },
                 getSiswaNilaiBulanAktif(ksId) {
                     const bAktif = Number(this.activeBulan);
                     const elFmt = document.querySelector('.input-formatif-bulan[data-siswa-id=\'' + ksId + '\'][data-bulan=\'' + bAktif + '\'][data-jenis=\'teori\']');
                     const elPrk = document.querySelector('.input-formatif-bulan[data-siswa-id=\'' + ksId + '\'][data-bulan=\'' + bAktif + '\'][data-jenis=\'praktik\']');
                     const vFmt = elFmt ? elFmt.value.trim() : '';
                     const vPrk = elPrk ? elPrk.value.trim() : '';
                     if (this.seragamKomponen === 'praktik') {
                         return vPrk;
                     }
                     if (this.seragamKomponen === 'keduanya') {
                         if (vFmt !== '' && vPrk !== '') return vFmt + ' / ' + vPrk;
                         if (vFmt !== '') return vFmt + ' / -';
                         if (vPrk !== '') return '- / ' + vPrk;
                         return '';
                     }
                     return vFmt;
                 },
                 isSiswaKosongBulanAktif(ksId) {
                     const bAktif = Number(this.activeBulan);
                     const elFmt = document.querySelector('.input-formatif-bulan[data-siswa-id=\'' + ksId + '\'][data-bulan=\'' + bAktif + '\'][data-jenis=\'teori\']');
                     const elPrk = document.querySelector('.input-formatif-bulan[data-siswa-id=\'' + ksId + '\'][data-bulan=\'' + bAktif + '\'][data-jenis=\'praktik\']');
                     const vFmt = elFmt ? elFmt.value.trim() : '';
                     const vPrk = elPrk ? elPrk.value.trim() : '';
                     if (this.seragamKomponen === 'praktik') return vPrk === '';
                     if (this.seragamKomponen === 'keduanya') return vFmt === '' || vPrk === '';
                     return vFmt === '';
                 },
                 filteredSeragamSiswa() {
                     const q = String(this.seragamSearch || '').trim().toLowerCase();
                     if (!q) return this.siswaList;
                     return this.siswaList.filter(s => s.nama.toLowerCase().includes(q) || String(s.no) === q);
                 },
                 toggleSeragamSiswa(id) {
                     const numId = Number(id);
                     if (this.seragamSelectedIds.includes(numId)) {
                         this.seragamSelectedIds = this.seragamSelectedIds.filter(v => v !== numId);
                     } else {
                         this.seragamSelectedIds = [...this.seragamSelectedIds, numId];
                     }
                 },
                 pilihSemuaSeragamSiswa() {
                     this.seragamSelectedIds = this.siswaList.filter(s => !s.locked).map(s => Number(s.id));
                 },
                 pilihKosongSeragamSiswa() {
                     this.seragamSelectedIds = this.siswaList
                         .filter(s => !s.locked && this.isSiswaKosongBulanAktif(s.id))
                         .map(s => Number(s.id));
                 },
                 resetPilihanSeragamSiswa() {
                     this.seragamSelectedIds = [];
                 },
                 centangSemuaKomponenSeragam() {
                     this.seragamIsiHarian = true;
                     this.seragamIsiBulanan = true;
                     this.seragamSemuaBulan = true;
                     this.seragamIsiSts = true;
                     this.seragamIsiSas = true;
                 },
                 bukaModalIsiSeragam() {
                     this.ensureBulan(this.activeBulan);
                     const cur = this.kolomBulan[this.activeBulan];
                     if (cur.fmt && cur.prak) {
                         this.seragamKomponen = 'teori';
                     } else if (cur.prak) {
                         this.seragamKomponen = 'praktik';
                     } else {
                         this.seragamKomponen = 'teori';
                     }
                     this.seragamMode = 'kosong_saja';
                     this.seragamSearch = '';
                     this.seragamIsiBulanan = true;
                     this.seragamIsiHarian = false;
                     this.seragamIsiSts = false;
                     this.seragamIsiSas = false;
                     this.seragamSemuaBulan = false;
                     this.pilihKosongSeragamSiswa();
                     if (this.seragamSelectedIds.length === 0) {
                         this.pilihSemuaSeragamSiswa();
                     }
                     this.seragamError = '';
                     this.modalIsiSeragam = true;
                     this.$nextTick(() => {
                         if (this.$refs.inputSeragamNilai) {
                             this.$refs.inputSeragamNilai.focus();
                             this.$refs.inputSeragamNilai.select();
                         }
                     });
                 },
                 bukaModalSamakanBulan() {
                     const bAktif = Number(this.activeBulan);
                     this.salinTargets = [...this.bulanOrder];
                     const ulFilled = Array.from(document.querySelectorAll('.input-formatif-bulan[data-bulan=\'' + bAktif + '\'][data-jenis=\'teori\']'))
                         .filter(el => el.value.trim() !== '').length;
                     const prFilled = Array.from(document.querySelectorAll('.input-formatif-bulan[data-bulan=\'' + bAktif + '\'][data-jenis=\'praktik\']'))
                         .filter(el => el.value.trim() !== '').length;
                     const p1Filled = Array.from(document.querySelectorAll('.input-formatif-bulan[data-jenis=\'praktik_1\']'))
                         .filter(el => el.value.trim() !== '').length;
                     const p2Filled = Array.from(document.querySelectorAll('.input-formatif-bulan[data-jenis=\'praktik_2\']'))
                         .filter(el => el.value.trim() !== '').length;
                     const siswaWithAnyScore = new Set();
                     document.querySelectorAll('.input-formatif-bulan').forEach(el => {
                         if (el.value.trim() !== '' && el.dataset.siswaId) {
                             siswaWithAnyScore.add(el.dataset.siswaId);
                         }
                     });
                     const totalHarianCols = Object.values(this.harianCountPerBulan || {}).reduce((acc, v) => acc + Number(v || 0), 0);
                     this.salinSourceInfo = {
                         ulangan: ulFilled,
                         praktik: prFilled,
                         prakAgama: Math.max(p1Filled, p2Filled),
                         siswaAdaNilai: siswaWithAnyScore.size,
                         harianCols: totalHarianCols,
                     };
                     const curKolom = this.kolomBulan[bAktif] || { fmt: true, prak: false };
                     this.salinUlangan = Boolean(curKolom.fmt || ulFilled > 0 || prFilled === 0);
                     this.salinPraktik = Boolean(curKolom.prak || prFilled > 0);
                     this.salinHarian = totalHarianCols > 0;
                     this.salinPrakAgama = {{ $isAgama ? 'true' : 'false' }} && Boolean(this.showPrak1 || this.showPrak2 || p1Filled > 0 || p2Filled > 0);
                     this.salinMode = 'kosong_saja';
                     this.salinError = '';
                     this.modalSamakanBulan = true;
                 },
                 pilihSemuaBulanSalin() {
                     this.salinTargets = [...this.bulanOrder];
                 },
                 pilihBulanLainSalin() {
                     const bAktif = Number(this.activeBulan);
                     this.salinTargets = this.bulanOrder.filter(b => Number(b) !== bAktif);
                 },
                 centangSemuaKomponenSalin() {
                     this.salinUlangan = true;
                     this.salinPraktik = true;
                     this.salinHarian = true;
                     @if($isAgama)
                         this.salinPrakAgama = true;
                     @endif
                 },
                 toggleSalinTarget(bNum) {
                     const n = Number(bNum);
                     if (this.salinTargets.includes(n)) {
                         this.salinTargets = this.salinTargets.filter(v => v !== n);
                     } else {
                         this.salinTargets = [...this.salinTargets, n];
                     }
                 },
                 async submitIsiSeragam() {
                     const raw = String(this.seragamNilai ?? '').trim().replace(',', '.');
                     const num = Number(raw);
                     if (raw === '' || !Number.isFinite(num) || num < 0 || num > 100) {
                         this.seragamError = 'Masukkan angka nilai yang valid antara 0 sampai 100.';
                         return;
                     }
                     if (this.seragamMode === 'pilih_siswa' && this.seragamSelectedIds.length === 0) {
                         this.seragamError = 'Centang minimal satu siswa terlebih dahulu.';
                         return;
                     }
                     if (!this.seragamIsiBulanan && !this.seragamIsiHarian && !this.seragamIsiSts && !this.seragamIsiSas) {
                         this.seragamError = 'Centang minimal satu komponen tujuan (Harian, Bulanan, STS, atau SAS).';
                         return;
                     }
                     this.seragamLoading = true;
                     this.seragamError = '';
                     try {
                         if (typeof flushAllNilaiPending === 'function') {
                             await flushAllNilaiPending(false);
                         }
                         const payload = {
                             tahun: {{ (int) $tahun }},
                             semester: '{{ $semester }}',
                             bulan: Number(this.activeBulan),
                             komponen: this.seragamKomponen,
                             nilai: num,
                             mode: this.seragamMode === 'pilih_siswa' ? 'timpa' : this.seragamMode,
                             semua_bulan: Boolean(this.seragamSemuaBulan),
                             isi_bulanan: Boolean(this.seragamIsiBulanan),
                             isi_harian: Boolean(this.seragamIsiHarian),
                             isi_sts: Boolean(this.seragamIsiSts),
                             isi_sas: Boolean(this.seragamIsiSas),
                         };
                         if (this.seragamMode === 'pilih_siswa') {
                             payload.siswa_ids = this.seragamSelectedIds;
                         }
                         const res = await fetch('{{ $isiSeragamUrl }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': csrfToken,
                                 'X-Requested-With': 'XMLHttpRequest',
                             },
                             body: JSON.stringify(payload),
                         });
                         const data = await res.json().catch(() => ({}));
                         if (!res.ok || !data.success) {
                             this.seragamError = data.message || 'Gagal menerapkan nilai seragam.';
                             return;
                         }
                         if (typeof window.applyFormatifBulananSnapshot === 'function') {
                             window.applyFormatifBulananSnapshot(data);
                         }
                         if (data.terisi_bulan) {
                             this.terisiBulan = data.terisi_bulan;
                         }
                         if (data.harian_count_per_bulan) {
                             this.harianCountPerBulan = data.harian_count_per_bulan;
                         }
                         if (data.show_prak1) {
                             this.showPrak1 = true;
                         }
                         if (data.show_prak2) {
                             this.showPrak2 = true;
                         }
                         if (data.kolom_bulan) {
                             for (const [bKey, flags] of Object.entries(data.kolom_bulan)) {
                                 this.ensureBulan(bKey);
                                 if (flags.fmt) this.kolomBulan[bKey].fmt = true;
                                 if (flags.prak) this.kolomBulan[bKey].prak = true;
                             }
                         }
                         if (typeof setAutosaveIndicator === 'function') {
                             setAutosaveIndicator('saved', data.message || 'Nilai seragam tersimpan');
                         }
                         this.modalIsiSeragam = false;
                     } catch (_) {
                         this.seragamError = 'Koneksi terganggu, silakan coba lagi.';
                     } finally {
                         this.seragamLoading = false;
                     }
                 },
                 async submitSamakanBulan() {
                     if (!this.salinUlangan && !this.salinPraktik && !this.salinHarian && !this.salinPrakAgama) {
                         this.salinError = 'Pilih minimal satu komponen (Ulangan, Praktikum, atau Tugas Harian).';
                         return;
                     }
                     if ((this.salinUlangan || this.salinPraktik || this.salinHarian) && this.salinTargets.length === 0 && !this.salinPrakAgama) {
                         this.salinError = 'Pilih minimal satu bulan tujuan.';
                         return;
                     }
                     this.salinLoading = true;
                     this.salinError = '';
                     try {
                         if (typeof flushAllNilaiPending === 'function') {
                             await flushAllNilaiPending(false);
                         }
                         const res = await fetch('{{ $salinBulanUrl }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': csrfToken,
                                 'X-Requested-With': 'XMLHttpRequest',
                             },
                             body: JSON.stringify({
                                 tahun: {{ (int) $tahun }},
                                 semester: '{{ $semester }}',
                                 bulan_sumber: Number(this.activeBulan),
                                 target_bulan: this.salinTargets,
                                 salin_ulangan: Boolean(this.salinUlangan),
                                 salin_praktik: Boolean(this.salinPraktik),
                                 salin_harian: Boolean(this.salinHarian),
                                 salin_prak_agama: Boolean(this.salinPrakAgama),
                                 mode: this.salinMode,
                             }),
                         });
                         const data = await res.json().catch(() => ({}));
                         if (!res.ok || !data.success) {
                             this.salinError = data.message || 'Gagal menyalin nilai ke bulan lain.';
                             return;
                         }
                         if (typeof window.applyFormatifBulananSnapshot === 'function') {
                             window.applyFormatifBulananSnapshot(data);
                         }
                         if (data.terisi_bulan) {
                             this.terisiBulan = data.terisi_bulan;
                         }
                         if (data.harian_count_per_bulan) {
                             this.harianCountPerBulan = data.harian_count_per_bulan;
                         }
                         if (data.show_prak1) {
                             this.showPrak1 = true;
                         }
                         if (data.show_prak2) {
                             this.showPrak2 = true;
                         }
                         if (data.kolom_bulan) {
                             for (const [bKey, flags] of Object.entries(data.kolom_bulan)) {
                                 this.ensureBulan(bKey);
                                 if (flags.fmt) this.kolomBulan[bKey].fmt = true;
                                 if (flags.prak) this.kolomBulan[bKey].prak = true;
                             }
                         }
                         if (typeof setAutosaveIndicator === 'function') {
                             setAutosaveIndicator('saved', data.message || 'Nilai berhasil disamakan ke bulan tujuan');
                         }
                         this.modalSamakanBulan = false;
                     } catch (_) {
                         this.salinError = 'Koneksi terganggu, silakan coba lagi.';
                     } finally {
                         this.salinLoading = false;
                     }
                 },
                 activeBulanIndex() {
                     return this.bulanOrder.indexOf(Number(this.activeBulan));
                 },
                 prevBulanNum() {
                     const idx = this.activeBulanIndex();
                     return idx > 0 ? this.bulanOrder[idx - 1] : null;
                 },
                 nextBulanNum() {
                     const idx = this.activeBulanIndex();
                     return idx >= 0 && idx < this.bulanOrder.length - 1 ? this.bulanOrder[idx + 1] : null;
                 },
                 goToBulan(targetBulan, focusFirst = false) {
                     if (targetBulan === null || targetBulan === undefined) {
                         return;
                     }
                     this.activeBulan = Number(targetBulan);
                     if (focusFirst) {
                         this.$nextTick(() => {
                             const tableWrap = document.getElementById('formatifBulananTableWrap');
                             if (tableWrap) {
                                 tableWrap.scrollTo({ top: 0, behavior: 'smooth' });
                             }
                             const candidates = Array.from(document.querySelectorAll('.input-formatif-bulan:not(:disabled)'));
                             const firstVisible = candidates.find(el => Number(el.dataset.bulan) === Number(this.activeBulan) && el.offsetParent !== null);
                             if (firstVisible) {
                                 firstVisible.focus({ preventScroll: true });
                                 firstVisible.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                 firstVisible.select();
                             }
                         });
                     }
                 },
                 goPrevBulan(focusFirst = false) {
                     const prev = this.prevBulanNum();
                     if (prev !== null) {
                         this.goToBulan(prev, focusFirst);
                     }
                 },
                 goNextBulan(focusFirst = false) {
                     const next = this.nextBulanNum();
                     if (next !== null) {
                         this.goToBulan(next, focusFirst);
                     }
                 },
                 ensureBulan(b) {
                     if (!this.kolomBulan[b]) {
                         this.kolomBulan[b] = { fmt: true, prak: false };
                     }
                 },
                 toggleKolom(jenis) {
                     this.ensureBulan(this.activeBulan);
                     const cur = this.kolomBulan[this.activeBulan];
                     if (jenis === 'fmt') {
                         if (cur.fmt && !cur.prak && !this.showPrak1 && !this.showPrak2) {
                             return;
                         }
                         cur.fmt = !cur.fmt;
                     } else if (jenis === 'prak') {
                         if (cur.prak && !cur.fmt && !this.showPrak1 && !this.showPrak2) {
                             return;
                         }
                         cur.prak = !cur.prak;
                     }
                 }
             }">

            <!-- Toolbar Bulan + 2 Pilihan Komponen (Ulangan Bulanan & Praktikum) + Aksi -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs divide-y divide-slate-100 text-xs">
                <!-- Baris 1: Tab Bulan & Aksi -->
                <div class="px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 w-full sm:w-auto max-w-full min-w-0" data-formatif-bulan-toolbar>
                        <button type="button"
                                @click="goPrevBulan(true)"
                                :disabled="prevBulanNum() === null"
                                :title="prevBulanNum() !== null ? 'Bulan sebelumnya: ' + bulanLabels[prevBulanNum()] : 'Sudah di bulan pertama semester'"
                                aria-label="Bulan sebelumnya"
                                data-formatif-bulan-nav="prev"
                                class="w-8 h-8 rounded-xl border text-xs font-bold transition flex items-center justify-center shrink-0"
                                :class="prevBulanNum() !== null ? 'bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 border-slate-200/90 cursor-pointer' : 'bg-slate-100/80 text-slate-300 border-slate-200/70 cursor-not-allowed'">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        </button>

                        <div class="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-xl font-bold overflow-x-auto min-w-0 flex-1 sm:flex-initial max-w-full scrollbar-none">
                            @foreach($bulanSemester as $bNum => $bNama)
                                @php $cntHarian = $harianCountPerBulan[$bNum] ?? 0; @endphp
                                <button type="button"
                                        @click="activeBulan = {{ $bNum }}"
                                        :class="activeBulan === {{ $bNum }} ? 'bg-white text-slate-950 shadow-xs font-black' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer shrink-0">
                                    <span>{{ strtoupper(substr($bNama, 0, 3)) }}</span>
                                    <span x-show="terisiBulan[{{ $bNum }}]"
                                          class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                                          title="Sudah ada nilai ulangan/praktikum bulan ini"></span>
                                    <span x-show="(harianCountPerBulan[{{ $bNum }}] || 0) > 0"
                                          x-cloak
                                          class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-slate-200/90 text-slate-600"
                                          :title="(harianCountPerBulan[{{ $bNum }}] || 0) + ' kolom tugas harian di bulan {{ $bNama }}'"
                                          x-text="(harianCountPerBulan[{{ $bNum }}] || 0) + 'H'">{{ $cntHarian > 0 ? $cntHarian.'H' : '' }}</span>
                                </button>
                            @endforeach
                        </div>

                        <button type="button"
                                @click="goNextBulan(true)"
                                :disabled="nextBulanNum() === null"
                                :title="nextBulanNum() !== null ? 'Bulan berikutnya: ' + bulanLabels[nextBulanNum()] : 'Sudah di bulan terakhir semester'"
                                aria-label="Bulan berikutnya"
                                data-formatif-bulan-nav="next"
                                class="w-8 h-8 rounded-xl border text-xs font-bold transition flex items-center justify-center shrink-0"
                                :class="nextBulanNum() !== null ? 'bg-white hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 border-slate-200/90 hover:border-emerald-300 cursor-pointer' : 'bg-slate-100/80 text-slate-300 border-slate-200/70 cursor-not-allowed'">
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        @if(! auth()->user()->isKepsek() && ! $isAnyLocked)
                            <button type="button"
                                    @click="bukaModalIsiSeragam()"
                                    data-formatif-quick-action="isi-seragam"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer"
                                    title="Isi 1 nilai yang sama untuk semua siswa pada bulan aktif (bisa pilih hanya yang kosong)">
                                <i class="fa-solid fa-fill-drip text-emerald-600 text-[11px]"></i>
                                <span>Isi Seragam</span>
                            </button>

                            <button type="button"
                                    @click="bukaModalSamakanBulan()"
                                    data-formatif-quick-action="samakan-bulan"
                                    class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer"
                                    title="Salin nilai bulan aktif ke bulan lain dalam semester ini">
                                <i class="fa-solid fa-copy text-blue-600 text-[11px]"></i>
                                <span>Samakan Bulan</span>
                            </button>
                        @endif

                        <a :href="'{{ $harianBaseUrl }}&bulan=' + activeBulan"
                           class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 font-bold text-xs transition flex items-center gap-1.5"
                           title="Buka input tugas sehari-hari (Formatif Harian) untuk bulan ini">
                            <i class="fa-solid fa-list-check text-slate-500 text-[11px]"></i>
                            <span>Tugas Harian</span>
                        </a>

                        @if(! $isAnyLocked)
                            <button type="button"
                                    onclick="document.getElementById('modalKosongkanFormatifBulanan').classList.remove('hidden')"
                                    class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer"
                                    title="Kosongkan nilai ulangan/praktikum bulanan (tidak menghapus tugas harian)">
                                <i class="fa-solid fa-trash-can text-rose-600 text-[11px]"></i>
                                <span>Kosongkan</span>
                            </button>
                        @endif

                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                           class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5"
                           title="Kembali ke Lembar Nilai Rapor">
                            <i class="fa-solid fa-arrow-left text-[10px]"></i>
                            <span>Kembali</span>
                        </a>
                    </div>
                </div>

                <!-- Baris 2: Pilihan Komponen Penilaian Bulan Ini (Ulangan & Praktikum) -->
                <div class="px-3.5 py-2 bg-slate-50/70 rounded-b-2xl flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5" data-bulanan-komponen-toggle>
                        <span class="text-[11px] font-bold text-slate-500 mr-1">
                            Penilaian <span class="text-slate-800" x-text="bulanLabels[activeBulan]"></span>:
                        </span>

                        <button type="button"
                                @click="toggleKolom('fmt')"
                                data-toggle-ulangan
                                :class="kolomBulan[activeBulan]?.fmt ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid text-[10px]" :class="kolomBulan[activeBulan]?.fmt ? 'fa-check text-emerald-400' : 'fa-plus text-slate-400'"></i>
                            <span>Ulangan Bulanan</span>
                        </button>

                        <button type="button"
                                @click="toggleKolom('prak')"
                                data-toggle-praktikum
                                :class="kolomBulan[activeBulan]?.prak ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid text-[10px]" :class="kolomBulan[activeBulan]?.prak ? 'fa-check text-white' : 'fa-plus text-slate-400'"></i>
                            <span>Praktikum</span>
                        </button>

                        @if($isAgama)
                            <span class="text-slate-300 mx-0.5">|</span>
                            <button type="button"
                                    @click="showPrak1 = !showPrak1"
                                    :class="showPrak1 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid text-[10px]" :class="showPrak1 ? 'fa-check text-white' : 'fa-plus text-slate-400'"></i>
                                <span>Prak 1 (Pra-UTS)</span>
                            </button>
                            <button type="button"
                                    @click="showPrak2 = !showPrak2"
                                    :class="showPrak2 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid text-[10px]" :class="showPrak2 ? 'fa-check text-white' : 'fa-plus text-slate-400'"></i>
                                <span>Prak 2 (Pra-UAS)</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(! auth()->user()->isKepsek())
                            <span data-autosave-top-badge
                                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-cloud-arrow-up text-[10px]"></i>
                                <span>Simpan Otomatis Aktif</span>
                            </span>
                        @endif
                        <span class="text-[11px] text-slate-500">
                            Terpisah dari Tugas Harian &middot; rata-rata digabung otomatis ke Formatif Rapor
                        </span>
                    </div>
                </div>
            </div>

            <!-- Formulir Nilai Formatif Bulanan -->
            <form id="formFormatifBulanan"
                  action="{{ route('kelas.mapel.nilai.formatif', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
                  method="POST"
                  data-autosave-url="{{ route('kelas.mapel.nilai.autosave-komponen', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false) }}"
                  data-tahun="{{ $tahun }}"
                  data-semester="{{ $semester }}">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="semester" value="{{ $semester }}">

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden relative z-0">
                    <div id="formatifBulananTableWrap" class="overflow-x-auto max-h-[70vh]">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="sticky top-0 z-20">
                                <tr class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                    <th class="py-2.5 px-3 w-10 text-center border-r border-slate-200">No</th>
                                    <th class="py-2.5 px-3 sm:px-4 min-w-[135px] max-w-[160px] sm:min-w-[200px] sm:max-w-none border-r border-slate-200 sticky left-0 bg-slate-50 z-30 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                        Nama Peserta Didik
                                    </th>

                                    @foreach($bulanSemester as $bNum => $bNama)
                                        <th x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.fmt"
                                            class="py-2.5 px-3 text-center border-r border-slate-200 bg-slate-50 text-slate-800 w-32 whitespace-nowrap"
                                            title="Ulangan Bulanan {{ $bNama }} (1x per bulan, terpisah dari Tugas Harian)">
                                            Ulangan ({{ strtoupper(substr($bNama, 0, 3)) }})
                                        </th>
                                        <th x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.prak"
                                            class="py-2.5 px-3 text-center border-r border-slate-200 bg-emerald-50/50 text-emerald-900 w-32 whitespace-nowrap"
                                            title="Praktikum Bulanan {{ $bNama }}">
                                            Praktikum ({{ strtoupper(substr($bNama, 0, 3)) }})
                                        </th>
                                    @endforeach

                                    @if($isAgama)
                                        <th x-show="showPrak1" class="py-2.5 px-2.5 text-center border-r border-emerald-200 bg-emerald-50/50 text-emerald-900 w-24 whitespace-nowrap"
                                            title="Praktik 1 (Pra-UTS)">
                                            Prak 1
                                        </th>
                                        <th x-show="showPrak2" class="py-2.5 px-2.5 text-center border-r border-emerald-200 bg-emerald-50/50 text-emerald-900 w-24 whitespace-nowrap"
                                            title="Praktik 2 (Pra-UAS)">
                                            Prak 2
                                        </th>
                                    @endif

                                    <th class="py-2.5 px-3 text-center border-r border-emerald-200 bg-emerald-50/60 text-emerald-950 font-black w-32 whitespace-nowrap"
                                        title="Gabungan rata-rata Ulangan Bulanan, Praktikum, dan Tugas Harian">
                                        Rata-rata Formatif
                                    </th>
                                    <th class="py-2.5 px-2 text-center w-20 bg-slate-50 text-slate-600 font-bold">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($kelasSiswaList as $idx => $ks)
                                    @php
                                        $d = $siswaData[$ks->id] ?? null;
                                        $isFocusedFmt = ($focusKsId ?? null) !== null && $focusKsId === $ks->id;
                                        $filledCount = (int) ($d['formatifCount'] ?? 0);
                                        $namaSeragam = \Illuminate\Support\Str::title(mb_strtolower(trim($ks->siswa->nama)));
                                    @endphp
                                    <tr id="row_formatif_{{ $ks->id }}"
                                        class="transition {{ $isFocusedFmt ? 'bg-amber-50/90 ring-2 ring-inset ring-amber-400' : 'hover:bg-slate-50/70' }}">
                                        <td class="py-2.5 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                            {{ $idx + 1 }}
                                        </td>
                                        <td class="py-2.5 px-3 sm:px-4 border-r border-slate-200 sticky left-0 bg-white z-10 max-w-[160px] sm:max-w-none sm:whitespace-nowrap shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                            <div class="font-bold text-slate-900 truncate sm:whitespace-nowrap" title="{{ $namaSeragam }}">{{ $namaSeragam }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono truncate">
                                                NIS: {{ $ks->siswa->nis ?: '-' }} &bull; NISN: {{ $ks->siswa->nisn ?: '-' }}
                                            </div>
                                        </td>

                                        @foreach($bulanSemester as $bNum => $bNama)
                                            @php
                                                $valFmt = $d['bulanNilai'][$bNum] ?? '';
                                                $valPrak = $d['bulanPraktik'][$bNum] ?? '';
                                            @endphp
                                            <td x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.fmt"
                                                class="py-2.5 px-2 text-center border-r border-slate-200">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="formatif[{{ $ks->id }}][{{ $bNum }}]"
                                                       value="{{ old('formatif.' . $ks->id . '.' . $bNum, $valFmt) }}"
                                                       placeholder="-"
                                                       {{ ($isFocusedFmt && $loop->first) ? 'autofocus' : '' }}
                                                       title="Ulangan Bulanan {{ $bNama }} (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-bulan="{{ $bNum }}"
                                                       data-jenis="teori"
                                                       data-row-index="{{ $idx }}"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                            <td x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.prak"
                                                class="py-2.5 px-2 text-center border-r border-slate-200 bg-emerald-50/20">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik[{{ $ks->id }}][{{ $bNum }}]"
                                                       value="{{ old('praktik.' . $ks->id . '.' . $bNum, $valPrak) }}"
                                                       placeholder="-"
                                                       title="Praktikum {{ $bNama }} (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-bulan="{{ $bNum }}"
                                                       data-jenis="praktik"
                                                       data-row-index="{{ $idx }}"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-emerald-300 bg-emerald-50/30 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                        @endforeach

                                        @if($isAgama)
                                            <td x-show="showPrak1" class="py-2.5 px-2 text-center border-r border-emerald-200 bg-emerald-50/30">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik_1[{{ $ks->id }}]"
                                                       value="{{ old('praktik_1.' . $ks->id, $d['praktik_1'] ?? '') }}"
                                                       placeholder="-"
                                                       title="Praktik 1 Pra-UTS (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-jenis="praktik_1"
                                                       data-row-index="{{ $idx }}"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-emerald-300 bg-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                            <td x-show="showPrak2" class="py-2.5 px-2 text-center border-r border-emerald-200 bg-emerald-50/30">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik_2[{{ $ks->id }}]"
                                                       value="{{ old('praktik_2.' . $ks->id, $d['praktik_2'] ?? '') }}"
                                                       placeholder="-"
                                                       title="Praktik 2 Pra-UAS (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-jenis="praktik_2"
                                                       data-row-index="{{ $idx }}"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-emerald-300 bg-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                        @endif

                                        <!-- Rata-rata Gabungan (Bulanan + Harian) -->
                                        <td class="py-2 px-3 text-center bg-emerald-50/40 border-r border-emerald-200" id="rata_formatif_{{ $ks->id }}">
                                            <span class="font-mono font-black text-sm text-emerald-800 block leading-tight" data-rata-val>
                                                {{ ($d['rataFormatif'] ?? null) !== null ? $d['rataFormatif'] : '-' }}
                                            </span>
                                            <span class="text-[10px] font-medium text-slate-500 block mt-0.5 whitespace-nowrap" data-rata-count>
                                                {{ $filledCount > 0 ? "dari {$filledCount} nilai" : '0 nilai' }}
                                            </span>
                                        </td>

                                        <!-- Kolom Aksi Ikon Sempit -->
                                        <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <a href="{{ route('kelas.nilai-formatif.rekap-semester-siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $ks->id]) }}"
                                                   target="_blank"
                                                   class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-900 text-slate-600 hover:text-white transition"
                                                   title="Cetak Rekap Semester 1 Siswa (F4)">
                                                    <i class="fa-solid fa-print text-xs"></i>
                                                </a>
                                                <a href="{{ route('kelas.mapel.nilai.cetak-formatif-siswa-pdf', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'kelasSiswa' => $ks->id, 'tahun' => $tahun]) }}"
                                                   target="_blank"
                                                   class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-slate-100 hover:bg-rose-600 text-slate-600 hover:text-white transition"
                                                   title="Unduh Lembar Formatif Siswa (PDF F4)">
                                                    <i class="fa-solid fa-file-pdf text-xs"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="py-12 text-center text-slate-400">
                                            Belum ada data siswa di kelas ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Status Simpan Otomatis -->
                    <div class="p-3.5 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-cloud-arrow-up text-emerald-600"></i>
                                <span>Simpan otomatis aktif &mdash; Ulangan Bulanan &amp; Praktikum langsung tersimpan tanpa perlu tekan Simpan &amp; digabung otomatis ke <strong>Nilai Formatif Rapor</strong>.</span>
                            </span>
                            @if(! auth()->user()->isKepsek())
                                <span data-autosave-footer-badge
                                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check text-[10px]"></i>
                                    <span>Siap simpan otomatis</span>
                                </span>
                                <button type="button"
                                        data-autosave-retry-btn
                                        onclick="window.retryNilaiAutosave && window.retryNilaiAutosave()"
                                        class="hidden px-3 py-1 rounded-full text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition cursor-pointer">
                                    <i class="fa-solid fa-rotate-right mr-1"></i>Coba Simpan Ulang
                                </button>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0" data-formatif-bulan-footer>
                            <button type="button"
                                    x-show="prevBulanNum() !== null"
                                    x-cloak
                                    @click="goPrevBulan(true)"
                                    data-formatif-bulan-footer-nav="prev"
                                    :title="prevBulanNum() !== null ? 'Kembali ke bulan ' + bulanLabels[prevBulanNum()] : ''"
                                    class="px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-xl text-xs shadow-2xs transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                <span x-text="prevBulanNum() !== null ? bulanLabels[prevBulanNum()] : ''"></span>
                            </button>

                            <button type="button"
                                    x-show="nextBulanNum() !== null"
                                    x-cloak
                                    @click="goNextBulan(true)"
                                    data-formatif-bulan-footer-nav="next"
                                    :title="nextBulanNum() !== null ? 'Lanjut input ke bulan ' + bulanLabels[nextBulanNum()] : ''"
                                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center justify-center gap-1.5 cursor-pointer">
                                <span>Lanjut: <span x-text="nextBulanNum() !== null ? bulanLabels[nextBulanNum()] : ''"></span></span>
                                <i class="fa-solid fa-arrow-right text-[11px]"></i>
                            </button>

                            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                               data-flush-before-nav
                               class="px-4 py-2 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs shadow-xs transition flex items-center justify-center gap-1.5 shrink-0">
                                <i class="fa-solid fa-eye text-emerald-400"></i>
                                <span>Lihat Lembar Nilai Rapor</span>
                            </a>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Modal Isi Nilai Seragam (Sekelas / Per Siswa) -->
            <div x-show="modalIsiSeragam"
                 x-cloak
                 @keydown.escape.window="modalIsiSeragam = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
                 style="display: none;">
                <div @click.outside="modalIsiSeragam = false" class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden text-xs">
                    <div class="p-5 border-b border-emerald-100 bg-emerald-50/70 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-base">
                                <i class="fa-solid fa-fill-drip"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-emerald-950">Isi Nilai Seragam</h3>
                                <p class="text-[11px] text-emerald-700 mt-0.5">Bulan <strong x-text="bulanLabels[activeBulan]"></strong> &bull; {{ $mapel->nama }}</p>
                            </div>
                        </div>
                        <button type="button" @click="modalIsiSeragam = false"
                                class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-500 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 overflow-y-auto">
                        <div x-show="seragamError" x-cloak class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-[11px]" x-text="seragamError"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5">Nilai Seragam (0 – 100):</label>
                                <input type="number"
                                       x-ref="inputSeragamNilai"
                                       x-model="seragamNilai"
                                       @keydown.enter.prevent="submitIsiSeragam()"
                                       min="0" max="100" step="0.1"
                                       placeholder="Contoh: 85"
                                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl font-mono font-black text-base text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5">Kolom Bulanan:</label>
                                <select x-model="seragamKomponen" class="w-full px-3 py-2.5 h-[46px] border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    <option value="teori">Ulangan Bulanan</option>
                                    <option value="praktik">Praktikum</option>
                                    <option value="keduanya">Ulangan Bulanan &amp; Praktikum</option>
                                </select>
                            </div>
                        </div>

                        <!-- Target Komponen Tujuan (Bisa Langsung Harian + Bulanan Semua Bulan + STS + SAS) -->
                        <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-slate-700">Terapkan ke Komponen:</span>
                                <button type="button" @click="centangSemuaKomponenSeragam()"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold text-[10px] transition cursor-pointer flex items-center gap-1">
                                    <i class="fa-solid fa-bolt text-[9px]"></i>
                                    <span>Samakan Semua (Harian + Bulanan + STS + SAS)</span>
                                </button>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer font-semibold text-slate-700">
                                    <input type="checkbox" x-model="seragamIsiHarian" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                    <span>Formatif Harian</span>
                                </label>
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer font-semibold text-slate-700">
                                    <input type="checkbox" x-model="seragamIsiBulanan" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                    <span>Formatif Bulanan</span>
                                </label>
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer font-semibold text-slate-700">
                                    <input type="checkbox" x-model="seragamIsiSts" class="rounded text-amber-600 focus:ring-amber-500 border-slate-300">
                                    <span>Nilai STS</span>
                                </label>
                                <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border border-slate-200 cursor-pointer font-semibold text-slate-700">
                                    <input type="checkbox" x-model="seragamIsiSas" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                    <span>Nilai SAS</span>
                                </label>
                            </div>
                            <label x-show="seragamIsiHarian || seragamIsiBulanan" class="inline-flex items-center gap-2 pt-0.5 text-[11px] font-semibold text-slate-600 cursor-pointer">
                                <input type="checkbox" x-model="seragamSemuaBulan" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                <span>Berlaku ke <strong>semua bulan semester</strong> ({{ $semester === 'genap' ? 'JAN–JUN' : 'JUL–DES' }})</span>
                            </label>
                        </div>

                        <div class="space-y-2">
                            <label class="block font-bold text-slate-700">Target Siswa:</label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                   :class="seragamMode === 'kosong_saja' ? 'border-emerald-400 bg-emerald-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" x-model="seragamMode" value="kosong_saja" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                <span>
                                    <span class="font-bold text-slate-800 block">Hanya siswa yang masih kosong (Aman)</span>
                                    <span class="text-[11px] text-slate-500">Nilai siswa yang sudah diisi berbeda tidak akan berubah.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                   :class="seragamMode === 'timpa' ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" x-model="seragamMode" value="timpa" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                                <span>
                                    <span class="font-bold text-slate-800 block">Semua siswa sekelas (Timpa semua)</span>
                                    <span class="text-[11px] text-slate-500">Menyamakan seluruh siswa pada bulan ini ke nilai di atas.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                   :class="seragamMode === 'pilih_siswa' ? 'border-blue-400 bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" x-model="seragamMode" value="pilih_siswa" class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="font-bold text-slate-800 block">Pilih per siswa</span>
                                    <span class="text-[11px] text-slate-500">Centang siswa tertentu saja yang ingin disamakan nilainya.</span>
                                </span>
                            </label>
                        </div>

                        <!-- Daftar Checklist Per Siswa -->
                        <div x-show="seragamMode === 'pilih_siswa'" x-cloak class="rounded-2xl border border-slate-200 bg-slate-50/60 overflow-hidden">
                            <div class="p-2.5 bg-white border-b border-slate-200 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-slate-700">
                                        Dipilih: <span class="text-blue-700 font-mono" x-text="seragamSelectedIds.length"></span> / <span class="font-mono" x-text="siswaList.filter(s => !s.locked).length"></span> siswa
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <button type="button" @click="pilihSemuaSeragamSiswa()"
                                                class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] transition cursor-pointer">
                                            Pilih Semua
                                        </button>
                                        <button type="button" @click="pilihKosongSeragamSiswa()"
                                                class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[10px] transition cursor-pointer">
                                            Yg Kosong
                                        </button>
                                        <button type="button" @click="resetPilihanSeragamSiswa()"
                                                class="px-2 py-1 rounded-lg bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 font-bold text-[10px] transition cursor-pointer">
                                            Reset
                                        </button>
                                    </div>
                                </div>
                                <div class="relative">
                                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[10px] absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                    <input type="text"
                                           x-model="seragamSearch"
                                           placeholder="Cari nama siswa..."
                                           class="w-full pl-7 pr-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white text-[11px] text-slate-700 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="max-h-52 overflow-y-auto divide-y divide-slate-100 bg-white">
                                <template x-for="siswa in filteredSeragamSiswa()" :key="siswa.id">
                                    <label class="flex items-center justify-between gap-2 px-3 py-2 transition select-none"
                                           :class="siswa.locked ? 'opacity-50 cursor-not-allowed bg-slate-50' : (seragamSelectedIds.includes(Number(siswa.id)) ? 'bg-blue-50/50 cursor-pointer' : 'hover:bg-slate-50 cursor-pointer')">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <input type="checkbox"
                                                   :disabled="siswa.locked"
                                                   :checked="seragamSelectedIds.includes(Number(siswa.id))"
                                                   @change="toggleSeragamSiswa(siswa.id)"
                                                   class="rounded text-blue-600 focus:ring-blue-500 border-slate-300 shrink-0">
                                            <span class="font-mono text-[10px] text-slate-400 w-5 shrink-0" x-text="siswa.no + '.'"></span>
                                            <span class="font-semibold text-slate-800 truncate" x-text="siswa.nama"></span>
                                        </span>
                                        <span class="shrink-0">
                                            <template x-if="siswa.locked">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold">Terkunci</span>
                                            </template>
                                            <template x-if="!siswa.locked && getSiswaNilaiBulanAktif(siswa.id) !== ''">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold" x-text="getSiswaNilaiBulanAktif(siswa.id)"></span>
                                            </template>
                                            <template x-if="!siswa.locked && getSiswaNilaiBulanAktif(siswa.id) === ''">
                                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">Kosong</span>
                                            </template>
                                        </span>
                                    </label>
                                </template>
                                <div x-show="filteredSeragamSiswa().length === 0" class="py-4 text-center text-[11px] text-slate-400">
                                    Siswa tidak ditemukan.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex items-center justify-end gap-2 shrink-0">
                        <button type="button" @click="modalIsiSeragam = false"
                                class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="button"
                                @click="submitIsiSeragam()"
                                :disabled="seragamLoading"
                                class="px-4 py-2 rounded-xl font-black text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid" :class="seragamLoading ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                            <span x-text="seragamLoading ? 'Menerapkan...' : (seragamMode === 'pilih_siswa' ? 'Terapkan ke ' + seragamSelectedIds.length + ' Siswa' : 'Terapkan ke Kelas')"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Samakan & Lengkapi Nilai Formatif Siswa -->
            <div x-show="modalSamakanBulan"
                 x-cloak
                 @keydown.escape.window="modalSamakanBulan = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
                 style="display: none;">
                <div @click.outside="modalSamakanBulan = false" class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden text-xs">
                    <div class="p-4 sm:p-5 border-b border-blue-100 bg-blue-50/70 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-base">
                                <i class="fa-solid fa-copy"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-blue-950">Samakan &amp; Lengkapi Nilai Siswa</h3>
                                <p class="text-[11px] text-blue-700 mt-0.5">Acuan utama: <strong x-text="bulanLabels[activeBulan]"></strong> &bull; {{ $mapel->nama }}</p>
                            </div>
                        </div>
                        <button type="button" @click="modalSamakanBulan = false"
                                class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-500 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4 overflow-y-auto">
                        <div class="p-3 bg-blue-50/60 border border-blue-200/80 rounded-xl text-[11px] text-blue-950 leading-relaxed space-y-1">
                            <p>
                                Setiap siswa memakai <strong>nilainya sendiri yang sudah diinput</strong> pada bulan <strong x-text="bulanLabels[activeBulan]"></strong>
                                (<span x-text="salinSourceInfo.ulangan"></span> ulangan<template x-if="salinSourceInfo.praktik > 0"><span>, <span x-text="salinSourceInfo.praktik"></span> praktikum</span></template>).
                            </p>
                            <p class="text-blue-800">
                                <i class="fa-solid fa-wand-magic-sparkles text-[10px] mr-1"></i>Jika komponen siswa di bulan <span x-text="bulanLabels[activeBulan]"></span> masih kosong (mis. praktikum belum lengkap), otomatis memakai nilai ulangan/komponen lain milik siswa tersebut.
                            </p>
                        </div>

                        <div x-show="salinError" x-cloak class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-[11px]" x-text="salinError"></div>

                        <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="font-bold text-slate-700">Komponen yang Dilengkapi / Disamakan:</label>
                                <button type="button" @click="centangSemuaKomponenSalin()"
                                        class="px-2.5 py-1 rounded-lg bg-blue-100 hover:bg-blue-200 text-blue-800 font-bold text-[10px] transition cursor-pointer flex items-center gap-1">
                                    <i class="fa-solid fa-bolt text-[9px]"></i>
                                    <span>Centang Semua (+ Harian)</span>
                                </button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                                       :class="salinUlangan ? 'border-blue-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                                    <span class="inline-flex items-center gap-2">
                                        <input type="checkbox" x-model="salinUlangan" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                        <span>Ulangan Bulanan</span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]" x-text="salinSourceInfo.ulangan"></span>
                                </label>

                                <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                                       :class="salinPraktik ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                                    <span class="inline-flex items-center gap-2">
                                        <input type="checkbox" x-model="salinPraktik" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                        <span>Praktikum Bulanan</span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[10px]" x-text="salinSourceInfo.praktik"></span>
                                </label>

                                <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                                       :class="salinHarian ? 'border-indigo-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                                    <span class="inline-flex items-center gap-2">
                                        <input type="checkbox" x-model="salinHarian" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                        <span>Tugas Harian</span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"
                                          x-text="salinSourceInfo.harianCols > 0 ? (salinSourceInfo.harianCols + ' kol') : 'Auto'"></span>
                                </label>

                                @if($isAgama)
                                    <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                                           :class="salinPrakAgama ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                                        <span class="inline-flex items-center gap-2">
                                            <input type="checkbox" x-model="salinPrakAgama" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                            <span>Prak 1 &amp; Prak 2</span>
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[10px]" x-text="salinSourceInfo.prakAgama"></span>
                                    </label>
                                @endif
                            </div>
                            <p x-show="salinHarian" x-cloak class="text-[10px] text-indigo-700 font-medium pt-0.5">
                                <i class="fa-solid fa-circle-check mr-1"></i>Bulan yang belum punya kolom Tugas Harian akan otomatis dibuatkan kolom <strong>Harian 1</strong> lalu diisi sesuai nilai siswa.
                            </p>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <label class="font-bold text-slate-700">Bulan yang Dilengkapi / Disamakan:</label>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="pilihSemuaBulanSalin()"
                                            class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] transition cursor-pointer">
                                        Semua Bulan
                                    </button>
                                    <button type="button" @click="pilihBulanLainSalin()"
                                            class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] transition cursor-pointer">
                                        Selain <span x-text="bulanLabels[activeBulan]"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5">
                                <template x-for="bNum in bulanOrder" :key="bNum">
                                    <label class="flex items-center justify-between gap-1.5 px-2.5 py-2 rounded-xl border cursor-pointer transition select-none"
                                           :class="salinTargets.includes(Number(bNum)) ? 'border-blue-400 bg-blue-50/70 text-blue-950 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                                        <span class="inline-flex items-center gap-1.5 min-w-0">
                                            <input type="checkbox"
                                                   :checked="salinTargets.includes(Number(bNum))"
                                                   @change="toggleSalinTarget(bNum)"
                                                   class="rounded text-blue-600 focus:ring-blue-500 border-slate-300 shrink-0">
                                            <span class="truncate" x-text="bulanLabels[bNum]"></span>
                                        </span>
                                        <span x-show="Number(bNum) === Number(activeBulan)"
                                              class="px-1 py-0.2 rounded bg-blue-100 text-blue-700 text-[9px] font-bold shrink-0">Acuan</span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="block font-bold text-slate-700">Cara Menyamakan Nilai:</label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                   :class="salinMode === 'kosong_saja' ? 'border-blue-400 bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" x-model="salinMode" value="kosong_saja" class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="font-bold text-slate-800 block">Lengkapi data yang masih kosong saja (Aman)</span>
                                    <span class="text-[11px] text-slate-500">Mengisi semua kotak kosong memakai nilai siswa yang sudah ada. Nilai yang sudah diinput guru <strong>tidak akan tertimpa</strong>.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                                   :class="salinMode === 'timpa' ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" x-model="salinMode" value="timpa" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                                <span>
                                    <span class="font-bold text-slate-800 block">Samakan semua nilai siswa (Timpa nilai berbeda)</span>
                                    <span class="text-[11px] text-slate-500">Menyamakan persis semua bulan &amp; komponen terpilih agar seragam dengan nilai acuan tiap siswa di bulan <span x-text="bulanLabels[activeBulan]"></span>.</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex items-center justify-end gap-2 shrink-0">
                        <button type="button" @click="modalSamakanBulan = false"
                                class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                            Batal
                        </button>
                        <button type="button"
                                @click="submitSamakanBulan()"
                                :disabled="salinLoading"
                                class="px-4 py-2 rounded-xl font-black text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-60 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid" :class="salinLoading ? 'fa-spinner fa-spin' : 'fa-copy'"></i>
                            <span x-text="salinLoading ? 'Menyamakan...' : 'Samakan Sekarang'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Kosongkan Nilai Formatif Bulanan -->
            <div id="modalKosongkanFormatifBulanan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
                <div class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-100 text-xs">
                    <div class="p-5 border-b border-rose-100 bg-rose-50/70 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center text-base">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-rose-950">Kosongkan Nilai Formatif</h3>
                                <p class="text-[11px] text-rose-700 mt-0.5">{{ $mapel->nama }} &bull; {{ $kelas->nama }}</p>
                            </div>
                        </div>
                        <button type="button" onclick="document.getElementById('modalKosongkanFormatifBulanan').classList.add('hidden')"
                                class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-500 hover:text-slate-700 flex items-center justify-center transition">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <form action="{{ route('kelas.mapel.nilai.formatif.kosongkan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">

                        <div class="p-3 bg-amber-50 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 leading-relaxed">
                            Pilih bulan yang ingin dikosongkan. Nilai formatif bulanan dan rincian harian pada bulan terpilih akan dihapus, lalu rata-rata rapor otomatis diperbarui.
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Bulan yang Dikosongkan:</label>
                            <select name="bulan" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-rose-500 focus:outline-none">
                                <option value="semua">Semua Bulan ({{ $semester === 'genap' ? 'JAN – JUN' : 'JUL – DES' }})</option>
                                @foreach($bulanSemester as $bNum => $bNama)
                                    <option value="{{ $bNum }}">Hanya Bulan {{ $bNama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl">
                            <label class="flex items-start gap-2 text-xs text-rose-950 cursor-pointer">
                                <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 rounded text-rose-600 focus:ring-rose-500 border-rose-300">
                                <span class="font-bold">Saya yakin ingin mengosongkan nilai formatif ini.</span>
                            </label>
                        </div>

                        <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick="document.getElementById('modalKosongkanFormatifBulanan').classList.add('hidden')"
                                    class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl font-black text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i>
                                <span>Ya, Kosongkan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

</div>

<!-- Indikator Status Autosave Real-Time -->
<div id="autosaveStatusPill"
     class="fixed bottom-20 md:bottom-5 right-4 md:right-5 z-50 hidden transition-all duration-300 pointer-events-none no-print">
    <div id="autosaveStatusInner"
         class="px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-white/95 text-slate-700 border-slate-200">
    </div>
</div>

<!-- Modal Edit Nama dan NIP Wali Kelas -->
@include('kelas.modal_edit_wali')

<!-- Modal Atur KKM Per Rombel -->
@include('kelas.modal_kkm', ['itemsMapel' => $allMapel])

<!-- Modal Import Nilai Excel / PDF -->
@include('nilai.modal_import_excel', ['activeMapel' => $mapel, 'periode' => ($semester === 'genap' ? 'sas' : 'sts')])

<!-- Modal Kosongkan Nilai Kelas -->
@include('nilai.modal_kosongkan_nilai', ['periode' => ($semester === 'genap' ? 'sas' : 'sts')])

<!-- Modal Dialog Cetak Universal (A4/F4, Cakupan Terpadu, Filter Mapel Opsional, Cek Kelengkapan) -->
@include('partials.modal_cetak_universal', [
    'kelas' => $kelas,
    'sekolah' => $sekolah ?? $kelas->sekolah,
    'mapelList' => $allMapel,
    'kelasSiswaList' => $kelasSiswaList,
    'tahun' => $tahun,
    'semester' => $semester,
])

<!-- ========================================================================================= -->
<!-- 4. JAVASCRIPT: NAVIGASI, FILTER KELENGKAPAN, & KEYBOARD SHORTCUTS                         -->
<!-- ========================================================================================= -->
<script>
    let pendingAutosaveCount = 0;
    let activeDebounceCount = 0;
    let autosavePillHideTimer = null;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const elementTimers = new WeakMap();
    const lastSavedValues = new WeakMap();
    const elementInFlight = new WeakMap();
    const elementQueuedResave = new WeakSet();
    const failedAutosaveElements = new Map(); // element -> retryFn

    function escapeHtmlText(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function updateAutosaveRetryButtons() {
        const hasFailed = failedAutosaveElements.size > 0;
        document.querySelectorAll('[data-autosave-retry-btn]').forEach(btn => {
            btn.classList.toggle('hidden', !hasFailed);
        });
    }

    function setAutosaveIndicator(state, message) {
        const pill = document.getElementById('autosaveStatusPill');
        const inner = document.getElementById('autosaveStatusInner');

        if (autosavePillHideTimer) {
            clearTimeout(autosavePillHideTimer);
            autosavePillHideTimer = null;
        }

        const safeText = escapeHtmlText(message || (state === 'saving' ? 'Menyimpan otomatis...' : (state === 'error' ? 'Gagal menyimpan otomatis' : 'Tersimpan otomatis')));

        let topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        let footerClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        let pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-emerald-50/95 text-emerald-800 border-emerald-200';
        let iconHtml = '<i class="fa-solid fa-circle-check text-[10px] text-emerald-600"></i>';

        if (state === 'pending') {
            topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
            footerClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
            pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-amber-50/95 text-amber-800 border-amber-200';
            iconHtml = '<i class="fa-solid fa-pen text-[10px] text-amber-600"></i>';
        } else if (state === 'saving') {
            topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
            footerClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
            pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-blue-50/95 text-blue-800 border-blue-200';
            iconHtml = '<i class="fa-solid fa-spinner fa-spin text-[10px] text-blue-600"></i>';
        } else if (state === 'error') {
            topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
            footerClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
            pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2.5 backdrop-blur-md bg-rose-50/95 text-rose-800 border-rose-300 pointer-events-auto';
            iconHtml = '<i class="fa-solid fa-triangle-exclamation text-[10px] text-rose-600"></i>';
        }

        const labelHtml = `${iconHtml}<span>${safeText}</span>`;

        document.querySelectorAll('[data-autosave-top-badge]').forEach(el => {
            el.className = topClass;
            el.innerHTML = labelHtml;
        });

        document.querySelectorAll('[data-autosave-footer-badge]').forEach(el => {
            el.className = footerClass;
            el.innerHTML = labelHtml;
        });

        if (pill && inner) {
            pill.classList.remove('hidden');
            inner.className = pillClass;
            if (state === 'error' && failedAutosaveElements.size > 0) {
                inner.innerHTML = `${labelHtml}<button type="button" onclick="window.retryNilaiAutosave && window.retryNilaiAutosave()" class="ml-1 px-2 py-0.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer transition">Coba Ulang</button>`;
            } else {
                inner.innerHTML = labelHtml;
            }

            if (state === 'saved') {
                autosavePillHideTimer = setTimeout(() => {
                    if (pendingAutosaveCount === 0 && activeDebounceCount === 0 && failedAutosaveElements.size === 0) {
                        pill.classList.add('hidden');
                    }
                }, 2800);
            }
        }

        updateAutosaveRetryButtons();
    }

    function parseNilaiRange(inputEl) {
        if (inputEl.validity && inputEl.validity.badInput) {
            return { valid: false, normalized: null, num: null };
        }
        const raw = inputEl.value.trim().replace(',', '.');
        if (raw === '') {
            return { valid: true, normalized: '', num: null };
        }
        if (!/^-?\d+(\.\d+)?$/.test(raw)) {
            return { valid: false, normalized: raw, num: null };
        }
        const num = Number(raw);
        if (!Number.isFinite(num) || num < 0 || num > 100) {
            return { valid: false, normalized: raw, num };
        }
        return { valid: true, normalized: String(Math.round(num * 10) / 10), num };
    }

    function flashElementSaved(el) {
        el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500', 'border-amber-400', 'bg-amber-50/40');
        el.classList.add('ring-2', 'ring-emerald-400');
        setTimeout(() => {
            el.classList.remove('ring-2', 'ring-emerald-400');
        }, 900);
    }

    function markElementPending(el, isPending) {
        if (isPending) {
            el.classList.add('border-amber-400', 'bg-amber-50/40');
        } else {
            el.classList.remove('border-amber-400', 'bg-amber-50/40');
        }
    }

    function markElementError(el, hasError) {
        if (hasError) {
            el.classList.remove('border-amber-400', 'bg-amber-50/40');
            el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
        } else {
            el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
        }
    }

    function cancelElementTimer(el) {
        const existing = elementTimers.get(el);
        if (existing) {
            clearTimeout(existing);
            elementTimers.delete(el);
            activeDebounceCount = Math.max(0, activeDebounceCount - 1);
        }
    }

    function scheduleElementAutosave(el, flushFn, delayMs = 400) {
        cancelElementTimer(el);
        markElementPending(el, true);
        setAutosaveIndicator('pending', 'Menyiapkan simpan otomatis...');
        activeDebounceCount++;
        const timerId = setTimeout(() => {
            elementTimers.delete(el);
            activeDebounceCount = Math.max(0, activeDebounceCount - 1);
            flushFn(el);
        }, delayMs);
        elementTimers.set(el, timerId);
    }

    async function postAutosaveJson(url, payload, options = {}) {
        const { keepalive = false, suppressSavedIndicator = false } = options;
        pendingAutosaveCount++;
        setAutosaveIndicator('saving', 'Menyimpan otomatis...');

        try {
            const response = await fetch(url, {
                method: 'POST',
                keepalive,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            let data = {};
            try {
                data = await response.json();
            } catch (_) {
                data = {};
            }

            if (!response.ok || !data.success) {
                const firstFieldError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                let errMsg = firstFieldError || data.message || 'Gagal menyimpan otomatis';
                if (response.status === 419) {
                    errMsg = 'Sesi habis, muat ulang halaman';
                }
                setAutosaveIndicator('error', errMsg);
                return { ok: false, status: response.status, data };
            }

            if (!suppressSavedIndicator && pendingAutosaveCount <= 1 && activeDebounceCount === 0 && failedAutosaveElements.size === 0) {
                const timeSuffix = data.saved_at ? ' ' + data.saved_at : '';
                setAutosaveIndicator('saved', 'Tersimpan otomatis' + timeSuffix);
            }
            return { ok: true, status: response.status, data };
        } catch (err) {
            setAutosaveIndicator('error', 'Koneksi terganggu, klik Coba Ulang');
            return { ok: false, status: 0, data: {} };
        } finally {
            pendingAutosaveCount = Math.max(0, pendingAutosaveCount - 1);
        }
    }

    // Mode autosave murni: cegah submit form penuh (mis. saat tekan Enter)
    ['formSingleComponent', 'formFormatifBulanan', 'formSiaPembiasaan'].forEach(id => {
        const formEl = document.getElementById(id);
        if (formEl) {
            formEl.addEventListener('submit', (e) => {
                e.preventDefault();
            });
        }
    });

    function runCellQueued(el, runner, options = {}) {
        if (elementInFlight.has(el)) {
            elementQueuedResave.add(el);
            return elementInFlight.get(el);
        }

        const task = (async () => {
            try {
                await runner(el, options);
            } finally {
                elementInFlight.delete(el);
                if (elementQueuedResave.has(el)) {
                    elementQueuedResave.delete(el);
                    await runCellQueued(el, runner, options);
                }
            }
        })();

        elementInFlight.set(el, task);
        return task;
    }

    function flushStsSasCell(inputEl, options = {}) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formSingleComponent');
        const url = form?.dataset.autosaveUrl;
        if (!form || !url || inputEl.disabled) return Promise.resolve();

        const parsed = parseNilaiRange(inputEl);
        if (!parsed.valid) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
            return Promise.resolve();
        }
        markElementError(inputEl, false);

        if (!options.force && !failedAutosaveElements.has(inputEl) && lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === parsed.normalized) {
            markElementPending(inputEl, false);
            return Promise.resolve();
        }

        return runCellQueued(inputEl, async (el, opts) => {
            const current = parseNilaiRange(el);
            if (!current.valid) return;
            const sentNormalized = current.normalized;
            const ksId = Number(el.dataset.ksId);

            const result = await postAutosaveJson(url, {
                mode: form.dataset.autosaveMode,
                kelas_siswa_id: ksId,
                tahun: Number(form.dataset.tahun),
                semester: form.dataset.semester,
                nilai: current.num === null ? null : sentNormalized,
            }, { keepalive: Boolean(opts.keepalive), suppressSavedIndicator: elementQueuedResave.has(el) });

            if (result.ok) {
                failedAutosaveElements.delete(el);
                lastSavedValues.set(el, sentNormalized);
                flashElementSaved(el);
                if (pendingAutosaveCount === 0 && activeDebounceCount === 0 && failedAutosaveElements.size === 0 && !elementQueuedResave.has(el)) {
                    setAutosaveIndicator('saved', 'Tersimpan otomatis' + (result.data.saved_at ? ' ' + result.data.saved_at : ''));
                }
            } else {
                failedAutosaveElements.set(el, () => flushStsSasCell(el, { force: true }));
                markElementError(el, true);
                updateAutosaveRetryButtons();
            }
        }, options);
    }

    function updateSingleComponentStatus(inputEl) {
        const kkm = parseFloat(inputEl.dataset.kkm || '70');
        const targetId = inputEl.dataset.statusTarget;
        const targetEl = targetId ? document.getElementById(targetId) : null;
        const parsed = parseNilaiRange(inputEl);

        if (!parsed.valid) {
            cancelElementTimer(inputEl);
            markElementError(inputEl, true);
            inputEl.classList.add('bg-rose-50', 'text-rose-700');
            if (targetEl) {
                targetEl.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300"><i class="fa-solid fa-circle-xmark text-[10px]"></i> Harus 0–100</span>';
            }
            setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
            return;
        }

        markElementError(inputEl, false);
        const val = parsed.num;

        if (val !== null && val < kkm) {
            inputEl.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-400');
            inputEl.classList.remove('border-slate-300', 'bg-white');
        } else {
            inputEl.classList.remove('bg-rose-50', 'text-rose-700', 'border-rose-400');
            inputEl.classList.add('border-slate-300', 'bg-white');
        }

        if (targetEl) {
            if (val === null) {
                targetEl.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Belum Diisi</span>';
            } else if (val >= kkm) {
                targetEl.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-check text-[10px]"></i> Tuntas</span>';
            } else {
                targetEl.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Belum Tuntas</span>';
            }
        }

        if (lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === parsed.normalized && !failedAutosaveElements.has(inputEl)) {
            cancelElementTimer(inputEl);
            markElementPending(inputEl, false);
            return;
        }

        const form = document.getElementById('formSingleComponent');
        if (form && form.dataset.autosaveUrl) {
            scheduleElementAutosave(inputEl, flushStsSasCell, 400);
        }
    }

    // Manajemen Filter Kelengkapan pada Lembar Nilai Rapor (Read-Only)
    let currentFilter = 'semua';

    function setFilterKelengkapan(mode) {
        currentFilter = mode;
        const btnSemua = document.getElementById('btnFilterSemua');
        const btnBelum = document.getElementById('btnFilterBelum');
        const btnLengkap = document.getElementById('btnFilterLengkap');

        [btnSemua, btnBelum, btnLengkap].forEach(b => {
            if (!b) return;
            b.className = 'filter-pill-btn px-2.5 py-1 rounded-md transition-all text-slate-600 hover:text-slate-900 hover:bg-white/60 cursor-pointer';
        });

        if (mode === 'semua' && btnSemua) {
            btnSemua.className = 'filter-pill-btn px-2.5 py-1 rounded-md transition-all shadow-xs bg-white text-slate-900 font-bold cursor-pointer';
        } else if (mode === 'belum' && btnBelum) {
            btnBelum.className = 'filter-pill-btn px-2.5 py-1 rounded-md transition-all shadow-xs bg-white text-slate-900 font-bold cursor-pointer';
        } else if (mode === 'lengkap' && btnLengkap) {
            btnLengkap.className = 'filter-pill-btn px-2.5 py-1 rounded-md transition-all shadow-xs bg-white text-emerald-800 font-bold cursor-pointer';
        }

        applyCurrentFilter();
    }

    function applyCurrentFilter() {
        const rows = document.querySelectorAll('.student-grade-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const isComplete = row.dataset.complete === 'true';
            let show = true;
            if (currentFilter === 'belum') {
                show = !isComplete;
            } else if (currentFilter === 'lengkap') {
                show = isComplete;
            }

            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        const emptyRow = document.getElementById('rowEmptyFilter');
        if (emptyRow) {
            emptyRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
        }
    }

    function flushFormatifCell(inputEl, options = {}) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formFormatifBulanan');
        const url = form?.dataset.autosaveUrl;
        if (!form || !url || inputEl.disabled) return Promise.resolve();

        const parsed = parseNilaiRange(inputEl);
        if (!parsed.valid) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
            return Promise.resolve();
        }
        markElementError(inputEl, false);

        if (!options.force && !failedAutosaveElements.has(inputEl) && lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === parsed.normalized) {
            markElementPending(inputEl, false);
            return Promise.resolve();
        }

        return runCellQueued(inputEl, async (el, opts) => {
            const current = parseNilaiRange(el);
            if (!current.valid) return;
            const sentNormalized = current.normalized;
            const ksId = Number(el.dataset.siswaId);
            const bulanRaw = el.dataset.bulan;

            const result = await postAutosaveJson(url, {
                mode: 'formatif',
                kelas_siswa_id: ksId,
                tahun: Number(form.dataset.tahun),
                semester: form.dataset.semester,
                bulan: bulanRaw ? Number(bulanRaw) : null,
                jenis: el.dataset.jenis || 'teori',
                nilai: current.num === null ? null : sentNormalized,
            }, { keepalive: Boolean(opts.keepalive), suppressSavedIndicator: elementQueuedResave.has(el) });

            if (result.ok) {
                failedAutosaveElements.delete(el);
                lastSavedValues.set(el, sentNormalized);
                flashElementSaved(el);
                const rataEl = document.getElementById('rata_formatif_' + ksId);
                if (rataEl && result.data.rata_formatif !== undefined) {
                    const valSpan = rataEl.querySelector('[data-rata-val]');
                    const countSpan = rataEl.querySelector('[data-rata-count]');
                    if (valSpan) {
                        valSpan.textContent = result.data.rata_formatif ?? '-';
                    } else {
                        rataEl.textContent = result.data.rata_formatif ?? '-';
                    }
                    if (countSpan) {
                        let filled = 0;
                        document.querySelectorAll('.input-formatif-bulan[data-siswa-id="' + ksId + '"]').forEach(inp => {
                            if (inp.value.trim() !== '') filled++;
                        });
                        countSpan.textContent = filled > 0 ? ('dari ' + filled + ' nilai') : '0 nilai';
                    }
                }
                if (pendingAutosaveCount === 0 && activeDebounceCount === 0 && failedAutosaveElements.size === 0 && !elementQueuedResave.has(el)) {
                    setAutosaveIndicator('saved', 'Tersimpan otomatis' + (result.data.saved_at ? ' ' + result.data.saved_at : ''));
                }
            } else {
                failedAutosaveElements.set(el, () => flushFormatifCell(el, { force: true }));
                markElementError(el, true);
                updateAutosaveRetryButtons();
            }
        }, options);
    }

    window.applyFormatifBulananSnapshot = function (data) {
        if (!data) return;

        const nilaiMap = data.nilai_map || {};
        const praktikMap = data.praktik_map || {};
        const prak1Map = data.prak1_map || {};
        const prak2Map = data.prak2_map || {};
        const rataMap = data.rata_map || {};

        document.querySelectorAll('.input-formatif-bulan').forEach(el => {
            const ksId = el.dataset.siswaId;
            const bulan = el.dataset.bulan;
            const jenis = el.dataset.jenis;
            if (!ksId) return;

            let nextVal = null;
            if (jenis === 'praktik_1' && prak1Map[ksId] !== undefined) {
                nextVal = prak1Map[ksId];
            } else if (jenis === 'praktik_2' && prak2Map[ksId] !== undefined) {
                nextVal = prak2Map[ksId];
            } else if (bulan) {
                if (jenis === 'teori' && nilaiMap[ksId] && nilaiMap[ksId][bulan] !== undefined) {
                    nextVal = nilaiMap[ksId][bulan];
                } else if (jenis === 'praktik' && praktikMap[ksId] && praktikMap[ksId][bulan] !== undefined) {
                    nextVal = praktikMap[ksId][bulan];
                }
            }

            if (nextVal !== null) {
                const prev = el.value;
                el.value = nextVal;
                const parsed = parseNilaiRange(el);
                lastSavedValues.set(el, parsed.valid ? parsed.normalized : el.value.trim());
                markElementPending(el, false);
                markElementError(el, false);
                if (prev !== String(nextVal) && el.offsetParent !== null) {
                    flashElementSaved(el);
                }
            }
        });

        Object.entries(rataMap).forEach(([ksId, info]) => {
            const rataEl = document.getElementById('rata_formatif_' + ksId);
            if (!rataEl || !info) return;
            const valSpan = rataEl.querySelector('[data-rata-val]');
            const countSpan = rataEl.querySelector('[data-rata-count]');
            if (valSpan) {
                valSpan.textContent = info.rata ?? '-';
            }
            if (countSpan) {
                const cnt = Number(info.count || 0);
                countSpan.textContent = cnt > 0 ? ('dari ' + cnt + ' nilai') : '0 nilai';
            }
        });
    };

    window.applySumatifSnapshot = function (data, activeMode) {
        if (!data) return;

        const scoreMap = activeMode === 'sts' ? (data.sts_map || {}) : (data.sas_map || {});
        const rataMap = data.rata_map || {};

        document.querySelectorAll('#formSingleComponent input[data-ks-id]').forEach(el => {
            const ksId = el.dataset.ksId;
            if (!ksId || scoreMap[ksId] === undefined) return;

            const prev = el.value;
            const nextVal = String(scoreMap[ksId] ?? '');
            el.value = nextVal;

            const parsed = parseNilaiRange(el);
            lastSavedValues.set(el, parsed.valid ? parsed.normalized : el.value.trim());
            failedAutosaveElements.delete(el);
            markElementPending(el, false);
            markElementError(el, false);
            updateSingleComponentStatus(el);

            if (prev !== nextVal) {
                flashElementSaved(el);
            }
        });

        Object.entries(rataMap).forEach(([ksId, info]) => {
            const refEl = document.getElementById('rata_fmt_ref_' + ksId);
            if (!refEl || !info) return;
            refEl.textContent = (info.rata && info.rata !== '-') ? info.rata : '–';
        });

        updateAutosaveRetryButtons();
    };

    function flushSiaCell(inputEl, isBlur = false, options = {}) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formSiaPembiasaan');
        const url = form?.dataset.autosavePembiasaanUrl;
        if (!form || !url || inputEl.disabled) return Promise.resolve();

        let raw = inputEl.value.trim();
        if (raw === '') {
            if (!isBlur) return Promise.resolve();
            raw = '0';
            inputEl.value = '0';
        }

        if (!/^\d+$/.test(raw)) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Jumlah hari harus berupa angka >= 0');
            return Promise.resolve();
        }
        markElementError(inputEl, false);

        if (!options.force && !failedAutosaveElements.has(inputEl) && lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === raw) {
            markElementPending(inputEl, false);
            return Promise.resolve();
        }

        return runCellQueued(inputEl, async (el, opts) => {
            const valStr = el.value.trim() === '' ? '0' : el.value.trim();
            if (!/^\d+$/.test(valStr)) return;

            const result = await postAutosaveJson(url, {
                kelas_siswa_id: Number(el.dataset.ksId),
                periode: form.dataset.periode,
                field: el.dataset.field,
                value: Number(valStr),
            }, { keepalive: Boolean(opts.keepalive), suppressSavedIndicator: elementQueuedResave.has(el) });

            if (result.ok) {
                failedAutosaveElements.delete(el);
                lastSavedValues.set(el, valStr);
                flashElementSaved(el);
                if (pendingAutosaveCount === 0 && activeDebounceCount === 0 && failedAutosaveElements.size === 0 && !elementQueuedResave.has(el)) {
                    setAutosaveIndicator('saved', 'Tersimpan otomatis' + (result.data.saved_at ? ' ' + result.data.saved_at : ''));
                }
            } else {
                failedAutosaveElements.set(el, () => flushSiaCell(el, true, { force: true }));
                markElementError(el, true);
                updateAutosaveRetryButtons();
            }
        }, options);
    }

    async function flushPembiasaanSelect(sel, options = {}) {
        const form = document.getElementById('formSiaPembiasaan');
        const url = form?.dataset.autosavePembiasaanUrl;
        if (!form || !url || sel.disabled) return;

        if (!options.force && !failedAutosaveElements.has(sel) && lastSavedValues.get(sel) === sel.value) {
            return;
        }

        const sentValue = sel.value;
        const result = await postAutosaveJson(url, {
            kelas_siswa_id: Number(sel.dataset.ksId),
            periode: form.dataset.periode,
            field: 'pembiasaan',
            pembiasaan_id: Number(sel.dataset.pembiasaanId),
            value: sentValue,
        }, { keepalive: Boolean(options.keepalive) });

        if (result.ok) {
            failedAutosaveElements.delete(sel);
            lastSavedValues.set(sel, sentValue);
            flashElementSaved(sel);
        } else {
            failedAutosaveElements.set(sel, () => flushPembiasaanSelect(sel, { force: true }));
            markElementError(sel, true);
            updateAutosaveRetryButtons();
        }
    }

    async function batchAutosavePembiasaanSelects(selects) {
        const form = document.getElementById('formSiaPembiasaan');
        const url = form?.dataset.autosavePembiasaanUrl;
        if (!form || !url || selects.length === 0) return;

        const enabledSelects = selects.filter(sel => !sel.disabled);
        if (enabledSelects.length === 0) return;

        const items = enabledSelects.map(sel => ({
            kelas_siswa_id: Number(sel.dataset.ksId),
            field: 'pembiasaan',
            pembiasaan_id: Number(sel.dataset.pembiasaanId),
            value: sel.value,
        }));

        const chunkSize = 250;
        let allOk = true;
        let lastSavedAt = '';

        for (let i = 0; i < items.length; i += chunkSize) {
            const chunk = items.slice(i, i + chunkSize);
            const result = await postAutosaveJson(url, {
                periode: form.dataset.periode,
                items: chunk,
            }, { suppressSavedIndicator: true });

            if (!result.ok) {
                allOk = false;
                break;
            }
            lastSavedAt = result.data.saved_at || lastSavedAt;
        }

        if (allOk) {
            enabledSelects.forEach(sel => {
                failedAutosaveElements.delete(sel);
                lastSavedValues.set(sel, sel.value);
                flashElementSaved(sel);
            });
            setAutosaveIndicator('saved', `Tersimpan otomatis (${enabledSelects.length} isian) ${lastSavedAt}`.trim());
        } else {
            enabledSelects.forEach(sel => {
                failedAutosaveElements.set(sel, () => flushPembiasaanSelect(sel, { force: true }));
            });
            updateAutosaveRetryButtons();
        }
    }

    async function isiSemuaBaik(pembiasaanId) {
        const selects = Array.from(document.querySelectorAll('.select-pembiasaan-' + pembiasaanId));
        selects.forEach(sel => {
            if (!sel.disabled) sel.value = 'Baik';
        });
        await batchAutosavePembiasaanSelects(selects);
    }

    async function isiSemuaPembiasaanSekelasBaik() {
        const selects = Array.from(document.querySelectorAll('select[class*="select-pembiasaan-"]'));
        selects.forEach(sel => {
            if (!sel.disabled) sel.value = 'Baik';
        });
        await batchAutosavePembiasaanSelects(selects);
    }

    async function flushAllNilaiPending(keepalive = false) {
        const tasks = [];

        document.querySelectorAll('.input-nilai-sts, .input-nilai-sas').forEach(el => {
            if (el.disabled) return;
            const p = parseNilaiRange(el);
            if (elementTimers.has(el) || failedAutosaveElements.has(el) || (p.valid && lastSavedValues.get(el) !== p.normalized)) {
                tasks.push(flushStsSasCell(el, { keepalive, force: failedAutosaveElements.has(el) }));
            } else if (elementInFlight.has(el)) {
                tasks.push(elementInFlight.get(el));
            }
        });

        document.querySelectorAll('.input-formatif-bulan').forEach(el => {
            if (el.disabled) return;
            const p = parseNilaiRange(el);
            if (elementTimers.has(el) || failedAutosaveElements.has(el) || (p.valid && lastSavedValues.get(el) !== p.normalized)) {
                tasks.push(flushFormatifCell(el, { keepalive, force: failedAutosaveElements.has(el) }));
            } else if (elementInFlight.has(el)) {
                tasks.push(elementInFlight.get(el));
            }
        });

        document.querySelectorAll('.input-sia-kehadiran').forEach(el => {
            if (el.disabled) return;
            const raw = el.value.trim() || '0';
            if (elementTimers.has(el) || failedAutosaveElements.has(el) || lastSavedValues.get(el) !== raw) {
                tasks.push(flushSiaCell(el, true, { keepalive, force: failedAutosaveElements.has(el) }));
            } else if (elementInFlight.has(el)) {
                tasks.push(elementInFlight.get(el));
            }
        });

        if (tasks.length > 0) {
            await Promise.allSettled(tasks);
        }
    }

    window.retryNilaiAutosave = async function () {
        const entries = Array.from(failedAutosaveElements.entries());
        if (entries.length === 0) return;
        await Promise.allSettled(entries.map(([, fn]) => fn()));
    };

    window.addEventListener('beforeunload', function(e) {
        if (pendingAutosaveCount > 0 || activeDebounceCount > 0 || failedAutosaveElements.size > 0) {
            flushAllNilaiPending(true);
            e.preventDefault();
            e.returnValue = 'Ada perubahan nilai yang sedang disimpan!';
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            flushAllNilaiPending(true);
        }
    });

    window.addEventListener('pagehide', () => {
        flushAllNilaiPending(true);
    });

    function moveVerticalBySelector(selector, currentRow, direction) {
        let nextRow = currentRow + direction;
        while (nextRow >= 0 && nextRow < 500) {
            const target = document.querySelector(`${selector}[data-row-index="${nextRow}"], ${selector}[data-row="${nextRow}"]`);
            if (!target) break;
            if (!target.disabled && target.offsetParent !== null) {
                target.focus();
                target.select();
                return;
            }
            nextRow += direction;
        }
    }

    // Keyboard Navigation: Enter / ArrowDown pindah ke baris berikutnya, ArrowUp ke sebelumnya, Ctrl+S flush autosave
    document.addEventListener('keydown', function(e) {
        if (!e.target) return;

        if (e.target.classList.contains('input-nilai-sts') || e.target.classList.contains('input-nilai-sas')) {
            const cls = e.target.classList.contains('input-nilai-sts') ? '.input-nilai-sts' : '.input-nilai-sas';
            const currentRow = parseInt(e.target.dataset.row, 10);

            if (e.key === 'Enter' || e.key === 'ArrowDown') {
                e.preventDefault();
                flushStsSasCell(e.target);
                moveVerticalBySelector(cls, currentRow, 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                flushStsSasCell(e.target);
                moveVerticalBySelector(cls, currentRow, -1);
            }
        } else if (e.target.classList.contains('input-formatif-bulan')) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                flushFormatifCell(e.target);
                const jenis = e.target.dataset.jenis || '';
                const bulan = e.target.dataset.bulan;
                const colSelector = bulan
                    ? `.input-formatif-bulan[data-jenis="${jenis}"][data-bulan="${bulan}"]`
                    : `.input-formatif-bulan[data-jenis="${jenis}"]`;
                moveVerticalBySelector(colSelector, parseInt(e.target.dataset.rowIndex, 10), e.key === 'ArrowUp' ? -1 : 1);
            }
        } else if (e.target.classList.contains('input-sia-kehadiran')) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                flushSiaCell(e.target, true);
                const field = e.target.dataset.field || '';
                moveVerticalBySelector(`.input-sia-kehadiran[data-field="${field}"]`, parseInt(e.target.dataset.rowIndex, 10), e.key === 'ArrowUp' ? -1 : 1);
            }
        }

        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            const hasAutosaveForm =
                document.getElementById('formSingleComponent') ||
                document.getElementById('formFormatifBulanan') ||
                document.getElementById('formSiaPembiasaan') ||
                document.getElementById('formEkstrakurikuler');
            if (hasAutosaveForm) {
                e.preventDefault();
                flushAllNilaiPending(false).then(() => {
                    if (failedAutosaveElements.size === 0 && pendingAutosaveCount === 0) {
                        setAutosaveIndicator('saved', 'Semua nilai sudah tersimpan otomatis');
                    }
                });
            }
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        // Cegah scroll mouse mengubah angka secara tidak sengaja pada semua input angka nilai
        document.querySelectorAll('.input-nilai-sts, .input-nilai-sas, .input-formatif-bulan, .input-sia-kehadiran').forEach(el => {
            el.addEventListener('wheel', (e) => {
                if (document.activeElement === el) {
                    e.preventDefault();
                }
            }, { passive: false });
        });

        // 1. Bind STS & SAS onblur/onchange flush + seed initial normalized values
        document.querySelectorAll('.input-nilai-sts, .input-nilai-sas').forEach(el => {
            const parsed = parseNilaiRange(el);
            lastSavedValues.set(el, parsed.valid ? parsed.normalized : el.value.trim());
            el.addEventListener('change', () => flushStsSasCell(el));
            el.addEventListener('blur', () => flushStsSasCell(el));
        });

        // 2. Bind Formatif Bulanan & Praktikum autosave
        document.querySelectorAll('.input-formatif-bulan').forEach(el => {
            const parsed = parseNilaiRange(el);
            lastSavedValues.set(el, parsed.valid ? parsed.normalized : el.value.trim());
            el.addEventListener('input', () => {
                const check = parseNilaiRange(el);
                if (!check.valid) {
                    cancelElementTimer(el);
                    markElementError(el, true);
                    setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
                    return;
                }
                markElementError(el, false);
                if (lastSavedValues.has(el) && lastSavedValues.get(el) === check.normalized && !failedAutosaveElements.has(el)) {
                    cancelElementTimer(el);
                    markElementPending(el, false);
                    return;
                }
                scheduleElementAutosave(el, flushFormatifCell, 400);
            });
            el.addEventListener('change', () => flushFormatifCell(el));
            el.addEventListener('blur', () => flushFormatifCell(el));
        });

        // 3. Bind Tab Pembiasaan & Kehadiran (SIA)
        document.querySelectorAll('.input-sia-kehadiran').forEach(el => {
            lastSavedValues.set(el, el.value.trim() || '0');
            el.addEventListener('input', () => {
                const raw = el.value.trim();
                if (raw !== '' && !/^\d+$/.test(raw)) {
                    cancelElementTimer(el);
                    markElementError(el, true);
                    setAutosaveIndicator('error', 'Jumlah hari harus berupa angka >= 0');
                    return;
                }
                markElementError(el, false);
                scheduleElementAutosave(el, () => flushSiaCell(el, false), 400);
            });
            el.addEventListener('change', () => flushSiaCell(el, true));
            el.addEventListener('blur', () => flushSiaCell(el, true));
        });

        document.querySelectorAll('.select-pembiasaan-autosave').forEach(sel => {
            lastSavedValues.set(sel, sel.value);
            sel.addEventListener('change', () => flushPembiasaanSelect(sel));
        });

        // Flush perubahan yang masih tertunda sebelum navigasi ke Lembar Nilai Rapor
        document.querySelectorAll('[data-flush-before-nav]').forEach(link => {
            link.addEventListener('click', async (e) => {
                if (pendingAutosaveCount > 0 || activeDebounceCount > 0 || failedAutosaveElements.size > 0) {
                    e.preventDefault();
                    await flushAllNilaiPending(true);
                    window.location.href = link.href;
                }
            });
        });

        const focusedInput = document.querySelector('[autofocus]');
        if (focusedInput) {
            focusedInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            focusedInput.select();
        }

        @if(auth()->user()->isKepsek())
        // Mode Pantau Kepala Sekolah (Read-Only): kunci seluruh input & tombol aksi tulis pada form nilai
        document.querySelectorAll('form input:not([type="hidden"]), form select, form textarea').forEach(el => {
            if (el.closest('.dropdown')) return;
            el.setAttribute('disabled', 'disabled');
            el.classList.add('cursor-not-allowed', 'bg-slate-50/80');
        });
        document.querySelectorAll('form button[type="submit"], [onclick*="modalKosongkan"], [onclick*="modalTambahKolom"], [onclick*="isiSemua"], [onclick*="fillAllEkskul"], [data-formatif-quick-action]').forEach(btn => {
            if (btn.closest('.dropdown')) return;
            btn.classList.add('hidden');
        });
        @endif
    });
</script>
@endsection
