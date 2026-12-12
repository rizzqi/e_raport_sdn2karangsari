<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('kelas')) {
            DB::table('kelas')
                ->where('wali_nama', 'like', '%SIska%')
                ->get(['id', 'wali_nama'])
                ->each(function (object $row): void {
                    $fixed = str_replace('SIska', 'Siska', (string) $row->wali_nama);
                    if ($fixed !== $row->wali_nama) {
                        DB::table('kelas')->where('id', $row->id)->update(['wali_nama' => $fixed]);
                    }
                });

            DB::table('kelas')
                ->whereNotNull('wali_nip')
                ->get(['id', 'wali_nip'])
                ->each(function (object $row): void {
                    $raw = trim((string) $row->wali_nip);
                    $cleaned = trim((string) preg_replace('/^NIP\.?\s*:?\s*/i', '', $raw));
                    $digits = preg_replace('/\D+/', '', $cleaned);

                    if (is_string($digits) && strlen($digits) === 18 && preg_match('/^[\d\s.\-]+$/', $cleaned)) {
                        $formatted = substr($digits, 0, 8).' '.substr($digits, 8, 6).' '.substr($digits, 14, 1).' '.substr($digits, 15, 3);
                        if ($formatted !== $row->wali_nip) {
                            DB::table('kelas')->where('id', $row->id)->update(['wali_nip' => $formatted]);
                        }
                    }
                });
        }

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('name', 'like', '%SIska%')
                ->get(['id', 'name'])
                ->each(function (object $row): void {
                    $fixed = str_replace('SIska', 'Siska', (string) $row->name);
                    if ($fixed !== $row->name) {
                        DB::table('users')->where('id', $row->id)->update(['name' => $fixed]);
                    }
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak ada rollback untuk perbaikan typo nama dan normalisasi format NIP.
    }
};
