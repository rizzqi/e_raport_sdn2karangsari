<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KelasGuru;
use App\Models\KelasMapelKkm;
use App\Models\KelasSiswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalinRombelSemesterService
{
    /**
     * Salin rombongan belajar (kelas, wali, guru pengampu, KKM, dan siswa aktif)
     * dari satu periode tahun ajaran ke periode tahun ajaran tujuan secara idempoten.
     *
     * @return array{kelas_dibuat: int, kelas_dilewati: int, siswa_disalin: int, guru_disalin: int, kkm_disalin: int}
     */
    public function salinDariPeriode(TahunAjaran $sumber, TahunAjaran $tujuan, bool $salinSiswa = true): array
    {
        if ($sumber->id === $tujuan->id) {
            throw new InvalidArgumentException('Periode sumber dan tujuan tidak boleh sama.');
        }

        $kelasSumberList = Kelas::with(['kelasSiswa.siswa', 'guruPengampu', 'mapelKkm'])
            ->where('tahun_ajaran_id', $sumber->id)
            ->get()
            ->sortBy(fn (Kelas $k): array => [
                $k->tingkat ?? 999,
                mb_strtolower(trim($k->nama)),
                $k->id,
            ])
            ->values();

        $kelasTujuanByNama = Kelas::where('tahun_ajaran_id', $tujuan->id)
            ->get()
            ->keyBy(fn (Kelas $k): string => mb_strtolower(trim($k->nama)));

        $summary = [
            'kelas_dibuat' => 0,
            'kelas_dilewati' => 0,
            'siswa_disalin' => 0,
            'guru_disalin' => 0,
            'kkm_disalin' => 0,
        ];

        DB::transaction(function () use ($kelasSumberList, $kelasTujuanByNama, $tujuan, $salinSiswa, &$summary): void {
            foreach ($kelasSumberList as $kelasSumber) {
                $namaKey = mb_strtolower(trim($kelasSumber->nama));
                $kelasBaru = $kelasTujuanByNama->get($namaKey);

                if ($kelasBaru) {
                    $summary['kelas_dilewati']++;
                } else {
                    $kelasBaru = Kelas::create([
                        'nama' => $kelasSumber->nama,
                        'fase' => $kelasSumber->fase,
                        'sekolah_id' => $kelasSumber->sekolah_id,
                        'tahun_ajaran_id' => $tujuan->id,
                        'wali_id' => $kelasSumber->wali_id,
                        'wali_nama' => $kelasSumber->wali_nama,
                        'wali_nip' => $kelasSumber->wali_nip,
                    ]);
                    $kelasTujuanByNama->put($namaKey, $kelasBaru);
                    $summary['kelas_dibuat']++;
                }

                foreach ($kelasSumber->guruPengampu as $gp) {
                    $createdGp = KelasGuru::firstOrCreate(
                        [
                            'kelas_id' => $kelasBaru->id,
                            'urutan' => $gp->urutan,
                        ],
                        [
                            'mapel_id' => $gp->mapel_id,
                            'user_id' => $gp->user_id,
                            'nama' => $gp->nama,
                            'nip' => $gp->nip,
                        ]
                    );
                    if ($createdGp->wasRecentlyCreated) {
                        $summary['guru_disalin']++;
                    }
                }

                foreach ($kelasSumber->mapelKkm as $kkm) {
                    $createdKkm = KelasMapelKkm::firstOrCreate(
                        [
                            'kelas_id' => $kelasBaru->id,
                            'mapel_id' => $kkm->mapel_id,
                        ],
                        [
                            'kkm' => $kkm->kkm,
                        ]
                    );
                    if ($createdKkm->wasRecentlyCreated) {
                        $summary['kkm_disalin']++;
                    }
                }

                if ($salinSiswa) {
                    foreach ($kelasSumber->kelasSiswa as $ks) {
                        if (! $ks->siswa || $ks->siswa->status !== 'aktif') {
                            continue;
                        }

                        $createdKs = KelasSiswa::firstOrCreate([
                            'kelas_id' => $kelasBaru->id,
                            'siswa_id' => $ks->siswa_id,
                        ]);
                        if ($createdKs->wasRecentlyCreated) {
                            $summary['siswa_disalin']++;
                        }
                    }
                }
            }
        });

        return $summary;
    }

    /**
     * Cari periode sumber terbaik untuk menyalin rombel ke periode tujuan.
     * Memprioritaskan tahun ajaran yang sama (misal Ganjil -> Genap), lalu periode terbaru yang memiliki kelas.
     */
    public function findDefaultSumberUntuk(TahunAjaran $tujuan): ?TahunAjaran
    {
        $sameYear = TahunAjaran::withCount('kelas')
            ->where('id', '!=', $tujuan->id)
            ->where('tahun', $tujuan->tahun)
            ->has('kelas')
            ->orderByDesc('id')
            ->first();

        if ($sameYear) {
            return $sameYear;
        }

        return TahunAjaran::withCount('kelas')
            ->where('id', '!=', $tujuan->id)
            ->has('kelas')
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->first();
    }
}
