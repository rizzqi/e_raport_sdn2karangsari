@php
    $isReadOnlySekaligus = auth()->user()->isKepsek();
    $sekaligusActionUrl = route('kelas.mapel.nilai.isi-sekaligus', ['kelas' => $kelas->id, 'mapel' => $mapel->id], false);
    $sekaligusRaporUrl = route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]);
    $bulanKeysSekaligus = array_values(array_map('intval', array_keys($bulanSemester)));
@endphp

<div class="space-y-4">
    <!-- Banner Form Isi Sekaligus -->
    <div class="bg-emerald-50/90 border border-emerald-200 p-4 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-emerald-950">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                <i class="fa-solid fa-bolt text-sm"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="font-black text-sm">Isi Sekaligus (1 Nilai &rarr; Harian, Bulanan, STS, &amp; SAS) &mdash; {{ $mapel->nama }}</p>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-white border border-emerald-200 text-emerald-700">
                        Cepat &amp; Otomatis
                    </span>
                </div>
                <p class="mt-1 text-emerald-900/90 leading-relaxed">
                    Ketik <strong>1 nilai per siswa</strong> (boleh berbeda tiap anak, atau isi seragam dulu lalu ubah yang beda). Saat klik <strong>Terapkan</strong>, nilai otomatis masuk ke <strong>Formatif Harian</strong> (otomatis membuat kolom <em>Harian 1</em> jika kosong), <strong>Formatif Bulanan</strong>, <strong>STS</strong>, <strong>SAS</strong>, dan langsung menghitung <strong>Nilai Rapor</strong>.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
               class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
                <span>Kembali ke Lembar Nilai Rapor</span>
            </a>
        </div>
    </div>

    <!-- Panel Pengaturan Komponen Tujuan, Bulan, & Isi Seragam Cepat -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-4 text-xs">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Kiri: Komponen Tujuan -->
            <div class="space-y-2.5">
                <p class="font-black text-slate-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                    <i class="fa-solid fa-layer-group text-emerald-600"></i>
                    <span>1. Komponen Tujuan yang Diisi</span>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <label class="flex items-start gap-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50/40 cursor-pointer hover:bg-emerald-50 transition">
                        <input type="checkbox" id="sekChkHarian" checked class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300" onchange="toggleSekaligusBulanBox()">
                        <span>
                            <span class="font-bold text-slate-900 block">Formatif Harian</span>
                            <span class="text-[10px] text-slate-500">Auto buat kolom <em>Harian 1</em> jika kosong</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2 p-2.5 rounded-xl border border-blue-200 bg-blue-50/40 cursor-pointer hover:bg-blue-50 transition">
                        <input type="checkbox" id="sekChkBulanan" checked class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 border-slate-300" onchange="toggleSekaligusBulanBox()">
                        <span>
                            <span class="font-bold text-slate-900 block">Formatif Bulanan</span>
                            <span class="text-[10px] text-slate-500">Ulangan Bulanan pada bulan terpilih</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2 p-2.5 rounded-xl border border-amber-200 bg-amber-50/40 cursor-pointer hover:bg-amber-50 transition">
                        <input type="checkbox" id="sekChkSts" checked class="mt-0.5 rounded text-amber-600 focus:ring-amber-500 border-slate-300">
                        <span>
                            <span class="font-bold text-slate-900 block">Nilai STS ({{ $bobotUts }}%)</span>
                            <span class="text-[10px] text-slate-500">Sumatif Tengah Semester</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2 p-2.5 rounded-xl border border-indigo-200 bg-indigo-50/40 cursor-pointer hover:bg-indigo-50 transition">
                        <input type="checkbox" id="sekChkSas" checked class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                        <span>
                            <span class="font-bold text-slate-900 block">Nilai SAS ({{ $bobotUas }}%)</span>
                            <span class="text-[10px] text-slate-500">Sumatif Akhir Semester</span>
                        </span>
                    </label>
                </div>
                <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-slate-600 cursor-pointer pt-0.5">
                    <input type="checkbox" id="sekChkPraktik" {{ $isPjok ? 'checked' : '' }} class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300" onchange="toggleSekaligusBulanBox()">
                    <span>Ikut isi kolom <strong>Praktikum Bulanan</strong> {{ $isPjok ? '(aktif otomatis untuk PJOK)' : '(opsional)' }}</span>
                </label>
            </div>

            <!-- Kanan: Bulan Tujuan & Mode -->
            <div class="space-y-3">
                <div id="sekBulanBox" class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-black text-slate-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                            <i class="fa-regular fa-calendar-check text-blue-600"></i>
                            <span>2. Bulan Formatif (Harian &amp; Bulanan)</span>
                        </p>
                        <button type="button" onclick="pilihSemuaBulanSekaligus()"
                                class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition cursor-pointer">
                            Centang Semua Bulan
                        </button>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
                        @foreach($bulanSemester as $bNum => $bNama)
                            <label class="flex items-center justify-center gap-1.5 px-2 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-blue-50/60 cursor-pointer font-bold text-[11px] text-slate-700 select-none">
                                <input type="checkbox" name="sek_bulan[]" value="{{ $bNum }}" checked class="sek-bulan-chk rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                <span>{{ strtoupper(substr($bNama, 0, 3)) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1.5">
                    <p class="font-black text-slate-800 uppercase tracking-wider text-[11px]">3. Mode Pengisian</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-emerald-300 bg-emerald-50/50 cursor-pointer font-bold text-slate-800">
                            <input type="radio" name="sek_mode" value="timpa" checked class="text-emerald-600 focus:ring-emerald-500">
                            <span>Samakan / Timpa semua komponen terpilih</span>
                        </label>
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer font-semibold text-slate-700">
                            <input type="radio" name="sek_mode" value="kosong_saja" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Hanya isi yang masih kosong</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        @if(! $isReadOnlySekaligus && ! $isAnyLocked)
            <!-- Bar Pintasan Isi Seragam ke Input Tabel -->
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-600 flex items-center gap-1.5">
                        <i class="fa-solid fa-fill-drip text-emerald-600"></i>
                        <span>Bantu Isi Cepat:</span>
                    </span>
                    <input type="number" id="sekQuickScore" min="0" max="100" step="0.1" placeholder="Nilai (0-100)"
                           class="w-32 px-3 py-1.5 rounded-xl border border-slate-300 font-mono font-bold text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <button type="button" onclick="prefillSekaligus('kosong')"
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[11px] transition cursor-pointer">
                        Isi Baris Kosong
                    </button>
                    <button type="button" onclick="prefillSekaligus('semua')"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 font-bold text-[11px] transition cursor-pointer">
                        Isi Semua Baris
                    </button>
                    <button type="button" onclick="clearSekaligusInputs()"
                            class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-rose-50 text-slate-500 hover:text-rose-700 border border-slate-200 font-bold text-[11px] transition cursor-pointer">
                        Bersihkan Input
                    </button>
                </div>
                <span class="text-[11px] text-slate-400">
                    Kosongkan kolom siswa jika tidak ingin mengubah nilai siswa tersebut.
                </span>
            </div>
        @endif
    </div>

    <!-- Banner Hasil / Error -->
    <div id="sekaligusFeedbackBox" class="hidden rounded-2xl border p-3.5 text-xs font-bold flex flex-wrap items-center justify-between gap-2"></div>

    <!-- Tabel Input 1 Nilai per Siswa -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto max-h-[65vh]">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="sticky top-0 z-10 bg-slate-100/95 backdrop-blur border-b border-slate-200 text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-12 text-center border-r border-slate-200">No</th>
                        <th class="py-3 px-3 sm:px-4 min-w-[135px] max-w-[165px] sm:min-w-[210px] sm:max-w-none sticky left-0 z-20 bg-slate-100 border-r border-slate-200 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">Nama Peserta Didik</th>
                        <th class="py-3 px-3 w-24 text-center border-r border-slate-200 bg-slate-50">Formatif</th>
                        <th class="py-3 px-3 w-20 text-center border-r border-slate-200 bg-amber-50/40">STS</th>
                        <th class="py-3 px-3 w-20 text-center border-r border-slate-200 bg-blue-50/40">SAS</th>
                        <th class="py-3 px-3 w-24 text-center border-r border-slate-200 bg-emerald-50/50 text-emerald-900">Rapor</th>
                        <th class="py-3 px-4 w-44 text-center bg-emerald-100/60 text-emerald-950 font-black">
                            <div>1 Nilai (Semua)</div>
                            <div class="text-[9px] font-medium lowercase opacity-75">isi 0 – 100</div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($kelasSiswaList as $idx => $ks)
                        @php
                            $d = $siswaData[$ks->id] ?? null;
                            $isLocked = (bool) ($d['isLocked'] ?? false);
                            $valFmt = $d['rataFormatif'] ?? null;
                            $valUts = $d['nilaiUts'] ?? null;
                            $valUas = $d['nilaiUas'] ?? null;
                            $valRap = $d['nilaiRapor'] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition" id="row_sekaligus_{{ $ks->id }}">
                            <td class="py-2.5 px-3 text-center font-bold text-slate-400 border-r border-slate-200">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-2.5 px-3 sm:px-4 border-r border-slate-200 sticky left-0 z-10 bg-white max-w-[165px] sm:max-w-none shadow-[2px_0_5px_-2px_rgba(0,0,0,0.06)]">
                                <div class="font-bold text-slate-900 text-xs sm:text-sm flex items-center gap-1.5">
                                    <span class="truncate sm:whitespace-normal" title="{{ $ks->siswa->nama }}">{{ $ks->siswa->nama }}</span>
                                    @if($isLocked)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[9px] font-bold">
                                            <i class="fa-solid fa-lock"></i> Terkunci
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    NIS: {{ $ks->siswa->nis ?? '-' }}
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-center border-r border-slate-200 bg-slate-50/50 font-mono font-bold text-slate-700" data-sek-fmt="{{ $ks->id }}">
                                {{ $valFmt !== null ? \App\Services\HitungNilaiService::formatAngka($valFmt) : '–' }}
                            </td>
                            <td class="py-2.5 px-3 text-center border-r border-slate-200 bg-amber-50/20 font-mono font-bold text-amber-900" data-sek-sts="{{ $ks->id }}">
                                {{ $valUts !== null ? \App\Services\HitungNilaiService::formatAngka($valUts) : '–' }}
                            </td>
                            <td class="py-2.5 px-3 text-center border-r border-slate-200 bg-blue-50/20 font-mono font-bold text-blue-900" data-sek-sas="{{ $ks->id }}">
                                {{ $valUas !== null ? \App\Services\HitungNilaiService::formatAngka($valUas) : '–' }}
                            </td>
                            <td class="py-2.5 px-3 text-center border-r border-slate-200 bg-emerald-50/30 font-mono font-black text-emerald-800" data-sek-rapor="{{ $ks->id }}">
                                {{ $valRap !== null ? \App\Services\HitungNilaiService::formatAngka($valRap) : '–' }}
                            </td>
                            <td class="py-2.5 px-4 text-center bg-emerald-50/20">
                                <input type="number"
                                       step="0.1"
                                       min="0"
                                       max="100"
                                       data-sek-input
                                       data-ks-id="{{ $ks->id }}"
                                       data-row-index="{{ $idx }}"
                                       placeholder="–"
                                       {{ ($isLocked || $isReadOnlySekaligus) ? 'disabled' : '' }}
                                       oninput="updateSekaligusCounter()"
                                       class="input-nilai-sekaligus w-28 text-center font-mono font-bold text-sm px-3 py-1.5 border border-slate-300 bg-white rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 transition">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada data siswa terdaftar pada kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Aksi Terapkan -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-600 font-medium flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-slate-200 font-bold text-slate-700">
                    <i class="fa-solid fa-users text-emerald-600 text-[10px]"></i>
                    <span><strong id="sekFilledCounter" class="font-mono text-emerald-700">0</strong> siswa siap diterapkan</span>
                </span>
                <span class="text-slate-400">Tekan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">Enter</kbd> / <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-300 font-mono text-[10px]">↓</kbd> pindah ke siswa berikutnya.</span>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
                   class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold text-xs transition flex items-center gap-1.5">
                    <i class="fa-solid fa-eye text-emerald-600"></i>
                    <span>Lihat Lembar Nilai Rapor</span>
                </a>
                @if(! $isReadOnlySekaligus && ! $isAnyLocked)
                    <button type="button"
                            id="btnTerapkanSekaligus"
                            onclick="submitIsiSekaligus()"
                            class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-black text-xs shadow-sm transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-bolt"></i>
                        <span>Terapkan ke Semua Komponen</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const actionUrl = @json($sekaligusActionUrl);
        const raporUrl = @json($sekaligusRaporUrl);
        const tahunSek = {{ (int) $tahun }};
        const semesterSek = @json($semester);
        const csrfSek = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

        function showSekFeedback(tone, text, showLink = false) {
            const box = document.getElementById('sekaligusFeedbackBox');
            if (!box) return;
            box.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-rose-50', 'border-rose-200', 'text-rose-800');
            if (tone === 'error') {
                box.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
            } else {
                box.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
            }
            const safe = String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const icon = tone === 'error'
                ? '<i class="fa-solid fa-triangle-exclamation mr-1.5"></i>'
                : '<i class="fa-solid fa-circle-check mr-1.5 text-emerald-600"></i>';
            const linkHtml = showLink
                ? '<a href="' + raporUrl + '" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-black text-white text-[11px] font-bold transition">Buka Lembar Nilai Rapor &rarr;</a>'
                : '';
            box.innerHTML = '<span>' + icon + safe + '</span>' + linkHtml;
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        window.toggleSekaligusBulanBox = function () {
            const box = document.getElementById('sekBulanBox');
            if (!box) return;
            const needBulan = document.getElementById('sekChkHarian')?.checked
                || document.getElementById('sekChkBulanan')?.checked
                || document.getElementById('sekChkPraktik')?.checked;
            box.classList.toggle('opacity-45', !needBulan);
        };

        window.pilihSemuaBulanSekaligus = function () {
            document.querySelectorAll('.sek-bulan-chk').forEach(chk => {
                chk.checked = true;
            });
        };

        window.updateSekaligusCounter = function () {
            const inputs = Array.from(document.querySelectorAll('[data-sek-input]:not(:disabled)'));
            let count = 0;
            inputs.forEach(inp => {
                const raw = inp.value.trim().replace(',', '.');
                if (raw !== '' && /^-?\d+(\.\d+)?$/.test(raw)) {
                    const n = Number(raw);
                    if (n >= 0 && n <= 100) {
                        count++;
                        inp.classList.remove('border-rose-500', 'bg-rose-50');
                        inp.classList.add('border-emerald-400', 'bg-emerald-50/40');
                        return;
                    }
                    inp.classList.add('border-rose-500', 'bg-rose-50');
                    inp.classList.remove('border-emerald-400', 'bg-emerald-50/40');
                    return;
                }
                inp.classList.remove('border-rose-500', 'bg-rose-50', 'border-emerald-400', 'bg-emerald-50/40');
            });
            const el = document.getElementById('sekFilledCounter');
            if (el) el.textContent = String(count);
        };

        window.prefillSekaligus = function (scope) {
            const scoreInp = document.getElementById('sekQuickScore');
            const raw = (scoreInp?.value || '').trim().replace(',', '.');
            const num = Number(raw);
            if (raw === '' || !Number.isFinite(num) || num < 0 || num > 100) {
                showSekFeedback('error', 'Masukkan angka nilai cepat antara 0 sampai 100 terlebih dahulu.');
                scoreInp?.focus();
                return;
            }
            document.querySelectorAll('[data-sek-input]:not(:disabled)').forEach(inp => {
                if (scope === 'semua' || inp.value.trim() === '') {
                    inp.value = String(Math.round(num * 10) / 10);
                }
            });
            updateSekaligusCounter();
        };

        window.clearSekaligusInputs = function () {
            document.querySelectorAll('[data-sek-input]:not(:disabled)').forEach(inp => {
                inp.value = '';
            });
            updateSekaligusCounter();
        };

        window.submitIsiSekaligus = async function () {
            const inputs = Array.from(document.querySelectorAll('[data-sek-input]:not(:disabled)'));
            const nilaiMap = {};
            let invalidCount = 0;

            inputs.forEach(inp => {
                const raw = inp.value.trim().replace(',', '.');
                if (raw === '') return;
                const num = Number(raw);
                if (!Number.isFinite(num) || num < 0 || num > 100) {
                    invalidCount++;
                    inp.classList.add('border-rose-500', 'bg-rose-50');
                    return;
                }
                nilaiMap[inp.dataset.ksId] = Math.round(num * 10) / 10;
            });

            if (invalidCount > 0) {
                showSekFeedback('error', 'Ada nilai di luar rentang 0–100. Perbaiki kolom yang ditandai merah.');
                return;
            }
            if (Object.keys(nilaiMap).length === 0) {
                showSekFeedback('error', 'Isikan minimal satu nilai siswa terlebih dahulu.');
                return;
            }

            const isiHarian = Boolean(document.getElementById('sekChkHarian')?.checked);
            const isiBulanan = Boolean(document.getElementById('sekChkBulanan')?.checked);
            const isiBulananPraktik = Boolean(document.getElementById('sekChkPraktik')?.checked);
            const isiSts = Boolean(document.getElementById('sekChkSts')?.checked);
            const isiSas = Boolean(document.getElementById('sekChkSas')?.checked);

            if (!isiHarian && !isiBulanan && !isiBulananPraktik && !isiSts && !isiSas) {
                showSekFeedback('error', 'Centang minimal satu komponen tujuan (Harian, Bulanan, STS, atau SAS).');
                return;
            }

            const targetBulan = Array.from(document.querySelectorAll('.sek-bulan-chk:checked'))
                .map(c => Number(c.value));

            if ((isiHarian || isiBulanan || isiBulananPraktik) && targetBulan.length === 0) {
                showSekFeedback('error', 'Centang minimal satu bulan untuk Formatif Harian / Bulanan.');
                return;
            }

            const mode = document.querySelector('input[name="sek_mode"]:checked')?.value || 'timpa';
            const btn = document.getElementById('btnTerapkanSekaligus');
            const origHtml = btn ? btn.innerHTML : '';

            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Menerapkan...</span>';
            }

            try {
                const res = await fetch(actionUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfSek,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        tahun: tahunSek,
                        semester: semesterSek,
                        nilai: nilaiMap,
                        isi_harian: isiHarian,
                        isi_bulanan: isiBulanan,
                        isi_bulanan_praktik: isiBulananPraktik,
                        isi_sts: isiSts,
                        isi_sas: isiSas,
                        target_bulan: targetBulan,
                        mode: mode,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    showSekFeedback('error', firstErr || data.message || 'Gagal menerapkan nilai sekaligus.');
                    return;
                }

                // Perbarui ringkasan baris siswa langsung di tabel
                if (data.rows) {
                    Object.entries(data.rows).forEach(([ksId, info]) => {
                        const elFmt = document.querySelector('[data-sek-fmt="' + ksId + '"]');
                        const elSts = document.querySelector('[data-sek-sts="' + ksId + '"]');
                        const elSas = document.querySelector('[data-sek-sas="' + ksId + '"]');
                        const elRap = document.querySelector('[data-sek-rapor="' + ksId + '"]');
                        if (elFmt) elFmt.textContent = info.rata_formatif ?? '–';
                        if (elSts) elSts.textContent = info.nilai_uts ?? '–';
                        if (elSas) elSas.textContent = info.nilai_uas ?? '–';
                        if (elRap) elRap.textContent = info.nilai_rapor ?? '–';

                        if (nilaiMap[ksId] !== undefined) {
                            const row = document.getElementById('row_sekaligus_' + ksId);
                            if (row) {
                                row.classList.add('bg-emerald-50/70');
                                setTimeout(() => row.classList.remove('bg-emerald-50/70'), 1400);
                            }
                        }
                    });
                }

                showSekFeedback('saved', data.message || 'Nilai berhasil diterapkan ke semua komponen.', true);
                if (typeof setAutosaveIndicator === 'function') {
                    setAutosaveIndicator('saved', data.message || 'Berhasil diterapkan');
                }
            } catch (_) {
                showSekFeedback('error', 'Koneksi terganggu, silakan coba lagi.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }
        };

        // Navigasi keyboard vertikal Enter / ArrowDown / ArrowUp & cegah scroll angka
        document.querySelectorAll('[data-sek-input]').forEach(inp => {
            inp.addEventListener('wheel', (e) => {
                if (document.activeElement === inp) e.preventDefault();
            }, { passive: false });

            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const cur = Number(inp.dataset.rowIndex);
                    const dir = e.key === 'ArrowUp' ? -1 : 1;
                    let next = cur + dir;
                    while (next >= 0 && next < 500) {
                        const target = document.querySelector('[data-sek-input][data-row-index="' + next + '"]');
                        if (!target) break;
                        if (!target.disabled) {
                            target.focus();
                            target.select();
                            return;
                        }
                        next += dir;
                    }
                }
            });
        });
    })();
</script>
