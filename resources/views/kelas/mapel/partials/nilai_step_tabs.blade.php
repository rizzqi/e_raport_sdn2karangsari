@php
    $activeMode = $activeMode ?? 'mapel';
    $isLocked = (bool) ($isAnyLocked ?? false);
    $isReadOnlyMode = (bool) ($isReadOnly ?? false) || auth()->user()->isKepsek();
    $jumlahSiswaTab = $totalSiswa ?? (isset($kelasSiswaList) ? $kelasSiswaList->count() : null);
@endphp

<!-- BAR TAB LANGKAH PENGISIAN NILAI (SATU-SATUNYA NAVIGASI MODE INPUT, TANPA DROPDOWN GANDA) -->
<nav aria-label="Langkah Pengisian Nilai" data-nilai-step-tabs class="px-4 py-2 bg-white overflow-x-auto scrollbar-thin">
    <div class="flex items-center gap-1.5 min-w-max text-xs">
        @if($mapel)
            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'mapel', 'tahun' => $tahun]) }}"
               title="Rekap Nilai Rapor (Otomatis)"
               class="px-2.5 py-1.5 rounded-xl font-bold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'mapel' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200/80' }}">
                <i class="fa-solid fa-table-list text-[11px] {{ $activeMode === 'mapel' ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                <span>Rekap Rapor</span>
            </a>

            @if(! $isReadOnlyMode && ! $isLocked)
                <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sekaligus', 'tahun' => $tahun]) }}"
                   class="px-2.5 py-1.5 rounded-xl font-bold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'sekaligus' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-emerald-50/70 hover:bg-emerald-100 text-emerald-800 border-emerald-200' }}"
                   title="Isi 1 nilai per siswa agar otomatis mengisi Formatif, STS, dan SAS sekaligus">
                    <i class="fa-solid fa-bolt text-[10px]"></i>
                    <span>Isi Cepat</span>
                </a>
            @endif

            <span class="h-4 w-px bg-slate-200 mx-0.5" aria-hidden="true"></span>

            <a href="{{ route('kelas.mapel.formatif-harian', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tahun' => $tahun]) }}"
               class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'harian' ? 'bg-emerald-600 text-white border-emerald-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
               title="Input Formatif Harian (Tugas / TP)">
                <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $activeMode === 'harian' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700' }}">1</span>
                <span>Harian</span>
            </a>

            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'formatif', 'tahun' => $tahun]) }}"
               class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'formatif' ? 'bg-blue-600 text-white border-blue-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
               title="Input Formatif Bulanan">
                <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $activeMode === 'formatif' ? 'bg-white/20 text-white' : 'bg-blue-100 text-blue-700' }}">2</span>
                <span>Bulanan</span>
            </a>

            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sts', 'tahun' => $tahun]) }}"
               class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'sts' ? 'bg-amber-500 text-slate-950 border-amber-500 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
               title="Input STS (Sumatif Tengah Semester)">
                <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $activeMode === 'sts' ? 'bg-slate-950/15 text-slate-950' : 'bg-amber-100 text-amber-800' }}">3</span>
                <span>STS</span>
            </a>

            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'sas', 'tahun' => $tahun]) }}"
               class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'sas' ? 'bg-indigo-600 text-white border-indigo-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
               title="Input SAS (Sumatif Akhir Semester)">
                <span class="w-4 h-4 rounded text-[10px] font-black inline-flex items-center justify-center {{ $activeMode === 'sas' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-700' }}">4</span>
                <span>SAS</span>
            </a>

            <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id, 'tab' => 'rapor', 'tahun' => $tahun]) }}"
               class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'rapor' ? 'bg-indigo-600 text-white border-indigo-600 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}"
               title="Catatan Guru (Otomatis)">
                <i class="fa-solid fa-wand-magic-sparkles text-[10px] {{ $activeMode === 'rapor' ? 'text-white' : 'text-indigo-500' }}"></i>
                <span>Catatan</span>
            </a>

            <span class="h-4 w-px bg-slate-200 mx-0.5" aria-hidden="true"></span>
        @endif

        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'pembiasaan', 'tahun' => $tahun]) }}"
           title="Pembiasaan &amp; Kehadiran (SIA)"
           class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'pembiasaan' ? 'bg-slate-900 text-white border-slate-900 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}">
            <i class="fa-solid fa-star-half-stroke text-[10px] {{ $activeMode === 'pembiasaan' ? 'text-amber-400' : 'text-amber-500' }}"></i>
            <span>Pembiasaan &amp; SIA</span>
            @if(isset($countPembiasaan) && $jumlahSiswaTab !== null)
                <span class="font-mono text-[10px] tabular-nums {{ $activeMode === 'pembiasaan' ? 'text-slate-300' : 'text-slate-400' }}">{{ $countPembiasaan }}/{{ $jumlahSiswaTab }}</span>
            @endif
        </a>

        <a href="{{ route('kelas.mapel.nilai', ['kelas' => $kelas->id, 'mapel' => $mapel->id ?? null, 'tab' => 'ekstrakurikuler', 'tahun' => $tahun]) }}"
           title="Nilai Ekstrakurikuler"
           class="px-2.5 py-1.5 rounded-xl font-semibold transition inline-flex items-center gap-1.5 border {{ $activeMode === 'ekstrakurikuler' ? 'bg-slate-900 text-white border-slate-900 font-bold shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200/80' }}">
            <i class="fa-solid fa-campground text-[10px] {{ $activeMode === 'ekstrakurikuler' ? 'text-emerald-400' : 'text-teal-600' }}"></i>
            <span>Ekskul</span>
            @if(isset($countEkskulSiswa) && $jumlahSiswaTab !== null && $jumlahSiswaTab > 0)
                <span class="font-mono text-[10px] tabular-nums {{ $activeMode === 'ekstrakurikuler' ? 'text-slate-300' : 'text-slate-400' }}">{{ $countEkskulSiswa }}/{{ $jumlahSiswaTab }}</span>
            @endif
        </a>
    </div>
</nav>
