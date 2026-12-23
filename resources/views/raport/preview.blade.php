@extends('layouts.app')

@section('title', 'Pratinjau Raport - ' . $siswa->nama)

@section('content')
@php
    $cfg = $printConfig ?? ($sekolah ? $sekolah->resolvePrintConfig() : [
        'paper' => 'a4',
        'paper_label' => 'A4 (210 × 297 mm)',
        'orientation' => 'portrait',
        'margin' => 'normal',
        'css_page_size' => '210mm 297mm',
        'css_margin' => '10mm 12mm',
        'layout' => ['css_max_width' => '210mm', 'is_compact' => true],
    ]);
@endphp
<style>
    @media print {
        @page {
            size: {{ $cfg['css_page_size'] }} {{ $cfg['orientation'] }};
            margin: {{ $cfg['css_margin'] }};
        }
        body {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            background: white !important;
        }
        .no-print {
            display: none !important;
        }
        .page-sheet {
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
    }
</style>

<div class="space-y-6">

    <!-- Action Toolbar (No-Print) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 no-print">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('kelas.show', $kelas->id) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition flex items-center">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Kelas
            </a>

            <!-- Switcher STS / SAS -->
            <div class="bg-slate-100 p-1 rounded-xl flex flex-wrap items-center gap-1 text-xs font-bold">
                <a href="{{ route('raport.preview', ['kelasSiswa' => $kelasSiswa->id, 'periode' => 'sts', 'paper' => $cfg['paper'], 'orientation' => $cfg['orientation'], 'margin' => $cfg['margin']]) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sts' ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                   <i class="fa-solid fa-file-invoice mr-1"></i> STS (Tengah Semester)
                </a>
                <a href="{{ route('raport.preview', ['kelasSiswa' => $kelasSiswa->id, 'periode' => 'sas', 'paper' => $cfg['paper'], 'orientation' => $cfg['orientation'], 'margin' => $cfg['margin']]) }}"
                   class="px-3 py-1.5 rounded-lg transition {{ $periode === 'sas' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                   <i class="fa-solid fa-file-contract mr-1"></i> SAS (Akhir Semester)
                </a>
            </div>

            <!-- Pintasan Lembar Ringkas STS / SAS -->
            <a href="{{ route('kelas.lembar-sts-sas.cetak-siswa', ['kelas' => $kelas->id, 'kelasSiswa' => $kelasSiswa->id, 'periode' => $periode, 'paper' => $cfg['paper'], 'orientation' => $cfg['orientation'], 'margin' => $cfg['margin']]) }}"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition flex items-center gap-1.5"
               title="Lihat Lembar {{ strtoupper($periode) }} Format Ringkas (Nilai & Predikat tanpa narasi panjang)">
                <i class="fa-solid fa-sheet-plastic text-purple-600"></i>
                <span>Lembar {{ strtoupper($periode) }} Ringkas</span>
            </a>

            <!-- Switcher Cepat Ukuran Kertas (A4 / F4), Orientasi & Margin -->
            <form method="GET" action="{{ route('raport.preview', $kelasSiswa->id) }}" class="flex flex-wrap items-center gap-1.5 bg-slate-50 border border-slate-200 px-2 py-1 rounded-xl text-[11px]">
                <input type="hidden" name="periode" value="{{ $periode }}">
                <input type="hidden" name="tanggal" value="{{ $tanggalObj->format('Y-m-d') }}">
                <select name="paper" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-0.5 font-bold text-slate-800" title="Ukuran Kertas">
                    <option value="a4" {{ $cfg['paper'] === 'a4' ? 'selected' : '' }}>A4 (210 × 297 mm)</option>
                    <option value="f4" {{ $cfg['paper'] === 'f4' ? 'selected' : '' }}>F4 (215 × 330 mm)</option>
                </select>
                <select name="orientation" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-0.5 font-semibold text-slate-700" title="Orientasi Kertas">
                    <option value="portrait" {{ $cfg['orientation'] === 'portrait' ? 'selected' : '' }}>Portrait</option>
                    <option value="landscape" {{ $cfg['orientation'] === 'landscape' ? 'selected' : '' }}>Landscape</option>
                </select>
                <select name="margin" onchange="this.form.submit()" class="bg-white border border-slate-300 rounded-lg px-2 py-0.5 font-semibold text-slate-700" title="Margin Cetak">
                    <option value="sempit" {{ $cfg['margin'] === 'sempit' ? 'selected' : '' }}>Margin Sempit</option>
                    <option value="normal" {{ $cfg['margin'] === 'normal' ? 'selected' : '' }}>Margin Normal</option>
                    <option value="lebar" {{ $cfg['margin'] === 'lebar' ? 'selected' : '' }}>Margin Lebar</option>
                </select>
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Ganti Tanggal Raport (No-Print) -->
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-50 border border-slate-200 px-2.5 py-1.5 rounded-xl text-xs shadow-2xs">
                <i class="fa-regular fa-calendar-days text-slate-500"></i>
                <label for="inputTanggalRaport" class="font-bold text-slate-700 whitespace-nowrap">Tgl Rapor:</label>
                <input type="date" id="inputTanggalRaport" value="{{ $tanggalObj->format('Y-m-d') }}"
                       class="bg-white border border-slate-300 rounded-lg px-2 py-0.5 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 shadow-2xs">
                @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                    <button type="button" onclick="simpanTanggalRaport()"
                            class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition flex items-center shadow-2xs"
                            title="Simpan tanggal ini ke sistem agar sewaktu print berikutnya tanggalnya tetap sama">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                    </button>
                @endif
                <span id="badgeStatusTanggal" class="hidden text-[10px] font-bold text-emerald-600 ml-1"></span>
            </div>

            <!-- Tombol Cetak Per Siswa -->
            <button type="button" onclick="cetakDokumen({{ $hasilNilai['ada_nilai_kosong'] ? 'true' : 'false' }}, {{ $hasilNilai['jumlah_kosong'] }})"
                    class="px-4 py-2 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center">
                <i class="fa-solid fa-print mr-1.5 text-amber-400"></i> Cetak Rapor {{ strtoupper($periode) }} ({{ strtoupper($cfg['paper']) }})
            </button>

            <!-- Tombol Cetak Semua Sekelas -->
            <a href="{{ route('raport.cetak.kelas', ['kelas' => $kelas->id, 'periode' => $periode, 'paper' => $cfg['paper'], 'orientation' => $cfg['orientation'], 'margin' => $cfg['margin']]) }}"
               class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center"
               title="Cetak rapor {{ strtoupper($periode) }} seluruh siswa sekelas sekaligus">
                <i class="fa-solid fa-users mr-1.5"></i> Cetak {{ strtoupper($periode) }} Sekelas
            </a>

            <!-- Tombol Unduh Dokumen -->
            <a id="btnDownloadPdf" href="{{ route('raport.download.pdf', ['kelasSiswa' => $kelasSiswa->id, 'periode' => $periode, 'tanggal' => $tanggalObj->format('Y-m-d'), 'paper' => $cfg['paper'], 'orientation' => $cfg['orientation'], 'margin' => $cfg['margin']]) }}"
               class="px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center"
               title="Unduh file PDF resmi {{ strtoupper($periode) }}">
                <i class="fa-solid fa-file-pdf mr-1.5"></i> PDF
            </a>
            <a id="btnDownloadDocx" href="{{ route('raport.download.docx', ['kelasSiswa' => $kelasSiswa->id, 'periode' => $periode, 'tanggal' => $tanggalObj->format('Y-m-d')]) }}"
               class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-sm transition flex items-center"
               title="Unduh file Microsoft Word (.docx) {{ strtoupper($periode) }}">
                <i class="fa-solid fa-file-word mr-1.5"></i> Word
            </a>
        </div>
    </div>

    <!-- Peringatan Nilai Kosong (No-Print) -->
    @if($hasilNilai['ada_nilai_kosong'])
        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-2xl text-amber-900 shadow-sm no-print flex items-start space-x-3">
            <i class="fa-solid fa-triangle-exclamation text-amber-600 text-xl mt-0.5 shrink-0"></i>
            <div class="flex-1 text-xs">
                <p class="font-bold text-sm text-amber-950">Peringatan: Nilai Rapor Belum Lengkap!</p>
                <p class="mt-1">
                    Terdapat <strong>{{ $hasilNilai['jumlah_kosong'] }} mata pelajaran</strong> yang nilainya masih kosong:
                    <strong class="text-amber-800">{{ implode(', ', $hasilNilai['mapel_kosong']) }}</strong>.
                </p>
                <p class="mt-1 text-amber-700">
                    Pastikan seluruh nilai telah diinput pada menu <a href="{{ route('kelas.input-nilai', ['kelas' => $kelas->id, 'tab' => 'rapor', 'kelas_siswa_id' => $kelasSiswa->id]) }}" class="underline font-bold hover:text-amber-950">Input Nilai Rapor</a> sebelum mencetak atau membagikan rapor ini ke orang tua murid.
                </p>
            </div>
        </div>
    @endif

    <!-- Peringatan Ambang Batas Kehadiran (SIA) (No-Print) -->
    @if(!empty($hasilNilai['is_peringatan_kehadiran']))
        <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-2xl text-rose-900 shadow-sm no-print flex items-start space-x-3">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-xl mt-0.5 shrink-0"></i>
            <div class="flex-1 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-bold text-sm text-rose-950">Peringatan: Ambang Batas Kehadiran Terlampaui!</p>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-rose-200 text-rose-900">
                        {{ $hasilNilai['status_kelayakan'] ?? 'Perlu Tindak Lanjut' }}
                    </span>
                </div>
                <div class="mt-1.5 space-y-1">
                    @foreach($hasilNilai['pesan_kehadiran'] as $pesan)
                        <p class="flex items-center text-rose-800">
                            <i class="fa-solid fa-triangle-exclamation mr-1.5 text-rose-600"></i> {{ $pesan }}
                        </p>
                    @endforeach
                </div>
                <p class="mt-2 text-rose-700 italic text-[11px]">
                    Nilai mata pelajaran tidak dipotong absensi. Peringatan ini untuk koordinasi wali kelas dan kepala sekolah mengenai syarat kenaikan kelas dan pembinaan disiplin peserta didik.
                </p>
            </div>
        </div>
    @endif

    <!-- Petunjuk Geser Layar HP untuk Pratinjau Lembar F4/A4 -->
    <div class="sm:hidden no-print flex items-center justify-center gap-1.5 text-[11px] font-semibold text-slate-500 bg-slate-100 border border-slate-200/80 rounded-xl px-3 py-1.5">
        <i class="fa-solid fa-arrows-left-right text-emerald-600"></i>
        <span>Geser lembar rapor ke kanan/kiri untuk melihat tampilan cetak penuh</span>
    </div>

    <!-- Official Report Card Sheet (Standard F4 / Folio: 215 x 330 mm) -->
    <div class="overflow-x-auto pb-2 -mx-1 px-1 print:overflow-visible print:p-0 print:m-0">
    <div class="page-sheet min-w-[740px] max-w-[850px] print:min-w-0 mx-auto bg-white p-8 sm:p-12 rounded-2xl border border-slate-200 shadow-xl print:shadow-none print:border-none print:p-0 print:m-0 text-slate-900">

        <!-- 1. KOP SURAT RESMI STANDAR F4 -->
        <div class="pb-3.5 border-b-4 border-double border-slate-900">
            <div class="flex items-center justify-between gap-3 sm:gap-4 print:gap-2">
                <!-- Logo Kiri -->
                <div class="w-24 h-24 sm:w-28 sm:h-28 print:w-[90px] print:h-[90px] shrink-0 flex items-center justify-center">
                    @if($sekolah->logo && file_exists(public_path('storage/' . $sekolah->logo)))
                        <img src="{{ asset('storage/' . $sekolah->logo) }}" alt="Logo Pemda" class="max-h-24 max-w-24 sm:max-h-28 sm:max-w-28 print:max-h-[90px] print:max-w-[90px] object-contain">
                    @endif
                </div>

                <!-- Teks Kop Tengah -->
                <div class="flex-1 text-center font-serif text-slate-900 space-y-0.5">
                    <h3 class="text-sm sm:text-base print:text-[12.5pt] font-bold uppercase tracking-wider leading-tight">
                        {{ $sekolah->pemda ?? 'PEMERINTAH KABUPATEN BANYUWANGI' }}
                    </h3>
                    <h3 class="text-sm sm:text-base print:text-[12.5pt] font-bold uppercase tracking-wider leading-tight">
                        {{ $sekolah->dinas ?? 'DINAS PENDIDIKAN' }}
                    </h3>
                    <h2 class="text-xl sm:text-2xl print:text-[16.5pt] font-black uppercase text-slate-900 tracking-wider leading-tight">
                        {{ $sekolah->nama ?? 'SD NEGERI 2 KARANGSARI' }}
                    </h2>
                    <p class="text-xs sm:text-sm print:text-[9.5pt] italic text-slate-600 print:text-black leading-tight">
                        {{ $sekolah->alamat ?? 'Jl. Karangsari No. 12, Sempu, Banyuwangi' }}
                    </p>
                    @if($sekolah->kontak)
                        <p class="text-[11px] sm:text-xs print:text-[8.5pt] text-slate-500 print:text-slate-800 leading-tight">
                            {{ $sekolah->kontak }}
                        </p>
                    @endif
                </div>

                <!-- Logo Kanan -->
                <div class="w-24 h-24 sm:w-28 sm:h-28 print:w-[90px] print:h-[90px] shrink-0 flex items-center justify-center">
                    @if($sekolah->logo_kanan && file_exists(public_path('storage/' . $sekolah->logo_kanan)))
                        <img src="{{ asset('storage/' . $sekolah->logo_kanan) }}" alt="Logo Tut Wuri / Sekolah" class="max-h-24 max-w-24 sm:max-h-28 sm:max-w-28 print:max-h-[90px] print:max-w-[90px] object-contain">
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. JUDUL RAPOR -->
        <div class="text-center my-5">
            <h1 class="text-base sm:text-lg font-black uppercase tracking-wide underline underline-offset-4">
                LAPORAN HASIL BELAJAR PESERTA DIDIK
            </h1>
            <p class="text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-700 mt-1">
                KURIKULUM MERDEKA &bull; {{ $periode === 'sts' ? 'SUMATIF TENGAH SEMESTER (STS)' : 'SUMATIF AKHIR SEMESTER (SAS)' }}
            </p>
        </div>

        <!-- 3. IDENTITAS PESERTA DIDIK -->
        <div class="grid grid-cols-2 gap-4 text-xs sm:text-sm mb-5 pb-3">
            <div class="space-y-1">
                <div class="flex">
                    <span class="w-36 text-slate-600">Nama Peserta Didik</span>
                    <span class="font-bold">: {{ $siswa->nama }}</span>
                </div>
                <div class="flex">
                    <span class="w-36 text-slate-600">NIS / NISN</span>
                    <span class="font-mono">: {{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="flex">
                    <span class="w-32 text-slate-600">Kelas / Fase</span>
                    <span class="font-bold">: {{ $kelas->nama }} / {{ $kelas->fase ?? 'A' }}</span>
                </div>
                <div class="flex">
                    <span class="w-32 text-slate-600">Semester / Tahun</span>
                    <span class="font-bold">: {{ ucfirst($tahun->semester ?? 'Ganjil') }} / {{ $tahun->tahun ?? '2026/2027' }}</span>
                </div>
            </div>
        </div>

        <!-- 4. TABEL NILAI RAPOR (FORMAT RESMI KURIKULUM MERDEKA) -->
        <div class="mb-6">
            <table class="w-full text-xs sm:text-sm border-collapse border border-slate-900">
                <thead>
                    <tr class="bg-slate-100 font-bold text-center">
                        <th class="border border-slate-900 py-2.5 px-2 w-10">No</th>
                        <th class="border border-slate-900 py-2.5 px-3 text-left">Muatan Pelajaran</th>
                        <th class="border border-slate-900 py-2.5 px-2 w-14">KKM</th>
                        <th class="border border-slate-900 py-2.5 px-2 w-20">Nilai Rapor</th>
                        <th class="border border-slate-900 py-2.5 px-2 w-14">Predikat</th>
                        <th class="border border-slate-900 py-2.5 px-3 text-left">Catatan Guru &amp; Capaian Kompetensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($hasilNilai['baris'] as $b)
                        <tr>
                            <td class="border border-slate-900 py-2 px-2 text-center align-top">{{ $b['no'] }}</td>
                            <td class="border border-slate-900 py-2 px-3 font-semibold align-top">{{ $b['mapel_nama'] }}</td>
                            <td class="border border-slate-900 py-2 px-2 text-center font-bold align-top">{{ $b['kkm'] }}</td>
                            <td class="border border-slate-900 py-2 px-2 text-center font-black text-sm align-top {{ $b['is_kosong'] ? 'text-rose-600 bg-rose-50/50' : '' }}">
                                {{ $b['nilai_rapor_format'] }}
                            </td>
                            <td class="border border-slate-900 py-2 px-2 text-center font-bold align-top">
                                {{ $b['predikat'] }}
                            </td>
                            <td class="border border-slate-900 py-2 px-3 text-xs leading-relaxed text-justify align-top">
                                @if(!empty($b['catatan_guru']))
                                    <div class="font-semibold text-slate-900"><span class="font-bold">Catatan Guru:</span> {{ $b['catatan_guru'] }}</div>
                                    @if(!empty($b['auto_cp']) && $b['auto_cp'] !== 'Belum ada penilaian capaian pembelajaran')
                                        <div class="text-slate-600 mt-0.5">{{ $b['auto_cp'] }}</div>
                                    @endif
                                @else
                                    {{ $b['capaian_kompetensi'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="font-bold bg-slate-50">
                    <tr>
                        <td colspan="3" class="border border-slate-900 py-2 px-3 text-right uppercase">Jumlah Nilai</td>
                        <td class="border border-slate-900 py-2 px-2 text-center font-mono font-black">{{ \App\Services\HitungNilaiService::formatAngka($hasilNilai['total_akhir']) }}</td>
                        <td class="border border-slate-900 py-2 px-2 text-center font-mono font-black">{{ $hasilNilai['predikat_rata'] ?? '-' }}</td>
                        <td class="border border-slate-900 py-2 px-3 text-xs text-slate-600 font-normal">
                            Total nilai dari <strong>{{ $hasilNilai['total_mapel'] }}</strong> muatan pelajaran
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3" class="border border-slate-900 py-2 px-3 text-right uppercase">Rata-rata Nilai</td>
                        <td class="border border-slate-900 py-2 px-2 text-center font-mono font-black">{{ $hasilNilai['rata_akhir_format'] }}</td>
                        <td class="border border-slate-900 py-2 px-2 text-center font-mono font-black">{{ $hasilNilai['predikat_rata'] ?? '-' }}</td>
                        <td class="border border-slate-900 py-2 px-3 text-xs text-slate-600 font-normal">
                            Predikat Keseluruhan: <strong>{{ $hasilNilai['predikat_rata'] ?? '-' }}</strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- 5. TABEL PEMBIASAAN DAN KEHADIRAN -->
        <div class="mb-6">
            <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider mb-2 text-slate-800">
                Perkembangan Karakter & Ketidakhadiran
            </h4>
            <table class="w-full text-xs sm:text-sm border-collapse border border-slate-900">
                <thead>
                    <tr class="bg-slate-100 font-bold text-center">
                        <th class="border border-slate-900 py-2 px-3 text-left w-3/5">Aspek Pembiasaan / Karakter</th>
                        <th class="border border-slate-900 py-2 px-3 w-1/5">Predikat</th>
                        <th class="border border-slate-900 py-2 px-3 w-1/5">Ketidakhadiran & Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pembiasaanList as $pIdx => $pem)
                        @php
                            $pemVal = $nilaiPemList->get($pem->id);
                            $predikat = $pemVal ? $pemVal->predikat : 'Baik';
                            $alpaCount = $kehadiran ? (int)$kehadiran->alpa : 0;
                        @endphp
                        <tr>
                            <td class="border border-slate-900 py-1.5 px-3">
                                <div class="font-bold text-slate-900">{{ $pIdx + 1 }}. {{ $pem->nama }}</div>
                                <div class="text-[10px] text-slate-600 leading-snug mt-0.5">
                                    {{ \App\Services\HitungNilaiService::generateDeskripsiPembiasaan($pem->nama, $predikat, $alpaCount) }}
                                </div>
                            </td>
                            <td class="border border-slate-900 py-1.5 px-3 text-center font-bold">
                                {{ $predikat }}
                            </td>
                            @if($pIdx === 0)
                                <td class="border border-slate-900 py-2 px-2.5 align-top text-xs" rowspan="{{ $pembiasaanList->count() }}">
                                    <div class="space-y-1.5 pt-0.5">
                                        <div class="border-b border-slate-300 pb-1 text-[11px] space-y-0.5">
                                            <div class="flex justify-between text-slate-600">
                                                <span>Hari Efektif:</span>
                                                <strong>{{ $hasilNilai['kehadiran_info']['hari_efektif'] ?? 108 }} hari</strong>
                                            </div>
                                            <div class="flex justify-between text-slate-800">
                                                <span>Kehadiran:</span>
                                                <strong>{{ $hasilNilai['kehadiran_info']['hari_hadir'] ?? 108 }} hari ({{ $hasilNilai['kehadiran_info']['persen_kehadiran_format'] ?? '100%' }})</strong>
                                            </div>
                                        </div>
                                        <div class="space-y-1 text-slate-800 text-[11px]">
                                            <div class="flex justify-between">
                                                <span>Sakit (S):</span>
                                                <strong>{{ $kehadiran->sakit }} hari</strong>
                                            </div>
                                            <div class="flex justify-between">
                                                <span>Izin (I):</span>
                                                <strong>{{ $kehadiran->izin }} hari</strong>
                                            </div>
                                            <div class="flex justify-between {{ $kehadiran->alpa > 0 ? 'text-rose-700 font-bold' : '' }}">
                                                <span>Alpa (Tanpa Ket.):</span>
                                                <strong>{{ $kehadiran->alpa }} hari</strong>
                                            </div>
                                        </div>
                                        <div class="border-t border-slate-300 pt-1 text-[10px] text-center font-bold">
                                            @if(($hasilNilai['kehadiran_info']['is_peringatan'] ?? false))
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800">
                                                    {{ $hasilNilai['kehadiran_info']['status_kelayakan'] ?? 'Perlu Pertimbangan' }}
                                                </span>
                                            @else
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">
                                                    Memenuhi Syarat
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @include('raport.partials.ekstrakurikuler_web', ['ekskulListSiswa' => $ekskulListSiswa ?? []])

        <!-- CATATAN WALI KELAS -->
        <div class="mb-6">
            <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider mb-1.5 text-slate-800">
                Catatan Wali Kelas
            </h4>
            <div class="border border-slate-900 p-3 rounded text-xs sm:text-sm bg-slate-50/20 min-h-[48px] leading-relaxed">
                {{ $hasilNilai['catatan_wali_otomatis'] ?? 'Peserta didik menunjukkan perkembangan yang baik dan terus didorong untuk berprestasi.' }}
            </div>
        </div>

        <!-- 6. BLOK TANDA TANGAN RESMI (3 PIHAK: ORANG TUA, KEPALA SEKOLAH, WALI KELAS) -->
        <div class="grid grid-cols-3 gap-2 text-center text-xs sm:text-sm pt-2">
            <div>
                <p>&nbsp;</p>
                <p class="font-medium">Orang Tua / Wali Murid</p>
                <div class="h-28"></div>
                <p class="font-bold underline">( ........................................ )</p>
            </div>

            <div>
                <p>Mengetahui,</p>
                <p class="font-medium">Kepala Sekolah,</p>
                <div class="h-28 flex items-center justify-center">
                    @if($sekolah->ttd && file_exists(public_path('storage/' . $sekolah->ttd)))
                        <img src="{{ asset('storage/' . $sekolah->ttd) }}" alt="Tanda Tangan Kepala Sekolah" class="max-h-28 max-w-full object-contain">
                    @endif
                </div>
                <p class="font-bold underline">{{ $sekolah->kepsek ?? '( ........................................ )' }}</p>
                <p class="text-[11px] text-slate-600">NIP. {{ $sekolah->nip ?? '-' }}</p>
            </div>

            <div>
                <p>{{ $sekolah->kota ?? 'Banyuwangi' }}, <span id="labelTanggalRaport" class="label-tanggal-raport">{{ $tanggalObj->translatedFormat('d F Y') }}</span></p>
                <div class="flex items-center justify-between">
                    <p class="font-medium">Wali Kelas,</p>
                    <div class="flex items-center space-x-1 no-print">
                        <button type="button" onclick="focusGantiTanggal()"
                            class="text-[10px] font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 px-2 py-0.5 rounded border border-blue-200 transition"
                            title="Ganti Tanggal Cetak Raport">
                            <i class="fa-regular fa-calendar-days mr-1 text-blue-600"></i> Ganti Tgl
                        </button>
                        @if(auth()->user()->isAdmin() || (auth()->user()->isWali() && auth()->user()->id === $kelas->wali_id))
                            <button type="button" onclick="document.getElementById('modalEditWaliKelas').classList.remove('hidden')"
                                class="text-[10px] font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 px-2 py-0.5 rounded border border-amber-200 transition"
                                title="Edit Nama / NIP Wali Kelas jika ada salah ketik">
                                <i class="fa-solid fa-pen-to-square mr-1 text-amber-600"></i> Edit Wali
                            </button>
                        @endif
                    </div>
                </div>
                <div class="h-28"></div>
                <p class="font-bold underline">{{ $kelas->nama_wali }}</p>
                <p class="text-[11px] text-slate-600">{{ $kelas->nip_wali !== '-' ? 'NIP. ' . $kelas->nip_wali : 'NIP. -' }}</p>
            </div>
        </div>

    </div>
    </div>

    <!-- Modal Edit Wali Kelas & NIP -->
    <div id="modalEditWaliKelas" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden no-print">
        <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto shadow-2xl p-6 border border-slate-100">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <h3 class="font-bold text-slate-900 text-sm flex items-center">
                    <i class="fa-solid fa-user-pen text-amber-600 mr-2"></i> Edit Nama & NIP Wali Kelas
                </h3>
                <button type="button" onclick="document.getElementById('modalEditWaliKelas').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form action="{{ route('kelas.update.wali', $kelas->id) }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Nama Lengkap Wali Kelas (dengan Gelar)
                    </label>
                    <input type="text" name="wali_nama" value="{{ old('wali_nama', $kelas->nama_wali) }}" required
                        class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Nomor Induk Pegawai (NIP)
                    </label>
                    <input type="text" name="wali_nip" value="{{ old('wali_nip', $kelas->wali_nip) }}"
                        placeholder="Contoh: 19880315 201101 2 008"
                        class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm font-mono focus:ring-2 focus:ring-emerald-500">
                    <span class="text-[11px] text-slate-500 mt-1 block">Kosongkan atau beri tanda strip (-) jika belum memiliki NIP.</span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end space-x-2">
                    <button type="button" onclick="document.getElementById('modalEditWaliKelas').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm flex items-center transition">
                        <i class="fa-solid fa-check mr-1.5"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script Manajemen Cetak & Ganti Tanggal Raport Real-time -->
    <script>
        const inputTanggal = document.getElementById('inputTanggalRaport');
        const badgeStatus = document.getElementById('badgeStatusTanggal');
        const btnDocx = document.getElementById('btnDownloadDocx');
        const btnPdf = document.getElementById('btnDownloadPdf');

        // Fungsi Cetak dengan Pengaman Nilai Kosong
        function cetakDokumen(adaKosong, jumlahKosong) {
            if (adaKosong) {
                if (!confirm(`PERINGATAN NILAI KOSONG:\nMasih ada ${jumlahKosong} mata pelajaran yang nilainya belum diinput pada rapor siswa ini.\n\nApakah Anda yakin tetap ingin mencetak rapor ini sekarang?`)) {
                    return;
                }
            }
            window.print();
        }

        function formatTanggalIndo(dateStr) {
            if (!dateStr) return '';
            const parts = dateStr.split('-');
            if (parts.length !== 3) return dateStr;
            const year = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10);
            const day = parseInt(parts[2], 10);
            const bulanIndo = [
                '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            return `${day} ${bulanIndo[month] || ''} ${year}`;
        }

        function updateDownloadUrls(val) {
            if (btnDocx) {
                const url = new URL(btnDocx.href, window.location.origin);
                url.searchParams.set('tanggal', val);
                btnDocx.href = url.pathname + url.search;
            }
            if (btnPdf) {
                const url = new URL(btnPdf.href, window.location.origin);
                url.searchParams.set('tanggal', val);
                btnPdf.href = url.pathname + url.search;
            }
        }

        function onTanggalChanged() {
            const val = inputTanggal.value;
            if (!val) return;
            const formatted = formatTanggalIndo(val);
            document.querySelectorAll('.label-tanggal-raport').forEach(el => {
                el.textContent = formatted;
            });
            updateDownloadUrls(val);
        }

        function focusGantiTanggal() {
            if (inputTanggal) {
                inputTanggal.focus();
                if (typeof inputTanggal.showPicker === 'function') {
                    inputTanggal.showPicker();
                }
            }
        }

        function simpanTanggalRaport() {
            const val = inputTanggal.value;
            if (!val) {
                alert('Silakan pilih tanggal terlebih dahulu.');
                return;
            }

            if (badgeStatus) {
                badgeStatus.textContent = 'Menyimpan...';
                badgeStatus.classList.remove('hidden', 'text-rose-600');
                badgeStatus.classList.add('text-slate-500');
            }

            fetch('{{ route("kelas.tanggal-raport.update", $kelas->id, false) }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    periode: '{{ $periode }}',
                    tanggal: val
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (badgeStatus) {
                        badgeStatus.textContent = '✓ Tersimpan';
                        badgeStatus.classList.remove('text-slate-500', 'text-rose-600');
                        badgeStatus.classList.add('text-emerald-600');
                        setTimeout(() => {
                            badgeStatus.classList.add('hidden');
                        }, 3500);
                    }
                } else {
                    if (badgeStatus) {
                        badgeStatus.textContent = 'Gagal menyimpan';
                        badgeStatus.classList.remove('text-slate-500', 'text-emerald-600');
                        badgeStatus.classList.add('text-rose-600');
                    }
                }
            })
            .catch(() => {
                if (badgeStatus) {
                    badgeStatus.textContent = 'Gagal menyimpan';
                    badgeStatus.classList.remove('text-slate-500', 'text-emerald-600');
                    badgeStatus.classList.add('text-rose-600');
                }
            });
        }

        if (inputTanggal) {
            inputTanggal.addEventListener('change', onTanggalChanged);
        }
    </script>
</div>
@endsection
