<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiRaporMapel;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelasSiswaScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $waliA;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private KelasSiswa $ksA;

    private KelasSiswa $ksB;

    private MataPelajaran $mapel;

    private int $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tahun = 2026;

        $sekolah = Sekolah::create([
            'nama' => 'SD NEGERI 2 KARANGSARI',
            'alamat' => 'Jl. Karangsari No. 12',
            'pemda' => 'PEMERINTAH KABUPATEN BANYUWANGI',
            'dinas' => 'DINAS PENDIDIKAN',
            'kota' => 'Banyuwangi',
            'kepsek' => 'Kepala Sekolah',
            'nip' => '19720512 199603 2 001',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'ganjil',
            'aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->waliA = User::factory()->create([
            'role' => 'wali',
        ]);

        $waliB = User::factory()->create([
            'role' => 'wali',
        ]);

        $this->kelasA = Kelas::create([
            'nama' => 'Kelas 1',
            'fase' => 'Fase A',
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'wali_id' => $this->waliA->id,
            'wali_nama' => $this->waliA->name,
        ]);

        $this->kelasB = Kelas::create([
            'nama' => 'Kelas 2',
            'fase' => 'Fase A',
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'wali_id' => $waliB->id,
            'wali_nama' => $waliB->name,
        ]);

        $siswaA = Siswa::create([
            'nama' => 'Siswa Kelas A',
            'nis' => '1001',
            'nisn' => '0151000001',
            'status' => 'aktif',
        ]);

        $siswaB = Siswa::create([
            'nama' => 'Siswa Kelas B',
            'nis' => '2001',
            'nisn' => '0152000001',
            'status' => 'aktif',
        ]);

        $this->ksA = KelasSiswa::create([
            'kelas_id' => $this->kelasA->id,
            'siswa_id' => $siswaA->id,
        ]);

        $this->ksB = KelasSiswa::create([
            'kelas_id' => $this->kelasB->id,
            'siswa_id' => $siswaB->id,
        ]);

        $this->mapel = MataPelajaran::create([
            'nama' => 'Matematika',
            'kkm' => 70,
            'urutan' => 1,
            'aktif' => true,
        ]);
    }

    public function test_wali_a_gets_404_on_foreign_kelas_siswa_route_params_without_writing_rows(): void
    {
        $this->actingAs($this->waliA);

        $this->get(route('nilai.input.siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]))->assertNotFound();

        $this->post(route('nilai.simpan.siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]), [
            'periode' => 'sts',
            'sumatif' => [$this->mapel->id => 95],
            'sakit' => 2,
            'izin' => 1,
            'alpa' => 0,
        ])->assertNotFound();

        $this->post(route('kelas.input-nilai.simpan-rapor-siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]), [
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'catatan' => [$this->mapel->id => 'Catatan ilegal'],
            'kehadiran' => ['sakit' => 3, 'izin' => 2, 'alpa' => 1],
        ])->assertNotFound();

        $this->get(route('kelas.nilai-formatif.input-siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]))->assertNotFound();

        $this->post(route('kelas.nilai-formatif.simpan-siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]), [
            'tahun' => $this->tahun,
            'bulan' => 7,
            'nilai' => [$this->mapel->id => 90],
            'sakit' => 1,
            'izin' => 1,
            'alpa' => 1,
        ])->assertNotFound();

        $this->get(route('kelas.nilai-formatif.raport', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]))->assertNotFound();

        $this->get(route('kelas.nilai-formatif.rekap-semester-siswa', [
            'kelas' => $this->kelasA->id,
            'kelasSiswa' => $this->ksB->id,
        ]))->assertNotFound();

        $this->get(route('kelas.mapel.nilai.cetak-formatif-siswa-pdf', [
            'kelas' => $this->kelasA->id,
            'mapel' => $this->mapel->id,
            'kelasSiswa' => $this->ksB->id,
        ]))->assertNotFound();

        $this->assertDatabaseMissing('nilai', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('nilai_rapor_mapel', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('nilai_formatif_bulanan', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('kehadiran', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('kehadiran_bulanan', ['kelas_siswa_id' => $this->ksB->id]);
    }

    public function test_post_uts_ignores_foreign_student_and_saves_class_a_student(): void
    {
        $ksBExisting = $this->createForeignKelasSiswa('2002', '0152000002', 'Siswa B Existing');
        Nilai::create([
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sts',
            'sumatif' => 70,
        ]);
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uts' => 70,
        ]);

        $this->actingAs($this->waliA)
            ->post(route('kelas.mapel.nilai.uts', [
                'kelas' => $this->kelasA->id,
                'mapel' => $this->mapel->id,
            ]), [
                'tahun' => $this->tahun,
                'semester' => 'ganjil',
                'sts' => [
                    $this->ksA->id => 88,
                    $this->ksB->id => 99,
                    $ksBExisting->id => 100,
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai', [
            'kelas_siswa_id' => $this->ksA->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sts',
            'sumatif' => 88,
        ]);
        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $this->ksA->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uts' => 88,
        ]);

        $this->assertDatabaseMissing('nilai', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('nilai_rapor_mapel', ['kelas_siswa_id' => $this->ksB->id]);

        $this->assertDatabaseHas('nilai', [
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sts',
            'sumatif' => 70,
        ]);
        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uts' => 70,
        ]);
    }

    public function test_post_uas_ignores_foreign_student_and_saves_class_a_student(): void
    {
        $ksBExisting = $this->createForeignKelasSiswa('2003', '0152000003', 'Siswa B Existing UAS');
        Nilai::create([
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sas',
            'sumatif' => 72,
        ]);
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uas' => 72,
        ]);

        $this->actingAs($this->waliA)
            ->post(route('kelas.mapel.nilai.uas', [
                'kelas' => $this->kelasA->id,
                'mapel' => $this->mapel->id,
            ]), [
                'tahun' => $this->tahun,
                'semester' => 'ganjil',
                'sas' => [
                    $this->ksA->id => 85,
                    $this->ksB->id => 99,
                    $ksBExisting->id => 100,
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai', [
            'kelas_siswa_id' => $this->ksA->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sas',
            'sumatif' => 85,
        ]);
        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $this->ksA->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uas' => 85,
        ]);

        $this->assertDatabaseMissing('nilai', ['kelas_siswa_id' => $this->ksB->id]);
        $this->assertDatabaseMissing('nilai_rapor_mapel', ['kelas_siswa_id' => $this->ksB->id]);

        $this->assertDatabaseHas('nilai', [
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'periode' => 'sas',
            'sumatif' => 72,
        ]);
        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'nilai_uas' => 72,
        ]);
    }

    public function test_post_rapor_ignores_foreign_student_and_saves_class_a_student(): void
    {
        $ksBExisting = $this->createForeignKelasSiswa('2004', '0152000004', 'Siswa B Existing Rapor');
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'catatan' => 'Catatan awal kelas B',
            'catatan_manual' => true,
        ]);

        $this->actingAs($this->waliA)
            ->post(route('kelas.mapel.nilai.rapor', [
                'kelas' => $this->kelasA->id,
                'mapel' => $this->mapel->id,
            ]), [
                'tahun' => $this->tahun,
                'semester' => 'ganjil',
                'catatan' => [
                    $this->ksA->id => 'Catatan resmi kelas A',
                    $this->ksB->id => 'Catatan ilegal baru',
                    $ksBExisting->id => 'Catatan ilegal timpa',
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $this->ksA->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'catatan' => 'Catatan resmi kelas A',
        ]);

        $this->assertDatabaseMissing('nilai_rapor_mapel', [
            'kelas_siswa_id' => $this->ksB->id,
        ]);

        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $ksBExisting->id,
            'mapel_id' => $this->mapel->id,
            'tahun' => $this->tahun,
            'semester' => 'ganjil',
            'catatan' => 'Catatan awal kelas B',
        ]);
    }

    public function test_admin_delete_penempatan_remove_with_mismatched_kelas_returns_404_and_keeps_row(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('penempatan.remove', [
                'kelas' => $this->kelasA->id,
                'kelasSiswa' => $this->ksB->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('kelas_siswa', [
            'id' => $this->ksB->id,
            'kelas_id' => $this->kelasB->id,
        ]);
    }

    public function test_penempatan_hanya_untuk_admin_dan_pasangan_yang_cocok_dapat_dihapus(): void
    {
        $this->actingAs($this->waliA)
            ->get(route('penempatan.index', $this->kelasA->id))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('penempatan.index', $this->kelasA->id))
            ->assertOk();

        $this->actingAs($this->admin)
            ->delete(route('penempatan.remove', [
                'kelas' => $this->kelasA->id,
                'kelasSiswa' => $this->ksA->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseMissing('kelas_siswa', ['id' => $this->ksA->id]);
    }

    private function createForeignKelasSiswa(string $nis, string $nisn, string $nama): KelasSiswa
    {
        $siswa = Siswa::create([
            'nama' => $nama,
            'nis' => $nis,
            'nisn' => $nisn,
            'status' => 'aktif',
        ]);

        return KelasSiswa::create([
            'kelas_id' => $this->kelasB->id,
            'siswa_id' => $siswa->id,
        ]);
    }
}
