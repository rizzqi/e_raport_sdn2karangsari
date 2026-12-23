@php
    $isSts = $mode === 'sts';
    $labelMode = $isSts ? 'STS' : 'SAS';
    $judulForm = $isSts ? 'Form Input Nilai STS (Sumatif Tengah Semester)' : 'Form Input Nilai SAS (Sumatif Akhir Semester)';
    $bobotAktif = $isSts ? $bobotUts : $bobotUas;
    $routeAction = $isSts
        ? route('kelas.mapel.nilai.uts', ['kelas' => $kelas->id, 'mapel' => $mapel->id])
        : route('kelas.mapel.nilai.uas', ['kelas' => $kelas->id, 'mapel' => $mapel->id]);
    $routeCetak = $isSts
        ? route('kelas.mapel.nilai.cetak-uts-pdf', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'semester' => $semester])
        : route('kelas.mapel.nilai.cetak-uas-pdf', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'semester' => $semester]);
    $isiSeragamSumatifUrl = route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false);
    $samakanSumatifUrl = route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false);
    $defaultBulanSumatif = (int) (array_key_first($bulanSemester ?? []) ?: ($semester === 'genap' ? 1 : 7));
    $rentangBulanLabel = $semester === 'genap' ? 'JAN–JUN' : 'JUL–DES';
    $fieldName = $isSts ? 'sts' : 'sas';
    $rowPrefix = $isSts ? 'row_sts_' : 'row_sas_';
    $inputClass = $isSts ? 'input-nilai-sts' : 'input-nilai-sas';
    $accentBanner = $isSts ? 'bg-amber-50 border-amber-200 text-amber-950' : 'bg-blue-50 border-blue-200 text-blue-950';
    $accentRing = $isSts ? 'focus:ring-amber-400' : 'focus:ring-blue-400';
    $accentHeader = $isSts ? 'bg-amber-50/80 text-amber-950' : 'bg-blue-50/80 text-blue-950';
    $isAgamaFlag = (bool) ($isAgama ?? false);

    $sumatifSiswaListJson = $kelasSiswaList->values()->map(function ($ks, $idx) use ($siswaData) {
        $dItem = $siswaData[$ks->id] ?? null;
        $vFmt = $dItem['rataFormatif'] ?? null;
        $vSts = $dItem['nilaiUts'] ?? null;
        $vSas = $dItem['nilaiUas'] ?? null;

        return [
            'id' => (int) $ks->id,
            'no' => $idx + 1,
            'nama' => \Illuminate\Support\Str::title(mb_strtolower(trim((string) $ks->siswa->nama))),
            'locked' => (bool) ($dItem['isLocked'] ?? false),
            'fmt' => $vFmt !== null ? \App\Services\HitungNilaiService::formatAngka((float) $vFmt) : '',
            'sts' => $vSts !== null ? \App\Services\HitungNilaiService::formatAngka((float) $vSts) : '',
            'sas' => $vSas !== null ? \App\Services\HitungNilaiService::formatAngka((float) $vSas) : '',
        ];
    })->all();

    $sumatifQuickConfig = [
        'mode' => $mode,
        'labelMode' => $labelMode,
        'tahun' => (int) $tahun,
        'semester' => (string) $semester,
        'defaultBulan' => $defaultBulanSumatif,
        'isAgama' => $isAgamaFlag,
        'isiSeragamUrl' => $isiSeragamSumatifUrl,
        'samakanUrl' => $samakanSumatifUrl,
        'siswaList' => $sumatifSiswaListJson,
    ];
@endphp

<script>
    function sumatifQuickActionsState() {
        const cfg = @js($sumatifQuickConfig);

        return {
            activeMode: cfg.mode,
            labelMode: cfg.labelMode,
            siswaList: cfg.siswaList || [],

            modalSeragam: false,
            seragamNilai: '',
            seragamMode: 'kosong_saja',
            seragamSelectedIds: [],
            seragamSearch: '',
            seragamIsiSts: cfg.mode === 'sts',
            seragamIsiSas: cfg.mode === 'sas',
            seragamIsiBulanan: false,
            seragamIsiPraktik: false,
            seragamIsiHarian: false,
            seragamLoading: false,
            seragamError: '',

            modalSamakan: false,
            samakanSumber: 'otomatis',
            samakanTargetSts: cfg.mode === 'sts',
            samakanTargetSas: cfg.mode === 'sas',
            samakanTargetUlangan: false,
            samakanTargetPraktik: false,
            samakanTargetHarian: false,
            samakanTargetPrakAgama: false,
            samakanMode: 'kosong_saja',
            samakanLoading: false,
            samakanError: '',
            samakanInfo: { sts: 0, sas: 0, fmt: 0, totalUnlocked: 0 },

            syncDomIntoSiswaList() {
                this.siswaList.forEach(s => {
                    const inp = document.getElementById('input_single_' + s.id);
                    if (inp) {
                        const val = inp.value.trim();
                        if (this.activeMode === 'sts') {
                            s.sts = val;
                        } else {
                            s.sas = val;
                        }
                    }
                    const fmtEl = document.getElementById('rata_fmt_ref_' + s.id);
                    if (fmtEl) {
                        const rawFmt = fmtEl.textContent.trim();
                        s.fmt = (rawFmt !== '' && rawFmt !== '–' && rawFmt !== '-') ? rawFmt : '';
                    }
                });
            },

            applyResponseToState(data) {
                if (!data) return;
                if (typeof window.applySumatifSnapshot === 'function') {
                    window.applySumatifSnapshot(data, this.activeMode);
                }
                const stsMap = data.sts_map || {};
                const sasMap = data.sas_map || {};
                const rataMap = data.rata_map || {};
                this.siswaList.forEach(s => {
                    if (stsMap[s.id] !== undefined) s.sts = String(stsMap[s.id] ?? '');
                    if (sasMap[s.id] !== undefined) s.sas = String(sasMap[s.id] ?? '');
                    if (rataMap[s.id] && rataMap[s.id].rata !== undefined) {
                        const r = String(rataMap[s.id].rata ?? '');
                        s.fmt = (r !== '' && r !== '-' && r !== '–') ? r : '';
                    }
                });
            },

            getSiswaNilaiAktif(ksId) {
                const inp = document.getElementById('input_single_' + ksId);
                return inp ? inp.value.trim() : '';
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
                    .filter(s => !s.locked && this.getSiswaNilaiAktif(s.id) === '')
                    .map(s => Number(s.id));
            },

            resetPilihanSeragamSiswa() {
                this.seragamSelectedIds = [];
            },

            centangSemuaKomponenSeragam() {
                this.seragamIsiSts = true;
                this.seragamIsiSas = true;
                this.seragamIsiBulanan = true;
                this.seragamIsiPraktik = true;
                this.seragamIsiHarian = true;
            },

            bukaModalSeragamSumatif() {
                this.syncDomIntoSiswaList();
                this.seragamMode = 'kosong_saja';
                this.seragamSearch = '';
                this.seragamIsiSts = this.activeMode === 'sts';
                this.seragamIsiSas = this.activeMode === 'sas';
                this.seragamIsiBulanan = false;
                this.seragamIsiPraktik = false;
                this.seragamIsiHarian = false;
                this.pilihKosongSeragamSiswa();
                if (this.seragamSelectedIds.length === 0) {
                    this.pilihSemuaSeragamSiswa();
                }
                this.seragamError = '';
                this.modalSeragam = true;
                this.$nextTick(() => {
                    if (this.$refs.inputSeragamSumatif) {
                        this.$refs.inputSeragamSumatif.focus();
                        this.$refs.inputSeragamSumatif.select();
                    }
                });
            },

            async submitSeragamSumatif() {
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
                const isiBulananAny = Boolean(this.seragamIsiBulanan || this.seragamIsiPraktik);
                if (!this.seragamIsiSts && !this.seragamIsiSas && !isiBulananAny && !this.seragamIsiHarian) {
                    this.seragamError = 'Centang minimal satu komponen tujuan (STS, SAS, Bulanan, atau Harian).';
                    return;
                }

                let komponenBulanan = 'teori';
                if (this.seragamIsiBulanan && this.seragamIsiPraktik) {
                    komponenBulanan = 'keduanya';
                } else if (this.seragamIsiPraktik) {
                    komponenBulanan = 'praktik';
                }

                this.seragamLoading = true;
                this.seragamError = '';
                try {
                    if (typeof flushAllNilaiPending === 'function') {
                        await flushAllNilaiPending(false);
                    }
                    const payload = {
                        tahun: cfg.tahun,
                        semester: cfg.semester,
                        bulan: cfg.defaultBulan,
                        komponen: komponenBulanan,
                        nilai: num,
                        mode: this.seragamMode === 'pilih_siswa' ? 'timpa' : this.seragamMode,
                        semua_bulan: true,
                        isi_bulanan: isiBulananAny,
                        isi_harian: Boolean(this.seragamIsiHarian),
                        isi_sts: Boolean(this.seragamIsiSts),
                        isi_sas: Boolean(this.seragamIsiSas),
                    };
                    if (this.seragamMode === 'pilih_siswa') {
                        payload.siswa_ids = this.seragamSelectedIds;
                    }
                    const res = await fetch(cfg.isiSeragamUrl, {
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
                    this.applyResponseToState(data);
                    if (typeof setAutosaveIndicator === 'function') {
                        setAutosaveIndicator('saved', data.message || 'Nilai seragam tersimpan');
                    }
                    this.modalSeragam = false;
                } catch (_) {
                    this.seragamError = 'Koneksi terganggu, silakan coba lagi.';
                } finally {
                    this.seragamLoading = false;
                }
            },

            centangSemuaKomponenSamakan() {
                this.samakanTargetSts = true;
                this.samakanTargetSas = true;
                this.samakanTargetUlangan = true;
                this.samakanTargetPraktik = true;
                this.samakanTargetHarian = true;
                if (cfg.isAgama) {
                    this.samakanTargetPrakAgama = true;
                }
            },

            bukaModalSamakanSumatif() {
                this.syncDomIntoSiswaList();
                const unlocked = this.siswaList.filter(s => !s.locked);
                const stsCnt = unlocked.filter(s => s.sts !== '').length;
                const sasCnt = unlocked.filter(s => s.sas !== '').length;
                const fmtCnt = unlocked.filter(s => s.fmt !== '').length;

                this.samakanInfo = {
                    sts: stsCnt,
                    sas: sasCnt,
                    fmt: fmtCnt,
                    totalUnlocked: unlocked.length,
                };

                this.samakanSumber = 'otomatis';
                if (this.activeMode === 'sts') {
                    this.samakanTargetSts = true;
                    this.samakanTargetSas = stsCnt >= unlocked.length && unlocked.length > 0 && sasCnt < unlocked.length;
                } else {
                    this.samakanTargetSas = true;
                    this.samakanTargetSts = sasCnt >= unlocked.length && unlocked.length > 0 && stsCnt < unlocked.length;
                }
                this.samakanTargetUlangan = false;
                this.samakanTargetPraktik = false;
                this.samakanTargetHarian = false;
                this.samakanTargetPrakAgama = false;
                this.samakanMode = 'kosong_saja';
                this.samakanError = '';
                this.modalSamakan = true;
            },

            async submitSamakanSumatif() {
                if (
                    !this.samakanTargetSts &&
                    !this.samakanTargetSas &&
                    !this.samakanTargetUlangan &&
                    !this.samakanTargetPraktik &&
                    !this.samakanTargetHarian &&
                    !this.samakanTargetPrakAgama
                ) {
                    this.samakanError = 'Centang minimal satu komponen tujuan terlebih dahulu.';
                    return;
                }

                this.samakanLoading = true;
                this.samakanError = '';
                try {
                    if (typeof flushAllNilaiPending === 'function') {
                        await flushAllNilaiPending(false);
                    }
                    const res = await fetch(cfg.samakanUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            tahun: cfg.tahun,
                            semester: cfg.semester,
                            sumber: this.samakanSumber,
                            konteks_tab: this.activeMode,
                            target_sts: Boolean(this.samakanTargetSts),
                            target_sas: Boolean(this.samakanTargetSas),
                            target_ulangan: Boolean(this.samakanTargetUlangan),
                            target_praktik: Boolean(this.samakanTargetPraktik),
                            target_harian: Boolean(this.samakanTargetHarian),
                            target_prak_agama: Boolean(this.samakanTargetPrakAgama),
                            mode: this.samakanMode,
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        this.samakanError = data.message || 'Gagal menyamakan nilai siswa.';
                        return;
                    }
                    this.applyResponseToState(data);
                    if (typeof setAutosaveIndicator === 'function') {
                        setAutosaveIndicator('saved', data.message || 'Nilai berhasil disamakan');
                    }
                    this.modalSamakan = false;
                } catch (_) {
                    this.samakanError = 'Koneksi terganggu, silakan coba lagi.';
                } finally {
                    this.samakanLoading = false;
                }
            },
        };
    }
</script>

<div class="space-y-4" x-data="sumatifQuickActionsState()" @keydown.escape.window="modalSeragam = false; modalSamakan = false">
    <!-- Banner Form Input Khusus STS / SAS -->
    <div class="{{ $accentBanner }} border p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="flex items-start space-x-3">
            <i class="fa-solid {{ $isSts ? 'fa-file-pen text-amber-600' : 'fa-graduation-cap text-blue-600' }} text-lg mt-0.5 shrink-0"></i>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-bold text-sm">{{ $judulForm }} — {{ $mapel->nama }}</p>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-white border border-slate-200 text-slate-700 font-mono">
                        Bobot {{ $bobotAktif }}%
                    </span>
                    @if(! auth()->user()->isKepsek())
                        <span data-autosave-top-badge
                              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fa-solid fa-cloud-arrow-up text-[10px]"></i>
                            <span>Simpan Otomatis Aktif</span>
                        </span>
                    @endif
                </div>
                <p class="mt-1 opacity-90">
                    Fokus hanya mengisi nilai <strong>{{ $labelMode }} (0–100)</strong>. Data akan <strong>tersimpan otomatis</strong> dan mengalir satu arah ke <strong>Lembar Nilai Rapor (Read-Only)</strong>.
                    Tekan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Enter</kbd> / <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">↓</kbd> untuk pindah baris cepat.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            @if(! auth()->user()->isKepsek() && ! ($isAnyLocked ?? false))
                <button type="button"
                        @click="bukaModalSeragamSumatif()"
                        data-sumatif-quick-action="isi-seragam"
                        class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                        title="Isi 1 nilai yang sama untuk siswa pada {{ $labelMode }} (bisa pilih hanya yang kosong atau per siswa)">
                    <i class="fa-solid fa-fill-drip text-emerald-600 text-[11px]"></i>
                    <span>Isi Seragam</span>
                </button>

                <button type="button"
                        @click="bukaModalSamakanSumatif()"
                        data-sumatif-quick-action="samakan-nilai"
                        class="px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                        title="Samakan & lengkapi nilai {{ $labelMode }} per siswa dari nilai Formatif / STS / SAS yang sudah ada">
                    <i class="fa-solid fa-copy text-blue-600 text-[11px]"></i>
                    <span>Samakan Nilai</span>
                </button>
            @endif

            <a href="{{ $routeCetak }}" target="_blank"
               class="px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 font-bold text-xs shadow-2xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-print {{ $isSts ? 'text-amber-600' : 'text-blue-600' }}"></i>
                <span>Cetak {{ $labelMode }}</span>
            </a>
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
               class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>Kembali ke Lembar Nilai Rapor</span>
            </a>
        </div>
    </div>

    <form id="formSingleComponent"
          action="{{ $routeAction }}"
          method="POST"
          data-autosave-url="{{ route('kelas.mapel.nilai.autosave-komponen', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false) }}"
          data-autosave-mode="{{ $mode }}"
          data-tahun="{{ $tahun }}"
          data-semester="{{ $semester }}">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="semester" value="{{ $semester }}">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto max-h-[70vh]">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur border-b border-slate-200 text-xs font-bold text-slate-700 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-3 w-12 text-center border-r border-slate-200">No</th>
                            <th class="py-3.5 px-3 sm:px-4 min-w-[140px] max-w-[170px] sm:min-w-[240px] sm:max-w-none sticky left-0 z-20 bg-slate-100 border-r border-slate-200 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Nama Peserta Didik</th>
                            <th class="py-3.5 px-3 w-36 text-center border-r border-slate-200 bg-slate-50">
                                <div>Rata Formatif</div>
                                <div class="text-[9px] text-slate-400 font-medium lowercase">referensi</div>
                            </th>
                            <th class="py-3.5 px-4 w-44 text-center border-r border-slate-200 {{ $accentHeader }} font-black">
                                <div>Nilai {{ $labelMode }} ({{ $bobotAktif }}%)</div>
                                <div class="text-[9px] opacity-75 font-medium lowercase">input 0 - 100</div>
                            </th>
                            <th class="py-3.5 px-4 w-40 text-center">
                                <div>Ketuntasan</div>
                                <div class="text-[9px] text-slate-400 font-medium lowercase">kkm {{ $kkm }}</div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($kelasSiswaList as $idx => $ks)
                            @php
                                $d = $siswaData[$ks->id] ?? null;
                                $valFmt = $d['rataFormatif'] ?? null;
                                $valScore = $isSts ? ($d['nilaiUts'] ?? null) : ($d['nilaiUas'] ?? null);
                                $isFocused = $focusKsId !== null && $focusKsId === $ks->id;
                                $isLocked = $d['isLocked'] ?? false;
                            @endphp
                            <tr id="{{ $rowPrefix . $ks->id }}"
                                class="transition {{ $isFocused ? 'bg-amber-50/90 ring-2 ring-inset ring-amber-400' : 'hover:bg-slate-50/80' }}">
                                <td class="py-3 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3 px-3 sm:px-4 border-r border-slate-200 sticky left-0 z-10 bg-white max-w-[170px] sm:max-w-none shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm truncate sm:whitespace-normal" title="{{ $ks->siswa->nama }}">{{ $ks->siswa->nama }}</div>
                                    <div class="text-[10px] sm:text-[11px] text-slate-400 font-mono mt-0.5 truncate">
                                        NIS: {{ $ks->siswa->nis ?? '-' }} &bull; NISN: {{ $ks->siswa->nisn ?? '-' }}
                                    </div>
                                </td>
                                <td id="rata_fmt_ref_{{ $ks->id }}" class="py-3 px-3 text-center border-r border-slate-200 bg-slate-50/60 font-mono font-bold text-slate-700">
                                    {{ $valFmt !== null ? \App\Services\HitungNilaiService::formatAngka($valFmt) : '–' }}
                                </td>
                                <td class="py-3 px-4 text-center border-r border-slate-200">
                                    <input type="number"
                                           step="0.1"
                                           min="0"
                                           max="100"
                                           name="{{ $fieldName }}[{{ $ks->id }}]"
                                           id="input_single_{{ $ks->id }}"
                                           data-ks-id="{{ $ks->id }}"
                                           data-row="{{ $idx }}"
                                           data-kkm="{{ $kkm }}"
                                           data-status-target="status_single_{{ $ks->id }}"
                                           value="{{ old($fieldName . '.' . $ks->id, $valScore !== null ? \App\Services\HitungNilaiService::formatAngka($valScore) : '') }}"
                                           placeholder="–"
                                           {{ $isFocused ? 'autofocus' : '' }}
                                           {{ $isLocked ? 'disabled' : '' }}
                                           oninput="updateSingleComponentStatus(this)"
                                           class="{{ $inputClass }} w-28 text-center font-mono font-bold text-sm px-3 py-2 border rounded-xl focus:ring-2 {{ $accentRing }} focus:outline-none transition {{ $valScore !== null && $valScore < $kkm ? 'bg-rose-50 text-rose-700 border-rose-400' : 'border-slate-300 bg-white' }}">
                                </td>
                                <td class="py-3 px-4 text-center" id="status_single_{{ $ks->id }}">
                                    @if($valScore === null)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                            Belum Diisi
                                        </span>
                                    @elseif($valScore >= $kkm)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-check text-[10px]"></i> Tuntas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i> Belum Tuntas
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400">
                                    Belum ada data siswa terdaftar pada kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500 font-medium">
                    <div class="flex items-center gap-1.5">
                        <i class="fa-solid fa-cloud-arrow-up text-emerald-600"></i>
                        <span>Simpan otomatis aktif &mdash; nilai {{ $labelMode }} langsung tersimpan tanpa perlu tekan Simpan &amp; otomatis digabungkan di <strong>Lembar Nilai Rapor</strong>.</span>
                    </div>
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
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                       data-flush-before-nav
                       class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-eye text-emerald-400"></i>
                        <span>Lihat Lembar Nilai Rapor</span>
                    </a>
                </div>
            </div>
        </div>
    </form>

    {{-- Modal 1: Isi Nilai Seragam pada Form STS / SAS --}}
    <div x-show="modalSeragam"
         x-cloak
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
         style="display: none;">
        <div @click.outside="modalSeragam = false" class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden text-xs">
            <div class="p-4 sm:p-5 border-b border-emerald-100 bg-emerald-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-base">
                        <i class="fa-solid fa-fill-drip"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-emerald-950">Isi Nilai Seragam ({{ $labelMode }})</h3>
                        <p class="text-[11px] text-emerald-700 mt-0.5">{{ $mapel->nama }} &bull; {{ $kelas->nama }}</p>
                    </div>
                </div>
                <button type="button" @click="modalSeragam = false"
                        class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-500 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto">
                <div x-show="seragamError" x-cloak class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-[11px]" x-text="seragamError"></div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Nilai yang Diterapkan (0–100):</label>
                    <input type="number"
                           step="0.1"
                           min="0"
                           max="100"
                           x-ref="inputSeragamSumatif"
                           x-model="seragamNilai"
                           @keydown.enter.prevent="submitSeragamSumatif()"
                           placeholder="Contoh: 85"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm font-mono font-black text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-700">Terapkan ke Komponen:</span>
                        <button type="button" @click="centangSemuaKomponenSeragam()"
                                class="px-2.5 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold text-[10px] transition cursor-pointer flex items-center gap-1">
                            <i class="fa-solid fa-bolt text-[9px]"></i>
                            <span>Samakan Semua (STS + SAS + Formatif)</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                        <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border cursor-pointer font-semibold transition"
                               :class="seragamIsiSts ? 'border-amber-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-700'">
                            <input type="checkbox" x-model="seragamIsiSts" class="rounded text-amber-600 focus:ring-amber-500 border-slate-300">
                            <span>Nilai STS</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border cursor-pointer font-semibold transition"
                               :class="seragamIsiSas ? 'border-indigo-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-700'">
                            <input type="checkbox" x-model="seragamIsiSas" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                            <span>Nilai SAS</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border cursor-pointer font-semibold transition"
                               :class="seragamIsiBulanan ? 'border-blue-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-700'">
                            <input type="checkbox" x-model="seragamIsiBulanan" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                            <span>Ulangan Bulanan ({{ $rentangBulanLabel }})</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border cursor-pointer font-semibold transition"
                               :class="seragamIsiPraktik ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-700'">
                            <input type="checkbox" x-model="seragamIsiPraktik" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span>Praktikum Bulanan ({{ $rentangBulanLabel }})</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white border cursor-pointer font-semibold transition sm:col-span-2"
                               :class="seragamIsiHarian ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-700'">
                            <input type="checkbox" x-model="seragamIsiHarian" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span>Tugas Harian ({{ $rentangBulanLabel }} &middot; otomatis buat kolom jika belum ada)</span>
                        </label>
                    </div>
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
                            <span class="text-[11px] text-slate-500">Menyamakan seluruh siswa pada komponen terpilih ke nilai di atas.</span>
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
                                    <template x-if="!siswa.locked && (activeMode === 'sts' ? siswa.sts : siswa.sas) !== ''">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold"
                                              x-text="activeMode === 'sts' ? siswa.sts : siswa.sas"></span>
                                    </template>
                                    <template x-if="!siswa.locked && (activeMode === 'sts' ? siswa.sts : siswa.sas) === ''">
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
                <button type="button" @click="modalSeragam = false"
                        class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        @click="submitSeragamSumatif()"
                        :disabled="seragamLoading"
                        class="px-4 py-2 rounded-xl font-black text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid" :class="seragamLoading ? 'fa-spinner fa-spin' : 'fa-check'"></i>
                    <span x-text="seragamLoading ? 'Menerapkan...' : (seragamMode === 'pilih_siswa' ? 'Terapkan ke ' + seragamSelectedIds.length + ' Siswa' : 'Terapkan ke Kelas')"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal 2: Samakan & Lengkapi Nilai Siswa pada Form STS / SAS --}}
    <div x-show="modalSamakan"
         x-cloak
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4"
         style="display: none;">
        <div @click.outside="modalSamakan = false" class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden text-xs">
            <div class="p-4 sm:p-5 border-b border-blue-100 bg-blue-50/70 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-base">
                        <i class="fa-solid fa-copy"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-blue-950">Samakan &amp; Lengkapi Nilai Siswa</h3>
                        <p class="text-[11px] text-blue-700 mt-0.5">{{ $mapel->nama }} &bull; {{ $kelas->nama }}</p>
                    </div>
                </div>
                <button type="button" @click="modalSamakan = false"
                        class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-slate-500 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 sm:p-5 space-y-4 overflow-y-auto">
                <div class="p-3 bg-blue-50/60 border border-blue-200/80 rounded-xl text-[11px] text-blue-950 leading-relaxed space-y-2">
                    <p>
                        Setiap siswa memakai <strong>nilainya sendiri yang sudah diinput</strong> (bukan menyamakan antar siswa) untuk mengisi komponen yang masih kosong atau menyeragamkan nilai.
                    </p>
                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        <span class="px-2 py-0.5 rounded-lg bg-white border border-blue-200 font-bold text-[10px] text-slate-700">
                            STS terisi: <strong class="font-mono text-amber-700" x-text="samakanInfo.sts + '/' + samakanInfo.totalUnlocked"></strong>
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-white border border-blue-200 font-bold text-[10px] text-slate-700">
                            SAS terisi: <strong class="font-mono text-indigo-700" x-text="samakanInfo.sas + '/' + samakanInfo.totalUnlocked"></strong>
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-white border border-blue-200 font-bold text-[10px] text-slate-700">
                            Formatif terisi: <strong class="font-mono text-emerald-700" x-text="samakanInfo.fmt + '/' + samakanInfo.totalUnlocked"></strong>
                        </span>
                    </div>
                </div>

                <div x-show="samakanError" x-cloak class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-[11px]" x-text="samakanError"></div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Sumber Nilai Acuan Tiap Siswa:</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border cursor-pointer transition select-none"
                               :class="samakanSumber === 'otomatis' ? 'border-blue-400 bg-blue-50/70 text-blue-950 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                            <input type="radio" x-model="samakanSumber" value="otomatis" class="text-blue-600 focus:ring-blue-500">
                            <span>Otomatis (Nilai yg Ada)</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border cursor-pointer transition select-none"
                               :class="samakanSumber === 'formatif' ? 'border-blue-400 bg-blue-50/70 text-blue-950 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                            <input type="radio" x-model="samakanSumber" value="formatif" class="text-blue-600 focus:ring-blue-500">
                            <span>Rata Formatif (<span x-text="samakanInfo.fmt"></span>)</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border cursor-pointer transition select-none"
                               :class="samakanSumber === 'sts' ? 'border-blue-400 bg-blue-50/70 text-blue-950 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                            <input type="radio" x-model="samakanSumber" value="sts" class="text-blue-600 focus:ring-blue-500">
                            <span>Nilai STS (<span x-text="samakanInfo.sts"></span>)</span>
                        </label>
                        <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl border cursor-pointer transition select-none"
                               :class="samakanSumber === 'sas' ? 'border-blue-400 bg-blue-50/70 text-blue-950 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'">
                            <input type="radio" x-model="samakanSumber" value="sas" class="text-blue-600 focus:ring-blue-500">
                            <span>Nilai SAS (<span x-text="samakanInfo.sas"></span>)</span>
                        </label>
                    </div>
                </div>

                <div class="p-3 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="font-bold text-slate-700">Komponen yang Dilengkapi / Disamakan:</label>
                        <button type="button" @click="centangSemuaKomponenSamakan()"
                                class="px-2.5 py-1 rounded-lg bg-blue-100 hover:bg-blue-200 text-blue-800 font-bold text-[10px] transition cursor-pointer flex items-center gap-1">
                            <i class="fa-solid fa-bolt text-[9px]"></i>
                            <span>Centang Semua (+ Bulanan &amp; Harian)</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                               :class="samakanTargetSts ? 'border-amber-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" x-model="samakanTargetSts" class="rounded text-amber-600 focus:ring-amber-500 border-slate-300">
                                <span>Nilai STS</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-mono text-[10px]" x-text="samakanInfo.sts"></span>
                        </label>

                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                               :class="samakanTargetSas ? 'border-indigo-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" x-model="samakanTargetSas" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                <span>Nilai SAS</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono text-[10px]" x-text="samakanInfo.sas"></span>
                        </label>

                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                               :class="samakanTargetUlangan ? 'border-blue-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" x-model="samakanTargetUlangan" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                <span>Ulangan Bulanan</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">6 bln</span>
                        </label>

                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                               :class="samakanTargetPraktik ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" x-model="samakanTargetPraktik" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                <span>Praktikum Bulanan</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">6 bln</span>
                        </label>

                        <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                               :class="samakanTargetHarian ? 'border-indigo-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                            <span class="inline-flex items-center gap-2">
                                <input type="checkbox" x-model="samakanTargetHarian" class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                                <span>Tugas Harian</span>
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">6 bln</span>
                        </label>

                        @if($isAgamaFlag)
                            <label class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl bg-white border cursor-pointer transition"
                                   :class="samakanTargetPrakAgama ? 'border-emerald-400 text-slate-900 font-bold' : 'border-slate-200 text-slate-600 font-semibold'">
                                <span class="inline-flex items-center gap-2">
                                    <input type="checkbox" x-model="samakanTargetPrakAgama" class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                    <span>Prak 1 &amp; Prak 2</span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">Agama</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block font-bold text-slate-700">Cara Menyamakan Nilai:</label>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                           :class="samakanMode === 'kosong_saja' ? 'border-blue-400 bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" x-model="samakanMode" value="kosong_saja" class="mt-0.5 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="font-bold text-slate-800 block">Lengkapi data yang masih kosong saja (Aman)</span>
                            <span class="text-[11px] text-slate-500">Hanya mengisi kotak yang masih kosong. Nilai yang sudah diinput guru <strong>tidak akan tertimpa</strong>.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                           :class="samakanMode === 'timpa' ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 hover:bg-slate-50'">
                        <input type="radio" x-model="samakanMode" value="timpa" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                        <span>
                            <span class="font-bold text-slate-800 block">Samakan semua nilai siswa (Timpa nilai berbeda)</span>
                            <span class="text-[11px] text-slate-500">Menyeragamkan seluruh komponen terpilih sesuai nilai acuan masing-masing siswa.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex items-center justify-end gap-2 shrink-0">
                <button type="button" @click="modalSamakan = false"
                        class="px-3.5 py-2 rounded-xl font-bold text-slate-600 hover:bg-slate-200/70 transition cursor-pointer">
                    Batal
                </button>
                <button type="button"
                        @click="submitSamakanSumatif()"
                        :disabled="samakanLoading"
                        class="px-4 py-2 rounded-xl font-black text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-60 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid" :class="samakanLoading ? 'fa-spinner fa-spin' : 'fa-copy'"></i>
                    <span x-text="samakanLoading ? 'Menyamakan...' : 'Samakan Sekarang'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

