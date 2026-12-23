<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultPeriodeKelasTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{admin: User, sekolah: Sekolah, mapel: MataPelajaran}
     */
    private function seedBase(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sekolah = Sekolah::create([
            'nama' => 'SD Negeri 2 Karangsari',
            'alamat' => 'Jl. Karangsari',
            'pemda' => 'Kabupaten Banyuwangi',
            'dinas' => 'Dinas Pendidikan',
            'kota' => 'Banyuwangi',
            'kepsek' => 'Kepala Sekolah',
            'nip' => '19700101 199501 1 001',
        ]);
        $mapel = MataPelajaran::create([
            'nama' => 'Matematika',
            'kkm' => 70,
            'urutan' => 1,
            'aktif' => true,
        ]);

        return [
            'admin' => $admin,
            'sekolah' => $sekolah,
            'mapel' => $mapel,
        ];
    }

    /**
     * @return array{kelas: Kelas, kelasSiswa: KelasSiswa, tahunAjaran: TahunAjaran}
     */
    private function seedKelasWithSiswa(Sekolah $sekolah, string $tahun, string $semester): array
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun' => $tahun,
            'semester' => $semester,
            'aktif' => true,
        ]);

        $kelas = Kelas::create([
            'nama' => 'Kelas 4',
            'fase' => 'Fase B',
            'sekolah_id' => $sekolah->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nama' => 'Budi Santoso',
            'nis' => '1001',
            'nisn' => '0151234501',
            'status' => 'aktif',
        ]);

        $kelasSiswa = KelasSiswa::create([
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
        ]);

        return [
            'kelas' => $kelas,
            'kelasSiswa' => $kelasSiswa,
            'tahunAjaran' => $tahunAjaran,
        ];
    }

    public function test_ganjil_class_opened_in_january_next_year_defaults_to_first_year_and_month_12(): void
    {
        Carbon::setTestNow('2027-01-15');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.nilai', ['kelas' => $data['kelas']->id, 'mapel' => $base['mapel']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('semester', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.nilai-formatif.index', ['kelas' => $data['kelas']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('bulan', 12);

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.formatif-harian', ['kelas' => $data['kelas']->id, 'mapel' => $base['mapel']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('bulan', 12);
    }

    public function test_saving_grades_without_tahun_or_semester_uses_class_tahun_ajaran_defaults(): void
    {
        Carbon::setTestNow('2027-01-15');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->post(route('kelas.mapel.nilai.simpan-terpadu', [
                'kelas' => $data['kelas']->id,
                'mapel' => $base['mapel']->id,
            ]), [
                'sts' => [$data['kelasSiswa']->id => 85],
                'sas' => [$data['kelasSiswa']->id => 90],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $base['mapel']->id,
            'tahun' => 2026,
            'semester' => 'ganjil',
        ]);

        $this->actingAs($base['admin'])
            ->post(route('kelas.nilai-formatif.simpan-siswa', [
                'kelas' => $data['kelas']->id,
                'kelasSiswa' => $data['kelasSiswa']->id,
            ]), [
                'nilai' => [$base['mapel']->id => 88],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai_formatif_bulanan', [
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $base['mapel']->id,
            'tahun' => 2026,
            'bulan' => 12,
        ]);
    }

    public function test_genap_class_opened_in_december_defaults_to_second_year_and_month_1(): void
    {
        Carbon::setTestNow('2026-12-20');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'genap');

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.nilai', ['kelas' => $data['kelas']->id, 'mapel' => $base['mapel']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2027)
            ->assertViewHas('semester', 'genap');

        $this->actingAs($base['admin'])
            ->get(route('kelas.nilai-formatif.index', ['kelas' => $data['kelas']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2027)
            ->assertViewHas('bulan', 1);

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.formatif-harian', ['kelas' => $data['kelas']->id, 'mapel' => $base['mapel']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2027)
            ->assertViewHas('bulan', 1);
    }

    public function test_explicit_tahun_and_bulan_query_params_override_defaults(): void
    {
        Carbon::setTestNow('2027-01-15');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.nilai-formatif.index', [
                'kelas' => $data['kelas']->id,
                'tahun' => 2025,
                'bulan' => 9,
            ]))
            ->assertOk()
            ->assertViewHas('tahun', 2025)
            ->assertViewHas('bulan', 9);

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.nilai', [
                'kelas' => $data['kelas']->id,
                'mapel' => $base['mapel']->id,
                'tahun' => 2025,
            ]))
            ->assertOk()
            ->assertViewHas('tahun', 2025);
    }

    public function test_ganjil_class_in_september_keeps_current_year_and_month(): void
    {
        Carbon::setTestNow('2026-09-10');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.mapel.nilai', ['kelas' => $data['kelas']->id, 'mapel' => $base['mapel']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('semester', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.nilai-formatif.index', ['kelas' => $data['kelas']->id]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('bulan', 9);
    }

    public function test_explicit_semester_different_from_class_shifts_default_year(): void
    {
        Carbon::setTestNow('2026-12-20');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->post(route('kelas.mapel.nilai.simpan-terpadu', [
                'kelas' => $data['kelas']->id,
                'mapel' => $base['mapel']->id,
            ]), [
                'semester' => 'genap',
                'sts' => [$data['kelasSiswa']->id => 80],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('nilai_rapor_mapel', [
            'kelas_siswa_id' => $data['kelasSiswa']->id,
            'mapel_id' => $base['mapel']->id,
            'tahun' => 2027,
            'semester' => 'genap',
        ]);
    }

    public function test_out_of_range_bulan_falls_back_to_class_bulan_default(): void
    {
        Carbon::setTestNow('2027-01-15');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.nilai-formatif.index', [
                'kelas' => $data['kelas']->id,
                'bulan' => 99,
            ]))
            ->assertOk()
            ->assertViewHas('tahun', 2026)
            ->assertViewHas('bulan', 12);
    }

    public function test_helpers_handle_genap_mid_year_and_unparseable_or_missing_tahun_ajaran(): void
    {
        Carbon::setTestNow('2026-08-15');
        $genap = new TahunAjaran(['tahun' => '2026/2027', 'semester' => 'genap']);
        $kelasGenap = new Kelas;
        $kelasGenap->setRelation('tahunAjaran', $genap);

        $this->assertSame('genap', $kelasGenap->semesterDefault());
        $this->assertSame(2027, $kelasGenap->tahunKalenderDefault());
        $this->assertSame(6, $kelasGenap->bulanDefault());
        $this->assertSame(2026, $kelasGenap->tahunKalenderDefault('ganjil'));
        $this->assertSame(8, $kelasGenap->bulanDefault('ganjil'));

        $unparseable = new TahunAjaran(['tahun' => 'invalid', 'semester' => 'genap']);
        $kelasInvalid = new Kelas;
        $kelasInvalid->setRelation('tahunAjaran', $unparseable);
        $this->assertSame(2026, $kelasInvalid->tahunKalenderDefault());

        $kelasNoTa = new Kelas;
        $kelasNoTa->setRelation('tahunAjaran', null);
        $this->assertSame('ganjil', $kelasNoTa->semesterDefault());
        $this->assertSame(2026, $kelasNoTa->tahunKalenderDefault());
        $this->assertSame(8, $kelasNoTa->bulanDefault());
    }

    public function test_sia_pembiasaan_hidden_tahun_uses_class_default(): void
    {
        Carbon::setTestNow('2027-01-15');
        $base = $this->seedBase();
        $data = $this->seedKelasWithSiswa($base['sekolah'], '2026/2027', 'ganjil');

        $this->actingAs($base['admin'])
            ->get(route('kelas.sia-pembiasaan.index', ['kelas' => $data['kelas']->id]))
            ->assertOk()
            ->assertSee('name="tahun" value="2026"', false);
    }
}
