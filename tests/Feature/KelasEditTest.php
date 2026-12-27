<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class KelasEditTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_update_kelas_nama_and_fase(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();
        $this->assertNotNull($kelas);

        $response = $this->actingAs($admin)->put(route('kelas.update', $kelas->id), [
            'nama' => 'Kelas 3',
            'fase' => 'Fase B',
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'wali_nama' => 'Erna Sugiartiningsih, S.Pd',
            'wali_nip' => '19870101 201001 2 005',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $kelas->refresh();
        $this->assertEquals('Kelas 3', $kelas->nama);
        $this->assertEquals('Fase B', $kelas->fase);
        $this->assertEquals('Erna Sugiartiningsih, S.Pd', $kelas->wali_nama);
    }

    public function test_admin_can_update_all_kelas_fields(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();
        $ta = TahunAjaran::first();

        $response = $this->actingAs($admin)->put(route('kelas.update', $kelas->id), [
            'nama' => 'Kelas 4A',
            'fase' => 'Fase B',
            'tahun_ajaran_id' => $ta->id,
            'wali_nama' => 'Guru Pengganti, S.Pd.',
            'wali_nip' => '19900202 201502 1 002',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $kelas->refresh();
        $this->assertEquals('Kelas 4A', $kelas->nama);
        $this->assertEquals('Fase B', $kelas->fase);
        $this->assertEquals('Guru Pengganti, S.Pd.', $kelas->wali_nama);
        $this->assertEquals('19900202 201502 1 002', $kelas->wali_nip);
    }

    public function test_wali_cannot_update_kelas_structure(): void
    {
        $wali = User::where('role', 'wali')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($wali)->put(route('kelas.update', $kelas->id), [
            'nama' => 'Kelas Hacker',
            'fase' => 'Fase C',
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'wali_nama' => 'Wali',
        ]);

        $response->assertStatus(403);
    }

    public function test_validation_fails_if_nama_or_fase_empty(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->put(route('kelas.update', $kelas->id), [
            'nama' => '',
            'fase' => '',
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
        ]);

        $response->assertSessionHasErrors(['nama', 'fase']);
    }

    public function test_kelas_index_displays_edit_kelas_modal_for_admin(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get(route('kelas.index'));
        $response->assertStatus(200);
        $response->assertSee('Edit Kelas');
        $response->assertSee('modalEditKelas');
    }

    public function test_kelas_show_displays_edit_kelas_modal_for_admin(): void
    {
        $admin = User::where('role', 'admin')->first();
        $kelas = Kelas::first();

        $response = $this->actingAs($admin)->get(route('kelas.show', $kelas->id));
        $response->assertStatus(200);
        $response->assertSee('Edit Kelas & Fase', false);
        $response->assertSee('modalEditKelas');
    }

    public function test_kelas_index_sorts_cards_by_tingkat_and_nama(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $tahunAktif = TahunAjaran::firstOrFail();
        $sekolahId = Kelas::firstOrFail()->sekolah_id;

        // Tambah Kelas 4B lebih dulu daripada Kelas 4A untuk memastikan urutan nama konsisten
        Kelas::create([
            'nama' => 'Kelas 4B',
            'fase' => 'Fase B',
            'sekolah_id' => $sekolahId,
            'tahun_ajaran_id' => $tahunAktif->id,
            'wali_nama' => 'Wali 4B, S.Pd.',
        ]);

        Kelas::create([
            'nama' => 'Kelas 4A',
            'fase' => 'Fase B',
            'sekolah_id' => $sekolahId,
            'tahun_ajaran_id' => $tahunAktif->id,
            'wali_nama' => 'Wali 4A, S.Pd.',
        ]);

        $response = $this->actingAs($admin)->get(route('kelas.index'));
        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Kelas 1',
            'Kelas 2',
            'Kelas 3',
            'Kelas 4',
            'Kelas 4A',
            'Kelas 4B',
            'Kelas 5',
            'Kelas 6',
        ]);
    }

    public function test_kelas_index_consolidates_edit_menu_and_footer_actions_dropdown(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelasCount = Kelas::count();

        $response = $this->actingAs($admin)->get(route('kelas.index'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertSame($kelasCount, substr_count($html, 'data-kelas-edit-menu'));
        $this->assertSame($kelasCount, substr_count($html, 'data-kelas-more-menu'));
        $response->assertDontSee('fa-gear');

        $response->assertSee('Edit Kelas &amp; Fase', false);
        $response->assertSee('Edit Wali Kelas &amp; NIP', false);
        $response->assertSee('Hapus Kelas');
        $response->assertSee('Input Nilai');
        $response->assertSee('Siswa');
        $response->assertSee('Lainnya');
        $response->assertSee('Rekap &amp; Leger Nilai', false);
        $response->assertSee('Cetak Rapor STS');
        $response->assertSee('Unduh PDF STS');
        $response->assertSee('Cetak Rapor SAS');
        $response->assertSee('Unduh PDF SAS');
    }

    public function test_kelas_index_respects_role_permissions_for_edit_menu_and_primary_cta(): void
    {
        $wali = User::where('email', 'wali1@sdn2karangsari.sch.id')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->firstOrFail();

        $waliResponse = $this->actingAs($wali)->get(route('kelas.index'));
        $waliResponse->assertStatus(200);
        $waliResponse->assertSee('data-kelas-edit-menu', false);
        $waliResponse->assertSee('Edit Wali Kelas &amp; NIP', false);
        $waliResponse->assertDontSee('Edit Kelas &amp; Fase', false);
        $waliResponse->assertDontSee('Hapus Kelas');
        $waliResponse->assertSee('Input Nilai');

        $kepsekResponse = $this->actingAs($kepsek)->get(route('kelas.index'));
        $kepsekResponse->assertStatus(200);
        $kepsekResponse->assertDontSee('data-kelas-edit-menu', false);
        $kepsekResponse->assertSee('Pantau Nilai');
    }

    public function test_kelas_index_standardizes_nip_display_and_fixes_wali_nama_typo(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $kelas3 = Kelas::where('nama', 'Kelas 3')->firstOrFail();
        $kelas3->update(['wali_nip' => '196712132008012013']);

        $kelas2 = Kelas::where('nama', 'Kelas 2')->firstOrFail();
        $kelas2->update(['wali_nip' => '-']);

        $kelasCount = Kelas::count();
        $response = $this->actingAs($admin)->get(route('kelas.index'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertSame($kelasCount, substr_count($html, 'data-kelas-nip'));
        $response->assertSee('NIP: 19671213 200801 2 013');
        $response->assertSee('NIP: -');
        $response->assertDontSee('SIska');

        $this->assertSame('19671213 200801 2 013', Kelas::formatNip('NIP. 196712132008012013'));
        $this->assertSame('19920723 202221 2 004', Kelas::formatNip('199207232022212004'));
        $this->assertSame('-', Kelas::formatNip(null));
        $this->assertSame('-', Kelas::formatNip(' - '));
    }

    public function test_seeded_kelas_have_matching_slug_urls_and_support_slug_and_id_binding(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        for ($i = 1; $i <= 6; $i++) {
            $kelas = Kelas::where('nama', "Kelas {$i}")->firstOrFail();
            $this->assertSame("kelas-{$i}", $kelas->slug);
            $this->assertSame($i, $kelas->id);
        }

        $kelas3 = Kelas::where('nama', 'Kelas 3')->firstOrFail();
        $expectedUrl = route('kelas.show', $kelas3);
        $this->assertStringEndsWith('/kelas/kelas-3', $expectedUrl);

        // Halaman daftar kelas menautkan Kelas 3 menggunakan slug /kelas/kelas-3
        $indexResponse = $this->actingAs($admin)->get(route('kelas.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('href="'.$expectedUrl.'"', false);

        // Route binding via slug berjalan normal
        $slugResponse = $this->actingAs($admin)->get('/kelas/kelas-3');
        $slugResponse->assertStatus(200);
        $slugResponse->assertSee('Kelas 3');

        // Route binding via ID numerik lama tetap didukung untuk kompatibilitas
        $idResponse = $this->actingAs($admin)->get('/kelas/'.$kelas3->id);
        $idResponse->assertStatus(200);
        $idResponse->assertSee('Kelas 3');
    }

    public function test_kelas_slug_is_unique_across_tahun_ajaran_and_updates_safely_on_rename(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas3 = Kelas::where('nama', 'Kelas 3')->firstOrFail();

        $taGenap = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'genap',
            'aktif' => false,
        ]);

        $kelas3Genap = Kelas::create([
            'nama' => 'Kelas 3',
            'fase' => 'Fase B',
            'sekolah_id' => $kelas3->sekolah_id,
            'tahun_ajaran_id' => $taGenap->id,
            'wali_nama' => 'Wali Kelas 3 Genap',
        ]);

        $this->assertSame('kelas-3-2026-2027-genap', $kelas3Genap->slug);

        // Rename Kelas 3 dari halaman detail kelas harus memperbarui slug dan redirect ke slug baru
        $oldUrl = route('kelas.show', $kelas3);
        $response = $this->actingAs($admin)
            ->from($oldUrl)
            ->put(route('kelas.update', $kelas3), [
                'nama' => 'Kelas 3A',
                'fase' => 'Fase B',
                'tahun_ajaran_id' => $kelas3->tahun_ajaran_id,
                'wali_nama' => $kelas3->wali_nama,
                'wali_nip' => $kelas3->wali_nip,
            ]);

        $kelas3->refresh();
        $this->assertSame('kelas-3a', $kelas3->slug);
        $response->assertRedirect(route('kelas.show', $kelas3));
    }
}
