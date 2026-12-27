<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Kelas extends Model
{
    use HasFactory;

    protected $table = 'kelas';

    protected $fillable = [
        'nama',
        'slug',
        'fase',
        'sekolah_id',
        'tahun_ajaran_id',
        'wali_id',
        'wali_nama',
        'wali_nip',
        'tanggal_raport_sts',
        'tanggal_raport_sas',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $kelas): void {
            $shouldGenerateSlug = empty($kelas->slug)
                || ($kelas->isDirty(['nama', 'tahun_ajaran_id']) && ! $kelas->isDirty('slug'));

            if ($shouldGenerateSlug) {
                $kelas->slug = self::generateUniqueSlug(
                    (string) $kelas->nama,
                    $kelas->tahun_ajaran_id ? (int) $kelas->tahun_ajaran_id : null,
                    $kelas->exists ? (int) $kelas->id : null
                );
            }
        });
    }

    /**
     * Gunakan slug pada URL rute kelas agar ramah dibaca (misal: /kelas/kelas-3).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Dukung route model binding baik lewat slug (utama) maupun ID numerik lama (kompatibilitas).
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (ctype_digit($raw)) {
            return $this->newQuery()->where('id', (int) $raw)->first()
                ?? $this->newQuery()->where('slug', $raw)->first();
        }

        return $this->newQuery()->where('slug', $raw)->first();
    }

    /**
     * Hasilkan slug unik untuk rombel berdasarkan nama kelas dan periode tahun ajaran.
     */
    public static function generateUniqueSlug(string $nama, ?int $tahunAjaranId = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama);
        if ($base === '' || ctype_digit($base)) {
            $base = 'kelas-'.($base !== '' ? $base : 'rombel');
        }

        $exists = static function (string $slug) use ($ignoreId): bool {
            return self::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();
        };

        if (! $exists($base)) {
            return $base;
        }

        $candidate = $base;
        if ($tahunAjaranId !== null) {
            $ta = TahunAjaran::find($tahunAjaranId);
            if ($ta) {
                $taSuffix = Str::slug(str_replace('/', '-', $ta->tahun.'-'.$ta->semester));
                if ($taSuffix !== '') {
                    $candidate = $base.'-'.$taSuffix;
                    if (! $exists($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        $counter = 2;
        while ($exists($candidate.'-'.$counter)) {
            $counter++;
        }

        return $candidate.'-'.$counter;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_raport_sts' => 'date',
            'tanggal_raport_sas' => 'date',
        ];
    }

    public function getTanggalRaport(string $periode = 'sts'): ?string
    {
        $date = $periode === 'sas' ? $this->tanggal_raport_sas : $this->tanggal_raport_sts;

        return $date ? $date->format('Y-m-d') : null;
    }

    public function getNamaWaliAttribute(): string
    {
        return $this->wali_nama ?: ($this->wali->name ?? '( ................................ )');
    }

    public function getNipWaliAttribute(): string
    {
        return self::formatNip($this->wali_nip);
    }

    /**
     * Seragamkan tampilan NIP: kosong / "-" menjadi "-", dan NIP standar 18 digit
     * diformat menjadi "YYYYMMDD YYYYMM G NNN".
     */
    public static function formatNip(?string $nip): string
    {
        $raw = trim((string) ($nip ?? ''));
        if ($raw === '' || $raw === '-') {
            return '-';
        }

        $cleaned = trim((string) preg_replace('/^NIP\.?\s*:?\s*/i', '', $raw));
        if ($cleaned === '' || $cleaned === '-') {
            return '-';
        }

        $digits = preg_replace('/\D+/', '', $cleaned);
        if (is_string($digits) && strlen($digits) === 18 && preg_match('/^[\d\s.\-]+$/', $cleaned)) {
            return substr($digits, 0, 8).' '.substr($digits, 8, 6).' '.substr($digits, 14, 1).' '.substr($digits, 15, 3);
        }

        return $cleaned;
    }

    public function getTingkatAttribute(): ?int
    {
        if (preg_match('/(\d+)/', (string) $this->nama, $matches)) {
            return (int) $matches[1];
        }

        $cleanFase = strtoupper(trim((string) $this->fase));
        if (str_contains($cleanFase, 'A')) {
            return 1;
        }
        if (str_contains($cleanFase, 'B')) {
            return 3;
        }
        if (str_contains($cleanFase, 'C')) {
            return 5;
        }

        return null;
    }

    /**
     * Dapatkan daftar mata pelajaran aktif yang khusus berlaku untuk rombel kelas ini.
     *
     * @return Collection<int, MataPelajaran>
     */
    public function mataPelajaran(): Collection
    {
        return MataPelajaran::forKelas($this);
    }

    public function getMapelAgama(): ?MataPelajaran
    {
        return $this->mataPelajaran()->first(fn (MataPelajaran $m) => $m->isAgama());
    }

    public function getMapelPjok(): ?MataPelajaran
    {
        return $this->mataPelajaran()->first(fn (MataPelajaran $m) => $m->isPjok());
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /**
     * Semester default berdasarkan tahun ajaran kelas.
     */
    public function semesterDefault(): string
    {
        return $this->tahunAjaran?->semesterDefault() ?? 'ganjil';
    }

    /**
     * Tahun kalender default berdasarkan tahun ajaran kelas dan semester.
     */
    public function tahunKalenderDefault(?string $semester = null): int
    {
        $resolvedSemester = $semester !== null && trim($semester) !== ''
            ? strtolower(trim($semester))
            : $this->semesterDefault();

        return $this->tahunAjaran?->tahunKalenderDefault($resolvedSemester) ?? now()->year;
    }

    /**
     * Bulan default berdasarkan tahun ajaran kelas dan semester.
     */
    public function bulanDefault(?string $semester = null): int
    {
        $resolvedSemester = $semester !== null && trim($semester) !== ''
            ? strtolower(trim($semester))
            : $this->semesterDefault();

        return TahunAjaran::bulanDefaultUntukSemester($resolvedSemester);
    }

    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_id');
    }

    public function kelasSiswa(): HasMany
    {
        return $this->hasMany(KelasSiswa::class);
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'kelas_siswa')
            ->withTimestamps();
    }

    public function guruPengampu(): HasMany
    {
        return $this->hasMany(KelasGuru::class, 'kelas_id')->orderBy('urutan');
    }

    public function mapelKkm(): HasMany
    {
        return $this->hasMany(KelasMapelKkm::class, 'kelas_id');
    }

    /**
     * Dapatkan nilai KKM untuk mata pelajaran tertentu pada kelas ini.
     * Menggunakan KKM khusus rombel jika ada, atau fallback ke KKM master mata pelajaran.
     */
    public function getKkmForMapel(int|MataPelajaran $mapel): int
    {
        $mapelId = $mapel instanceof MataPelajaran ? $mapel->id : $mapel;

        if ($this->relationLoaded('mapelKkm')) {
            $record = $this->mapelKkm->firstWhere('mapel_id', $mapelId);
            if ($record && $record->kkm !== null) {
                return (int) $record->kkm;
            }
        } else {
            $record = $this->mapelKkm()->where('mapel_id', $mapelId)->first();
            if ($record && $record->kkm !== null) {
                return (int) $record->kkm;
            }
        }

        if ($mapel instanceof MataPelajaran) {
            return (int) ($mapel->kkm ?? 70);
        }

        $m = MataPelajaran::find($mapelId);

        return (int) ($m?->kkm ?? 70);
    }

    /**
     * Dapatkan nama & NIP pengawas ujian berdasarkan mata pelajaran (otomatis).
     *
     * @return array{nama: string, nip: string, jabatan: string}
     */
    public function getPengawasOtomatis(?string $namaMapel = null): array
    {
        if ($namaMapel) {
            $cleanMapel = strtolower(trim($namaMapel));
            foreach ($this->guruPengampu as $gp) {
                $mNama = $gp->mapel ? strtolower(trim($gp->mapel->nama)) : '';
                if ($mNama !== '' && (str_contains($cleanMapel, $mNama) || str_contains($mNama, $cleanMapel))) {
                    return [
                        'nama' => $gp->nama,
                        'nip' => $gp->nip ?: '-',
                        'jabatan' => 'Guru Pengampu / Pengawas',
                    ];
                }
            }
        }

        return [
            'nama' => $this->nama_wali,
            'nip' => $this->nip_wali,
            'jabatan' => 'Wali Kelas / Pengawas',
        ];
    }
}
