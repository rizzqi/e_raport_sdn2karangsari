<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\NilaiRaporMapel;
use App\Models\Raport;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\HitungNilaiService;

class DashboardController extends Controller
{
    public function index(HitungNilaiService $hitungService)
    {
        $user = auth()->user();
        $tahunAktif = TahunAjaran::aktif()->first();
        $sekolah = Sekolah::first();

        $queryKelas = Kelas::with(['wali', 'tahunAjaran', 'kelasSiswa.siswa']);
        if ($tahunAktif) {
            $queryKelas->where('tahun_ajaran_id', $tahunAktif->id);
        }

        if ($user->isWali()) {
            $queryKelas->where('wali_id', $user->id);
        }

        $kelasList = $queryKelas->get()
            ->sortBy(fn (Kelas $k): int => $k->tingkat ?? 999)
            ->values();

        if ($user->isWali()) {
            $waliKelasIds = $kelasList->pluck('id');
            $totalSiswa = Siswa::whereHas('kelasSiswa', function ($q) use ($waliKelasIds) {
                $q->whereIn('kelas_id', $waliKelasIds);
            })->where('status', 'aktif')->count();
            $totalKelas = $kelasList->count();
        } else {
            $totalSiswa = Siswa::where('status', 'aktif')->count();
            $totalKelas = Kelas::count();
        }

        $totalRaportDicetak = Raport::count();
        $tahunMulai = $tahunAktif?->tahun_mulai ?? (int) date('Y');
        $semesterAktif = strtolower($tahunAktif?->semester ?? 'ganjil');

        // Hitung kelengkapan menyeluruh tiap kelas (Formatif, STS, SAS)
        $rekapKelasOverview = [];
        foreach ($kelasList as $k) {
            $ksList = $k->kelasSiswa;
            $ksIds = $ksList->pluck('id');
            $jumlahSiswa = $ksList->count();
            $mapelIds = $k->mataPelajaran()->pluck('id');
            $jumlahMapel = $mapelIds->count();
            $totalTarget = $jumlahSiswa * $jumlahMapel;

            $raporRows = $totalTarget > 0
                ? NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                    ->whereIn('mapel_id', $mapelIds)
                    ->where('tahun', $tahunMulai)
                    ->where('semester', $semesterAktif)
                    ->get(['kelas_siswa_id', 'mapel_id', 'rata_formatif', 'nilai_uts', 'nilai_uas'])
                : collect();

            $filledFmt = $raporRows->whereNotNull('rata_formatif')->count();
            $filledSts = $raporRows->whereNotNull('nilai_uts')->count();
            $filledSas = $raporRows->whereNotNull('nilai_uas')->count();

            $persenFmt = $totalTarget > 0 ? min(100, (int) round(($filledFmt / $totalTarget) * 100)) : 0;
            $persenSts = $totalTarget > 0 ? min(100, (int) round(($filledSts / $totalTarget) * 100)) : 0;
            $persenSas = $totalTarget > 0 ? min(100, (int) round(($filledSas / $totalTarget) * 100)) : 0;
            $persenTotal = (int) round(($persenFmt + $persenSts + $persenSas) / 3);

            $siswaLengkapSemua = 0;
            if ($jumlahMapel > 0 && $raporRows->isNotEmpty()) {
                $siswaLengkapSemua = $raporRows
                    ->filter(fn ($r): bool => $r->rata_formatif !== null && $r->nilai_uts !== null && $r->nilai_uas !== null)
                    ->groupBy('kelas_siswa_id')
                    ->filter(fn ($rows): bool => $rows->count() >= $jumlahMapel)
                    ->count();
            }

            $rekap = $hitungService->hitungRekapKelas($ksList, 'sts');
            $rekapKelasOverview[] = [
                'kelas' => $k,
                'total_siswa' => $jumlahSiswa,
                'siswa_selesai' => $siswaLengkapSemua,
                'persen_selesai' => $persenTotal,
                'persen_formatif' => $persenFmt,
                'persen_sts' => $persenSts,
                'persen_sas' => $persenSas,
                'rata_rata' => $rekap['rata_rata_kelas_format'],
            ];
        }

        return view('dashboard.index', compact(
            'user',
            'tahunAktif',
            'sekolah',
            'kelasList',
            'totalSiswa',
            'totalKelas',
            'totalRaportDicetak',
            'rekapKelasOverview'
        ));
    }
}
