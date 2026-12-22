<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiRaporMapel;
use App\Models\Raport;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\HitungNilaiService;
use App\Services\SalinRombelSemesterService;

class DashboardController extends Controller
{
    public function index(HitungNilaiService $hitungService, SalinRombelSemesterService $salinService)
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

        $kelasIds = $kelasList->pluck('id');
        $totalKelas = $kelasList->count();

        if ($kelasIds->isNotEmpty()) {
            $totalSiswa = Siswa::whereHas('kelasSiswa', function ($q) use ($kelasIds) {
                $q->whereIn('kelas_id', $kelasIds);
            })->where('status', 'aktif')->count();

            $totalRaportDicetak = Raport::whereHas('kelasSiswa', function ($q) use ($kelasIds) {
                $q->whereIn('kelas_id', $kelasIds);
            })->count();
        } else {
            $totalSiswa = 0;
            $totalRaportDicetak = 0;
        }

        $sumberRombelDefault = ($user->isAdmin() && $tahunAktif && $kelasList->isEmpty())
            ? $salinService->findDefaultSumberUntuk($tahunAktif)
            : null;
        $tahunMulai = $tahunAktif?->tahun_mulai ?? (int) date('Y');
        $semesterAktif = strtolower($tahunAktif?->semester ?? 'ganjil');

        // Hitung kelengkapan menyeluruh tiap kelas (Formatif, STS, SAS)
        $bulanSemester = $semesterAktif === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $rekapKelasOverview = [];
        foreach ($kelasList as $k) {
            $ksList = $k->kelasSiswa;
            $ksIds = $ksList->pluck('id');
            $jumlahSiswa = $ksList->count();
            $mapelIds = $k->mataPelajaran()->pluck('id');
            $jumlahMapel = $mapelIds->count();
            $totalTarget = $jumlahSiswa * $jumlahMapel;

            $fmtPairs = [];
            $stsPairs = [];
            $sasPairs = [];

            if ($totalTarget > 0) {
                $raporRows = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                    ->whereIn('mapel_id', $mapelIds)
                    ->where('tahun', $tahunMulai)
                    ->where('semester', $semesterAktif)
                    ->get(['kelas_siswa_id', 'mapel_id', 'rata_formatif', 'nilai_uts', 'nilai_uas']);

                foreach ($raporRows as $r) {
                    $pairKey = $r->kelas_siswa_id.'_'.$r->mapel_id;
                    if ($r->rata_formatif !== null) {
                        $fmtPairs[$pairKey] = true;
                    }
                    if ($r->nilai_uts !== null) {
                        $stsPairs[$pairKey] = true;
                    }
                    if ($r->nilai_uas !== null) {
                        $sasPairs[$pairKey] = true;
                    }
                }

                // Gabungkan juga dari tabel legacy `nilai` (STS/SAS) jika belum tersinkron ke nilai_rapor_mapel
                $nilaiLegacyRows = Nilai::whereIn('kelas_siswa_id', $ksIds)
                    ->whereIn('mapel_id', $mapelIds)
                    ->whereIn('periode', ['sts', 'sas'])
                    ->whereNotNull('sumatif')
                    ->get(['kelas_siswa_id', 'mapel_id', 'periode']);

                foreach ($nilaiLegacyRows as $nl) {
                    $pairKey = $nl->kelas_siswa_id.'_'.$nl->mapel_id;
                    if ($nl->periode === 'sts') {
                        $stsPairs[$pairKey] = true;
                    } elseif ($nl->periode === 'sas') {
                        $sasPairs[$pairKey] = true;
                    }
                }

                // Gabungkan juga dari `nilai_formatif_bulanan`
                $fmtBulananRows = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
                    ->whereIn('mapel_id', $mapelIds)
                    ->where('tahun', $tahunMulai)
                    ->whereIn('bulan', $bulanSemester)
                    ->where(function ($q) {
                        $q->whereNotNull('nilai')->orWhereNotNull('nilai_praktik');
                    })
                    ->get(['kelas_siswa_id', 'mapel_id']);

                foreach ($fmtBulananRows as $fb) {
                    $fmtPairs[$fb->kelas_siswa_id.'_'.$fb->mapel_id] = true;
                }
            }

            $persenFmt = $totalTarget > 0 ? min(100, (int) round((count($fmtPairs) / $totalTarget) * 100)) : 0;
            $persenSts = $totalTarget > 0 ? min(100, (int) round((count($stsPairs) / $totalTarget) * 100)) : 0;
            $persenSas = $totalTarget > 0 ? min(100, (int) round((count($sasPairs) / $totalTarget) * 100)) : 0;
            $persenTotal = (int) round(($persenFmt + $persenSts + $persenSas) / 3);

            $siswaLengkapSemua = 0;
            if ($jumlahMapel > 0) {
                foreach ($ksIds as $ksId) {
                    $completeMapelCount = 0;
                    foreach ($mapelIds as $mId) {
                        $pk = $ksId.'_'.$mId;
                        if (isset($fmtPairs[$pk], $stsPairs[$pk], $sasPairs[$pk])) {
                            $completeMapelCount++;
                        }
                    }
                    if ($completeMapelCount >= $jumlahMapel) {
                        $siswaLengkapSemua++;
                    }
                }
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

        $totalSiswaTuntas = 0;
        $totalPersenSum = 0;
        $kelasSudahInput = 0;
        $kelasBelumInput = [];

        foreach ($rekapKelasOverview as $item) {
            $totalSiswaTuntas += (int) $item['siswa_selesai'];
            $totalPersenSum += (int) $item['persen_selesai'];
            $isBelum = ((int) $item['persen_formatif'] <= 0 && (int) $item['persen_sts'] <= 0 && (int) $item['persen_sas'] <= 0);
            if ($isBelum) {
                $kelasBelumInput[] = $item['kelas']->nama;
            } else {
                $kelasSudahInput++;
            }
        }

        $jumlahRombelOverview = count($rekapKelasOverview);
        $persenProgresSekolah = $jumlahRombelOverview > 0
            ? (int) round($totalPersenSum / $jumlahRombelOverview)
            : 0;
        $rataSiswaPerKelas = $totalKelas > 0 ? (int) round($totalSiswa / $totalKelas) : 0;

        return view('dashboard.index', compact(
            'user',
            'tahunAktif',
            'sekolah',
            'kelasList',
            'totalSiswa',
            'totalKelas',
            'totalRaportDicetak',
            'rekapKelasOverview',
            'totalSiswaTuntas',
            'persenProgresSekolah',
            'kelasSudahInput',
            'kelasBelumInput',
            'rataSiswaPerKelas',
            'sumberRombelDefault'
        ));
    }
}
