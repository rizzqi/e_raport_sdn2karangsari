<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class DaftarHadirTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_view_daftar_hadir_sheet_for_class(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.daftar-hadir', ['kelas' => $kelas->id, 'periode' => 'sts']));

        $response->assertStatus(200);
        $response->assertSee('DAFTAR HADIR ASESMEN / SUMATIF TENGAH SEMESTER (STS)');
        $response->assertSee($kelas->nama);
        $response->assertSee('REKAPITULASI KEHADIRAN');
    }

    public function test_user_can_download_daftar_hadir_excel_for_class(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.daftar-hadir.excel', ['kelas' => $kelas->id, 'periode' => 'sts']));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->assertStringContainsString('DAFTAR HADIR ASESMEN / SUMATIF TENGAH SEMESTER (STS)', $response->getContent());
        $this->assertStringContainsString($kelas->nama, $response->getContent());
    }

    public function test_user_can_view_daftar_hadir_sheet_with_custom_exam_identity(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.daftar-hadir', [
            'kelas' => $kelas->id,
            'periode' => 'sts',
            'mapel' => 'Matematika',
            'ruang' => 'Ruang 02',
            'tanggal' => 'Senin, 20 Oktober 2026',
            'waktu' => '07.30 - 09.00 WIB',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Matematika');
        $response->assertSee('Ruang 02');
        $response->assertSee('Senin, 20 Oktober 2026');
        $response->assertSee('07.30 - 09.00 WIB');
    }

    public function test_user_can_download_daftar_hadir_excel_with_custom_exam_identity(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.daftar-hadir.excel', [
            'kelas' => $kelas->id,
            'periode' => 'sas',
            'mapel' => 'Pendidikan Pancasila',
            'ruang' => 'Ruang 01',
            'tanggal' => 'Selasa, 21 Oktober 2026',
            'waktu' => '09.30 - 11.00 WIB',
        ]));

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('Pendidikan Pancasila', $content);
        $this->assertStringContainsString('Ruang 01', $content);
        $this->assertStringContainsString('Selasa, 21 Oktober 2026', $content);
        $this->assertStringContainsString('09.30 - 11.00 WIB', $content);
        $this->assertStringContainsString('Daftar_Hadir_SAS_', $response->headers->get('content-disposition'));
    }

    public function test_user_can_view_kartu_peserta_ujian_for_class(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.kartu-peserta', [
            'kelas' => $kelas->id,
            'periode' => 'sas',
            'ruang' => 'Ruang 01',
            'prefix' => '01-',
        ]));

        $response->assertStatus(200);
        $response->assertSee('KARTU PESERTA UJIAN');
        $response->assertSee('SUMATIF AKHIR SEMESTER (SAS)');
        $response->assertSee('01-001');
        $response->assertSee('Ruang 01');
    }

    public function test_user_can_mix_two_classes_in_daftar_hadir_with_ranges(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelasA = Kelas::has('kelasSiswa')->first();
        $kelasB = Kelas::where('id', '!=', $kelasA->id)->first();
        if (! $kelasB) {
            $kelasB = Kelas::create([
                'nama' => 'Kelas 6',
                'tahun_ajaran_id' => $kelasA->tahun_ajaran_id,
                'sekolah_id' => $kelasA->sekolah_id,
                'wali_id' => $admin->id,
            ]);
        }

        if (! $kelasB->kelasSiswa()->exists()) {
            $siswaB = Siswa::create([
                'nama' => 'Siswa Kelas Enam',
                'nis' => '999901',
                'nisn' => '00999901',
                'jenis_kelamin' => 'L',
            ]);
            KelasSiswa::create([
                'kelas_id' => $kelasB->id,
                'siswa_id' => $siswaB->id,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('kelas.daftar-hadir', [
            'kelas' => $kelasA->id,
            'periode' => 'sas',
            'mix_kelas_id' => $kelasB->id,
            'dari_1' => 1,
            'sampai_1' => 1,
            'dari_2' => 1,
            'sampai_2' => 1,
        ]));

        $response->assertStatus(200);
        $response->assertSee($kelasA->nama);
        $response->assertSee($kelasB->nama);
        $response->assertSee('Jumlah Siswa Terdaftar');
        $this->assertCount(2, $response->viewData('siswaList'));

        $responseExcel = $this->actingAs($admin)->get(route('kelas.daftar-hadir.excel', [
            'kelas' => $kelasA->id,
            'periode' => 'sas',
            'mix_kelas_id' => $kelasB->id,
            'dari_1' => 1,
            'sampai_1' => 1,
            'dari_2' => 1,
            'sampai_2' => 1,
        ]));

        $responseExcel->assertStatus(200);
        $this->assertStringContainsString('_mix_', $responseExcel->headers->get('content-disposition'));
    }

    public function test_kartu_peserta_preserves_original_number_when_filtered_by_range(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::has('kelasSiswa')->first();

        $response = $this->actingAs($admin)->get(route('kelas.kartu-peserta', [
            'kelas' => $kelas->id,
            'periode' => 'sas',
            'ruang' => 'Ruang 06',
            'prefix' => '05-',
            'dari' => 2,
            'sampai' => 2,
        ]));

        $response->assertStatus(200);
        $siswaList = $response->viewData('siswaList');
        $this->assertCount(1, $siswaList);
        $this->assertEquals(2, $siswaList->first()->no_urut_asli);
        $response->assertSee('05-002');
        $response->assertSee('Ruang 06');
    }

    public function test_kartu_peserta_dan_daftar_hadir_keep_absensi_nav_active_and_back_link_appropriate(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas3 = Kelas::where('nama', 'Kelas 3')->firstOrFail();

        $kartuUrl = route('kelas.kartu-peserta', ['kelas' => $kelas3, 'periode' => 'sts']);
        $this->assertStringContainsString('/kelas/kelas-3/kartu-peserta', $kartuUrl);

        $response = $this->actingAs($admin)->get($kartuUrl);
        $response->assertStatus(200);
        $response->assertSee('href="'.route('absensi-harian.index').'"', false);
        $response->assertSee('title="Kembali ke Absensi Harian"', false);
        $response->assertDontSee('title="Kembali ke Detail Kelas"', false);

        // Pastikan navbar menyorot Absensi Harian, bukan Rombel (Kelas) di Data Sekolah
        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/<a href="[^"]*\/absensi-harian"[^>]*bg-white\/15 text-white font-bold/',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a href="[^"]*\/kelas"[^>]*bg-emerald-50\/70 text-emerald-800 font-bold/',
            $html
        );

        // Jika dibuka dengan parameter dari=kelas, tombol kembali mengarah ke detail kelas
        $fromKelasResponse = $this->actingAs($admin)->get(route('kelas.daftar-hadir', [
            'kelas' => $kelas3,
            'periode' => 'sts',
            'dari' => 'kelas',
        ]));
        $fromKelasResponse->assertStatus(200);
        $fromKelasResponse->assertSee('href="'.route('kelas.show', $kelas3).'"', false);
        $fromKelasResponse->assertSee('title="Kembali ke Detail Kelas"', false);
    }
}
