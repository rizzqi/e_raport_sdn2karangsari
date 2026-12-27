<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KelasGuru;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiEkstrakurikuler;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiPembiasaan;
use App\Models\NilaiRaporMapel;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\DataTerkaitService;
use App\Services\SalinRombelSemesterService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request, SalinRombelSemesterService $salinService): View
    {
        $user = auth()->user();
        $tahunAktif = TahunAjaran::aktif()->first();
        $tahunAjaranList = TahunAjaran::withCount('kelas')
            ->orderBy('tahun', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $filterParam = $request->query('tahun_ajaran_id');
        if ($filterParam === 'semua') {
            $selectedTahunAjaranId = 'semua';
            $selectedTahunAjaran = null;
        } elseif ($filterParam !== null && $filterParam !== '' && ctype_digit((string) $filterParam)) {
            $selectedTahunAjaran = $tahunAjaranList->firstWhere('id', (int) $filterParam);
            $selectedTahunAjaranId = $selectedTahunAjaran ? (string) $selectedTahunAjaran->id : ($tahunAktif ? (string) $tahunAktif->id : 'semua');
        } else {
            $selectedTahunAjaran = $tahunAktif;
            $selectedTahunAjaranId = $tahunAktif ? (string) $tahunAktif->id : 'semua';
        }

        $query = Kelas::with(['wali', 'tahunAjaran', 'sekolah'])->withCount('kelasSiswa');

        if ($selectedTahunAjaran) {
            $query->where('tahun_ajaran_id', $selectedTahunAjaran->id);
        }

        if ($user->isWali()) {
            $query->where('wali_id', $user->id);
        }

        $kelasList = $query->get()
            ->sortBy(fn (Kelas $k): array => [
                $k->tingkat ?? 999,
                mb_strtolower(trim($k->nama)),
                $k->id,
            ])
            ->values();
        $waliList = User::where('role', 'wali')->get();
        $sekolah = Sekolah::first();

        $sumberRombelDefault = ($user->isAdmin() && $selectedTahunAjaran && $kelasList->isEmpty())
            ? $salinService->findDefaultSumberUntuk($selectedTahunAjaran)
            : null;

        return view('kelas.index', compact(
            'kelasList',
            'tahunAjaranList',
            'waliList',
            'sekolah',
            'tahunAktif',
            'selectedTahunAjaran',
            'selectedTahunAjaranId',
            'sumberRombelDefault'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'fase' => 'required|string|max:50',
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'wali_id' => 'nullable|exists:users,id',
            'wali_nama' => 'nullable|string|max:255',
            'wali_nip' => 'nullable|string|max:100',
        ]);

        $sekolah = Sekolah::first();

        $data = $request->only(['nama', 'fase', 'tahun_ajaran_id', 'wali_id', 'wali_nama', 'wali_nip']);
        $data['sekolah_id'] = $sekolah ? $sekolah->id : 1;

        if (array_key_exists('wali_nip', $data) && $data['wali_nip'] !== null) {
            $formattedNip = Kelas::formatNip($data['wali_nip']);
            $data['wali_nip'] = $formattedNip === '-' ? null : $formattedNip;
        }

        if (empty($data['wali_nama']) && ! empty($data['wali_id'])) {
            $userWali = User::find($data['wali_id']);
            if ($userWali) {
                $data['wali_nama'] = $userWali->name;
            }
        }

        Kelas::create($data);

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function show(Kelas $kelas): View
    {
        $this->authorize('view', $kelas);

        $kelas->load(['wali', 'tahunAjaran', 'sekolah', 'kelasSiswa.siswa', 'guruPengampu.mapel', 'guruPengampu.user', 'mapelKkm']);
        $tahunAjaranList = TahunAjaran::orderBy('tahun', 'desc')->get();
        $mapelList = $kelas->mataPelajaran();
        $guruUsers = User::whereIn('role', ['wali', 'guru', 'admin'])->orderBy('name')->get();
        $kesiapanRapor = $this->hitungKesiapanRapor($kelas, $mapelList);

        return view('kelas.show', compact('kelas', 'tahunAjaranList', 'mapelList', 'guruUsers', 'kesiapanRapor'));
    }

    /**
     * Hitung ringkasan 4 langkah kesiapan cetak rapor untuk wali kelas.
     *
     * @param  Collection<int, MataPelajaran>  $mapelList
     * @return array{
     *     total_siswa: int,
     *     total_mapel: int,
     *     nilai_siswa_lengkap: int,
     *     nilai_siap: bool,
     *     pembiasaan_siswa: int,
     *     pembiasaan_siap: bool,
     *     ekskul_siswa: int,
     *     ekskul_siap: bool,
     *     tanggal_siap: bool,
     *     langkah_siap: int,
     *     total_langkah: int,
     *     tahun: int
     * }
     */
    private function hitungKesiapanRapor(Kelas $kelas, Collection $mapelList): array
    {
        $ksIds = $kelas->kelasSiswa->pluck('id');
        $mapelIds = $mapelList->pluck('id');
        $totalSiswa = $ksIds->count();
        $totalMapel = $mapelIds->count();

        $semester = $kelas->semesterDefault();
        $tahun = $kelas->tahunKalenderDefault($semester);
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];

        $nilaiSiswaLengkap = 0;
        if ($totalSiswa > 0 && $totalMapel > 0) {
            $fmtPairs = [];
            $stsPairs = [];
            $sasPairs = [];

            $raporRows = NilaiRaporMapel::whereIn('kelas_siswa_id', $ksIds)
                ->whereIn('mapel_id', $mapelIds)
                ->where('tahun', $tahun)
                ->where('semester', $semester)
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

            $fmtBulananRows = NilaiFormatifBulanan::whereIn('kelas_siswa_id', $ksIds)
                ->whereIn('mapel_id', $mapelIds)
                ->where('tahun', $tahun)
                ->whereIn('bulan', $bulanSemester)
                ->where(function ($q) {
                    $q->whereNotNull('nilai')->orWhereNotNull('nilai_praktik');
                })
                ->get(['kelas_siswa_id', 'mapel_id']);

            foreach ($fmtBulananRows as $fb) {
                $fmtPairs[$fb->kelas_siswa_id.'_'.$fb->mapel_id] = true;
            }

            foreach ($ksIds as $ksId) {
                $completeMapelCount = 0;
                foreach ($mapelIds as $mId) {
                    $pk = $ksId.'_'.$mId;
                    if (isset($fmtPairs[$pk], $stsPairs[$pk], $sasPairs[$pk])) {
                        $completeMapelCount++;
                    }
                }
                if ($completeMapelCount >= $totalMapel) {
                    $nilaiSiswaLengkap++;
                }
            }
        }

        $pembiasaanSiswa = $totalSiswa > 0
            ? NilaiPembiasaan::whereIn('kelas_siswa_id', $ksIds)->distinct('kelas_siswa_id')->count('kelas_siswa_id')
            : 0;
        $ekskulSiswa = $totalSiswa > 0
            ? NilaiEkstrakurikuler::whereIn('kelas_siswa_id', $ksIds)->distinct('kelas_siswa_id')->count('kelas_siswa_id')
            : 0;

        $nilaiSiap = $totalSiswa > 0 && $totalMapel > 0 && $nilaiSiswaLengkap >= $totalSiswa;
        $pembiasaanSiap = $totalSiswa > 0 && $pembiasaanSiswa >= $totalSiswa;
        $ekskulSiap = $totalSiswa > 0 && $ekskulSiswa > 0;
        $tanggalSiap = $kelas->tanggal_raport_sts !== null || $kelas->tanggal_raport_sas !== null;

        $langkahSiap = ($nilaiSiap ? 1 : 0)
            + ($pembiasaanSiap ? 1 : 0)
            + ($ekskulSiap ? 1 : 0)
            + ($tanggalSiap ? 1 : 0);

        return [
            'total_siswa' => $totalSiswa,
            'total_mapel' => $totalMapel,
            'nilai_siswa_lengkap' => $nilaiSiswaLengkap,
            'nilai_siap' => $nilaiSiap,
            'pembiasaan_siswa' => $pembiasaanSiswa,
            'pembiasaan_siap' => $pembiasaanSiap,
            'ekskul_siswa' => $ekskulSiswa,
            'ekskul_siap' => $ekskulSiap,
            'tanggal_siap' => $tanggalSiap,
            'langkah_siap' => $langkahSiap,
            'total_langkah' => 4,
            'tahun' => $tahun,
        ];
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'fase' => 'required|string|max:50',
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'wali_id' => 'nullable|exists:users,id',
            'wali_nama' => 'nullable|string|max:255',
            'wali_nip' => 'nullable|string|max:100',
        ]);

        $data = $request->only(['nama', 'fase', 'tahun_ajaran_id', 'wali_id', 'wali_nama', 'wali_nip']);

        if (array_key_exists('wali_nip', $data) && $data['wali_nip'] !== null) {
            $formattedNip = Kelas::formatNip($data['wali_nip']);
            $data['wali_nip'] = $formattedNip === '-' ? null : $formattedNip;
        }

        if (empty($data['wali_nama']) && ! empty($data['wali_id'])) {
            $userWali = User::find($data['wali_id']);
            if ($userWali) {
                $data['wali_nama'] = $userWali->name;
            }
        }

        $oldSlug = $kelas->slug;

        $kelas->update($data);

        if ($oldSlug && $kelas->slug !== $oldSlug) {
            $previousPath = (string) parse_url(url()->previous(), PHP_URL_PATH);
            $oldShowPath = (string) parse_url(route('kelas.show', $oldSlug), PHP_URL_PATH);
            if ($previousPath === $oldShowPath) {
                return redirect()->route('kelas.show', $kelas)->with('success', 'Data kelas berhasil diperbarui.');
            }
        }

        return redirect()->back()->with('success', 'Data kelas berhasil diperbarui.');
    }

    /**
     * Perbarui khusus Nama dan NIP Wali Kelas (dapat diakses Admin dan Wali terkait).
     */
    public function updateWali(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! ($user->isWali() && $kelas->wali_id === $user->id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data wali kelas ini.');
        }

        $request->validate([
            'wali_nama' => 'required|string|max:255',
            'wali_nip' => 'nullable|string|max:100',
        ]);

        $formattedNip = Kelas::formatNip($request->input('wali_nip'));

        $kelas->update([
            'wali_nama' => $request->input('wali_nama'),
            'wali_nip' => $formattedNip === '-' ? null : $formattedNip,
        ]);

        return redirect()->back()->with('success', "Identitas Wali Kelas {$kelas->nama} (Nama & NIP) berhasil diperbarui.");
    }

    /**
     * Perbarui Tanggal Raport (STS / SAS) untuk kelas ini (dapat diakses Admin dan Wali terkait).
     */
    public function updateTanggalRaport(Request $request, Kelas $kelas): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! ($user->isWali() && $kelas->wali_id === $user->id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah tanggal raport kelas ini.');
        }

        if ($request->has('periode')) {
            $validated = $request->validate([
                'periode' => 'required|in:sts,sas',
                'tanggal' => 'required|date',
            ]);

            $periode = strtolower($validated['periode']);
            $field = $periode === 'sas' ? 'tanggal_raport_sas' : 'tanggal_raport_sts';

            $kelas->update([
                $field => $validated['tanggal'],
            ]);

            $tanggalFormat = Carbon::parse($validated['tanggal'])->locale('id')->translatedFormat('d F Y');
            $labelPeriode = strtoupper($periode);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Tanggal raport {$labelPeriode} berhasil disimpan: {$tanggalFormat}.",
                    'tanggal' => $validated['tanggal'],
                    'tanggal_formatted' => $tanggalFormat,
                    'periode' => $periode,
                ]);
            }

            return redirect()->back()->with('success', "Tanggal raport {$labelPeriode} kelas {$kelas->nama} berhasil diperbarui: {$tanggalFormat}.");
        }

        $validated = $request->validate([
            'tanggal_raport_sts' => 'nullable|date',
            'tanggal_raport_sas' => 'nullable|date',
        ]);

        $kelas->update($validated);

        return redirect()->back()->with('success', "Tanggal cetak raport kelas {$kelas->nama} berhasil diperbarui.");
    }

    /**
     * Perbarui data Guru Pengampu Mata Pelajaran (Non-Wali Kelas).
     */
    public function updateGuruPengampu(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! ($user->isWali() && $kelas->wali_id === $user->id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data guru pengampu kelas ini.');
        }

        $request->validate([
            'guru' => 'required|array|min:1|max:10',
            'guru.*.mapel_id' => 'nullable|exists:mata_pelajaran,id',
            'guru.*.user_id' => 'nullable|exists:users,id',
            'guru.*.nama' => 'nullable|string|max:255',
            'guru.*.nip' => 'nullable|string|max:100',
        ]);

        $kelas->guruPengampu()->delete();

        foreach ($request->input('guru') as $idx => $gData) {
            $userId = ! empty($gData['user_id']) ? (int) $gData['user_id'] : null;
            $nama = trim($gData['nama'] ?? '');
            $nip = ! empty($gData['nip']) ? trim($gData['nip']) : null;

            if ($userId && $nama === '') {
                $targetUser = User::find($userId);
                if ($targetUser) {
                    $nama = $targetUser->name;
                }
            }

            if ($nama !== '' || $userId !== null || ! empty($gData['mapel_id'])) {
                $kelas->guruPengampu()->create([
                    'mapel_id' => ! empty($gData['mapel_id']) ? $gData['mapel_id'] : null,
                    'user_id' => $userId,
                    'nama' => $nama ?: 'Guru Pengampu',
                    'nip' => $nip,
                    'urutan' => $idx + 1,
                ]);
            }
        }

        return redirect()->back()->with('success', "Data Guru Pengampu Mata Pelajaran untuk {$kelas->nama} berhasil diperbarui.");
    }

    /**
     * Perbarui KKM per mata pelajaran khusus untuk rombel kelas ini.
     */
    public function updateKkmMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! ($user->isWali() && $kelas->wali_id === $user->id)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah KKM kelas ini.');
        }

        $request->validate([
            'kkm' => 'required|array',
            'kkm.*' => 'nullable|numeric|min:0|max:100',
        ]);

        foreach ($request->input('kkm') as $mapelId => $kkmNilai) {
            if ($kkmNilai === null || $kkmNilai === '') {
                $kelas->mapelKkm()->where('mapel_id', $mapelId)->delete();
            } else {
                $kelas->mapelKkm()->updateOrCreate(
                    ['mapel_id' => $mapelId],
                    ['kkm' => (int) $kkmNilai]
                );
            }
        }

        return redirect()->back()->with('success', "KKM mata pelajaran untuk rombel {$kelas->nama} berhasil disimpan.");
    }

    public function destroy(Kelas $kelas, DataTerkaitService $dataTerkait): RedirectResponse
    {
        $kelasSiswaIds = $kelas->kelasSiswa()->pluck('id');
        $blocking = $dataTerkait->getBlockingLabelsForKelasSiswa($kelasSiswaIds);
        if ($blocking !== []) {
            $detail = implode(', ', $blocking);

            return back()->with('error', "Kelas {$kelas->nama} tidak dapat dihapus karena masih memiliki data akademik siswa ({$detail}).");
        }

        $kelas->delete();

        return redirect()->route('kelas.index')->with('success', 'Kelas berhasil dihapus.');
    }

    /**
     * Tampilkan lembar daftar hadir ujian (STS / SAS) siap cetak A4.
     */
    public function daftarHadir(Request $request, Kelas $kelas): View
    {
        $this->authorize('view', $kelas);

        $data = $this->prepareDaftarHadirData($request, $kelas);
        $data['mapelList'] = $kelas->mataPelajaran();
        $data['semuaGuru'] = $this->getDaftarSemuaGuru($kelas);
        $data['otherKelasList'] = Kelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('id', '!=', $kelas->id)
            ->get()
            ->sortBy(fn (Kelas $k): int => $k->tingkat ?? 999)
            ->values();

        return view('kelas.daftar_hadir', $data);
    }

    /**
     * Tampilkan lembar kartu peserta ujian (STS / SAS) siap cetak A4 (6 kartu per halaman).
     */
    public function kartuPeserta(Request $request, Kelas $kelas): View
    {
        $this->authorize('view', $kelas);

        $periode = strtolower($request->query('periode', 'sts'));
        if (! in_array($periode, ['sts', 'sas'], true)) {
            $periode = 'sts';
        }

        $tingkatStr = str_pad((string) ($kelas->tingkat ?? 1), 2, '0', STR_PAD_LEFT);
        $ruang = trim((string) $request->query('ruang', 'Ruang '.$tingkatStr));
        if ($ruang === '') {
            $ruang = 'Ruang '.$tingkatStr;
        }

        $prefix = (string) $request->query('prefix', $tingkatStr.'-');
        $tanggal = trim((string) $request->query('tanggal', Carbon::now()->locale('id')->translatedFormat('d F Y')));
        $tampilFoto = $request->query('tampil_foto', '1') !== '0';

        $kelas->load(['wali', 'tahunAjaran', 'sekolah']);
        $allSiswa = $kelas->kelasSiswa()
            ->with('siswa')
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $totalSemua = $allSiswa->count();
        $dari = $request->filled('dari') ? max(1, (int) $request->query('dari')) : null;
        $sampai = $request->filled('sampai') ? max(1, (int) $request->query('sampai')) : null;

        $siswaList = $allSiswa->map(function ($ks, int $idx) {
            $ks->no_urut_asli = $idx + 1;

            return $ks;
        });

        if ($dari !== null || $sampai !== null) {
            $start = $dari ?? 1;
            $end = $sampai ?? $totalSemua;
            $siswaList = $siswaList->filter(fn ($ks): bool => $ks->no_urut_asli >= $start && $ks->no_urut_asli <= $end)->values();
        }

        $sekolah = Sekolah::first() ?? $kelas->sekolah;

        return view('kelas.kartu_peserta', compact(
            'kelas',
            'siswaList',
            'totalSemua',
            'sekolah',
            'periode',
            'ruang',
            'prefix',
            'tanggal',
            'tampilFoto',
            'dari',
            'sampai'
        ));
    }

    /**
     * Unduh lembar daftar hadir ujian dalam format Excel (.xls) siap pakai.
     */
    public function downloadDaftarHadirExcel(Request $request, Kelas $kelas): Response
    {
        $this->authorize('view', $kelas);

        $data = $this->prepareDaftarHadirData($request, $kelas);

        $namaFileLabel = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $kelas->nama));
        if ($data['isMix'] && $data['mixKelas']) {
            $namaFileLabel .= '_mix_'.strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $data['mixKelas']->nama));
        }
        $suffixMapel = $data['mapel'] ? '_'.strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $data['mapel'])) : '';
        $filename = 'Daftar_Hadir_'.strtoupper($data['periode'])."_{$namaFileLabel}{$suffixMapel}.xls";

        $html = view('kelas.daftar_hadir_excel', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Siapkan data daftar hadir ujian (mendukung mode tunggal maupun mix/gabung kelas).
     *
     * @return array<string, mixed>
     */
    protected function prepareDaftarHadirData(Request $request, Kelas $kelas): array
    {
        $periode = strtolower($request->query('periode', 'sts'));
        if (! in_array($periode, ['sts', 'sas'], true)) {
            $periode = 'sts';
        }

        $mapel = $request->query('mapel');
        $ruang = $request->query('ruang');
        $tanggal = $request->query('tanggal');
        $waktu = $request->query('waktu');
        $pengawas = $request->query('pengawas');

        $mixKelasId = $request->filled('mix_kelas_id') ? (int) $request->query('mix_kelas_id') : null;
        $dari1 = $request->filled('dari_1') ? max(1, (int) $request->query('dari_1')) : null;
        $sampai1 = $request->filled('sampai_1') ? max(1, (int) $request->query('sampai_1')) : null;
        $dari2 = $request->filled('dari_2') ? max(1, (int) $request->query('dari_2')) : null;
        $sampai2 = $request->filled('sampai_2') ? max(1, (int) $request->query('sampai_2')) : null;

        $kelas->load(['wali', 'tahunAjaran', 'sekolah', 'guruPengampu.mapel']);
        $primaryList = $kelas->kelasSiswa()
            ->with(['siswa', 'kelas'])
            ->get()
            ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        if ($dari1 !== null || $sampai1 !== null) {
            $start1 = ($dari1 ?? 1) - 1;
            $end1 = ($sampai1 ?? $primaryList->count()) - 1;
            $primaryList = $primaryList->filter(fn ($ks, int $i): bool => $i >= $start1 && $i <= $end1)->values();
        }

        $mixKelas = null;
        $isMix = false;
        $siswaList = $primaryList;

        if ($mixKelasId && $mixKelasId !== $kelas->id) {
            $mixKelas = Kelas::where('id', $mixKelasId)
                ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                ->first();

            if ($mixKelas) {
                $isMix = true;
                $mixList = $mixKelas->kelasSiswa()
                    ->with(['siswa', 'kelas'])
                    ->get()
                    ->sortBy('siswa.nama', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();

                if ($dari2 !== null || $sampai2 !== null) {
                    $start2 = ($dari2 ?? 1) - 1;
                    $end2 = ($sampai2 ?? $mixList->count()) - 1;
                    $mixList = $mixList->filter(fn ($ks, int $i): bool => $i >= $start2 && $i <= $end2)->values();
                }

                $siswaList = $primaryList->concat($mixList)->values();
            }
        }

        $sekolah = Sekolah::first() ?? $kelas->sekolah;
        $pengawasInfo = $this->resolvePengawas($kelas, $mapel, $pengawas);

        return compact(
            'kelas',
            'siswaList',
            'sekolah',
            'periode',
            'mapel',
            'ruang',
            'tanggal',
            'waktu',
            'pengawas',
            'pengawasInfo',
            'isMix',
            'mixKelas',
            'mixKelasId',
            'dari1',
            'sampai1',
            'dari2',
            'sampai2'
        );
    }

    /**
     * Tentukan data nama dan NIP pengawas ujian.
     *
     * @return array{nama: string, nip: string, jabatan: string}
     */
    protected function resolvePengawas(Kelas $kelas, ?string $mapel, ?string $pengawasQuery): array
    {
        if (! empty($pengawasQuery)) {
            // Cek apakah cocok dengan salah satu guruPengampu
            foreach ($kelas->guruPengampu as $gp) {
                if ($gp->nama === $pengawasQuery) {
                    return [
                        'nama' => $gp->nama,
                        'nip' => $gp->nip ?: '-',
                        'jabatan' => 'Guru Pengampu / Pengawas',
                    ];
                }
            }
            // Cek apakah wali kelas ini
            if ($pengawasQuery === $kelas->nama_wali) {
                return [
                    'nama' => $kelas->nama_wali,
                    'nip' => $kelas->nip_wali,
                    'jabatan' => 'Wali Kelas / Pengawas',
                ];
            }

            // Cek di seluruh guru pengampu & wali kelas sekolah (untuk pengawas silang)
            $guruLain = KelasGuru::where('nama', $pengawasQuery)
                ->orderByRaw("CASE WHEN nip IS NOT NULL AND nip != '' AND nip != '-' THEN 0 ELSE 1 END")
                ->first();
            if ($guruLain) {
                return [
                    'nama' => $guruLain->nama,
                    'nip' => $guruLain->nip ?: '-',
                    'jabatan' => 'Guru Pengawas',
                ];
            }

            $waliLain = Kelas::where('wali_nama', $pengawasQuery)
                ->orWhereHas('wali', fn ($q) => $q->where('name', $pengawasQuery))
                ->first();
            if ($waliLain) {
                return [
                    'nama' => $waliLain->nama_wali,
                    'nip' => $waliLain->nip_wali,
                    'jabatan' => 'Guru Pengawas',
                ];
            }

            return [
                'nama' => $pengawasQuery,
                'nip' => '-',
                'jabatan' => 'Guru Pengawas / Pengampu',
            ];
        }

        // Jika ada mapel yang dipilih, cek otomatis ke guru pengampu mapel
        if (! empty($mapel)) {
            return $kelas->getPengawasOtomatis($mapel);
        }

        return [
            'nama' => $kelas->nama_wali,
            'nip' => $kelas->nip_wali,
            'jabatan' => 'Wali Kelas / Pengawas',
        ];
    }

    /**
     * Kumpulkan daftar seluruh nama guru & wali kelas di sekolah untuk pilihan pengawas ujian.
     *
     * @return array<int, array{nama: string, label: string}>
     */
    protected function getDaftarSemuaGuru(Kelas $kelas): array
    {
        $daftar = [];
        $seen = [];

        $addGuru = function (?string $nama, string $label) use (&$daftar, &$seen): void {
            $trimmed = trim((string) $nama);
            if ($trimmed === '' || $trimmed === '-') {
                return;
            }
            $key = strtolower($trimmed);
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $daftar[] = [
                'nama' => $trimmed,
                'label' => $label,
            ];
        };

        // 1. Wali kelas & guru pengampu kelas aktif terlebih dahulu
        $addGuru($kelas->nama_wali, 'Wali '.$kelas->nama.': '.$kelas->nama_wali);
        foreach ($kelas->guruPengampu as $gp) {
            $mapelLabel = $gp->mapel ? $gp->mapel->nama : 'Guru Mapel';
            $addGuru($gp->nama, $mapelLabel.': '.$gp->nama);
        }

        // 2. Seluruh wali kelas lainnya di tahun ajaran yang sama
        $semuaKelas = Kelas::with('wali')
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get()
            ->sortBy(fn (Kelas $k): int => $k->tingkat ?? 999);
        foreach ($semuaKelas as $k) {
            $addGuru($k->nama_wali, 'Wali '.$k->nama.': '.$k->nama_wali);
        }

        // 3. Seluruh guru pengampu mapel lainnya
        $semuaGuruMapel = KelasGuru::with('mapel')
            ->orderByRaw("CASE WHEN nip IS NOT NULL AND nip != '' AND nip != '-' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();
        foreach ($semuaGuruMapel as $gm) {
            $mapelLabel = $gm->mapel ? $gm->mapel->nama : 'Guru Mapel';
            $addGuru($gm->nama, $mapelLabel.': '.$gm->nama);
        }

        // 4. Akun guru / wali lainnya di tabel users
        $usersGuru = User::whereIn('role', ['wali', 'guru'])
            ->orderBy('name')
            ->get();
        foreach ($usersGuru as $u) {
            $addGuru($u->name, 'Guru: '.$u->name);
        }

        return $daftar;
    }
}
