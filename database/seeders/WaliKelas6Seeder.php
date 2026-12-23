<?php

namespace Database\Seeders;

use App\Models\Kelas;
use Illuminate\Database\Seeder;

class WaliKelas6Seeder extends Seeder
{
    use SeedsDefaultUsers;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kelas6 = Kelas::where('nama', 'like', '%Kelas 6%')->first();

        $namaWali = $kelas6?->wali_nama ?: 'Diah Puji Lestari, S.Pd';
        $nipWali = $kelas6?->wali_nip ?: '19920723 202221 2 004';

        $user = $this->firstOrCreateSeededUser('wali6@sdn2karangsari.sch.id', $namaWali, 'wali');

        if ($kelas6) {
            $kelas6->update([
                'wali_id' => $user->id,
                'wali_nama' => $namaWali,
                'wali_nip' => $nipWali,
            ]);
        }
    }
}
