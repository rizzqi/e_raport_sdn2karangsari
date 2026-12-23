@extends('layouts.app')

@section('title', 'Input Nilai - ' . $kelasSiswa->siswa->nama)

@section('content')
<div class="space-y-6">

    <!-- Header & Navigasi Siswa -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('kelas.index') }}" class="hover:underline">Kelas</a>
                <span>&bull;</span>
                <a href="{{ route('kelas.show', $kelas->id) }}" class="hover:underline">{{ $kelas->nama }}</a>
                <span>&bull;</span>
                <span class="text-slate-800 font-bold">Input Nilai Siswa</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-11 h-11 rounded-2xl bg-emerald-600 text-white font-extrabold text-lg flex items-center justify-center shadow-md">
                    {{ substr($kelasSiswa->siswa->nama, 0, 1) }}
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 leading-tight">{{ $kelasSiswa->siswa->nama }}</h1>
                    <p class="text-xs text-slate-500 font-mono">
                        NIS: <strong class="text-slate-700">{{ $kelasSiswa->siswa->nis }}</strong> &bull; NISN: {{ $kelasSiswa->siswa->nisn ?? '-' }} &bull; {{ $kelas->nama }} ({{ $kelas->fase }})
                    </p>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Cepat & Navigasi -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Pilihan Periode STS / SAS -->
            <div class="bg-slate-100 p-1 rounded-xl flex items-center space-x-1 text-xs font-bold">
                <a href="{{ route('nilai.input.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $kelasSiswa->id, 'periode' => 'sts']) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sts' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                   STS (Tengah)
                </a>
                <a href="{{ route('nilai.input.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $kelasSiswa->id, 'periode' => 'sas']) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sas' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                   SAS (Akhir)
                </a>
            </div>

            @if($prevId)
                <a href="{{ route('nilai.input.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $prevId, 'periode' => $periode]) }}"
                   class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition" title="Siswa Sebelumnya">
                   <i class="fa-solid fa-chevron-left"></i>
                </a>
            @endif

            @if($nextId)
                <a href="{{ route('nilai.input.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $nextId, 'periode' => $periode]) }}"
                   class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition" title="Siswa Berikutnya">
                   <i class="fa-solid fa-chevron-right"></i>
                </a>
            @endif

            <a href="{{ route('kelas.sia-pembiasaan.index', ['kelas' => $kelas->id]) }}"
               class="px-3 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition flex items-center shadow-sm"
               title="Buka Form SIA & Pembiasaan Seluruh Siswa Sekelas">
                <i class="fa-solid fa-clipboard-user mr-1.5"></i> SIA Sekelas
            </a>

            <a href="{{ route('raport.preview', ['kelasSiswa' => $kelasSiswa->id, 'periode' => $periode]) }}" target="_blank"
               class="px-3 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white transition flex items-center shadow-sm">
                <i class="fa-solid fa-eye mr-1.5 text-emerald-400"></i> Pratinjau Raport
            </a>
        </div>
    </div>

    <!-- Form Input Nilai Utama -->
    <form id="formInputSiswa"
          action="{{ route('nilai.simpan.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $kelasSiswa->id]) }}"
          method="POST"
          data-autosave-url="{{ route('nilai.autosave.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $kelasSiswa->id], false) }}"
          data-periode="{{ $periode }}">
        @csrf
        <input type="hidden" name="periode" value="{{ $periode }}">
        <input type="hidden" name="next_siswa_id" id="nextSiswaIdField" value="">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- TABEL NILAI MATA PELAJARAN (2 Kolom) -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                                <i class="fa-solid fa-pen-ruler text-emerald-600 mr-2"></i> Nilai Capaian Belajar (Berdasarkan KKM)
                            </h2>
                            <span id="siswaAutosaveTopBadge"
                                  class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-cloud-arrow-up text-[10px]"></i>
                                <span>Simpan Otomatis Aktif</span>
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">Rentang nilai 0 - 100. Setiap perubahan langsung tersimpan otomatis &mdash; tekan Enter untuk lanjut ke mapel berikutnya.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase bg-blue-100 text-blue-800">
                        Periode {{ strtoupper($periode) }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase text-slate-600">
                            <tr>
                                <th class="py-3 px-3 w-10 text-center">No</th>
                                <th class="py-3 px-4">Mata Pelajaran</th>
                                <th class="py-3 px-3 w-24 text-center">KKM</th>
                                <th class="py-3 px-3 w-40 text-center">Nilai Siswa (0-100)</th>
                                <th class="py-3 px-3 w-32 text-center bg-slate-100/60">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($mapels as $idx => $m)
                                @php
                                    $n = $nilaiList->get($m->id);
                                    $sVal = $n && $n->sumatif !== null ? (float)$n->sumatif : ($n && $n->formatif !== null ? (float)$n->formatif : '');
                                    $kkm = $kelas->getKkmForMapel($m);
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3 px-3 text-center text-slate-400 font-bold text-xs">{{ $idx + 1 }}</td>
                                    <td class="py-3 px-4 font-semibold text-slate-800 text-xs sm:text-sm">
                                        {{ $m->nama }}
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2.5 py-1 bg-slate-100 text-slate-700 font-bold rounded-lg text-xs">{{ $kkm }}</span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <input type="number" step="0.01" min="0" max="100"
                                            name="sumatif[{{ $m->id }}]"
                                            data-mapel-id="{{ $m->id }}"
                                            data-row-index="{{ $idx }}"
                                            data-kkm="{{ $kkm }}"
                                            value="{{ $sVal }}"
                                            placeholder="-"
                                            class="input-sumatif w-full text-center py-1.5 px-2 text-sm font-bold border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition"
                                            oninput="hitungOtomatis()">
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold text-xs row-status">
                                        -
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-100/80 font-bold text-xs text-slate-800 border-t-2 border-slate-300">
                            <tr>
                                <td colspan="3" class="py-3 px-4 text-right uppercase">Jumlah Nilai:</td>
                                <td class="py-3 px-3 text-center text-emerald-800 text-sm font-black" id="totalSumatif">-</td>
                                <td class="py-3 px-3 text-center bg-slate-200/50">-</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="py-3 px-4 text-right uppercase">Rata-rata Nilai:</td>
                                <td class="py-3 px-3 text-center text-emerald-900 text-sm font-black" id="rataSumatif">-</td>
                                <td class="py-3 px-3 text-center bg-slate-200/50">-</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- PANEL KANAN: PEMBIASAAN & KEHADIRAN (1 Kolom) -->
            <div class="space-y-6">

                <!-- ASPEK PEMBIASAAN -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-star text-amber-500 mr-2"></i> Karakter &amp; Pembiasaan
                        </h2>
                        <span class="text-[10px] font-semibold text-slate-400">1 Input Semester</span>
                    </div>

                    <div class="space-y-3">
                        @foreach($pembiasaans as $p)
                            @php
                                $pemVal = $pembiasaanList->get($p->id);
                                $predAktif = $pemVal ? $pemVal->predikat : 'Baik';
                            @endphp
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                                <label class="block text-xs font-semibold text-slate-800 mb-1.5 leading-snug">
                                    {{ $p->nama }}
                                </label>
                                <select name="predikat[{{ $p->id }}]"
                                        data-pembiasaan-id="{{ $p->id }}"
                                        class="select-siswa-pembiasaan w-full text-xs font-bold py-1.5 px-2 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 transition">
                                    <option value="Sangat Baik" {{ $predAktif === 'Sangat Baik' ? 'selected' : '' }}>Sangat Baik (SB)</option>
                                    <option value="Baik" {{ $predAktif === 'Baik' ? 'selected' : '' }}>Baik (B)</option>
                                    <option value="Cukup" {{ $predAktif === 'Cukup' ? 'selected' : '' }}>Cukup (C)</option>
                                    <option value="Perlu Bimbingan" {{ $predAktif === 'Perlu Bimbingan' ? 'selected' : '' }}>Perlu Bimbingan (PB)</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- EKSTRAKURIKULER -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-campground text-teal-600 mr-2"></i> Ekstrakurikuler
                        </h2>
                        <span class="text-[10px] font-semibold text-slate-400">1 Input Semester</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($ekskulList as $eks)
                            @php
                                $eksVal = $nilaiEkskulMap->get($eks->id);
                                $eksPred = $eksVal ? $eksVal->predikat : '';
                                $eksKet = $eksVal ? ($eksVal->keterangan ?? '') : '';
                            @endphp
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60 space-y-2"
                                 data-siswa-ekskul-box
                                 data-ekskul-id="{{ $eks->id }}">
                                <label class="block text-xs font-semibold text-slate-800 leading-snug">
                                    {{ $eks->nama }}
                                </label>
                                <select name="ekskul[{{ $eks->id }}][predikat]"
                                        class="select-siswa-ekskul w-full text-xs font-bold py-1.5 px-2 bg-white border border-slate-300 rounded-lg focus:ring-2 focus:ring-teal-500 transition">
                                    <option value="">- Tidak Ikut -</option>
                                    @foreach(\App\Models\NilaiEkstrakurikuler::PREDIKAT_LIST as $pred)
                                        <option value="{{ $pred }}" @selected($eksPred === $pred)>{{ $pred }}</option>
                                    @endforeach
                                </select>
                                <input type="text"
                                       name="ekskul[{{ $eks->id }}][keterangan]"
                                       value="{{ $eksKet }}"
                                       maxlength="255"
                                       @disabled($eksPred === '')
                                       placeholder="{{ $eksPred !== '' ? 'Catatan khusus (opsional)' : 'Pilih predikat dulu' }}"
                                       class="input-siswa-ekskul-ket w-full text-[11px] py-1.5 px-2 bg-white border border-slate-200 rounded-lg focus:ring-2 focus:ring-teal-500 disabled:bg-slate-100 disabled:text-slate-400 transition">
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-2">Belum ada ekstrakurikuler aktif.</p>
                        @endforelse
                    </div>
                </div>

                <!-- KEHADIRAN -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                    <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-clipboard-user text-blue-600 mr-2"></i> Ketidakhadiran (Hari)
                        </h2>
                        <span class="text-[10px] font-semibold text-slate-400">1 Input Semester</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1 text-center">Sakit</label>
                            <input type="number" min="0" name="sakit" value="{{ $kehadiran->sakit }}"
                                data-kehadiran-field="sakit"
                                class="input-siswa-kehadiran w-full text-center py-2 border border-slate-300 rounded-xl font-bold text-sm focus:ring-2 focus:ring-emerald-500 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1 text-center">Izin</label>
                            <input type="number" min="0" name="izin" value="{{ $kehadiran->izin }}"
                                data-kehadiran-field="izin"
                                class="input-siswa-kehadiran w-full text-center py-2 border border-slate-300 rounded-xl font-bold text-sm focus:ring-2 focus:ring-emerald-500 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1 text-center">Tanpa Ket.</label>
                            <input type="number" min="0" name="alpa" value="{{ $kehadiran->alpa }}"
                                data-kehadiran-field="alpa"
                                class="input-siswa-kehadiran w-full text-center py-2 border border-slate-300 rounded-xl font-bold text-sm focus:ring-2 focus:ring-emerald-500 transition">
                        </div>
                    </div>
                </div>

                <!-- STATUS SIMPAN OTOMATIS & NAVIGASI -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-3 md:sticky md:bottom-4 z-20">
                    <div class="flex items-center justify-between gap-2">
                        <span id="siswaAutosaveCardBadge"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <i class="fa-solid fa-circle-check text-[10px]"></i>
                            <span>Siap simpan otomatis</span>
                        </span>
                        <button type="button"
                                id="btnRetrySiswaAutosave"
                                onclick="window.retrySiswaAutosave && window.retrySiswaAutosave()"
                                class="hidden px-2.5 py-1 rounded-full text-[11px] font-bold text-white bg-rose-600 hover:bg-rose-700 transition cursor-pointer">
                            <i class="fa-solid fa-rotate-right mr-1"></i>Coba Ulang
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Semua nilai mapel, pembiasaan, ekstrakurikuler, dan kehadiran langsung tersimpan otomatis tanpa perlu menekan tombol Simpan.
                    </p>

                    @if($nextId)
                        <a href="{{ route('nilai.input.siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $nextId, 'periode' => $periode]) }}"
                           data-siswa-nav-flush
                           class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center justify-center gap-1.5">
                            <span>Lanjut Siswa Berikutnya</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    @endif
                </div>

            </div>

        </div>
    </form>

    <!-- Floating Indikator Status Autosave -->
    <div id="siswaAutosavePill"
         class="fixed bottom-20 md:bottom-5 right-4 md:right-5 z-50 hidden transition-all duration-300 pointer-events-none no-print">
        <div id="siswaAutosavePillInner"
             class="px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-white/95 text-slate-700 border-slate-200">
        </div>
    </div>

</div>

@push('scripts')
<script>
    function formatAngkaIndo(num) {
        if (isNaN(num) || num === 0) return '0';
        return Number(num).toFixed(2).replace('.', ',').replace(/,?0+$/, '');
    }

    function hitungOtomatis() {
        const sumatifInputs = document.querySelectorAll('.input-sumatif');
        const rowStatusCells = document.querySelectorAll('.row-status');

        let totalSumatif = 0;
        let countSumatif = 0;

        sumatifInputs.forEach((sInput, idx) => {
            const statusCell = rowStatusCells[idx];
            const kkm = parseFloat(sInput.dataset.kkm) || 70;
            const sVal = sInput.value !== '' ? parseFloat(sInput.value) : null;

            if (sVal !== null && !isNaN(sVal) && sVal >= 0 && sVal <= 100) {
                totalSumatif += sVal;
                countSumatif++;
                if (sVal >= kkm) {
                    statusCell.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Tuntas</span>';
                } else {
                    statusCell.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Belum Tuntas</span>';
                }
            } else if (sInput.value !== '') {
                statusCell.innerHTML = '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Harus 0-100</span>';
            } else {
                statusCell.textContent = '-';
            }
        });

        document.getElementById('totalSumatif').textContent = formatAngkaIndo(totalSumatif);
        const rataSumatif = countSumatif > 0 ? (totalSumatif / countSumatif) : 0;
        document.getElementById('rataSumatif').textContent = formatAngkaIndo(rataSumatif);
    }

    document.addEventListener('DOMContentLoaded', () => {
        hitungOtomatis();

        const form = document.getElementById('formInputSiswa');
        const autosaveUrl = form?.dataset.autosaveUrl || '';
        const periode = form?.dataset.periode || 'sts';
        if (!form || !autosaveUrl) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const timers = new WeakMap();
        const lastSaved = new WeakMap();
        const inFlight = new WeakMap();
        const queued = new WeakSet();
        const failed = new Map();
        let pendingCount = 0;
        let debounceCount = 0;
        let pillTimer = null;

        form.addEventListener('submit', (e) => e.preventDefault());

        function escHtml(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function setSiswaStatus(state, text) {
            const topBadge = document.getElementById('siswaAutosaveTopBadge');
            const cardBadge = document.getElementById('siswaAutosaveCardBadge');
            const retryBtn = document.getElementById('btnRetrySiswaAutosave');
            const pill = document.getElementById('siswaAutosavePill');
            const pillInner = document.getElementById('siswaAutosavePillInner');

            if (pillTimer) {
                clearTimeout(pillTimer);
                pillTimer = null;
            }

            const safe = escHtml(text || '');
            let topCls = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            let cardCls = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            let pillCls = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-emerald-50/95 text-emerald-800 border-emerald-200';
            let icon = '<i class="fa-solid fa-circle-check text-[10px]"></i>';

            if (state === 'saving') {
                topCls = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
                cardCls = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200';
                pillCls = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 backdrop-blur-md bg-blue-50/95 text-blue-800 border-blue-200';
                icon = '<i class="fa-solid fa-spinner fa-spin text-[10px]"></i>';
            } else if (state === 'error') {
                topCls = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
                cardCls = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-300';
                pillCls = 'px-4 py-2 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2.5 backdrop-blur-md bg-rose-50/95 text-rose-800 border-rose-300 pointer-events-auto';
                icon = '<i class="fa-solid fa-triangle-exclamation text-[10px]"></i>';
            }

            const html = `${icon}<span>${safe}</span>`;
            if (topBadge) {
                topBadge.className = topCls;
                topBadge.innerHTML = html;
            }
            if (cardBadge) {
                cardBadge.className = cardCls;
                cardBadge.innerHTML = html;
            }
            if (retryBtn) {
                retryBtn.classList.toggle('hidden', failed.size === 0);
            }
            if (pill && pillInner) {
                pill.classList.remove('hidden');
                pillInner.className = pillCls;
                if (state === 'error' && failed.size > 0) {
                    pillInner.innerHTML = `${html}<button type="button" onclick="window.retrySiswaAutosave && window.retrySiswaAutosave()" class="ml-1 px-2 py-0.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold cursor-pointer">Coba Ulang</button>`;
                } else {
                    pillInner.innerHTML = html;
                }
                if (state === 'saved') {
                    pillTimer = setTimeout(() => {
                        if (pendingCount === 0 && debounceCount === 0 && failed.size === 0) {
                            pill.classList.add('hidden');
                        }
                    }, 2800);
                }
            }
        }

        function cancelTimer(el) {
            const tid = timers.get(el);
            if (tid) {
                clearTimeout(tid);
                timers.delete(el);
                debounceCount = Math.max(0, debounceCount - 1);
            }
        }

        function flashSaved(el) {
            el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
            el.classList.add('ring-2', 'ring-emerald-400');
            setTimeout(() => el.classList.remove('ring-2', 'ring-emerald-400'), 800);
        }

        async function postSiswaJson(payload, options = {}) {
            const { keepalive = false, suppressSaved = false } = options;
            pendingCount++;
            setSiswaStatus('saving', 'Menyimpan otomatis...');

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
                    body: JSON.stringify(Object.assign({ periode }, payload)),
                });

                let data = {};
                try {
                    data = await res.json();
                } catch (_) {
                    data = {};
                }

                if (!res.ok || !data.success) {
                    const msg = res.status === 419
                        ? 'Sesi habis, muat ulang halaman'
                        : (data.errors?.nilai?.[0] || data.message || 'Gagal menyimpan otomatis');
                    setSiswaStatus('error', msg);
                    return { ok: false, data };
                }

                if (!suppressSaved && pendingCount <= 1 && debounceCount === 0 && failed.size === 0) {
                    setSiswaStatus('saved', 'Tersimpan otomatis ' + (data.saved_at || ''));
                }
                return { ok: true, data };
            } catch (_) {
                setSiswaStatus('error', 'Koneksi terganggu, klik Coba Ulang');
                return { ok: false, data: {} };
            } finally {
                pendingCount = Math.max(0, pendingCount - 1);
            }
        }

        function runQueued(el, fn, opts = {}) {
            if (inFlight.has(el)) {
                queued.add(el);
                return inFlight.get(el);
            }
            const task = (async () => {
                try {
                    await fn(el, opts);
                } finally {
                    inFlight.delete(el);
                    if (queued.has(el)) {
                        queued.delete(el);
                        await runQueued(el, fn, opts);
                    }
                }
            })();
            inFlight.set(el, task);
            return task;
        }

        function parseScore(el) {
            if (el.validity && el.validity.badInput) return { valid: false, normalized: null, num: null };
            const raw = el.value.trim().replace(',', '.');
            if (raw === '') return { valid: true, normalized: '', num: null };
            if (!/^-?\d+(\.\d+)?$/.test(raw)) return { valid: false, normalized: raw, num: null };
            const num = Number(raw);
            if (!Number.isFinite(num) || num < 0 || num > 100) return { valid: false, normalized: raw, num };
            return { valid: true, normalized: String(Math.round(num * 100) / 100), num };
        }

        function flushSumatif(el, opts = {}) {
            cancelTimer(el);
            const parsed = parseScore(el);
            if (!parsed.valid) {
                el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                setSiswaStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                return Promise.resolve();
            }
            el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
            if (!opts.force && !failed.has(el) && lastSaved.get(el) === parsed.normalized) return Promise.resolve();

            return runQueued(el, async (input, o) => {
                const cur = parseScore(input);
                if (!cur.valid) return;
                const res = await postSiswaJson({
                    type: 'sumatif',
                    mapel_id: Number(input.dataset.mapelId),
                    nilai: cur.num === null ? null : cur.normalized,
                }, { keepalive: Boolean(o.keepalive), suppressSaved: queued.has(input) });

                if (res.ok) {
                    failed.delete(input);
                    lastSaved.set(input, cur.normalized);
                    flashSaved(input);
                } else {
                    failed.set(input, () => flushSumatif(input, { force: true }));
                    input.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                }
            }, opts);
        }

        function flushKehadiran(el, isBlur = false, opts = {}) {
            cancelTimer(el);
            let raw = el.value.trim();
            if (raw === '') {
                if (!isBlur) return Promise.resolve();
                raw = '0';
                el.value = '0';
            }
            if (!/^\d+$/.test(raw)) {
                el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                setSiswaStatus('error', 'Jumlah hari harus angka >= 0');
                return Promise.resolve();
            }
            el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
            if (!opts.force && !failed.has(el) && lastSaved.get(el) === raw) return Promise.resolve();

            return runQueued(el, async (input, o) => {
                const valStr = input.value.trim() || '0';
                const res = await postSiswaJson({
                    type: 'kehadiran',
                    field: input.dataset.kehadiranField,
                    value: Number(valStr),
                }, { keepalive: Boolean(o.keepalive), suppressSaved: queued.has(input) });

                if (res.ok) {
                    failed.delete(input);
                    lastSaved.set(input, valStr);
                    flashSaved(input);
                } else {
                    failed.set(input, () => flushKehadiran(input, true, { force: true }));
                    input.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                }
            }, opts);
        }

        async function flushPembiasaan(sel, opts = {}) {
            if (!opts.force && !failed.has(sel) && lastSaved.get(sel) === sel.value) return;
            const sent = sel.value;
            const res = await postSiswaJson({
                type: 'pembiasaan',
                pembiasaan_id: Number(sel.dataset.pembiasaanId),
                predikat: sent,
            }, { keepalive: Boolean(opts.keepalive) });

            if (res.ok) {
                failed.delete(sel);
                lastSaved.set(sel, sent);
                flashSaved(sel);
            } else {
                failed.set(sel, () => flushPembiasaan(sel, { force: true }));
                sel.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
            }
        }

        function ekskulSig(box) {
            const sel = box.querySelector('.select-siswa-ekskul');
            const ket = box.querySelector('.input-siswa-ekskul-ket');
            return `${sel?.value || ''}||${(ket?.value || '').trim()}`;
        }

        function flushEkskul(box, opts = {}) {
            cancelTimer(box);
            const sel = box.querySelector('.select-siswa-ekskul');
            const ket = box.querySelector('.input-siswa-ekskul-ket');
            if (!sel || !ket) return Promise.resolve();

            const sig = ekskulSig(box);
            if (!opts.force && !failed.has(box) && lastSaved.get(box) === sig) return Promise.resolve();

            return runQueued(box, async (b, o) => {
                const s = b.querySelector('.select-siswa-ekskul');
                const k = b.querySelector('.input-siswa-ekskul-ket');
                const curSig = ekskulSig(b);
                const res = await postSiswaJson({
                    type: 'ekstrakurikuler',
                    ekstrakurikuler_id: Number(b.dataset.ekskulId),
                    predikat: s.value || null,
                    keterangan: k.value.trim() || null,
                }, { keepalive: Boolean(o.keepalive), suppressSaved: queued.has(b) });

                if (res.ok) {
                    failed.delete(b);
                    lastSaved.set(b, curSig);
                    flashSaved(s);
                } else {
                    failed.set(b, () => flushEkskul(b, { force: true }));
                    s.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                }
            }, opts);
        }

        async function flushAllSiswaPending(keepalive = false) {
            const tasks = [];
            form.querySelectorAll('.input-sumatif').forEach(el => {
                const p = parseScore(el);
                if (timers.has(el) || failed.has(el) || (p.valid && lastSaved.get(el) !== p.normalized)) {
                    tasks.push(flushSumatif(el, { keepalive, force: failed.has(el) }));
                }
            });
            form.querySelectorAll('.input-siswa-kehadiran').forEach(el => {
                const raw = el.value.trim() || '0';
                if (timers.has(el) || failed.has(el) || lastSaved.get(el) !== raw) {
                    tasks.push(flushKehadiran(el, true, { keepalive, force: failed.has(el) }));
                }
            });
            form.querySelectorAll('[data-siswa-ekskul-box]').forEach(box => {
                if (timers.has(box) || failed.has(box) || lastSaved.get(box) !== ekskulSig(box)) {
                    tasks.push(flushEkskul(box, { keepalive, force: failed.has(box) }));
                }
            });
            if (tasks.length > 0) await Promise.allSettled(tasks);
        }

        window.retrySiswaAutosave = async function () {
            const entries = Array.from(failed.entries());
            if (entries.length === 0) return;
            await Promise.allSettled(entries.map(([, fn]) => fn()));
        };

        // Bind Nilai Mapel
        form.querySelectorAll('.input-sumatif').forEach(el => {
            const init = parseScore(el);
            lastSaved.set(el, init.valid ? init.normalized : el.value.trim());
            el.addEventListener('wheel', (e) => {
                if (document.activeElement === el) e.preventDefault();
            }, { passive: false });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    flushSumatif(el);
                    const nextIdx = Number(el.dataset.rowIndex) + (e.key === 'ArrowUp' ? -1 : 1);
                    const target = form.querySelector(`.input-sumatif[data-row-index="${nextIdx}"]`);
                    if (target) {
                        target.focus();
                        target.select();
                    }
                }
            });
            el.addEventListener('input', () => {
                cancelTimer(el);
                const check = parseScore(el);
                if (!check.valid) {
                    el.classList.add('ring-2', 'ring-rose-400', 'border-rose-500');
                    setSiswaStatus('error', 'Nilai harus 0–100 (tidak disimpan)');
                    return;
                }
                el.classList.remove('ring-2', 'ring-rose-400', 'border-rose-500');
                debounceCount++;
                setSiswaStatus('saving', 'Menyiapkan simpan otomatis...');
                timers.set(el, setTimeout(() => {
                    timers.delete(el);
                    debounceCount = Math.max(0, debounceCount - 1);
                    flushSumatif(el);
                }, 400));
            });
            el.addEventListener('change', () => flushSumatif(el));
            el.addEventListener('blur', () => flushSumatif(el));
        });

        // Bind Pembiasaan
        form.querySelectorAll('.select-siswa-pembiasaan').forEach(sel => {
            lastSaved.set(sel, sel.value);
            sel.addEventListener('change', () => flushPembiasaan(sel));
        });

        // Bind Ekstrakurikuler
        form.querySelectorAll('[data-siswa-ekskul-box]').forEach(box => {
            lastSaved.set(box, ekskulSig(box));
            const sel = box.querySelector('.select-siswa-ekskul');
            const ket = box.querySelector('.input-siswa-ekskul-ket');
            if (sel && ket) {
                sel.addEventListener('change', () => {
                    const active = sel.value !== '';
                    ket.disabled = !active;
                    if (!active) {
                        ket.value = '';
                        ket.placeholder = 'Pilih predikat dulu';
                    } else {
                        ket.placeholder = 'Catatan khusus (opsional)';
                    }
                    flushEkskul(box);
                });
                ket.addEventListener('input', () => {
                    cancelTimer(box);
                    debounceCount++;
                    setSiswaStatus('saving', 'Menyiapkan simpan otomatis...');
                    timers.set(box, setTimeout(() => {
                        timers.delete(box);
                        debounceCount = Math.max(0, debounceCount - 1);
                        flushEkskul(box);
                    }, 400));
                });
                ket.addEventListener('blur', () => flushEkskul(box));
            }
        });

        // Bind Kehadiran SIA
        form.querySelectorAll('.input-siswa-kehadiran').forEach(el => {
            lastSaved.set(el, el.value.trim() || '0');
            el.addEventListener('wheel', (e) => {
                if (document.activeElement === el) e.preventDefault();
            }, { passive: false });
            el.addEventListener('input', () => {
                cancelTimer(el);
                debounceCount++;
                setSiswaStatus('saving', 'Menyiapkan simpan otomatis...');
                timers.set(el, setTimeout(() => {
                    timers.delete(el);
                    debounceCount = Math.max(0, debounceCount - 1);
                    flushKehadiran(el, false);
                }, 400));
            });
            el.addEventListener('change', () => flushKehadiran(el, true));
            el.addEventListener('blur', () => flushKehadiran(el, true));
        });

        // Flush sebelum pindah siswa
        document.querySelectorAll('[data-siswa-nav-flush]').forEach(link => {
            link.addEventListener('click', async (e) => {
                if (pendingCount > 0 || debounceCount > 0 || failed.size > 0) {
                    e.preventDefault();
                    await flushAllSiswaPending(true);
                    window.location.href = link.href;
                }
            });
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') flushAllSiswaPending(true);
        });
        window.addEventListener('pagehide', () => flushAllSiswaPending(true));
        window.addEventListener('beforeunload', (e) => {
            if (pendingCount > 0 || debounceCount > 0 || failed.size > 0) {
                flushAllSiswaPending(true);
                e.preventDefault();
                e.returnValue = 'Ada nilai siswa yang sedang disimpan!';
            }
        });
    });
</script>
@endpush
@endsection
