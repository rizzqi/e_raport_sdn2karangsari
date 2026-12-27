@extends('layouts.app')

@section('title', 'Kartu Peserta Ujian ' . strtoupper($periode) . ' - ' . $kelas->nama)

@section('content')
<div class="space-y-6">

    <!-- Toolbar Atas (Hanya tampil di layar, otomatis disembunyikan saat dicetak) -->
    <div class="no-print space-y-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center space-x-3">
                @php
                    $kembaliKeKelas = request('dari') === 'kelas';
                    $backUrl = $kembaliKeKelas ? route('kelas.show', $kelas) : route('absensi-harian.index');
                    $backTitle = $kembaliKeKelas ? 'Kembali ke Detail Kelas' : 'Kembali ke Absensi Harian';
                @endphp
                <a href="{{ $backUrl }}" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition" title="{{ $backTitle }}">
                    <i class="fa-solid fa-arrow-left text-sm"></i>
                </a>
                <div>
                    <h1 class="text-base font-bold text-slate-900 flex items-center">
                        <i class="fa-solid fa-id-card text-indigo-600 mr-2"></i> Cetak Kartu Peserta Ujian
                    </h1>
                    <p class="text-xs text-slate-500">
                        {{ $kelas->nama }} &bull; TP {{ $kelas->tahunAjaran->nama_lengkap ?? '-' }} &bull; Total {{ count($siswaList) }} Siswa ({{ (int) ceil(max(1, count($siswaList)) / 6) }} Halaman A4)
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Pilihan Periode Ujian -->
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold border border-slate-200">
                    <a href="{{ route('kelas.kartu-peserta', array_filter(['kelas' => $kelas, 'periode' => 'sts', 'ruang' => $ruang, 'prefix' => $prefix, 'tanggal' => $tanggal, 'tampil_foto' => $tampilFoto ? '1' : '0', 'dari' => request('dari')])) }}"
                       class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sts' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        STS (Tengah Semester)
                    </a>
                    <a href="{{ route('kelas.kartu-peserta', array_filter(['kelas' => $kelas, 'periode' => 'sas', 'ruang' => $ruang, 'prefix' => $prefix, 'tanggal' => $tanggal, 'tampil_foto' => $tampilFoto ? '1' : '0', 'dari' => request('dari')])) }}"
                       class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sas' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        SAS (Akhir Semester)
                    </a>
                </div>

                <!-- Pintasan ke Daftar Hadir Ujian -->
                <a href="{{ route('kelas.daftar-hadir', array_filter(['kelas' => $kelas, 'periode' => $periode, 'ruang' => $ruang, 'dari' => request('dari')])) }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition shadow-2xs">
                    <i class="fa-solid fa-clipboard-user mr-1.5 text-emerald-600"></i> Absen Ujian
                </a>

                <!-- Tombol Cetak / PDF -->
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition shadow-sm cursor-pointer">
                    <i class="fa-solid fa-print mr-1.5"></i> Cetak / Simpan PDF (A4)
                </button>
            </div>
        </div>

        <!-- Panel Pengaturan Kartu -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <div class="flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Atur Format Kartu Peserta</h2>
                </div>
                <span class="text-[11px] text-slate-400">6 kartu per lembar A4 &bull; Dilengkapi garis potong</span>
            </div>

            <form method="GET" action="{{ route('kelas.kartu-peserta', $kelas) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="periode" value="{{ $periode }}">
                @if(request('dari'))
                    <input type="hidden" name="dari" value="{{ request('dari') }}">
                @endif

                <!-- Ruang Ujian -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Ruang Ujian</label>
                    @php
                        $ruangOptions = [
                            'Ruang 01',
                            'Ruang 02',
                            'Ruang 03',
                            'Ruang 04',
                            'Ruang 05',
                            'Ruang 06',
                            'Ruang ' . $kelas->nama,
                        ];
                    @endphp
                    <select name="ruang" id="select_ruang_kartu" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach($ruangOptions as $rOpt)
                            <option value="{{ $rOpt }}" {{ $ruang === $rOpt ? 'selected' : '' }}>{{ $rOpt }}</option>
                        @endforeach
                        @if($ruang && !in_array($ruang, $ruangOptions, true))
                            <option value="{{ $ruang }}" selected>{{ $ruang }} (Kustom)</option>
                        @endif
                        <option value="__custom__">+ Ketik Ruang Lainnya...</option>
                    </select>
                </div>

                <!-- Format Awalan Nomor Peserta -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Awalan Nomor Peserta</label>
                    <input type="text" name="prefix" value="{{ $prefix }}" placeholder="Contoh: 01-" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Hasil: {{ $prefix }}001, {{ $prefix }}002, dst.</span>
                </div>

                <!-- Tanggal Tanda Tangan -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tanggal Pengesahan</label>
                    <input type="text" name="tanggal" value="{{ $tanggal }}" placeholder="Contoh: 7 Desember 2026" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <!-- Tampilkan Kotak Foto -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Kotak Pas Foto 3&times;4</label>
                    <select name="tampil_foto" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="1" {{ $tampilFoto ? 'selected' : '' }}>Tampilkan Kotak Foto</option>
                        <option value="0" {{ !$tampilFoto ? 'selected' : '' }}>Sembunyikan (Simpel / Meja)</option>
                    </select>
                </div>

                <!-- Rentang Absen (Untuk Pembagian Ruang Mix Kelas 5 & 6) -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Rentang Absen (Opsional)</label>
                    <div class="flex items-center gap-1">
                        <input type="number" name="dari" min="1" max="{{ $totalSemua ?? 100 }}" value="{{ $dari ?? '' }}" placeholder="1" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="text-slate-400 text-xs">-</span>
                        <input type="number" name="sampai" min="1" max="{{ $totalSemua ?? 100 }}" value="{{ $sampai ?? '' }}" placeholder="{{ $totalSemua ?? '' }}" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Tombol Terapkan -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check mr-1.5"></i> Terapkan
                    </button>
                    <a href="{{ route('kelas.kartu-peserta', array_filter(['kelas' => $kelas, 'periode' => $periode, 'dari' => request('dari')])) }}" class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition border border-slate-200" title="Reset Pengaturan">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lembar Kartu Peserta Siap Cetak (6 Kartu Per Halaman A4) -->
    @php
        $judulUjian = $periode === 'sas'
            ? 'SUMATIF AKHIR SEMESTER (SAS)'
            : 'SUMATIF TENGAH SEMESTER (STS)';
        $semesterLabel = strtoupper($kelas->tahunAjaran->semester ?? 'GANJIL');
        $tahunLabel = $kelas->tahunAjaran->tahun ?? date('Y') . '/' . (date('Y') + 1);
        $hasLogoKiri = $sekolah && $sekolah->logo && file_exists(public_path('storage/' . $sekolah->logo));
        $hasLogoKanan = $sekolah && $sekolah->logo_kanan && file_exists(public_path('storage/' . $sekolah->logo_kanan));
        $hasTtdKepsek = $sekolah && $sekolah->ttd && (file_exists(public_path('storage/' . $sekolah->ttd)) || file_exists(storage_path('app/public/' . $sekolah->ttd)));
    @endphp

    @forelse($siswaList->chunk(6) as $pageIndex => $pageSiswa)
        <div class="printable-sheet kartu-page bg-white p-6 md:p-8 rounded-2xl border border-slate-200 shadow-sm max-w-5xl mx-auto text-black {{ !$loop->last ? 'page-break' : '' }}">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 print-grid">
                @foreach($pageSiswa as $idxInPage => $ks)
                    @php
                        $globalIndex = $ks->no_urut_asli ?? (($pageIndex * 6) + $loop->iteration);
                        $nomorPeserta = $prefix . str_pad((string) $globalIndex, 3, '0', STR_PAD_LEFT);
                    @endphp
                    <div class="kartu-item relative border-2 border-slate-900 bg-white p-3 flex flex-col justify-between">
                        <!-- Kop Mini Kartu -->
                        <div class="flex items-center justify-between gap-2 pb-1.5 border-b-2 border-double border-black">
                            <div class="w-9 h-9 shrink-0 flex items-center justify-center">
                                @if($hasLogoKiri)
                                    <img src="{{ asset('storage/' . $sekolah->logo) }}" alt="Logo Pemda" class="max-h-9 max-w-9 object-contain">
                                @endif
                            </div>
                            <div class="text-center flex-1 leading-tight">
                                <div class="text-[8.5pt] font-extrabold uppercase tracking-wide text-black">
                                    KARTU PESERTA UJIAN
                                </div>
                                <div class="text-[8pt] font-bold uppercase text-black">
                                    {{ $judulUjian }}
                                </div>
                                <div class="text-[7pt] font-bold uppercase text-slate-700">
                                    {{ $sekolah->nama ?? 'SDN 2 KARANGSARI' }} &bull; SMT {{ $semesterLabel }} TP {{ $tahunLabel }}
                                </div>
                            </div>
                            <div class="w-9 h-9 shrink-0 flex items-center justify-center">
                                @if($hasLogoKanan)
                                    <img src="{{ asset('storage/' . $sekolah->logo_kanan) }}" alt="Logo Sekolah" class="max-h-9 max-w-9 object-contain">
                                @endif
                            </div>
                        </div>

                        <!-- Isi Identitas Peserta -->
                        <div class="flex items-center gap-3 my-2.5">
                            @if($tampilFoto)
                                <div class="w-[21mm] h-[27mm] shrink-0 border border-dashed border-slate-500 flex flex-col items-center justify-center text-center bg-slate-50/50">
                                    <span class="text-[7pt] font-bold text-slate-400 leading-tight">PAS FOTO</span>
                                    <span class="text-[7pt] font-bold text-slate-400">3 &times; 4</span>
                                </div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <table class="w-full text-[8.5pt] leading-snug">
                                    <tr>
                                        <td class="w-20 font-semibold text-slate-700 align-top py-0.5">No. Peserta</td>
                                        <td class="w-2 align-top py-0.5">:</td>
                                        <td class="font-extrabold font-mono text-[9.5pt] text-black py-0.5">{{ $nomorPeserta }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-semibold text-slate-700 align-top py-0.5">Nama</td>
                                        <td class="align-top py-0.5">:</td>
                                        <td class="font-bold uppercase text-black py-0.5 leading-tight">{{ $ks->siswa->nama }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-semibold text-slate-700 align-top py-0.5">NIS / NISN</td>
                                        <td class="align-top py-0.5">:</td>
                                        <td class="font-mono text-[8pt] text-black py-0.5">{{ $ks->siswa->nis ?: '-' }} / {{ $ks->siswa->nisn ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="font-semibold text-slate-700 align-top py-0.5">Kelas / Ruang</td>
                                        <td class="align-top py-0.5">:</td>
                                        <td class="font-bold text-black py-0.5">{{ $kelas->nama }} &bull; {{ $ruang }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Footer Kartu & Pengesahan Kepala Sekolah -->
                        <div class="pt-1.5 border-t border-slate-300 flex items-end justify-between gap-2 text-[7.5pt]">
                            <div class="text-[6.5pt] text-slate-600 italic leading-tight max-w-[48%]">
                                * Kartu ini wajib dibawa dan ditunjukkan kepada pengawas selama ujian berlangsung.
                            </div>
                            <div class="text-left leading-tight min-w-[46%]">
                                <div>{{ $sekolah->kota ?? 'Banyuwangi' }}, {{ $tanggal }}</div>
                                <div class="font-semibold">Kepala Sekolah,</div>
                                <div class="h-10 flex items-center my-0.5">
                                    @if($hasTtdKepsek)
                                        <img src="{{ asset('storage/' . $sekolah->ttd) }}" alt="TTD Kepala Sekolah" class="max-h-10 max-w-[110px] object-contain">
                                    @endif
                                </div>
                                <div class="font-bold underline">{{ $sekolah->kepsek ?? '................................' }}</div>
                                <div class="text-[6.5pt]">NIP. {{ $sekolah->nip ?: '-' }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-sm text-slate-500">
            Belum ada peserta didik di {{ $kelas->nama }}.
        </div>
    @endforelse

</div>

@push('styles')
<style>
    .kartu-item {
        outline: 1px dashed #94a3b8;
        outline-offset: 3px;
        min-height: 76mm;
        page-break-inside: avoid;
        break-inside: avoid;
    }

    @media print {
        nav, footer, .no-print {
            display: none !important;
        }

        body {
            background: #ffffff !important;
            color: #000000 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        main {
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
        }

        .printable-sheet {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
        }

        .print-grid {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 7mm !important;
        }

        .kartu-item {
            min-height: 78mm !important;
        }

        .page-break {
            page-break-after: always !important;
            break-after: page !important;
        }

        @page {
            size: A4 portrait;
            margin: 1cm 1cm 1cm 1cm;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    document.getElementById('select_ruang_kartu')?.addEventListener('change', function() {
        if (this.value === '__custom__') {
            const custom = prompt('Masukkan nama Ruang Ujian (contoh: Ruang Lab / Ruang 07):');
            if (custom && custom.trim() !== '') {
                const trimmed = custom.trim();
                const opt = new Option(trimmed, trimmed, true, true);
                this.add(opt);
                this.value = trimmed;
            } else {
                this.selectedIndex = 0;
            }
        }
    });
</script>
@endpush
@endsection
