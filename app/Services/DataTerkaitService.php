<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\Ekstrakurikuler;
use App\Models\Kehadiran;
use App\Models\KehadiranBulanan;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiEkstrakurikuler;
use App\Models\NilaiFormatifBulanan;
use App\Models\NilaiFormatifHarian;
use App\Models\NilaiPembiasaan;
use App\Models\NilaiRaporMapel;
use App\Models\Pembiasaan;
use App\Models\Raport;
use Illuminate\Database\Eloquent\Builder;

class DataTerkaitService
{
    /**
     * Cek apakah satu atau sekumpulan ID kelas_siswa memiliki data akademik nyata
     * (mengabaikan baris kosong yang seluruh kolom nilainya null, 0, atau string kosong).
     *
     * @param  iterable<int, int|string>  $kelasSiswaIds
     */
    public function hasDataForKelasSiswa(iterable $kelasSiswaIds): bool
    {
        return $this->getBlockingLabelsForKelasSiswa($kelasSiswaIds, true) !== [];
    }

    /**
     * Dapatkan daftar label data akademik yang menghalangi penghapusan untuk sekumpulan ID kelas_siswa.
     *
     * @param  iterable<int, int|string>  $kelasSiswaIds
     * @return array<int, string>
     */
    public function getBlockingLabelsForKelasSiswa(iterable $kelasSiswaIds, bool $stopAtFirst = false): array
    {
        $ids = $this->normalizeIds($kelasSiswaIds);
        if ($ids === []) {
            return [];
        }

        $checks = [
            'nilai' => fn (): bool => $this->applyNilaiHasValue(
                Nilai::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'nilai formatif bulanan' => fn (): bool => $this->applyNilaiFormatifBulananHasValue(
                NilaiFormatifBulanan::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'nilai formatif harian' => fn (): bool => $this->applyNilaiFormatifHarianHasValue(
                NilaiFormatifHarian::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'nilai rapor' => fn (): bool => $this->applyNilaiRaporMapelHasValue(
                NilaiRaporMapel::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'nilai pembiasaan' => fn (): bool => $this->applyNonEmptyText(
                NilaiPembiasaan::query()->whereIn('kelas_siswa_id', $ids),
                ['predikat']
            )->exists(),
            'nilai ekstrakurikuler' => fn (): bool => $this->applyNonEmptyText(
                NilaiEkstrakurikuler::query()->whereIn('kelas_siswa_id', $ids),
                ['predikat', 'keterangan']
            )->exists(),
            'kehadiran' => fn (): bool => $this->applyPositiveAttendance(
                Kehadiran::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'kehadiran bulanan' => fn (): bool => $this->applyPositiveAttendance(
                KehadiranBulanan::query()->whereIn('kelas_siswa_id', $ids)
            )->exists(),
            'absensi harian' => fn (): bool => $this->applyNonEmptyText(
                AbsensiHarian::query()->whereIn('kelas_siswa_id', $ids),
                ['status', 'keterangan']
            )->exists(),
            'riwayat raport' => fn (): bool => Raport::query()
                ->whereIn('kelas_siswa_id', $ids)
                ->where(function (Builder $query): void {
                    $query->whereNotNull('tanggal_cetak')
                        ->orWhereRaw("TRIM(COALESCE(file_path, '')) != ''");
                })
                ->exists(),
        ];

        $labels = [];
        foreach ($checks as $label => $exists) {
            if ($exists()) {
                $labels[] = $label;
                if ($stopAtFirst) {
                    return $labels;
                }
            }
        }

        return $labels;
    }

    /**
     * Cek apakah mata pelajaran memiliki data nilai atau absensi non-kosong.
     */
    public function hasDataForMapel(MataPelajaran|int $mapel): bool
    {
        return $this->getBlockingLabelsForMapel($mapel, true) !== [];
    }

    /**
     * Dapatkan daftar label data akademik yang menghalangi penghapusan mata pelajaran.
     *
     * @return array<int, string>
     */
    public function getBlockingLabelsForMapel(MataPelajaran|int $mapel, bool $stopAtFirst = false): array
    {
        $mapelId = $mapel instanceof MataPelajaran ? $mapel->id : $mapel;

        $checks = [
            'nilai' => fn (): bool => $this->applyNilaiHasValue(
                Nilai::query()->where('mapel_id', $mapelId)
            )->exists(),
            'nilai formatif bulanan' => fn (): bool => $this->applyNilaiFormatifBulananHasValue(
                NilaiFormatifBulanan::query()->where('mapel_id', $mapelId)
            )->exists(),
            'nilai formatif harian' => fn (): bool => $this->applyNilaiFormatifHarianHasValue(
                NilaiFormatifHarian::query()->whereHas(
                    'penilaian',
                    fn (Builder $q) => $q->where('mapel_id', $mapelId)
                )
            )->exists(),
            'nilai rapor' => fn (): bool => $this->applyNilaiRaporMapelHasValue(
                NilaiRaporMapel::query()->where('mapel_id', $mapelId)
            )->exists(),
            'absensi harian' => fn (): bool => $this->applyNonEmptyText(
                AbsensiHarian::query()->where('mapel_id', $mapelId),
                ['status', 'keterangan']
            )->exists(),
        ];

        $labels = [];
        foreach ($checks as $label => $exists) {
            if ($exists()) {
                $labels[] = $label;
                if ($stopAtFirst) {
                    return $labels;
                }
            }
        }

        return $labels;
    }

    /**
     * Cek apakah aspek pembiasaan memiliki data nilai non-kosong.
     */
    public function hasDataForPembiasaan(Pembiasaan|int $pembiasaan): bool
    {
        $pembiasaanId = $pembiasaan instanceof Pembiasaan ? $pembiasaan->id : $pembiasaan;

        return $this->applyNonEmptyText(
            NilaiPembiasaan::query()->where('pembiasaan_id', $pembiasaanId),
            ['predikat']
        )->exists();
    }

    /**
     * Cek apakah kegiatan ekstrakurikuler memiliki data nilai non-kosong.
     */
    public function hasDataForEkstrakurikuler(Ekstrakurikuler|int $ekstrakurikuler): bool
    {
        $ekstrakurikulerId = $ekstrakurikuler instanceof Ekstrakurikuler ? $ekstrakurikuler->id : $ekstrakurikuler;

        return $this->applyNonEmptyText(
            NilaiEkstrakurikuler::query()->where('ekstrakurikuler_id', $ekstrakurikulerId),
            ['predikat', 'keterangan']
        )->exists();
    }

    private function applyNilaiHasValue(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where(fn (Builder $sub) => $sub->whereNotNull('formatif')->where('formatif', '!=', 0))
                ->orWhere(fn (Builder $sub) => $sub->whereNotNull('sumatif')->where('sumatif', '!=', 0));
        });
    }

    private function applyNilaiFormatifBulananHasValue(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where(fn (Builder $sub) => $sub->whereNotNull('nilai')->where('nilai', '!=', 0))
                ->orWhere(fn (Builder $sub) => $sub->whereNotNull('nilai_praktik')->where('nilai_praktik', '!=', 0))
                ->orWhereRaw("TRIM(COALESCE(lingkup_materi, '')) != ''")
                ->orWhereRaw("TRIM(COALESCE(catatan, '')) != ''");
        });
    }

    private function applyNilaiFormatifHarianHasValue(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where(fn (Builder $sub) => $sub->whereNotNull('nilai')->where('nilai', '!=', 0))
                ->orWhereRaw("TRIM(COALESCE(catatan, '')) != ''");
        });
    }

    private function applyNilaiRaporMapelHasValue(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            foreach (['rata_formatif', 'praktik_1', 'praktik_2', 'rata_praktik', 'nilai_uts', 'nilai_uas', 'nilai_rapor'] as $idx => $col) {
                $method = $idx === 0 ? 'where' : 'orWhere';
                $q->{$method}(fn (Builder $sub) => $sub->whereNotNull($col)->where($col, '!=', 0));
            }

            $q->orWhereRaw("TRIM(COALESCE(predikat, '')) != ''")
                ->orWhereRaw("TRIM(COALESCE(catatan, '')) != ''");
        });
    }

    private function applyPositiveAttendance(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('sakit', '>', 0)
                ->orWhere('izin', '>', 0)
                ->orWhere('alpa', '>', 0);
        });
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function applyNonEmptyText(Builder $query, array $columns): Builder
    {
        return $query->where(function (Builder $q) use ($columns): void {
            foreach ($columns as $idx => $col) {
                $method = $idx === 0 ? 'whereRaw' : 'orWhereRaw';
                $q->{$method}("TRIM(COALESCE({$col}, '')) != ''");
            }
        });
    }

    /**
     * @param  iterable<int, int|string>  $kelasSiswaIds
     * @return array<int, int>
     */
    private function normalizeIds(iterable $kelasSiswaIds): array
    {
        $result = [];
        foreach ($kelasSiswaIds as $id) {
            $result[] = (int) $id;
        }

        return array_values(array_unique(array_filter($result, fn (int $id): bool => $id > 0)));
    }
}
