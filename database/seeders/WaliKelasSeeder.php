<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class WaliKelasSeeder extends Seeder
{
    use SeedsDefaultUsers;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultWali = [
            1 => [
                'nama' => 'Dinda Asni F, S.Pd.',
                'nip' => '-',
                'fase' => 'Fase A',
            ],
            2 => [
                'nama' => 'Umi Faiqotur Rizkiyani, S.Pd',
                'nip' => '-',
                'fase' => 'Fase A',
            ],
            3 => [
                'nama' => 'Erna Sugiartiningsih, S.Pd',
                'nip' => '19671213 200801 2 013',
                'fase' => 'Fase B',
            ],
            4 => [
                'nama' => 'Wahyu Siska Novita, S.Pd.',
                'nip' => '-',
                'fase' => 'Fase B',
            ],
            5 => [
                'nama' => 'Kiki Susanto, S.Pd',
                'nip' => '-',
                'fase' => 'Fase C',
            ],
            6 => [
                'nama' => 'Diah Puji Lestari, S.Pd',
                'nip' => '19920723 202221 2 004',
                'fase' => 'Fase C',
            ],
        ];

        $tahunAktif = TahunAjaran::aktif()->first() ?? TahunAjaran::first();
        $sekolah = Sekolah::first();

        for ($i = 1; $i <= 6; $i++) {
            $kelas = Kelas::where('nama', 'like', "%Kelas {$i}%")->first();

            $namaWali = $kelas?->wali_nama ?: $defaultWali[$i]['nama'];
            $nipWali = ($kelas?->wali_nip !== null && $kelas?->wali_nip !== '') ? $kelas->wali_nip : $defaultWali[$i]['nip'];

            $user = $this->firstOrCreateSeededUser("wali{$i}@sdn2karangsari.sch.id", $namaWali, 'wali');

            if ($kelas) {
                $kelas->update([
                    'wali_id' => $user->id,
                    'wali_nama' => $namaWali,
                    'wali_nip' => $nipWali,
                ]);
            } elseif ($tahunAktif && $sekolah) {
                Kelas::create([
                    'nama' => "Kelas {$i}",
                    'fase' => $defaultWali[$i]['fase'],
                    'sekolah_id' => $sekolah->id,
                    'tahun_ajaran_id' => $tahunAktif->id,
                    'wali_id' => $user->id,
                    'wali_nama' => $namaWali,
                    'wali_nip' => $nipWali,
                ]);
            }
        }
    }
}
