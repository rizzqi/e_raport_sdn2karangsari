<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Nilai;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiFormatifHarian;
use App\Models\NilaiRaporMapel;
use App\Models\PenilaianFormatifHarian;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class FormatifBulananAksiCepatTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_isi_seragam_formatif_mode_kosong_saja_dan_timpa_serta_sinkron_rapor(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $siswaList);
        [$ks1, $ks2] = [$siswaList[0], $siswaList[1]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanAktif = $semester === 'genap' ? 1 : 7;
        $tahun = now()->year;

        // Siswa 1 sudah punya nilai berbeda (92); Siswa 2 masih kosong
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ], [
            'nilai' => 92,
        ]);

        // 1. Mode kosong_saja: siswa 1 tetap 92, siswa 2 terisi 84
        $resKosong = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 84,
                'mode' => 'kosong_saja',
            ]
        );

        $resKosong->assertOk()->assertJson(['success' => true]);

        $this->assertEquals(92.0, (float) NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ])->value('nilai'));

        $this->assertEquals(84.0, (float) NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ])->value('nilai'));

        // Pastikan rata_formatif tersinkron ke NilaiRaporMapel untuk siswa 2
        $rapor2 = NilaiRaporMapel::where([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ])->first();
        $this->assertNotNull($rapor2);
        $this->assertEquals(84.0, (float) $rapor2->rata_formatif);

        // 2. Mode timpa + komponen keduanya: siswa 1 dan 2 sama-sama jadi 88 pada ulangan & praktikum
        $resTimpa = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'keduanya',
                'nilai' => 88,
                'mode' => 'timpa',
            ]
        );

        $resTimpa->assertOk()->assertJson(['success' => true]);

        $rec1 = NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ])->firstOrFail();

        $this->assertEquals(88.0, (float) $rec1->nilai);
        $this->assertEquals(88.0, (float) $rec1->nilai_praktik);
    }

    public function test_salin_bulan_formatif_ke_semua_bulan_semester_dan_hormati_mode_kosong_saja_serta_timpa(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $siswaList);
        [$ks1, $ks2] = [$siswaList[0], $siswaList[1]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $bulanSumber = $bulanSemester[0];
        $bulanKedua = $bulanSemester[1];
        $bulanKetiga = $bulanSemester[2];
        $targetBulan = array_slice($bulanSemester, 1);
        $tahun = now()->year;

        // Jika bulan sumber masih kosong, harus ditolak 422
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan_sumber' => $bulanSumber,
                'target_bulan' => $targetBulan,
                'salin_ulangan' => true,
                'salin_praktik' => false,
                'mode' => 'kosong_saja',
            ]
        )->assertStatus(422);

        // Isi nilai berbeda per siswa pada bulan sumber
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanSumber,
        ], ['nilai' => 86, 'nilai_praktik' => 90]);

        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanSumber,
        ], ['nilai' => 78, 'nilai_praktik' => 80]);

        // Siswa 1 sudah punya nilai khusus berbeda pada bulan kedua (95)
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanKedua,
        ], ['nilai' => 95]);

        // 1. Salin mode kosong_saja: nilai 95 pada bulan kedua tidak tertimpa, bulan ketiga terisi 86 & praktikum 90
        $resSalin = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan_sumber' => $bulanSumber,
                'target_bulan' => $targetBulan,
                'salin_ulangan' => true,
                'salin_praktik' => true,
                'mode' => 'kosong_saja',
            ]
        );

        $resSalin->assertOk()->assertJson(['success' => true]);

        $this->assertEquals(95.0, (float) NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanKedua,
        ])->value('nilai'));

        $recKs1B3 = NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanKetiga,
        ])->firstOrFail();
        $this->assertEquals(86.0, (float) $recKs1B3->nilai);
        $this->assertEquals(90.0, (float) $recKs1B3->nilai_praktik);

        $recKs2B2 = NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanKedua,
        ])->firstOrFail();
        $this->assertEquals(78.0, (float) $recKs2B2->nilai);
        $this->assertEquals(80.0, (float) $recKs2B2->nilai_praktik);

        // 2. Salin mode timpa: bulan kedua siswa 1 sekarang ikut disamakan menjadi 86
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan_sumber' => $bulanSumber,
                'target_bulan' => [$bulanKedua],
                'salin_ulangan' => true,
                'salin_praktik' => false,
                'mode' => 'timpa',
            ]
        )->assertOk()->assertJson(['success' => true]);

        $this->assertEquals(86.0, (float) NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanKedua,
        ])->value('nilai'));
    }

    public function test_aksi_cepat_formatif_menolak_kepsek_wali_kelas_lain_dan_nilai_terkunci(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->first();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $kelasLain = Kelas::where('id', '!=', $kelas->id)->firstOrFail();
        $waliLain = User::findOrFail($kelasLain->wali_id);
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanAktif = $semester === 'genap' ? 1 : 7;
        $tahun = now()->year;

        // Wali kelas lain ditolak 403
        $this->actingAs($waliLain)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 80,
                'mode' => 'kosong_saja',
            ]
        )->assertStatus(403);

        // Kepsek (read-only) ditolak 403
        if ($kepsek) {
            $this->actingAs($kepsek)->postJson(
                route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
                [
                    'tahun' => $tahun,
                    'semester' => $semester,
                    'bulan' => $bulanAktif,
                    'komponen' => 'teori',
                    'nilai' => 80,
                    'mode' => 'kosong_saja',
                ]
            )->assertStatus(403);
        }

        // Validasi rentang nilai > 100 ditolak 422
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 120,
                'mode' => 'kosong_saja',
            ]
        )->assertStatus(422);

        // Kunci seluruh rapor mapel -> aksi cepat ditolak 403
        foreach ($kelas->kelasSiswa as $ks) {
            NilaiRaporMapel::updateOrCreate([
                'kelas_siswa_id' => $ks->id,
                'mapel_id' => $mapel->id,
                'tahun' => $tahun,
                'semester' => $semester,
            ], ['is_locked' => true]);
        }

        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 85,
                'mode' => 'timpa',
            ]
        )->assertStatus(403);
    }

    public function test_isi_seragam_formatif_dapat_dipilih_per_siswa_dan_terisolasi_antar_kelas(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $kelasLain = Kelas::where('id', '!=', $kelas->id)->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(3)->get();
        $this->assertGreaterThanOrEqual(2, $siswaList->count());
        [$ks1, $ks2] = [$siswaList[0], $siswaList[1]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanAktif = $semester === 'genap' ? 1 : 7;
        $tahun = now()->year;

        // Pastikan halaman tab=formatif memuat pilihan per siswa
        $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'formatif',
            'tahun' => $tahun,
        ]))->assertOk()->assertSee('Pilih per siswa');

        // Hanya pilih siswa 1 -> siswa 1 terisi 87, siswa 2 tetap kosong
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 87,
                'mode' => 'timpa',
                'siswa_ids' => [$ks1->id],
            ]
        )->assertOk()->assertJson(['success' => true, 'changed_students' => 1]);

        $this->assertEquals(87.0, (float) NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ])->value('nilai'));

        $this->assertNull(NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapel->id,
            'tahun' => $tahun,
            'bulan' => $bulanAktif,
        ])->value('nilai'));

        // Daftar siswa_ids kosong ditolak 422
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanAktif,
                'komponen' => 'teori',
                'nilai' => 85,
                'mode' => 'timpa',
                'siswa_ids' => [],
            ]
        )->assertStatus(422);

        // Isolasi lintas kelas: siswa dari kelas lain ditolak 422
        $ksLain = KelasSiswa::where('kelas_id', $kelasLain->id)->first();
        if ($ksLain) {
            $this->actingAs($admin)->postJson(
                route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
                [
                    'tahun' => $tahun,
                    'semester' => $semester,
                    'bulan' => $bulanAktif,
                    'komponen' => 'teori',
                    'nilai' => 85,
                    'mode' => 'timpa',
                    'siswa_ids' => [$ksLain->id],
                ]
            )->assertStatus(422);
        }
    }

    public function test_isi_sekaligus_satu_nilai_per_siswa_otomatis_mengisi_harian_bulanan_sts_sas_dan_rapor(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->first();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $siswaList);
        [$ks1, $ks2] = [$siswaList[0], $siswaList[1]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $tahun = now()->year;

        // 1. Halaman tab=sekaligus dapat dibuka
        $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tab' => 'sekaligus',
            'tahun' => $tahun,
        ]))->assertOk()->assertSee('Isi Sekaligus');

        // 2. Kepsek (read-only) ditolak 403
        if ($kepsek) {
            $this->actingAs($kepsek)->postJson(
                route('kelas.mapel.nilai.isi-sekaligus', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
                [
                    'tahun' => $tahun,
                    'semester' => $semester,
                    'nilai' => [$ks1->id => 85],
                    'isi_harian' => true,
                    'isi_bulanan' => true,
                    'isi_sts' => true,
                    'isi_sas' => true,
                    'target_bulan' => $bulanSemester,
                    'mode' => 'timpa',
                ]
            )->assertStatus(403);
        }

        // 3. Terapkan 1 nilai berbeda per siswa -> otomatis mengisi Harian (auto buat Harian 1), Bulanan (6 bln), STS, SAS, & Nilai Rapor
        $res = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.isi-sekaligus', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'nilai' => [
                    $ks1->id => 85,
                    $ks2->id => 92,
                ],
                'isi_harian' => true,
                'isi_bulanan' => true,
                'isi_bulanan_praktik' => false,
                'isi_sts' => true,
                'isi_sas' => true,
                'target_bulan' => $bulanSemester,
                'mode' => 'timpa',
            ]
        );

        $res->assertOk()->assertJson([
            'success' => true,
            'changed_students' => 2,
        ]);

        // Cek kolom PenilaianFormatifHarian terbuat otomatis di semua 6 bulan & nilainya terisi
        $penilaianIds = PenilaianFormatifHarian::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanSemester)
            ->pluck('id');
        $this->assertCount(6, $penilaianIds);

        foreach ($penilaianIds as $pId) {
            $this->assertEquals(85.0, (float) NilaiFormatifHarian::where('penilaian_formatif_harian_id', $pId)->where('kelas_siswa_id', $ks1->id)->value('nilai'));
            $this->assertEquals(92.0, (float) NilaiFormatifHarian::where('penilaian_formatif_harian_id', $pId)->where('kelas_siswa_id', $ks2->id)->value('nilai'));
        }

        // Cek Formatif Bulanan terisi di semua 6 bulan
        foreach ($bulanSemester as $bNum) {
            $this->assertEquals(85.0, (float) NilaiFormatifBulanan::where([
                'kelas_siswa_id' => $ks1->id,
                'mapel_id' => $mapel->id,
                'tahun' => $tahun,
                'bulan' => $bNum,
            ])->value('nilai'));
        }

        // Cek STS & SAS
        $this->assertEquals(85.0, (float) Nilai::where(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapel->id, 'periode' => 'sts'])->value('sumatif'));
        $this->assertEquals(85.0, (float) Nilai::where(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapel->id, 'periode' => 'sas'])->value('sumatif'));
        $this->assertEquals(92.0, (float) Nilai::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'periode' => 'sts'])->value('sumatif'));
        $this->assertEquals(92.0, (float) Nilai::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'periode' => 'sas'])->value('sumatif'));

        // Cek NilaiRaporMapel otomatis sinkron dan tepat = 85 & 92
        $rapor1 = NilaiRaporMapel::where(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapel->id, 'tahun' => $tahun, 'semester' => $semester])->firstOrFail();
        $this->assertEquals(85.0, (float) $rapor1->rata_formatif);
        $this->assertEquals(85.0, (float) $rapor1->nilai_uts);
        $this->assertEquals(85.0, (float) $rapor1->nilai_uas);
        $this->assertEquals(85.0, (float) $rapor1->nilai_rapor);

        $rapor2 = NilaiRaporMapel::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'tahun' => $tahun, 'semester' => $semester])->firstOrFail();
        $this->assertEquals(92.0, (float) $rapor2->nilai_rapor);
    }

    public function test_isi_seragam_per_siswa_dapat_langsung_mengisi_harian_semua_bulan_sts_dan_sas(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(2)->get();
        $this->assertCount(2, $siswaList);
        [$ks1, $ks2] = [$siswaList[0], $siswaList[1]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $tahun = now()->year;

        $ks2StsBefore = Nilai::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'periode' => 'sts'])->value('sumatif');
        $ks2BulananBefore = NilaiFormatifBulanan::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'tahun' => $tahun, 'bulan' => $bulanSemester[0]])->value('nilai');

        // Terapkan 88 ke SEMUA komponen hanya untuk siswa 1
        $res = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.isi-seragam', ['kelas' => $kelas->id, 'mapel' => $mapel->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan' => $bulanSemester[0],
                'komponen' => 'teori',
                'nilai' => 88,
                'mode' => 'timpa',
                'siswa_ids' => [$ks1->id],
                'semua_bulan' => true,
                'isi_harian' => true,
                'isi_bulanan' => true,
                'isi_sts' => true,
                'isi_sas' => true,
            ]
        );

        $res->assertOk()->assertJson([
            'success' => true,
            'changed_students' => 1,
        ]);

        // Siswa 1 terisi penuh di semua komponen & Nilai Rapor = 88
        $rapor1 = NilaiRaporMapel::where(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapel->id, 'tahun' => $tahun, 'semester' => $semester])->firstOrFail();
        $this->assertEquals(88.0, (float) $rapor1->rata_formatif);
        $this->assertEquals(88.0, (float) $rapor1->nilai_uts);
        $this->assertEquals(88.0, (float) $rapor1->nilai_uas);
        $this->assertEquals(88.0, (float) $rapor1->nilai_rapor);

        // Siswa 2 tidak berubah sama sekali
        $this->assertEquals($ks2StsBefore, Nilai::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'periode' => 'sts'])->value('sumatif'));
        $this->assertEquals($ks2BulananBefore, NilaiFormatifBulanan::where(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapel->id, 'tahun' => $tahun, 'bulan' => $bulanSemester[0]])->value('nilai'));
    }

    public function test_salin_bulan_formatif_melengkapi_praktikum_kosong_tugas_harian_prak_agama_dan_fallback_bulan_lain(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapelAgama = $kelas->mataPelajaran()->first(fn ($m): bool => $m->getJenisFormatif() === 'agama');
        $this->assertNotNull($mapelAgama);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(3)->get();
        $this->assertCount(3, $siswaList);
        [$ks1, $ks2, $ks3] = [$siswaList[0], $siswaList[1], $siswaList[2]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $bulanSumber = $bulanSemester[0];
        $bulanKedua = $bulanSemester[1];
        $bulanKetiga = $bulanSemester[2];
        $tahun = now()->year;

        // Siswa 1: Ulangan=96, Praktikum=92, Prak 1/2=96, dan sudah punya Tugas Harian bulan ke-2 = 100
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanSumber,
        ], ['nilai' => 96, 'nilai_praktik' => 92]);

        NilaiRaporMapel::updateOrCreate([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ], ['praktik_1' => 96, 'praktik_2' => 96]);

        $kolomHarianB2 = PenilaianFormatifHarian::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanKedua,
            'nama' => 'Harian 1',
            'jenis' => 'teori',
            'bobot' => 1.0,
            'urutan' => 1,
        ]);

        NilaiFormatifHarian::create([
            'penilaian_formatif_harian_id' => $kolomHarianB2->id,
            'kelas_siswa_id' => $ks1->id,
            'nilai' => 100,
        ]);

        // Siswa 2: hanya Ulangan di bulan sumber (87), sedangkan Praktikum, Tugas Harian, dan Prak 1/2 masih kosong
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanSumber,
        ], ['nilai' => 87, 'nilai_praktik' => null]);

        // Siswa 3: bulan sumber kosong sama sekali, tapi sudah pernah diinput di bulan ke-3 (84)
        NilaiFormatifBulanan::updateOrCreate([
            'kelas_siswa_id' => $ks3->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanKetiga,
        ], ['nilai' => 84]);

        // 1. Mode kosong_saja: lengkapi semua sel kosong (termasuk bulan sumber, Tugas Harian, & Prak 1/2) tanpa menimpa yang sudah ada
        $resKosong = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan_sumber' => $bulanSumber,
                'target_bulan' => $bulanSemester,
                'salin_ulangan' => true,
                'salin_praktik' => true,
                'salin_harian' => true,
                'salin_prak_agama' => true,
                'mode' => 'kosong_saja',
            ]
        );

        $resKosong->assertOk()->assertJson([
            'success' => true,
            'show_prak1' => true,
            'show_prak2' => true,
        ]);

        // Semua 6 bulan sekarang punya minimal 1 kolom Tugas Harian
        $penilaianPerBulan = PenilaianFormatifHarian::where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapelAgama->id)
            ->where('tahun', $tahun)
            ->whereIn('bulan', $bulanSemester)
            ->get()
            ->keyBy('bulan');
        $this->assertCount(6, $penilaianPerBulan);

        // Siswa 1: nilai Harian bulan ke-2 yang sudah ada (100) & Prak 1/2 (96) tidak tertimpa
        $this->assertSame(100.0, (float) NilaiFormatifHarian::where([
            'penilaian_formatif_harian_id' => $kolomHarianB2->id,
            'kelas_siswa_id' => $ks1->id,
        ])->value('nilai'));
        $raporKs1 = NilaiRaporMapel::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ])->firstOrFail();
        $this->assertSame(96.0, (float) $raporKs1->praktik_1);
        $this->assertSame(96.0, (float) $raporKs1->praktik_2);

        // Siswa 2: Praktikum bulan sumber ikut terisi 87, semua 6 bulan Ulangan/Praktikum/Harian = 87, Prak 1/2 = 87 (total 20 nilai)
        foreach ($bulanSemester as $bNum) {
            $recB = NilaiFormatifBulanan::where([
                'kelas_siswa_id' => $ks2->id,
                'mapel_id' => $mapelAgama->id,
                'tahun' => $tahun,
                'bulan' => $bNum,
            ])->firstOrFail();
            $this->assertSame(87.0, (float) $recB->nilai);
            $this->assertSame(87.0, (float) $recB->nilai_praktik);

            $pCol = $penilaianPerBulan->get($bNum);
            $this->assertNotNull($pCol);
            $this->assertSame(87.0, (float) NilaiFormatifHarian::where([
                'penilaian_formatif_harian_id' => $pCol->id,
                'kelas_siswa_id' => $ks2->id,
            ])->value('nilai'));
        }

        $raporKs2 = NilaiRaporMapel::where([
            'kelas_siswa_id' => $ks2->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ])->firstOrFail();
        $this->assertSame(87.0, (float) $raporKs2->praktik_1);
        $this->assertSame(87.0, (float) $raporKs2->praktik_2);
        $this->assertSame(87.0, (float) $raporKs2->rata_formatif);
        $this->assertSame(20, $resKosong->json("rata_map.{$ks2->id}.count"));

        // Siswa 3: otomatis fallback memakai nilai 84 dari bulan ke-3 untuk mengisi semua sel kosong
        $recKs3Sumber = NilaiFormatifBulanan::where([
            'kelas_siswa_id' => $ks3->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanSumber,
        ])->firstOrFail();
        $this->assertSame(84.0, (float) $recKs3Sumber->nilai);
        $this->assertSame(84.0, (float) $recKs3Sumber->nilai_praktik);

        // 2. Mode timpa: nilai Harian bulan ke-2 Siswa 1 (100) dan Prak 1/2 Siswa 1 (96) ikut disamakan ke acuan bulan sumber (96 & 92)
        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.formatif.salin-bulan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'bulan_sumber' => $bulanSumber,
                'target_bulan' => $bulanSemester,
                'salin_ulangan' => true,
                'salin_praktik' => true,
                'salin_harian' => true,
                'salin_prak_agama' => true,
                'mode' => 'timpa',
            ]
        )->assertOk()->assertJson(['success' => true]);

        $this->assertSame(96.0, (float) NilaiFormatifHarian::where([
            'penilaian_formatif_harian_id' => $kolomHarianB2->id,
            'kelas_siswa_id' => $ks1->id,
        ])->value('nilai'));
        $raporKs1->refresh();
        $this->assertSame(92.0, (float) $raporKs1->praktik_1);
        $this->assertSame(92.0, (float) $raporKs1->praktik_2);
    }

    public function test_halaman_sts_dan_sas_menampilkan_tombol_isi_seragam_dan_samakan_nilai_serta_tersembunyi_bagi_kepsek(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->first();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $mapelReguler = $kelas->mataPelajaran()->first(fn ($m): bool => $m->getJenisFormatif() === 'reguler')
            ?? $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapelReguler);

        $tahun = now()->year;

        foreach (['sts', 'sas'] as $tabMode) {
            $res = $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
                'kelas' => $kelas->id,
                'mapel' => $mapelReguler->id,
                'tab' => $tabMode,
                'tahun' => $tahun,
            ]));

            $res->assertOk()
                ->assertSee('data-sumatif-quick-action="isi-seragam"', false)
                ->assertSee('data-sumatif-quick-action="samakan-nilai"', false)
                ->assertSee('Isi Seragam')
                ->assertSee('Samakan Nilai')
                ->assertDontSee('Prak 1');

            if ($kepsek) {
                $this->actingAs($kepsek)->get(route('kelas.mapel.nilai', [
                    'kelas' => $kelas->id,
                    'mapel' => $mapelReguler->id,
                    'tab' => $tabMode,
                    'tahun' => $tahun,
                ]))->assertOk()
                    ->assertDontSee('data-sumatif-quick-action="isi-seragam"', false)
                    ->assertDontSee('data-sumatif-quick-action="samakan-nilai"', false);
            }
        }
    }

    public function test_samakan_nilai_sumatif_melengkapi_sas_dari_sts_atau_formatif_dan_menyebarkan_ke_semua_komponen(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->first();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $kelasLain = Kelas::where('id', '!=', $kelas->id)->firstOrFail();
        $waliLain = User::findOrFail($kelasLain->wali_id);

        $mapelAgama = $kelas->mataPelajaran()->first(fn ($m): bool => $m->getJenisFormatif() === 'agama');
        $this->assertNotNull($mapelAgama);

        $siswaList = KelasSiswa::where('kelas_id', $kelas->id)->orderBy('id')->take(3)->get();
        $this->assertCount(3, $siswaList);
        [$ks1, $ks2, $ks3] = [$siswaList[0], $siswaList[1], $siswaList[2]];

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulanSemester = $semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];
        $tahun = now()->year;

        // Pastikan seluruh nilai awal pada mapel ini kosong, maka samakan harus ditolak 422
        Nilai::whereIn('kelas_siswa_id', $kelas->kelasSiswa()->pluck('id'))->where('mapel_id', $mapelAgama->id)->delete();
        NilaiRaporMapel::whereIn('kelas_siswa_id', $kelas->kelasSiswa()->pluck('id'))->where('mapel_id', $mapelAgama->id)->delete();
        NilaiFormatifBulanan::whereIn('kelas_siswa_id', $kelas->kelasSiswa()->pluck('id'))->where('mapel_id', $mapelAgama->id)->delete();

        $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'sumber' => 'otomatis',
                'konteks_tab' => 'sas',
                'target_sas' => true,
                'mode' => 'kosong_saja',
            ]
        )->assertUnprocessable();

        // Otorisasi: wali kelas lain & kepsek ditolak 403
        $this->actingAs($waliLain)->postJson(
            route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'sumber' => 'otomatis',
                'target_sas' => true,
                'mode' => 'kosong_saja',
            ]
        )->assertForbidden();

        if ($kepsek) {
            $this->actingAs($kepsek)->postJson(
                route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
                [
                    'tahun' => $tahun,
                    'semester' => $semester,
                    'sumber' => 'otomatis',
                    'target_sas' => true,
                    'mode' => 'kosong_saja',
                ]
            )->assertForbidden();
        }

        // Siswa 1: STS=88 dan SAS sudah diisi manual=94
        Nilai::create(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapelAgama->id, 'periode' => 'sts', 'sumatif' => 88]);
        Nilai::create(['kelas_siswa_id' => $ks1->id, 'mapel_id' => $mapelAgama->id, 'periode' => 'sas', 'sumatif' => 94]);

        // Siswa 2: STS=82, SAS masih kosong
        Nilai::create(['kelas_siswa_id' => $ks2->id, 'mapel_id' => $mapelAgama->id, 'periode' => 'sts', 'sumatif' => 82]);

        // Siswa 3: STS & SAS kosong, tapi sudah punya Formatif Bulanan = 79
        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $ks3->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'bulan' => $bulanSemester[0],
            'nilai' => 79,
        ]);

        // 1. Mode kosong_saja di halaman SAS: Siswa 1 tetap 94, Siswa 2 terisi 82 (dari STS), Siswa 3 terisi 79 (dari Formatif)
        $resKosong = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'sumber' => 'otomatis',
                'konteks_tab' => 'sas',
                'target_sas' => true,
                'mode' => 'kosong_saja',
            ]
        );

        $resKosong->assertOk()->assertJson(['success' => true]);
        $this->assertSame('94', $resKosong->json("sas_map.{$ks1->id}"));
        $this->assertSame('82', $resKosong->json("sas_map.{$ks2->id}"));
        $this->assertSame('79', $resKosong->json("sas_map.{$ks3->id}"));

        // 2. Mode timpa dari acuan STS ke seluruh komponen (STS + SAS + Bulanan + Praktikum + Harian + Prak 1/2)
        $resTimpa = $this->actingAs($admin)->postJson(
            route('kelas.mapel.nilai.sumatif.samakan', ['kelas' => $kelas->id, 'mapel' => $mapelAgama->id]),
            [
                'tahun' => $tahun,
                'semester' => $semester,
                'sumber' => 'sts',
                'konteks_tab' => 'sts',
                'target_sts' => true,
                'target_sas' => true,
                'target_ulangan' => true,
                'target_praktik' => true,
                'target_harian' => true,
                'target_prak_agama' => true,
                'mode' => 'timpa',
            ]
        );

        $resTimpa->assertOk()->assertJson(['success' => true]);

        // Siswa 1 menjadi 88 di semua komponen & rapor akhir = 88
        $rapor1 = NilaiRaporMapel::where([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ])->firstOrFail();
        $this->assertSame(88.0, (float) $rapor1->rata_formatif);
        $this->assertSame(88.0, (float) $rapor1->nilai_uts);
        $this->assertSame(88.0, (float) $rapor1->nilai_uas);
        $this->assertSame(88.0, (float) $rapor1->praktik_1);
        $this->assertSame(88.0, (float) $rapor1->praktik_2);
        $this->assertSame(88.0, (float) $rapor1->nilai_rapor);

        // Siswa 3 otomatis fallback memakai nilai Formatif (79) untuk menyamakan STS, SAS, Harian, Bulanan, dan Rapor = 79
        $rapor3 = NilaiRaporMapel::where([
            'kelas_siswa_id' => $ks3->id,
            'mapel_id' => $mapelAgama->id,
            'tahun' => $tahun,
            'semester' => $semester,
        ])->firstOrFail();
        $this->assertSame(79.0, (float) $rapor3->nilai_uts);
        $this->assertSame(79.0, (float) $rapor3->nilai_uas);
        $this->assertSame(79.0, (float) $rapor3->nilai_rapor);
    }
}
