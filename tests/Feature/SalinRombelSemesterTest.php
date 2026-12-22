<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasMapelKkm;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class SalinRombelSemesterTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_shows_zero_stats_and_copy_action_when_switching_to_empty_genap_semester(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $jumlahKelasGanjil = Kelas::where('tahun_ajaran_id', $ganjil->id)->count();

        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('tahun-ajaran.set-aktif', $genap->id))
            ->assertRedirect(route('tahun-ajaran.index'));

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('totalKelas', 0);
        $response->assertViewHas('totalSiswa', 0);
        $response->assertViewHas('totalRaportDicetak', 0);
        $response->assertSee('data-dashboard-copy-rombel-btn', false);
        $response->assertSee("Salin {$jumlahKelasGanjil} Rombel");
        $response->assertSee($ganjil->nama_lengkap);

        // Arsip semester ganjil tetap utuh
        $this->assertSame($jumlahKelasGanjil, Kelas::where('tahun_ajaran_id', $ganjil->id)->count());
    }

    public function test_admin_can_copy_rombels_students_teachers_and_kkm_to_genap_without_affecting_ganjil_grades(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $kelas1Ganjil = Kelas::where('tahun_ajaran_id', $ganjil->id)
            ->where('nama', 'Kelas 1')
            ->firstOrFail();

        $kelas1Ganjil->update([
            'tanggal_raport_sts' => '2026-10-15',
            'tanggal_raport_sas' => '2026-12-18',
        ]);

        $mapel = MataPelajaran::firstOrFail();
        KelasMapelKkm::updateOrCreate(
            ['kelas_id' => $kelas1Ganjil->id, 'mapel_id' => $mapel->id],
            ['kkm' => 78]
        );

        $ksAktif = KelasSiswa::where('kelas_id', $kelas1Ganjil->id)->firstOrFail();
        Nilai::updateOrCreate(
            ['kelas_siswa_id' => $ksAktif->id, 'mapel_id' => $mapel->id, 'periode' => 'sts'],
            ['formatif' => 85, 'sumatif' => 88]
        );

        $siswaLulus = Siswa::create([
            'nama' => 'Alumni Sudah Lulus',
            'nis' => '888001',
            'nisn' => '00888001',
            'status' => 'lulus',
        ]);
        KelasSiswa::create([
            'kelas_id' => $kelas1Ganjil->id,
            'siswa_id' => $siswaLulus->id,
        ]);

        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => true,
        ]);
        $ganjil->update(['aktif' => false]);

        $response = $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('tahun-ajaran.salin-rombel', $genap->id), [
                'sumber_tahun_ajaran_id' => $ganjil->id,
                'salin_siswa' => '1',
            ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $jumlahKelasGanjil = Kelas::where('tahun_ajaran_id', $ganjil->id)->count();
        $this->assertSame($jumlahKelasGanjil, Kelas::where('tahun_ajaran_id', $genap->id)->count());

        $kelas1Genap = Kelas::with(['guruPengampu', 'mapelKkm', 'kelasSiswa'])
            ->where('tahun_ajaran_id', $genap->id)
            ->where('nama', 'Kelas 1')
            ->firstOrFail();

        $this->assertSame($kelas1Ganjil->fase, $kelas1Genap->fase);
        $this->assertSame($kelas1Ganjil->wali_id, $kelas1Genap->wali_id);
        $this->assertSame($kelas1Ganjil->wali_nama, $kelas1Genap->wali_nama);
        $this->assertSame($kelas1Ganjil->wali_nip, $kelas1Genap->wali_nip);
        $this->assertNull($kelas1Genap->tanggal_raport_sts);
        $this->assertNull($kelas1Genap->tanggal_raport_sas);

        // Guru pengampu & KKM tersalin
        $this->assertSame($kelas1Ganjil->guruPengampu()->count(), $kelas1Genap->guruPengampu->count());
        $this->assertDatabaseHas('kelas_mapel_kkm', [
            'kelas_id' => $kelas1Genap->id,
            'mapel_id' => $mapel->id,
            'kkm' => 78,
        ]);

        // Siswa aktif tersalin, siswa lulus tidak tersalin
        $this->assertDatabaseHas('kelas_siswa', [
            'kelas_id' => $kelas1Genap->id,
            'siswa_id' => $ksAktif->siswa_id,
        ]);
        $this->assertDatabaseMissing('kelas_siswa', [
            'kelas_id' => $kelas1Genap->id,
            'siswa_id' => $siswaLulus->id,
        ]);

        // Nilai semester genap dimulai bersih, nilai ganjil tetap aman
        $genapKsIds = $kelas1Genap->kelasSiswa->pluck('id');
        $this->assertSame(0, Nilai::whereIn('kelas_siswa_id', $genapKsIds)->count());
        $this->assertDatabaseHas('nilai', [
            'kelas_siswa_id' => $ksAktif->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 88,
        ]);
    }

    public function test_salin_rombel_is_idempotent_and_does_not_create_duplicates(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => false,
        ]);

        $this->actingAs($admin)->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '1',
        ])->assertRedirect();

        $kelasCountFirst = Kelas::where('tahun_ajaran_id', $genap->id)->count();
        $kelasIdsFirst = Kelas::where('tahun_ajaran_id', $genap->id)->pluck('id');
        $siswaCountFirst = KelasSiswa::whereIn('kelas_id', $kelasIdsFirst)->count();

        // Jalankan ulang salin rombel pada tujuan yang sama
        $this->actingAs($admin)->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame($kelasCountFirst, Kelas::where('tahun_ajaran_id', $genap->id)->count());
        $this->assertSame($siswaCountFirst, KelasSiswa::whereIn('kelas_id', $kelasIdsFirst)->count());
    }

    public function test_admin_can_copy_rombels_without_students_when_salin_siswa_is_false(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $genap = TahunAjaran::create([
            'tahun' => '2027/2028',
            'semester' => 'ganjil',
            'aktif' => false,
        ]);

        $this->actingAs($admin)->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '0',
        ])->assertRedirect()->assertSessionHas('success');

        $genapKelasIds = Kelas::where('tahun_ajaran_id', $genap->id)->pluck('id');
        $this->assertSame(Kelas::where('tahun_ajaran_id', $ganjil->id)->count(), $genapKelasIds->count());
        $this->assertSame(0, KelasSiswa::whereIn('kelas_id', $genapKelasIds)->count());
    }

    public function test_admin_can_create_new_semester_and_copy_rombels_immediately(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $expectedKelasCount = Kelas::where('tahun_ajaran_id', $ganjil->id)->count();

        $response = $this->actingAs($admin)->post(route('tahun-ajaran.store'), [
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => '1',
            'salin_dari_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '1',
        ]);

        $response->assertRedirect(route('tahun-ajaran.index'));
        $response->assertSessionHas('success');

        $genap = TahunAjaran::where('tahun', $ganjil->tahun)->where('semester', 'genap')->firstOrFail();
        $this->assertTrue($genap->aktif);
        $this->assertSame($expectedKelasCount, Kelas::where('tahun_ajaran_id', $genap->id)->count());
    }

    public function test_salin_rombel_rejects_same_source_and_target_or_empty_source(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $genapKosong = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => false,
        ]);

        // Sumber sama dengan tujuan
        $this->actingAs($admin)
            ->post(route('tahun-ajaran.salin-rombel', $ganjil->id), [
                'sumber_tahun_ajaran_id' => $ganjil->id,
            ])
            ->assertSessionHasErrors('sumber_tahun_ajaran_id');

        // Sumber belum memiliki rombel
        $this->actingAs($admin)
            ->post(route('tahun-ajaran.salin-rombel', $ganjil->id), [
                'sumber_tahun_ajaran_id' => $genapKosong->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_non_admin_and_guest_cannot_copy_rombels(): void
    {
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => false,
        ]);

        // Guest diarahkan ke login
        $this->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
        ])->assertRedirect(route('login'));

        // Wali dan Kepsek ditolak 403
        $wali = User::where('role', 'wali')->firstOrFail();
        $this->actingAs($wali)
            ->post(route('tahun-ajaran.salin-rombel', $genap->id), [
                'sumber_tahun_ajaran_id' => $ganjil->id,
            ])
            ->assertStatus(403);

        $kepsek = User::where('role', 'kepsek')->firstOrFail();
        $this->actingAs($kepsek)
            ->post(route('tahun-ajaran.salin-rombel', $genap->id), [
                'sumber_tahun_ajaran_id' => $ganjil->id,
            ])
            ->assertStatus(403);
    }

    public function test_kelas_index_filters_by_active_semester_and_supports_switching_periods(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $ganjilCount = Kelas::where('tahun_ajaran_id', $ganjil->id)->count();

        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => true,
        ]);
        $ganjil->update(['aktif' => false]);

        $this->actingAs($admin)->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '1',
        ]);

        // Default kelas.index hanya menampilkan periode aktif (Genap)
        $genapResponse = $this->actingAs($admin)->get(route('kelas.index'));
        $genapResponse->assertStatus(200);
        $this->assertSame($ganjilCount, substr_count($genapResponse->getContent(), 'data-kelas-card'));
        $genapResponse->assertSee('data-kelas-tahun-filter', false);

        // Filter ke periode Ganjil menampilkan arsip Ganjil
        $ganjilResponse = $this->actingAs($admin)->get(route('kelas.index', ['tahun_ajaran_id' => $ganjil->id]));
        $ganjilResponse->assertStatus(200);
        $this->assertSame($ganjilCount, substr_count($ganjilResponse->getContent(), 'data-kelas-card'));

        // Filter 'semua' menampilkan gabungan semua periode
        $semuaResponse = $this->actingAs($admin)->get(route('kelas.index', ['tahun_ajaran_id' => 'semua']));
        $semuaResponse->assertStatus(200);
        $this->assertSame($ganjilCount * 2, substr_count($semuaResponse->getContent(), 'data-kelas-card'));
    }

    public function test_input_nilai_redirect_and_absensi_hub_follow_active_semester(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $wali1 = User::where('email', 'wali1@sdn2karangsari.sch.id')->firstOrFail();
        $ganjil = TahunAjaran::aktif()->firstOrFail();
        $ganjilCount = Kelas::where('tahun_ajaran_id', $ganjil->id)->count();

        $genap = TahunAjaran::create([
            'tahun' => $ganjil->tahun,
            'semester' => 'genap',
            'aktif' => true,
        ]);
        $ganjil->update(['aktif' => false]);

        $this->actingAs($admin)->post(route('tahun-ajaran.salin-rombel', $genap->id), [
            'sumber_tahun_ajaran_id' => $ganjil->id,
            'salin_siswa' => '1',
        ]);

        $kelas1Genap = Kelas::where('tahun_ajaran_id', $genap->id)
            ->where('wali_id', $wali1->id)
            ->firstOrFail();

        // Tombol cepat Input Nilai mengarahkan Wali Kelas 1 ke Kelas 1 Semester Genap (bukan Ganjil)
        $this->actingAs($wali1)
            ->get(route('input-nilai'))
            ->assertRedirect(route('kelas.input-nilai', $kelas1Genap->id));

        // Hub Absensi Harian hanya menampilkan rombel semester aktif (tidak dobel)
        $absensiResponse = $this->actingAs($admin)->get(route('absensi-harian.index'));
        $absensiResponse->assertStatus(200);
        $absensiResponse->assertViewHas('kelasList', fn ($list) => $list->count() === $ganjilCount);
    }
}
