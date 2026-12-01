@extends('layouts.app')

@section('title', $tab === 'pembiasaan' ? 'Pembiasaan & Kehadiran - ' . $kelas->nama : 'Nilai ' . ($mapel->nama ?? 'Mapel') . ' - ' . $kelas->nama)

@section('content')
<div class="space-y-6 pb-20">

    <!-- 1. HEADER KELAS & MAPEL (CLEAN & COMPACT) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col gap-3.5 relative z-20">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                <a href="{{ route('kelas.show', $kelas->id) }}" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition shrink-0" title="Kembali ke Kelas">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @php
                            $badgeMap = [
                                'pembiasaan' => ['bg-amber-100 text-amber-800 border-amber-200', 'Tab Pembiasaan & Kehadiran (SIA)'],
                                'formatif' => ['bg-blue-100 text-blue-800 border-blue-200', 'Form Input Formatif Bulanan'],
                                'sts' => ['bg-amber-100 text-amber-800 border-amber-200', 'Form Input Nilai STS'],
                                'sas' => ['bg-indigo-100 text-indigo-800 border-indigo-200', 'Form Input Nilai SAS'],
                                'rapor' => ['bg-emerald-100 text-emerald-800 border-emerald-200', 'Catatan Guru (Otomatis)'],
                                'mapel' => ['bg-emerald-100 text-emerald-800 border-emerald-200', 'Lembar Nilai Rapor (Read-Only)'],
                            ];
                            [$badgeClass, $badgeLabel] = $badgeMap[$tab] ?? $badgeMap['mapel'];
                        @endphp
                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider border {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>
                        @if(isset($kelasList) && $kelasList->count() > 1)
                            <div class="relative inline-block text-left"
                                 :class="{ 'z-40': open }"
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
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-bold bg-slate-100 hover:bg-slate-200/80 text-slate-800 border border-slate-200/90 shadow-2xs transition cursor-pointer">
                                    <i class="fa-solid fa-layer-group text-blue-600 text-[10px]"></i>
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
                                     class="absolute left-0 mt-1.5 w-48 bg-white rounded-xl shadow-xl border border-slate-200/90 py-1.5 z-50"
                                     style="display: none;">
                                    <div class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 mb-1">
                                        Pindah Kelas
                                    </div>
                                    <div class="max-h-60 overflow-y-auto px-1 space-y-0.5">
                                        @foreach($kelasList as $kOpt)
                                            @php $isActiveKelas = $kOpt->id === $kelas->id; @endphp
                                            <a href="{{ route('kelas.input-nilai', ['kelas' => $kOpt->id, 'mapel_id' => $mapel->id ?? null, 'tab' => $tab, 'tahun' => $tahun]) }}"
                                               class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition {{ $isActiveKelas ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                                                <span class="flex items-center gap-2">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $isActiveKelas ? 'bg-blue-600' : 'bg-slate-300' }}"></span>
                                                    <span>{{ $kOpt->nama }}</span>
                                                </span>
                                                @if($isActiveKelas)
                                                    <i class="fa-solid fa-check text-blue-600 text-[10px]"></i>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <span class="font-bold text-slate-700">{{ $kelas->nama }}</span>
                        @endif
                        <span class="text-slate-300">|</span>
                        <span class="font-medium text-slate-500">
                            {{ $tahunAjaran->nama_lengkap ?? ('Semester ' . ucfirst($semester) . ' • TP ' . $tahun) }}
                        </span>
                    </div>

                    @if($tab === 'pembiasaan')
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight mt-1.5 flex flex-wrap items-center gap-2">
                            <span>Pembiasaan Karakter &amp; Absensi (SIA)</span>
                            <span class="text-[11px] font-extrabold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                Periode: {{ strtoupper($periodeSia) }}
                            </span>
                        </h1>
                    @else
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight mt-1.5 flex flex-wrap items-center gap-2">
                            <span>{{ $mapel->nama }}</span>
                            <span class="text-[11px] font-extrabold px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200/80 font-mono">
                                KKM {{ $kkm }}
                            </span>
                        </h1>
                    @endif
                </div>
            </div>

            <!-- Toolbar Kanan: Tombol Cetak & Menu "⋯ Lainnya" -->
            <div class="flex flex-wrap items-center gap-2 shrink-0 relative z-30">
                <!-- DROPDOWN CETAK UTAMA (4 GRUP BERSIH, KOLEKTIF SEMUA MAPEL, CAKUPAN TERPADU) -->
                @include('partials.dropdown_cetak_menu', [
                    'label' => 'Cetak',
                    'buttonClass' => 'px-3.5 py-2 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition shadow-sm flex items-center gap-1.5 cursor-pointer',
                ])

                <!-- DROPDOWN "⋯ LAINNYA" (PUSAT ALAT BANTU PENILAIAN LENGKAP) -->
                <div class="dropdown relative inline-block text-left" 
                     :class="{ 'z-50': open, 'z-10': !open }"
                     x-data="{ 
                         open: false,
                         id: 'dropdown_alat_bantu',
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
                    <button type="button" @click="toggle()"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition flex items-center gap-1.5 cursor-pointer shadow-2xs">
                        <i class="fa-solid fa-ellipsis"></i>
                        <span>Menu &amp; Alat Bantu</span>
                        <i class="fa-solid fa-chevron-down text-[9px] opacity-70 ml-0.5 transition-transform" :class="{ 'rotate-180': open }"></i>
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
                         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 sm:hidden"
                         style="display: none;"></div>

                    <div x-show="open" 
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                         x-transition:enter-end="translate-y-0 sm:opacity-100 sm:scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="translate-y-0 sm:opacity-100 sm:scale-100"
                         x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                         class="dropdown-menu absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-2xl border border-slate-200 py-2 z-50 divide-y divide-slate-100 max-h-[70vh] sm:max-h-[80vh] overflow-y-auto scrollbar-thin"
                         style="display: none;">

                        <!-- Mobile Header & Drag Handle (Khusus HP <=640px) -->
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
                            <a href="{{ route('kelas.sia-pembiasaan.template', ['kelas' => $kelas->id, 'format' => 'xlsx', 'periode' => $periodeSia]) }}"
                               class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-amber-700 transition">
                                <i class="fa-solid fa-star text-amber-500 w-4 text-center"></i>
                                <span>Unduh Template Pembiasaan (SIA)</span>
                            </a>
                        </div>

                        <!-- Grup 2: Rincian Nilai Formatif -->
                        <div class="py-1">
                            <div class="px-3.5 py-1 text-[10px] font-black uppercase text-slate-400 bg-slate-50 tracking-wider">
                                Formatif Bulanan &amp; TP
                            </div>
                            @if($mapel)
                                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                                   class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition">
                                    <i class="fa-solid fa-calendar-days text-blue-500 w-4 text-center"></i>
                                    <span>Input Nilai Bulanan (JUL-DES)</span>
                                </a>
                                <a href="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun]) }}"
                                   class="flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition">
                                    <i class="fa-solid fa-list-check text-blue-500 w-4 text-center"></i>
                                    <span>Penilaian Formatif Harian (TP)</span>
                                </a>
                            @endif
                        </div>

                        <!-- Grup 3: Pengaturan KKM & Reset Nilai -->
                        @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                            <div class="py-1">
                                <div class="px-3.5 py-1 text-[10px] font-black uppercase text-slate-400 bg-slate-50 tracking-wider">
                                    Pengaturan &amp; Reset
                                </div>
                                <button type="button" @click="open = false; document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-amber-800 hover:bg-amber-50 transition cursor-pointer">
                                    <i class="fa-solid fa-user-pen text-amber-600 w-4 text-center"></i>
                                    <span>Edit Wali Kelas &amp; NIP</span>
                                </button>
                                <button type="button" @click="open = false; document.getElementById('modalEditKkmKelas').classList.remove('hidden')"
                                        class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-purple-800 hover:bg-purple-50 transition cursor-pointer">
                                    <i class="fa-solid fa-sliders text-purple-600 w-4 text-center"></i>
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
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-amber-700 hover:bg-amber-50 transition">
                                            <i class="fa-solid fa-lock-open text-amber-500 w-4 text-center"></i>
                                            <span>Buka Kunci Nilai Rapor</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <form action="{{ route('kelas.mapel.nilai.kunci', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" onsubmit="return confirm('Kunci nilai rapor mata pelajaran ini?')">
                                    @csrf
                                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                                    <input type="hidden" name="semester" value="{{ $semester }}">
                                    <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        <i class="fa-solid fa-lock text-slate-500 w-4 text-center"></i>
                                        <span>Kunci Nilai Rapor</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- MENU INPUT NILAI (GANTI TOMBOL MODE INPUT) & STATUS KUNCI -->
                @include('kelas.mapel.partials.input_nilai_dropdown', ['activeMode' => $tab])

                @if($isAnyLocked)
                    <span class="inline-flex items-center px-3 py-2 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                        <i class="fa-solid fa-lock mr-1.5 text-emerald-600"></i> Terkunci
                    </span>
                @endif
            </div>
        </div>

        <!-- Baris Metadata Rapi (Tanpa bullet menggantung) -->
        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs text-slate-600">
            @if($tab === 'pembiasaan')
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-user-tie text-slate-400"></i>
                        <span>Wali Kelas: <strong class="text-slate-800">{{ $kelas->nama_wali }}</strong></span>
                        @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                            <button type="button" onclick="document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition cursor-pointer"
                                    title="Ubah Nama atau NIP Wali Kelas">
                                <i class="fa-solid fa-user-pen text-amber-600 text-[10px]"></i>
                                <span>Edit</span>
                            </button>
                        @endif
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-users text-slate-400"></i>
                        <span>Total: <strong class="text-slate-800">{{ $totalSiswa }} Siswa</strong></span>
                    </span>
                </div>
                <span class="text-[11px] text-slate-400">Catatan kehadiran dan karakter terhubung otomatis ke rapor siswa</span>
            @else
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-chalkboard-user text-slate-400"></i>
                        <span>Guru Pengampu: <strong class="text-slate-800">{{ $guruPengampu ? $guruPengampu->nama : ($kelas->nama_wali ?? 'Belum ditentukan') }}</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-user-tie text-slate-400"></i>
                        <span>Wali Kelas: <strong class="text-slate-800">{{ $kelas->nama_wali }}</strong></span>
                        @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                            <button type="button" onclick="document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition cursor-pointer"
                                    title="Ubah Nama atau NIP Wali Kelas">
                                <i class="fa-solid fa-user-pen text-amber-600 text-[10px]"></i>
                                <span>Edit</span>
                            </button>
                        @endif
                    </span>
                </div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50/70 border border-indigo-100 text-[11px] font-semibold text-indigo-700 font-mono">
                    <i class="fa-solid fa-calculator text-indigo-400"></i>
                    <span>Formatif {{ $bobotFormatif }}% &middot; STS {{ $bobotUts }}% &middot; SAS {{ $bobotUas }}%</span>
                </div>
            @endif
        </div>
    </div>

    @if(auth()->user()->isKepsek())
        <div class="px-4 py-3 rounded-2xl bg-indigo-50 border border-indigo-200/80 text-indigo-900 text-xs flex flex-wrap items-center justify-between gap-2 shadow-2xs">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-eye text-xs"></i>
                </span>
                <div>
                    <span class="font-bold">Mode Pantau Kepala Sekolah (Read-Only)</span>
                    <span class="text-indigo-700 block sm:inline sm:ml-1.5">&mdash; Anda dapat memantau seluruh kelas, mata pelajaran, progres guru, dan mencetak laporan tanpa mengubah data nilai.</span>
                </div>
            </div>
        </div>
    @endif

    <!-- 2. TAB NAVIGASI UTAMA (MATA PELAJARAN + TAB PEMBIASAAN) -->
    <div class="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-2 overflow-x-auto scrollbar-thin">
        <div class="flex items-center gap-1.5 min-w-max">
            <!-- TABS MATA PELAJARAN DENGAN PROGRES (Contoh: 12/30) -->
            @php
                $mapelSwitchTab = in_array($tab, ['formatif', 'sts', 'sas', 'rapor', 'mapel'], true) ? $tab : 'mapel';
            @endphp
            @foreach($allMapel as $m)
                @php
                    $isCurrentMapel = ($tab !== 'pembiasaan' && $m->id === $mapel->id);
                    $doneCount = $progressMapel[$m->id] ?? 0;
                    $isCompleted = ($totalSiswa > 0 && $doneCount >= $totalSiswa);
                @endphp
                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $m->id, 'tab' => $mapelSwitchTab, 'tahun' => $tahun]) }}"
                   class="px-3.5 py-2 rounded-xl font-bold text-xs transition flex items-center gap-2 shrink-0 {{ $isCurrentMapel ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/70' }}">
                    <span>{{ $m->nama }}</span>
                    <!-- Badge Progres -->
                    <span class="text-[10px] px-1.5 py-0.5 rounded-md font-mono font-black {{ $isCurrentMapel ? ($isCompleted ? 'bg-emerald-400 text-slate-950' : 'bg-amber-400 text-slate-950') : ($isCompleted ? 'bg-emerald-100 text-emerald-800' : ($doneCount > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600')) }}">
                        @if($isCompleted)
                            <i class="fa-solid fa-check mr-0.5"></i>
                        @endif
                        {{ $doneCount }}/{{ $totalSiswa }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- TAB EKSTRAKURIKULER & PEMBIASAAN BERADA DI HALAMAN YANG SAMA -->
        <div class="pl-2 border-l border-slate-200 shrink-0 flex items-center gap-2">
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'ekstrakurikuler', 'tahun' => $tahun]) }}"
               class="px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-2 shrink-0 {{ $tab === 'ekstrakurikuler' ? 'bg-teal-600 text-white shadow-sm' : 'bg-teal-50 hover:bg-teal-100 text-teal-900 border border-teal-300' }}">
                <i class="fa-solid fa-campground"></i>
                <span>Ekstrakurikuler</span>
                @if(isset($countEkskulSiswa) && $kelasSiswaList->count() > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $tab === 'ekstrakurikuler' ? 'bg-white/25 text-white' : 'bg-teal-200/70 text-teal-900' }}">
                        {{ $countEkskulSiswa }}/{{ $kelasSiswaList->count() }}
                    </span>
                @endif
            </a>
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'pembiasaan', 'tahun' => $tahun]) }}"
               class="px-4 py-2 rounded-xl font-bold text-xs transition flex items-center gap-2 shrink-0 {{ $tab === 'pembiasaan' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300' }}">
                <i class="fa-solid fa-star-half-stroke text-sm {{ $tab === 'pembiasaan' ? 'text-slate-950' : 'text-amber-600' }}"></i>
                <span>Pembiasaan & Kehadiran</span>
                <span class="text-[10px] px-1.5 py-0.5 rounded-md font-mono font-black {{ $tab === 'pembiasaan' ? 'bg-slate-950 text-amber-300' : 'bg-amber-200 text-amber-950' }}">
                    {{ $countPembiasaan }}/{{ $totalSiswa }}
                </span>
            </a>
        </div>
    </div>

    <!-- ========================================================================================= -->
    <!-- TAB 1: LEMBAR NILAI RAPOR (READ-ONLY — TIDAK ADA KOLOM YANG BISA DIKETIK)                 -->
    <!-- ========================================================================================= -->
    @if($tab === 'mapel')
        <div class="space-y-4">
            <!-- Alert Petunjuk Read-Only & Alur Satu Arah -->
            <div class="bg-blue-50/80 border border-blue-200/80 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-blue-900">
                <div class="flex items-start space-x-3">
                    <i class="fa-solid fa-shield-halved text-blue-600 text-base mt-0.5 shrink-0"></i>
                    <div>
                        <p class="font-bold text-sm text-blue-950">Lembar Nilai Rapor (Read-Only) — {{ $mapel->nama }}</p>
                        <p class="text-blue-800 mt-0.5">
                            Tampilan ini khusus rekapitulasi akhir (hanya baca). Alur satu arah:
                            <strong>Harian &rarr; Bulanan &rarr; Formatif ({{ $bobotFormatif }}%)</strong> + <strong>STS ({{ $bobotUts }}%)</strong> + <strong>SAS ({{ $bobotUas }}%)</strong>.
                            Nilai Rapor dan Predikat otomatis muncul setelah komponen lengkap; gunakan tombol <strong>Input Nilai &#9662;</strong> atau klik badge status pada baris siswa untuk mengisi nilai.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('sekolah.edit') }}#bobot_formatif"
                           class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-indigo-50 border border-blue-200 hover:border-indigo-300 text-indigo-700 font-bold text-[11px] transition flex items-center gap-1 shadow-2xs"
                           title="Atur proporsi bobot Formatif, STS, dan SAS di Pengaturan Sekolah">
                            <i class="fa-solid fa-sliders text-[10px]"></i>
                            <span>Atur Bobot ({{ $bobotFormatif }}/{{ $bobotUts }}/{{ $bobotUas }})</span>
                        </a>
                    @endif
                    @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                        <button type="button" onclick="document.getElementById('modalEditKkmKelas').classList.remove('hidden')"
                                class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-purple-50 border border-blue-200 hover:border-purple-300 text-blue-900 hover:text-purple-700 font-mono font-bold text-[11px] transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                                title="Klik untuk atur / ubah KKM mata pelajaran khusus rombel ini">
                            <span>KKM: {{ $kkm }}</span>
                            <span class="text-[10px] text-purple-600 font-sans font-bold flex items-center gap-0.5">
                                <i class="fa-solid fa-pen-to-square text-[9px]"></i> Ubah KKM
                            </span>
                        </button>
                    @else
                        <span class="px-2.5 py-1.5 rounded-lg bg-white border border-blue-200 text-blue-900 font-mono font-bold text-[11px]">
                            KKM: {{ $kkm }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- BAR STATUS KELENGKAPAN NILAI & FILTER CEPAT -->
            <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl {{ $countBelumLengkap > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center text-base shrink-0 shadow-2xs font-bold" id="iconKelengkapanBox">
                        <i class="fa-solid {{ $countBelumLengkap > 0 ? 'fa-clipboard-question' : 'fa-circle-check' }}" id="iconKelengkapan"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-extrabold text-sm text-slate-900">Kelengkapan Nilai Siswa</h3>
                            <span id="badgeSummaryKelengkapan" class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $countBelumLengkap > 0 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300' }}">
                                <span id="labelBelumLengkap">{{ $countBelumLengkap > 0 ? $countBelumLengkap . ' Belum Lengkap' : 'Semua Lengkap' }}</span>
                            </span>
                            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-800 font-mono text-[10.5px] font-bold transition">
                                Formatif: <strong>{{ $countFormatifFilled ?? 0 }}</strong>/{{ $totalSiswa }}
                            </a>
                            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun]) }}"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 font-mono text-[10.5px] font-bold transition">
                                STS: <strong id="statStsFilled">{{ $countStsFilled ?? 0 }}</strong>/{{ $totalSiswa }}
                            </a>
                            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sas', 'tahun' => $tahun]) }}"
                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-900 font-mono text-[10.5px] font-bold transition">
                                SAS: <strong id="statSasFilled">{{ $countSasFilled ?? 0 }}</strong>/{{ $totalSiswa }}
                            </a>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Total <strong>{{ $totalSiswa }} siswa</strong>: <span id="textStatLengkap" class="font-semibold text-emerald-700">{{ $countLengkap }} lengkap</span>, <span id="textStatBelumLengkap" class="font-semibold text-amber-700">{{ $countBelumLengkap }} belum lengkap</span> pada mata pelajaran {{ $mapel->nama }}.
                        </p>
                    </div>
                </div>

                <!-- Tombol Filter Cepat Kelengkapan -->
                <div class="flex flex-wrap items-center gap-2 self-start lg:self-auto shrink-0">
                    <div class="flex items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/80 text-xs font-bold">
                        <button type="button" onclick="setFilterKelengkapan('semua')" id="btnFilterSemua"
                                class="filter-pill-btn px-2.5 py-1 rounded-lg transition-all shadow-xs bg-white text-slate-900 border border-slate-200">
                            <span>Semua</span>
                            <span class="ml-1 text-[10px] font-mono px-1 py-0.2 rounded-md bg-slate-100 text-slate-700" id="badgeFilterSemua">{{ $totalSiswa }}</span>
                        </button>

                        <button type="button" onclick="setFilterKelengkapan('belum')" id="btnFilterBelum"
                                class="filter-pill-btn px-2.5 py-1 rounded-lg transition-all text-slate-600 hover:text-amber-800 hover:bg-white/60">
                            <i class="fa-solid fa-circle-exclamation text-amber-500 mr-1"></i>
                            <span>Belum</span>
                            <span class="ml-1 text-[10px] font-mono px-1 py-0.2 rounded-md bg-amber-100 text-amber-900" id="badgeFilterBelum">{{ $countBelumLengkap }}</span>
                        </button>

                        <button type="button" onclick="setFilterKelengkapan('lengkap')" id="btnFilterLengkap"
                                class="filter-pill-btn px-2.5 py-1 rounded-lg transition-all text-slate-600 hover:text-emerald-800 hover:bg-white/60">
                            <i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i>
                            <span>Lengkap</span>
                            <span class="ml-1 text-[10px] font-mono px-1 py-0.2 rounded-md bg-emerald-100 text-emerald-900" id="badgeFilterLengkap">{{ $countLengkap }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- TABEL READ-ONLY LEMBAR NILAI RAPOR -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto max-h-[70vh]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur border-b border-slate-200 shadow-xs text-xs font-bold text-slate-700 uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-3 w-12 text-center border-r border-slate-200">No</th>
                                <th class="py-3 px-4 min-w-[220px] border-r border-slate-200">Nama Peserta Didik</th>
                                <th class="py-3 px-3 w-32 text-center border-r border-slate-200 bg-slate-50/80">
                                    <div>Formatif ({{ $bobotFormatif }}%)</div>
                                    <div class="text-[9px] text-slate-400 font-medium lowercase">dari harian &amp; bulanan</div>
                                </th>
                                <th class="py-3 px-3 w-28 text-center border-r border-slate-200 bg-amber-50/60 text-amber-950 font-black">
                                    <div>STS ({{ $bobotUts }}%)</div>
                                    <div class="text-[9px] text-amber-700/80 font-medium lowercase">tengah semester</div>
                                </th>
                                <th class="py-3 px-3 w-28 text-center border-r border-slate-200 bg-blue-50/60 text-blue-950 font-black">
                                    <div>SAS ({{ $bobotUas }}%)</div>
                                    <div class="text-[9px] text-blue-700/80 font-medium lowercase">akhir semester</div>
                                </th>
                                <th class="py-3 px-3 w-32 text-center border-r border-slate-200 bg-emerald-50/80 text-emerald-950 font-black">
                                    <div>Nilai Rapor</div>
                                    <div class="text-[9px] text-emerald-700 font-medium lowercase">otomatis lengkap</div>
                                </th>
                                <th class="py-3 px-3 w-24 text-center border-r border-slate-200 bg-emerald-50/80 text-emerald-950 font-black">
                                    <div>Predikat</div>
                                    <div class="text-[9px] text-emerald-700 font-medium lowercase">otomatis lengkap</div>
                                </th>
                                <th class="py-3 px-4 min-w-[200px] text-left">
                                    <div>Catatan Guru</div>
                                    <div class="text-[9px] text-slate-400 font-medium lowercase">ringkasan capaian</div>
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
                                    <td class="py-3 px-4 border-r border-slate-200">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="font-bold text-slate-900 text-sm">{{ $ks->siswa->nama }}</div>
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
    @if($tab === 'sts')
        @include('kelas.mapel.partials.form_sts_sas', ['mode' => 'sts'])
    @endif

    @if($tab === 'sas')
        @include('kelas.mapel.partials.form_sts_sas', ['mode' => 'sas'])
    @endif

    @if($tab === 'rapor')
        @include('kelas.mapel.partials.form_catatan_rapor')
    @endif

    @if($tab === 'ekstrakurikuler')
        @include('kelas.mapel.partials.form_ekstrakurikuler')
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
                        <p class="font-bold text-sm text-amber-950">Penilaian Pembiasaan Karakter & Absensi Siswa (SIA)</p>
                        <p class="text-amber-800 mt-0.5">
                            Isikan kehadiran (Sakit, Izin, Alpa) dan predikat butir pembiasaan: <strong>SB</strong> (Sangat Baik), <strong>B</strong> (Baik), <strong>C</strong> (Cukup), <strong>K</strong> (Kurang).
                            Gunakan tombol <em>"Isi semua Baik"</em> untuk pengisian kilat sekelas.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
                    <button type="button" onclick="isiSemuaPembiasaanSekelasBaik()"
                            class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-wand-sparkles"></i>
                        <span>Isi Semua Pembiasaan 'Baik'</span>
                    </button>
                    <!-- Tarik dari Absensi Bulanan -->
                    <form action="{{ route('kelas.sia-pembiasaan.tarik-absensi', $kelas->id) }}" method="POST" onsubmit="return confirm('Tarik data absensi bulanan semester ini ke kolom SIA kehadiran?')">
                        @csrf
                        <input type="hidden" name="periode" value="{{ $periodeSia }}">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-down text-blue-600"></i>
                            <span>Tarik Absensi Bulanan</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- FORM PEMBIASAAN & SIA -->
            <form id="formSiaPembiasaan"
                  action="{{ route('kelas.sia-pembiasaan.simpan', $kelas->id) }}"
                  method="POST"
                  data-autosave-pembiasaan-url="{{ route('kelas.mapel.nilai.autosave-pembiasaan', $kelas->id) }}"
                  data-periode="{{ $periodeSia }}">
                @csrf
                <input type="hidden" name="periode" value="{{ $periodeSia }}">

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto max-h-[70vh]">
                        <table class="w-full text-left text-xs border-collapse">
                            <!-- STICKY TABLE HEADER -->
                            <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur border-b border-slate-200 shadow-xs text-xs font-bold text-slate-700 uppercase tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-3 w-12 text-center border-r border-slate-200">No</th>
                                    <th class="py-3.5 px-4 min-w-[200px] border-r border-slate-200">Nama Peserta Didik</th>
                                    <th class="py-2 px-2 w-18 text-center border-r border-slate-200 bg-amber-50/50">
                                        <div>Sakit (S)</div>
                                        <div class="text-[9px] text-slate-400 lowercase font-medium">hari</div>
                                    </th>
                                    <th class="py-2 px-2 w-18 text-center border-r border-slate-200 bg-blue-50/50">
                                        <div>Izin (I)</div>
                                        <div class="text-[9px] text-slate-400 lowercase font-medium">hari</div>
                                    </th>
                                    <th class="py-2 px-2 w-18 text-center border-r border-slate-200 bg-rose-50/50">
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
                                        <td class="py-3 px-4 border-r border-slate-200">
                                            <div class="font-bold text-slate-900 text-sm">{{ $ks->siswa->nama }}</div>
                                            <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                                NIS: {{ $ks->siswa->nis ?? '-' }}
                                            </div>
                                        </td>
                                        <!-- Sakit -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-amber-50/20">
                                            <input type="number" min="0" name="sakit[{{ $ks->id }}]" value="{{ old('sakit.' . $ks->id, $sakit) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="sakit"
                                                   class="input-sia-kehadiran w-14 text-center font-mono font-bold text-sm px-1.5 py-1 border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-400 focus:outline-none transition">
                                        </td>
                                        <!-- Izin -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-blue-50/20">
                                            <input type="number" min="0" name="izin[{{ $ks->id }}]" value="{{ old('izin.' . $ks->id, $izin) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="izin"
                                                   class="input-sia-kehadiran w-14 text-center font-mono font-bold text-sm px-1.5 py-1 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-400 focus:outline-none transition">
                                        </td>
                                        <!-- Alpa -->
                                        <td class="py-2.5 px-2 text-center border-r border-slate-200 bg-rose-50/20">
                                            <input type="number" min="0" name="alpa[{{ $ks->id }}]" value="{{ old('alpa.' . $ks->id, $alpa) }}"
                                                   data-ks-id="{{ $ks->id }}"
                                                   data-field="alpa"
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
                </div>
            </form>
        </div>
    @endif

    <!-- ========================================================================================= -->
    <!-- TAB 3: DETAIL FORMATIF BULANAN (1 BULAN PER LAYAR + TAMBAH KOLOM FORMATIF / PRAKTIKUM)    -->
    <!-- ========================================================================================= -->
    @if($tab === 'formatif')
        @php
            $defaultTabBulan = array_key_first($bulanSemester);
            $currMonthNum = now()->month;
            if (isset($bulanSemester[$currMonthNum])) {
                $defaultTabBulan = $currMonthNum;
            }
            $harianBaseUrl = route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun]);

            // Tentukan kolom apa saja yang sudah memiliki data pada tiap bulan
            $kolomBulanInit = [];
            foreach ($bulanSemester as $bNum => $bNama) {
                $hasFmt = ($harianCountPerBulan[$bNum] ?? 0) > 0;
                $hasPrak = false;
                foreach ($kelasSiswaList as $ksItem) {
                    $dItem = $siswaData[$ksItem->id] ?? null;
                    if (($dItem['bulanNilai'][$bNum] ?? null) !== null && ($dItem['bulanNilai'][$bNum] ?? '') !== '') {
                        $hasFmt = true;
                    }
                    if (($dItem['bulanPraktik'][$bNum] ?? null) !== null && ($dItem['bulanPraktik'][$bNum] ?? '') !== '') {
                        $hasPrak = true;
                    }
                    if ($hasFmt && $hasPrak) {
                        break;
                    }
                }
                $kolomBulanInit[$bNum] = [
                    'fmt' => $hasFmt,
                    'prak' => $hasPrak,
                ];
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
        @endphp
        <div class="space-y-3"
             x-data="{
                 activeBulan: {{ (int) $defaultTabBulan }},
                 kolomBulan: {{ json_encode($kolomBulanInit) }},
                 showPrak1: {{ $hasPrak1Init ? 'true' : 'false' }},
                 showPrak2: {{ $hasPrak2Init ? 'true' : 'false' }},
                 bulanLabels: {{ json_encode($bulanLabelsJson) }},
                 modalTambahKolom: false,
                 addFmt: true,
                 addPrak: false,
                 addPrak1: false,
                 addPrak2: false,
                 bukaModalTambahKolom() {
                     const cur = this.kolomBulan[this.activeBulan] || { fmt: false, prak: false };
                     this.addFmt = !cur.fmt ? true : true;
                     this.addPrak = cur.prak || false;
                     this.addPrak1 = this.showPrak1;
                     this.addPrak2 = this.showPrak2;
                     this.modalTambahKolom = true;
                 },
                 terapkanTambahKolom() {
                     if (!this.addFmt && !this.addPrak && !this.addPrak1 && !this.addPrak2) return;
                     if (!this.kolomBulan[this.activeBulan]) {
                         this.kolomBulan[this.activeBulan] = { fmt: false, prak: false };
                     }
                     if (this.addFmt) this.kolomBulan[this.activeBulan].fmt = true;
                     if (this.addPrak) this.kolomBulan[this.activeBulan].prak = true;
                     if (this.addPrak1) this.showPrak1 = true;
                     if (this.addPrak2) this.showPrak2 = true;
                     this.modalTambahKolom = false;
                 }
             }"
             @keydown.escape.window="modalTambahKolom = false">

            <!-- Header Ringkas -->
            <div class="bg-white border border-slate-200/80 p-3.5 sm:p-4 rounded-2xl shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                <div class="min-w-0">
                    <h2 class="font-bold text-sm sm:text-base text-slate-900 truncate">
                        Formatif Bulanan — {{ $mapel->nama }}
                    </h2>
                    <p class="text-slate-500 mt-0.5">
                        Pilih bulan lalu tambahkan kolom Formatif atau Praktikum sesuai kebutuhan (0–100); rata-rata dihitung otomatis.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if(! $isAnyLocked)
                        <button type="button" @click="bukaModalTambahKolom()"
                                class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                                title="Tambah kolom Formatif atau Praktikum untuk bulan yang dipilih">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambah Kolom</span>
                        </button>

                        <button type="button"
                                onclick="document.getElementById('modalKosongkanFormatifBulanan').classList.remove('hidden')"
                                class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                                title="Kosongkan nilai formatif bulanan (per bulan atau semua bulan)">
                            <i class="fa-solid fa-trash-can text-rose-600"></i>
                            <span>Kosongkan Nilai</span>
                        </button>
                    @endif

                    <a :href="'{{ $harianBaseUrl }}&bulan=' + activeBulan"
                       class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition flex items-center gap-1.5"
                       title="Buka rincian penilaian harian untuk bulan yang dipilih">
                        <i class="fa-solid fa-list-check"></i>
                        <span>Rincian Harian</span>
                    </a>

                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                       class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition flex items-center gap-1.5"
                       title="Kembali ke Lembar Nilai Rapor">
                        <i class="fa-solid fa-arrow-left text-[10px]"></i>
                        <span>Kembali</span>
                    </a>
                </div>
            </div>

            <!-- Tab Pemilih Bulan (1 Bulan per Layar) -->
            <div class="flex items-center justify-between gap-2 bg-white px-3 py-2 rounded-xl border border-slate-200/80 shadow-2xs overflow-x-auto">
                <div class="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-lg text-xs font-bold">
                    @foreach($bulanSemester as $bNum => $bNama)
                        @php $cntHarian = $harianCountPerBulan[$bNum] ?? 0; @endphp
                        <button type="button"
                                @click="activeBulan = {{ $bNum }}"
                                :class="activeBulan === {{ $bNum }} ? 'bg-white text-blue-700 shadow-2xs font-black' : 'text-slate-600 hover:text-slate-900'"
                                class="px-3 py-1.5 rounded-md transition flex items-center gap-1.5 cursor-pointer shrink-0">
                            <span>{{ strtoupper(substr($bNama, 0, 3)) }}</span>
                            <span x-show="kolomBulan[{{ $bNum }}]?.fmt || kolomBulan[{{ $bNum }}]?.prak"
                                  class="w-1.5 h-1.5 rounded-full bg-emerald-500"
                                  title="Sudah memiliki kolom nilai"></span>
                            @if($cntHarian > 0)
                                <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold"
                                      :class="activeBulan === {{ $bNum }} ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600'">
                                    {{ $cntHarian }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <span class="text-[11px] text-slate-400 hidden sm:inline shrink-0">
                    Menampilkan 1 bulan (<span class="font-bold text-slate-600" x-text="bulanLabels[activeBulan]"></span>)
                </span>
            </div>

            <!-- Empty State jika bulan ini belum ditambahkan kolom Formatif/Praktikum -->
            <div x-show="!kolomBulan[activeBulan]?.fmt && !kolomBulan[activeBulan]?.prak && !showPrak1 && !showPrak2"
                 class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center text-xs">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center text-xl mb-3">
                    <i class="fa-solid fa-table-columns"></i>
                </div>
                <p class="font-bold text-sm text-slate-800">
                    Belum ada kolom nilai untuk bulan <span x-text="bulanLabels[activeBulan]"></span>
                </p>
                <p class="text-slate-500 mt-1 max-w-md mx-auto">
                    Tambahkan kolom <strong>Formatif</strong> atau <strong>Praktikum</strong> untuk mulai mengisi nilai bulan ini.
                </p>
                @if(! $isAnyLocked)
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <button type="button" @click="bukaModalTambahKolom()"
                                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambah Kolom (<span x-text="bulanLabels[activeBulan]"></span>)</span>
                        </button>
                    </div>
                @endif
            </div>

            <!-- Formulir Nilai Formatif Bulanan -->
            <form id="formFormatifBulanan"
                  action="{{ route('kelas.mapel.nilai.formatif', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
                  method="POST"
                  data-autosave-url="{{ route('kelas.mapel.nilai.autosave-komponen', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
                  data-tahun="{{ $tahun }}"
                  data-semester="{{ $semester }}"
                  x-show="kolomBulan[activeBulan]?.fmt || kolomBulan[activeBulan]?.prak || showPrak1 || showPrak2">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="semester" value="{{ $semester }}">

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto max-h-[70vh]">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="sticky top-0 z-20">
                                <tr class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                    <th class="py-3 px-3 w-10 text-center border-r border-slate-200">No</th>
                                    <th class="py-3 px-4 min-w-[200px] border-r border-slate-200 sticky left-0 bg-slate-50 z-30 shadow-[1px_0_0_0_#e2e8f0]">
                                        Nama Peserta Didik
                                    </th>

                                    @foreach($bulanSemester as $bNum => $bNama)
                                        <th x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.fmt"
                                            class="py-3 px-3 text-center border-r border-slate-200 bg-blue-50/60 text-blue-900 w-28"
                                            title="Formatif {{ $bNama }}">
                                            FMT ({{ strtoupper(substr($bNama, 0, 3)) }})
                                        </th>
                                        <th x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.prak"
                                            class="py-3 px-3 text-center border-r border-slate-200 bg-emerald-50/60 text-emerald-900 w-28"
                                            title="Praktikum {{ $bNama }}">
                                            PRAK ({{ strtoupper(substr($bNama, 0, 3)) }})
                                        </th>
                                    @endforeach

                                    @if($isAgama)
                                        <th x-show="showPrak1" class="py-3 px-2.5 text-center border-r border-emerald-200 bg-emerald-50/70 text-emerald-900 w-24"
                                            title="Praktik 1 (Pra-UTS)">
                                            Prak 1
                                        </th>
                                        <th x-show="showPrak2" class="py-3 px-2.5 text-center border-r border-teal-200 bg-teal-50/70 text-teal-900 w-24"
                                            title="Praktik 2 (Pra-UAS)">
                                            Prak 2
                                        </th>
                                    @endif

                                    <th class="py-3 px-3 text-center border-r border-emerald-200 bg-emerald-50 text-emerald-950 font-black w-28">
                                        Rata-rata
                                    </th>
                                    <th class="py-3 px-2 text-center w-20 bg-slate-50 text-slate-600 font-bold">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($kelasSiswaList as $idx => $ks)
                                    @php
                                        $d = $siswaData[$ks->id] ?? null;
                                        $isFocusedFmt = ($focusKsId ?? null) !== null && $focusKsId === $ks->id;
                                        $filledCount = 0;
                                        foreach ($bulanSemester as $bNum => $bNama) {
                                            $vFmt = $d['bulanNilai'][$bNum] ?? null;
                                            if ($vFmt !== null && $vFmt !== '') {
                                                $filledCount++;
                                            }
                                            $vPrk = $d['bulanPraktik'][$bNum] ?? null;
                                            if ($vPrk !== null && $vPrk !== '') {
                                                $filledCount++;
                                            }
                                        }
                                        if ($isAgama) {
                                            if (($d['praktik_1'] ?? null) !== null && ($d['praktik_1'] ?? '') !== '') {
                                                $filledCount++;
                                            }
                                            if (($d['praktik_2'] ?? null) !== null && ($d['praktik_2'] ?? '') !== '') {
                                                $filledCount++;
                                            }
                                        }
                                        $namaSeragam = \Illuminate\Support\Str::title(mb_strtolower(trim($ks->siswa->nama)));
                                    @endphp
                                    <tr id="row_formatif_{{ $ks->id }}"
                                        class="transition {{ $isFocusedFmt ? 'bg-amber-50/90 ring-2 ring-inset ring-amber-400' : 'hover:bg-slate-50/70' }}">
                                        <td class="py-2.5 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                            {{ $idx + 1 }}
                                        </td>
                                        <td class="py-2.5 px-4 border-r border-slate-200 whitespace-nowrap sticky left-0 bg-white z-10 shadow-[1px_0_0_0_#e2e8f0]">
                                            <div class="font-bold text-slate-900">{{ $namaSeragam }}</div>
                                            <div class="text-[10px] text-slate-400 font-mono">
                                                NIS: {{ $ks->siswa->nis ?: '-' }} &bull; NISN: {{ $ks->siswa->nisn ?: '-' }}
                                            </div>
                                        </td>

                                        @foreach($bulanSemester as $bNum => $bNama)
                                            @php
                                                $valFmt = $d['bulanNilai'][$bNum] ?? '';
                                                $valPrak = $d['bulanPraktik'][$bNum] ?? '';
                                            @endphp
                                            <td x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.fmt"
                                                class="py-2.5 px-2 text-center border-r border-slate-200 bg-blue-50/20">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="formatif[{{ $ks->id }}][{{ $bNum }}]"
                                                       value="{{ old('formatif.' . $ks->id . '.' . $bNum, $valFmt) }}"
                                                       placeholder=""
                                                       {{ ($isFocusedFmt && $loop->first) ? 'autofocus' : '' }}
                                                       title="Formatif {{ $bNama }} (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-bulan="{{ $bNum }}"
                                                       data-jenis="teori"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none transition">
                                            </td>
                                            <td x-show="activeBulan === {{ $bNum }} && kolomBulan[{{ $bNum }}]?.prak"
                                                class="py-2.5 px-2 text-center border-r border-slate-200 bg-emerald-50/20">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik[{{ $ks->id }}][{{ $bNum }}]"
                                                       value="{{ old('praktik.' . $ks->id . '.' . $bNum, $valPrak) }}"
                                                       placeholder=""
                                                       title="Praktikum {{ $bNama }} (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-bulan="{{ $bNum }}"
                                                       data-jenis="praktik"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-emerald-300 bg-emerald-50/30 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                        @endforeach

                                        @if($isAgama)
                                            <td x-show="showPrak1" class="py-2.5 px-2 text-center border-r border-emerald-200 bg-emerald-50/40">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik_1[{{ $ks->id }}]"
                                                       value="{{ old('praktik_1.' . $ks->id, $d['praktik_1'] ?? '') }}"
                                                       placeholder=""
                                                       title="Praktik 1 Pra-UTS (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-jenis="praktik_1"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-emerald-300 bg-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                            </td>
                                            <td x-show="showPrak2" class="py-2.5 px-2 text-center border-r border-teal-200 bg-teal-50/40">
                                                <input type="number" step="0.1" min="0" max="100"
                                                       name="praktik_2[{{ $ks->id }}]"
                                                       value="{{ old('praktik_2.' . $ks->id, $d['praktik_2'] ?? '') }}"
                                                       placeholder=""
                                                       title="Praktik 2 Pra-UAS (0–100) - {{ $namaSeragam }}"
                                                       data-siswa-id="{{ $ks->id }}"
                                                       data-jenis="praktik_2"
                                                       {{ ($d['isLocked'] ?? false) ? 'disabled' : '' }}
                                                       class="input-formatif-bulan w-16 text-center font-mono font-bold text-xs py-1.5 border border-teal-300 bg-white rounded-lg focus:ring-2 focus:ring-teal-500 focus:outline-none transition">
                                            </td>
                                        @endif

                                        <!-- Rata-rata + Keterangan Jumlah Nilai yang Dihitung -->
                                        <td class="py-2 px-3 text-center bg-emerald-50/50 border-r border-emerald-200" id="rata_formatif_{{ $ks->id }}">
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
                                                   class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white transition"
                                                   title="Cetak Rekap Semester 1 Siswa (F4)">
                                                    <i class="fa-solid fa-print text-xs"></i>
                                                </a>
                                                <a href="{{ route('kelas.mapel.nilai.cetak-formatif-siswa-pdf', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'kelasSiswa' => $ks->id, 'tahun' => $tahun]) }}"
                                                   target="_blank"
                                                   class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition"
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

                    <!-- Footer Action Bar -->
                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-slate-500 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                            Rata-rata otomatis terhubung ke perhitungan <strong>Nilai Rapor Terpadu</strong>.
                        </div>
                        @if(! $isAnyLocked)
                            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center justify-center cursor-pointer">
                                <i class="fa-solid fa-floppy-disk mr-2 text-amber-400"></i> Simpan Nilai Formatif
                            </button>
                        @endif
                    </div>
                </div>
            </form>

            <!-- Modal Tambah Kolom Formatif / Praktikum untuk Bulan Aktif -->
            <div x-show="modalTambahKolom" x-cloak
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div @click.away="modalTambahKolom = false"
                     class="bg-white rounded-3xl max-w-sm w-full shadow-2xl border border-slate-100 overflow-hidden text-xs">
                    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Tambah Kolom Penilaian</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ $mapel->nama }} &bull; Bulan <strong class="text-blue-700" x-text="bulanLabels[activeBulan]"></strong>
                            </p>
                        </div>
                        <button type="button" @click="modalTambahKolom = false"
                                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="p-5 space-y-3">
                        <p class="text-slate-600">Pilih jenis kolom yang ingin ditambahkan pada bulan <strong x-text="bulanLabels[activeBulan]"></strong>:</p>

                        <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/40">
                            <input type="checkbox" x-model="addFmt" class="mt-0.5 rounded text-blue-600 focus:ring-blue-500">
                            <div>
                                <span class="block font-bold text-slate-800">Formatif (FMT)</span>
                                <span class="text-[10px] text-slate-500">Nilai ulangan / teori bulanan</span>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/40">
                            <input type="checkbox" x-model="addPrak" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="block font-bold text-slate-800">Praktikum (PRAK)</span>
                                <span class="text-[10px] text-slate-500">Nilai praktik / uji kinerja bulan ini</span>
                            </div>
                        </label>

                        @if($isAgama)
                            <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/40">
                                <input type="checkbox" x-model="addPrak1" class="mt-0.5 rounded text-teal-600 focus:ring-teal-500">
                                <div>
                                    <span class="block font-bold text-slate-800">Praktik 1 (Pra-UTS)</span>
                                    <span class="text-[10px] text-slate-500">Praktikum Agama semester sebelum UTS</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50/40">
                                <input type="checkbox" x-model="addPrak2" class="mt-0.5 rounded text-teal-600 focus:ring-teal-500">
                                <div>
                                    <span class="block font-bold text-slate-800">Praktik 2 (Pra-UAS)</span>
                                    <span class="text-[10px] text-slate-500">Praktikum Agama semester sebelum UAS</span>
                                </div>
                            </label>
                        @endif

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="modalTambahKolom = false"
                                    class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="terapkanTambahKolom()"
                                    :disabled="!addFmt && !addPrak && !addPrak1 && !addPrak2"
                                    class="px-4 py-2 rounded-xl font-black text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-plus"></i>
                                <span>Tambahkan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Kosongkan Nilai Formatif Bulanan -->
            <div id="modalKosongkanFormatifBulanan" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
                <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden text-xs">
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

<!-- ========================================================================================= -->
<!-- 3. STICKY SAVE BAR (FLOATING DI BAGIAN BAWAH DENGAN INDIKATOR PERUBAHAN)                    -->
<!-- ========================================================================================= -->
<div id="stickySaveBar"
     class="fixed bottom-5 left-1/2 -translate-x-1/2 z-30 transition-all duration-300 transform translate-y-24 opacity-0 pointer-events-none">
    <div class="bg-slate-900/95 backdrop-blur-md text-white px-5 py-3 rounded-2xl shadow-2xl border border-slate-700/80 flex items-center gap-4">
        <div id="dirtyIndicator" class="flex items-center text-xs font-semibold text-slate-200">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse mr-2"></span>
            <span>Ada perubahan belum disimpan</span>
        </div>
        <div class="h-4 w-px bg-slate-700"></div>
        <button type="button" onclick="submitActiveForm()"
                class="px-5 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-black text-xs shadow-md transition flex items-center gap-2 cursor-pointer transform hover:scale-[1.02] active:scale-[0.98]">
            <i class="fa-solid fa-floppy-disk"></i>
            <span>Simpan Nilai</span>
            <span class="text-[10px] px-1.5 py-0.5 rounded bg-black/30 text-white/80 font-mono font-bold">Ctrl+S</span>
        </button>
    </div>
</div>

<!-- Indikator Status Autosave Real-Time -->
<div id="autosaveStatusPill"
     class="fixed bottom-5 right-5 z-30 hidden transition-all duration-300 pointer-events-none">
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
    let isDirty = false;
    let hasBulkManualChanges = false;
    let pendingAutosaveCount = 0;
    let activeDebounceCount = 0;
    window.isSubmitting = false;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const elementTimers = new WeakMap();
    const lastSavedValues = new WeakMap();

    function escapeHtmlText(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function setDirty(dirty = true) {
        isDirty = dirty;
        const saveBar = document.getElementById('stickySaveBar');
        if (!saveBar) return;

        if (dirty) {
            saveBar.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
            saveBar.classList.add('translate-y-0', 'opacity-100');
        } else {
            saveBar.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
            saveBar.classList.remove('translate-y-0', 'opacity-100');
        }
    }

    function setAutosaveIndicator(state, message) {
        const pill = document.getElementById('autosaveStatusPill');
        const inner = document.getElementById('autosaveStatusInner');
        if (!pill || !inner) return;

        pill.classList.remove('hidden');

        if (state === 'saving') {
            inner.className = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-blue-50/95 text-blue-800 border-blue-200';
            inner.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-blue-600"></i><span>${escapeHtmlText(message || 'Menyimpan otomatis...')}</span>`;
        } else if (state === 'saved') {
            inner.className = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-emerald-50/95 text-emerald-800 border-emerald-200';
            inner.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i><span>${escapeHtmlText(message || 'Tersimpan otomatis')}</span>`;
        } else {
            inner.className = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-rose-50/95 text-rose-800 border-rose-300';
            inner.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-600"></i><span>${escapeHtmlText(message || 'Gagal menyimpan otomatis')}</span>`;
        }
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
        el.classList.remove('ring-2', 'ring-rose-400');
        el.classList.add('ring-2', 'ring-emerald-400');
        setTimeout(() => {
            el.classList.remove('ring-2', 'ring-emerald-400');
        }, 900);
    }

    function markElementError(el, hasError) {
        if (hasError) {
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

    function scheduleElementAutosave(el, flushFn, delayMs = 650) {
        cancelElementTimer(el);
        activeDebounceCount++;
        const timerId = setTimeout(() => {
            elementTimers.delete(el);
            activeDebounceCount = Math.max(0, activeDebounceCount - 1);
            flushFn(el);
        }, delayMs);
        elementTimers.set(el, timerId);
    }

    async function postAutosaveJson(url, payload) {
        pendingAutosaveCount++;
        setAutosaveIndicator('saving', 'Menyimpan otomatis...');

        try {
            const response = await fetch(url, {
                method: 'POST',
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
                const errMsg = firstFieldError || data.message || 'Gagal menyimpan otomatis';
                setAutosaveIndicator('error', errMsg);
                return { ok: false, status: response.status, data };
            }

            const timeSuffix = data.saved_at ? ' ' + data.saved_at : '';
            setAutosaveIndicator('saved', 'Tersimpan otomatis' + timeSuffix);
            return { ok: true, status: response.status, data };
        } catch (err) {
            setAutosaveIndicator('error', 'Koneksi terganggu, nilai belum tersimpan');
            return { ok: false, status: 0, data: {} };
        } finally {
            pendingAutosaveCount = Math.max(0, pendingAutosaveCount - 1);
            if (!hasBulkManualChanges && pendingAutosaveCount === 0 && activeDebounceCount === 0) {
                setDirty(false);
            }
        }
    }

    function submitActiveForm() {
        const activeForm =
            document.getElementById('formSingleComponent') ||
            document.getElementById('formFormatifBulanan') ||
            document.getElementById('formSiaPembiasaan');

        if (activeForm) {
            window.isSubmitting = true;
            activeForm.submit();
        }
    }

    ['formSingleComponent', 'formFormatifBulanan', 'formSiaPembiasaan'].forEach(id => {
        const formEl = document.getElementById(id);
        if (formEl) {
            formEl.addEventListener('submit', () => {
                window.isSubmitting = true;
            });
        }
    });

    window.addEventListener('beforeunload', function(e) {
        if ((isDirty || pendingAutosaveCount > 0 || activeDebounceCount > 0) && !window.isSubmitting) {
            e.preventDefault();
            e.returnValue = 'Ada perubahan nilai yang belum disimpan!';
        }
    });

    async function flushStsSasCell(inputEl) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formSingleComponent');
        const url = form?.dataset.autosaveUrl;
        if (!form || !url || inputEl.disabled) return;

        const parsed = parseNilaiRange(inputEl);
        if (!parsed.valid) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
            return;
        }
        markElementError(inputEl, false);

        if (lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === parsed.normalized) {
            return;
        }

        const ksId = Number(inputEl.dataset.ksId);
        const result = await postAutosaveJson(url, {
            mode: form.dataset.autosaveMode,
            kelas_siswa_id: ksId,
            tahun: Number(form.dataset.tahun),
            semester: form.dataset.semester,
            nilai: parsed.num === null ? null : parsed.normalized,
        });

        if (result.ok) {
            lastSavedValues.set(inputEl, parsed.normalized);
            flashElementSaved(inputEl);
        } else {
            markElementError(inputEl, true);
        }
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

        const form = document.getElementById('formSingleComponent');
        if (form && form.dataset.autosaveUrl) {
            scheduleElementAutosave(inputEl, flushStsSasCell, 650);
        } else {
            setDirty(true);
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
            b.className = 'filter-pill-btn px-3 py-1.5 rounded-lg transition-all text-slate-600 hover:text-slate-900 hover:bg-white/60';
        });

        if (mode === 'semua' && btnSemua) {
            btnSemua.className = 'filter-pill-btn px-3 py-1.5 rounded-lg transition-all shadow-xs bg-white text-slate-900 border border-slate-200 font-bold';
        } else if (mode === 'belum' && btnBelum) {
            btnBelum.className = 'filter-pill-btn px-3 py-1.5 rounded-lg transition-all shadow-xs bg-white text-amber-800 border border-amber-300 font-bold';
        } else if (mode === 'lengkap' && btnLengkap) {
            btnLengkap.className = 'filter-pill-btn px-3 py-1.5 rounded-lg transition-all shadow-xs bg-white text-emerald-800 border border-emerald-300 font-bold';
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

    // Keyboard Navigation: Enter / ArrowDown pindah ke baris berikutnya, ArrowUp ke sebelumnya, Ctrl+S simpan
    document.addEventListener('keydown', function(e) {
        if (e.target && (e.target.classList.contains('input-nilai-sts') || e.target.classList.contains('input-nilai-sas'))) {
            const cls = e.target.classList.contains('input-nilai-sts') ? 'input-nilai-sts' : 'input-nilai-sas';
            const currentRow = parseInt(e.target.dataset.row);
            const totalRows = document.querySelectorAll('.' + cls).length;

            if (e.key === 'Enter' || e.key === 'ArrowDown') {
                e.preventDefault();
                const nextRow = currentRow + 1;
                if (nextRow < totalRows) {
                    const targetEl = document.querySelector(`.${cls}[data-row="${nextRow}"]`);
                    if (targetEl) {
                        targetEl.focus();
                        targetEl.select();
                    }
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevRow = currentRow - 1;
                if (prevRow >= 0) {
                    const targetEl = document.querySelector(`.${cls}[data-row="${prevRow}"]`);
                    if (targetEl) {
                        targetEl.focus();
                        targetEl.select();
                    }
                }
            }
        }

        if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
            const hasActiveForm =
                document.getElementById('formSingleComponent') ||
                document.getElementById('formFormatifBulanan') ||
                document.getElementById('formSiaPembiasaan');
            if (hasActiveForm) {
                e.preventDefault();
                submitActiveForm();
            }
        }
    });

    async function flushFormatifCell(inputEl) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formFormatifBulanan');
        const url = form?.dataset.autosaveUrl;
        if (!form || !url || inputEl.disabled) return;

        const parsed = parseNilaiRange(inputEl);
        if (!parsed.valid) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Nilai harus 0–100 (tidak disimpan)');
            return;
        }
        markElementError(inputEl, false);

        if (lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === parsed.normalized) {
            return;
        }

        const ksId = Number(inputEl.dataset.siswaId);
        const bulanRaw = inputEl.dataset.bulan;
        const result = await postAutosaveJson(url, {
            mode: 'formatif',
            kelas_siswa_id: ksId,
            tahun: Number(form.dataset.tahun),
            semester: form.dataset.semester,
            bulan: bulanRaw ? Number(bulanRaw) : null,
            jenis: inputEl.dataset.jenis || 'teori',
            nilai: parsed.num === null ? null : parsed.normalized,
        });

        if (result.ok) {
            lastSavedValues.set(inputEl, parsed.normalized);
            flashElementSaved(inputEl);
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
        } else {
            markElementError(inputEl, true);
        }
    }

    async function flushSiaCell(inputEl, isBlur = false) {
        cancelElementTimer(inputEl);
        const form = document.getElementById('formSiaPembiasaan');
        const url = form?.dataset.autosavePembiasaanUrl;
        if (!form || !url) return;

        let raw = inputEl.value.trim();
        if (raw === '') {
            if (!isBlur) return;
            raw = '0';
            inputEl.value = '0';
        }

        if (!/^\d+$/.test(raw)) {
            markElementError(inputEl, true);
            setAutosaveIndicator('error', 'Jumlah hari harus berupa angka >= 0');
            return;
        }
        markElementError(inputEl, false);

        if (lastSavedValues.has(inputEl) && lastSavedValues.get(inputEl) === raw) {
            return;
        }

        const result = await postAutosaveJson(url, {
            kelas_siswa_id: Number(inputEl.dataset.ksId),
            periode: form.dataset.periode,
            field: inputEl.dataset.field,
            value: Number(raw),
        });

        if (result.ok) {
            lastSavedValues.set(inputEl, raw);
            flashElementSaved(inputEl);
        } else {
            markElementError(inputEl, true);
        }
    }

    function isiSemuaBaik(pembiasaanId) {
        document.querySelectorAll('.select-pembiasaan-' + pembiasaanId).forEach(sel => {
            sel.value = 'Baik';
        });
        hasBulkManualChanges = true;
        setDirty(true);
    }

    function isiSemuaPembiasaanSekelasBaik() {
        document.querySelectorAll('select[class*="select-pembiasaan-"]').forEach(sel => {
            sel.value = 'Baik';
        });
        hasBulkManualChanges = true;
        setDirty(true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        // 1. Bind STS & SAS onblur flush + seed initial normalized values
        document.querySelectorAll('.input-nilai-sts, .input-nilai-sas').forEach(el => {
            const parsed = parseNilaiRange(el);
            lastSavedValues.set(el, parsed.valid ? parsed.normalized : el.value.trim());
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
                scheduleElementAutosave(el, flushFormatifCell, 650);
            });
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
                scheduleElementAutosave(el, () => flushSiaCell(el, false), 650);
            });
            el.addEventListener('blur', () => flushSiaCell(el, true));
        });

        document.querySelectorAll('.select-pembiasaan-autosave').forEach(sel => {
            lastSavedValues.set(sel, sel.value);
            sel.addEventListener('change', async () => {
                const form = document.getElementById('formSiaPembiasaan');
                const url = form?.dataset.autosavePembiasaanUrl;
                if (!form || !url) return;

                if (lastSavedValues.get(sel) === sel.value) return;

                const result = await postAutosaveJson(url, {
                    kelas_siswa_id: Number(sel.dataset.ksId),
                    periode: form.dataset.periode,
                    field: 'pembiasaan',
                    pembiasaan_id: Number(sel.dataset.pembiasaanId),
                    value: sel.value,
                });

                if (result.ok) {
                    lastSavedValues.set(sel, sel.value);
                    flashElementSaved(sel);
                } else {
                    markElementError(sel, true);
                }
            });
        });

        const focusedInput = document.querySelector('[autofocus]');
        if (focusedInput) {
            focusedInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            focusedInput.select();
        }

        @if(auth()->user()->isKepsek())
        // Mode Pantau Kepala Sekolah (Read-Only): kunci seluruh input & tombol simpan pada form nilai
        document.querySelectorAll('form input:not([type="hidden"]), form select, form textarea').forEach(el => {
            if (el.closest('.dropdown')) return;
            el.setAttribute('disabled', 'disabled');
            el.classList.add('cursor-not-allowed', 'bg-slate-50/80');
        });
        document.querySelectorAll('form button[type="submit"], [onclick*="modalKosongkan"], [onclick*="modalTambahKolom"]').forEach(btn => {
            if (btn.closest('.dropdown')) return;
            btn.classList.add('hidden');
        });
        @endif
    });
</script>
@endsection
