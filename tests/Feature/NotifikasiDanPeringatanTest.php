<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class NotifikasiDanPeringatanTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_displays_session_error_with_auto_dismiss(): void
    {
        $response = $this->withSession(['error' => 'Sesi login Anda tidak valid.'])
            ->get(route('login'));

        $response->assertOk();
        $response->assertSee('Sesi login Anda tidak valid.');
        $response->assertSee('data-auto-dismiss="7500"', false);
    }

    public function test_dashboard_shows_warning_banner_when_no_active_tahun_ajaran(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        TahunAjaran::query()->update(['aktif' => false]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-no-tahun-aktif-alert', false);
        $response->assertSee('Belum ada Tahun Ajaran yang aktif.');
        $response->assertSee(route('tahun-ajaran.index'));
    }

    public function test_absensi_bulanan_does_not_duplicate_success_flash_notification(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::firstOrFail();
        $pesan = 'Absensi bulanan berhasil disinkronkan sekali saja.';

        $response = $this->actingAs($admin)
            ->withSession(['success' => $pesan])
            ->get(route('kelas.absensi.index', $kelas));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), $pesan));
        $response->assertSee('window.showAppToast', false);
    }

    public function test_custom_indonesian_error_pages_render_for_403_and_404(): void
    {
        $wali = User::where('email', 'wali1@sdn2karangsari.sch.id')->firstOrFail();

        $forbidden = $this->actingAs($wali)->get(route('users.index'));
        $forbidden->assertStatus(403);
        $forbidden->assertSee('Akses Ditolak');
        $forbidden->assertSee('Ke Dashboard');

        $notFound = $this->actingAs($wali)->get('/halaman-yang-tidak-ada-sama-sekali');
        $notFound->assertStatus(404);
        $notFound->assertSee('Halaman Tidak Ditemukan');
        $notFound->assertSee('Ke Dashboard');
    }

    public function test_critical_admin_actions_include_confirmation_warnings(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        TahunAjaran::create([
            'tahun' => '2027/2028',
            'semester' => 'ganjil',
            'aktif' => false,
        ]);

        $taResponse = $this->actingAs($admin)->get(route('tahun-ajaran.index'));
        $taResponse->assertOk();
        $taResponse->assertSee('Aktifkan Tahun Ajaran', false);

        $mapelResponse = $this->actingAs($admin)->get(route('mapel.index'));
        $mapelResponse->assertOk();
        $mapelResponse->assertSee('Nonaktifkan mata pelajaran', false);
        $mapelResponse->assertSee('Nonaktifkan aspek pembiasaan', false);
        $mapelResponse->assertSee('Nonaktifkan ekstrakurikuler', false);
    }

    public function test_logout_uses_modern_confirm_modal_and_shows_floating_toast_on_login_page(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $dashboard = $this->actingAs($admin)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('id="appConfirmModal"', false);
        $dashboard->assertSee('window.confirmFormSubmit', false);
        $dashboard->assertSee('Keluar dari Aplikasi?', false);

        $afterLogout = $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('logout'));

        $afterLogout->assertOk();
        $afterLogout->assertSee('id="loginToastContainer"', false);
        $afterLogout->assertSee('Berhasil Keluar');
        $afterLogout->assertSee('Anda telah berhasil keluar dari sistem.');
        $afterLogout->assertSee('data-toast-progress', false);
    }
}
