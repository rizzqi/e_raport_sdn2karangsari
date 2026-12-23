<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiFormatifHarian;
use App\Models\NilaiRaporMapel;
use App\Models\User;
use App\Services\HitungNilaiService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class RaportFormatifKosongTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hitung_nilai_siswa_tanpa_formatif_tidak_menggunakan_kkm(): void
    {
        $distinctKkm = 77;
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $ks = $kelas->kelasSiswa()->firstOrFail();
        $mapels = $kelas->mataPelajaran()->values();
        $this->assertNotEmpty($mapels);

        $this->resetNilaiDanSetKkm($kelas, $ks->id, $distinctKkm);

        $semesterAktif = strtolower($kelas->tahunAjaran?->semester ?? 'ganjil');
        $firstMapel = $mapels[0];

        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $firstMapel->id,
            'periode' => 'sts',
            'formatif' => null,
            'sumatif' => 84,
        ]);

        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $firstMapel->id,
            'periode' => 'sas',
            'formatif' => null,
            'sumatif' => 88,
        ]);

        NilaiRaporMapel::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $firstMapel->id,
            'tahun' => now()->year,
            'semester' => $semesterAktif,
            'rata_formatif' => null,
            'nilai_uts' => 84,
            'nilai_uas' => 88,
        ]);

        $service = app(HitungNilaiService::class);
        $hasil = $service->hitungNilaiSiswa($ks, 'sas');

        $this->assertSame(0, $hasil['total_formatif']);
        $this->assertSame(0, $hasil['count_formatif']);
        $this->assertNull($hasil['rata_formatif']);
        $this->assertSame('-', $hasil['rata_formatif_format']);

        foreach ($hasil['baris'] as $row) {
            $this->assertSame($distinctKkm, $row['kkm']);
            $this->assertNull($row['formatif']);
            $this->assertSame('-', $row['formatif_format']);
        }
    }

    public function test_rata_formatif_hanya_menghitung_nilai_formatif_nyata(): void
    {
        $distinctKkm = 77;
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $ks = $kelas->kelasSiswa()->firstOrFail();
        $mapels = $kelas->mataPelajaran()->values();
        $this->assertGreaterThanOrEqual(2, $mapels->count());

        $this->resetNilaiDanSetKkm($kelas, $ks->id, $distinctKkm);

        $semesterAktif = strtolower($kelas->tahunAjaran?->semester ?? 'ganjil');
        $bulan = $semesterAktif === 'genap' ? 1 : 7;

        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapels[0]->id,
            'tahun' => now()->year,
            'bulan' => $bulan,
            'nilai' => 80,
        ]);

        NilaiFormatifBulanan::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapels[1]->id,
            'tahun' => now()->year,
            'bulan' => $bulan,
            'nilai' => 90,
        ]);

        $service = app(HitungNilaiService::class);
        $hasil = $service->hitungNilaiSiswa($ks, 'sas');

        $this->assertSame(2, $hasil['count_formatif']);
        $this->assertSame(170.0, $hasil['total_formatif']);
        $this->assertSame(85.0, $hasil['rata_formatif']);
        $this->assertSame('85', $hasil['rata_formatif_format']);

        $barisByMapel = collect($hasil['baris'])->keyBy('mapel_id');
        $this->assertSame(80.0, $barisByMapel[$mapels[0]->id]['formatif']);
        $this->assertSame('80', $barisByMapel[$mapels[0]->id]['formatif_format']);
        $this->assertSame(90.0, $barisByMapel[$mapels[1]->id]['formatif']);
        $this->assertSame('90', $barisByMapel[$mapels[1]->id]['formatif_format']);

        foreach ($mapels->slice(2) as $mapelKosong) {
            $this->assertNull($barisByMapel[$mapelKosong->id]['formatif']);
            $this->assertSame('-', $barisByMapel[$mapelKosong->id]['formatif_format']);
        }
    }

    public function test_raport_preview_dan_pdf_render_200_tanpa_formatif(): void
    {
        $distinctKkm = 77;
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::with('tahunAjaran')->firstOrFail();
        $ks = $kelas->kelasSiswa()->with('siswa')->firstOrFail();
        $mapels = $kelas->mataPelajaran()->values();

        $this->resetNilaiDanSetKkm($kelas, $ks->id, $distinctKkm);

        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapels[0]->id,
            'periode' => 'sts',
            'formatif' => null,
            'sumatif' => 84,
        ]);

        Nilai::create([
            'kelas_siswa_id' => $ks->id,
            'mapel_id' => $mapels[0]->id,
            'periode' => 'sas',
            'formatif' => null,
            'sumatif' => 88,
        ]);

        $previewResponse = $this->actingAs($admin)->get(route('raport.preview', [
            'kelasSiswa' => $ks->id,
            'periode' => 'sas',
        ]));

        $previewResponse->assertStatus(200);
        $previewResponse->assertSee($ks->siswa->nama);
        $previewResponse->assertViewHas('hasilNilai', function (array $hasilNilai) use ($distinctKkm): bool {
            if ($hasilNilai['rata_formatif'] !== null || $hasilNilai['rata_formatif_format'] !== '-') {
                return false;
            }
            if ($hasilNilai['count_formatif'] !== 0 || $hasilNilai['total_formatif'] !== 0) {
                return false;
            }

            foreach ($hasilNilai['baris'] as $row) {
                if ($row['kkm'] !== $distinctKkm) {
                    return false;
                }
                if ($row['formatif'] !== null || $row['formatif_format'] !== '-') {
                    return false;
                }
            }

            return true;
        });

        $pdfResponse = $this->actingAs($admin)->get(route('raport.download.pdf', [
            'kelasSiswa' => $ks->id,
            'periode' => 'sas',
        ]));

        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    private function resetNilaiDanSetKkm(Kelas $kelas, int $kelasSiswaId, int $kkm): void
    {
        NilaiFormatifBulanan::where('kelas_siswa_id', $kelasSiswaId)->delete();
        NilaiFormatifHarian::where('kelas_siswa_id', $kelasSiswaId)->delete();
        NilaiRaporMapel::where('kelas_siswa_id', $kelasSiswaId)->delete();
        Nilai::where('kelas_siswa_id', $kelasSiswaId)->delete();

        foreach ($kelas->mataPelajaran() as $mapel) {
            $kelas->mapelKkm()->updateOrCreate(
                ['mapel_id' => $mapel->id],
                ['kkm' => $kkm]
            );
        }

        $kelas->unsetRelation('mapelKkm');
        $kelas->load('mapelKkm');
    }
}
