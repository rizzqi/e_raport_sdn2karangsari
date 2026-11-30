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
<div class="space-y-5" x-data="formatifHarianModalState()" @keydown.escape.window="modalTambah = false; modalEdit = false; modalKosongkan = false">

    <!-- 1. Header & Navigasi Terpadu -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start space-x-3">
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
               class="p-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition shrink-0"
               title="Kembali ke Lembar Nilai Rapor">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Rincian Penilaian Harian
                    </span>
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                        {{ $kelas->nama }}
                    </span>
                    <span class="text-xs font-semibold text-slate-500">
                        TP {{ $kelas->tahunAjaran->nama_lengkap ?? '-' }} &bull; Semester {{ ucfirst($semester) }}
                    </span>
                </div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight mt-1 flex items-center gap-2">
                    <span>{{ $mapel->nama }}</span>
                    <span class="text-sm font-bold text-slate-500">({{ $namaBulan }} {{ $tahun }})</span>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Input beberapa penilaian harian / tugas / TP. Nilai otomatis dirata-rata menjadi <strong>Nilai Formatif Bulan {{ $namaBulan }}</strong> dan masuk ke rekap semester.
                </p>
            </div>
        </div>

        <!-- Filter Pemilih Bulan & Menu Input Nilai -->
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto text-xs">
            <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-1.5 rounded-2xl border border-slate-200">
                <form action="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <span class="text-slate-500 font-bold ml-1 flex items-center gap-1">
                        <i class="fa-regular fa-calendar text-slate-400"></i> Bulan:
                    </span>
                    <select name="bulan" onchange="this.form.submit()" class="bg-white border border-slate-300 font-bold text-slate-800 rounded-xl px-2.5 py-1.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        @foreach($daftarBulanSemester as $bNum => $bNama)
                            <option value="{{ $bNum }}" {{ $bulan == $bNum ? 'selected' : '' }}>
                                {{ $bNama }} (Bulan {{ $bNum }})
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            @include('kelas.mapel.partials.input_nilai_dropdown', ['activeMode' => 'harian'])
        </div>
    </div>

    <!-- Pilihan Cepat Mata Pelajaran -->
    @if($allMapel->isNotEmpty())
        <div class="bg-white p-3 rounded-2xl border border-slate-200/80 shadow-2xs flex items-center gap-1.5 overflow-x-auto text-xs">
            <span class="text-slate-400 font-bold uppercase text-[10px] mr-1 shrink-0 flex items-center">
                <i class="fa-solid fa-book-open mr-1"></i> Ganti Mapel:
            </span>
            @foreach($allMapel as $m)
                <a href="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $m->id, 'tahun' => $tahun, 'bulan' => $bulan]) }}"
                   class="px-3 py-1.5 rounded-xl font-bold transition shrink-0 flex items-center gap-1.5 {{ $m->id === $mapel->id ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>{{ $m->nama }}</span>
                    <span class="text-[9px] px-1.5 py-0.2 rounded {{ $m->id === $mapel->id ? 'bg-emerald-800 text-white' : 'bg-slate-200 text-slate-600' }}">
                        {{ $kelas->getKkmForMapel($m) }}
                    </span>
                </a>
            @endforeach
        </div>
    @endif

    <!-- Toolbar Aksi & Ringkasan -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Tombol Tambah Penilaian Harian -->
            <button type="button" @click="bukaModalTambah()"
                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-plus-circle text-amber-300"></i>
                <span>Tambah Kolom Penilaian</span>
            </button>

            <!-- Tombol Cetak Dokumen Nilai Harian -->
            <a href="{{ route('kelas.mapel.formatif-harian.cetak', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun, 'bulan' => $bulan]) }}"
               target="_blank"
               class="px-4 py-2.5 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center gap-2"
               title="Cetak lembar rincian penilaian harian bulan {{ $namaBulan }} (Format F4/A4)">
                <i class="fa-solid fa-print text-amber-400"></i>
                <span>Cetak Lembar Harian (F4)</span>
            </a>

            <!-- Tombol Kembali ke Lembar Formatif -->
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
               class="px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 font-bold rounded-xl text-xs border border-slate-300 shadow-2xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-table-cells text-slate-500"></i>
                <span>Tabel Bulanan</span>
            </a>

            @if($penilaianList->isNotEmpty())
                <!-- Tombol Kosongkan Nilai Harian -->
                <button type="button" @click="modalKosongkan = true"
                        class="px-3.5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl text-xs border border-rose-200 shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                        title="Kosongkan nilai harian per kolom atau seluruh bulan {{ $namaBulan }} jika terjadi salah input">
                    <i class="fa-solid fa-trash-can text-rose-600"></i>
                    <span>Kosongkan Nilai</span>
                </button>
            @endif
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-semibold border border-slate-200">
                Total Siswa: <strong>{{ $kelasSiswaList->count() }}</strong>
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-800 font-semibold border border-blue-200">
                Kolom Harian: <strong>{{ $penilaianList->count() }} Penilaian</strong>
            </span>
        </div>
    </div>

    <!-- Alert Edukasi & Alur Penilaian -->
    <div class="bg-blue-50/70 border border-blue-200/80 p-3.5 rounded-2xl flex items-start space-x-3 text-xs text-blue-900">
        <i class="fa-solid fa-circle-info text-blue-600 text-base mt-0.5 shrink-0"></i>
        <div class="flex-1">
            <span class="font-bold">Alur Otomatisasi Nilai Formatif:</span>
            Setiap nilai yang Anda masukkan pada kolom harian di bawah akan langsung dihitung rata-ratanya pada kolom <strong>Rata-rata {{ substr($namaBulan, 0, 3) }}</strong>. Saat Anda mengklik <strong>Simpan Nilai Harian</strong>, nilai rata-rata tersebut otomatis mengisi nilai formatif bulan <strong>{{ $namaBulan }}</strong> di lembar bulanan utama serta mengalir langsung ke rekap nilai semester tanpa perlu input ulang.
        </div>
    </div>

    <!-- Formulir Matriks Nilai Harian -->
    <form id="formFormatifHarian"
          action="{{ route('kelas.mapel.formatif-harian.simpan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
          method="POST"
          data-autosave-url="{{ route('kelas.mapel.formatif-harian.autosave', ['kelas' => $kelas->id, 'mapel' => $mapel->id]) }}"
          data-tahun="{{ $tahun }}"
          data-bulan="{{ $bulan }}">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <input type="hidden" name="bulan" value="{{ $bulan }}">

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('formFormatifHarian');
                const autosaveUrl = form?.dataset.autosaveUrl;
                if (!form || !autosaveUrl) return;

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const timers = new WeakMap();
                const lastSaved = new WeakMap();
                let pendingCount = 0;
                let activeDebounceCount = 0;
                let isSubmittingManual = false;

                form.addEventListener('submit', () => {
                    isSubmittingManual = true;
                });

                window.addEventListener('beforeunload', (e) => {
                    if ((pendingCount > 0 || activeDebounceCount > 0) && !isSubmittingManual) {
                        e.preventDefault();
                        e.returnValue = 'Ada nilai harian yang sedang disimpan!';
                    }
                });

                function escapeHarianHtml(str) {
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                function setHarianStatus(state, text) {
                    const el = document.getElementById('harianAutosaveStatus');
                    if (!el) return;
                    el.classList.remove('hidden');

                    if (state === 'saving') {
                        el.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
                        el.innerHTML = `<i class="fa-solid fa-spinner fa-spin text-[10px]"></i><span>${escapeHarianHtml(text || 'Menyimpan...')}</span>`;
                    } else if (state === 'saved') {
                        el.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                        el.innerHTML = `<i class="fa-solid fa-circle-check text-[10px]"></i><span>${escapeHarianHtml(text || 'Tersimpan otomatis')}</span>`;
                    } else {
                        el.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
                        el.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-[10px]"></i><span>${escapeHarianHtml(text || 'Gagal menyimpan')}</span>`;
                    }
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

                async function flushHarianCell(inputEl) {
                    cancelTimer(inputEl);
                    if (inputEl.disabled) return;

                    const parsed = parseHarianNilai(inputEl);
                    if (!parsed.valid) {
                        inputEl.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                        setHarianStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                        return;
                    }
                    inputEl.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');

                    if (lastSaved.has(inputEl) && lastSaved.get(inputEl) === parsed.normalized) {
                        return;
                    }

                    const ksId = Number(inputEl.dataset.siswaId);
                    const penilaianId = Number(inputEl.dataset.penilaianId);
                    if (!ksId || !penilaianId) return;

                    pendingCount++;
                    setHarianStatus('saving', 'Menyimpan otomatis...');

                    try {
                        const res = await fetch(autosaveUrl, {
                            method: 'POST',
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
                                nilai: parsed.num === null ? null : parsed.normalized,
                            }),
                        });

                        let data = {};
                        try {
                            data = await res.json();
                        } catch (_) {
                            data = {};
                        }

                        if (!res.ok || !data.success) {
                            const errMsg = data.errors?.nilai?.[0] || data.message || 'Gagal menyimpan otomatis';
                            inputEl.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                            setHarianStatus('error', errMsg);
                            return;
                        }

                        lastSaved.set(inputEl, parsed.normalized);
                        inputEl.classList.add('ring-2', 'ring-emerald-400');
                        setTimeout(() => inputEl.classList.remove('ring-2', 'ring-emerald-400'), 900);

                        if (inputEl.dataset.jenis !== 'praktik' && data.avg_teori !== undefined) {
                            const savedCell = document.getElementById('saved-bulanan-' + ksId);
                            if (savedCell) {
                                if (data.avg_teori !== null && data.avg_teori !== '-') {
                                    savedCell.innerHTML = `<span class="px-2 py-0.5 rounded-md font-bold bg-emerald-50 border border-emerald-200 text-emerald-800">${escapeHarianHtml(data.avg_teori)}</span>`;
                                } else {
                                    savedCell.innerHTML = '<span class="text-slate-400">-</span>';
                                }
                            }
                        }

                        setHarianStatus('saved', 'Tersimpan otomatis ' + (data.saved_at || ''));
                    } catch (_) {
                        setHarianStatus('error', 'Koneksi terganggu, gagal menyimpan');
                    } finally {
                        pendingCount = Math.max(0, pendingCount - 1);
                    }
                }

                form.querySelectorAll('.input-harian-cell').forEach(el => {
                    const initParsed = parseHarianNilai(el);
                    lastSaved.set(el, initParsed.valid ? initParsed.normalized : el.value.trim());

                    el.addEventListener('input', () => {
                        const check = parseHarianNilai(el);
                        if (!check.valid) {
                            cancelTimer(el);
                            el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                            setHarianStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                            return;
                        }
                        el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
                        cancelTimer(el);
                        activeDebounceCount++;
                        const tid = setTimeout(() => {
                            timers.delete(el);
                            activeDebounceCount = Math.max(0, activeDebounceCount - 1);
                            flushHarianCell(el);
                        }, 650);
                        timers.set(el, tid);
                    });

                    el.addEventListener('blur', () => flushHarianCell(el));
                });
            });
        </script>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            @if($penilaianList->isEmpty())
                <div class="p-10 text-center text-slate-500">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-3 shadow-2xs">
                        <i class="fa-solid fa-file-circle-plus"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wide">
                        Belum Ada Kolom Penilaian Harian
                    </h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mt-1 mb-4 leading-relaxed">
                        Di bulan <strong>{{ $namaBulan }} {{ $tahun }}</strong> belum ada kolom penilaian harian untuk mata pelajaran <strong>{{ $mapel->nama }}</strong>. Klik tombol di bawah untuk menambahkan penilaian pertama (misal: Harian 1, Tugas 1, atau TP 1).
                    </p>
                    <button type="button" @click="bukaModalTambah()"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-plus-circle"></i>
                        <span>Tambah Penilaian Harian Pertama</span>
                    </button>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-700 font-bold uppercase tracking-wider border-b border-slate-200">
                                <th rowspan="2" class="py-3 px-3 w-10 text-center border-r border-slate-200 align-middle">No</th>
                                <th rowspan="2" class="py-3 px-4 min-w-[200px] border-r border-slate-200 sticky left-0 bg-slate-50 z-10 shadow-[1px_0_0_0_#e2e8f0] align-middle">
                                    Nama Peserta Didik
                                </th>

                                <th colspan="{{ $penilaianList->count() }}" class="py-2 px-3 border-r border-slate-200 bg-blue-50/70">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[11px] font-extrabold text-slate-700 normal-case tracking-normal flex items-center gap-1.5">
                                            <i class="fa-solid fa-table-columns text-blue-600"></i>
                                            <span>Rincian Penilaian Harian ({{ $penilaianList->count() }} kolom)</span>
                                        </span>
                                        <button type="button" @click="bukaModalTambah()"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold normal-case tracking-normal shadow-2xs transition cursor-pointer">
                                            <i class="fa-solid fa-plus"></i>
                                            <span>Tambah Kolom</span>
                                        </button>
                                    </div>
                                </th>

                                <th rowspan="2" class="py-3 px-3 text-center border-r border-emerald-200 bg-emerald-50 text-emerald-950 font-black w-28 align-middle">
                                    Rata-rata {{ substr($namaBulan, 0, 3) }}
                                    <span class="block text-[9px] font-normal text-emerald-800 font-sans">Otomatis Terhitung</span>
                                </th>

                                <th rowspan="2" class="py-3 px-3 text-center bg-slate-100 text-slate-700 font-bold w-28 align-middle" title="Nilai yang saat ini tersimpan di lembar bulanan utama">
                                    Nilai Tersimpan
                                    <span class="block text-[9px] font-normal text-slate-500 font-sans">Di Lembar Bulanan</span>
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
                                            </div>
                                        </div>

                                        <div class="text-[10px] text-slate-500 font-normal normal-case tracking-normal space-y-1">
                                            @if($p->tanggal)
                                                <div class="flex items-center justify-center gap-1 font-mono text-[9px] text-slate-600">
                                                    <i class="fa-regular fa-calendar-days text-[9px]"></i> {{ $p->tanggal_format }}
                                                </div>
                                            @endif

                                            @if($p->lingkup_materi)
                                                <button type="button"
                                                        data-penilaian="{{ json_encode($pPayload) }}"
                                                        @click="bukaModalEdit(JSON.parse($el.dataset.penilaian), 'materi')"
                                                        class="w-full truncate text-[9px] text-slate-700 hover:text-blue-700 bg-white/90 hover:bg-blue-50 px-1.5 py-0.5 rounded border border-slate-200 hover:border-blue-300 transition cursor-pointer"
                                                        title="Klik untuk ubah materi/TP: {{ $p->lingkup_materi }}">
                                                    {{ $p->lingkup_materi }}
                                                </button>
                                            @else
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
                                                <span class="inline-block px-1.5 py-0.2 rounded text-[8px] font-black uppercase bg-cyan-100 text-cyan-800">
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
                                    $currAvg = $rek['avg_teori'] ?? null;
                                    $savedBulanan = $rek['bulanan_tersimpan'] ?? null;
                                @endphp
                                <tr class="hover:bg-slate-50/80 transition" id="row-siswa-{{ $ks->id }}">
                                    <td class="py-2.5 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="py-2.5 px-4 border-r border-slate-200 whitespace-nowrap sticky left-0 bg-white z-10 shadow-[1px_0_0_0_#e2e8f0]">
                                        <div class="font-bold text-slate-900">{{ $ks->siswa->nama }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">NIS: {{ $ks->siswa->nis }}</div>
                                    </td>

                                    @foreach($penilaianList as $p)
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
                                                   oninput="hitungLiveRataRata({{ $ks->id }})"
                                                   class="input-harian-cell w-16 text-center font-mono font-bold text-xs py-1.5 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none transition">
                                        </td>
                                    @endforeach

                                    <!-- Kolom Rata-rata Otomatis Terhitung -->
                                    <td class="py-2.5 px-3 text-center border-r border-emerald-200 bg-emerald-50/50">
                                        <span class="font-black text-sm text-emerald-950 font-mono" id="live-avg-{{ $ks->id }}">
                                            {{ $currAvg !== null ? \App\Services\HitungNilaiService::formatAngka($currAvg) : '-' }}
                                        </span>
                                    </td>

                                    <!-- Nilai yang saat ini tersimpan di tabel bulanan -->
                                    <td id="saved-bulanan-{{ $ks->id }}" class="py-2.5 px-3 text-center bg-slate-50 font-mono text-xs text-slate-600">
                                        @if($savedBulanan !== null)
                                            <span class="px-2 py-0.5 rounded-md font-bold bg-white border border-slate-200 text-slate-800">
                                                {{ \App\Services\HitungNilaiService::formatAngka($savedBulanan) }}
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

                <!-- Footer Bar Simpan -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500 font-medium">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-cloud-arrow-up text-emerald-600"></i>
                            <span>Perubahan nilai akan otomatis mengupdate nilai formatif bulanan & nilai rapor semester.</span>
                        </div>
                        <span id="harianAutosaveStatus" class="hidden"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
                           class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-300 hover:bg-slate-100 transition shadow-2xs">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl text-xs font-black text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Nilai Harian</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </form>

    <!-- ============================================================== -->
    <!-- MODAL 1: TAMBAH PENILAIAN HARIAN BARU                          -->
    <!-- ============================================================== -->
    <div x-show="modalTambah" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="modalTambah = false"
             class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 text-xs">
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
             class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 text-xs">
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
             class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200 text-xs">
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
