<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\Sekolah;
use App\Services\HitungNilaiService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    protected HitungNilaiService $hitungService;

    public function __construct(HitungNilaiService $hitungService)
    {
        $this->hitungService = $hitungService;
    }

    public function index(Kelas $kelas, Request $request)
    {
        $this->authorize('view', $kelas);

        $periode = (string) $request->input('periode', 'sts');
        if (! in_array($periode, ['sts', 'sas'], true)) {
            $periode = 'sts';
        }
        $sortBy = $request->input('sort', 'ranking');
        $defaultJenisNilai = $periode === 'sts' ? 'uts' : 'rapor';
        $jenisNilai = (string) $request->input('jenis_nilai', $defaultJenisNilai);
        if (! in_array($jenisNilai, ['rapor', 'uts', 'uas', 'formatif'], true)) {
            $jenisNilai = $defaultJenisNilai;
        }
        $bulan = $request->input('bulan');
        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'mapelKkm']);

        $rawTanggal = $request->input('tanggal') ?? $kelas->getTanggalRaport($periode);
        try {
            $tanggalObj = $rawTanggal ? Carbon::parse($rawTanggal)->locale('id') : Carbon::now()->locale('id');
        } catch (\Throwable $e) {
            $tanggalObj = Carbon::now()->locale('id');
        }
        $tanggal = $tanggalObj->format('Y-m-d');

        $kelasSiswaList = $kelas->kelasSiswa()->with('siswa')->get();
        $rekapData = $this->hitungService->hitungRekapKelas($kelasSiswaList, $periode, $sortBy);

        // Ambil daftar kelas untuk pemilih/tab ganti kelas cepat
        $user = auth()->user();
        $kelasList = Kelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->with('guruPengampu.mapel')
            ->get()
            ->filter(fn (Kelas $k): bool => $user->can('view', $k))
            ->sortBy(fn (Kelas $k): int => $k->tingkat ?? 999)
            ->values();

        return view('rekap.index', compact('kelas', 'periode', 'sortBy', 'rekapData', 'tanggal', 'tanggalObj', 'kelasList', 'jenisNilai', 'bulan'));
    }

    /**
     * Cetak Rekapitulasi Nilai Semester Otomatis (Leger Kelas Siap Cetak F4/A4)
     */
    public function cetak(Kelas $kelas, Request $request)
    {
        $this->authorize('view', $kelas);

        $periode = $request->input('periode', 'sas'); // Default ke 'sas' untuk rekap semester penuh
        $sortBy = $request->input('sort', 'ranking');
        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'mapelKkm']);

        $rawTanggal = $request->input('tanggal') ?? $kelas->getTanggalRaport($periode);
        try {
            $tanggalObj = $rawTanggal ? Carbon::parse($rawTanggal)->locale('id') : Carbon::now()->locale('id');
        } catch (\Throwable $e) {
            $tanggalObj = Carbon::now()->locale('id');
        }
        $tanggal = $tanggalObj->format('Y-m-d');

        $kelasSiswaList = $kelas->kelasSiswa()->with('siswa')->get();
        $rekapData = $this->hitungService->hitungRekapKelas($kelasSiswaList, $periode, $sortBy);

        // Ambil kehadiran terpadu untuk seluruh siswa di kelas (lintas STS/SAS)
        $ksIds = $kelasSiswaList->pluck('id');
        $kehadiranList = HitungNilaiService::getKehadiranKelasMap($ksIds);

        $sekolah = $kelas->sekolah ?? Sekolah::first() ?? new Sekolah;
        $printConfig = $sekolah->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation') ?: 'landscape',
            $request->input('margin') ?: 'sempit'
        );

        return view('rekap.cetak', compact('kelas', 'periode', 'sortBy', 'rekapData', 'tanggal', 'tanggalObj', 'kehadiranList', 'printConfig'));
    }
}
