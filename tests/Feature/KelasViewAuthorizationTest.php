<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasGuru;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class KelasViewAuthorizationTest extends TestCase
{
    use DatabaseMigrations;

    /**
     * @var array<int, string>
     */
    private const PROTECTED_ROUTES = [
        'rekap.kelas',
        'rekap.kelas.cetak',
        'kelas.daftar-hadir',
        'kelas.daftar-hadir.excel',
        'kelas.kartu-peserta',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_access_all_class_view_routes(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $kelas = Kelas::orderBy('id')->firstOrFail();

        $this->assertRoutesStatus($admin, $kelas, 200);
    }

    public function test_kepsek_can_access_all_class_view_routes(): void
    {
        $kepsek = User::where('role', 'kepsek')->firstOrFail();
        $kelas = Kelas::orderBy('id')->firstOrFail();

        $this->assertRoutesStatus($kepsek, $kelas, 200);
    }

    public function test_own_wali_can_access_all_class_view_routes(): void
    {
        $kelas = Kelas::whereHas('wali')->orderBy('id')->firstOrFail();
        $ownWali = $kelas->wali;

        $this->assertRoutesStatus($ownWali, $kelas, 200);
    }

    public function test_assigned_guru_can_access_all_class_view_routes(): void
    {
        $kelas = Kelas::orderBy('id')->firstOrFail();
        $mapel = MataPelajaran::first();
        $assignedGuru = User::factory()->create(['role' => 'guru']);

        KelasGuru::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel?->id,
            'user_id' => $assignedGuru->id,
            'nama' => $assignedGuru->name,
            'urutan' => 4,
        ]);

        $this->assertRoutesStatus($assignedGuru, $kelas, 200);
    }

    public function test_other_wali_is_forbidden_from_all_class_view_routes(): void
    {
        $kelas = Kelas::whereHas('wali')->orderBy('id')->firstOrFail();
        $otherKelas = Kelas::where('id', '!=', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->orderBy('id')
            ->firstOrFail();

        $otherWali = User::factory()->create(['role' => 'wali']);
        $otherKelas->update(['wali_id' => $otherWali->id]);

        $this->assertRoutesStatus($otherWali, $kelas, 403);
    }

    public function test_unassigned_guru_is_forbidden_from_all_class_view_routes(): void
    {
        $kelas = Kelas::orderBy('id')->firstOrFail();
        $unassignedGuru = User::factory()->create(['role' => 'guru']);

        $this->assertRoutesStatus($unassignedGuru, $kelas, 403);
    }

    public function test_rekap_class_switcher_only_lists_viewable_classes(): void
    {
        $kelas = Kelas::whereHas('wali')->orderBy('id')->firstOrFail();
        $otherKelas = Kelas::where('id', '!=', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->orderBy('id')
            ->firstOrFail();

        $admin = User::where('role', 'admin')->firstOrFail();
        $kepsek = User::where('role', 'kepsek')->firstOrFail();
        $ownWali = $kelas->wali;

        $assignedGuru = User::factory()->create(['role' => 'guru']);
        KelasGuru::create([
            'kelas_id' => $kelas->id,
            'mapel_id' => MataPelajaran::first()?->id,
            'user_id' => $assignedGuru->id,
            'nama' => $assignedGuru->name,
            'urutan' => 4,
        ]);

        $adminKelasIds = $this->actingAs($admin)
            ->get(route('rekap.kelas', $kelas->id))
            ->assertOk()
            ->viewData('kelasList')
            ->pluck('id')
            ->all();
        $this->assertContains($kelas->id, $adminKelasIds);
        $this->assertContains($otherKelas->id, $adminKelasIds);

        $kepsekKelasIds = $this->actingAs($kepsek)
            ->get(route('rekap.kelas', $kelas->id))
            ->assertOk()
            ->viewData('kelasList')
            ->pluck('id')
            ->all();
        $this->assertContains($kelas->id, $kepsekKelasIds);
        $this->assertContains($otherKelas->id, $kepsekKelasIds);

        $waliKelasIds = $this->actingAs($ownWali)
            ->get(route('rekap.kelas', $kelas->id))
            ->assertOk()
            ->viewData('kelasList')
            ->pluck('id')
            ->all();
        $this->assertContains($kelas->id, $waliKelasIds);
        $this->assertNotContains($otherKelas->id, $waliKelasIds);

        $guruKelasIds = $this->actingAs($assignedGuru)
            ->get(route('rekap.kelas', $kelas->id))
            ->assertOk()
            ->viewData('kelasList')
            ->pluck('id')
            ->all();
        $this->assertContains($kelas->id, $guruKelasIds);
        $this->assertNotContains($otherKelas->id, $guruKelasIds);
    }

    private function assertRoutesStatus(User $user, Kelas $kelas, int $expectedStatus): void
    {
        foreach (self::PROTECTED_ROUTES as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName, $kelas->id));

            $this->assertSame(
                $expectedStatus,
                $response->status(),
                "Expected status {$expectedStatus} for role {$user->role} on route {$routeName}, got {$response->status()}."
            );
        }
    }
}
