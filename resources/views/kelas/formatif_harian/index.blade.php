@extends('layouts.app')

@section('title', 'Penilaian Harian Formatif - ' . $mapel->nama . ' - ' . $kelas->nama)

@section('content')
@php
    $defaultNamaInput = $defaultNamaKolom ?? ('Harian '.($penilaianList->count() + 1));
    $isValidationErrorTambah = $errors->any() && old('form_mode') === 'tambah';
    $isValidationErrorEdit = $errors->any() && old('form_mode') === 'edit';
    $initialModalTambah = (bool) session('open_modal_tambah', false) || $isValidationErrorTambah;
    $initialModalEdit = $isValidationErrorEdit && filled(old('edit_penilaian_id'));
    $initialEditData = [
        'id' => old('edit_penilaian_id', ''),
        'nama' => old('nama', ''),
        'tanggal' => old('tanggal', ''),
        'lingkup_materi' => old('lingkup_materi', ''),
        'jenis' => old('jenis', 'teori'),
        'bobot' => old('bobot', '1.0'),
    ];
    $editActionTemplate = route('kelas.mapel.formatif-harian.update-penilaian', [
        'kelas' => $kelas->id,
        'mapel' => $mapel->id,
        'penilaian' => '__ID__',
    ], false);
    $hapusActionTemplate = route('kelas.mapel.formatif-harian.hapus-penilaian', [
        'kelas' => $kelas->id,
        'mapel' => $mapel->id,
        'penilaian' => '__ID__',
    ], false);
    $modalConfig = [
        'modalTambah' => $initialModalTambah,
        'modalEdit' => $initialModalEdit,
        'editActionTemplate' => $editActionTemplate,
        'editData' => $initialEditData,
    ];
@endphp
<script>
    function formatifHarianModalState() {
        const cfg = {!! json_encode($modalConfig, JSON_HEX_TAG) !!};

        return {
            modalTambah: Boolean(cfg.modalTambah),
            modalEdit: Boolean(cfg.modalEdit),
            modalKosongkan: false,
            kosongkanScope: 'semua',
            editActionTemplate: cfg.editActionTemplate,
            editData: cfg.editData,
            bukaModalTambah() {
                this.modalTambah = true;
                this.$nextTick(() => {
                    if (this.$refs.inputTambahNama) {
                        this.$refs.inputTambahNama.focus();
                        this.$refs.inputTambahNama.select();
                    }
                });
            },
            bukaModalEdit(p, focusField = 'nama') {
                if (!p || !p.id) {
                    return;
                }
                this.editData = {
                    id: p.id,
                    nama: p.nama || '',
                    tanggal: p.tanggal || '',
                    lingkup_materi: p.lingkup_materi || '',
                    jenis: p.jenis || 'teori',
                    bobot: p.bobot || '1.0',
                };
                this.modalEdit = true;
                this.$nextTick(() => {
                    const target = focusField === 'materi' ? this.$refs.inputEditMateri : this.$refs.inputEditNama;
                    if (target) {
                        target.focus();
                    }
                });
            },
        };
    }
</script>
@php
    $kkmAktif = $kelas->getKkmForMapel($mapel);
    $formatifMapelItems = $allMapel->map(function ($m) use ($kelas, $mapel, $tahun, $bulan) {
        $kkmMapel = $kelas->getKkmForMapel($m);

        return [
            'id' => $m->id,
            'nama' => $m->nama,
            'url' => route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $m->id, 'tahun' => $tahun, 'bulan' => $bulan]),
            'active' => $m->id === $mapel->id,
            'badge' => $kkmMapel,
            'badge_title' => 'KKM ' . $kkmMapel,
            'badge_tone' => 'slate',
        ];
    })->all();
    $panduanSingkat = 'Tugas/penilaian harian tersimpan terpisah dari Ulangan Bulanan dan otomatis digabung rata-rata ke Nilai Formatif Rapor.';

    $bulanKeys = array_keys($daftarBulanSemester);
    $currentBulanIdx = array_search($bulan, $bulanKeys, true);
    $prevBulan = ($currentBulanIdx !== false && $currentBulanIdx > 0) ? $bulanKeys[$currentBulanIdx - 1] : null;
    $nextBulan = ($currentBulanIdx !== false && $currentBulanIdx < count($bulanKeys) - 1) ? $bulanKeys[$currentBulanIdx + 1] : null;
    $prevBulanNama = $prevBulan !== null ? ($daftarBulanSemester[$prevBulan] ?? null) : null;
    $nextBulanNama = $nextBulan !== null ? ($daftarBulanSemester[$nextBulan] ?? null) : null;
    $prevBulanUrl = $prevBulan !== null
        ? route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'bulan' => $prevBulan])
        : null;
    $nextBulanUrl = $nextBulan !== null
        ? route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'bulan' => $nextBulan])
        : null;
@endphp
<div class="space-y-3.5" x-data="formatifHarianModalState()" @keydown.escape.window="modalTambah = false; modalEdit = false; modalKosongkan = false">

    <!-- Header Ringkas (Baris 1) + Toolbar Terpadu (Baris 2) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm divide-y divide-slate-100">

        <!-- Baris 1: Header Halaman (Judul + Info Panduan + Kelas + TP) & Switcher Mode Input -->
        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                   class="w-8 h-8 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition flex items-center justify-center shrink-0"
                   title="Kembali ke Lembar Nilai Rapor">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                    <h1 class="text-sm sm:text-base font-black text-slate-900 tracking-tight">
                        Rincian Penilaian Harian
                    </h1>

                    <!-- Ikon Panduan Ringkas dengan Tooltip -->
                    <div class="relative inline-flex items-center"
                         :class="{ 'z-[60]': showTip, 'z-auto': !showTip }"
                         x-data="{ showTip: false }"
                         @mouseenter="showTip = true"
                         @mouseleave="showTip = false"
                         @click.outside="showTip = false">
                        <button type="button"
                                @click="showTip = !showTip"
                                aria-label="Panduan penilaian harian"
                                title="{{ $panduanSingkat }}"
                                data-panduan-tooltip-trigger
                                class="w-5 h-5 rounded-full text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition flex items-center justify-center cursor-pointer">
                            <i class="fa-solid fa-circle-info text-xs"></i>
                        </button>
                        <div x-show="showTip"
                             x-cloak
                             x-transition.opacity.duration.150ms
                             role="tooltip"
                             class="fixed left-4 right-4 top-20 sm:absolute sm:left-1/2 sm:right-auto sm:top-full sm:-translate-x-1/2 sm:mt-2 sm:w-72 p-3 rounded-xl bg-slate-900 text-white text-[11px] leading-relaxed shadow-xl z-[60]"
                             style="display: none;">
                            <p class="font-bold text-blue-300 mb-0.5">Otomatisasi Nilai Formatif</p>
                            <p class="text-slate-200">{{ $panduanSingkat }}</p>
                        </div>
                    </div>

                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ $kelas->nama }}
                    </span>
                    <span class="text-xs font-medium text-slate-500">
                        TP {{ $kelas->tahunAjaran->nama_lengkap ?? '-' }} &middot; Semester {{ ucfirst($semester) }}
                    </span>
                    @if($isReadOnly ?? false)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            <i class="fa-solid fa-eye text-[10px]"></i>
                            <span>Mode Pantau (Read-Only)</span>
                        </span>
                    @elseif($penilaianList->isNotEmpty())
                        <span id="harianAutosaveTopBadge"
                              data-autosave-badge
                              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fa-solid fa-cloud-arrow-up text-[10px]"></i>
                            <span>Simpan Otomatis Aktif</span>
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @include('kelas.mapel.partials.input_nilai_dropdown', ['activeMode' => 'harian'])
            </div>
        </div>

        <!-- Baris 2: Toolbar Terpadu (Konteks Kiri | Statistik Tengah | Aksi Kanan) -->
        <div class="px-4 py-2.5 bg-slate-50/60 rounded-b-2xl flex flex-wrap items-center justify-between gap-x-4 gap-y-2.5 text-xs">

            <!-- Kiri: Konteks (Dropdown Mapel + Pager + Bulan) -->
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                @if($allMapel->isNotEmpty())
                    @include('partials.mapel_dropdown', [
                        'items' => $formatifMapelItems,
                        'labelPrefix' => 'Mapel:',
                        'accent' => 'emerald',
                        'align' => 'left',
                    ])
                @endif

                <div class="inline-flex items-center gap-1 shrink-0" data-harian-bulan-toolbar>
                    @if($prevBulanUrl)
                        <a href="{{ $prevBulanUrl }}"
                           data-harian-bulan-nav="prev"
                           title="Bulan sebelumnya: {{ $prevBulanNama }} {{ $tahun }}"
                           aria-label="Bulan sebelumnya: {{ $prevBulanNama }}"
                           class="w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-600 hover:text-slate-900 border border-slate-200/90 transition flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        </a>
                    @else
                        <span class="w-8 h-8 rounded-xl bg-slate-100/80 text-slate-300 border border-slate-200/70 flex items-center justify-center shrink-0 cursor-not-allowed"
                              aria-disabled="true"
                              title="Sudah di bulan pertama semester">
                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                        </span>
                    @endif

                    <form id="formFilterBulanFormatifHarian"
                          action="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
                          method="GET"
                          class="relative inline-flex items-center shrink-0">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <i class="fa-regular fa-calendar text-slate-400 text-xs absolute left-3 pointer-events-none"></i>
                        <select id="selectBulanFormatifHarian"
                                name="bulan"
                                aria-label="Pilih bulan penilaian"
                                class="bg-white border border-slate-200/90 hover:border-slate-300 font-bold text-slate-800 rounded-xl pl-8 pr-7 py-2 text-xs focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:outline-none cursor-pointer transition">
                            @foreach($daftarBulanSemester as $bNum => $bNama)
                                <option value="{{ $bNum }}" {{ $bulan == $bNum ? 'selected' : '' }}>
                                    {{ $bNama }} {{ $tahun }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($nextBulanUrl)
                        <a href="{{ $nextBulanUrl }}"
                           data-harian-bulan-nav="next"
                           title="Bulan berikutnya: {{ $nextBulanNama }} {{ $tahun }}"
                           aria-label="Bulan berikutnya: {{ $nextBulanNama }}"
                           class="w-8 h-8 rounded-xl bg-white hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 border border-slate-200/90 hover:border-emerald-300 transition flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                    @else
                        <span class="w-8 h-8 rounded-xl bg-slate-100/80 text-slate-300 border border-slate-200/70 flex items-center justify-center shrink-0 cursor-not-allowed"
                              aria-disabled="true"
                              title="Sudah di bulan terakhir semester">
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </span>
                    @endif
                </div>
            </div>

            <!-- Tengah: Statistik Ringkas Satu Baris -->
            <div class="flex items-center gap-2 text-[11px] font-medium text-slate-500 tabular-nums" data-formatif-stats>
                <span><strong class="font-bold text-slate-700">{{ $kelasSiswaList->count() }}</strong> siswa</span>
                <span class="text-slate-300">&middot;</span>
                <span><strong class="font-bold text-slate-700">{{ $penilaianList->count() }}</strong> kolom harian</span>
                <span class="text-slate-300">&middot;</span>
                <span>KKM <strong class="font-bold text-slate-700 font-mono">{{ $kkmAktif }}</strong></span>
            </div>

            <!-- Kanan: Aksi -->
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                @if(! ($isReadOnly ?? false))
                    <button type="button"
                            @click="bukaModalTambah()"
                            title="Tambah Penilaian Harian"
                            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus text-[11px]"></i>
                        <span>Tambah Kolom</span>
                    </button>
                @endif

                <a href="{{ route('kelas.mapel.formatif-harian.cetak', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                   target="_blank"
                   class="px-3 py-2 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-1.5"
                   title="Cetak lembar rincian penilaian harian bulan {{ $namaBulan }} (Format F4/A4)">
                    <i class="fa-solid fa-print text-amber-400 text-[11px]"></i>
                    <span>Cetak F4</span>
                </a>

                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                   data-harian-flush-nav
                   class="px-3 py-2 bg-white hover:bg-slate-100 text-slate-700 font-bold rounded-xl text-xs border border-slate-200/90 transition flex items-center gap-1.5"
                   title="Lihat rekap formatif bulanan">
                    <i class="fa-solid fa-table-cells text-slate-500 text-[11px]"></i>
                    <span>Bulanan</span>
                </a>

                @if($penilaianList->isNotEmpty() && ! ($isReadOnly ?? false))
                    <button type="button"
                            @click="modalKosongkan = true"
                            class="px-2.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl text-xs border border-rose-200 transition flex items-center gap-1.5 cursor-pointer"
                            title="Kosongkan nilai harian per kolom atau seluruh bulan {{ $namaBulan }}">
                        <i class="fa-solid fa-trash-can text-rose-600 text-[11px]"></i>
                        <span class="hidden xl:inline">Kosongkan</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Formulir Matriks Nilai Harian -->
    <form id="formFormatifHarian"
          action="{{ route('kelas.mapel.formatif-harian.simpan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
          method="POST"
          data-autosave-url="{{ route('kelas.mapel.formatif-harian.autosave', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false) }}"
          data-tahun="{{ $tahun }}"
          data-bulan="{{ $bulan }}">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('formFormatifHarian');
                const autosaveUrl = form?.dataset.autosaveUrl;
                const bulanFilterForm = document.getElementById('formFilterBulanFormatifHarian');
                const bulanFilterSelect = document.getElementById('selectBulanFormatifHarian');

                if (!form || !autosaveUrl) {
                    if (bulanFilterSelect && bulanFilterForm) {
                        bulanFilterSelect.addEventListener('change', () => bulanFilterForm.submit());
                    }
                    return;
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const timers = new WeakMap();
                const lastSaved = new WeakMap();
                const inFlight = new WeakMap();
                const queuedResave = new WeakSet();
                const failedCells = new Set();
                const allCells = Array.from(form.querySelectorAll('.input-harian-cell'));
                let pendingCount = 0;
                let activeDebounceCount = 0;
                let pillHideTimer = null;

                // Mode autosave murni: cegah submit form penuh (mis. saat tekan Enter)
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                });

                window.addEventListener('beforeunload', (e) => {
                    if (pendingCount > 0 || activeDebounceCount > 0 || failedCells.size > 0) {
                        flushAllPendingCells(true);
                        e.preventDefault();
                        e.returnValue = 'Ada nilai harian yang sedang disimpan!';
                    }
                });

                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'hidden') {
                        flushAllPendingCells(true);
                    }
                });

                window.addEventListener('pagehide', () => {
                    flushAllPendingCells(true);
                });

                function escapeHarianHtml(str) {
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                function updateRetryButtons() {
                    const hasFailed = failedCells.size > 0;
                    const footerRetry = document.getElementById('btnRetryHarianAutosave');
                    if (footerRetry) {
                        footerRetry.classList.toggle('hidden', !hasFailed);
                    }
                }

                function setHarianStatus(state, text) {
                    const footerBadge = document.getElementById('harianAutosaveStatus');
                    const topBadge = document.getElementById('harianAutosaveTopBadge');
                    const pill = document.getElementById('harianAutosavePill');
                    const pillInner = document.getElementById('harianAutosavePillInner');

                    if (pillHideTimer) {
                        clearTimeout(pillHideTimer);
                        pillHideTimer = null;
                    }

                    const safeText = escapeHarianHtml(text || '');
                    let badgeClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    let topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    let pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-emerald-50/95 text-emerald-800 border-emerald-200';
                    let iconHtml = '<i class="fa-solid fa-circle-check text-[10px]"></i>';

                    if (state === 'pending') {
                        badgeClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
                        topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
                        pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-amber-50/95 text-amber-800 border-amber-200';
                        iconHtml = '<i class="fa-solid fa-pen text-[10px]"></i>';
                    } else if (state === 'saving') {
                        badgeClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
                        topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
                        pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-blue-50/95 text-blue-800 border-blue-200';
                        iconHtml = '<i class="fa-solid fa-spinner fa-spin text-[10px]"></i>';
                    } else if (state === 'error') {
                        badgeClass = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
                        topClass = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
                        pillClass = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2.5 backdrop-blur-md bg-rose-50/95 text-rose-800 border-rose-300 pointer-events-auto';
                        iconHtml = '<i class="fa-solid fa-triangle-exclamation text-[10px]"></i>';
                    }

                    const labelHtml = `${iconHtml}<span>${safeText}</span>`;

                    if (footerBadge) {
                        footerBadge.classList.remove('hidden');
                        footerBadge.className = badgeClass;
                        footerBadge.innerHTML = labelHtml;
                    }

                    if (topBadge) {
                        topBadge.className = topClass;
                        topBadge.innerHTML = labelHtml;
                    }

                    if (pill && pillInner) {
                        pill.classList.remove('hidden');
                        pillInner.className = pillClass;
                        if (state === 'error' && failedCells.size > 0) {
                            pillInner.innerHTML = `${labelHtml}<button type="button" onclick="window.retryHarianAutosave && window.retryHarianAutosave()" class="ml-1 px-2 py-0.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer transition">Coba Ulang</button>`;
                        } else {
                            pillInner.innerHTML = labelHtml;
                        }

                        if (state === 'saved') {
                            pillHideTimer = setTimeout(() => {
                                if (pendingCount === 0 && activeDebounceCount === 0 && failedCells.size === 0) {
                                    pill.classList.add('hidden');
                                }
                            }, 2800);
                        }
                    }

                    updateRetryButtons();
                }

                function parseHarianNilai(inputEl) {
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

                function cancelTimer(el) {
                    const existing = timers.get(el);
                    if (existing) {
                        clearTimeout(existing);
                        timers.delete(el);
                        activeDebounceCount = Math.max(0, activeDebounceCount - 1);
                    }
                }

                function setCellVisualState(el, state) {
                    el.classList.remove(
                        'ring-2',
                        'ring-rose-400',
                        'border-rose-500',
                        'ring-emerald-400',
                        'border-emerald-400',
                        'border-amber-400',
                        'bg-amber-50/40',
                        'border-blue-400'
                    );

                    if (state === 'pending') {
                        el.classList.add('border-amber-400', 'bg-amber-50/40');
                    } else if (state === 'saving') {
                        el.classList.add('border-blue-400');
                    } else if (state === 'error') {
                        el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                    } else if (state === 'saved') {
                        el.classList.add('ring-2', 'ring-emerald-400', 'border-emerald-400');
                        setTimeout(() => {
                            el.classList.remove('ring-2', 'ring-emerald-400', 'border-emerald-400');
                        }, 900);
                    }
                }

                function flushHarianCell(inputEl, options = {}) {
                    const { keepalive = false, force = false } = options;
                    cancelTimer(inputEl);
                    if (inputEl.disabled) {
                        return Promise.resolve();
                    }

                    const parsed = parseHarianNilai(inputEl);
                    if (!parsed.valid) {
                        setCellVisualState(inputEl, 'error');
                        setHarianStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                        return Promise.resolve();
                    }

                    if (!force && !failedCells.has(inputEl) && lastSaved.has(inputEl) && lastSaved.get(inputEl) === parsed.normalized) {
                        setCellVisualState(inputEl, 'idle');
                        return Promise.resolve();
                    }

                    // Cegah race condition: jika sel ini sedang dikirim, antrekan pengiriman ulang nilai terbaru
                    if (inFlight.has(inputEl)) {
                        queuedResave.add(inputEl);
                        return inFlight.get(inputEl);
                    }

                    const ksId = Number(inputEl.dataset.siswaId);
                    const penilaianId = Number(inputEl.dataset.penilaianId);
                    if (!ksId || !penilaianId) {
                        return Promise.resolve();
                    }

                    const sentNormalized = parsed.normalized;
                    const task = (async () => {
                        pendingCount++;
                        setCellVisualState(inputEl, 'saving');
                        setHarianStatus('saving', 'Menyimpan otomatis...');

                        try {
                            const res = await fetch(autosaveUrl, {
                                method: 'POST',
                                keepalive,
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: JSON.stringify({
                                    penilaian_id: penilaianId,
                                    kelas_siswa_id: ksId,
                                    tahun: Number(form.dataset.tahun),
                                    bulan: Number(form.dataset.bulan),
                                    nilai: parsed.num === null ? null : sentNormalized,
                                }),
                            });

                            let data = {};
                            try {
                                data = await res.json();
                            } catch (_) {
                                data = {};
                            }

                            if (!res.ok || !data.success) {
                                let errMsg = data.errors?.nilai?.[0] || data.message || 'Gagal menyimpan otomatis';
                                if (res.status === 419) {
                                    errMsg = 'Sesi habis, muat ulang halaman';
                                }
                                failedCells.add(inputEl);
                                setCellVisualState(inputEl, 'error');
                                setHarianStatus('error', errMsg);
                                return;
                            }

                            failedCells.delete(inputEl);
                            lastSaved.set(inputEl, sentNormalized);

                            const liveAvgEl = document.getElementById('live-avg-' + ksId);
                            if (liveAvgEl && (data.avg_bulan !== undefined || data.avg_teori !== undefined)) {
                                liveAvgEl.textContent = data.avg_bulan ?? data.avg_teori ?? '-';
                            }

                            if (data.rata_formatif !== undefined) {
                                const savedCell = document.getElementById('saved-bulanan-' + ksId);
                                if (savedCell) {
                                    if (data.rata_formatif !== null && data.rata_formatif !== '-') {
                                        savedCell.innerHTML = `<span class="px-2 py-0.5 rounded-md font-bold bg-emerald-50 border border-emerald-200 text-emerald-800">${escapeHarianHtml(data.rata_formatif)}</span>`;
                                    } else {
                                        savedCell.innerHTML = '<span class="text-slate-400">-</span>';
                                    }
                                }
                            }

                            // Hanya tampilkan hijau & selesai jika user tidak sedang mengetik nilai baru pada sel ini
                            const latestCheck = parseHarianNilai(inputEl);
                            if (latestCheck.valid && latestCheck.normalized === sentNormalized) {
                                setCellVisualState(inputEl, 'saved');
                            }

                            if (pendingCount <= 1 && activeDebounceCount === 0 && failedCells.size === 0 && !queuedResave.has(inputEl)) {
                                setHarianStatus('saved', 'Tersimpan otomatis ' + (data.saved_at || ''));
                            }
                        } catch (_) {
                            failedCells.add(inputEl);
                            setCellVisualState(inputEl, 'error');
                            setHarianStatus('error', 'Koneksi terganggu, klik Coba Ulang');
                        } finally {
                            pendingCount = Math.max(0, pendingCount - 1);
                            inFlight.delete(inputEl);

                            if (queuedResave.has(inputEl)) {
                                queuedResave.delete(inputEl);
                                await flushHarianCell(inputEl, { keepalive });
                            }
                        }
                    })();

                    inFlight.set(inputEl, task);
                    return task;
                }

                async function flushAllPendingCells(keepalive = false) {
                    const promises = [];
                    allCells.forEach(el => {
                        if (el.disabled) return;
                        const parsed = parseHarianNilai(el);
                        const hasTimer = timers.has(el);
                        const hasUnsaved = parsed.valid && (!lastSaved.has(el) || lastSaved.get(el) !== parsed.normalized);
                        if (hasTimer || hasUnsaved || failedCells.has(el)) {
                            promises.push(flushHarianCell(el, { keepalive, force: failedCells.has(el) }));
                        } else if (inFlight.has(el)) {
                            promises.push(inFlight.get(el));
                        }
                    });
                    if (promises.length > 0) {
                        await Promise.allSettled(promises);
                    }
                }

                window.retryHarianAutosave = async function () {
                    const targets = Array.from(failedCells);
                    if (targets.length === 0) return;
                    await Promise.allSettled(targets.map(el => flushHarianCell(el, { force: true })));
                };

                function moveVerticalFocus(currentEl, direction) {
                    const colIdx = currentEl.dataset.colIndex;
                    const currRow = Number(currentEl.dataset.rowIndex);
                    if (colIdx === undefined || Number.isNaN(currRow)) return;

                    let nextRow = currRow + direction;
                    while (nextRow >= 0 && nextRow < allCells.length) {
                        const target = form.querySelector(`.input-harian-cell[data-col-index="${colIdx}"][data-row-index="${nextRow}"]`);
                        if (!target) break;
                        if (!target.disabled) {
                            target.focus();
                            target.select();
                            return;
                        }
                        nextRow += direction;
                    }
                }

                allCells.forEach(el => {
                    const initParsed = parseHarianNilai(el);
                    lastSaved.set(el, initParsed.valid ? initParsed.normalized : el.value.trim());

                    // Cegah scroll mouse mengubah angka secara tidak sengaja
                    el.addEventListener('wheel', (e) => {
                        if (document.activeElement === el) {
                            e.preventDefault();
                        }
                    }, { passive: false });

                    // Navigasi cepat seperti Excel: Enter / Panah Bawah / Panah Atas
                    el.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === 'ArrowDown') {
                            e.preventDefault();
                            flushHarianCell(el);
                            moveVerticalFocus(el, 1);
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            flushHarianCell(el);
                            moveVerticalFocus(el, -1);
                        }
                    });

                    el.addEventListener('input', () => {
                        const check = parseHarianNilai(el);
                        if (!check.valid) {
                            cancelTimer(el);
                            setCellVisualState(el, 'error');
                            setHarianStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                            return;
                        }

                        if (lastSaved.has(el) && lastSaved.get(el) === check.normalized && !failedCells.has(el)) {
                            cancelTimer(el);
                            setCellVisualState(el, 'idle');
                            return;
                        }

                        setCellVisualState(el, 'pending');
                        setHarianStatus('pending', 'Menyiapkan simpan otomatis...');
                        cancelTimer(el);
                        activeDebounceCount++;
                        const tid = setTimeout(() => {
                            timers.delete(el);
                            activeDebounceCount = Math.max(0, activeDebounceCount - 1);
                            flushHarianCell(el);
                        }, 400);
                        timers.set(el, tid);
                    });

                    el.addEventListener('change', () => flushHarianCell(el));
                    el.addEventListener('blur', () => flushHarianCell(el));
                });

                // Pastikan semua nilai tersimpan sebelum berpindah bulan atau pindah halaman
                if (bulanFilterSelect && bulanFilterForm) {
                    bulanFilterSelect.addEventListener('change', async () => {
                        await flushAllPendingCells(true);
                        bulanFilterForm.submit();
                    });
                }

                document.querySelectorAll('[data-harian-bulan-nav], [data-harian-flush-nav]').forEach(link => {
                    link.addEventListener('click', async (e) => {
                        if (pendingCount > 0 || activeDebounceCount > 0 || failedCells.size > 0) {
                            e.preventDefault();
                            await flushAllPendingCells(true);
                            window.location.href = link.href;
                        }
                    });
                });
            });
        </script>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden relative z-0">
            @if($penilaianList->isEmpty())
                <div class="py-10 px-6 text-center text-slate-500">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-3 shadow-2xs">
                        <i class="fa-solid fa-file-circle-plus"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">
                        Belum Ada Kolom Penilaian Harian
                    </h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mt-1 leading-relaxed">
                        Belum ada penilaian harian pada bulan <strong>{{ $namaBulan }} {{ $tahun }}</strong>. Gunakan tombol <strong>+ Tambah Kolom</strong> pada toolbar di atas untuk mulai menginput nilai (misal: Harian 1, Tugas 1, atau TP 1).
                    </p>
                    @if($prevBulanUrl || $nextBulanUrl)
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-2" data-harian-bulan-empty-nav>
                            @if($prevBulanUrl)
                                <a href="{{ $prevBulanUrl }}"
                                   data-harian-bulan-nav="prev"
                                   class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition inline-flex items-center gap-1.5">
                                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    <span>{{ $prevBulanNama }}</span>
                                </a>
                            @endif
                            @if($nextBulanUrl)
                                <a href="{{ $nextBulanUrl }}"
                                   data-harian-bulan-nav="next"
                                   class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm inline-flex items-center gap-1.5">
                                    <span>Lanjut: {{ $nextBulanNama }}</span>
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto max-h-[70vh]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="sticky top-0 z-20">
                            <tr class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                <th rowspan="2" class="py-3 px-3 w-10 text-center border-r border-slate-200 align-middle">No</th>
                                <th rowspan="2" class="py-3 px-3 sm:px-4 min-w-[135px] max-w-[160px] sm:min-w-[200px] sm:max-w-none border-r border-slate-200 sticky left-0 bg-slate-50 z-30 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)] align-middle">
                                    Nama Peserta Didik
                                </th>

                                <th colspan="{{ $penilaianList->count() }}" class="py-2 px-3 border-r border-slate-200 bg-blue-50/70">
                                    <span class="text-[11px] font-extrabold text-slate-700 normal-case tracking-normal flex items-center gap-1.5">
                                        <i class="fa-solid fa-table-columns text-blue-600"></i>
                                        <span>Rincian Penilaian Harian ({{ $penilaianList->count() }} kolom)</span>
                                    </span>
                                </th>

                                <th rowspan="2" class="py-3 px-3 text-center border-r border-emerald-200 bg-emerald-50 text-emerald-950 font-black w-28 align-middle">
                                    Rata-rata {{ substr($namaBulan, 0, 3) }}
                                    <span class="block text-[9px] font-normal text-emerald-800 font-sans">Otomatis Terhitung</span>
                                </th>

                                <th rowspan="2" class="py-3 px-3 text-center bg-slate-100 text-slate-700 font-bold w-32 align-middle" title="Nilai Formatif gabungan (Tugas Harian + Ulangan Bulanan) yang masuk ke rapor">
                                    Formatif Rapor
                                    <span class="block text-[9px] font-normal text-slate-500 font-sans">Gabungan Harian &amp; Bulanan</span>
                                </th>
                            </tr>

                            <tr class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                @foreach($penilaianList as $p)
                                    @php
                                        $pPayload = [
                                            'id' => $p->id,
                                            'nama' => $p->nama,
                                            'tanggal' => $p->tanggal?->format('Y-m-d') ?? '',
                                            'lingkup_materi' => $p->lingkup_materi ?? '',
                                            'jenis' => $p->jenis ?? 'teori',
                                            'bobot' => (string) ($p->bobot ?? '1.0'),
                                        ];
                                    @endphp
                                    <th class="py-2.5 px-3 text-center border-r border-slate-200 min-w-[140px] max-w-[190px] align-top {{ $p->jenis === 'praktik' ? 'bg-cyan-50/70' : 'bg-blue-50/40' }}">
                                        <div class="flex items-center justify-between gap-1 mb-1">
                                            <span class="font-extrabold text-slate-900 truncate normal-case tracking-normal" title="{{ $p->nama }}">
                                                {{ $p->nama }}
                                            </span>
                                            <div class="flex items-center gap-1 shrink-0">
                                                @if(! ($isReadOnly ?? false))
                                                    <button type="button"
                                                            data-penilaian="{{ json_encode($pPayload) }}"
                                                            @click="bukaModalEdit(JSON.parse($el.dataset.penilaian), 'nama')"
                                                            class="w-5 h-5 rounded hover:bg-slate-200 text-slate-500 hover:text-blue-600 flex items-center justify-center text-[10px] cursor-pointer"
                                                            title="Edit nama, tanggal, atau materi kolom ini">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                    <button type="button"
                                                            data-id="{{ $p->id }}"
                                                            data-nama="{{ $p->nama }}"
                                                            onclick="konfirmasiHapusPenilaian(this.dataset.id, this.dataset.nama)"
                                                            class="w-5 h-5 rounded hover:bg-rose-100 text-slate-400 hover:text-rose-600 flex items-center justify-center text-[10px] cursor-pointer"
                                                            title="Hapus kolom penilaian ini">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="text-[10px] text-slate-500 font-normal normal-case tracking-normal space-y-1">
                                            @if($p->tanggal)
                                                <div class="flex items-center justify-center gap-1 font-mono text-[9px] text-slate-600">
                                                    <i class="fa-regular fa-calendar-days text-[9px]"></i> {{ $p->tanggal_format }}
                                                </div>
                                            @endif

                                            @if($p->lingkup_materi)
                                                @if($isReadOnly ?? false)
                                                    <div class="w-full truncate text-[9px] text-slate-700 bg-white/90 px-1.5 py-0.5 rounded border border-slate-200"
                                                         title="{{ $p->lingkup_materi }}">
                                                        {{ $p->lingkup_materi }}
                                                    </div>
                                                @else
                                                    <button type="button"
                                                            data-penilaian="{{ json_encode($pPayload) }}"
                                                            @click="bukaModalEdit(JSON.parse($el.dataset.penilaian), 'materi')"
                                                            class="w-full truncate text-[9px] text-slate-700 hover:text-blue-700 bg-white/90 hover:bg-blue-50 px-1.5 py-0.5 rounded border border-slate-200 hover:border-blue-300 transition cursor-pointer"
                                                            title="Klik untuk ubah materi/TP: {{ $p->lingkup_materi }}">
                                                        {{ $p->lingkup_materi }}
                                                    </button>
                                                @endif
                                            @elseif(! ($isReadOnly ?? false))
                                                <button type="button"
                                                        data-penilaian="{{ json_encode($pPayload) }}"
                                                        @click="bukaModalEdit(JSON.parse($el.dataset.penilaian), 'materi')"
                                                        class="inline-flex items-center justify-center gap-1 text-[9px] text-slate-400 hover:text-blue-600 px-1.5 py-0.5 rounded border border-dashed border-slate-300 hover:border-blue-300 transition cursor-pointer"
                                                        title="Klik untuk mengisi lingkup materi / TP">
                                                    <i class="fa-solid fa-tag text-[8px]"></i>
                                                    <span>Isi Materi / TP</span>
                                                </button>
                                            @endif

                                            @if($p->jenis === 'praktik')
                                                <span class="inline-block px-1.5 py-0.5 rounded text-[8px] font-black uppercase bg-cyan-100 text-cyan-800">
                                                    Praktik
                                                </span>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 font-medium">
                            @foreach($kelasSiswaList as $idx => $ks)
                                @php
                                    $rek = $rekapPerSiswa[$ks->id] ?? null;
                                    $currAvg = $rek['avg_bulan'] ?? $rek['avg_teori'] ?? null;
                                    $savedFormatifRapor = $rek['rata_formatif_rapor'] ?? null;
                                    $isLockedRow = (bool) ($rek['is_locked'] ?? false);
                                    $isCellDisabled = ($isReadOnly ?? false) || $isLockedRow;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition" id="row-siswa-{{ $ks->id }}">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="py-2.5 px-3 sm:px-4 border-r border-slate-200 sticky left-0 bg-white z-10 max-w-[160px] sm:max-w-none sm:whitespace-nowrap shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-slate-900">{{ $ks->siswa->nama }}</span>
                                            @if($isLockedRow)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200" title="Nilai rapor siswa ini terkunci">
                                                    <i class="fa-solid fa-lock text-[8px]"></i>
                                                    <span>Terkunci</span>
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-mono">NIS: {{ $ks->siswa->nis }}</div>
                                    </td>

                                    @foreach($penilaianList as $colIdx => $p)
                                        @php
                                            $val = $matrixHarian[$p->id][$ks->id] ?? '';
                                        @endphp
                                        <td class="py-2 px-2 text-center border-r border-slate-200 {{ $p->jenis === 'praktik' ? 'bg-cyan-50/20' : '' }}">
                                            <input type="number" step="0.1" min="0" max="100"
                                                   name="nilai[{{ $p->id }}][{{ $ks->id }}]"
                                                   value="{{ old('nilai.' . $p->id . '.' . $ks->id, $val) }}"
                                                   placeholder="-"
                                                   data-penilaian-id="{{ $p->id }}"
                                                   data-siswa-id="{{ $ks->id }}"
                                                   data-jenis="{{ $p->jenis }}"
                                                   data-row-index="{{ $idx }}"
                                                   data-col-index="{{ $colIdx }}"
                                                   @disabled($isCellDisabled)
                                                   @if($isLockedRow)
                                                       title="Nilai rapor siswa ini terkunci dan tidak dapat diubah"
                                                   @elseif($isReadOnly ?? false)
                                                       title="Mode pantau (Read-Only)"
                                                   @endif
                                                   oninput="hitungLiveRataRata({{ $ks->id }})"
                                                   class="input-harian-cell w-16 text-center font-mono font-bold text-xs py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed transition">
                                        </td>
                                    @endforeach

                                    <!-- Kolom Rata-rata Otomatis Terhitung -->
                                    <td class="py-2.5 px-3 text-center border-r border-emerald-200 bg-emerald-50/50">
                                        <span class="font-black text-sm text-emerald-950 font-mono" id="live-avg-{{ $ks->id }}">
                                            {{ $currAvg !== null ? \App\Services\HitungNilaiService::formatAngka($currAvg) : '-' }}
                                        </span>
                                    </td>

                                    <!-- Nilai Formatif Rapor (Gabungan Harian & Bulanan) -->
                                    <td id="saved-bulanan-{{ $ks->id }}" class="py-2.5 px-3 text-center bg-slate-50 font-mono text-xs text-slate-600">
                                        @if($savedFormatifRapor !== null)
                                            <span class="px-2 py-0.5 rounded-md font-bold bg-white border border-slate-200 text-slate-800">
                                                {{ \App\Services\HitungNilaiService::formatAngka($savedFormatifRapor) }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Footer Status Simpan Otomatis -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500 font-medium">
                        @if($isReadOnly ?? false)
                            <div class="flex items-center gap-1.5 text-amber-800">
                                <i class="fa-solid fa-eye text-amber-600"></i>
                                <span>Anda masuk dalam mode pantau (Read-Only). Perubahan nilai tidak diaktifkan.</span>
                            </div>
                        @else
                            <div class="flex items-center gap-1.5">
                                <i class="fa-solid fa-cloud-arrow-up text-emerald-600"></i>
                                <span>Simpan otomatis aktif &mdash; setiap nilai langsung tersimpan tanpa perlu tekan Simpan &amp; otomatis memperbarui Nilai Formatif Rapor. Gunakan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 text-[10px] font-mono text-slate-700">Enter</kbd> untuk lanjut ke siswa berikutnya.</span>
                            </div>
                            <span id="harianAutosaveStatus"
                                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-circle-check text-[10px]"></i>
                                <span>Siap simpan otomatis</span>
                            </span>
                            <button type="button"
                                    id="btnRetryHarianAutosave"
                                    onclick="window.retryHarianAutosave && window.retryHarianAutosave()"
                                    class="hidden px-3 py-1 rounded-full text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition cursor-pointer">
                                <i class="fa-solid fa-rotate-right mr-1"></i>Coba Simpan Ulang
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0" data-harian-bulan-footer>
                        @if($prevBulanUrl)
                            <a href="{{ $prevBulanUrl }}"
                               data-harian-bulan-nav="prev"
                               class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition shadow-2xs flex items-center gap-1.5"
                               title="Pindah ke bulan sebelumnya ({{ $prevBulanNama }} {{ $tahun }})">
                                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                <span>{{ $prevBulanNama }}</span>
                            </a>
                        @endif

                        @if($nextBulanUrl)
                            <a href="{{ $nextBulanUrl }}"
                               data-harian-bulan-nav="next"
                               class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm flex items-center gap-1.5"
                               title="Lanjut input ke bulan berikutnya ({{ $nextBulanNama }} {{ $tahun }})">
                                <span>Lanjut: {{ $nextBulanNama }}</span>
                                <i class="fa-solid fa-arrow-right text-[11px]"></i>
                            </a>
                        @endif

                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                           data-harian-flush-nav
                           class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition shadow-2xs flex items-center gap-1.5">
                            <i class="fa-solid fa-table-cells text-slate-500 text-[11px]"></i>
                            <span>Lihat Rekap Bulanan</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </form>

    @if(! ($isReadOnly ?? false))
    <!-- ============================================================== -->
    <!-- MODAL 1: TAMBAH PENILAIAN HARIAN BARU                          -->
    <!-- ============================================================== -->
    <div x-show="modalTambah" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="modalTambah = false"
             class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-slate-900 text-sm">Tambah Kolom Penilaian Harian</h3>
                        <p class="text-[11px] text-slate-500">{{ $mapel->nama }} &bull; Bulan {{ $namaBulan }}</p>
                    </div>
                </div>
                <button type="button" @click="modalTambah = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form action="{{ route('kelas.mapel.formatif-harian.tambah-penilaian', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" class="space-y-3.5">
                @csrf
                <input type="hidden" name="form_mode" value="tambah">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                @if($isValidationErrorTambah)
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-rose-800 text-[11px] space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Periksa kembali isian kolom:</span>
                        </div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Nama Penilaian <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" x-ref="inputTambahNama" required maxlength="150"
                           placeholder="Contoh: Harian 1, Tugas 1, TP 1, dsb."
                           value="{{ $isValidationErrorTambah ? old('nama', $defaultNamaInput) : $defaultNamaInput }}"
                           class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none font-semibold text-xs">
                    <p class="text-[10px] text-slate-400 mt-1">Tampil sebagai judul kolom (maks. 150 karakter).</p>
                </div>

                @php
                    $defaultTanggalTambah = ($tahun == now()->year && $bulan == now()->month)
                        ? now()->format('Y-m-d')
                        : \Carbon\Carbon::create($tahun, $bulan, 1)->format('Y-m-d');
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal Pelaksanaan</label>
                        <input type="date" name="tanggal"
                               value="{{ $isValidationErrorTambah ? old('tanggal', $defaultTanggalTambah) : $defaultTanggalTambah }}"
                               class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none font-semibold text-xs">
                        <p class="text-[10px] text-slate-400 mt-1">Bulan kolom otomatis mengikuti bulan pada tanggal ini.</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tambah Sekaligus</label>
                        <div class="flex items-center gap-2">
                            <input type="number" name="jumlah_kolom" min="1" max="10"
                                   value="{{ $isValidationErrorTambah ? old('jumlah_kolom', 1) : 1 }}"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none font-semibold text-xs text-center">
                            <span class="text-[11px] font-semibold text-slate-500 shrink-0">kolom</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">Isi &gt;1 untuk membuat nomor urut otomatis.</p>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lingkup Materi / Tujuan Pembelajaran (TP)</label>
                    <textarea name="lingkup_materi" rows="2" maxlength="500"
                              placeholder="Contoh: Menyimak Teks Narasi / Bilangan Cacah sampai 1.000"
                              class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none font-semibold text-xs">{{ $isValidationErrorTambah ? old('lingkup_materi', '') : '' }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-1">Opsional, maks. 500 karakter.</p>
                </div>

                @if($isPjok)
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Penilaian (Khusus PJOK)</label>
                        @php
                            $selectedJenisTambah = $isValidationErrorTambah ? old('jenis', 'teori') : 'teori';
                        @endphp
                        <select name="jenis" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none font-semibold text-xs">
                            <option value="teori" @selected($selectedJenisTambah === 'teori')>Formatif Teori (Fmt)</option>
                            <option value="praktik" @selected($selectedJenisTambah === 'praktik')>Praktik Jasmani (Prak)</option>
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jenis" value="teori">
                @endif

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" @click="modalTambah = false"
                            class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" name="lanjut_tambah" value="1"
                            class="px-3.5 py-2 rounded-xl font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition flex items-center gap-1.5 cursor-pointer"
                            title="Simpan lalu langsung buka form untuk kolom berikutnya">
                        <i class="fa-solid fa-forward-step"></i>
                        <span>Simpan & Tambah Lagi</span>
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl font-black text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Tambahkan Kolom</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 2: EDIT DATA PENILAIAN HARIAN                            -->
    <!-- ============================================================== -->
    <div x-show="modalEdit" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="modalEdit = false"
             class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-pen"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-slate-900 text-sm">Edit Penilaian Harian</h3>
                        <p class="text-[11px] text-slate-500">Ubah nama kolom, tanggal, atau lingkup materi / TP</p>
                    </div>
                </div>
                <button type="button" @click="modalEdit = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form :action="editActionTemplate.replace('__ID__', editData.id)"
                  @submit="if (!editData.id) { $event.preventDefault(); }"
                  method="POST" class="space-y-3.5">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_mode" value="edit">
                <input type="hidden" name="edit_penilaian_id" :value="editData.id">

                @if($isValidationErrorEdit)
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-rose-800 text-[11px] space-y-1">
                        <div class="font-bold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Periksa kembali perubahan kolom:</span>
                        </div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label class="block font-bold text-slate-700 mb-1">
                        Nama Penilaian <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" x-ref="inputEditNama" x-model="editData.nama" required maxlength="150"
                           class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none font-semibold text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Pelaksanaan</label>
                    <input type="date" name="tanggal" x-model="editData.tanggal"
                           class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none font-semibold text-xs">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Lingkup Materi / Tujuan Pembelajaran (TP)</label>
                    <textarea name="lingkup_materi" rows="2" maxlength="500" x-ref="inputEditMateri" x-model="editData.lingkup_materi"
                              placeholder="Tuliskan materi atau Tujuan Pembelajaran (TP)..."
                              class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none font-semibold text-xs"></textarea>
                    <p class="text-[10px] text-slate-400 mt-1">Opsional, maks. 500 karakter.</p>
                </div>

                @if($isPjok)
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Penilaian</label>
                        <select name="jenis" x-model="editData.jenis" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:outline-none font-semibold text-xs">
                            <option value="teori">Formatif Teori (Fmt)</option>
                            <option value="praktik">Praktik Jasmani (Prak)</option>
                        </select>
                    </div>
                @else
                    <input type="hidden" name="jenis" :value="editData.jenis || 'teori'">
                @endif

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="modalEdit = false"
                            class="px-4 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl font-black text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-check"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL 3: KOSONGKAN NILAI FORMATIF HARIAN                       -->
    <!-- ============================================================== -->
    <div x-show="modalKosongkan" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="modalKosongkan = false"
             class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-slate-200 text-xs">
            <div class="flex items-center justify-between pb-3 border-b border-rose-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-trash-can"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-rose-950 text-sm">Kosongkan Nilai Harian</h3>
                        <p class="text-[11px] text-rose-700">{{ $mapel->nama }} &bull; Bulan {{ $namaBulan }} {{ $tahun }}</p>
                    </div>
                </div>
                <button type="button" @click="modalKosongkan = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <form action="{{ route('kelas.mapel.formatif-harian.kosongkan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="POST" class="space-y-3.5">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <div class="p-3 bg-amber-50 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 leading-relaxed">
                    <strong>Kolom penilaian tetap ada</strong>, hanya isian nilai siswa yang dikosongkan dan rata-rata bulanan otomatis dihitung ulang.
                </div>

                <div class="space-y-2">
                    <label class="block font-bold text-slate-700">Pilih Cakupan yang Dikosongkan:</label>

                    <label class="flex items-start gap-2.5 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/40">
                        <input type="radio" name="scope" value="semua" x-model="kosongkanScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <div>
                            <span class="block font-bold text-slate-800">Semua Kolom Bulan {{ $namaBulan }}</span>
                            <span class="text-[10px] text-slate-500">Mengosongkan seluruh isian nilai di {{ $penilaianList->count() }} kolom bulan ini.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/40">
                        <input type="radio" name="scope" value="kolom" x-model="kosongkanScope" class="mt-0.5 text-rose-600 focus:ring-rose-500">
                        <div class="flex-1">
                            <span class="block font-bold text-slate-800">Hanya 1 Kolom Tertentu</span>
                            <span class="text-[10px] text-slate-500">Kosongkan nilai pada satu kolom penilaian saja.</span>
                        </div>
                    </label>
                </div>

                <div x-show="kosongkanScope === 'kolom'" class="pt-1">
                    <label class="block font-bold text-slate-700 mb-1">Pilih Kolom Penilaian:</label>
                    <select name="penilaian_id" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-rose-500 focus:outline-none font-semibold text-xs">
                        @foreach($penilaianList as $pOpt)
                            <option value="{{ $pOpt->id }}">{{ $pOpt->nama }} @if($pOpt->tanggal) ({{ $pOpt->tanggal->format('d/m/Y') }}) @endif</option>
                        @endforeach
                    </select>
                </div>

                <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl">
                    <label class="flex items-start gap-2 text-xs text-rose-950 cursor-pointer">
                        <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 rounded text-rose-600 focus:ring-rose-500 border-rose-300">
                        <span class="font-bold">Saya yakin ingin mengosongkan nilai formatif harian sesuai pilihan di atas.</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="modalKosongkan = false"
                            class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl font-black text-white bg-rose-600 hover:bg-rose-700 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Ya, Kosongkan Nilai</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Form Tersembunyi untuk Hapus Penilaian -->
    <form id="formHapusPenilaian" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>
    @endif

    <!-- Floating Indikator Status Simpan Otomatis -->
    <div id="harianAutosavePill"
         class="fixed bottom-20 md:bottom-5 right-4 md:right-5 z-50 hidden transition-all duration-300 pointer-events-none no-print">
        <div id="harianAutosavePillInner"
             class="px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-white/95 text-slate-700 border-slate-200">
        </div>
    </div>
</div>

<script>
    // Live calculation of row averages
    function hitungLiveRataRata(siswaId) {
        const row = document.getElementById('row-siswa-' + siswaId);
        if (!row) return;

        const inputs = row.querySelectorAll('.input-harian-cell');
        let total = 0;
        let count = 0;

        inputs.forEach(input => {
            const val = parseFloat(input.value);
            if (!isNaN(val) && val >= 0 && val <= 100) {
                total += val;
                count++;
            }
        });

        const spanAvg = document.getElementById('live-avg-' + siswaId);
        if (spanAvg) {
            if (count > 0) {
                const avg = (total / count).toFixed(1);
                spanAvg.textContent = avg.endsWith('.0') ? parseInt(avg) : avg.replace('.', ',');
            } else {
                spanAvg.textContent = '-';
            }
        }
    }

    const hapusPenilaianActionTemplate = {!! json_encode($hapusActionTemplate, JSON_HEX_TAG) !!};

    function konfirmasiHapusPenilaian(id, nama) {
        if (!id) {
            return;
        }
        if (confirm("Apakah Anda yakin ingin menghapus kolom penilaian '" + nama + "'? Semua nilai siswa pada kolom ini akan terhapus dan rata-rata bulanan akan disesuaikan.")) {
            const form = document.getElementById('formHapusPenilaian');
            form.action = hapusPenilaianActionTemplate.replace('__ID__', id);
            form.submit();
        }
    }
</script>
@endsection
