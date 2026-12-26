<?php

namespace Tests\Feature;

use App\Models\AbsensiHarian;
use App\Models\Kehadiran;
use App\Models\KehadiranBulanan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class AbsensiHarianTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_akses_hub_absensi_harian_menampilkan_statistik_dan_kelas(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get(route('absensi-harian.index'));

        $response->assertStatus(200);
        $response->assertSee('Pusat Absensi Harian');
        $response->assertSee('Belum Diisi');
        $response->assertDontSee('Tanggal Aktif');
        $response->assertSee('data-hub-panduan-toggle', false);
        $response->assertSee('data-rombel-progress', false);
        $response->assertSee('terisi');
        $response->assertSee('Wali Kelas');
        $response->assertSee('Pendidikan Agama');
        $response->assertSee('PJOK');
    }

    public function test_wali_kelas_dapat_menginput_absensi_harian_umum_dan_tersimpan(): void
    {
        $kelas = Kelas::first();
        $wali = $kelas->wali ?? User::where('role', 'admin')->first();
        $ksList = $kelas->kelasSiswa()->take(3)->get();
        $this->assertNotEmpty($ksList);

        $tanggal = now()->format('Y-m-d');

        // Status untuk 3 siswa: Siswa 0 = H, Siswa 1 = S, Siswa 2 = I
        $statusInput = [
            $ksList[0]->id => 'H',
            $ksList[1]->id => 'S',
            $ksList[2]->id => 'I',
        ];
        $ketInput = [
            $ksList[1]->id => 'Demam flu',
            $ksList[2]->id => 'Acara keluarga',
        ];

        $response = $this->actingAs($wali)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $tanggal,
            'tipe' => 'wali',
            'status' => $statusInput,
            'keterangan' => $ketInput,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan tersimpan dengan mapel_id NULL (absen umum Wali Kelas)
        $absen0 = AbsensiHarian::where('kelas_siswa_id', $ksList[0]->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $this->assertNotNull($absen0);
        $this->assertNull($absen0->mapel_id);
        $this->assertEquals('H', $absen0->status);

        $absen1 = AbsensiHarian::where('kelas_siswa_id', $ksList[1]->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $this->assertNotNull($absen1);
        $this->assertNull($absen1->mapel_id);
        $this->assertEquals('S', $absen1->status);
        $this->assertEquals('Demam flu', $absen1->keterangan);

        $absen2 = AbsensiHarian::where('kelas_siswa_id', $ksList[2]->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $this->assertNotNull($absen2);
        $this->assertNull($absen2->mapel_id);
        $this->assertEquals('I', $absen2->status);
        $this->assertEquals('Acara keluarga', $absen2->keterangan);
    }

    public function test_guru_agama_dapat_menginput_absensi_harian_mapel_agama(): void
    {
        $kelas = Kelas::first();
        $admin = User::where('role', 'admin')->first();
        $mapelAgama = $kelas->getMapelAgama();
        $this->assertNotNull($mapelAgama);

        $ks = $kelas->kelasSiswa()->first();
        $tanggal = now()->format('Y-m-d');

        $response = $this->actingAs($admin)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $tanggal,
            'tipe' => 'agama',
            'status' => [$ks->id => 'H'],
            'keterangan' => [$ks->id => 'Aktif membaca iqro'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $absenAgama = AbsensiHarian::where('kelas_siswa_id', $ks->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $this->assertNotNull($absenAgama);
        $this->assertEquals($mapelAgama->id, $absenAgama->mapel_id);
        $this->assertEquals('H', $absenAgama->status);
        $this->assertEquals('Aktif membaca iqro', $absenAgama->keterangan);
    }

    public function test_guru_pjok_dapat_menginput_absensi_harian_mapel_pjok_dengan_catatan_fisik(): void
    {
        $kelas = Kelas::first();
        $admin = User::where('role', 'admin')->first();
        $mapelPjok = $kelas->getMapelPjok();
        $this->assertNotNull($mapelPjok);

        $ks = $kelas->kelasSiswa()->first();
        $tanggal = now()->format('Y-m-d');

        $response = $this->actingAs($admin)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $tanggal,
            'tipe' => 'pjok',
            'status' => [$ks->id => 'S'],
            'keterangan' => [$ks->id => 'Cedera kaki terkilir saat pemanasan'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $absenPjok = AbsensiHarian::where('kelas_siswa_id', $ks->id)
            ->whereDate('tanggal', $tanggal)
            ->first();
        $this->assertNotNull($absenPjok);
        $this->assertEquals($mapelPjok->id, $absenPjok->mapel_id);
        $this->assertEquals('S', $absenPjok->status);
        $this->assertEquals('Cedera kaki terkilir saat pemanasan', $absenPjok->keterangan);
    }

    public function test_sinkronisasi_absensi_harian_ke_kehadiran_bulanan_berhasil(): void
    {
        $kelas = Kelas::first();
        $admin = User::where('role', 'admin')->first();
        $ks = $kelas->kelasSiswa()->first();

        $tahun = 2026;
        $bulan = 10;

        // Buat absensi harian umum untuk bulan Oktober 2026: 2 Sakit, 1 Izin, 1 Alpa
        AbsensiHarian::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => null,
            'tanggal' => '2026-10-05',
            'status' => 'S',
            'created_by' => $admin->id,
        ]);
        AbsensiHarian::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => null,
            'tanggal' => '2026-10-06',
            'status' => 'S',
            'created_by' => $admin->id,
        ]);
        AbsensiHarian::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => null,
            'tanggal' => '2026-10-12',
            'status' => 'I',
            'created_by' => $admin->id,
        ]);
        AbsensiHarian::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => null,
            'tanggal' => '2026-10-19',
            'status' => 'A',
            'created_by' => $admin->id,
        ]);

        // Trigger sinkronisasi
        $response = $this->actingAs($admin)->post(route('kelas.absensi-harian.sync-bulanan', $kelas->id), [
            'tahun' => $tahun,
            'bulan' => $bulan,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan KehadiranBulanan terisi sesuai akumulasi (S=2, I=1, A=1)
        $this->assertDatabaseHas('kehadiran_bulanan', [
            'kelas_siswa_id' => $ks->id,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'sakit' => 2,
            'izin' => 1,
            'alpa' => 1,
        ]);
    }

    public function test_halaman_cetak_harian_dan_bulanan_dapat_diakses(): void
    {
        $kelas = Kelas::first();
        $admin = User::where('role', 'admin')->first();
        $tanggal = now()->format('Y-m-d');

        // Cetak harian
        $respHarian = $this->actingAs($admin)->get(route('kelas.absensi-harian.cetak', [
            'kelas' => $kelas->id,
            'tanggal' => $tanggal,
            'mode' => 'harian',
            'tipe' => 'wali',
        ]));
        $respHarian->assertStatus(200);
        $respHarian->assertSee('DAFTAR PRESENSI HARIAN PESERTA DIDIK');

        // Cetak bulanan
        $respBulanan = $this->actingAs($admin)->get(route('kelas.absensi-harian.cetak', [
            'kelas' => $kelas->id,
            'tanggal' => $tanggal,
            'mode' => 'bulanan',
            'tipe' => 'wali',
        ]));
        $respBulanan->assertStatus(200);
        $respBulanan->assertSee('LEGER REKAPITULASI PRESENSI HARIAN PESERTA DIDIK');
    }

    public function test_tampilan_absensi_harian_netral_tanpa_duplikat_kelas_dan_mendukung_salin_kemarin_serta_libur(): void
    {
        $kelas = Kelas::first();
        $admin = User::where('role', 'admin')->first();
        $ksList = $kelas->kelasSiswa()->take(2)->get();
        $this->assertCount(2, $ksList);

        // Gunakan hari Minggu agar peringatan akhir pekan ikut terverifikasi
        $minggu = '2026-12-06';
        $kemarin = '2026-12-05';

        // Seed 1 data kemarin agar fitur "Salin dari Kemarin" aktif
        AbsensiHarian::create([
            'kelas_siswa_id' => $ksList[0]->id,
            'mapel_id' => null,
            'tanggal' => $kemarin,
            'status' => 'H',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('kelas.absensi-harian.index', [
            'kelas' => $kelas->id,
            'tanggal' => $minggu,
            'tipe' => 'wali',
        ]));

        $response->assertOk();
        $response->assertDontSee('Absensi Harian Kelas Kelas');
        $response->assertSee('data-absensi-cetak-dropdown', false);
        $response->assertSee('data-sticky-save-bar', false);
        $response->assertSee('data-absensi-search', false);
        $response->assertSee('data-btn-salin-kemarin', false);
        $response->assertSee('data-weekend-warning', false);
        $response->assertDontSee('>L/P<', false);

        // Status awal siswa yang belum diisi harus kosong/netral (tidak otomatis 'H')
        $response->assertSee('id="status_input_'.$ksList[0]->id.'" value=""', false);

        // Kirim 1 siswa terisi 'S' dan 1 siswa masih kosong '' -> hanya siswa terpilih yang tersimpan
        $saveResp = $this->actingAs($admin)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $minggu,
            'tipe' => 'wali',
            'status' => [
                $ksList[0]->id => 'S',
                $ksList[1]->id => '',
            ],
            'keterangan' => [
                $ksList[0]->id => 'Demam',
                $ksList[1]->id => '',
            ],
        ]);

        $saveResp->assertRedirect();
        $saveResp->assertSessionHas('success');

        $this->assertDatabaseHas('absensi_harian', [
            'kelas_siswa_id' => $ksList[0]->id,
            'status' => 'S',
            'keterangan' => 'Demam',
        ]);
        $this->assertFalse(
            AbsensiHarian::where('kelas_siswa_id', $ksList[1]->id)->whereDate('tanggal', $minggu)->exists()
        );
    }

    public function test_simpan_absensi_harian_wali_otomatis_memperbarui_sia_rapor(): void
    {
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $wali = $kelas->wali ?? User::where('role', 'admin')->firstOrFail();
        $ks = $kelas->kelasSiswa()->firstOrFail();

        $semester = $kelas->semesterDefault();
        $tahun = $kelas->tahunKalenderDefault($semester);
        $bulan = $semester === 'genap' ? 2 : 8;
        $tanggal1 = sprintf('%04d-%02d-10', $tahun, $bulan);
        $tanggal2 = sprintf('%04d-%02d-11', $tahun, $bulan);

        // Simpan absensi harian wali: 1 Sakit, lalu 1 Izin
        $this->actingAs($wali)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $tanggal1,
            'tipe' => 'wali',
            'status' => [$ks->id => 'S'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($wali)->post(route('kelas.absensi-harian.simpan', $kelas->id), [
            'tanggal' => $tanggal2,
            'tipe' => 'wali',
            'status' => [$ks->id => 'I'],
        ])->assertRedirect()->assertSessionHas('success');

        // KehadiranBulanan dan Kehadiran (SIA Rapor STS & SAS) harus otomatis terisi
        $this->assertDatabaseHas('kehadiran_bulanan', [
            'kelas_siswa_id' => $ks->id,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'sakit' => 1,
            'izin' => 1,
            'alpa' => 0,
        ]);

        foreach (['sts', 'sas'] as $periode) {
            $kh = Kehadiran::where('kelas_siswa_id', $ks->id)->where('periode', $periode)->first();
            $this->assertNotNull($kh);
            $this->assertSame(1, (int) $kh->sakit);
            $this->assertSame(1, (int) $kh->izin);
            $this->assertSame(0, (int) $kh->alpa);
        }

        // Hapus tanggal pertama -> SIA Rapor otomatis berkurang (Sakit jadi 0, Izin tetap 1)
        $this->actingAs($wali)->delete(route('kelas.absensi-harian.hapus-tanggal', $kelas->id), [
            'tanggal' => $tanggal1,
            'tipe' => 'wali',
        ])->assertRedirect()->assertSessionHas('success');

        $khAfter = Kehadiran::where('kelas_siswa_id', $ks->id)->where('periode', 'sts')->first();
        $this->assertNotNull($khAfter);
        $this->assertSame(0, (int) $khAfter->sakit);
        $this->assertSame(1, (int) $khAfter->izin);
    }
}
