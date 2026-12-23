<?php

namespace Tests\Feature;

use App\Models\AbsensiHarian;
use App\Models\Ekstrakurikuler;
use App\Models\Kehadiran;
use App\Models\KehadiranBulanan;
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
use App\Models\Raport;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\DataTerkaitService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class HapusDataTerkaitTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected Sekolah $sekolah;

    protected TahunAjaran $tahunAjaran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->sekolah = Sekolah::firstOrFail();
        $this->tahunAjaran = TahunAjaran::aktif()->firstOrFail();
    }

    /**
     * @return array{kelas: Kelas, siswa: Siswa, kelasSiswa: KelasSiswa}
     */
    private function createEnrolment(string $namaKelas = 'Kelas Uji', ?TahunAjaran $tahunAjaran = null): array
    {
        $tahun = $tahunAjaran ?? $this->tahunAjaran;
        $kelas = Kelas::create([
            'nama' => $namaKelas,
            'fase' => 'Fase A',
            'sekolah_id' => $this->sekolah->id,
            'tahun_ajaran_id' => $tahun->id,
        ]);
        $siswa = Siswa::create([
            'nama' => 'Siswa '.$namaKelas,
            'nis' => 'UJI-'.uniqid(),
            'nisn' => '00'.random_int(10000000, 99999999),
            'status' => 'aktif',
        ]);
        $kelasSiswa = KelasSiswa::create([
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
        ]);

        return [
            'kelas' => $kelas,
            'siswa' => $siswa,
            'kelasSiswa' => $kelasSiswa,
        ];
    }

    public function test_kelas_destroy_is_blocked_when_student_has_real_grade(): void
    {
        $data = $this->createEnrolment('Kelas Berisi Nilai');
        $mapel = MataPelajaran::firstOrFail();
        $nilai = Nilai::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'formatif' => 80,
            'sumatif' => 85,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('kelas.index'))
            ->delete(route('kelas.destroy', $data['kelas']->id));

        $response->assertRedirect(route('kelas.index'));
        $response->assertSessionHas('error');
        $this->assertModelExists($data['kelas']);
        $this->assertModelExists($nilai);
    }

    public function test_kelas_destroy_succeeds_when_student_only_has_zero_kehadiran(): void
    {
        $data = $this->createEnrolment('Kelas Kosong');
        Kehadiran::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('kelas.destroy', $data['kelas']->id));

        $response->assertRedirect(route('kelas.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($data['kelas']);
    }

    public function test_tahun_ajaran_destroy_is_blocked_when_class_has_real_grade(): void
    {
        $tahunArsip = TahunAjaran::create([
            'tahun' => '2024/2025',
            'semester' => 'genap',
            'aktif' => false,
        ]);
        $data = $this->createEnrolment('Kelas Arsip', $tahunArsip);
        $mapel = MataPelajaran::firstOrFail();
        $nilai = Nilai::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sas',
            'sumatif' => 90,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('tahun-ajaran.index'))
            ->delete(route('tahun-ajaran.destroy', $tahunArsip->id));

        $response->assertRedirect(route('tahun-ajaran.index'));
        $response->assertSessionHas('error');
        $this->assertModelExists($tahunArsip);
        $this->assertModelExists($nilai);
    }

    public function test_tahun_ajaran_destroy_keeps_active_year_block(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('tahun-ajaran.index'))
            ->delete(route('tahun-ajaran.destroy', $this->tahunAjaran->id));

        $response->assertRedirect(route('tahun-ajaran.index'));
        $response->assertSessionHas('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
        $this->assertModelExists($this->tahunAjaran);
    }

    public function test_tahun_ajaran_destroy_succeeds_when_only_zero_kehadiran_exists(): void
    {
        $tahunArsip = TahunAjaran::create([
            'tahun' => '2023/2024',
            'semester' => 'ganjil',
            'aktif' => false,
        ]);
        $data = $this->createEnrolment('Kelas Arsip Kosong', $tahunArsip);
        Kehadiran::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('tahun-ajaran.destroy', $tahunArsip->id));

        $response->assertRedirect(route('tahun-ajaran.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($tahunArsip);
    }

    public function test_siswa_destroy_is_blocked_when_enrolment_has_real_grade(): void
    {
        $data = $this->createEnrolment('Kelas Siswa Berdata');
        $mapel = MataPelajaran::firstOrFail();
        $nilai = Nilai::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 78,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('siswa.index'))
            ->delete(route('siswa.destroy', $data['siswa']->id));

        $response->assertRedirect(route('siswa.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('lulus', (string) session('error'));
        $this->assertModelExists($data['siswa']);
        $this->assertModelExists($nilai);
    }

    public function test_siswa_destroy_succeeds_when_only_zero_kehadiran_exists(): void
    {
        $data = $this->createEnrolment('Kelas Siswa Kosong');
        Kehadiran::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('siswa.destroy', $data['siswa']->id));

        $response->assertRedirect(route('siswa.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($data['siswa']);
    }

    public function test_mapel_destroy_is_blocked_when_real_grade_exists(): void
    {
        $data = $this->createEnrolment('Kelas Mapel');
        $mapel = MataPelajaran::create([
            'nama' => 'Mapel Uji Blok',
            'kkm' => 70,
            'urutan' => 99,
            'aktif' => true,
        ]);
        $nilai = Nilai::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 88,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('mapel.index'))
            ->delete(route('mapel.destroy', $mapel->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Nonaktifkan', (string) session('error'));
        $this->assertModelExists($mapel);
        $this->assertModelExists($nilai);
    }

    public function test_mapel_destroy_is_blocked_when_nilai_formatif_harian_exists(): void
    {
        $data = $this->createEnrolment('Kelas Mapel Harian');
        $mapel = MataPelajaran::create([
            'nama' => 'Mapel Uji Harian',
            'kkm' => 70,
            'urutan' => 100,
            'aktif' => true,
        ]);
        $penilaian = PenilaianFormatifHarian::create([
            'kelas_id' => $data['kelas']->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
            'nama' => 'PH 1',
            'tanggal' => '2026-08-10',
            'bobot' => 1,
            'jenis' => 'teori',
            'urutan' => 1,
        ]);
        $nilaiHarian = NilaiFormatifHarian::create([
            'penilaian_formatif_harian_id' => $penilaian->id,
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'nilai' => 84,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('mapel.index'))
            ->delete(route('mapel.destroy', $mapel->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('error');
        $this->assertModelExists($mapel);
        $this->assertModelExists($nilaiHarian);
    }

    public function test_mapel_destroy_succeeds_when_only_empty_nilai_row_exists(): void
    {
        $data = $this->createEnrolment('Kelas Mapel Kosong');
        $mapel = MataPelajaran::create([
            'nama' => 'Mapel Uji Kosong',
            'kkm' => 70,
            'urutan' => 101,
            'aktif' => true,
        ]);
        Nilai::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'formatif' => null,
            'sumatif' => null,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('mapel.destroy', $mapel->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($mapel);
    }

    public function test_pembiasaan_destroy_is_blocked_when_real_predikat_exists(): void
    {
        $data = $this->createEnrolment('Kelas Pembiasaan');
        $pembiasaan = Pembiasaan::create([
            'nama' => 'Pembiasaan Uji Blok',
            'urutan' => 99,
            'aktif' => true,
        ]);
        $nilai = NilaiPembiasaan::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'pembiasaan_id' => $pembiasaan->id,
            'periode' => 'sts',
            'predikat' => 'Sangat Baik',
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('mapel.index'))
            ->delete(route('pembiasaan.destroy', $pembiasaan->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Nonaktifkan', (string) session('error'));
        $this->assertModelExists($pembiasaan);
        $this->assertModelExists($nilai);
    }

    public function test_pembiasaan_destroy_succeeds_when_unused(): void
    {
        $pembiasaan = Pembiasaan::create([
            'nama' => 'Pembiasaan Uji Kosong',
            'urutan' => 100,
            'aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('pembiasaan.destroy', $pembiasaan->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($pembiasaan);
    }

    public function test_ekstrakurikuler_destroy_is_blocked_when_real_grade_exists(): void
    {
        $data = $this->createEnrolment('Kelas Ekskul');
        $ekskul = Ekstrakurikuler::create([
            'nama' => 'Ekskul Uji Blok',
            'urutan' => 99,
            'aktif' => true,
        ]);
        $nilai = NilaiEkstrakurikuler::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'ekstrakurikuler_id' => $ekskul->id,
            'periode' => 'sts',
            'predikat' => 'Baik',
            'keterangan' => 'Aktif mengikuti latihan',
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('mapel.index'))
            ->delete(route('ekstrakurikuler.destroy', $ekskul->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Nonaktifkan', (string) session('error'));
        $this->assertModelExists($ekskul);
        $this->assertModelExists($nilai);
    }

    public function test_ekstrakurikuler_destroy_succeeds_when_unused(): void
    {
        $ekskul = Ekstrakurikuler::create([
            'nama' => 'Ekskul Uji Kosong',
            'urutan' => 100,
            'aktif' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('ekstrakurikuler.destroy', $ekskul->id));

        $response->assertRedirect(route('mapel.index'));
        $response->assertSessionHas('success');
        $this->assertModelMissing($ekskul);
    }

    public function test_penempatan_remove_is_blocked_when_enrolment_has_real_data(): void
    {
        $data = $this->createEnrolment('Kelas Penempatan Blok');
        $kehadiran = Kehadiran::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 2,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->from(route('penempatan.index', $data['kelas']->id))
            ->delete(route('penempatan.remove', [$data['kelas']->id, $data['kelasSiswa']->id]));

        $response->assertRedirect(route('penempatan.index', $data['kelas']->id));
        $response->assertSessionHas('error');
        $this->assertModelExists($data['kelasSiswa']);
        $this->assertModelExists($kehadiran);
    }

    public function test_penempatan_remove_succeeds_when_enrolment_only_has_zero_kehadiran(): void
    {
        $data = $this->createEnrolment('Kelas Penempatan Kosong');
        Kehadiran::create([
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('penempatan.remove', [$data['kelas']->id, $data['kelasSiswa']->id]));

        $response->assertRedirect(route('penempatan.index', $data['kelas']->id));
        $response->assertSessionHas('success');
        $this->assertModelMissing($data['kelasSiswa']);
    }

    public function test_pindah_keeps_old_enrolment_with_data_and_flashes_warning_with_count(): void
    {
        $kelasAsal = Kelas::create([
            'nama' => 'Kelas Asal Pindah',
            'fase' => 'Fase A',
            'sekolah_id' => $this->sekolah->id,
            'tahun_ajaran_id' => $this->tahunAjaran->id,
        ]);
        $kelasTujuan = Kelas::create([
            'nama' => 'Kelas Tujuan Pindah',
            'fase' => 'Fase A',
            'sekolah_id' => $this->sekolah->id,
            'tahun_ajaran_id' => $this->tahunAjaran->id,
        ]);

        $siswaBerdata = Siswa::create([
            'nama' => 'Siswa Berdata',
            'nis' => 'PND-001',
            'nisn' => '0011223344',
            'status' => 'aktif',
        ]);
        $siswaKosong = Siswa::create([
            'nama' => 'Siswa Kosong',
            'nis' => 'PND-002',
            'nisn' => '0011223345',
            'status' => 'aktif',
        ]);

        $ksBerdata = KelasSiswa::create([
            'kelas_id' => $kelasAsal->id,
            'siswa_id' => $siswaBerdata->id,
        ]);
        $ksKosong = KelasSiswa::create([
            'kelas_id' => $kelasAsal->id,
            'siswa_id' => $siswaKosong->id,
        ]);

        $mapel = MataPelajaran::firstOrFail();
        $nilai = Nilai::create([
            'kelas_siswa_id' => $ksBerdata->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 86,
        ]);
        Kehadiran::create([
            'kelas_siswa_id' => $ksKosong->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('kelas.mutasi.kenaikan'), [
                'kelas_asal_id' => $kelasAsal->id,
                'kelas_tujuan_id' => $kelasTujuan->id,
                'siswa_ids' => [$siswaBerdata->id, $siswaKosong->id],
                'mode' => 'pindah',
            ]);

        $response->assertRedirect(route('kelas.mutasi.index', [
            'tab' => 'kenaikan',
            'kelas_asal_id' => $kelasTujuan->id,
        ]));
        $response->assertSessionHas('success');
        $response->assertSessionHas('warning');
        $this->assertStringContainsString('1', (string) session('warning'));

        $this->assertModelExists($ksBerdata);
        $this->assertModelExists($nilai);
        $this->assertModelMissing($ksKosong);
        $this->assertDatabaseHas('kelas_siswa', [
            'kelas_id' => $kelasTujuan->id,
            'siswa_id' => $siswaBerdata->id,
        ]);
        $this->assertDatabaseHas('kelas_siswa', [
            'kelas_id' => $kelasTujuan->id,
            'siswa_id' => $siswaKosong->id,
        ]);
    }

    public function test_data_terkait_service_detects_each_academic_table_and_ignores_empty_rows(): void
    {
        $service = app(DataTerkaitService::class);
        $mapel = MataPelajaran::firstOrFail();

        $kosong = $this->createEnrolment('Kelas Cek Kosong');
        Nilai::create([
            'kelas_siswa_id' => $kosong['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'formatif' => 0,
            'sumatif' => null,
        ]);
        Kehadiran::create([
            'kelas_siswa_id' => $kosong['kelasSiswa']->id,
            'periode' => 'sts',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);
        KehadiranBulanan::create([
            'kelas_siswa_id' => $kosong['kelasSiswa']->id,
            'tahun' => 2026,
            'bulan' => 1,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ]);
        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $kosong['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 1,
            'nilai' => 0,
            'nilai_praktik' => null,
            'lingkup_materi' => '   ',
            'catatan' => '',
        ]);
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $kosong['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'semester' => 'ganjil',
            'rata_formatif' => 0,
            'nilai_uts' => null,
            'nilai_uas' => 0,
            'nilai_rapor' => null,
            'predikat' => '',
            'catatan' => '',
        ]);
        $this->assertFalse($service->hasDataForKelasSiswa([$kosong['kelasSiswa']->id]));

        $cekBulanan = $this->createEnrolment('Kelas Cek Bulanan');
        KehadiranBulanan::create([
            'kelas_siswa_id' => $cekBulanan['kelasSiswa']->id,
            'tahun' => 2026,
            'bulan' => 1,
            'sakit' => 1,
            'izin' => 0,
            'alpa' => 0,
        ]);
        $this->assertTrue($service->hasDataForKelasSiswa([$cekBulanan['kelasSiswa']->id]));

        $cekAbsensi = $this->createEnrolment('Kelas Cek Absensi');
        AbsensiHarian::create([
            'kelas_siswa_id' => $cekAbsensi['kelasSiswa']->id,
            'mapel_id' => null,
            'tanggal' => '2026-08-11',
            'status' => 'H',
            'keterangan' => null,
            'created_by' => $this->admin->id,
        ]);
        $this->assertTrue($service->hasDataForKelasSiswa([$cekAbsensi['kelasSiswa']->id]));

        $cekFormatifBulanan = $this->createEnrolment('Kelas Cek Formatif Bulanan');
        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $cekFormatifBulanan['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => 82,
        ]);
        $this->assertTrue($service->hasDataForKelasSiswa([$cekFormatifBulanan['kelasSiswa']->id]));

        $cekRaporMapel = $this->createEnrolment('Kelas Cek Rapor Mapel');
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $cekRaporMapel['kelasSiswa']->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'semester' => 'ganjil',
            'nilai_rapor' => 85,
        ]);
        $this->assertTrue($service->hasDataForKelasSiswa([$cekRaporMapel['kelasSiswa']->id]));

        $cekRaport = $this->createEnrolment('Kelas Cek Raport');
        Raport::create([
            'kelas_siswa_id' => $cekRaport['kelasSiswa']->id,
            'periode' => 'sts',
            'tanggal_cetak' => '2026-09-01',
            'file_path' => 'raport-uji.pdf',
            'dibuat_oleh' => $this->admin->id,
        ]);
        $this->assertTrue($service->hasDataForKelasSiswa([$cekRaport['kelasSiswa']->id]));
    }
}
