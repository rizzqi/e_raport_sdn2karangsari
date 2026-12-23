<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    use HasFactory;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'tahun',
        'semester',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function getNamaLengkapAttribute(): string
    {
        return "{$this->tahun} (".ucfirst($this->semester).')';
    }

    /**
     * Semester default dari tahun ajaran ('ganjil' atau 'genap').
     */
    public function semesterDefault(): string
    {
        $semester = strtolower(trim((string) ($this->semester ?? '')));

        return in_array($semester, ['ganjil', 'genap'], true) ? $semester : 'ganjil';
    }

    /**
     * Tahun kalender default sesuai semester (tahun pertama untuk ganjil, kedua untuk genap).
     */
    public function tahunKalenderDefault(?string $semester = null): int
    {
        $resolvedSemester = $semester !== null && trim($semester) !== ''
            ? strtolower(trim($semester))
            : $this->semesterDefault();

        if (preg_match('/^\s*(\d{4})\s*\/\s*(\d{4})\s*$/', (string) $this->tahun, $matches)) {
            return $resolvedSemester === 'genap' ? (int) $matches[2] : (int) $matches[1];
        }

        return now()->year;
    }

    /**
     * Bulan default sesuai semester dan tanggal saat ini.
     */
    public function bulanDefault(?string $semester = null): int
    {
        $resolvedSemester = $semester !== null && trim($semester) !== ''
            ? strtolower(trim($semester))
            : $this->semesterDefault();

        return self::bulanDefaultUntukSemester($resolvedSemester);
    }

    /**
     * Hitung bulan default untuk semester tertentu:
     * gunakan bulan berjalan jika berada dalam rentang semester;
     * selain itu ganjil -> 12, genap -> 1 jika bulan >= 10 atau 6 jika bulan 7-9.
     */
    public static function bulanDefaultUntukSemester(string $semester): int
    {
        $resolvedSemester = strtolower(trim($semester)) === 'genap' ? 'genap' : 'ganjil';
        $currentMonth = now()->month;

        if ($resolvedSemester === 'genap') {
            if ($currentMonth >= 1 && $currentMonth <= 6) {
                return $currentMonth;
            }

            return $currentMonth >= 10 ? 1 : 6;
        }

        if ($currentMonth >= 7 && $currentMonth <= 12) {
            return $currentMonth;
        }

        return 12;
    }
}
