<?php

namespace App\Http\Controllers;

use App\Models\AbsensiHarian;
use App\Models\KehadiranBulanan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Services\HitungNilaiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AbsensiHarianController extends Controller
{
    /**
     * Dashboard / Hub Absensi Harian:
     * Menyajikan akses cepat untuk Wali Kelas, Guru Pendidikan Agama, dan Guru PJOK.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));
        $tanggalObj = Carbon::parse($tanggal)->locale('id');

        $tahunAktif = TahunAjaran::aktif()->first();

        $kelasQuery = Kelas::with(['wali', 'tahunAjaran', 'kelasSiswa', 'guruPengampu.mapel', 'guruPengampu.user'])
            ->withCount('kelasSiswa')
            ->orderBy('nama');

        if ($tahunAktif) {
            $kelasQuery->where('tahun_ajaran_id', $tahunAktif->id);
        }

        $allKelas = $kelasQuery->get();

        // HANYA TAMPILKAN KELAS YANG DIAMPU jika bukan Admin / Kepsek
        if (! $user->isAdmin() && ! $user->isKepsek()) {
            $kelasList = $allKelas->filter(function ($k) use ($user) {
                return $user->hasAnyPenugasanInKelas($k);
            })->values();
        } else {
            $kelasList = $allKelas;
        }

        // Cari mata pelajaran Agama & PJOK
        $mapelAgama = MataPelajaran::where('nama', 'like', '%Agama%')->first();
        $mapelPjok = MataPelajaran::where('nama', 'like', '%PJOK%')->orWhere('nama', 'like', '%Jasmani%')->first();

        // Ringkasan Kehadiran Hari Ini (berdasarkan rombel yang ditampilkan ke pengguna)
        $tampilKsIds = $kelasList->flatMap(fn ($k) => $k->kelasSiswa)->pluck('id');
        $totalSiswaTampil = $tampilKsIds->count();
        $absenHariIni = AbsensiHarian::whereIn('kelas_siswa_id', $tampilKsIds)
            ->whereDate('tanggal', $tanggal)
            ->get();

        $absenUmumHariIni = $absenHariIni->whereNull('mapel_id');
        $terisiUmumCount = $absenUmumHariIni->pluck('kelas_siswa_id')->unique()->count();

        $stats = [
            'total_siswa' => $totalSiswaTampil,
            'total_absen' => $absenHariIni->count(),
            'belum_diisi' => max(0, $totalSiswaTampil - $terisiUmumCount),
            'hadir' => $absenHariIni->where('status', 'H')->count(),
            'sakit' => $absenHariIni->where('status', 'S')->count(),
            'izin' => $absenHariIni->where('status', 'I')->count(),
            'alpa' => $absenHariIni->where('status', 'A')->count(),
        ];

        // Status per kelas untuk hari ini
        $statusKelasHariIni = [];
        foreach ($kelasList as $k) {
            $ksIds = $k->kelasSiswa->pluck('id');
            $totalSiswaKelas = $ksIds->count();
            $absenK = $absenHariIni->whereIn('kelas_siswa_id', $ksIds);

            // Cek status masing-masing tipe
            $umum = $absenK->whereNull('mapel_id');
            $agama = $mapelAgama ? $absenK->where('mapel_id', $mapelAgama->id) : collect();
            $pjok = $mapelPjok ? $absenK->where('mapel_id', $mapelPjok->id) : collect();

            $statusKelasHariIni[$k->id] = [
                'total_siswa' => $totalSiswaKelas,
                'wali_terisi' => $umum->count() > 0,
                'wali_terisi_count' => $umum->count(),
                'wali_hadir' => $umum->where('status', 'H')->count(),
                'wali_absen' => $umum->whereIn('status', ['S', 'I', 'A'])->count(),
                'agama_terisi' => $agama->count() > 0,
                'agama_terisi_count' => $agama->count(),
                'pjok_terisi' => $pjok->count() > 0,
                'pjok_terisi_count' => $pjok->count(),
            ];
        }

        return view('absensi_harian.hub', compact(
            'kelasList',
            'tanggal',
            'tanggalObj',
            'mapelAgama',
            'mapelPjok',
            'stats',
            'statusKelasHariIni',
            'user'
        ));
    }

    /**
     * Halaman Input & Rekap Absensi Harian per Kelas.
     * Mendukung 3 Tipe:
     * - 'wali' : Absensi Harian Rombel oleh Wali Kelas
     * - 'agama': Absensi Sesi Pembelajaran Guru Pendidikan Agama
     * - 'pjok' : Absensi Sesi Pembelajaran Guru PJOK
     */
    public function kelas(Kelas $kelas, Request $request)
    {
        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'guruPengampu.mapel', 'guruPengampu.user']);
        $sekolah = $kelas->sekolah ?? Sekolah::first();
        $user = auth()->user();

        // Parameter Tanggal & Tipe
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));
        $tanggalObj = Carbon::parse($tanggal)->locale('id');

        $tipe = strtolower($request->input('tipe', 'wali'));
        if (! in_array($tipe, ['wali', 'agama', 'pjok'])) {
            $tipe = 'wali';
        }

        // Validasi Otorisasi Penugasan
        if (! $user->isAdmin() && ! $user->isKepsek() && ! $user->canInputAbsensi($kelas, $tipe)) {
            // Cek apakah user punya akses ke tipe lain di kelas ini
            $fallbackTipe = null;
            foreach (['wali', 'agama', 'pjok'] as $t) {
                if ($user->canInputAbsensi($kelas, $t)) {
                    $fallbackTipe = $t;
                    break;
                }
            }

            if ($fallbackTipe) {
                return redirect()->route('kelas.absensi-harian.index', [
                    'kelas' => $kelas->id,
                    'tanggal' => $tanggal,
                    'tipe' => $fallbackTipe,
                ])->with('warning', 'Anda dialihkan ke formulir absensi '.strtoupper($fallbackTipe).' karena Anda tidak memiliki penugasan untuk tipe '.strtoupper($tipe)." di Kelas {$kelas->nama}.");
            }

            abort(403, "Akses Ditolak: Anda tidak memiliki penugasan mengajar atau hak akses untuk mengisi absensi pada Kelas {$kelas->nama}.");
        }

        // Tentukan Mapel berdasarkan tipe
        $mapel = null;
        if ($tipe === 'agama') {
            $mapel = $kelas->getMapelAgama();
        } elseif ($tipe === 'pjok') {
            $mapel = $kelas->getMapelPjok();
        }

        $mapelId = $mapel?->id;

        // Daftar Siswa di Kelas
        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        // Ambil Data Absensi untuk Tanggal & Tipe ini
        $absenQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
            ->whereDate('tanggal', $tanggal);

        if ($mapelId === null) {
            $absenQuery->whereNull('mapel_id');
        } else {
            $absenQuery->where('mapel_id', $mapelId);
        }

        $absenHariIni = $absenQuery->get()->keyBy('kelas_siswa_id');

        // Ringkasan Kehadiran Hari Ini
        $summary = [
            'total' => $kelasSiswaList->count(),
            'hadir' => $absenHariIni->where('status', 'H')->count(),
            'sakit' => $absenHariIni->where('status', 'S')->count(),
            'izin' => $absenHariIni->where('status', 'I')->count(),
            'alpa' => $absenHariIni->where('status', 'A')->count(),
            'belum_diisi' => max(0, $kelasSiswaList->count() - $absenHariIni->count()),
        ];

        // Rekap Bulanan (Grid Kalender Tanggal 1 s.d. Akhir Bulan)
        $tahun = (int) $tanggalObj->year;
        $bulan = (int) $tanggalObj->month;
        $jumlahHariBulan = $tanggalObj->daysInMonth;

        $rekapBulanQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan);

        if ($mapelId === null) {
            $rekapBulanQuery->whereNull('mapel_id');
        } else {
            $rekapBulanQuery->where('mapel_id', $mapelId);
        }

        $semuaAbsenBulan = $rekapBulanQuery->get();

        // Bentuk matriks kalender per siswa: [ksId => [tgl => status]]
        $matriksBulan = [];
        $rekapTotalPerSiswa = [];

        foreach ($kelasSiswaList as $ks) {
            $siswaAbsen = $semuaAbsenBulan->where('kelas_siswa_id', $ks->id);
            $hCount = $siswaAbsen->where('status', 'H')->count();
            $sCount = $siswaAbsen->where('status', 'S')->count();
            $iCount = $siswaAbsen->where('status', 'I')->count();
            $aCount = $siswaAbsen->where('status', 'A')->count();

            $byDay = [];
            foreach ($siswaAbsen as $rec) {
                $dayNum = (int) $rec->tanggal->day;
                $byDay[$dayNum] = [
                    'status' => $rec->status,
                    'keterangan' => $rec->keterangan,
                ];
            }

            $matriksBulan[$ks->id] = $byDay;
            $rekapTotalPerSiswa[$ks->id] = [
                'H' => $hCount,
                'S' => $sCount,
                'I' => $iCount,
                'A' => $aCount,
                'total_tidak_hadir' => $sCount + $iCount + $aCount,
            ];
        }

        // Cari data presensi hari aktif terakhir sebelumnya (maks 14 hari ke belakang) untuk fitur "Salin dari Kemarin"
        $prevDateQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
            ->whereDate('tanggal', '<', $tanggal)
            ->whereDate('tanggal', '>=', $tanggalObj->copy()->subDays(14)->format('Y-m-d'));
        if ($mapelId === null) {
            $prevDateQuery->whereNull('mapel_id');
        } else {
            $prevDateQuery->where('mapel_id', $mapelId);
        }
        $lastPrevTanggalRaw = $prevDateQuery->max('tanggal');
        $salinSumberMap = [];
        $salinSumberLabel = null;
        if ($lastPrevTanggalRaw) {
            $lastPrevDate = Carbon::parse($lastPrevTanggalRaw)->locale('id');
            $salinSumberLabel = $lastPrevDate->isSameDay($tanggalObj->copy()->subDay())
                ? 'Kemarin ('.$lastPrevDate->translatedFormat('d M').')'
                : $lastPrevDate->translatedFormat('d M Y');

            $prevRowsQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
                ->whereDate('tanggal', $lastPrevDate->format('Y-m-d'));
            if ($mapelId === null) {
                $prevRowsQuery->whereNull('mapel_id');
            } else {
                $prevRowsQuery->where('mapel_id', $mapelId);
            }
            foreach ($prevRowsQuery->get(['kelas_siswa_id', 'status', 'keterangan']) as $pRow) {
                $salinSumberMap[$pRow->kelas_siswa_id] = [
                    'status' => $pRow->status,
                    'keterangan' => $pRow->keterangan ?? '',
                ];
            }
        }

        // Tentukan Guru Pengampu terkait
        $guruPengampu = null;
        if ($mapel) {
            $guruPengampu = $kelas->guruPengampu->firstWhere('mapel_id', $mapel->id);
        }

        return view('absensi_harian.index', compact(
            'kelas',
            'sekolah',
            'kelasSiswaList',
            'tanggal',
            'tanggalObj',
            'tipe',
            'mapel',
            'absenHariIni',
            'summary',
            'tahun',
            'bulan',
            'jumlahHariBulan',
            'matriksBulan',
            'rekapTotalPerSiswa',
            'guruPengampu',
            'salinSumberMap',
            'salinSumberLabel'
        ));
    }

    /**
     * Simpan input absensi harian kelas.
     */
    public function simpan(Kelas $kelas, Request $request): RedirectResponse
    {
        $request->validate([
            'tanggal' => 'required|date',
            'tipe' => 'required|in:wali,agama,pjok',
            'status' => 'required|array',
            'keterangan' => 'nullable|array',
        ]);

        $kelas->load(['guruPengampu.mapel', 'guruPengampu.user']);
        $tipe = strtolower($request->input('tipe'));
        $user = auth()->user();

        // PEMBATASAN AKSES BACKEND: Validasi apakah pengguna berhak menyimpan absensi untuk tipe ini
        if (! $user->canInputAbsensi($kelas, $tipe)) {
            abort(403, "Akses Ditolak: Anda tidak memiliki penugasan untuk menyimpan data absensi {$tipe} pada Kelas {$kelas->nama}.");
        }

        $tanggal = $request->input('tanggal');
        $statusData = $request->input('status', []);
        $keteranganData = $request->input('keterangan', []);

        $mapel = null;
        if ($tipe === 'agama') {
            $mapel = $kelas->getMapelAgama();
        } elseif ($tipe === 'pjok') {
            $mapel = $kelas->getMapelPjok();
        }
        $mapelId = $mapel?->id;

        $userId = auth()->id();
        $validKsIds = $kelas->kelasSiswa()->pluck('id')->flip()->toArray();
        $updatedCount = 0;
        $tanggalObj = Carbon::parse($tanggal);

        DB::transaction(function () use ($kelas, $tipe, $tanggalObj, $statusData, $validKsIds, $keteranganData, $mapelId, $tanggal, $userId, &$updatedCount) {
            foreach ($statusData as $ksId => $st) {
                // Cegah parameter tampering (pastikan siswa benar anggota kelas ini)
                if (! isset($validKsIds[$ksId])) {
                    continue;
                }

                $cleanStatus = strtoupper(trim((string) $st));
                // Lewati siswa yang belum dipilih statusnya agar tetap berstatus "Belum Diisi"
                if (! in_array($cleanStatus, ['H', 'S', 'I', 'A'], true)) {
                    continue;
                }

                $ket = isset($keteranganData[$ksId]) ? trim((string) $keteranganData[$ksId]) : null;
                if ($ket === '') {
                    $ket = null;
                }

                // Gunakan first()+fill()+save() alih-alih updateOrCreate() agar aman
                // dengan partial unique index pada SQLite maupun MySQL/MariaDB.
                // updateOrCreate() menggunakan INSERT lalu retry saat duplicate key,
                // yang tidak kompatibel dengan partial unique index di SQLite.
                $record = AbsensiHarian::where('kelas_siswa_id', $ksId)
                    ->whereDate('tanggal', $tanggal)
                    ->when($mapelId === null, fn ($q) => $q->whereNull('mapel_id'))
                    ->when($mapelId !== null, fn ($q) => $q->where('mapel_id', $mapelId))
                    ->first();

                if ($record === null) {
                    $record = new AbsensiHarian;
                    $record->kelas_siswa_id = $ksId;
                    $record->mapel_id = $mapelId;
                    $record->tanggal = $tanggal;
                    $record->created_by = $userId;
                }

                $record->status = $cleanStatus;
                $record->keterangan = $ket;
                $record->save();

                $updatedCount++;
            }

            // Otomatis perbarui rekap bulanan & SIA Rapor untuk absensi umum Wali Kelas
            if ($tipe === 'wali' && $updatedCount > 0) {
                $this->sinkronkanAbsensiHarianKeSiaRapor($kelas, (int) $tanggalObj->year, (int) $tanggalObj->month);
            }
        });

        if ($updatedCount === 0) {
            return redirect()->route('kelas.absensi-harian.index', [
                'kelas' => $kelas->id,
                'tanggal' => $tanggal,
                'tipe' => $tipe,
            ])->with('warning', 'Belum ada status kehadiran siswa yang dipilih. Klik tombol H/S/I/A atau "Semua Hadir (H)" sebelum menyimpan.');
        }

        $tanggalFormat = $tanggalObj->locale('id')->translatedFormat('d F Y');
        $namaTipe = match ($tipe) {
            'agama' => 'Pendidikan Agama & Budi Pekerti',
            'pjok' => 'PJOK',
            default => 'Wali Kelas (Umum)',
        };
        $suffixSinkron = $tipe === 'wali' ? ' dan otomatis diperbarui ke SIA Rapor' : '';

        return redirect()->route('kelas.absensi-harian.index', [
            'kelas' => $kelas->id,
            'tanggal' => $tanggal,
            'tipe' => $tipe,
        ])->with('success', "Absensi harian {$namaTipe} untuk {$updatedCount} siswa tanggal {$tanggalFormat} berhasil disimpan{$suffixSinkron}.");
    }

    /**
     * Hapus / Kosongkan seluruh data presensi pada tanggal dan tipe tertentu untuk kelas ini.
     */
    public function hapusTanggal(Kelas $kelas, Request $request): RedirectResponse
    {
        $request->validate([
            'tanggal' => 'required|date',
            'tipe' => 'required|in:wali,agama,pjok',
        ]);

        $kelas->load(['guruPengampu.mapel', 'guruPengampu.user']);
        $tipe = strtolower($request->input('tipe'));
        $user = auth()->user();

        // PEMBATASAN AKSES BACKEND: Validasi apakah pengguna berhak menghapus absensi untuk tipe ini
        if (! $user->canInputAbsensi($kelas, $tipe)) {
            abort(403, "Akses Ditolak: Anda tidak memiliki penugasan untuk menghapus data absensi {$tipe} pada Kelas {$kelas->nama}.");
        }

        $tanggal = $request->input('tanggal');
        $tanggalObj = Carbon::parse($tanggal);

        $mapel = null;
        if ($tipe === 'agama') {
            $mapel = $kelas->getMapelAgama();
        } elseif ($tipe === 'pjok') {
            $mapel = $kelas->getMapelPjok();
        }
        $mapelId = $mapel?->id;

        $ksIds = $kelas->kelasSiswa()->pluck('id');
        $deletedCount = 0;

        DB::transaction(function () use ($kelas, $ksIds, $tanggal, $mapelId, $tipe, $tanggalObj, &$deletedCount) {
            $query = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
                ->whereDate('tanggal', $tanggal);

            if ($mapelId === null) {
                $query->whereNull('mapel_id');
            } else {
                $query->where('mapel_id', $mapelId);
            }

            $deletedCount = $query->delete();

            // Jika tipe 'wali', otomatis sesuaikan sinkronisasi ke KehadiranBulanan & SIA Rapor
            if ($tipe === 'wali' && $deletedCount > 0) {
                $this->sinkronkanAbsensiHarianKeSiaRapor($kelas, (int) $tanggalObj->year, (int) $tanggalObj->month);
            }
        });

        $tanggalFormat = $tanggalObj->locale('id')->translatedFormat('d F Y');
        $namaTipe = match ($tipe) {
            'agama' => 'Pendidikan Agama & Budi Pekerti',
            'pjok' => 'PJOK',
            default => 'Wali Kelas (Umum)',
        };

        return redirect()->route('kelas.absensi-harian.index', [
            'kelas' => $kelas->id,
            'tanggal' => $tanggal,
            'tipe' => $tipe,
        ])->with('success', "Data absensi harian {$namaTipe} sebanyak {$deletedCount} siswa pada tanggal {$tanggalFormat} berhasil dihapus/dikosongkan.");
    }

    /**
     * Sinkronkan akumulasi absensi harian umum (Wali Kelas) ke Rekap Bulanan (KehadiranBulanan) & Rapor.
     */
    public function syncKehadiranBulanan(Kelas $kelas, Request $request): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! ($user->isWali() && (int) $kelas->wali_id === (int) $user->id)) {
            abort(403, "Hanya Administrator atau Wali Kelas {$kelas->nama} yang berhak menyinkronkan absensi umum ke rekap bulanan.");
        }

        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = (int) $request->input('bulan', now()->month);

        DB::transaction(function () use ($kelas, $tahun, $bulan) {
            $this->sinkronkanAbsensiHarianKeSiaRapor($kelas, $tahun, $bulan);
        });

        $namaBulan = KehadiranBulanan::NAMA_BULAN[$bulan] ?? "Bulan {$bulan}";

        return redirect()->back()->with('success', "Akumulasi absensi harian umum bulan {$namaBulan} {$tahun} berhasil diperbarui ke Rekap Bulanan & SIA Rapor.");
    }

    /**
     * Sinkronkan akumulasi absensi harian umum (mapel_id NULL) ke KehadiranBulanan dan tabel Kehadiran (SIA Rapor).
     */
    private function sinkronkanAbsensiHarianKeSiaRapor(Kelas $kelas, int $tahun, int $bulan): void
    {
        $kelas->loadMissing(['tahunAjaran', 'kelasSiswa']);
        $ksIds = $kelas->kelasSiswa->pluck('id');

        if ($ksIds->isEmpty()) {
            return;
        }

        $allAbsenBulan = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
            ->whereNull('mapel_id')
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->get()
            ->groupBy('kelas_siswa_id');

        foreach ($ksIds as $ksId) {
            $siswaAbsen = $allAbsenBulan->get($ksId, collect());

            KehadiranBulanan::updateOrCreate([
                'kelas_siswa_id' => $ksId,
                'tahun' => $tahun,
                'bulan' => $bulan,
            ], [
                'sakit' => $siswaAbsen->where('status', 'S')->count(),
                'izin' => $siswaAbsen->where('status', 'I')->count(),
                'alpa' => $siswaAbsen->where('status', 'A')->count(),
            ]);
        }

        $semester = $kelas->semesterDefault();
        $bulanSemester = $semester === 'genap'
            ? [1, 2, 3, 4, 5, 6]
            : [7, 8, 9, 10, 11, 12];

        if (! in_array($bulan, $bulanSemester, true)) {
            return;
        }

        $rekapSemester = KehadiranBulanan::whereIn('kelas_siswa_id', $ksIds)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanSemester)
            ->get()
            ->groupBy('kelas_siswa_id');

        foreach ($ksIds as $ksId) {
            $records = $rekapSemester->get($ksId, collect());
            if ($records->isNotEmpty()) {
                HitungNilaiService::simpanKehadiranTerpadu(
                    (int) $ksId,
                    (int) $records->sum('sakit'),
                    (int) $records->sum('izin'),
                    (int) $records->sum('alpa')
                );
            }
        }
    }

    /**
     * Cetak Lembar Dokumen Absensi Harian / Rekap Kalender Bulanan (F4).
     */
    public function cetak(Kelas $kelas, Request $request): View
    {
        $kelas->load(['tahunAjaran', 'wali', 'sekolah', 'guruPengampu.mapel', 'guruPengampu.user']);
        $sekolah = $kelas->sekolah ?? Sekolah::first();

        $mode = $request->input('mode', 'harian'); // 'harian' atau 'bulanan'
        $tanggal = $request->input('tanggal', now()->format('Y-m-d'));
        $tanggalObj = Carbon::parse($tanggal)->locale('id');

        $tipe = strtolower($request->input('tipe', 'wali'));
        $user = auth()->user();

        if (! $user->isAdmin() && ! $user->isKepsek() && ! $user->canInputAbsensi($kelas, $tipe)) {
            abort(403, "Akses Ditolak: Anda tidak memiliki hak akses untuk mencetak absensi {$tipe} Kelas {$kelas->nama}.");
        }
        $mapel = null;
        if ($tipe === 'agama') {
            $mapel = $kelas->getMapelAgama();
        } elseif ($tipe === 'pjok') {
            $mapel = $kelas->getMapelPjok();
        }
        $mapelId = $mapel?->id;

        $kelasSiswaList = $kelas->kelasSiswa()
            ->with(['siswa'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $ksIds = $kelasSiswaList->pluck('id');

        if ($mode === 'bulanan') {
            $tahun = (int) $tanggalObj->year;
            $bulan = (int) $tanggalObj->month;
            $jumlahHariBulan = $tanggalObj->daysInMonth;

            $rekapQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan);

            if ($mapelId === null) {
                $rekapQuery->whereNull('mapel_id');
            } else {
                $rekapQuery->where('mapel_id', $mapelId);
            }

            $semuaAbsenBulan = $rekapQuery->get();

            $matriksBulan = [];
            $rekapTotalPerSiswa = [];

            foreach ($kelasSiswaList as $ks) {
                $siswaAbsen = $semuaAbsenBulan->where('kelas_siswa_id', $ks->id);
                $byDay = [];
                foreach ($siswaAbsen as $rec) {
                    $byDay[(int) $rec->tanggal->day] = $rec->status;
                }
                $matriksBulan[$ks->id] = $byDay;
                $rekapTotalPerSiswa[$ks->id] = [
                    'H' => $siswaAbsen->where('status', 'H')->count(),
                    'S' => $siswaAbsen->where('status', 'S')->count(),
                    'I' => $siswaAbsen->where('status', 'I')->count(),
                    'A' => $siswaAbsen->where('status', 'A')->count(),
                ];
            }

            return view('absensi_harian.cetak_bulanan', compact(
                'kelas',
                'sekolah',
                'kelasSiswaList',
                'tanggalObj',
                'tipe',
                'mapel',
                'tahun',
                'bulan',
                'jumlahHariBulan',
                'matriksBulan',
                'rekapTotalPerSiswa'
            ));
        }

        // Mode Cetak Harian
        $absenQuery = AbsensiHarian::whereIn('kelas_siswa_id', $ksIds)
            ->whereDate('tanggal', $tanggal);

        if ($mapelId === null) {
            $absenQuery->whereNull('mapel_id');
        } else {
            $absenQuery->where('mapel_id', $mapelId);
        }

        $absenHariIni = $absenQuery->get()->keyBy('kelas_siswa_id');

        return view('absensi_harian.cetak_harian', compact(
            'kelas',
            'sekolah',
            'kelasSiswaList',
            'tanggal',
            'tanggalObj',
            'tipe',
            'mapel',
            'absenHariIni'
        ));
    }

    /**
     * Otorisasi akses: Admin, Wali Kelas bersangkutan, atau Guru Pengampu yang ditugaskan.
     */
    protected function authorizeAkses(Kelas $kelas, ?string $tipe = null): void
    {
        $user = auth()->user();
        if ($user->isAdmin() || $user->isKepsek()) {
            return;
        }

        if ($tipe !== null) {
            if ($user->canInputAbsensi($kelas, $tipe)) {
                return;
            }
        } else {
            if ($user->hasAnyPenugasanInKelas($kelas)) {
                return;
            }
        }

        abort(403, "Anda tidak memiliki hak akses atau penugasan untuk rombel Kelas {$kelas->nama}.");
    }
}
