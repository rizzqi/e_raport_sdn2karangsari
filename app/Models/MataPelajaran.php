<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MataPelajaran extends Model
{
    use HasFactory;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'nama',
        'kkm',
        'target_kelas',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'kkm' => 'integer',
            'aktif' => 'boolean',
            'urutan' => 'integer',
            'target_kelas' => 'array',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true)->orderBy('urutan', 'asc');
    }

    /**
     * Periksa apakah mata pelajaran ini berlaku untuk kelas tertentu.
     */
    public function appliesToKelas(int|Kelas $kelas): bool
    {
        if (empty($this->target_kelas)) {
            return true;
        }

        $tingkat = $kelas instanceof Kelas ? $kelas->tingkat : (int) $kelas;
        if (! $tingkat) {
            return true;
        }

        return in_array($tingkat, (array) $this->target_kelas, false);
    }

    /**
     * Dapatkan daftar mata pelajaran aktif yang berlaku untuk kelas tertentu.
     *
     * @return Collection<int, static>
     */
    public static function forKelas(Kelas|int $kelas): Collection
    {
        return static::aktif()->get()->filter(function (self $mapel) use ($kelas) {
            return $mapel->appliesToKelas($kelas);
        })->values();
    }

    /**
     * Label keterbacaan target kelas / fase untuk tampilan antarmuka.
     */
    public function getTargetKelasLabelAttribute(): string
    {
        if (empty($this->target_kelas)) {
            return 'Semua Kelas (1 - 6)';
        }

        $sorted = array_map('intval', (array) $this->target_kelas);
        sort($sorted);

        if ($sorted === [1, 2, 3, 4, 5, 6]) {
            return 'Semua Kelas (1 - 6)';
        }
        if ($sorted === [1, 2]) {
            return 'Fase A (Kelas 1 - 2)';
        }
        if ($sorted === [3, 4]) {
            return 'Fase B (Kelas 3 - 4)';
        }
        if ($sorted === [5, 6]) {
            return 'Fase C (Kelas 5 - 6)';
        }
        if ($sorted === [3, 4, 5, 6]) {
            return 'Fase B & C (Kelas 3 - 6)';
        }

        return 'Kelas '.implode(', ', $sorted);
    }

    /**
     * Nama singkat mata pelajaran untuk header tabel ledger / rekap agar muat dalam 1 layar & 1 lembar.
     */
    public function getNamaSingkatAttribute(): string
    {
        $nama = trim($this->nama);

        if (preg_match('/agama/i', $nama)) {
            return 'PABP / Agama';
        }
        if (preg_match('/pancasila/i', $nama)) {
            return 'P. Pancasila';
        }
        if (preg_match('/bahasa indonesia/i', $nama)) {
            return 'B. Indo';
        }
        if (preg_match('/matematika/i', $nama)) {
            return 'Matematika';
        }
        if (preg_match('/ipas|alam dan sosial/i', $nama)) {
            return 'IPAS';
        }
        if (preg_match('/pjok|jasmani/i', $nama)) {
            return 'PJOK';
        }
        if (preg_match('/seni/i', $nama)) {
            return 'Seni Budaya';
        }
        if (preg_match('/inggris/i', $nama)) {
            return 'B. Inggris';
        }
        if (preg_match('/daerah|jawa/i', $nama)) {
            return 'B. Daerah';
        }

        return strlen($nama) > 14 ? mb_substr($nama, 0, 12).'..' : $nama;
    }

    /**
     * Cek apakah mata pelajaran merupakan Pendidikan Agama (Islam / lainnya).
     */
    public function isAgama(): bool
    {
        return (bool) preg_match('/agama/i', $this->nama);
    }

    /**
     * Cek apakah mata pelajaran merupakan PJOK (Pendidikan Jasmani, Olahraga, dan Kesehatan).
     */
    public function isPjok(): bool
    {
        return (bool) preg_match('/pjok|jasmani|olahraga/i', $this->nama);
    }

    /**
     * Identifikasi jenis format penilaian harian/formatif:
     * - 'agama': formatif harian bulanan + 2 praktikum (pra-UTS & pra-UAS)
     * - 'pjok': formatif harian & praktikum setiap bulan
     * - 'reguler': formatif harian satu nilai per bulan
     */
    public function getJenisFormatif(): string
    {
        if ($this->isAgama()) {
            return 'agama';
        }
        if ($this->isPjok()) {
            return 'pjok';
        }

        return 'reguler';
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'mapel_id');
    }

    /**
     * Cocokkan teks header kolom spreadsheet (Excel/CSV/clipboard) dengan mata pelajaran terdaftar.
     *
     * @param  Collection<int, self>|array<int, self>  $mapels
     */
    public static function resolveIdFromHeader(string $rawHeader, Collection|array $mapels, ?int $targetMapelId = null): ?int
    {
        $val = strtolower(trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $rawHeader)));

        $ignoredHeaders = [
            'no', 'no.', 'nomor', 'no urut', 'no. urut', 'absen', 'no absen', 'nomor absen',
            'nis', 'nisn', 'nipd', 'no induk', 'nomor induk', 'no. induk', 'no_induk', 'nis / nisn', 'nis/nisn',
            'nama', 'nama siswa', 'nama lengkap', 'nama peserta didik', 'nama murid', 'peserta didik', 'siswa', 'pd',
            'l/p', 'lp', 'jk', 'jenis kelamin', 'kelamin', 'kelas', 'rombel', 'fase', 'semester', 'tahun',
            'jumlah', 'jml', 'total', 'rata', 'rata2', 'rata-rata', 'rata²', 'ranking', 'rank', 'peringkat',
            'keterangan', 'ket', 'status', 'kkm', 'predikat', 'catatan', 'deskripsi', 'kehadiran',
            'sakit', 'izin', 'ijin', 'alpa', 'alpha', 's', 'i', 'a', 'p', 'n',
        ];

        if ($val === '' || in_array($val, $ignoredHeaders, true)) {
            return null;
        }

        if ($targetMapelId && in_array($val, ['nilai', 'nilai siswa', 'sumatif', 'nilai akhir', 'angka', 'nilai (0-100)'], true)) {
            return $targetMapelId;
        }

        // Hapus keterangan dalam kurung seperti (0-100), (kkm: 70), (nilai), serta awalan "nilai "
        $cleanVal = trim((string) preg_replace('/\s*\([^)]*\)/', '', $val));
        $cleanVal = trim((string) preg_replace('/^nilai\s+/i', '', $cleanVal));

        if ($targetMapelId && in_array($cleanVal, ['nilai', 'nilai siswa', 'sumatif', 'nilai akhir', 'angka'], true)) {
            return $targetMapelId;
        }

        $flatten = static function (string $text): string {
            $cleaned = strtolower(trim($text));
            $cleaned = (string) preg_replace('/[\/\-\x{2013}\x{2014}\(\)\[\],\.&:]+/u', ' ', $cleaned);
            $cleaned = (string) preg_replace('/[\s\x{00A0}]+/u', ' ', $cleaned);

            return trim($cleaned);
        };

        $stripDan = static function (string $text): string {
            $stripped = (string) preg_replace('/\bdan\b/u', ' ', $text);

            return trim((string) preg_replace('/\s+/', ' ', $stripped));
        };

        $expandBahasa = static function (string $text): string {
            $expanded = (string) preg_replace('/^(bhs|basa|b)[\.\s]+/i', 'bahasa ', trim($text));

            return trim((string) preg_replace('/\s+/', ' ', $expanded));
        };

        $normalizedVal = $expandBahasa($val);
        $normalizedClean = $expandBahasa($cleanVal);
        $flatVal = $flatten($val);
        $flatClean = $flatten($cleanVal);
        $flatExpanded = $flatten($expandBahasa($flatVal));
        $flatNoDan = $stripDan($flatVal);
        $flatCleanNoDan = $stripDan($flatClean);
        $flatExpandedNoDan = $stripDan($flatExpanded);

        // 1. Direct match dengan nama mapel, nama singkat, atau versi normalisasi tanpa tanda baca/"dan"
        foreach ($mapels as $m) {
            $mNama = strtolower(trim((string) $m->nama));
            $mSingkat = strtolower(trim((string) $m->nama_singkat));
            $mFlat = $flatten($mNama);
            $mFlatNoDan = $stripDan($mFlat);

            if (in_array($mNama, [$val, $cleanVal, $normalizedVal, $normalizedClean], true)) {
                return (int) $m->id;
            }
            if ($mSingkat !== '' && in_array($mSingkat, [$val, $cleanVal], true)) {
                return (int) $m->id;
            }
            if ($mFlat !== '' && in_array($mFlat, [$flatVal, $flatClean, $flatExpanded], true)) {
                return (int) $m->id;
            }
            if ($mFlatNoDan !== '' && in_array($mFlatNoDan, [$flatNoDan, $flatCleanNoDan, $flatExpandedNoDan], true)) {
                return (int) $m->id;
            }
        }

        // Helper pencari mapel berdasarkan pola regex pada nama mapel di DB
        $findByPattern = static function (string $pattern) use ($mapels): ?int {
            foreach ($mapels as $m) {
                if (preg_match($pattern, (string) $m->nama)) {
                    return (int) $m->id;
                }
            }

            return null;
        };

        // 2. Pencocokan rumpun mapel SD Kurikulum Merdeka (dua arah: header <-> nama mapel DB)

        // 2a. Pendidikan Agama & Budi Pekerti (PAI / PABP / PAIBP / Agama Islam / Kristen / dll.)
        if (preg_match('/\b(pai|p a i|paibp|pabp|agama|budi pekerti)\b/u', $flatVal)) {
            foreach (['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu'] as $subAgama) {
                if (preg_match('/\b'.$subAgama.'\b/u', $flatVal)) {
                    $subMatch = $findByPattern('/\b'.$subAgama.'\b/i');
                    if ($subMatch !== null) {
                        return $subMatch;
                    }
                }
            }

            $agamaMatch = $findByPattern('/agama|\bpai\b|paibp|pabp|budi pekerti/i');
            if ($agamaMatch !== null) {
                return $agamaMatch;
            }
        }

        // 2b. Pendidikan Pancasila (PP / PPKn / PKn / Kewarganegaraan)
        if (preg_match('/\b(pp|p p|ppkn|pkn|pancasila|kewarganegaraan)\b/u', $flatVal)) {
            $ppMatch = $findByPattern('/pancasila|ppkn|\bpkn\b|kewarganegaraan/i');
            if ($ppMatch !== null) {
                return $ppMatch;
            }
        }

        // 2c. Bahasa Indonesia (B. Indo / Bhs. Indonesia / Bindo / Bind / Bin / Bina / BI)
        if (preg_match('/\b(indonesia|indo|bindonesia|bindo|bind|bin|bina|bi|b i)\b/u', $flatExpanded)) {
            $indoMatch = $findByPattern('/indonesia|\bbindo\b|\bbin\b/i');
            if ($indoMatch !== null) {
                return $indoMatch;
            }
        }

        // 2d. Matematika (MTK / MAT / Math / MM)
        if (preg_match('/\b(matematika|mtk|m t k|math|mat|mm)\b/u', $flatVal)) {
            $mtkMatch = $findByPattern('/matematika|\bmtk\b|\bmat\b|\bmath\b/i');
            if ($mtkMatch !== null) {
                return $mtkMatch;
            }
        }

        // 2e. IPAS / IPA / IPS
        if (preg_match('/\b(ipas|i p a s|ipa|ips)\b/u', $flatVal) || str_contains($flatVal, 'pengetahuan alam') || str_contains($flatVal, 'pengetahuan sosial')) {
            $isIpaOnly = preg_match('/\bipa\b/u', $flatVal) && ! preg_match('/\b(ipas|ips)\b/u', $flatVal) && ! str_contains($flatVal, 'sosial');
            $isIpsOnly = preg_match('/\bips\b/u', $flatVal) && ! preg_match('/\b(ipas|ipa)\b/u', $flatVal) && ! str_contains($flatVal, 'alam');

            if ($isIpaOnly) {
                foreach ($mapels as $m) {
                    $mLow = strtolower((string) $m->nama);
                    if ((preg_match('/\bipa\b/i', $mLow) || str_contains($mLow, 'pengetahuan alam')) && ! str_contains($mLow, 'sosial') && ! str_contains($mLow, 'ipas')) {
                        return (int) $m->id;
                    }
                }
            } elseif ($isIpsOnly) {
                foreach ($mapels as $m) {
                    $mLow = strtolower((string) $m->nama);
                    if ((preg_match('/\bips\b/i', $mLow) || str_contains($mLow, 'pengetahuan sosial')) && ! str_contains($mLow, 'alam') && ! str_contains($mLow, 'ipas')) {
                        return (int) $m->id;
                    }
                }
            }

            $ipasMatch = $findByPattern('/ipas|alam dan sosial|alam sosial|\bipa\b|\bips\b/i');
            if ($ipasMatch !== null) {
                return $ipasMatch;
            }
        }

        // 2f. PJOK (Penjas / Penjaskes / Penjasorkes / Pendidikan Jasmani / Olahraga)
        if (preg_match('/\b(pjok|p j o k|penjas|penjaskes|penjasorkes|jasmani|olahraga)\b/u', $flatVal)) {
            $pjokMatch = $findByPattern('/pjok|jasmani|olahraga|penjas/i');
            if ($pjokMatch !== null) {
                return $pjokMatch;
            }
        }

        // 2g. Seni Budaya / Seni Musik / Seni Rupa / Seni Tari / Seni Teater / SBdP / SBK / Senbud
        if (preg_match('/\b(seni|sbk|s b k|sbdp|s b d p|senbud|prakarya|musik|rupa|tari|teater)\b/u', $flatVal)) {
            foreach (['musik', 'rupa', 'tari', 'teater'] as $cabang) {
                if (preg_match('/\b'.$cabang.'\b/u', $flatVal)) {
                    $cabangMatch = $findByPattern('/'.$cabang.'/i');
                    if ($cabangMatch !== null) {
                        return $cabangMatch;
                    }
                }
            }

            $seniMatch = $findByPattern('/\b(seni|sbdp|sbk|senbud|budaya)\b/i');
            if ($seniMatch !== null) {
                return $seniMatch;
            }
        }

        // 2h. Bahasa Inggris (B. Inggris / B. Ing / Bhs. Inggris / Bing / English / Eng)
        if (preg_match('/\b(inggris|binggris|bing|ing|english|eng)\b/u', $flatExpanded)) {
            $ingMatch = $findByPattern('/inggris|english|\bbing\b/i');
            if ($ingMatch !== null) {
                return $ingMatch;
            }
        }

        // 2i. Bahasa Using / Osing (khusus tidak menimpa Bahasa Jawa bila mapel Using tidak aktif di kelas)
        if (preg_match('/\b(using|osing|busing|bosing|bus|us)\b/u', $flatExpanded)) {
            return $findByPattern('/using|osing/i');
        }

        // 2j. Bahasa Jawa / Bahasa Daerah / Mulok
        if (preg_match('/\b(jawa|bjawa|bjw|jw)\b/u', $flatExpanded)) {
            $jawaMatch = $findByPattern('/jawa/i');
            if ($jawaMatch !== null) {
                return $jawaMatch;
            }
            foreach ($mapels as $m) {
                $mLow = strtolower((string) $m->nama);
                if (str_contains($mLow, 'daerah') && ! preg_match('/using|osing/i', $mLow)) {
                    return (int) $m->id;
                }
            }
        }

        if (preg_match('/\b(daerah|mulok|muatan lokal)\b/u', $flatExpanded)) {
            $daerahMatch = $findByPattern('/daerah|mulok|muatan lokal/i');
            if ($daerahMatch !== null) {
                return $daerahMatch;
            }

            return $findByPattern('/jawa|using|osing/i');
        }

        // 2k. Koding dan Kecerdasan Artifisial (KKA / Koding / Coding / Informatika / TIK)
        if (preg_match('/\b(koding|coding|kka|k k a|kecerdasan|artifisial|informatika|tik)\b/u', $flatVal)) {
            $kodingMatch = $findByPattern('/koding|coding|kecerdasan|artifisial|\bkka\b|informatika|\btik\b/i');
            if ($kodingMatch !== null) {
                return $kodingMatch;
            }
        }

        // 3. Fallback: Substring dan akronim dalam kurung nama mapel (untuk mapel kustom lainnya)
        foreach ($mapels as $m) {
            $mNama = strtolower(trim((string) $m->nama));
            $mFlat = $flatten($mNama);
            $mFlatNoDan = $stripDan($mFlat);

            if (preg_match('/\((.*?)\)/', $mNama, $matches)) {
                $acronym = strtolower(trim($matches[1]));
                if (strlen($acronym) >= 2 && ($val === $acronym || str_contains($val, $acronym) || str_contains($flatVal, $flatten($acronym)))) {
                    return (int) $m->id;
                }
            }

            if (strlen($val) >= 2 && (str_contains($val, $mNama) || str_contains($mNama, $val))) {
                return (int) $m->id;
            }
            if (strlen($normalizedVal) >= 2 && (str_contains($normalizedVal, $mNama) || str_contains($mNama, $normalizedVal))) {
                return (int) $m->id;
            }
            if (strlen($flatExpandedNoDan) >= 3 && strlen($mFlatNoDan) >= 3 && (str_contains($flatExpandedNoDan, $mFlatNoDan) || str_contains($mFlatNoDan, $flatExpandedNoDan))) {
                return (int) $m->id;
            }
        }

        return null;
    }
}
