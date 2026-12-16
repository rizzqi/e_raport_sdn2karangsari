<?php

namespace Tests\Feature;

use App\Models\Kehadiran;
use App\Models\KehadiranBulanan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Nilai;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiFormatifHarian;
use App\Models\NilaiPembiasaan;
use App\Models\NilaiRaporMapel;
use App\Models\Pembiasaan;
use App\Models\PenilaianFormatifHarian;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\User;
use App\Services\HitungNilaiService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class RekapGrafikFilterTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_generate_chart_data_contains_all_akademik_sub_datasets(): void
    {
        $kelas = Kelas::first();
        $this->assertNotNull($kelas);

        $rekap = app(HitungNilaiService::class)->hitungRekapKelas($kelas->kelasSiswa, 'sas');
        $chartData = $rekap['chart_data'];

        // Pastikan root key ada
        $this->assertArrayHasKey('has_data', $chartData);
        $this->assertArrayHasKey('akademik', $chartData);
        $this->assertArrayHasKey('perbandingan', $chartData);
        $this->assertArrayHasKey('kehadiran', $chartData);
        $this->assertArrayHasKey('pembiasaan', $chartData);

        // Pastikan struktur akademik memuat seluruh jenis nilai
        $akademik = $chartData['akademik'];
        $this->assertArrayHasKey('rapor', $akademik);
        $this->assertArrayHasKey('uts', $akademik);
        $this->assertArrayHasKey('uas', $akademik);
        $this->assertArrayHasKey('formatif', $akademik);
        for ($b = 7; $b <= 12; $b++) {
            $this->assertArrayHasKey('formatif_'.$b, $akademik);
            $this->assertArrayHasKey('mapel', $akademik['formatif_'.$b]);
            $this->assertArrayHasKey('distribusi', $akademik['formatif_'.$b]);
            $this->assertArrayHasKey('rentang_nilai', $akademik['formatif_'.$b]);
            $this->assertArrayHasKey('summary', $akademik['formatif_'.$b]);
        }
    }

    public function test_perbandingan_dataset_structure_and_overall_metrics(): void
    {
        $kelas = Kelas::first();
        $rekap = app(HitungNilaiService::class)->hitungRekapKelas($kelas->kelasSiswa, 'sas');
        $chartData = $rekap['chart_data'];

        $pb = $chartData['perbandingan'];
        $this->assertArrayHasKey('labels', $pb);
        $this->assertArrayHasKey('full_names', $pb);
        $this->assertArrayHasKey('datasets', $pb);
        $this->assertArrayHasKey('formatif', $pb['datasets']);
        $this->assertArrayHasKey('uts', $pb['datasets']);
        $this->assertArrayHasKey('uas', $pb['datasets']);
        $this->assertArrayHasKey('rapor', $pb['datasets']);
        $this->assertArrayHasKey('overall', $pb);
        $this->assertArrayHasKey('formatif', $pb['overall']);
        $this->assertArrayHasKey('uts', $pb['overall']);
        $this->assertArrayHasKey('uas', $pb['overall']);
        $this->assertArrayHasKey('rapor', $pb['overall']);
    }

    public function test_kehadiran_sorted_by_alpa_desc_and_tren_bulanan(): void
    {
        $kelas = Kelas::first();
        $siswaList = $kelas->kelasSiswa()->take(3)->get();
        if ($siswaList->count() < 3) {
            $this->markTestSkipped('Butuh minimal 3 siswa');
        }

        // Setup kehadiran dengan variasi alpa
        Kehadiran::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[0]->id, 'periode' => 'sas'],
            ['sakit' => 1, 'izin' => 0, 'alpa' => 1]
        );
        Kehadiran::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[1]->id, 'periode' => 'sas'],
            ['sakit' => 0, 'izin' => 1, 'alpa' => 15] // Alpa tertinggi di kelas (> batas sekolah default 3)
        );
        Kehadiran::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[2]->id, 'periode' => 'sas'],
            ['sakit' => 2, 'izin' => 2, 'alpa' => 0]
        );

        // Setup kehadiran bulanan untuk tren
        KehadiranBulanan::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[0]->id, 'tahun' => 2026, 'bulan' => 7],
            ['sakit' => 1, 'izin' => 0, 'alpa' => 1]
        );
        KehadiranBulanan::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[1]->id, 'tahun' => 2026, 'bulan' => 7],
            ['sakit' => 0, 'izin' => 1, 'alpa' => 5]
        );
        KehadiranBulanan::updateOrCreate(
            ['kelas_siswa_id' => $siswaList[2]->id, 'tahun' => 2026, 'bulan' => 8],
            ['sakit' => 2, 'izin' => 2, 'alpa' => 0]
        );

        $rekap = app(HitungNilaiService::class)->hitungRekapKelas($kelas->kelasSiswa, 'sas');
        $chartData = $rekap['chart_data'];
        $kh = $chartData['kehadiran'];

        // Cek Tren Bulanan
        $this->assertArrayHasKey('tren_bulanan', $kh);
        $this->assertCount(6, $kh['tren_bulanan']['labels']); // Juli s.d. Desember
        $this->assertEquals(['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'], $kh['tren_bulanan']['labels']);

        // Cek Bar Siswa diurutkan dari Alpa DESC
        $this->assertArrayHasKey('siswa_bar', $kh);
        $bars = $kh['siswa_bar'];
        $this->assertNotEmpty($bars);

        // Siswa pertama di urutan bar harus yang memiliki Alpa terbanyak (siswaList[1] dengan 15 alpa)
        $this->assertEquals($siswaList[1]->id, $bars[0]['id']);
        $this->assertEquals(15, $bars[0]['alpa']);
        $this->assertTrue($bars[0]['is_peringatan_alpa']);

        // Pastikan urutan alpa monoton turun (DESC)
        for ($i = 0; $i < count($bars) - 1; $i++) {
            $this->assertGreaterThanOrEqual($bars[$i + 1]['alpa'], $bars[$i]['alpa']);
        }
    }

    public function test_pembiasaan_donut_totals_and_siswa_perlu_bimbingan(): void
    {
        $kelas = Kelas::first();
        $pembiasaan = Pembiasaan::aktif()->first();
        $this->assertNotNull($pembiasaan);
        $ks = $kelas->kelasSiswa()->first();
        $this->assertNotNull($ks);

        // Beri nilai PB (Perlu Bimbingan) pada siswa pertama
        NilaiPembiasaan::updateOrCreate(
            ['kelas_siswa_id' => $ks->id, 'pembiasaan_id' => $pembiasaan->id, 'periode' => 'sas'],
            ['predikat' => 'Perlu Bimbingan']
        );

        $rekap = app(HitungNilaiService::class)->hitungRekapKelas($kelas->kelasSiswa, 'sas');
        $chartData = $rekap['chart_data'];
        $pem = $chartData['pembiasaan'];

        $this->assertArrayHasKey('totals', $pem);
        $this->assertGreaterThanOrEqual(1, $pem['totals']['perlu_bimbingan']);
        $this->assertArrayHasKey('siswa_perlu_bimbingan', $pem);
        $this->assertNotEmpty($pem['siswa_perlu_bimbingan']);

        $pbSiswa = collect($pem['siswa_perlu_bimbingan'])->firstWhere('id', $ks->siswa_id);
        $this->assertNotNull($pbSiswa);
        $this->assertContains($pembiasaan->nama, $pbSiswa['aspek']);
        $this->assertNotEmpty($pbSiswa['saran']);
    }

    public function test_rekap_page_renders_new_filters_tabs_and_chart_elements(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('rekap.kelas', ['kelas' => $kelas->id, 'periode' => 'sas']));
        $response->assertStatus(200);

        // Tab baru Perbandingan
        $response->assertSee('Perbandingan Nilai');

        // Filter Bar Jenis Nilai
        $response->assertSee('Jenis Nilai:');
        $response->assertSee('Nilai Rapor (Akhir)');
        $response->assertSee('STS / UTS');
        $response->assertSee('Semesteran / UAS');
        $response->assertSee('Formatif Bulanan');
        $response->assertSee('selectBulanFormatif');

        // Canvas element ID
        $response->assertSee('id="chartPerbandingan"', false);
        $response->assertSee('id="chartKehadiranTren"', false);
        $response->assertSee('id="chartKehadiranSiswa"', false);
        $response->assertSee('id="chartPembiasaanDonut"', false);

        // KPI card element IDs
        $response->assertSee('id="kpi-mapel-tertinggi-nama"', false);
        $response->assertSee('id="kpi-mapel-terendah-nama"', false);
        $response->assertSee('id="kpi-siswa-tertinggi-nama"', false);
        $response->assertSee('id="kpi-tuntas-kkm-pct"', false);
        $response->assertSee('id="active-jenis-label"', false);

        // Box Monitoring Siswa Perlu Bimbingan
        $response->assertSee('Monitoring Intervensi Karakter');
    }

    public function test_rata_rata_kelas_hanya_membagi_siswa_yang_sudah_dinilai(): void
    {
        $kelas = Kelas::first();
        KelasSiswa::where('kelas_id', $kelas->id)->delete();

        $siswa1 = Siswa::create(['nama' => 'Siswa Satu Nilai', 'nis' => '77001', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $siswa2 = Siswa::create(['nama' => 'Siswa Kosong Satu', 'nis' => '77002', 'jenis_kelamin' => 'P', 'status' => 'aktif']);
        $siswa3 = Siswa::create(['nama' => 'Siswa Kosong Dua', 'nis' => '77003', 'jenis_kelamin' => 'L', 'status' => 'aktif']);

        $ks1 = KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa1->id]);
        KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa2->id]);
        KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa3->id]);

        $mapel = $kelas->mataPelajaran()->first();

        Nilai::create([
            'kelas_siswa_id' => $ks1->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 85,
        ]);

        $ksList = $kelas->kelasSiswa()->with('siswa')->get();
        $rekap = app(HitungNilaiService::class)->hitungRekapKelas($ksList, 'sts', 'ranking');

        $this->assertSame(85.0, (float) $rekap['rata_rata_kelas']);
        $this->assertSame('85', $rekap['rata_rata_kelas_format']);
    }

    public function test_leger_sas_dan_grafik_tidak_tercampur_sts_atau_komponen_belum_lengkap(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::with('tahunAjaran')->first();
        KelasSiswa::where('kelas_id', $kelas->id)->delete();

        $siswa = Siswa::create(['nama' => 'Raka Uji Sinkron', 'nis' => '77010', 'jenis_kelamin' => 'L', 'status' => 'aktif']);
        $ks = KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa->id]);
        $mapel = $kelas->mataPelajaran()->first();

        // Hanya punya Formatif & STS (belum ada SAS), plus nilai_rapor lama yg belum terkunci & data semester lain
        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'formatif' => 80,
            'sumatif' => 84,
        ]);

        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'semester' => 'ganjil',
            'rata_formatif' => 80,
            'nilai_uts' => 84,
            'nilai_uas' => null,
            'nilai_rapor' => 82,
            'is_locked' => false,
        ]);

        // Semester lain yang tidak boleh mencemari grafik semester ganjil
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'semester' => 'genap',
            'rata_formatif' => 95,
            'nilai_uts' => 95,
            'nilai_uas' => 95,
            'nilai_rapor' => 95,
            'is_locked' => true,
        ]);

        $service = app(HitungNilaiService::class);
        $ksList = $kelas->kelasSiswa()->with('siswa')->get();

        // 1. Periode STS: tabel & grafik default harus memakai STS murni (84), tidak tertimpa rapor/genap
        $rekapSts = $service->hitungRekapKelas($ksList, 'sts', 'ranking');
        $this->assertSame(84.0, (float) $rekapSts['rata_rata_kelas']);
        $this->assertSame('uts', $rekapSts['chart_data']['default_jenis']);
        $this->assertSame(84.0, (float) $rekapSts['chart_data']['mapel']['averages'][0]);
        $this->assertFalse($rekapSts['chart_data']['akademik']['rapor']['has_data']);
        $this->assertFalse($rekapSts['chart_data']['akademik']['uas']['has_data']);

        // 2. Periode SAS: karena UAS kosong, tabel SAS & grafik rapor harus sama-sama kosong (tidak bocor dari STS)
        $rekapSas = $service->hitungRekapKelas($ksList, 'sas', 'ranking');
        $this->assertSame(0.0, (float) $rekapSas['rata_rata_kelas']);
        $this->assertSame('rapor', $rekapSas['chart_data']['default_jenis']);
        $this->assertFalse($rekapSas['chart_data']['akademik']['rapor']['has_data']);
        $this->assertSame(0.0, (float) $rekapSas['chart_data']['mapel']['averages'][0]);
        $this->assertTrue($rekapSas['chart_data']['has_data']);

        // 3. Halaman web STS default ke STS / UTS; halaman SAS default ke Nilai Rapor Akhir dengan badge belum ada nilai
        $respSts = $this->actingAs($admin)->get(route('rekap.kelas', ['kelas' => $kelas->id, 'periode' => 'sts']));
        $respSts->assertStatus(200);
        $respSts->assertViewHas('jenisNilai', 'uts');
        $respSts->assertSee('Sumatif Tengah Semester (STS / UTS)');

        $respSas = $this->actingAs($admin)->get(route('rekap.kelas', ['kelas' => $kelas->id, 'periode' => 'sas']));
        $respSas->assertStatus(200);
        $respSas->assertViewHas('jenisNilai', 'rapor');
        $respSas->assertSee('Belum ada nilai');
    }

    public function test_leger_sts_dan_sas_identik_tanpa_koma_saat_semua_komponen_live_bernilai_sama_meski_cache_rapor_basi(): void
    {
        $kelas = Kelas::with('tahunAjaran')->first();
        KelasSiswa::where('kelas_id', $kelas->id)->delete();

        $siswa = Siswa::create(['nama' => 'Siti Seragam', 'nis' => '77020', 'jenis_kelamin' => 'P', 'status' => 'aktif']);
        $ks = KelasSiswa::create(['kelas_id' => $kelas->id, 'siswa_id' => $siswa->id]);
        $mapel = $kelas->mataPelajaran()->first(fn ($m): bool => ! $m->isAgama()) ?? $kelas->mataPelajaran()->first();

        $semester = strtolower($kelas->tahunAjaran->semester ?? 'ganjil');
        $bulan = $semester === 'genap' ? 1 : 7;

        // Data live: Harian = 80, Bulanan = 80, STS = 80, SAS = 80
        $penilaian = PenilaianFormatifHarian::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'bulan' => $bulan,
            'nama' => 'Harian 1',
            'jenis' => 'teori',
            'bobot' => 1.0,
            'urutan' => 1,
        ]);
        NilaiFormatifHarian::create([
            'penilaian_formatif_harian_id' => $penilaian->id,
            'kelas_siswa_id' => $ks->id,
            'nilai' => 80,
        ]);
        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'bulan' => $bulan,
            'nilai' => 80,
        ]);
        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sts',
            'sumatif' => 80,
        ]);
        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'periode' => 'sas',
            'sumatif' => 80,
        ]);

        // Simulasikan cache basi di NilaiRaporMapel yang angkanya berbeda & berkoma
        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapel->id,
            'tahun' => 2026,
            'semester' => $semester,
            'rata_formatif' => 85.5,
            'nilai_uts' => 82,
            'nilai_uas' => 77,
            'nilai_rapor' => 81.9,
            'is_locked' => false,
        ]);

        $service = app(HitungNilaiService::class);
        $ksList = $kelas->kelasSiswa()->with('siswa')->get();

        $rekapSts = $service->hitungRekapKelas($ksList, 'sts', 'ranking');
        $rekapSas = $service->hitungRekapKelas($ksList, 'sas', 'ranking');

        $this->assertSame('80', $rekapSts['rata_rata_kelas_format']);
        $this->assertSame('80', $rekapSas['rata_rata_kelas_format']);
        $this->assertSame('80', $rekapSts['siswa_list'][0]['hasil']['rata_sumatif_format']);
        $this->assertSame('80', $rekapSas['siswa_list'][0]['hasil']['rata_sumatif_format']);
        $this->assertSame(80.0, (float) $rekapSts['rekap_mapel'][$mapel->id]['rata_rata']);
        $this->assertSame(80.0, (float) $rekapSas['rekap_mapel'][$mapel->id]['rata_rata']);
    }
}
