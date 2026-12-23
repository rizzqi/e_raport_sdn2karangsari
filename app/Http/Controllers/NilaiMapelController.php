<?php

namespace App\Http\Controllers;

use App\Models\Ekstrakurikuler;
use App\Models\Kehadiran;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiEkstrakurikuler;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiFormatifHarian;
use App\Models\NilaiPembiasaan;
use App\Models\NilaiRaporMapel;
use App\Models\Pembiasaan;
use App\Models\PenilaianFormatifHarian;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Services\HitungNilaiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NilaiMapelController extends Controller
{
    /**
     * Entry Point Cepat: Tombol "Input Nilai" langsung membuka Nilai Rapor sesuai kelas wali/guru yang login.
     */
    public function redirectInputNilaiUser(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $tahunAktif = TahunAjaran::aktif()->first();
        $kelas = null;

        // 1. Jika user adalah Wali Kelas, hanya arahkan ke kelas binaannya (prioritas tahun ajaran aktif)
        if ($user->isWali()) {
            if ($tahunAktif) {
                $kelas = $user->kelasWali()
                    ->where('tahun_ajaran_id', $tahunAktif->id)
                    ->first();
            }
            if (! $kelas) {
                $kelas = $user->kelasWali()->latest('id')->first();
            }

            if (! $kelas) {
                return redirect()->route('kelas.index')->with('warning', 'Anda belum ditugaskan sebagai wali kelas pada rombel mana pun.');
            }

            return redirect()->route('kelas.input-nilai', $kelas->id);
        }

        // 2. Jika user adalah Guru Mapel, hanya arahkan ke kelas yang memiliki penugasan (via user_id atau nama)
        if ($user->isGuru()) {
            if ($tahunAktif) {
                $kelas = Kelas::with('guruPengampu')
                    ->where('tahun_ajaran_id', $tahunAktif->id)
                    ->orderBy('nama')
                    ->get()
                    ->first(fn (Kelas $k): bool => $user->hasAnyPenugasanInKelas($k));
            }
            if (! $kelas) {
                $kelas = Kelas::with('guruPengampu')
                    ->latest('id')
                    ->get()
                    ->first(fn (Kelas $k): bool => $user->hasAnyPenugasanInKelas($k));
            }

            if (! $kelas) {
                return redirect()->route('kelas.index')->with('warning', 'Anda belum memiliki penugasan kelas untuk menginput nilai.');
            }

            return redirect()->route('kelas.input-nilai', $kelas->id);
        }

        // 3. Jika Admin atau Kepala Sekolah, ambil kelas aktif pertama
        if ($user->isAdmin() || $user->isKepsek()) {
            $query = Kelas::query();
            if ($tahunAktif) {
                $query->where('tahun_ajaran_id', $tahunAktif->id);
            }
            $kelas = $query->orderBy('nama')->first() ?? Kelas::first();
        }

        if (! $kelas) {
            return redirect()->route('kelas.index')->with('warning', 'Belum ada rombel kelas yang terdaftar.');
        }

        return redirect()->route('kelas.input-nilai', $kelas->id);
    }

    /**
     * Entry Point Terpadu: Input Nilai Kelas (Formatif, UTS, Semester, Nilai Rapor Semua Mapel).
     */
    public function inputNilai(Kelas $kelas, Request $request): View
    {
        $this->authorizeAkses($kelas);

        $tab = $request->input('tab', 'mapel');
        $allMapel = $kelas->mataPelajaran();

        $mapelId = $request->input('mapel_id');
        $mapel = null;
        if ($mapelId) {
            $mapel = $allMapel->firstWhere('id', (int) $mapelId);
        }
        if (! $mapel) {
            $mapel = $allMapel->first();
        }

        return $this->index($kelas, $mapel, $request);
    }

    /**
     * Tampilan Utama: Input Nilai Terpadu per Mapel (Formatif, STS, SAS, Nilai Rapor) & Tab Pembiasaan.
     */
    public function index(Kelas $kelas, ?MataPelajaran $mapel, Request $request): View
    {
        $this->authorizeAkses($kelas);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'mapelKkm']);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $tahunAjaran = $kelas->tahunAjaran;

        $semester = $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);

        // Tentukan daftar bulan sesuai semester aktif
        $bulanSemester = $this->getBulanSemester($semester);

        $tab = strtolower((string) $request->input('tab', 'mapel'));
        if ($tab === 'uts') {
            $tab = 'sts';
        } elseif ($tab === 'uas') {
            $tab = 'sas';
        }
        if (! in_array($tab, ['mapel', 'pembiasaan', 'ekstrakurikuler', 'formatif', 'sts', 'sas', 'rapor', 'sekaligus'], true)) {
            $tab = 'mapel';
        }
        $focusKsId = $request->integer('focus_ks') ?: null;

        // Daftar semua mata pelajaran di kelas ini
        $allMapel = $kelas->mataPelajaran();
        if (! $mapel && $allMapel->isNotEmpty()) {
            $mapel = $allMapel->first();
        }

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        // 1. Ambil Nilai Formatif Bulanan (Ulangan & Praktikum Bulanan) + Rata-rata Formatif Harian (Tugas)
        $allFormatif = $mapel ? NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', array_keys($bulanSemester))
            ->get() : collect();

        $harianPerSiswaMap = $mapel
            ? HitungNilaiService::getRataHarianPerBulan(
                $ksIds->all(),
                $kelas->id,
                $mapel->id,
                $tahun,
                array_keys($bulanSemester)
            )
            : [];

        // 2. Ambil Nilai UTS (dari tabel nilai periode 'sts' atau dari nilai_rapor_mapel)
        $nilaiUtsList = $mapel ? Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sts')
            ->get()
            ->keyBy('kelas_siswa_id') : collect();

        // 3. Ambil Nilai UAS / Semester (dari tabel nilai periode 'sas' atau dari nilai_rapor_mapel)
        $nilaiUasList = $mapel ? Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sas')
            ->get()
            ->keyBy('kelas_siswa_id') : collect();

        // 4. Ambil Nilai Rapor & Catatan Mapel yang sudah tersimpan
        $nilaiRaporList = $mapel ? NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id') : collect();

        // Bobot Penilaian
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;

        $kkm = $mapel ? $kelas->getKkmForMapel($mapel) : 75;
        $jenisFormatif = $mapel ? $mapel->getJenisFormatif() : 'reguler';
        $isAgama = $jenisFormatif === 'agama';
        $isPjok = $jenisFormatif === 'pjok';

        // Susun Data Lengkap Per Siswa untuk Tab 1, 2, 3
        $siswaData = [];
        $totalSiswa = $kelasSiswaList->count();
        $countUtsKosong = 0;
        $countUasKosong = 0;
        $isAnyLocked = false;

        foreach ($kelasSiswaList as $ks) {
            $formatifSiswa = $allFormatif->where('kelas_siswa_id', $ks->id)->keyBy('bulan');
            $recRapor = $nilaiRaporList->get($ks->id);

            // Nilai bulanan (Ulangan Bulanan & Praktikum Bulanan) — terpisah dari Tugas Harian
            $bulanNilai = [];
            $bulanPraktik = [];

            foreach ($bulanSemester as $bNum => $bNama) {
                $rec = $formatifSiswa->get($bNum);
                $bulanNilai[$bNum] = ($rec && $rec->nilai !== null) ? (float) $rec->nilai : null;
                $bulanPraktik[$bNum] = ($rec && $rec->nilai_praktik !== null) ? (float) $rec->nilai_praktik : null;
            }

            // Praktik untuk Pendidikan Agama (2 kali: 1 sebelum UTS dan 1 sebelum ujian akhir)
            $valPrak1 = null;
            $valPrak2 = null;
            if ($isAgama) {
                $valPrak1 = ($recRapor && $recRapor->praktik_1 !== null) ? (float) $recRapor->praktik_1 : null;
                $valPrak2 = ($recRapor && $recRapor->praktik_2 !== null) ? (float) $recRapor->praktik_2 : null;
            }

            $harianSiswa = $harianPerSiswaMap[$ks->id] ?? [];

            // Rata-rata formatif gabungan (Ulangan Bulanan + Praktikum Bulanan + Rata-rata Tugas Harian per bulan)
            $hasilFormatif = HitungNilaiService::hitungRataFormatifDariKomponen(
                $bulanNilai,
                $bulanPraktik,
                $harianSiswa,
                array_keys($bulanSemester),
                $isAgama,
                $valPrak1,
                $valPrak2
            );
            $rataFormatif = $hasilFormatif['rata'];
            $formatifCount = $hasilFormatif['count'];

            // UTS
            $recUts = $nilaiUtsList->get($ks->id);
            $valUts = ($recUts && $recUts->sumatif !== null) ? (float) $recUts->sumatif : null;

            // UAS
            $recUas = $nilaiUasList->get($ks->id);
            $valUas = ($recUas && $recUas->sumatif !== null) ? (float) $recUas->sumatif : null;

            // Jika nilai UTS/UAS ada di recRapor tapi belum di Nilai (atau sebaliknya)
            if ($valUts === null && $recRapor && $recRapor->nilai_uts !== null) {
                $valUts = (float) $recRapor->nilai_uts;
            }
            if ($valUas === null && $recRapor && $recRapor->nilai_uas !== null) {
                $valUas = (float) $recRapor->nilai_uas;
            }

            if ($valUts === null) {
                $countUtsKosong++;
            }
            if ($valUas === null) {
                $countUasKosong++;
            }

            // Hitung Nilai Rapor Akhir dengan rumus bobot & pengaman nilai kosong
            $nilaiRapor = $this->hitungNilaiRapor($rataFormatif, $valUts, $valUas, $bobotFormatif, $bobotUts, $bobotUas);
            $predikat = NilaiRaporMapel::hitungPredikat($nilaiRapor);

            $isLocked = $recRapor ? (bool) $recRapor->is_locked : false;
            if ($isLocked) {
                $isAnyLocked = true;
            }

            if ($recRapor && $mapel && ! $isLocked) {
                $recRapor->rata_formatif = $rataFormatif;
                $recRapor->nilai_uts = $valUts;
                $recRapor->nilai_uas = $valUas;
                $recRapor->nilai_rapor = $nilaiRapor;
                $recRapor->predikat = $predikat;
                HitungNilaiService::sinkronkanCatatanOtomatis($recRapor, $mapel, $kelas->fase ?? 'A');
                if ($recRapor->isDirty(['rata_formatif', 'nilai_uts', 'nilai_uas', 'nilai_rapor', 'predikat', 'catatan', 'catatan_manual'])) {
                    $recRapor->save();
                }
            }

            $saranDefault = $mapel ? $this->generateSaranCatatan($mapel->nama, $predikat, $kelas->fase ?? 'A', $nilaiRapor) : '';
            $catatan = $recRapor
                ? ($recRapor->catatan ?? '')
                : ($nilaiRapor !== null ? $saranDefault : '');
            $catatanManual = false;

            $isLengkap = ($bobotFormatif <= 0 || $rataFormatif !== null)
                && ($bobotUts <= 0 || $valUts !== null)
                && ($bobotUas <= 0 || $valUas !== null);

            $siswaData[$ks->id] = [
                'kelasSiswa' => $ks,
                'siswa' => $ks->siswa,
                'bulanNilai' => $bulanNilai,
                'bulanPraktik' => $bulanPraktik,
                'harianPerBulan' => $harianSiswa,
                'formatifCount' => $formatifCount,
                'praktik_1' => $valPrak1,
                'praktik_2' => $valPrak2,
                'rataFormatif' => $rataFormatif,
                'nilaiUts' => $valUts,
                'keteranganUts' => $valUts !== null ? ($valUts >= $kkm ? 'Tuntas' : 'Belum Tuntas') : '-',
                'nilaiUas' => $valUas,
                'keteranganUas' => $valUas !== null ? ($valUas >= $kkm ? 'Tuntas' : 'Belum Tuntas') : '-',
                'nilaiRapor' => $nilaiRapor,
                'predikat' => $predikat,
                'keteranganPredikat' => NilaiRaporMapel::getKeteranganPredikat($predikat),
                'catatan' => $catatan,
                'catatanManual' => $catatanManual,
                'saranDefault' => $saranDefault,
                'isLocked' => $isLocked,
                'isLengkap' => $isLengkap,
                'recRapor' => $recRapor,
            ];
        }

        // =========================================================================
        // DATA TAB 4: NILAI RAPOR (OTOMATIS SEMUA MATA PELAJARAN)
        // =========================================================================
        $activeKelasSiswa = null;
        $prevSiswaId = null;
        $nextSiswaId = null;
        $raporSemuaMapelData = [];
        $totalNilaiRapor = 0;
        $countMapelValid = 0;
        $rataRataNilaiRapor = null;
        $predikatRataRata = null;
        $kehadiranActiveSiswa = null;
        $rekapSekelasRapor = [];

        if ($tab === 'rapor' && $kelasSiswaList->isNotEmpty()) {
            $reqKsId = (int) $request->input('kelas_siswa_id', 0);
            $activeKelasSiswa = $kelasSiswaList->firstWhere('id', $reqKsId) ?? $kelasSiswaList->first();

            $allSiswaIds = $kelasSiswaList->pluck('id')->toArray();
            $currIdx = array_search($activeKelasSiswa->id, $allSiswaIds);
            if ($currIdx !== false) {
                $prevSiswaId = $currIdx > 0 ? $allSiswaIds[$currIdx - 1] : null;
                $nextSiswaId = $currIdx < count($allSiswaIds) - 1 ? $allSiswaIds[$currIdx + 1] : null;
            }

            // Ambil seluruh data formatif, uts, uas, dan rapor untuk siswa aktif
            $formatifStudent = NilaiFormatifBulanan::where('kelas_siswa_id', $activeKelasSiswa->id)
                ->where('tahun', $tahun)
                ->whereIn('bulan', array_keys($bulanSemester))
                ->get()
                ->groupBy('mapel_id');

            $utsStudent = Nilai::where('kelas_siswa_id', $activeKelasSiswa->id)
                ->where('periode', 'sts')
                ->get()
                ->keyBy('mapel_id');

            $uasStudent = Nilai::where('kelas_siswa_id', $activeKelasSiswa->id)
                ->where('periode', 'sas')
                ->get()
                ->keyBy('mapel_id');

            $raporStudent = NilaiRaporMapel::where('kelas_siswa_id', $activeKelasSiswa->id)
                ->where('tahun', $tahun)
                ->where('semester', $semester)
                ->get()
                ->keyBy('mapel_id');

            foreach ($allMapel as $m) {
                $kkmM = $kelas->getKkmForMapel($m);

                // Rata-rata formatif gabungan (prioritas dari rapor yang tersinkron, fallback bulanan)
                $fList = $formatifStudent->get($m->id, collect());
                $fFilled = $fList->whereNotNull('nilai')->pluck('nilai')->map(fn ($v) => (float) $v);
                $recRap = $raporStudent->get($m->id);
                $rataF = ($recRap && $recRap->rata_formatif !== null)
                    ? (float) $recRap->rata_formatif
                    : ($fFilled->isNotEmpty() ? round($fFilled->avg(), 1) : null);

                // UTS & UAS
                $recU = $utsStudent->get($m->id);
                $valU = ($recU && $recU->sumatif !== null) ? (float) $recU->sumatif : null;

                $recA = $uasStudent->get($m->id);
                $valA = ($recA && $recA->sumatif !== null) ? (float) $recA->sumatif : null;
                if ($valU === null && $recRap && $recRap->nilai_uts !== null) {
                    $valU = (float) $recRap->nilai_uts;
                }
                if ($valA === null && $recRap && $recRap->nilai_uas !== null) {
                    $valA = (float) $recRap->nilai_uas;
                }

                $nRap = $this->hitungNilaiRapor($rataF, $valU, $valA, $bobotFormatif, $bobotUts, $bobotUas);
                $pred = NilaiRaporMapel::hitungPredikat($nRap);
                $saran = $this->generateSaranCatatan($m->nama, $pred, $kelas->fase ?? 'A', $nRap);
                $cat = $recRap && ! empty(trim((string) $recRap->catatan))
                    ? $recRap->catatan
                    : ($nRap !== null ? $saran : '');
                $catManual = false;
                $isLok = $recRap ? (bool) $recRap->is_locked : false;

                if ($nRap !== null) {
                    $totalNilaiRapor += $nRap;
                    $countMapelValid++;
                }

                $raporSemuaMapelData[$m->id] = [
                    'mapel' => $m,
                    'kkm' => $kkmM,
                    'rataFormatif' => $rataF,
                    'nilaiUts' => $valU,
                    'nilaiUas' => $valA,
                    'nilaiRapor' => $nRap,
                    'predikat' => $pred,
                    'keteranganPredikat' => NilaiRaporMapel::getKeteranganPredikat($pred),
                    'catatan' => $cat,
                    'catatanManual' => $catManual,
                    'saranDefault' => $saran,
                    'isLocked' => $isLok,
                ];
            }

            $rataRataNilaiRapor = $countMapelValid > 0 ? round($totalNilaiRapor / $countMapelValid, 1) : null;
            $predikatRataRata = NilaiRaporMapel::hitungPredikat($rataRataNilaiRapor);

            // Kehadiran Siswa (terpadu lintas STS/SAS)
            $kehadiranActiveSiswa = HitungNilaiService::getKehadiranKelasMap([$activeKelasSiswa->id])
                ->get($activeKelasSiswa->id)
                ?? new Kehadiran([
                    'kelas_siswa_id' => $activeKelasSiswa->id,
                    'sakit' => 0,
                    'izin' => 0,
                    'alpa' => 0,
                ]);

            // Rekap Leger Sekelas (Semua Siswa x Semua Mapel)
            $allRaporKelas = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                ->where('tahun', $tahun)
                ->where('semester', $semester)
                ->get()
                ->groupBy('kelas_siswa_id');

            foreach ($kelasSiswaList as $ksItem) {
                $mapelScores = [];
                $totScore = 0;
                $totValid = 0;
                $ksRapors = $allRaporKelas->get($ksItem->id, collect())->keyBy('mapel_id');

                foreach ($allMapel as $m) {
                    $rap = $ksRapors->get($m->id);
                    $sc = ($rap && $rap->nilai_rapor !== null) ? (float) $rap->nilai_rapor : null;
                    $mapelScores[$m->id] = $sc;
                    if ($sc !== null) {
                        $totScore += $sc;
                        $totValid++;
                    }
                }

                $avgScore = $totValid > 0 ? round($totScore / $totValid, 1) : null;
                $rekapSekelasRapor[$ksItem->id] = [
                    'kelasSiswa' => $ksItem,
                    'scores' => $mapelScores,
                    'total' => $totScore,
                    'rataRata' => $avgScore,
                    'predikat' => NilaiRaporMapel::hitungPredikat($avgScore),
                ];
            }
        }

        // Cari data Guru Pengampu jika ada
        $guruPengampu = $mapel ? $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id) : null;

        $harianCountPerBulan = $mapel ? PenilaianFormatifHarian::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', array_keys($bulanSemester))
            ->groupBy('bulan')
            ->selectRaw('bulan, count(*) as total')
            ->pluck('total', 'bulan') : collect();

        // Progres Pengisian per Mata Pelajaran (Disesuaikan dengan Tab Aktif: Formatif / STS / SAS / Rapor)
        $progressMapelQuery = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('tahun', $tahun)
            ->where('semester', $semester);

        if ($tab === 'formatif') {
            $progressMapelQuery->whereNotNull('rata_formatif');
        } elseif ($tab === 'sts') {
            $progressMapelQuery->whereNotNull('nilai_uts');
        } elseif ($tab === 'sas') {
            $progressMapelQuery->whereNotNull('nilai_uas');
        } else {
            // Tab Rapor atau umum: nilai rapor akhir yang sudah lengkap/terhitung
            $progressMapelQuery->whereNotNull('nilai_rapor');
        }

        $progressMapel = $progressMapelQuery
            ->selectRaw('mapel_id, count(DISTINCT kelas_siswa_id) as total')
            ->groupBy('mapel_id')
            ->pluck('total', 'mapel_id');

        // Daftar kelas untuk pemilih ganti kelas cepat (Admin / Kepala Sekolah / Guru Mapel)
        $user = auth()->user();
        $queryKelas = Kelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id);
        if ($user && $user->isWali()) {
            $queryKelas->where('wali_id', $user->id);
        } elseif ($user && $user->isGuru()) {
            $queryKelas->with('guruPengampu');
        }
        $kelasList = $queryKelas->get();
        if ($user && $user->isGuru()) {
            $kelasList = $kelasList->filter(fn (Kelas $k): bool => $user->hasAnyPenugasanInKelas($k));
        }
        $kelasList = $kelasList->sortBy(function (Kelas $k): int {
            return $k->tingkat ?? 999;
        })->values();

        // Data Tab Pembiasaan & Kehadiran (SIA) — Terpadu 1 Input (tanpa pemisahan STS/SAS)
        $periodeSia = $semester === 'genap' ? 'sas' : 'sts';
        $pembiasaans = Pembiasaan::aktif()->orderBy('urutan')->get();
        $kehadiranList = HitungNilaiService::getKehadiranKelasMap($ksIds);
        $nilaiPemGroup = HitungNilaiService::getPembiasaanKelasMap($ksIds);
        $countPembiasaan = NilaiPembiasaan::whereIn('kelas_siswa_id', $ksIds)
            ->distinct('kelas_siswa_id')
            ->count('kelas_siswa_id');

        // Data Tab Ekstrakurikuler — Terpadu 1 Input (tanpa pemisahan STS/SAS)
        $periodeEkskul = $periodeSia;
        $ekskulList = Ekstrakurikuler::aktif()->orderBy('urutan')->get();
        $nilaiEkskulMap = HitungNilaiService::getEkstrakurikulerRawMap($ksIds);
        $countEkskulSiswa = NilaiEkstrakurikuler::whereIn('kelas_siswa_id', $ksIds)
            ->distinct('kelas_siswa_id')
            ->count('kelas_siswa_id');

        // Hitung kelengkapan nilai siswa pada mapel aktif
        $countLengkap = 0;
        $countBelumLengkap = 0;
        $countFormatifFilled = 0;
        $countStsFilled = 0;
        $countSasFilled = 0;
        foreach ($siswaData as $sd) {
            if ($sd['rataFormatif'] !== null) {
                $countFormatifFilled++;
            }
            if ($sd['nilaiUts'] !== null) {
                $countStsFilled++;
            }
            if ($sd['nilaiUas'] !== null) {
                $countSasFilled++;
            }
            if ($sd['isLengkap']) {
                $countLengkap++;
            } else {
                $countBelumLengkap++;
            }
        }

        return view('kelas.mapel.nilai', compact(
            'kelas',
            'mapel',
            'allMapel',
            'sekolah',
            'tahunAjaran',
            'semester',
            'tahun',
            'bulanSemester',
            'tab',
            'focusKsId',
            'kelasSiswaList',
            'siswaData',
            'kkm',
            'bobotFormatif',
            'bobotUts',
            'bobotUas',
            'countUtsKosong',
            'countUasKosong',
            'countFormatifFilled',
            'countStsFilled',
            'countSasFilled',
            'isAnyLocked',
            'guruPengampu',
            'activeKelasSiswa',
            'raporSemuaMapelData',
            'totalNilaiRapor',
            'rataRataNilaiRapor',
            'predikatRataRata',
            'kehadiranActiveSiswa',
            'prevSiswaId',
            'nextSiswaId',
            'rekapSekelasRapor',
            'jenisFormatif',
            'isAgama',
            'isPjok',
            'harianCountPerBulan',
            'totalSiswa',
            'progressMapel',
            'kelasList',
            'pembiasaans',
            'periodeSia',
            'kehadiranList',
            'nilaiPemGroup',
            'countPembiasaan',
            'ekskulList',
            'periodeEkskul',
            'nilaiEkskulMap',
            'countEkskulSiswa',
            'countLengkap',
            'countBelumLengkap'
        ));
    }

    /**
     * Simpan Nilai Terpadu: Formatif (40%), STS (30%), SAS (30%), Nilai Rapor & Predikat.
     */
    public function simpanTerpadu(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $stsData = $request->input('sts', []);
        $sasData = $request->input('sas', []);
        $catatanData = $request->input('catatan', []);

        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;

        $bulanSemester = $this->getBulanSemester($semester);
        $allKsIds = $kelas->kelasSiswa()->pluck('id');

        // Ambil data nilai formatif bulanan & harian yang ada
        $bulanKeys = array_keys($bulanSemester);
        $allFormatif = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanKeys)
            ->get()
            ->groupBy('kelas_siswa_id');

        $harianPerSiswaMap = HitungNilaiService::getRataHarianPerBulan(
            $allKsIds->map(fn ($id): int => (int) $id)->all(),
            $kelas->id,
            $mapel->id,
            $tahun,
            $bulanKeys
        );

        $isAgama = $mapel->getJenisFormatif() === 'agama';
        $fase = $kelas->fase ?? 'A';

        DB::transaction(function () use (
            $allKsIds,
            $stsData,
            $sasData,
            $catatanData,
            $allFormatif,
            $harianPerSiswaMap,
            $bulanKeys,
            $mapel,
            $tahun,
            $semester,
            $bobotFormatif,
            $bobotUts,
            $bobotUas,
            $isAgama,
            $fase
        ) {
            foreach ($allKsIds as $ksId) {
                $fByBulan = $allFormatif->get($ksId, collect())->keyBy('bulan');

                $rapor = NilaiRaporMapel::firstOrNew([
                    'kelas_siswa_id' => $ksId,
                    'mapel_id' => $mapel->id,
                    'tahun' => $tahun,
                    'semester' => $semester,
                ]);

                if ($rapor->is_locked) {
                    continue;
                }

                $bulanNilai = [];
                $bulanPraktik = [];
                foreach ($bulanKeys as $bNum) {
                    $fRec = $fByBulan->get($bNum);
                    $bulanNilai[$bNum] = ($fRec && $fRec->nilai !== null) ? (float) $fRec->nilai : null;
                    $bulanPraktik[$bNum] = ($fRec && $fRec->nilai_praktik !== null) ? (float) $fRec->nilai_praktik : null;
                }

                $hasilFormatif = HitungNilaiService::hitungRataFormatifDariKomponen(
                    $bulanNilai,
                    $bulanPraktik,
                    $harianPerSiswaMap[$ksId] ?? [],
                    $bulanKeys,
                    $isAgama,
                    $rapor->praktik_1 !== null ? (float) $rapor->praktik_1 : null,
                    $rapor->praktik_2 !== null ? (float) $rapor->praktik_2 : null
                );
                $rataFormatif = $hasilFormatif['rata'];

                // Parse STS (UTS)
                $rawSts = $stsData[$ksId] ?? null;
                $valSts = null;
                if ($rawSts !== null && trim((string) $rawSts) !== '') {
                    $valSts = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawSts))));
                    Nilai::updateOrCreate([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'periode' => 'sts',
                    ], [
                        'sumatif' => $valSts,
                    ]);
                } else {
                    Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sts')
                        ->update(['sumatif' => null]);
                }

                // Parse SAS (UAS)
                $rawSas = $sasData[$ksId] ?? null;
                $valSas = null;
                if ($rawSas !== null && trim((string) $rawSas) !== '') {
                    $valSas = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawSas))));
                    Nilai::updateOrCreate([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'periode' => 'sas',
                    ], [
                        'sumatif' => $valSas,
                    ]);
                } else {
                    Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sas')
                        ->update(['sumatif' => null]);
                }

                // Hitung Nilai Rapor & Predikat
                $nilaiRapor = $this->hitungNilaiRapor(
                    $rataFormatif,
                    $valSts,
                    $valSas,
                    $bobotFormatif,
                    $bobotUts,
                    $bobotUas
                );
                $predikat = NilaiRaporMapel::hitungPredikat($nilaiRapor);

                $rapor->rata_formatif = $rataFormatif;
                $rapor->nilai_uts = $valSts;
                $rapor->nilai_uas = $valSas;
                $rapor->nilai_rapor = $nilaiRapor;
                $rapor->predikat = $predikat;
                if (isset($catatanData[$ksId]) && trim((string) $catatanData[$ksId]) !== '') {
                    $this->terapkanCatatanKeRapor($rapor, $mapel, $fase, (string) $catatanData[$ksId]);
                } else {
                    HitungNilaiService::sinkronkanCatatanOtomatis($rapor, $mapel, $fase);
                }
                $rapor->save();
            }
        });

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'mapel',
            'tahun' => $tahun,
        ])->with('success', 'Nilai STS, SAS, dan Nilai Rapor untuk '.$mapel->nama.' berhasil disimpan.');
    }

    /**
     * AJAX Endpoint: Simpan atau Reset Catatan Guru per Siswa.
     */
    public function simpanCatatanAjax(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'kelas_siswa_id' => ['required', 'integer'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['nullable', 'in:ganjil,genap'],
            'reset_otomatis' => ['nullable', 'boolean'],
        ]);

        $ksId = (int) $validated['kelas_siswa_id'];
        abort_unless($kelas->kelasSiswa()->where('id', $ksId)->exists(), 404);

        $kelas->loadMissing('tahunAjaran');
        $semester = isset($validated['semester']) && $validated['semester'] !== ''
            ? strtolower((string) $validated['semester'])
            : $kelas->semesterDefault();
        $tahun = (int) ($validated['tahun'] ?? $kelas->tahunKalenderDefault($semester));
        $resetOtomatis = $request->boolean('reset_otomatis');

        $rapor = NilaiRaporMapel::firstOrNew([
            'kelas_siswa_id' => $ksId,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ]);

        if ($rapor->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Nilai rapor terkunci dan tidak dapat diubah.',
            ], 403);
        }

        $this->terapkanCatatanKeRapor(
            $rapor,
            $mapel,
            $kelas->fase ?? 'A',
            (string) ($validated['catatan'] ?? ''),
            $resetOtomatis
        );
        $rapor->save();

        return response()->json([
            'success' => true,
            'message' => $resetOtomatis
                ? 'Catatan dikembalikan ke otomatis sesuai predikat.'
                : 'Catatan capaian kompetensi berhasil disimpan!',
            'catatan' => $rapor->catatan ?? '',
            'catatan_manual' => (bool) $rapor->catatan_manual,
            'nilai_rapor' => $rapor->nilai_rapor !== null ? HitungNilaiService::formatAngka((float) $rapor->nilai_rapor) : null,
            'predikat' => $rapor->predikat,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * AJAX Autosave Endpoint: Simpan per sel untuk STS, SAS, atau Formatif Bulanan/Praktikum
     * lalu hitung ulang Nilai Rapor, Predikat, dan Catatan Guru Otomatis satu arah.
     */
    public function autosaveKomponen(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        if ($request->has('nilai')) {
            $raw = $request->input('nilai');
            $trimmed = $raw !== null ? trim((string) $raw) : '';
            $request->merge([
                'nilai' => $trimmed === '' ? null : str_replace(',', '.', $trimmed),
            ]);
        }

        $validated = $request->validate([
            'mode' => ['required', 'in:sts,sas,formatif'],
            'kelas_siswa_id' => ['required', 'integer'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['nullable', 'in:ganjil,genap'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'jenis' => ['nullable', 'in:teori,praktik,praktik_1,praktik_2'],
            'nilai' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'nilai.numeric' => 'Nilai harus berupa angka.',
            'nilai.min' => 'Nilai minimal adalah 0.',
            'nilai.max' => 'Nilai maksimal adalah 100.',
        ]);

        $ksId = (int) $validated['kelas_siswa_id'];
        abort_unless($kelas->kelasSiswa()->where('id', $ksId)->exists(), 404);

        $kelas->loadMissing('tahunAjaran');
        $mode = $validated['mode'];
        $semester = isset($validated['semester']) && $validated['semester'] !== ''
            ? strtolower((string) $validated['semester'])
            : $kelas->semesterDefault();
        $tahun = (int) ($validated['tahun'] ?? $kelas->tahunKalenderDefault($semester));
        $val = isset($validated['nilai']) && $validated['nilai'] !== null ? round((float) $validated['nilai'], 1) : null;

        $raporCek = NilaiRaporMapel::where('kelas_siswa_id', $ksId)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->first();

        if ($raporCek && $raporCek->is_locked) {
            return response()->json([
                'success' => false,
                'message' => 'Nilai rapor terkunci dan tidak dapat diubah.',
            ], 403);
        }

        if ($mode === 'sts' || $mode === 'sas') {
            $this->simpanSumatifKomponen($kelas, $mapel, $tahun, $semester, $mode, [$ksId => $val]);
        } else {
            $jenis = $validated['jenis'] ?? 'teori';
            $bulan = (int) ($validated['bulan'] ?? 0);
            $bulanSemester = $this->getBulanSemester($semester);

            if (($jenis === 'teori' || $jenis === 'praktik') && ! array_key_exists($bulan, $bulanSemester)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bulan tidak valid untuk semester aktif.',
                ], 422);
            }

            DB::transaction(function () use ($mapel, $ksId, $tahun, $semester, $jenis, $val, $bulan) {
                if ($jenis === 'praktik_1' || $jenis === 'praktik_2') {
                    $rapor = NilaiRaporMapel::firstOrNew([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'semester' => $semester,
                    ]);
                    if ($jenis === 'praktik_1') {
                        $rapor->praktik_1 = $val;
                    } else {
                        $rapor->praktik_2 = $val;
                    }
                    $rapor->save();
                } else {
                    $formatif = NilaiFormatifBulanan::firstOrNew([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'bulan' => $bulan,
                    ]);

                    if ($jenis === 'praktik') {
                        $formatif->nilai_praktik = $val;
                    } else {
                        $formatif->nilai = $val;
                    }
                    $formatif->save();
                }

                HitungNilaiService::syncFormatifToRaporMapel($ksId, $mapel, $tahun, $semester);
            });
        }

        $rapor = NilaiRaporMapel::where('kelas_siswa_id', $ksId)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->first();

        return response()->json([
            'success' => true,
            'message' => 'Tersimpan otomatis',
            'rata_formatif' => $rapor && $rapor->rata_formatif !== null ? HitungNilaiService::formatAngka((float) $rapor->rata_formatif) : '-',
            'nilai_uts' => $rapor?->nilai_uts,
            'nilai_uas' => $rapor?->nilai_uas,
            'nilai_rapor' => $rapor && $rapor->nilai_rapor !== null ? HitungNilaiService::formatAngka((float) $rapor->nilai_rapor) : null,
            'predikat' => $rapor?->predikat,
            'catatan' => $rapor?->catatan,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * AJAX Autosave Endpoint: Simpan per sel atau batch untuk Tab Pembiasaan & Kehadiran (SIA).
     */
    public function autosavePembiasaan(Kelas $kelas, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'periode' => ['nullable', 'in:sts,sas'],
                'items' => ['required', 'array', 'min:1', 'max:500'],
                'items.*.kelas_siswa_id' => ['required', 'integer'],
                'items.*.field' => ['required', 'in:sakit,izin,alpa,pembiasaan'],
                'items.*.pembiasaan_id' => ['nullable', 'integer'],
                'items.*.value' => ['required'],
            ]);

            $validKsIds = $kelas->kelasSiswa()->pluck('id')->all();
            $validPembiasaanIds = Pembiasaan::pluck('id')->all();
            $validPredikats = ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'];

            foreach ($validated['items'] as $item) {
                if (! in_array((int) $item['kelas_siswa_id'], $validKsIds, true)) {
                    abort(404);
                }

                if ($item['field'] === 'pembiasaan') {
                    if (! in_array((int) ($item['pembiasaan_id'] ?? 0), $validPembiasaanIds, true)) {
                        abort(404);
                    }
                    if (! in_array((string) $item['value'], $validPredikats, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Predikat pembiasaan tidak valid.',
                        ], 422);
                    }
                }
            }

            DB::transaction(function () use ($validated): void {
                $kehadiranUpdates = [];

                foreach ($validated['items'] as $item) {
                    $ksId = (int) $item['kelas_siswa_id'];
                    $field = $item['field'];

                    if ($field === 'pembiasaan') {
                        HitungNilaiService::simpanPembiasaanTerpadu(
                            $ksId,
                            (int) $item['pembiasaan_id'],
                            (string) $item['value']
                        );
                    } else {
                        $kehadiranUpdates[$ksId][$field] = max(0, (int) $item['value']);
                    }
                }

                if (! empty($kehadiranUpdates)) {
                    $existingMap = HitungNilaiService::getKehadiranKelasMap(array_keys($kehadiranUpdates));
                    foreach ($kehadiranUpdates as $ksId => $fields) {
                        $existing = $existingMap->get($ksId);
                        $sakit = $fields['sakit'] ?? ($existing ? (int) $existing->sakit : 0);
                        $izin = $fields['izin'] ?? ($existing ? (int) $existing->izin : 0);
                        $alpa = $fields['alpa'] ?? ($existing ? (int) $existing->alpa : 0);
                        HitungNilaiService::simpanKehadiranTerpadu($ksId, $sakit, $izin, $alpa);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Tersimpan otomatis',
                'saved_count' => count($validated['items']),
                'saved_at' => now()->format('H:i:s'),
            ]);
        }

        $validated = $request->validate([
            'kelas_siswa_id' => ['required', 'integer'],
            'periode' => ['nullable', 'in:sts,sas'],
            'field' => ['required', 'in:sakit,izin,alpa,pembiasaan'],
            'pembiasaan_id' => ['nullable', 'integer'],
            'value' => ['required'],
        ]);

        $ksId = (int) $validated['kelas_siswa_id'];
        abort_unless($kelas->kelasSiswa()->where('id', $ksId)->exists(), 404);

        $field = $validated['field'];

        if ($field === 'pembiasaan') {
            $pembiasaanId = (int) ($validated['pembiasaan_id'] ?? 0);
            abort_unless(Pembiasaan::where('id', $pembiasaanId)->exists(), 404);

            $predikat = (string) $validated['value'];
            if (! in_array($predikat, ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Bimbingan'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Predikat pembiasaan tidak valid.',
                ], 422);
            }

            HitungNilaiService::simpanPembiasaanTerpadu($ksId, $pembiasaanId, $predikat);
        } else {
            HitungNilaiService::simpanKehadiranFieldTerpadu($ksId, $field, max(0, (int) $validated['value']));
        }

        return response()->json([
            'success' => true,
            'message' => 'Tersimpan otomatis',
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Pintasan URL terpadu untuk membuka Tab Ekstrakurikuler secara langsung.
     */
    public function ekstrakurikuler(Request $request, Kelas $kelas): View|RedirectResponse
    {
        $this->authorizeAkses($kelas);

        $defaultMapel = MataPelajaran::forKelas($kelas)->first()
            ?? MataPelajaran::aktif()->first();

        if (! $defaultMapel) {
            return redirect()
                ->route('kelas.show', $kelas->id)
                ->with('error', 'Silakan aktifkan minimal satu mata pelajaran terlebih dahulu sebelum mengelola nilai.');
        }

        $request->merge(['tab' => 'ekstrakurikuler']);

        return $this->index($kelas, $defaultMapel, $request);
    }

    /**
     * Simpan Nilai Ekstrakurikuler sekelas secara terpadu (1 input berlaku untuk seluruh raport semester ini).
     */
    public function simpanEkstrakurikuler(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'periode' => ['nullable', 'in:sts,sas'],
            'tahun' => ['nullable', 'integer'],
            'ekskul' => ['nullable', 'array'],
            'ekskul.*.*' => ['nullable', 'array'],
            'ekskul.*.*.predikat' => ['nullable', 'string', 'in:Sangat Baik,Baik,Cukup,Perlu Bimbingan'],
            'ekskul.*.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $kelas->loadMissing('tahunAjaran');
        $semester = $kelas->semesterDefault();
        $tahun = (int) ($validated['tahun'] ?? $kelas->tahunKalenderDefault($semester));
        $validKsIds = KelasSiswa::where('kelas_id', $kelas->id)->pluck('id')->all();
        $validEkskulIds = Ekstrakurikuler::pluck('id')->all();
        $ekskulInput = $request->input('ekskul', []);

        DB::transaction(function () use ($ekskulInput, $validKsIds, $validEkskulIds): void {
            foreach ($ekskulInput as $ksId => $items) {
                $ksId = (int) $ksId;
                if (! in_array($ksId, $validKsIds, true) || ! is_array($items)) {
                    continue;
                }

                foreach ($items as $ekskulId => $row) {
                    $ekskulId = (int) $ekskulId;
                    if (! in_array($ekskulId, $validEkskulIds, true) || ! is_array($row)) {
                        continue;
                    }

                    $predikat = trim((string) ($row['predikat'] ?? ''));
                    $keterangan = trim((string) ($row['keterangan'] ?? ''));

                    HitungNilaiService::simpanEkstrakurikulerTerpadu($ksId, $ekskulId, $predikat, $keterangan);
                }
            }
        });

        return redirect()
            ->route('kelas.ekstrakurikuler.index', [
                'kelas' => $kelas->id,
                'tahun' => $tahun,
            ])
            ->with('success', 'Data nilai ekstrakurikuler berhasil disimpan.');
    }

    /**
     * Autosave real-time satu sel predikat & keterangan ekstrakurikuler siswa (terpadu lintas STS/SAS).
     */
    public function autosaveEkstrakurikuler(
        Request $request,
        Kelas $kelas,
        HitungNilaiService $hitungNilaiService
    ): JsonResponse {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'kelas_siswa_id' => ['required', 'integer'],
            'ekstrakurikuler_id' => ['required', 'integer', 'exists:ekstrakurikuler,id'],
            'periode' => ['nullable', 'in:sts,sas'],
            'predikat' => ['nullable', 'string', 'in:Sangat Baik,Baik,Cukup,Perlu Bimbingan'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $ksId = (int) $validated['kelas_siswa_id'];
        $ekskulId = (int) $validated['ekstrakurikuler_id'];

        $belongsToKelas = KelasSiswa::where('id', $ksId)
            ->where('kelas_id', $kelas->id)
            ->exists();

        if (! $belongsToKelas) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa tidak terdaftar di kelas ini.',
            ], 403);
        }

        $predikat = trim((string) ($validated['predikat'] ?? ''));
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));

        $isSaved = HitungNilaiService::simpanEkstrakurikulerTerpadu($ksId, $ekskulId, $predikat, $keterangan);

        if (! $isSaved) {
            return response()->json([
                'success' => true,
                'status' => 'deleted',
                'message' => 'Kepesertaan ekstrakurikuler dihapus',
                'generated_keterangan' => null,
                'saved_at' => now()->format('H:i:s'),
            ]);
        }

        $ekskul = Ekstrakurikuler::findOrFail($ekskulId);

        return response()->json([
            'success' => true,
            'status' => 'saved',
            'message' => 'Tersimpan otomatis',
            'generated_keterangan' => $hitungNilaiService->generateDeskripsiEkstrakurikuler($ekskul->nama, $predikat),
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Lembar 1: Simpan Nilai Formatif Bulanan Sekelas.
     */
    public function simpanFormatif(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $formatifData = $request->input('formatif', []);
        $praktikData = $request->input('praktik', []); // Khusus PJOK (formatif & praktikum setiap bulan)
        $praktik1Data = $request->input('praktik_1', []); // Khusus Agama (Pra-UTS)
        $praktik2Data = $request->input('praktik_2', []); // Khusus Agama (Pra-UAS)

        $jenisFormatif = $mapel->getJenisFormatif();
        $isAgama = $jenisFormatif === 'agama';
        $isPjok = $jenisFormatif === 'pjok';

        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;

        $bulanSemester = $this->getBulanSemester($semester);
        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        $fase = $kelas->fase ?? 'A';

        DB::transaction(function () use (
            $allKsIds,
            $formatifData,
            $praktikData,
            $praktik1Data,
            $praktik2Data,
            $bulanSemester,
            $isAgama,
            $mapel,
            $tahun,
            $semester

        ) {
            foreach ($allKsIds as $ksId) {
                $bulans = $formatifData[$ksId] ?? [];
                $prakBulans = $praktikData[$ksId] ?? [];

                foreach ($bulanSemester as $bNum => $bNama) {
                    $rawVal = $bulans[$bNum] ?? null;
                    $val = null;
                    if ($rawVal !== null && trim((string) $rawVal) !== '') {
                        $val = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawVal))));
                    }

                    $valPrak = null;
                    $rawPrak = $prakBulans[$bNum] ?? null;
                    if ($rawPrak !== null && trim((string) $rawPrak) !== '') {
                        $valPrak = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawPrak))));
                    }

                    NilaiFormatifBulanan::updateOrCreate([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'bulan' => $bNum,
                    ], [
                        'nilai' => $val,
                        'nilai_praktik' => $valPrak,
                    ]);
                }

                // Praktik 1 & 2 untuk Pendidikan Agama
                $valPrak1 = null;
                $valPrak2 = null;
                if ($isAgama) {
                    $rawPrak1 = $praktik1Data[$ksId] ?? null;
                    if ($rawPrak1 !== null && trim((string) $rawPrak1) !== '') {
                        $valPrak1 = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawPrak1))));
                    }
                    $rawPrak2 = $praktik2Data[$ksId] ?? null;
                    if ($rawPrak2 !== null && trim((string) $rawPrak2) !== '') {
                        $valPrak2 = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawPrak2))));
                    }
                }

                // Sinkronisasi ke NilaiRaporMapel (gabungkan Ulangan Bulanan + Tugas Harian)
                $rapor = NilaiRaporMapel::firstOrNew([
                    'kelas_siswa_id' => $ksId,
                    'mapel_id' => $mapel->id,
                    'tahun' => $tahun,
                    'semester' => $semester,
                ]);

                if (! $rapor->is_locked) {
                    $utsDariTabel = $rapor->nilai_uts ?? Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sts')
                        ->value('sumatif');
                    $uasDariTabel = $rapor->nilai_uas ?? Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sas')
                        ->value('sumatif');

                    $rapor->nilai_uts = $utsDariTabel !== null ? (float) $utsDariTabel : null;
                    $rapor->nilai_uas = $uasDariTabel !== null ? (float) $uasDariTabel : null;
                    if ($isAgama) {
                        $rapor->praktik_1 = $valPrak1;
                        $rapor->praktik_2 = $valPrak2;
                    }
                    $rapor->save();

                    HitungNilaiService::syncFormatifToRaporMapel($ksId, $mapel, $tahun, $semester);
                }
            }
        });

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'formatif',
            'tahun' => $tahun,
        ])->with('success', 'Nilai Formatif Bulanan untuk '.$mapel->nama.' berhasil disimpan dan rata-rata otomatis diperbarui.');
    }

    /**
     * AJAX Bulk Action: Isi Nilai Seragam (1 kelas / per siswa) pada Formatif Bulanan
     * dengan opsi menyalin langsung ke Formatif Harian, semua bulan semester, STS, dan SAS.
     */
    public function isiSeragamFormatif(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        if ($request->has('nilai')) {
            $raw = $request->input('nilai');
            $trimmed = $raw !== null ? trim((string) $raw) : '';
            $request->merge([
                'nilai' => $trimmed === '' ? null : str_replace(',', '.', $trimmed),
            ]);
        }

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'in:ganjil,genap'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'komponen' => ['required', 'in:teori,praktik,keduanya'],
            'nilai' => ['required', 'numeric', 'min:0', 'max:100'],
            'mode' => ['required', 'in:kosong_saja,timpa'],
            'siswa_ids' => ['nullable', 'array'],
            'siswa_ids.*' => ['integer'],
            'semua_bulan' => ['nullable', 'boolean'],
            'target_bulan' => ['nullable', 'array'],
            'target_bulan.*' => ['integer', 'min:1', 'max:12'],
            'isi_bulanan' => ['nullable', 'boolean'],
            'isi_harian' => ['nullable', 'boolean'],
            'isi_sts' => ['nullable', 'boolean'],
            'isi_sas' => ['nullable', 'boolean'],
        ], [
            'nilai.required' => 'Masukkan nilai seragam (0–100) terlebih dahulu.',
            'nilai.numeric' => 'Nilai harus berupa angka.',
            'nilai.min' => 'Nilai minimal adalah 0.',
            'nilai.max' => 'Nilai maksimal adalah 100.',
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = strtolower($validated['semester']);
        $bulan = (int) $validated['bulan'];
        $komponen = $validated['komponen'];
        $nilai = round((float) $validated['nilai'], 1);
        $mode = $validated['mode'];

        $bulanSemester = $this->getBulanSemester($semester);
        if (! array_key_exists($bulan, $bulanSemester)) {
            return response()->json([
                'success' => false,
                'message' => 'Bulan yang dipilih tidak sesuai dengan semester aktif.',
            ], 422);
        }

        $isiBulanan = $request->has('isi_bulanan') ? (bool) $validated['isi_bulanan'] : true;
        $isiHarian = (bool) ($validated['isi_harian'] ?? false);
        $isiSts = (bool) ($validated['isi_sts'] ?? false);
        $isiSas = (bool) ($validated['isi_sas'] ?? false);

        if (! $isiBulanan && ! $isiHarian && ! $isiSts && ! $isiSas) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu komponen tujuan (Harian, Bulanan, STS, atau SAS).',
            ], 422);
        }

        if (! empty($validated['target_bulan'])) {
            $targetBulan = collect($validated['target_bulan'])
                ->map(fn ($b): int => (int) $b)
                ->filter(fn (int $b): bool => array_key_exists($b, $bulanSemester))
                ->unique()
                ->values()
                ->all();
        } elseif ((bool) ($validated['semua_bulan'] ?? false)) {
            $targetBulan = array_keys($bulanSemester);
        } else {
            $targetBulan = [$bulan];
        }

        if (($isiBulanan || $isiHarian) && empty($targetBulan)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu bulan tujuan yang valid untuk semester aktif.',
            ], 422);
        }

        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        if ($allKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada siswa terdaftar di kelas ini.',
            ], 422);
        }

        $lockedKsIds = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->where('is_locked', true)
            ->pluck('kelas_siswa_id')
            ->all();

        $unlockedKsIds = $allKsIds->reject(fn ($id): bool => in_array($id, $lockedKsIds, true))->values();
        if ($unlockedKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh nilai rapor pada mata pelajaran ini sedang terkunci.',
            ], 403);
        }

        $targetKsIds = $unlockedKsIds;
        if ($request->has('siswa_ids')) {
            $requestedIds = collect($validated['siswa_ids'] ?? [])
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values();

            if ($requestedIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih minimal satu siswa terlebih dahulu.',
                ], 422);
            }

            $validRequestedIds = $requestedIds->intersect($allKsIds)->values();
            if ($validRequestedIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Siswa yang dipilih tidak terdaftar pada kelas ini.',
                ], 422);
            }

            $targetKsIds = $validRequestedIds->reject(fn ($id): bool => in_array($id, $lockedKsIds, true))->values();
            if ($targetKsIds->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nilai rapor siswa yang dipilih sedang terkunci.',
                ], 403);
            }
        }

        $nilaiPerSiswa = [];
        foreach ($targetKsIds as $ksId) {
            $nilaiPerSiswa[(int) $ksId] = $nilai;
        }

        $hasil = $this->terapkanNilaiKeKomponen($kelas, $mapel, $tahun, $semester, $nilaiPerSiswa, [
            'harian' => $isiHarian,
            'bulanan_teori' => $isiBulanan && in_array($komponen, ['teori', 'keduanya'], true),
            'bulanan_praktik' => $isiBulanan && in_array($komponen, ['praktik', 'keduanya'], true),
            'sts' => $isiSts,
            'sas' => $isiSas,
            'target_bulan' => $targetBulan,
            'mode' => $mode,
        ]);

        $summary = $this->buildFormatifBulananResponsePayload($kelas, $mapel, $allKsIds->all(), $tahun, $semester, array_keys($bulanSemester));

        $bagianLabels = [];
        if ($isiHarian) {
            $bagianLabels[] = 'Formatif Harian';
        }
        if ($isiBulanan) {
            $bagianLabels[] = count($targetBulan) > 1
                ? 'Formatif Bulanan ('.count($targetBulan).' bulan)'
                : 'Formatif '.$bulanSemester[$targetBulan[0]];
        }
        if ($isiSts) {
            $bagianLabels[] = 'STS';
        }
        if ($isiSas) {
            $bagianLabels[] = 'SAS';
        }

        $targetLabel = implode(', ', $bagianLabels);
        $updatedCells = $hasil['updated_cells'];
        $changedCount = count($hasil['changed_ks_ids']);

        $message = $updatedCells > 0
            ? "Berhasil mengisi nilai {$nilai} ke {$targetLabel} ({$changedCount} siswa, {$updatedCells} isian)."
            : "Seluruh target ({$targetLabel}) sudah memiliki nilai (tidak ada sel kosong yang diubah).";

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_cells' => $updatedCells,
            'changed_students' => $changedCount,
            'saved_at' => now()->format('H:i:s'),
            ...$summary,
        ]);
    }

    /**
     * AJAX Bulk Action: Isi Sekaligus 1 Nilai per Siswa ke Formatif Harian, Bulanan, STS, dan SAS.
     */
    public function simpanIsiSekaligus(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        $rawNilaiMap = $request->input('nilai', []);
        if (! is_array($rawNilaiMap)) {
            $rawNilaiMap = [];
        }

        $normalizedNilaiMap = [];
        foreach ($rawNilaiMap as $ksKey => $rawVal) {
            $trimmed = $rawVal !== null ? trim((string) $rawVal) : '';
            if ($trimmed === '') {
                continue;
            }
            $normalizedNilaiMap[(int) $ksKey] = str_replace(',', '.', $trimmed);
        }

        $request->merge(['nilai_normalized' => $normalizedNilaiMap]);

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'in:ganjil,genap'],
            'nilai_normalized' => ['required', 'array', 'min:1'],
            'nilai_normalized.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'isi_harian' => ['nullable', 'boolean'],
            'isi_bulanan' => ['nullable', 'boolean'],
            'isi_bulanan_praktik' => ['nullable', 'boolean'],
            'isi_sts' => ['nullable', 'boolean'],
            'isi_sas' => ['nullable', 'boolean'],
            'target_bulan' => ['nullable', 'array'],
            'target_bulan.*' => ['integer', 'min:1', 'max:12'],
            'mode' => ['required', 'in:kosong_saja,timpa'],
        ], [
            'nilai_normalized.required' => 'Isikan minimal satu nilai siswa terlebih dahulu.',
            'nilai_normalized.min' => 'Isikan minimal satu nilai siswa terlebih dahulu.',
            'nilai_normalized.*.numeric' => 'Semua nilai harus berupa angka.',
            'nilai_normalized.*.min' => 'Nilai minimal adalah 0.',
            'nilai_normalized.*.max' => 'Nilai maksimal adalah 100.',
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = strtolower($validated['semester']);
        $bulanSemester = $this->getBulanSemester($semester);

        $isiHarian = (bool) ($validated['isi_harian'] ?? false);
        $isiBulanan = (bool) ($validated['isi_bulanan'] ?? false);
        $isiBulananPraktik = (bool) ($validated['isi_bulanan_praktik'] ?? false);
        $isiSts = (bool) ($validated['isi_sts'] ?? false);
        $isiSas = (bool) ($validated['isi_sas'] ?? false);

        if (! $isiHarian && ! $isiBulanan && ! $isiBulananPraktik && ! $isiSts && ! $isiSas) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu komponen tujuan (Harian, Bulanan, STS, atau SAS).',
            ], 422);
        }

        $targetBulan = ! empty($validated['target_bulan'])
            ? collect($validated['target_bulan'])
                ->map(fn ($b): int => (int) $b)
                ->filter(fn (int $b): bool => array_key_exists($b, $bulanSemester))
                ->unique()
                ->values()
                ->all()
            : array_keys($bulanSemester);

        if (($isiHarian || $isiBulanan || $isiBulananPraktik) && empty($targetBulan)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu bulan tujuan untuk Formatif Harian/Bulanan.',
            ], 422);
        }

        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        if ($allKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada siswa terdaftar di kelas ini.',
            ], 422);
        }

        $lockedKsIds = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->where('is_locked', true)
            ->pluck('kelas_siswa_id')
            ->all();

        $validKsSet = array_flip($allKsIds->map(fn ($id): int => (int) $id)->all());
        $nilaiPerSiswa = [];
        $hasValidInKelas = false;

        foreach ($validated['nilai_normalized'] as $ksId => $val) {
            $intId = (int) $ksId;
            if (! isset($validKsSet[$intId])) {
                continue;
            }
            $hasValidInKelas = true;
            if (in_array($intId, $lockedKsIds, true)) {
                continue;
            }
            $nilaiPerSiswa[$intId] = round((float) $val, 1);
        }

        if (! $hasValidInKelas) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa yang diisi tidak terdaftar pada kelas ini.',
            ], 422);
        }

        if (empty($nilaiPerSiswa)) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh siswa yang dipilih nilai rapornya sedang terkunci.',
            ], 403);
        }

        $hasil = $this->terapkanNilaiKeKomponen($kelas, $mapel, $tahun, $semester, $nilaiPerSiswa, [
            'harian' => $isiHarian,
            'bulanan_teori' => $isiBulanan,
            'bulanan_praktik' => $isiBulananPraktik,
            'sts' => $isiSts,
            'sas' => $isiSas,
            'prak_agama' => $isiBulanan || $isiBulananPraktik || $isiHarian,
            'target_bulan' => $targetBulan,
            'mode' => $validated['mode'],
        ]);

        // Ambil ringkasan terbaru per siswa (Formatif, STS, SAS, Rapor, Predikat) untuk refresh tabel langsung
        $raporMap = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $rowsSummary = [];
        foreach ($allKsIds as $ksId) {
            $rec = $raporMap->get($ksId);
            $rowsSummary[$ksId] = [
                'rata_formatif' => ($rec && $rec->rata_formatif !== null) ? HitungNilaiService::formatAngka((float) $rec->rata_formatif) : '–',
                'nilai_uts' => ($rec && $rec->nilai_uts !== null) ? HitungNilaiService::formatAngka((float) $rec->nilai_uts) : '–',
                'nilai_uas' => ($rec && $rec->nilai_uas !== null) ? HitungNilaiService::formatAngka((float) $rec->nilai_uas) : '–',
                'nilai_rapor' => ($rec && $rec->nilai_rapor !== null) ? HitungNilaiService::formatAngka((float) $rec->nilai_rapor) : '–',
                'predikat' => $rec?->predikat ?? '–',
            ];
        }

        $bagianLabels = [];
        if ($isiHarian) {
            $bagianLabels[] = 'Formatif Harian';
        }
        if ($isiBulanan || $isiBulananPraktik) {
            $bagianLabels[] = 'Formatif Bulanan ('.count($targetBulan).' bln)';
        }
        if ($isiSts) {
            $bagianLabels[] = 'STS';
        }
        if ($isiSas) {
            $bagianLabels[] = 'SAS';
        }

        $changedCount = count($hasil['changed_ks_ids']);
        $updatedCells = $hasil['updated_cells'];
        $message = $updatedCells > 0
            ? 'Berhasil menerapkan nilai ke '.implode(', ', $bagianLabels)." untuk {$changedCount} siswa ({$updatedCells} isian)."
            : 'Semua komponen terpilih sudah terisi (tidak ada nilai kosong yang diubah).';

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_cells' => $updatedCells,
            'changed_students' => $changedCount,
            'rows' => $rowsSummary,
            'saved_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * Terapkan peta nilai per siswa ke kombinasi komponen Formatif Harian, Formatif Bulanan, STS, dan SAS
     * dalam satu transaksi atomik lalu sinkronkan NilaiRaporMapel otomatis.
     *
     * @param  array<int, float>  $nilaiPerSiswa
     * @param  array{
     *     harian?: bool,
     *     bulanan_teori?: bool,
     *     bulanan_praktik?: bool,
     *     sts?: bool,
     *     sas?: bool,
     *     target_bulan?: array<int, int>,
     *     mode?: string
     * }  $options
     * @return array{updated_cells: int, changed_ks_ids: array<int, int>}
     */
    protected function terapkanNilaiKeKomponen(
        Kelas $kelas,
        MataPelajaran $mapel,
        int $tahun,
        string $semester,
        array $nilaiPerSiswa,
        array $options
    ): array {
        $isiHarian = (bool) ($options['harian'] ?? false);
        $isiBulananTeori = (bool) ($options['bulanan_teori'] ?? false);
        $isiBulananPraktik = (bool) ($options['bulanan_praktik'] ?? false);
        $isiSts = (bool) ($options['sts'] ?? false);
        $isiSas = (bool) ($options['sas'] ?? false);
        $isiPrakAgama = (bool) ($options['prak_agama'] ?? false) && $mapel->getJenisFormatif() === 'agama';
        $targetBulan = $options['target_bulan'] ?? [];
        $mode = ($options['mode'] ?? 'kosong_saja') === 'timpa' ? 'timpa' : 'kosong_saja';

        $ksIds = array_keys($nilaiPerSiswa);
        $updatedCells = 0;
        $changedKsSet = [];

        DB::transaction(function () use (
            $kelas,
            $mapel,
            $tahun,
            $semester,
            $nilaiPerSiswa,
            $ksIds,
            $isiHarian,
            $isiBulananTeori,
            $isiBulananPraktik,
            $isiSts,
            $isiSas,
            $isiPrakAgama,
            $targetBulan,
            $mode,
            &$updatedCells,
            &$changedKsSet
        ): void {
            // 1. Formatif Harian: otomatis buatkan kolom "Harian 1" jika bulan belum punya kolom harian
            if ($isiHarian && ! empty($targetBulan)) {
                $penilaianByBulan = PenilaianFormatifHarian::where('kelas_id', $kelas->id)
                    ->where('mapel_id', $mapel->id)
                    ->where('tahun', $tahun)
                    ->whereIn('bulan', $targetBulan)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('bulan');

                $allPenilaianIds = [];
                foreach ($targetBulan as $bNum) {
                    $cols = $penilaianByBulan->get($bNum, collect());
                    if ($cols->isEmpty()) {
                        $created = PenilaianFormatifHarian::create([
                            'kelas_id' => $kelas->id,
                            'mapel_id' => $mapel->id,
                            'tahun' => $tahun,
                            'bulan' => $bNum,
                            'nama' => 'Harian 1',
                            'jenis' => 'teori',
                            'bobot' => 1.0,
                            'urutan' => 1,
                        ]);
                        $cols = collect([$created]);
                        $penilaianByBulan->put($bNum, $cols);
                    }
                    foreach ($cols as $col) {
                        $allPenilaianIds[] = (int) $col->id;
                    }
                }

                $existingHarian = NilaiFormatifHarian::whereIn('penilaian_formatif_harian_id', $allPenilaianIds)
                    ->whereIn('kelas_siswa_id', $ksIds)
                    ->get()
                    ->keyBy(fn (NilaiFormatifHarian $n): string => $n->penilaian_formatif_harian_id.'_'.$n->kelas_siswa_id);

                foreach ($allPenilaianIds as $pId) {
                    foreach ($nilaiPerSiswa as $ksId => $val) {
                        $key = $pId.'_'.$ksId;
                        $rec = $existingHarian->get($key);
                        if ($mode === 'timpa' || $rec === null || $rec->nilai === null) {
                            NilaiFormatifHarian::updateOrCreate([
                                'penilaian_formatif_harian_id' => $pId,
                                'kelas_siswa_id' => $ksId,
                            ], [
                                'nilai' => $val,
                            ]);
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                        }
                    }
                }
            }

            // 2. Formatif Bulanan (Ulangan Bulanan &/atau Praktikum Bulanan)
            if (($isiBulananTeori || $isiBulananPraktik) && ! empty($targetBulan)) {
                $existingBulanan = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
                    ->where('mapel_id', $mapel->id)
                    ->where('tahun', $tahun)
                    ->whereIn('bulan', $targetBulan)
                    ->get()
                    ->keyBy(fn (NilaiFormatifBulanan $r): string => $r->kelas_siswa_id.'_'.$r->bulan);

                foreach ($nilaiPerSiswa as $ksId => $val) {
                    foreach ($targetBulan as $bNum) {
                        $key = $ksId.'_'.$bNum;
                        $rec = $existingBulanan->get($key) ?? new NilaiFormatifBulanan([
                            'kelas_siswa_id' => $ksId,
                            'mapel_id' => $mapel->id,
                            'tahun' => $tahun,
                            'bulan' => $bNum,
                        ]);

                        $dirty = false;
                        if ($isiBulananTeori && ($mode === 'timpa' || $rec->nilai === null)) {
                            $rec->nilai = $val;
                            $dirty = true;
                            $updatedCells++;
                        }
                        if ($isiBulananPraktik && ($mode === 'timpa' || $rec->nilai_praktik === null)) {
                            $rec->nilai_praktik = $val;
                            $dirty = true;
                            $updatedCells++;
                        }

                        if ($dirty) {
                            $rec->save();
                            $changedKsSet[$ksId] = true;
                        }
                    }
                }
            }

            // 3. STS, SAS, & Praktik Semester Agama (Prak 1 / Prak 2)
            if ($isiSts || $isiSas || $isiPrakAgama) {
                $existingRaporMap = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                    ->where('mapel_id', $mapel->id)
                    ->where('tahun', $tahun)
                    ->where('semester', $semester)
                    ->get()
                    ->keyBy('kelas_siswa_id');

                $existingStsMap = $isiSts
                    ? Nilai::whereIn('kelas_siswa_id', $ksIds)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sts')
                        ->get()
                        ->keyBy('kelas_siswa_id')
                    : collect();

                $existingSasMap = $isiSas
                    ? Nilai::whereIn('kelas_siswa_id', $ksIds)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sas')
                        ->get()
                        ->keyBy('kelas_siswa_id')
                    : collect();

                foreach ($nilaiPerSiswa as $ksId => $val) {
                    $rapor = $existingRaporMap->get($ksId) ?? new NilaiRaporMapel([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'semester' => $semester,
                    ]);

                    $raporDirty = false;

                    if ($isiSts) {
                        $stsRowVal = $existingStsMap->get($ksId)?->sumatif;
                        $curSts = $stsRowVal !== null ? (float) $stsRowVal : ($rapor->nilai_uts !== null ? (float) $rapor->nilai_uts : null);
                        $needsSts = $curSts === null || ($mode === 'timpa' && (abs($curSts - $val) > 0.001 || $stsRowVal === null || $rapor->nilai_uts === null));
                        if ($needsSts) {
                            Nilai::updateOrCreate([
                                'kelas_siswa_id' => $ksId,
                                'mapel_id' => $mapel->id,
                                'periode' => 'sts',
                            ], [
                                'formatif' => null,
                                'sumatif' => $val,
                            ]);
                            $rapor->nilai_uts = $val;
                            $raporDirty = true;
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                        }
                    }

                    if ($isiSas) {
                        $sasRowVal = $existingSasMap->get($ksId)?->sumatif;
                        $curSas = $sasRowVal !== null ? (float) $sasRowVal : ($rapor->nilai_uas !== null ? (float) $rapor->nilai_uas : null);
                        $needsSas = $curSas === null || ($mode === 'timpa' && (abs($curSas - $val) > 0.001 || $sasRowVal === null || $rapor->nilai_uas === null));
                        if ($needsSas) {
                            Nilai::updateOrCreate([
                                'kelas_siswa_id' => $ksId,
                                'mapel_id' => $mapel->id,
                                'periode' => 'sas',
                            ], [
                                'formatif' => null,
                                'sumatif' => $val,
                            ]);
                            $rapor->nilai_uas = $val;
                            $raporDirty = true;
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                        }
                    }

                    if ($isiPrakAgama) {
                        $curP1 = $rapor->praktik_1 !== null ? (float) $rapor->praktik_1 : null;
                        if ($curP1 === null || ($mode === 'timpa' && abs($curP1 - $val) > 0.001)) {
                            $rapor->praktik_1 = $val;
                            $raporDirty = true;
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                        }

                        $curP2 = $rapor->praktik_2 !== null ? (float) $rapor->praktik_2 : null;
                        if ($curP2 === null || ($mode === 'timpa' && abs($curP2 - $val) > 0.001)) {
                            $rapor->praktik_2 = $val;
                            $raporDirty = true;
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                        }
                    }

                    if ($raporDirty) {
                        $rapor->save();
                    }
                }
            }

            // 4. Sinkronkan rata_formatif, nilai_rapor, predikat, dan catatan otomatis untuk semua siswa berubah
            foreach (array_keys($changedKsSet) as $ksId) {
                HitungNilaiService::syncFormatifToRaporMapel($ksId, $mapel, $tahun, $semester);
            }
        });

        return [
            'updated_cells' => $updatedCells,
            'changed_ks_ids' => array_values(array_map('intval', array_keys($changedKsSet))),
        ];
    }

    /**
     * AJAX Bulk Action: Samakan & lengkapi nilai formatif tiap siswa (Ulangan Bulanan, Praktikum,
     * Tugas Harian, serta Prak 1 & Prak 2 untuk Agama) berdasarkan nilai yang sudah diinput.
     */
    public function salinBulanFormatif(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'in:ganjil,genap'],
            'bulan_sumber' => ['required', 'integer', 'min:1', 'max:12'],
            'target_bulan' => ['nullable', 'array'],
            'target_bulan.*' => ['required', 'integer', 'min:1', 'max:12'],
            'salin_ulangan' => ['nullable', 'boolean'],
            'salin_praktik' => ['nullable', 'boolean'],
            'salin_harian' => ['nullable', 'boolean'],
            'salin_prak_agama' => ['nullable', 'boolean'],
            'mode' => ['required', 'in:kosong_saja,timpa'],
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = strtolower($validated['semester']);
        $bulanSumber = (int) $validated['bulan_sumber'];
        $isAgama = $mapel->getJenisFormatif() === 'agama';
        $salinUlangan = (bool) ($validated['salin_ulangan'] ?? false);
        $salinPraktik = (bool) ($validated['salin_praktik'] ?? false);
        $salinHarian = (bool) ($validated['salin_harian'] ?? false);
        $salinPrakAgama = $isAgama && (bool) ($validated['salin_prak_agama'] ?? false);
        $mode = $validated['mode'];

        if (! $salinUlangan && ! $salinPraktik && ! $salinHarian && ! $salinPrakAgama) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu komponen penilaian (Ulangan Bulanan, Praktikum, atau Tugas Harian) untuk disamakan.',
            ], 422);
        }

        $bulanSemester = $this->getBulanSemester($semester);
        if (! array_key_exists($bulanSumber, $bulanSemester)) {
            return response()->json([
                'success' => false,
                'message' => 'Bulan sumber tidak sesuai dengan semester aktif.',
            ], 422);
        }

        $targetBulan = collect($validated['target_bulan'] ?? [])
            ->map(fn ($b): int => (int) $b)
            ->filter(fn (int $b): bool => array_key_exists($b, $bulanSemester))
            ->unique()
            ->values()
            ->all();

        if (($salinUlangan || $salinPraktik || $salinHarian) && empty($targetBulan) && ! $salinPrakAgama) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu bulan yang ingin dilengkapi atau disamakan.',
            ], 422);
        }

        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        if ($allKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada siswa terdaftar di kelas ini.',
            ], 422);
        }

        $lockedKsIds = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->where('is_locked', true)
            ->pluck('kelas_siswa_id')
            ->all();

        $unlockedKsIds = $allKsIds->reject(fn ($id): bool => in_array($id, $lockedKsIds, true))->values();
        if ($unlockedKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh nilai rapor pada mata pelajaran ini sedang terkunci.',
            ], 403);
        }

        $bulanNumbers = array_keys($bulanSemester);

        $allSemesterBulanan = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $unlockedKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanNumbers)
            ->get()
            ->keyBy(fn (NilaiFormatifBulanan $r): string => $r->kelas_siswa_id.'_'.$r->bulan);

        $harianRataMap = HitungNilaiService::getRataHarianPerBulan(
            $unlockedKsIds->map(fn ($id): int => (int) $id)->all(),
            $kelas->id,
            $mapel->id,
            $tahun,
            $bulanNumbers
        );

        $existingRaporMap = NilaiRaporMapel::whereIn('kelas_siswa_id', $unlockedKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        /**
         * Susun nilai acuan per siswa:
         * Prioritas 1: nilai pada bulan sumber (jika salah satu komponen di bulan sumber kosong, otomatis fallback ke komponen yang terisi).
         * Prioritas 2: rata-rata nilai formatif siswa yang sudah terisi di bulan/komponen lain pada semester aktif.
         *
         * @var array<int, array{ulangan: float, praktik: float, harian_teori: float, harian_praktik: float, prak1: float, prak2: float, has_bulanan_sumber: bool}> $studentRefs
         */
        $studentRefs = [];
        foreach ($unlockedKsIds as $rawKsId) {
            $ksId = (int) $rawKsId;
            $srcRec = $allSemesterBulanan->get($ksId.'_'.$bulanSumber);
            $srcUlangan = ($srcRec && $srcRec->nilai !== null) ? (float) $srcRec->nilai : null;
            $srcPraktik = ($srcRec && $srcRec->nilai_praktik !== null) ? (float) $srcRec->nilai_praktik : null;
            $srcHarian = isset($harianRataMap[$ksId][$bulanSumber]) && $harianRataMap[$ksId][$bulanSumber] !== null
                ? (float) $harianRataMap[$ksId][$bulanSumber]
                : null;

            $otherScores = [];
            foreach ($bulanNumbers as $bNum) {
                $r = $allSemesterBulanan->get($ksId.'_'.$bNum);
                if ($r && $r->nilai !== null) {
                    $otherScores[] = (float) $r->nilai;
                }
                if ($r && $r->nilai_praktik !== null) {
                    $otherScores[] = (float) $r->nilai_praktik;
                }
                if (isset($harianRataMap[$ksId][$bNum]) && $harianRataMap[$ksId][$bNum] !== null) {
                    $otherScores[] = (float) $harianRataMap[$ksId][$bNum];
                }
            }

            $raporRow = $existingRaporMap->get($ksId);
            $existingPrak1 = ($isAgama && $raporRow && $raporRow->praktik_1 !== null) ? (float) $raporRow->praktik_1 : null;
            $existingPrak2 = ($isAgama && $raporRow && $raporRow->praktik_2 !== null) ? (float) $raporRow->praktik_2 : null;
            if ($existingPrak1 !== null) {
                $otherScores[] = $existingPrak1;
            }
            if ($existingPrak2 !== null) {
                $otherScores[] = $existingPrak2;
            }

            $fallbackVal = count($otherScores) > 0
                ? round(array_sum($otherScores) / count($otherScores), 1)
                : null;

            $baseSumber = $srcUlangan ?? $srcPraktik ?? $srcHarian ?? $fallbackVal;
            if ($baseSumber === null) {
                continue;
            }

            $refPrakDefault = $srcPraktik ?? $srcUlangan ?? $baseSumber;

            $studentRefs[$ksId] = [
                'ulangan' => $srcUlangan ?? $baseSumber,
                'praktik' => $refPrakDefault,
                'harian_teori' => $srcUlangan ?? $srcHarian ?? $baseSumber,
                'harian_praktik' => $srcPraktik ?? $srcUlangan ?? $srcHarian ?? $baseSumber,
                'prak1' => $mode === 'timpa' ? $refPrakDefault : ($srcPraktik ?? $existingPrak2 ?? $srcUlangan ?? $baseSumber),
                'prak2' => $mode === 'timpa' ? $refPrakDefault : ($srcPraktik ?? $existingPrak1 ?? $srcUlangan ?? $baseSumber),
                'has_bulanan_sumber' => $srcUlangan !== null || $srcPraktik !== null,
            ];
        }

        if (empty($studentRefs)) {
            return response()->json([
                'success' => false,
                'message' => "Belum ada nilai pada bulan {$bulanSemester[$bulanSumber]} maupun komponen lain di semester ini untuk disamakan.",
            ], 422);
        }

        $updatedCells = 0;
        $changedKsSet = [];
        $affectedMonthsSet = [];

        DB::transaction(function () use (
            $kelas,
            $mapel,
            $tahun,
            $semester,
            $bulanSumber,
            $targetBulan,
            $unlockedKsIds,
            $studentRefs,
            $allSemesterBulanan,
            $existingRaporMap,
            $salinUlangan,
            $salinPraktik,
            $salinHarian,
            $salinPrakAgama,
            $mode,
            &$updatedCells,
            &$changedKsSet,
            &$affectedMonthsSet
        ): void {
            // 1. Formatif Bulanan (Ulangan Bulanan & Praktikum Bulanan)
            if (($salinUlangan || $salinPraktik) && ! empty($targetBulan)) {
                foreach ($studentRefs as $ksId => $refs) {
                    foreach ($targetBulan as $tBulan) {
                        $key = $ksId.'_'.$tBulan;
                        $target = $allSemesterBulanan->get($key) ?? new NilaiFormatifBulanan([
                            'kelas_siswa_id' => $ksId,
                            'mapel_id' => $mapel->id,
                            'tahun' => $tahun,
                            'bulan' => $tBulan,
                        ]);

                        $isSourceMonth = $tBulan === $bulanSumber;
                        $dirty = false;

                        if ($salinUlangan) {
                            $curUlangan = $target->nilai !== null ? (float) $target->nilai : null;
                            $canWriteUlangan = $curUlangan === null || (! $isSourceMonth && $mode === 'timpa' && abs($curUlangan - $refs['ulangan']) > 0.001);
                            if ($canWriteUlangan) {
                                $target->nilai = $refs['ulangan'];
                                $dirty = true;
                                $updatedCells++;
                            }
                        }

                        if ($salinPraktik) {
                            $curPraktik = $target->nilai_praktik !== null ? (float) $target->nilai_praktik : null;
                            $canWritePraktik = $curPraktik === null || (! $isSourceMonth && $mode === 'timpa' && abs($curPraktik - $refs['praktik']) > 0.001);
                            if ($canWritePraktik) {
                                $target->nilai_praktik = $refs['praktik'];
                                $dirty = true;
                                $updatedCells++;
                            }
                        }

                        if ($dirty) {
                            $target->save();
                            $allSemesterBulanan->put($key, $target);
                            $changedKsSet[$ksId] = true;
                            $affectedMonthsSet[$tBulan] = true;
                        }
                    }
                }
            }

            // 2. Tugas Harian (PenilaianFormatifHarian & NilaiFormatifHarian)
            if ($salinHarian && ! empty($targetBulan)) {
                $penilaianByBulan = PenilaianFormatifHarian::where('kelas_id', $kelas->id)
                    ->where('mapel_id', $mapel->id)
                    ->where('tahun', $tahun)
                    ->whereIn('bulan', $targetBulan)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('bulan');

                $defaultJenisHarian = ($salinPraktik && ! $salinUlangan) ? 'praktik' : 'teori';
                $allPenilaianCols = [];

                foreach ($targetBulan as $bNum) {
                    $cols = $penilaianByBulan->get($bNum, collect());
                    if ($cols->isEmpty()) {
                        $created = PenilaianFormatifHarian::create([
                            'kelas_id' => $kelas->id,
                            'mapel_id' => $mapel->id,
                            'tahun' => $tahun,
                            'bulan' => $bNum,
                            'nama' => 'Harian 1',
                            'jenis' => $defaultJenisHarian,
                            'bobot' => 1.0,
                            'urutan' => 1,
                        ]);
                        $cols = collect([$created]);
                        $penilaianByBulan->put($bNum, $cols);
                    }
                    foreach ($cols as $col) {
                        $allPenilaianCols[] = $col;
                    }
                }

                $allPenilaianIds = array_map(fn (PenilaianFormatifHarian $c): int => (int) $c->id, $allPenilaianCols);
                $existingHarian = NilaiFormatifHarian::whereIn('penilaian_formatif_harian_id', $allPenilaianIds)
                    ->whereIn('kelas_siswa_id', $unlockedKsIds)
                    ->get()
                    ->keyBy(fn (NilaiFormatifHarian $n): string => $n->penilaian_formatif_harian_id.'_'.$n->kelas_siswa_id);

                foreach ($allPenilaianCols as $col) {
                    $colId = (int) $col->id;
                    $colBulan = (int) $col->bulan;
                    $isPraktikCol = $col->jenis === 'praktik';

                    foreach ($studentRefs as $ksId => $refs) {
                        $valHarian = $isPraktikCol ? $refs['harian_praktik'] : $refs['harian_teori'];
                        $recHarian = $existingHarian->get($colId.'_'.$ksId);
                        $curHarian = ($recHarian && $recHarian->nilai !== null) ? (float) $recHarian->nilai : null;

                        $canOverwriteHarian = $mode === 'timpa' && ($colBulan !== $bulanSumber || $refs['has_bulanan_sumber']);
                        if ($curHarian === null || ($canOverwriteHarian && abs($curHarian - $valHarian) > 0.001)) {
                            NilaiFormatifHarian::updateOrCreate([
                                'penilaian_formatif_harian_id' => $colId,
                                'kelas_siswa_id' => $ksId,
                            ], [
                                'nilai' => $valHarian,
                            ]);
                            $updatedCells++;
                            $changedKsSet[$ksId] = true;
                            $affectedMonthsSet[$colBulan] = true;
                        }
                    }
                }
            }

            // 3. Praktik Semester Agama: Prak 1 (Pra-UTS) & Prak 2 (Pra-UAS)
            if ($salinPrakAgama) {
                foreach ($studentRefs as $ksId => $refs) {
                    $rapor = $existingRaporMap->get($ksId) ?? new NilaiRaporMapel([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'semester' => $semester,
                    ]);

                    $raporDirty = false;
                    $curP1 = $rapor->praktik_1 !== null ? (float) $rapor->praktik_1 : null;
                    if ($curP1 === null || ($mode === 'timpa' && abs($curP1 - $refs['prak1']) > 0.001)) {
                        $rapor->praktik_1 = $refs['prak1'];
                        $raporDirty = true;
                        $updatedCells++;
                    }

                    $curP2 = $rapor->praktik_2 !== null ? (float) $rapor->praktik_2 : null;
                    if ($curP2 === null || ($mode === 'timpa' && abs($curP2 - $refs['prak2']) > 0.001)) {
                        $rapor->praktik_2 = $refs['prak2'];
                        $raporDirty = true;
                        $updatedCells++;
                    }

                    if ($raporDirty) {
                        $rapor->save();
                        $existingRaporMap->put($ksId, $rapor);
                        $changedKsSet[$ksId] = true;
                    }
                }
            }

            // 4. Sinkronkan rata_formatif, nilai_rapor, predikat, & catatan rapor untuk siswa yang berubah
            foreach (array_keys($changedKsSet) as $ksId) {
                HitungNilaiService::syncFormatifToRaporMapel($ksId, $mapel, $tahun, $semester);
            }
        });

        $summary = $this->buildFormatifBulananResponsePayload($kelas, $mapel, $allKsIds->all(), $tahun, $semester, $bulanNumbers);
        $affectedMonths = array_values(array_keys($affectedMonthsSet));

        $komponenLabels = [];
        if ($salinUlangan) {
            $komponenLabels[] = 'Ulangan';
        }
        if ($salinPraktik) {
            $komponenLabels[] = 'Praktikum';
        }
        if ($salinHarian) {
            $komponenLabels[] = 'Tugas Harian';
        }
        if ($salinPrakAgama) {
            $komponenLabels[] = 'Prak 1 & 2';
        }

        $komponenStr = implode(', ', $komponenLabels);
        $changedStudentCount = count($changedKsSet);
        $message = $updatedCells > 0
            ? "Berhasil menyamakan {$komponenStr} ({$changedStudentCount} siswa, {$updatedCells} isian diperbarui)."
            : 'Semua komponen yang dipilih sudah terisi (tidak ada sel yang perlu diubah).';

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_cells' => $updatedCells,
            'changed_students' => $changedStudentCount,
            'affected_months' => $affectedMonths,
            'saved_at' => now()->format('H:i:s'),
            ...$summary,
        ]);
    }

    /**
     * AJAX Bulk Action (STS / SAS): Samakan & lengkapi nilai STS, SAS, Formatif Bulanan, serta Tugas Harian
     * berdasarkan nilai masing-masing siswa yang sudah terisi (STS / SAS / Rata-rata Formatif).
     */
    public function samakanNilaiSumatif(Kelas $kelas, MataPelajaran $mapel, Request $request): JsonResponse
    {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'semester' => ['required', 'in:ganjil,genap'],
            'sumber' => ['required', 'in:otomatis,formatif,sts,sas'],
            'konteks_tab' => ['nullable', 'in:sts,sas'],
            'target_sts' => ['nullable', 'boolean'],
            'target_sas' => ['nullable', 'boolean'],
            'target_ulangan' => ['nullable', 'boolean'],
            'target_praktik' => ['nullable', 'boolean'],
            'target_harian' => ['nullable', 'boolean'],
            'target_prak_agama' => ['nullable', 'boolean'],
            'mode' => ['required', 'in:kosong_saja,timpa'],
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = strtolower($validated['semester']);
        $sumber = $validated['sumber'];
        $konteksTab = $validated['konteks_tab'] ?? 'sts';
        $isAgama = $mapel->getJenisFormatif() === 'agama';

        $targetSts = (bool) ($validated['target_sts'] ?? false);
        $targetSas = (bool) ($validated['target_sas'] ?? false);
        $targetUlangan = (bool) ($validated['target_ulangan'] ?? false);
        $targetPraktik = (bool) ($validated['target_praktik'] ?? false);
        $targetHarian = (bool) ($validated['target_harian'] ?? false);
        $targetPrakAgama = $isAgama && (bool) ($validated['target_prak_agama'] ?? false);
        $mode = $validated['mode'];

        if (! $targetSts && ! $targetSas && ! $targetUlangan && ! $targetPraktik && ! $targetHarian && ! $targetPrakAgama) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu komponen tujuan yang ingin dilengkapi atau disamakan.',
            ], 422);
        }

        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        if ($allKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada siswa terdaftar di kelas ini.',
            ], 422);
        }

        $lockedKsIds = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->where('is_locked', true)
            ->pluck('kelas_siswa_id')
            ->all();

        $unlockedKsIds = $allKsIds->reject(fn ($id): bool => in_array($id, $lockedKsIds, true))->values();
        if ($unlockedKsIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh nilai rapor pada mata pelajaran ini sedang terkunci.',
            ], 403);
        }

        $bulanSemester = $this->getBulanSemester($semester);
        $bulanNumbers = array_keys($bulanSemester);
        $unlockedIntIds = $unlockedKsIds->map(fn ($id): int => (int) $id)->all();

        $existingRaporMap = NilaiRaporMapel::whereIn('kelas_siswa_id', $unlockedIntIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $sumatifRows = Nilai::whereIn('kelas_siswa_id', $unlockedIntIds)
            ->where('mapel_id', $mapel->id)
            ->whereIn('periode', ['sts', 'sas'])
            ->get();
        $stsByKs = $sumatifRows->where('periode', 'sts')->keyBy('kelas_siswa_id');
        $sasByKs = $sumatifRows->where('periode', 'sas')->keyBy('kelas_siswa_id');

        $bulananGrouped = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $unlockedIntIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanNumbers)
            ->get()
            ->groupBy('kelas_siswa_id');

        $harianRataMap = HitungNilaiService::getRataHarianPerBulan(
            $unlockedIntIds,
            $kelas->id,
            $mapel->id,
            $tahun,
            $bulanNumbers
        );

        $onlyTargetSas = $targetSas && ! $targetSts && ! $targetUlangan && ! $targetPraktik && ! $targetHarian && ! $targetPrakAgama;
        $onlyTargetSts = $targetSts && ! $targetSas && ! $targetUlangan && ! $targetPraktik && ! $targetHarian && ! $targetPrakAgama;

        $nilaiPerSiswa = [];
        foreach ($unlockedIntIds as $ksId) {
            $raporRow = $existingRaporMap->get($ksId);
            $stsRow = $stsByKs->get($ksId);
            $sasRow = $sasByKs->get($ksId);

            $valSts = ($stsRow && $stsRow->sumatif !== null)
                ? (float) $stsRow->sumatif
                : (($raporRow && $raporRow->nilai_uts !== null) ? (float) $raporRow->nilai_uts : null);

            $valSas = ($sasRow && $sasRow->sumatif !== null)
                ? (float) $sasRow->sumatif
                : (($raporRow && $raporRow->nilai_uas !== null) ? (float) $raporRow->nilai_uas : null);

            $ksRecs = ($bulananGrouped->get($ksId) ?? collect())->keyBy('bulan');
            $bulanNilai = [];
            $bulanPraktik = [];
            foreach ($bulanNumbers as $bNum) {
                $r = $ksRecs->get($bNum);
                $bulanNilai[$bNum] = ($r && $r->nilai !== null) ? (float) $r->nilai : null;
                $bulanPraktik[$bNum] = ($r && $r->nilai_praktik !== null) ? (float) $r->nilai_praktik : null;
            }

            $valPrak1 = ($isAgama && $raporRow && $raporRow->praktik_1 !== null) ? (float) $raporRow->praktik_1 : null;
            $valPrak2 = ($isAgama && $raporRow && $raporRow->praktik_2 !== null) ? (float) $raporRow->praktik_2 : null;

            $hasilFmt = HitungNilaiService::hitungRataFormatifDariKomponen(
                $bulanNilai,
                $bulanPraktik,
                $harianRataMap[$ksId] ?? [],
                $bulanNumbers,
                $isAgama,
                $valPrak1,
                $valPrak2
            );
            $valFmt = $hasilFmt['rata'] ?? (($raporRow && $raporRow->rata_formatif !== null) ? (float) $raporRow->rata_formatif : null);

            $acuan = match ($sumber) {
                'sts' => $valSts ?? $valFmt ?? $valSas,
                'sas' => $valSas ?? $valSts ?? $valFmt,
                'formatif' => $valFmt ?? ($konteksTab === 'sas' ? ($valSts ?? $valSas) : ($valSas ?? $valSts)),
                default => match (true) {
                    $mode === 'timpa' && $onlyTargetSas => $valSts ?? $valFmt ?? $valSas,
                    $mode === 'timpa' && $onlyTargetSts => $valFmt ?? $valSas ?? $valSts,
                    $konteksTab === 'sas' => $valSas ?? $valSts ?? $valFmt,
                    default => $valSts ?? $valFmt ?? $valSas,
                },
            };

            if ($acuan !== null) {
                $nilaiPerSiswa[$ksId] = round($acuan, 1);
            }
        }

        if (empty($nilaiPerSiswa)) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada nilai STS, SAS, maupun Formatif yang terisi pada mata pelajaran ini untuk dijadikan acuan.',
            ], 422);
        }

        $hasil = $this->terapkanNilaiKeKomponen($kelas, $mapel, $tahun, $semester, $nilaiPerSiswa, [
            'sts' => $targetSts,
            'sas' => $targetSas,
            'bulanan_teori' => $targetUlangan,
            'bulanan_praktik' => $targetPraktik,
            'harian' => $targetHarian,
            'prak_agama' => $targetPrakAgama,
            'target_bulan' => $bulanNumbers,
            'mode' => $mode,
        ]);

        $summary = $this->buildFormatifBulananResponsePayload($kelas, $mapel, $allKsIds->all(), $tahun, $semester, $bulanNumbers);

        $komponenLabels = [];
        if ($targetSts) {
            $komponenLabels[] = 'STS';
        }
        if ($targetSas) {
            $komponenLabels[] = 'SAS';
        }
        if ($targetUlangan) {
            $komponenLabels[] = 'Ulangan Bulanan';
        }
        if ($targetPraktik) {
            $komponenLabels[] = 'Praktikum';
        }
        if ($targetHarian) {
            $komponenLabels[] = 'Tugas Harian';
        }
        if ($targetPrakAgama) {
            $komponenLabels[] = 'Prak 1 & 2';
        }

        $changedCount = count($hasil['changed_ks_ids']);
        $updatedCells = $hasil['updated_cells'];
        $komponenStr = implode(', ', $komponenLabels);
        $message = $updatedCells > 0
            ? "Berhasil menyamakan {$komponenStr} ({$changedCount} siswa, {$updatedCells} isian diperbarui)."
            : 'Semua komponen yang dipilih sudah terisi (tidak ada sel yang perlu diubah).';

        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_cells' => $updatedCells,
            'changed_students' => $changedCount,
            'saved_at' => now()->format('H:i:s'),
            ...$summary,
        ]);
    }

    /**
     * Susun payload state Formatif Bulanan terkini untuk menyinkronkan DOM & Alpine secara real-time.
     *
     * @param  array<int, int>  $allKsIds
     * @param  array<int, int>  $bulanNumbers
     * @return array<string, mixed>
     */
    protected function buildFormatifBulananResponsePayload(
        Kelas $kelas,
        MataPelajaran $mapel,
        array $allKsIds,
        int $tahun,
        string $semester,
        array $bulanNumbers
    ): array {
        $allRecords = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanNumbers)
            ->get();

        $raporMap = NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $sumatifRows = Nilai::whereIn('kelas_siswa_id', $allKsIds)
            ->where('mapel_id', $mapel->id)
            ->whereIn('periode', ['sts', 'sas'])
            ->get();
        $stsByKs = $sumatifRows->where('periode', 'sts')->keyBy('kelas_siswa_id');
        $sasByKs = $sumatifRows->where('periode', 'sas')->keyBy('kelas_siswa_id');

        $harianMap = HitungNilaiService::getRataHarianPerBulan(
            $allKsIds,
            $kelas->id,
            $mapel->id,
            $tahun,
            $bulanNumbers
        );

        $harianCountsRaw = PenilaianFormatifHarian::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanNumbers)
            ->groupBy('bulan')
            ->selectRaw('bulan, count(*) as total')
            ->pluck('total', 'bulan');

        $isAgama = $mapel->getJenisFormatif() === 'agama';
        $isPjok = $mapel->getJenisFormatif() === 'pjok';

        $nilaiMap = [];
        $praktikMap = [];
        $prak1Map = [];
        $prak2Map = [];
        $stsMap = [];
        $sasMap = [];
        $rataMap = [];
        $terisiBulan = [];
        $kolomBulan = [];
        $harianCountPerBulan = [];
        $showPrak1 = false;
        $showPrak2 = false;

        foreach ($bulanNumbers as $bNum) {
            $terisiBulan[$bNum] = false;
            $kolomBulan[$bNum] = ['fmt' => false, 'prak' => $isPjok];
            $harianCountPerBulan[$bNum] = (int) ($harianCountsRaw[$bNum] ?? 0);
        }

        $groupedByKs = $allRecords->groupBy('kelas_siswa_id');

        foreach ($allKsIds as $ksId) {
            $ksRecs = ($groupedByKs->get($ksId) ?? collect())->keyBy('bulan');
            $bulanNilai = [];
            $bulanPraktik = [];

            foreach ($bulanNumbers as $bNum) {
                $r = $ksRecs->get($bNum);
                $vFmt = ($r && $r->nilai !== null) ? (float) $r->nilai : null;
                $vPrak = ($r && $r->nilai_praktik !== null) ? (float) $r->nilai_praktik : null;

                $bulanNilai[$bNum] = $vFmt;
                $bulanPraktik[$bNum] = $vPrak;

                $nilaiMap[$ksId][$bNum] = $vFmt !== null ? HitungNilaiService::formatAngka($vFmt) : '';
                $praktikMap[$ksId][$bNum] = $vPrak !== null ? HitungNilaiService::formatAngka($vPrak) : '';

                if ($vFmt !== null) {
                    $terisiBulan[$bNum] = true;
                    $kolomBulan[$bNum]['fmt'] = true;
                }
                if ($vPrak !== null) {
                    $terisiBulan[$bNum] = true;
                    $kolomBulan[$bNum]['prak'] = true;
                }
            }

            $recRapor = $raporMap->get($ksId);
            $stsRow = $stsByKs->get($ksId);
            $sasRow = $sasByKs->get($ksId);
            $valSts = ($stsRow && $stsRow->sumatif !== null)
                ? (float) $stsRow->sumatif
                : (($recRapor && $recRapor->nilai_uts !== null) ? (float) $recRapor->nilai_uts : null);
            $valSas = ($sasRow && $sasRow->sumatif !== null)
                ? (float) $sasRow->sumatif
                : (($recRapor && $recRapor->nilai_uas !== null) ? (float) $recRapor->nilai_uas : null);
            $stsMap[$ksId] = $valSts !== null ? HitungNilaiService::formatAngka($valSts) : '';
            $sasMap[$ksId] = $valSas !== null ? HitungNilaiService::formatAngka($valSas) : '';

            $valPrak1 = ($isAgama && $recRapor && $recRapor->praktik_1 !== null) ? (float) $recRapor->praktik_1 : null;
            $valPrak2 = ($isAgama && $recRapor && $recRapor->praktik_2 !== null) ? (float) $recRapor->praktik_2 : null;

            if ($isAgama) {
                $prak1Map[$ksId] = $valPrak1 !== null ? HitungNilaiService::formatAngka($valPrak1) : '';
                $prak2Map[$ksId] = $valPrak2 !== null ? HitungNilaiService::formatAngka($valPrak2) : '';
                if ($valPrak1 !== null) {
                    $showPrak1 = true;
                }
                if ($valPrak2 !== null) {
                    $showPrak2 = true;
                }
            }

            $hasil = HitungNilaiService::hitungRataFormatifDariKomponen(
                $bulanNilai,
                $bulanPraktik,
                $harianMap[$ksId] ?? [],
                $bulanNumbers,
                $isAgama,
                $valPrak1,
                $valPrak2
            );

            $rataMap[$ksId] = [
                'rata' => $hasil['rata'] !== null ? HitungNilaiService::formatAngka($hasil['rata']) : '-',
                'count' => $hasil['count'],
            ];
        }

        foreach ($bulanNumbers as $bNum) {
            if (! $kolomBulan[$bNum]['fmt'] && ! $kolomBulan[$bNum]['prak']) {
                $kolomBulan[$bNum]['fmt'] = true;
            }
        }

        return [
            'nilai_map' => $nilaiMap,
            'praktik_map' => $praktikMap,
            'prak1_map' => $prak1Map,
            'prak2_map' => $prak2Map,
            'sts_map' => $stsMap,
            'sas_map' => $sasMap,
            'show_prak1' => $showPrak1,
            'show_prak2' => $showPrak2,
            'rata_map' => $rataMap,
            'terisi_bulan' => $terisiBulan,
            'kolom_bulan' => $kolomBulan,
            'harian_count_per_bulan' => $harianCountPerBulan,
        ];
    }

    /**
     * Lembar 1: Kosongkan Nilai Formatif Bulanan (1 bulan tertentu atau seluruh bulan semester ini).
     */
    public function kosongkanFormatif(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020'],
            'semester' => ['required', 'in:ganjil,genap'],
            'bulan' => ['required', 'string'],
            'konfirmasi' => ['required', 'accepted'],
        ], [
            'konfirmasi.accepted' => 'Harap centang kotak konfirmasi sebelum mengosongkan nilai formatif.',
        ]);

        $tahun = (int) $validated['tahun'];
        $semester = strtolower($validated['semester']);
        $bulanParam = $validated['bulan'];
        $bulanSemester = $this->getBulanSemester($semester);

        if ($bulanParam === 'semua') {
            $targetBulan = array_keys($bulanSemester);
            $labelBulan = 'semua bulan ('.($semester === 'genap' ? 'JAN – JUN' : 'JUL – DES').')';
        } else {
            $bulanNum = (int) $bulanParam;
            if (! isset($bulanSemester[$bulanNum])) {
                return redirect()->route('kelas.mapel.nilai', [
                    'kelas' => $kelas->id,
                    'mapel' => $mapel->id,
                    'tab' => 'formatif',
                    'tahun' => $tahun,
                ])->with('error', 'Pilihan bulan tidak valid untuk semester ini.');
            }
            $targetBulan = [$bulanNum];
            $labelBulan = 'Bulan '.$bulanSemester[$bulanNum];
        }

        $allKsIds = $kelas->kelasSiswa()->pluck('id');
        $deletedCount = 0;

        DB::transaction(function () use ($mapel, $tahun, $semester, $bulanParam, $targetBulan, $allKsIds, &$deletedCount): void {
            $deletedCount += NilaiFormatifBulanan::whereIn('kelas_siswa_id', $allKsIds)
                ->where('mapel_id', $mapel->id)
                ->where('tahun', $tahun)
                ->whereIn('bulan', $targetBulan)
                ->delete();

            if ($bulanParam === 'semua' && $mapel->getJenisFormatif() === 'agama') {
                NilaiRaporMapel::whereIn('kelas_siswa_id', $allKsIds)
                    ->where('mapel_id', $mapel->id)
                    ->where('tahun', $tahun)
                    ->where('semester', $semester)
                    ->update([
                        'praktik_1' => null,
                        'praktik_2' => null,
                    ]);
            }

            foreach ($allKsIds as $ksId) {
                HitungNilaiService::syncFormatifToRaporMapel($ksId, $mapel, $tahun, $semester);
            }
        });

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'formatif',
            'tahun' => $tahun,
        ])->with('success', "Berhasil mengosongkan {$deletedCount} isian nilai formatif ({$labelBulan}) untuk {$mapel->nama}. Rata-rata rapor ikut diperbarui.");
    }

    /**
     * Lembar 2: Simpan Nilai STS (UTS).
     */
    public function simpanUts(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $utsData = $request->input('sts', $request->input('uts', []));
        $submitMode = $request->input('submit_mode', 'stay');

        $this->simpanSumatifKomponen($kelas, $mapel, $tahun, $semester, 'sts', $utsData);

        $targetTab = $submitMode === 'kembali' ? 'mapel' : 'sts';

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => $targetTab,
            'tahun' => $tahun,
        ])->with('success', 'Nilai STS untuk '.$mapel->nama.' berhasil disimpan.');
    }

    /**
     * Lembar 3: Simpan Nilai Semester (SAS / UAS).
     */
    public function simpanUas(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $uasData = $request->input('sas', $request->input('uas', []));
        $submitMode = $request->input('submit_mode', 'stay');

        $this->simpanSumatifKomponen($kelas, $mapel, $tahun, $semester, 'sas', $uasData);

        $targetTab = $submitMode === 'kembali' ? 'mapel' : 'sas';

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => $targetTab,
            'tahun' => $tahun,
        ])->with('success', 'Nilai SAS (Semester) untuk '.$mapel->nama.' berhasil disimpan.');
    }

    /**
     * Simpan satu komponen sumatif (STS atau SAS), sinkronkan rata formatif & komponen pasangan,
     * lalu hitung ulang Nilai Rapor & Predikat satu arah.
     *
     * @param  array<int|string, mixed>  $nilaiData
     */
    protected function simpanSumatifKomponen(
        Kelas $kelas,
        MataPelajaran $mapel,
        int $tahun,
        string $semester,
        string $periode,
        array $nilaiData,
    ): void {
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;
        $fase = $kelas->fase ?? 'A';
        $validKsIds = array_flip(
            $kelas->kelasSiswa()
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all()
        );

        DB::transaction(function () use (
            $nilaiData,
            $validKsIds,
            $mapel,
            $tahun,
            $semester,
            $periode,
            $bobotFormatif,
            $bobotUts,
            $bobotUas,
            $fase
        ) {
            foreach ($nilaiData as $ksId => $rawVal) {
                $ksIdStr = (string) $ksId;
                if (! ctype_digit($ksIdStr) || ! isset($validKsIds[(int) $ksIdStr])) {
                    continue;
                }
                $ksId = (int) $ksIdStr;

                $val = null;
                if ($rawVal !== null && trim((string) $rawVal) !== '') {
                    $val = max(0, min(100, (float) str_replace(',', '.', trim((string) $rawVal))));
                }

                Nilai::updateOrCreate([
                    'kelas_siswa_id' => $ksId,
                    'mapel_id' => $mapel->id,
                    'periode' => $periode,
                ], [
                    'sumatif' => $val,
                ]);

                $rapor = HitungNilaiService::syncFormatifToRaporMapel((int) $ksId, $mapel, $tahun, $semester)
                    ?? NilaiRaporMapel::firstOrNew([
                        'kelas_siswa_id' => $ksId,
                        'mapel_id' => $mapel->id,
                        'tahun' => $tahun,
                        'semester' => $semester,
                    ]);

                if ($rapor->is_locked) {
                    continue;
                }

                if ($periode === 'sts') {
                    $uasDariTabel = $rapor->nilai_uas ?? Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sas')
                        ->value('sumatif');

                    $rapor->nilai_uts = $val;
                    $rapor->nilai_uas = $uasDariTabel !== null ? (float) $uasDariTabel : null;
                } else {
                    $utsDariTabel = $rapor->nilai_uts ?? Nilai::where('kelas_siswa_id', $ksId)
                        ->where('mapel_id', $mapel->id)
                        ->where('periode', 'sts')
                        ->value('sumatif');

                    $rapor->nilai_uts = $utsDariTabel !== null ? (float) $utsDariTabel : null;
                    $rapor->nilai_uas = $val;
                }

                $rapor->nilai_rapor = $this->hitungNilaiRapor(
                    $rapor->rata_formatif !== null ? (float) $rapor->rata_formatif : null,
                    $rapor->nilai_uts !== null ? (float) $rapor->nilai_uts : null,
                    $rapor->nilai_uas !== null ? (float) $rapor->nilai_uas : null,
                    $bobotFormatif,
                    $bobotUts,
                    $bobotUas
                );
                $rapor->predikat = NilaiRaporMapel::hitungPredikat($rapor->nilai_rapor);
                HitungNilaiService::sinkronkanCatatanOtomatis($rapor, $mapel, $fase);
                $rapor->save();
            }
        });
    }

    /**
     * Lembar 4: Simpan Catatan Guru pada Nilai Rapor.
     */
    public function simpanRapor(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $catatanData = $request->input('catatan', []);

        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;
        $validKsIds = array_flip(
            $kelas->kelasSiswa()
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all()
        );

        foreach ($catatanData as $ksId => $catatanText) {
            $ksIdStr = (string) $ksId;
            if (! ctype_digit($ksIdStr) || ! isset($validKsIds[(int) $ksIdStr])) {
                continue;
            }
            $ksId = (int) $ksIdStr;

            $rapor = NilaiRaporMapel::firstOrNew([
                'kelas_siswa_id' => $ksId,
                'mapel_id' => $mapel->id,
                'tahun' => $tahun,
                'semester' => $semester,
            ]);

            if (! $rapor->is_locked) {
                // Pastikan nilai rapor dan predikat selalu sinkron
                $rapor->nilai_rapor = $this->hitungNilaiRapor(
                    $rapor->rata_formatif,
                    $rapor->nilai_uts,
                    $rapor->nilai_uas,
                    $bobotFormatif,
                    $bobotUts,
                    $bobotUas
                );
                $rapor->predikat = NilaiRaporMapel::hitungPredikat($rapor->nilai_rapor);
                $this->terapkanCatatanKeRapor($rapor, $mapel, $kelas->fase ?? 'A', (string) $catatanText);
                $rapor->save();
            }
        }

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'rapor',
            'tahun' => $tahun,
        ])->with('success', 'Catatan Guru untuk '.$mapel->nama.' berhasil disimpan.');
    }

    /**
     * Lembar 4: Simpan Catatan Rapor Siswa untuk SEMUA MATA PELAJARAN sekaligus.
     * Mendukung simpan biasa atau simpan & lanjut ke siswa berikutnya.
     */
    public function simpanRaporSiswa(Kelas $kelas, KelasSiswa $kelasSiswa, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);
        $this->ensureKelasSiswaInKelas($kelas, $kelasSiswa);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $catatanMapel = $request->input('catatan', []);
        $action = $request->input('action', 'simpan');

        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;
        $bulanSemester = $this->getBulanSemester($semester);

        $mapels = $kelas->mataPelajaran();

        $bulanKeys = array_keys($bulanSemester);
        foreach ($mapels as $m) {
            $catatanText = $catatanMapel[$m->id] ?? null;

            $rapor = NilaiRaporMapel::firstOrNew([
                'kelas_siswa_id' => $kelasSiswa->id,
                'mapel_id' => $m->id,
                'tahun' => $tahun,
                'semester' => $semester,
            ]);

            // Rata formatif gabungan (Ulangan Bulanan, Praktikum Bulanan, Tugas Harian, & Prak Agama)
            $allFormatif = NilaiFormatifBulanan::where('kelas_siswa_id', $kelasSiswa->id)
                ->where('mapel_id', $m->id)
                ->where('tahun', $tahun)
                ->whereIn('bulan', $bulanKeys)
                ->get()
                ->keyBy('bulan');
            $bulanNilai = [];
            $bulanPraktik = [];
            foreach ($bulanKeys as $bNum) {
                $fRec = $allFormatif->get($bNum);
                $bulanNilai[$bNum] = ($fRec && $fRec->nilai !== null) ? (float) $fRec->nilai : null;
                $bulanPraktik[$bNum] = ($fRec && $fRec->nilai_praktik !== null) ? (float) $fRec->nilai_praktik : null;
            }
            $harianMap = HitungNilaiService::getRataHarianPerBulan(
                [(int) $kelasSiswa->id],
                $kelas->id,
                $m->id,
                $tahun,
                $bulanKeys
            );
            $isAgamaMapel = method_exists($m, 'isAgama') ? $m->isAgama() : false;
            $hasilFormatif = HitungNilaiService::hitungRataFormatifDariKomponen(
                $bulanNilai,
                $bulanPraktik,
                $harianMap[$kelasSiswa->id] ?? [],
                $bulanKeys,
                $isAgamaMapel,
                $rapor->praktik_1 !== null ? (float) $rapor->praktik_1 : null,
                $rapor->praktik_2 !== null ? (float) $rapor->praktik_2 : null
            );
            $rataFormatif = $hasilFormatif['rata'];

            // UTS & UAS
            $utsRec = Nilai::where('kelas_siswa_id', $kelasSiswa->id)->where('mapel_id', $m->id)->where('periode', 'sts')->first();
            $uasRec = Nilai::where('kelas_siswa_id', $kelasSiswa->id)->where('mapel_id', $m->id)->where('periode', 'sas')->first();

            $valUts = $utsRec && $utsRec->sumatif !== null ? (float) $utsRec->sumatif : null;
            $valUas = $uasRec && $uasRec->sumatif !== null ? (float) $uasRec->sumatif : null;

            // Jika nilai UTS/UAS sudah ada di rapor tapi belum di tabel Nilai
            if ($valUts === null && $rapor->nilai_uts !== null) {
                $valUts = (float) $rapor->nilai_uts;
            }
            if ($valUas === null && $rapor->nilai_uas !== null) {
                $valUas = (float) $rapor->nilai_uas;
            }

            $nilaiRapor = $this->hitungNilaiRapor($rataFormatif, $valUts, $valUas, $bobotFormatif, $bobotUts, $bobotUas);
            $predikat = NilaiRaporMapel::hitungPredikat($nilaiRapor);

            if (! $rapor->is_locked) {
                $rapor->rata_formatif = $rataFormatif;
                $rapor->nilai_uts = $valUts;
                $rapor->nilai_uas = $valUas;
                $rapor->nilai_rapor = $nilaiRapor;
                $rapor->predikat = $predikat;
                if ($catatanText !== null && trim((string) $catatanText) !== '') {
                    $this->terapkanCatatanKeRapor($rapor, $m, $kelas->fase ?? 'A', (string) $catatanText);
                } else {
                    HitungNilaiService::sinkronkanCatatanOtomatis($rapor, $m, $kelas->fase ?? 'A');
                }
                $rapor->save();
            }
        }

        // Kehadiran Siswa (terpadu lintas STS/SAS)
        if ($request->has('kehadiran')) {
            $kehadiranData = $request->input('kehadiran', []);
            HitungNilaiService::simpanKehadiranTerpadu(
                $kelasSiswa->id,
                max(0, (int) ($kehadiranData['sakit'] ?? 0)),
                max(0, (int) ($kehadiranData['izin'] ?? 0)),
                max(0, (int) ($kehadiranData['alpa'] ?? 0))
            );
        }

        $namaSiswa = $kelasSiswa->siswa->nama ?? 'Siswa';

        if ($action === 'simpan_lanjut') {
            $allSiswaIds = $kelas->kelasSiswa()
                ->with('siswa')
                ->get()
                ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
                ->pluck('id')
                ->values()
                ->toArray();

            $currentIndex = array_search($kelasSiswa->id, $allSiswaIds);
            if ($currentIndex !== false && $currentIndex < count($allSiswaIds) - 1) {
                $nextSiswaId = $allSiswaIds[$currentIndex + 1];

                return redirect()->route('kelas.input-nilai', [
                    'kelas' => $kelas->id,
                    'tab' => 'rapor',
                    'kelas_siswa_id' => $nextSiswaId,
                    'tahun' => $tahun,
                ])->with('success', "Catatan rapor {$namaSiswa} berhasil disimpan! Beralih ke siswa berikutnya.");
            }
        }

        return redirect()->route('kelas.input-nilai', [
            'kelas' => $kelas->id,
            'tab' => 'rapor',
            'kelas_siswa_id' => $kelasSiswa->id,
            'tahun' => $tahun,
        ])->with('success', "Catatan rapor {$namaSiswa} (Semua Mapel) berhasil disimpan.");
    }

    /**
     * Generator template saran catatan otomatis berdasarkan CP Kurikulum Merdeka resmi, Fase kelas, dan Nilai.
     */
    public function generateSaranCatatan(string $namaMapel, ?string $predikat, string $fase = 'A', ?float $nilai = null): string
    {
        if ($nilai === null && $predikat !== null) {
            switch ($predikat) {
                case 'A': $nilai = 90.0;
                    break;
                case 'B': $nilai = 82.0;
                    break;
                case 'C': $nilai = 70.0;
                    break;
                case 'D': $nilai = 55.0;
                    break;
            }
        }

        return HitungNilaiService::generateDeskripsiCpKurikulumMerdeka($namaMapel, $nilai, $fase, $predikat);
    }

    /**
     * Terapkan perubahan catatan guru sambil menandai apakah catatan diedit manual atau otomatis.
     */
    protected function terapkanCatatanKeRapor(
        NilaiRaporMapel $rapor,
        MataPelajaran $mapel,
        string $fase,
        string $rawCatatan,
        bool $resetOtomatis = false,
    ): void {
        if ($rapor->is_locked) {
            return;
        }

        $trimmed = trim($rawCatatan);

        if ($resetOtomatis || $trimmed === '') {
            $rapor->catatan_manual = false;
            $rapor->catatan = null;
            HitungNilaiService::sinkronkanCatatanOtomatis($rapor, $mapel, $fase);

            return;
        }

        $autoSaatIni = $rapor->nilai_rapor !== null && $rapor->predikat !== null
            ? HitungNilaiService::generateDeskripsiCpKurikulumMerdeka($mapel, (float) $rapor->nilai_rapor, $fase, $rapor->predikat)
            : null;

        $rapor->catatan = $trimmed;
        $rapor->catatan_manual = $autoSaatIni === null || $trimmed !== $autoSaatIni;
    }

    /**
     * Kunci Nilai Rapor Mata Pelajaran (Disetujui Kepala Sekolah).
     */
    public function kunciNilai(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        $this->authorizeAkses($kelas, false);

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);

        $ksIds = $kelas->kelasSiswa()->pluck('id');

        NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->update([
                'is_locked' => true,
                'locked_at' => now(),
                'locked_by' => auth()->id(),
            ]);

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'rapor',
            'tahun' => $tahun,
        ])->with('success', 'Nilai Rapor '.$mapel->nama.' berhasil dikunci dan disahkan.');
    }

    /**
     * Buka Kunci Nilai Rapor Mata Pelajaran (Admin Only).
     */
    public function bukaKunciNilai(Kelas $kelas, MataPelajaran $mapel, Request $request): RedirectResponse
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Hanya Administrator yang berhak membuka kunci nilai.');
        }

        $kelas->loadMissing('tahunAjaran');
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);

        $ksIds = $kelas->kelasSiswa()->pluck('id');

        NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->update([
                'is_locked' => false,
                'locked_at' => null,
                'locked_by' => null,
            ]);

        return redirect()->route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'rapor',
            'tahun' => $tahun,
        ])->with('success', 'Kunci Nilai Rapor '.$mapel->nama.' berhasil dibuka. Guru dapat melakukan pengeditan kembali.');
    }

    /**
     * Cetak Lembar Nilai Formatif 1 Siswa (1 Siswa 1 Halaman F4).
     */
    public function cetakFormatifSiswaPdf(Kelas $kelas, MataPelajaran $mapel, KelasSiswa $kelasSiswa, Request $request)
    {
        $this->authorizeAkses($kelas);
        $this->ensureKelasSiswaInKelas($kelas, $kelasSiswa);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah']);
        $kelasSiswa->load('siswa');
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $siswa = $kelasSiswa->siswa;
        $tahunAjaran = $kelas->tahunAjaran;
        $semester = $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);

        $bulanSemester = $this->getBulanSemester($semester);
        $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        $kkm = $kelas->getKkmForMapel($mapel);

        // Ambil nilai formatif bulanan siswa ini untuk mapel ini
        $nilaiBulananList = NilaiFormatifBulanan::where('kelas_siswa_id', $kelasSiswa->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', array_keys($bulanSemester))
            ->get()
            ->keyBy('bulan');

        $rapor = NilaiRaporMapel::where('kelas_siswa_id', $kelasSiswa->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->first();
        $catatanGuru = $rapor ? $rapor->catatan : '';

        $jenisFormatif = $mapel->getJenisFormatif();
        $isAgama = $jenisFormatif === 'agama';
        $isPjok = $jenisFormatif === 'pjok';

        $baris = [];
        $terisi = [];
        $countTuntas = 0;

        $bIdx = 0;
        foreach ($bulanSemester as $bNum => $bNama) {
            $bIdx++;
            $rec = $nilaiBulananList->get($bNum);
            $val = ($rec && $rec->nilai !== null) ? (float) $rec->nilai : null;
            if ($val !== null) {
                $terisi[] = $val;
                if ($val >= $kkm) {
                    $countTuntas++;
                }
            }

            if ($isPjok) {
                // PJOK: Formatif Teori & Praktikum per bulan
                $baris[] = [
                    'bulan_nomor' => $bNum,
                    'bulan_nama' => $bNama.' (Formatif)',
                    'lingkup_materi' => 'Formatif Teori & Pengetahuan '.$bNama,
                    'kkm' => $kkm,
                    'nilai' => $val,
                    'nilai_format' => $val !== null ? HitungNilaiService::formatAngka($val) : '-',
                    'keterangan' => $val !== null ? ($val >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                ];

                $valPrak = ($rec && $rec->nilai_praktik !== null) ? (float) $rec->nilai_praktik : null;
                if ($valPrak !== null) {
                    $terisi[] = $valPrak;
                    if ($valPrak >= $kkm) {
                        $countTuntas++;
                    }
                }
                $baris[] = [
                    'bulan_nomor' => $bNum,
                    'bulan_nama' => $bNama.' (Praktik)',
                    'lingkup_materi' => 'Praktikum Gerak, Kebugaran & Olahraga '.$bNama,
                    'kkm' => $kkm,
                    'nilai' => $valPrak,
                    'nilai_format' => $valPrak !== null ? HitungNilaiService::formatAngka($valPrak) : '-',
                    'keterangan' => $valPrak !== null ? ($valPrak >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                ];
            } else {
                $baris[] = [
                    'bulan_nomor' => $bNum,
                    'bulan_nama' => $bNama,
                    'lingkup_materi' => $rec->lingkup_materi ?? 'Ulangan Formatif '.$bNama,
                    'kkm' => $kkm,
                    'nilai' => $val,
                    'nilai_format' => $val !== null ? HitungNilaiService::formatAngka($val) : '-',
                    'keterangan' => $val !== null ? ($val >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                ];

                // Agama: Sisipkan Praktik 1 sebelum UTS (setelah bulan ke-3)
                if ($isAgama && $bIdx === 3) {
                    $valPrak1 = ($rapor && $rapor->praktik_1 !== null) ? (float) $rapor->praktik_1 : null;
                    if ($valPrak1 !== null) {
                        $terisi[] = $valPrak1;
                        if ($valPrak1 >= $kkm) {
                            $countTuntas++;
                        }
                    }
                    $baris[] = [
                        'bulan_nomor' => 991,
                        'bulan_nama' => 'Praktik 1 (Pra-UTS)',
                        'lingkup_materi' => 'Uji Praktik Ibadah / Kinerja Keagamaan Pra-UTS',
                        'kkm' => $kkm,
                        'nilai' => $valPrak1,
                        'nilai_format' => $valPrak1 !== null ? HitungNilaiService::formatAngka($valPrak1) : '-',
                        'keterangan' => $valPrak1 !== null ? ($valPrak1 >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                    ];
                }

                // Agama: Sisipkan Praktik 2 sebelum ujian akhir (setelah bulan ke-6)
                if ($isAgama && $bIdx === count($bulanSemester)) {
                    $valPrak2 = ($rapor && $rapor->praktik_2 !== null) ? (float) $rapor->praktik_2 : null;
                    if ($valPrak2 !== null) {
                        $terisi[] = $valPrak2;
                        if ($valPrak2 >= $kkm) {
                            $countTuntas++;
                        }
                    }
                    $baris[] = [
                        'bulan_nomor' => 992,
                        'bulan_nama' => 'Praktik 2 (Pra-UAS)',
                        'lingkup_materi' => 'Uji Praktik Ibadah / Kinerja Keagamaan Pra-UAS',
                        'kkm' => $kkm,
                        'nilai' => $valPrak2,
                        'nilai_format' => $valPrak2 !== null ? HitungNilaiService::formatAngka($valPrak2) : '-',
                        'keterangan' => $valPrak2 !== null ? ($valPrak2 >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                    ];
                }
            }
        }

        $rataFormatif = count($terisi) > 0 ? round(array_sum($terisi) / count($terisi), 1) : null;
        $rataFormat = $rataFormatif !== null ? HitungNilaiService::formatAngka($rataFormatif) : '-';
        $statusAkhir = $rataFormatif !== null ? ($rataFormatif >= $kkm ? 'Tuntas' : 'Perlu Pendampingan') : 'Belum Lengkap';

        $tanggalCetak = Carbon::now();
        $printConfig = ($sekolah ?? new Sekolah)->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation'),
            $request->input('margin')
        );

        $pdf = Pdf::loadView('kelas.mapel.pdf_formatif_siswa', compact(
            'kelas',
            'mapel',
            'kelasSiswa',
            'siswa',
            'sekolah',
            'guruPengampu',
            'tahunAjaran',
            'semester',
            'tahun',
            'kkm',
            'baris',
            'rataFormatif',
            'rataFormat',
            'statusAkhir',
            'countTuntas',
            'terisi',
            'catatanGuru',
            'tanggalCetak',
            'printConfig'
        ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

        $cleanSiswa = preg_replace('/[^a-zA-Z0-9]+/', '_', $siswa->nama);
        $cleanMapel = preg_replace('/[^a-zA-Z0-9]+/', '_', $mapel->nama);
        $filename = "Formatif_{$cleanMapel}_{$cleanSiswa}_{$tahun}.pdf";

        return $pdf->stream($filename);
    }

    /**
     * Cetak PDF Rekap Nilai Formatif (Per Bulan atau 1 Semester Penuh untuk Mapel Ini).
     */
    public function cetakFormatifPdf(Kelas $kelas, MataPelajaran $mapel, Request $request)
    {
        $this->authorizeAkses($kelas);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah']);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        $kkm = $kelas->getKkmForMapel($mapel);

        $mode = strtolower((string) $request->input('mode', 'bulan'));
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $bulan = $request->filled('bulan')
            ? (int) $request->input('bulan')
            : $kelas->bulanDefault($semester);

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');
        $tanggalCetak = Carbon::now();
        $printConfig = ($sekolah ?? new Sekolah)->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation'),
            $request->input('margin')
        );

        if ($mode === 'semester') {
            $bulanSemester = $this->getBulanSemester($semester);
            $jenisFormatif = $mapel->getJenisFormatif();
            $isAgama = $jenisFormatif === 'agama';
            $isPjok = $jenisFormatif === 'pjok';

            $allFormatif = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
                ->where('mapel_id', $mapel->id)
                ->where('tahun', $tahun)
                ->whereIn('bulan', array_keys($bulanSemester))
                ->get()
                ->groupBy('kelas_siswa_id');

            $nilaiRaporList = $isAgama ? NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                ->where('mapel_id', $mapel->id)
                ->where('tahun', $tahun)
                ->where('semester', $semester)
                ->get()
                ->keyBy('kelas_siswa_id') : collect();

            $baris = [];
            $totalRata = 0;
            $countRata = 0;
            $countTuntas = 0;

            foreach ($kelasSiswaList as $idx => $ks) {
                $fSiswa = $allFormatif->get($ks->id, collect())->keyBy('bulan');
                $recRapor = $nilaiRaporList->get($ks->id);
                $bulanNilai = [];
                $bulanPraktik = [];
                $terisi = [];

                foreach ($bulanSemester as $bNum => $bNama) {
                    $rec = $fSiswa->get($bNum);
                    $val = ($rec && $rec->nilai !== null) ? (float) $rec->nilai : null;
                    $bulanNilai[$bNum] = $val;
                    if ($val !== null) {
                        $terisi[] = $val;
                    }
                    if ($isPjok) {
                        $valP = ($rec && $rec->nilai_praktik !== null) ? (float) $rec->nilai_praktik : null;
                        $bulanPraktik[$bNum] = $valP;
                        if ($valP !== null) {
                            $terisi[] = $valP;
                        }
                    }
                }

                $prak1 = null;
                $prak2 = null;
                if ($isAgama && $recRapor) {
                    $prak1 = $recRapor->praktik_1 !== null ? (float) $recRapor->praktik_1 : null;
                    $prak2 = $recRapor->praktik_2 !== null ? (float) $recRapor->praktik_2 : null;
                    if ($prak1 !== null) {
                        $terisi[] = $prak1;
                    }
                    if ($prak2 !== null) {
                        $terisi[] = $prak2;
                    }
                }

                $rata = count($terisi) > 0 ? round(array_sum($terisi) / count($terisi), 1) : null;
                if ($rata !== null) {
                    $totalRata += $rata;
                    $countRata++;
                    if ($rata >= $kkm) {
                        $countTuntas++;
                    }
                }

                $baris[] = [
                    'no' => $idx + 1,
                    'nis' => $ks->siswa->nis,
                    'nama' => $ks->siswa->nama,
                    'jk' => $ks->siswa->jenis_kelamin,
                    'bulan_nilai' => $bulanNilai,
                    'bulan_praktik' => $bulanPraktik,
                    'praktik_1' => $prak1,
                    'praktik_2' => $prak2,
                    'rata' => $rata,
                    'rata_format' => $rata !== null ? HitungNilaiService::formatAngka($rata) : '–',
                    'keterangan' => $rata !== null ? ($rata >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
                ];
            }

            $rataKelas = $countRata > 0 ? round($totalRata / $countRata, 1) : 0;
            $persenTuntas = $countRata > 0 ? round(($countTuntas / $countRata) * 100) : 0;

            $pdf = Pdf::loadView('kelas.mapel.pdf_formatif_semester', compact(
                'kelas',
                'mapel',
                'sekolah',
                'guruPengampu',
                'kkm',
                'tahun',
                'semester',
                'bulanSemester',
                'isAgama',
                'isPjok',
                'baris',
                'rataKelas',
                'countRata',
                'countTuntas',
                'persenTuntas',
                'tanggalCetak',
                'printConfig'
            ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

            $filename = 'Rekap_Formatif_Semester_'.str_replace(' ', '_', $mapel->nama).'_'.$tahun.'.pdf';

            return $pdf->stream($filename);
        }

        $daftarBulan = NilaiFormatifBulanan::NAMA_BULAN;
        $namaBulan = $daftarBulan[$bulan] ?? "Bulan {$bulan}";

        $nilaiList = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('kelas_siswa_id');

        $baris = [];
        $totalNilai = 0;
        $countNilai = 0;
        $countTuntas = 0;

        foreach ($kelasSiswaList as $idx => $ks) {
            $rec = $nilaiList->get($ks->id);
            $val = ($rec && $rec->nilai !== null) ? (float) $rec->nilai : null;

            if ($val !== null) {
                $totalNilai += $val;
                $countNilai++;
                if ($val >= $kkm) {
                    $countTuntas++;
                }
            }

            $baris[] = [
                'no' => $idx + 1,
                'nis' => $ks->siswa->nis,
                'nisn' => $ks->siswa->nisn ?? '-',
                'nama' => $ks->siswa->nama,
                'jk' => $ks->siswa->jenis_kelamin,
                'nilai' => $val,
                'nilai_format' => $val !== null ? HitungNilaiService::formatAngka($val) : '-',
                'keterangan' => $val !== null ? ($val >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
            ];
        }

        $rataRata = $countNilai > 0 ? round($totalNilai / $countNilai, 1) : 0;
        $persenTuntas = $countNilai > 0 ? round(($countTuntas / $countNilai) * 100) : 0;

        $pdf = Pdf::loadView('kelas.mapel.pdf_formatif_bulan', compact(
            'kelas',
            'mapel',
            'sekolah',
            'guruPengampu',
            'kkm',
            'bulan',
            'tahun',
            'namaBulan',
            'baris',
            'rataRata',
            'countNilai',
            'countTuntas',
            'persenTuntas',
            'tanggalCetak',
            'printConfig'
        ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

        $filename = 'Rekap_Formatif_'.str_replace(' ', '_', $mapel->nama).'_'.$namaBulan.'_'.$tahun.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak Lembar Rekapitulasi Nilai UTS (Sumatif Tengah Semester) Mata Pelajaran (F4 PDF).
     * Terpisah dari Lembar Raport Peserta Didik.
     */
    public function cetakUtsPdf(Kelas $kelas, MataPelajaran $mapel, Request $request)
    {
        $this->authorizeAkses($kelas);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah']);
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        $kkm = $kelas->getKkmForMapel($mapel);

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        $nilaiUtsList = Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sts')
            ->get()
            ->keyBy('kelas_siswa_id');

        $nilaiRaporList = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $baris = [];
        $totalNilai = 0;
        $countNilai = 0;
        $countTuntas = 0;

        foreach ($kelasSiswaList as $idx => $ks) {
            $recUts = $nilaiUtsList->get($ks->id);
            $val = ($recUts && $recUts->sumatif !== null) ? (float) $recUts->sumatif : null;

            if ($val === null && $recRapor = $nilaiRaporList->get($ks->id)) {
                if ($recRapor->nilai_uts !== null) {
                    $val = (float) $recRapor->nilai_uts;
                }
            }

            if ($val !== null) {
                $totalNilai += $val;
                $countNilai++;
                if ($val >= $kkm) {
                    $countTuntas++;
                }
            }

            $baris[] = [
                'no' => $idx + 1,
                'nis' => $ks->siswa->nis,
                'nisn' => $ks->siswa->nisn ?? '-',
                'nama' => $ks->siswa->nama,
                'jk' => $ks->siswa->jenis_kelamin,
                'nilai' => $val,
                'nilai_format' => $val !== null ? HitungNilaiService::formatAngka($val) : '-',
                'keterangan' => $val !== null ? ($val >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
            ];
        }

        $rataRata = $countNilai > 0 ? round($totalNilai / $countNilai, 1) : 0;
        $persenTuntas = $countNilai > 0 ? round(($countTuntas / $countNilai) * 100) : 0;
        $tanggalCetak = Carbon::now();
        $printConfig = ($sekolah ?? new Sekolah)->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation'),
            $request->input('margin')
        );

        $pdf = Pdf::loadView('kelas.mapel.pdf_uts', compact(
            'kelas',
            'mapel',
            'sekolah',
            'guruPengampu',
            'kkm',
            'tahun',
            'semester',
            'baris',
            'rataRata',
            'countNilai',
            'countTuntas',
            'persenTuntas',
            'tanggalCetak',
            'printConfig'
        ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

        $filename = 'Daftar_Nilai_UTS_'.str_replace(' ', '_', $mapel->nama).'_Kelas_'.str_replace(' ', '_', $kelas->nama).'_'.$tahun.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak Lembar Rekapitulasi Nilai SAS / UAS (Sumatif Akhir Semester) Mata Pelajaran (F4 PDF).
     * Terpisah dari Lembar Raport Peserta Didik.
     */
    public function cetakUasPdf(Kelas $kelas, MataPelajaran $mapel, Request $request)
    {
        $this->authorizeAkses($kelas);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah']);
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        $kkm = $kelas->getKkmForMapel($mapel);

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        $nilaiUasList = Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sas')
            ->get()
            ->keyBy('kelas_siswa_id');

        $nilaiRaporList = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $baris = [];
        $totalNilai = 0;
        $countNilai = 0;
        $countTuntas = 0;

        foreach ($kelasSiswaList as $idx => $ks) {
            $recUas = $nilaiUasList->get($ks->id);
            $val = ($recUas && $recUas->sumatif !== null) ? (float) $recUas->sumatif : null;

            if ($val === null && $recRapor = $nilaiRaporList->get($ks->id)) {
                if ($recRapor->nilai_uas !== null) {
                    $val = (float) $recRapor->nilai_uas;
                }
            }

            if ($val !== null) {
                $totalNilai += $val;
                $countNilai++;
                if ($val >= $kkm) {
                    $countTuntas++;
                }
            }

            $baris[] = [
                'no' => $idx + 1,
                'nis' => $ks->siswa->nis,
                'nisn' => $ks->siswa->nisn ?? '-',
                'nama' => $ks->siswa->nama,
                'jk' => $ks->siswa->jenis_kelamin,
                'nilai' => $val,
                'nilai_format' => $val !== null ? HitungNilaiService::formatAngka($val) : '-',
                'keterangan' => $val !== null ? ($val >= $kkm ? 'Tuntas' : 'Belum Tuntas') : 'Belum Diisi',
            ];
        }

        $rataRata = $countNilai > 0 ? round($totalNilai / $countNilai, 1) : 0;
        $persenTuntas = $countNilai > 0 ? round(($countTuntas / $countNilai) * 100) : 0;
        $tanggalCetak = Carbon::now();
        $printConfig = ($sekolah ?? new Sekolah)->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation'),
            $request->input('margin')
        );

        $pdf = Pdf::loadView('kelas.mapel.pdf_uas', compact(
            'kelas',
            'mapel',
            'sekolah',
            'guruPengampu',
            'kkm',
            'tahun',
            'semester',
            'baris',
            'rataRata',
            'countNilai',
            'countTuntas',
            'persenTuntas',
            'tanggalCetak',
            'printConfig'
        ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

        $filename = 'Daftar_Nilai_SAS_'.str_replace(' ', '_', $mapel->nama).'_Kelas_'.str_replace(' ', '_', $kelas->nama).'_'.$tahun.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak Lembar Rekapitulasi Nilai Rapor Mata Pelajaran (F4 PDF).
     * Menampilkan Formatif, STS, SAS, Nilai Rapor, Predikat, dan Catatan Guru.
     */
    public function cetakRaporMapelPdf(Kelas $kelas, MataPelajaran $mapel, Request $request)
    {
        $this->authorizeAkses($kelas);

        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'mapelKkm']);
        $semester = $request->filled('semester')
            ? strtolower((string) $request->input('semester'))
            : $kelas->semesterDefault();
        $tahun = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $kelas->tahunKalenderDefault($semester);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        $kkm = $kelas->getKkmForMapel($mapel);

        $bobotFormatif = $sekolah ? $sekolah->getBobotFormatif() : 40;
        $bobotUts = $sekolah ? $sekolah->getBobotUts() : 30;
        $bobotUas = $sekolah ? $sekolah->getBobotUas() : 30;

        $bulanSemester = $this->getBulanSemester($semester);
        $jenisFormatif = $mapel->getJenisFormatif();
        $isAgama = $jenisFormatif === 'agama';
        $isPjok = $jenisFormatif === 'pjok';

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        $allFormatif = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', array_keys($bulanSemester))
            ->get()
            ->groupBy('kelas_siswa_id');

        $nilaiUtsList = Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sts')
            ->get()
            ->keyBy('kelas_siswa_id');

        $nilaiUasList = Nilai::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('periode', 'sas')
            ->get()
            ->keyBy('kelas_siswa_id');

        $nilaiRaporList = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->where('semester', $semester)
            ->get()
            ->keyBy('kelas_siswa_id');

        $baris = [];
        $totalRapor = 0;
        $countLengkap = 0;
        $countTuntas = 0;

        foreach ($kelasSiswaList as $idx => $ks) {
            $recRapor = $nilaiRaporList->get($ks->id);
            $fList = $allFormatif->get($ks->id, collect());
            $terisiFmt = $fList->whereNotNull('nilai')->pluck('nilai')->map(fn ($v) => (float) $v)->toArray();

            if ($isPjok) {
                foreach ($fList as $rec) {
                    if ($rec->nilai_praktik !== null) {
                        $terisiFmt[] = (float) $rec->nilai_praktik;
                    }
                }
            }
            if ($isAgama && $recRapor) {
                if ($recRapor->praktik_1 !== null) {
                    $terisiFmt[] = (float) $recRapor->praktik_1;
                }
                if ($recRapor->praktik_2 !== null) {
                    $terisiFmt[] = (float) $recRapor->praktik_2;
                }
            }

            $rataFormatif = count($terisiFmt) > 0 ? round(array_sum($terisiFmt) / count($terisiFmt), 1) : null;

            $recUts = $nilaiUtsList->get($ks->id);
            $valUts = ($recUts && $recUts->sumatif !== null) ? (float) $recUts->sumatif : ($recRapor && $recRapor->nilai_uts !== null ? (float) $recRapor->nilai_uts : null);

            $recUas = $nilaiUasList->get($ks->id);
            $valUas = ($recUas && $recUas->sumatif !== null) ? (float) $recUas->sumatif : ($recRapor && $recRapor->nilai_uas !== null ? (float) $recRapor->nilai_uas : null);

            $nilaiRapor = $this->hitungNilaiRapor($rataFormatif, $valUts, $valUas, $bobotFormatif, $bobotUts, $bobotUas);
            $predikat = NilaiRaporMapel::hitungPredikat($nilaiRapor);

            if ($nilaiRapor !== null) {
                $totalRapor += $nilaiRapor;
                $countLengkap++;
                if ($nilaiRapor >= $kkm) {
                    $countTuntas++;
                }
            }

            $baris[] = [
                'no' => $idx + 1,
                'nis' => $ks->siswa->nis,
                'nama' => $ks->siswa->nama,
                'formatif_format' => $rataFormatif !== null ? HitungNilaiService::formatAngka($rataFormatif) : '–',
                'sts_format' => $valUts !== null ? HitungNilaiService::formatAngka($valUts) : '–',
                'sas_format' => $valUas !== null ? HitungNilaiService::formatAngka($valUas) : '–',
                'nilai_rapor' => $nilaiRapor,
                'rapor_format' => $nilaiRapor !== null ? HitungNilaiService::formatAngka($nilaiRapor) : '–',
                'predikat' => $predikat ?? '–',
                'catatan' => $recRapor && ! empty(trim((string) $recRapor->catatan)) ? trim((string) $recRapor->catatan) : '–',
            ];
        }

        $rataRataRapor = $countLengkap > 0 ? round($totalRapor / $countLengkap, 1) : null;
        $persenTuntas = $countLengkap > 0 ? round(($countTuntas / $countLengkap) * 100) : 0;
        $tanggalCetak = Carbon::now();
        $printConfig = ($sekolah ?? new Sekolah)->resolvePrintConfig(
            $request->input('paper'),
            $request->input('orientation'),
            $request->input('margin')
        );

        $pdf = Pdf::loadView('kelas.mapel.pdf_rapor_mapel', compact(
            'kelas',
            'mapel',
            'sekolah',
            'guruPengampu',
            'kkm',
            'tahun',
            'semester',
            'bobotFormatif',
            'bobotUts',
            'bobotUas',
            'baris',
            'rataRataRapor',
            'countLengkap',
            'countTuntas',
            'persenTuntas',
            'tanggalCetak',
            'printConfig'
        ))->setPaper($printConfig['dompdf_paper'], $printConfig['orientation']);

        $filename = 'Lembar_Nilai_Rapor_'.str_replace(' ', '_', $mapel->nama).'_Kelas_'.str_replace(' ', '_', $kelas->nama).'_'.$tahun.'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Hitung Nilai Rapor Akhir dengan Bobot & Pengaman Nilai Kosong.
     * Mengembalikan null jika ada komponen wajib (bobot > 0) yang belum lengkap.
     */
    protected function hitungNilaiRapor(?float $rataFormatif, ?float $uts, ?float $uas, int $bobotF, int $bobotUts, int $bobotUas): ?float
    {
        return HitungNilaiService::hitungNilaiRaporKomponen(
            $rataFormatif,
            $uts,
            $uas,
            $bobotF,
            $bobotUts,
            $bobotUas,
            true
        );
    }

    /**
     * Daftar bulan per semester.
     * Ganjil: Juli - Desember (Bulan 7 - 12)
     * Genap: Januari - Juni (Bulan 1 - 6)
     */
    protected function getBulanSemester(string $semester): array
    {
        if ($semester === 'genap') {
            return [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
            ];
        }

        return [
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    /**
     * Otorisasi Hak Akses.
     */
    protected function authorizeAkses(Kelas $kelas, bool $allowKepsekReadOnly = true): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }

        // Kepala Sekolah hanya diizinkan pada akses baca/pantau & cetak (Read-Only)
        if ($user->isKepsek()) {
            if ($allowKepsekReadOnly) {
                return;
            }
            abort(403, 'Akun Kepala Sekolah hanya memiliki akses pantau (Read-Only).');
        }

        // Admin, Wali Kelas dari kelas ini, atau Guru yang ditugaskan di kelas ini
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isWali() && (int) $kelas->wali_id === (int) $user->id) {
            return;
        }

        if ($user->isGuru() && $user->hasAnyPenugasanInKelas($kelas)) {
            return;
        }

        abort(403, 'Anda tidak memiliki hak akses untuk menginput nilai pada kelas ini.');
    }
}
