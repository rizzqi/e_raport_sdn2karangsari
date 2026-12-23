<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasGuru;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class NilaiGuruScopeTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guru_tanpa_penugasan_ditolak_403_pada_rute_nilai_dan_formatif_harian(): void
    {
        $guru = User::factory()->create([
            'name' => 'Guru Tanpa Penugasan',
            'role' => 'guru',
        ]);
        $kelas = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);
        $ks = $kelas->kelasSiswa()->firstOrFail();

        $this->actingAs($guru)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]))->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 85],
            'sas' => [$ks->id => 88],
        ])->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertForbidden();

        $this->actingAs($guru)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertForbidden();
    }

    public function test_guru_dengan_penugasan_diizinkan_pada_kelas_sendiri_dan_ditolak_di_kelas_lain(): void
    {
        $guru = User::factory()->create([
            'name' => 'Guru Penugasan Khusus',
            'role' => 'guru',
        ]);
        $kelasAssigned = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $kelasOther = Kelas::where('nama', 'Kelas 4')->firstOrFail();
        $mapelsAssigned = $kelasAssigned->mataPelajaran()->values();
        $mapelAssigned = $mapelsAssigned[0];
        $mapelLainDiKelasSama = $mapelsAssigned[1] ?? $mapelAssigned;
        $mapelOther = $kelasOther->mataPelajaran()->first();
        $this->assertNotNull($mapelOther);
        $ks = $kelasAssigned->kelasSiswa()->firstOrFail();

        KelasGuru::create([
            'kelas_id' => $kelasAssigned->id,
            'mapel_id' => $mapelAssigned->id,
            'user_id' => $guru->id,
            'nama' => $guru->name,
            'nip' => '-',
            'urutan' => 99,
        ]);

        // Diizinkan pada kelas yang memiliki penugasan (termasuk mapel lain di kelas yang sama)
        $this->actingAs($guru)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelasAssigned->id,
            'mapel' => $mapelLainDiKelasSama->id,
        ]))->assertOk();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelasAssigned->id,
            'mapel' => $mapelAssigned->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 85],
            'sas' => [$ks->id => 88],
        ])->assertRedirect();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelasAssigned->id,
            'mapel' => $mapelAssigned->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertRedirect();

        $this->actingAs($guru)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelasAssigned->id,
            'mapel' => $mapelAssigned->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertOk();

        $this->actingAs($guru)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelasAssigned->id,
            'mapel' => $mapelAssigned->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertRedirect();

        // Ditolak 403 pada kelas lain tanpa penugasan
        $this->actingAs($guru)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelasOther->id,
            'mapel' => $mapelOther->id,
        ]))->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelasOther->id,
            'mapel' => $mapelOther->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [],
            'sas' => [],
        ])->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelasOther->id,
            'mapel' => $mapelOther->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertForbidden();

        $this->actingAs($guru)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelasOther->id,
            'mapel' => $mapelOther->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertForbidden();

        $this->actingAs($guru)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelasOther->id,
            'mapel' => $mapelOther->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertForbidden();
    }

    public function test_guru_dengan_penugasan_nama_ternormalisasi_diizinkan(): void
    {
        $guru = User::factory()->create([
            'name' => 'Rina Kartika S.Pd.',
            'role' => 'guru',
        ]);
        $kelas = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);
        $ks = $kelas->kelasSiswa()->firstOrFail();

        KelasGuru::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'user_id' => null,
            'nama' => 'Rina Kartika',
            'nip' => '-',
            'urutan' => 98,
        ]);

        $this->actingAs($guru)
            ->get(route('input-nilai'))
            ->assertRedirect(route('kelas.input-nilai', $kelas->id));

        $this->actingAs($guru)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]))->assertOk();

        $this->actingAs($guru)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 82],
            'sas' => [$ks->id => 84],
        ])->assertRedirect();

        $this->actingAs($guru)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertOk();

        $this->actingAs($guru)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertRedirect();
    }

    public function test_wali_kelas_lain_ditolak_403_dan_wali_sendiri_diizinkan(): void
    {
        $kelas1 = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $kelas4 = Kelas::where('nama', 'Kelas 4')->firstOrFail();
        $wali1 = User::findOrFail($kelas1->wali_id);
        $wali4 = User::findOrFail($kelas4->wali_id);
        $mapel = $kelas1->mataPelajaran()->first();
        $this->assertNotNull($mapel);
        $ks = $kelas1->kelasSiswa()->firstOrFail();

        // Pastikan wali kelas lain tetap ditolak 403 meskipun ada baris kelas_guru atas namanya
        KelasGuru::create([
            'kelas_id' => $kelas1->id,
            'mapel_id' => $mapel->id,
            'user_id' => $wali4->id,
            'nama' => $wali4->name,
            'nip' => '-',
            'urutan' => 97,
        ]);

        $this->actingAs($wali4)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]))->assertForbidden();

        $this->actingAs($wali4)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 80],
            'sas' => [$ks->id => 80],
        ])->assertForbidden();

        $this->actingAs($wali4)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertForbidden();

        $this->actingAs($wali4)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertForbidden();

        $this->actingAs($wali4)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertForbidden();

        // Wali kelas sendiri tetap diizinkan
        $this->actingAs($wali1)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]))->assertOk();

        $this->actingAs($wali1)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 85],
            'sas' => [$ks->id => 87],
        ])->assertRedirect();

        $this->actingAs($wali1)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertRedirect();

        $this->actingAs($wali1)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertOk();

        $this->actingAs($wali1)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertRedirect();
    }

    public function test_admin_diizinkan_penuh_dan_kepsek_read_only(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->firstOrFail();
        $kelas = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $mapel = $kelas->mataPelajaran()->first();
        $this->assertNotNull($mapel);
        $ks = $kelas->kelasSiswa()->firstOrFail();

        // Admin: semua GET dan POST diizinkan
        $this->actingAs($admin)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]))->assertOk();

        $this->actingAs($admin)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 90],
            'sas' => [$ks->id => 92],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertOk();

        $this->actingAs($admin)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertRedirect();

        // Kepsek: 200 pada GET, 403 pada POST
        $this->actingAs($kepsek)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]))->assertOk();

        $this->actingAs($kepsek)->get(route('kelas.mapel.formatif-harian', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
            'tahun' => 2026,
            'bulan' => 8,
        ]))->assertOk();

        $this->actingAs($kepsek)->post(route('kelas.mapel.nilai.simpan-terpadu', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'sts' => [$ks->id => 90],
            'sas' => [$ks->id => 92],
        ])->assertForbidden();

        $this->actingAs($kepsek)->post(route('kelas.mapel.nilai.formatif.kosongkan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'semester' => 'ganjil',
            'bulan' => '8',
            'konfirmasi' => '1',
        ])->assertForbidden();

        $this->actingAs($kepsek)->post(route('kelas.mapel.formatif-harian.simpan', [
            'kelas' => $kelas->id,
            'mapel' => $mapel->id,
        ]), [
            'tahun' => 2026,
            'bulan' => 8,
            'nilai' => [],
        ])->assertForbidden();
    }

    public function test_redirect_input_nilai_dan_dropdown_kelas_guru_hanya_memuat_kelas_yang_diampu(): void
    {
        $kelas1 = Kelas::where('nama', 'Kelas 1')->firstOrFail();
        $kelas4 = Kelas::where('nama', 'Kelas 4')->firstOrFail();
        $mapel4 = $kelas4->mataPelajaran()->first();
        $this->assertNotNull($mapel4);

        // 1. Guru tanpa penugasan diarahkan ke kelas.index dengan peringatan (tidak dikirim ke kelas 403)
        $guruKosong = User::factory()->create([
            'name' => 'Guru Belum Ditugaskan',
            'role' => 'guru',
        ]);

        $this->actingAs($guruKosong)
            ->get(route('input-nilai'))
            ->assertRedirect(route('kelas.index'))
            ->assertSessionHas('warning');

        // 2. Guru yang hanya ditugaskan di Kelas 4 diarahkan ke Kelas 4 dan dropdown kelas hanya berisi Kelas 4
        $guruSatuKelas = User::factory()->create([
            'name' => 'Guru Khusus Kelas Empat',
            'role' => 'guru',
        ]);

        KelasGuru::create([
            'kelas_id' => $kelas4->id,
            'mapel_id' => $mapel4->id,
            'user_id' => $guruSatuKelas->id,
            'nama' => $guruSatuKelas->name,
            'nip' => '-',
            'urutan' => 96,
        ]);

        $this->actingAs($guruSatuKelas)
            ->get(route('input-nilai'))
            ->assertRedirect(route('kelas.input-nilai', $kelas4->id));

        $respSatu = $this->actingAs($guruSatuKelas)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas4->id,
            'mapel' => $mapel4->id,
        ]));
        $respSatu->assertOk();
        $this->assertSame([$kelas4->id], $respSatu->viewData('kelasList')->pluck('id')->all());

        // 3. Guru yang ditugaskan di Kelas 1 dan Kelas 4 hanya melihat dua kelas tersebut di dropdown ganti kelas
        $mapel1 = $kelas1->mataPelajaran()->first();
        $this->assertNotNull($mapel1);
        KelasGuru::create([
            'kelas_id' => $kelas1->id,
            'mapel_id' => $mapel1->id,
            'user_id' => $guruSatuKelas->id,
            'nama' => $guruSatuKelas->name,
            'nip' => '-',
            'urutan' => 95,
        ]);

        $respDua = $this->actingAs($guruSatuKelas)->get(route('kelas.mapel.nilai', [
            'kelas' => $kelas1->id,
            'mapel' => $mapel1->id,
        ]));
        $respDua->assertOk();
        $this->assertSame([$kelas1->id, $kelas4->id], $respDua->viewData('kelasList')->pluck('id')->all());
    }
}
