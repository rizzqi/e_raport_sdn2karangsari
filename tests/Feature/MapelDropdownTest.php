<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class MapelDropdownTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dropdown_formatif_harian_menampilkan_mapel_aktif_kkm_dan_tanpa_search_saat_mapel_tidak_lebih_dari_10(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $mapels = $kelas->mataPelajaran();
        if ($mapels->count() > 10) {
            MataPelajaran::whereIn('id', $mapels->slice(10)->pluck('id'))->update(['aktif' => false]);
            $mapels = $kelas->mataPelajaran();
        }

        $this->assertLessThanOrEqual(10, $mapels->count());
        $activeMapel = $mapels->first();
        $activeKkm = $kelas->getKkmForMapel($activeMapel);

        $response = $this->actingAs($admin)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $activeMapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]));

        $response->assertStatus(200);
        $response->assertSee('data-mapel-dropdown-trigger', false);
        $response->assertSee('data-panduan-tooltip-trigger', false);
        $response->assertSee('data-formatif-stats', false);
        $response->assertSee('Mapel:');
        $response->assertSee($activeMapel->nama);
        $response->assertSee('('.$activeKkm.')');
        $response->assertDontSee('data-mapel-search-input', false);
        $response->assertDontSee('Alur Otomatisasi Nilai Formatif:');
        $response->assertDontSee('Tambah Penilaian Harian Pertama');

        foreach ($mapels as $m) {
            $response->assertSee($m->nama);
            $response->assertSee((string) $kelas->getKkmForMapel($m));
        }
    }

    public function test_dropdown_mapel_menampilkan_pencarian_saat_jumlah_mapel_lebih_dari_10(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $existingCount = $kelas->mataPelajaran()->count();
        for ($i = $existingCount + 1; $i <= 12; $i++) {
            MataPelajaran::create([
                'nama' => 'Muatan Lokal Khusus '.$i,
                'kkm' => 65 + ($i % 10),
                'urutan' => 100 + $i,
                'aktif' => true,
            ]);
        }

        $mapels = $kelas->mataPelajaran();
        $this->assertGreaterThan(10, $mapels->count());
        $activeMapel = $mapels->first();

        $harianResponse = $this->actingAs($admin)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $activeMapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]));

        $harianResponse->assertStatus(200);
        $harianResponse->assertSee('data-mapel-search-input', false);
        $harianResponse->assertSee('Cari mata pelajaran...');

        $nilaiResponse = $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $activeMapel->id,
        ]));

        $nilaiResponse->assertStatus(200);
        $nilaiResponse->assertSee('data-mapel-search-input', false);
        $nilaiResponse->assertSee('Cari mata pelajaran...');

        $inputKelasResponse = $this->actingAs($admin)->get(route('nilai.input.kelas', [
            'kelas' => $kelas->id,
            'mapel_id' => $activeMapel->id,
            'periode' => 'sts',
        ]));

        $inputKelasResponse->assertStatus(200);
        $inputKelasResponse->assertSee('data-mapel-search-input', false);
        $inputKelasResponse->assertSee('('.$kelas->getKkmForMapel($activeMapel).')');
    }

    public function test_dropdown_nilai_mapel_menampilkan_progres_dan_placeholder_pada_tab_non_mapel(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();
        $activeMapel = $kelas->mataPelajaran()->first();
        $totalSiswa = $kelas->kelasSiswa()->count();

        $responseMapel = $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $activeMapel->id,
            'tab' => 'mapel',
        ]));

        $responseMapel->assertStatus(200);
        $responseMapel->assertSee('data-mapel-dropdown-trigger', false);
        $responseMapel->assertSee('data-nilai-info-trigger', false);
        $responseMapel->assertSee('data-nilai-meta-inline', false);
        $responseMapel->assertSee('data-nilai-filter-bar', false);
        $responseMapel->assertSee('data-nilai-component-summary', false);
        $responseMapel->assertSee('Mapel:');
        $responseMapel->assertSee($activeMapel->nama);
        $responseMapel->assertSee('(0/'.$totalSiswa.')');
        $responseMapel->assertSee('KKM '.$kelas->getKkmForMapel($activeMapel));
        $responseMapel->assertDontSee('dari harian &amp; bulanan', false);
        $responseMapel->assertDontSee('ringkasan capaian');

        $responsePembiasaan = $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $activeMapel->id,
            'tab' => 'pembiasaan',
        ]));

        $responsePembiasaan->assertStatus(200);
        $responsePembiasaan->assertSee('Pilih Mata Pelajaran');
    }
}
