<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('kelas', 'slug')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->string('slug', 160)->nullable()->after('nama');
            });
        }

        $tahunAjaranMap = DB::table('tahun_ajaran')
            ->get(['id', 'tahun', 'semester'])
            ->keyBy('id');

        $usedSlugs = DB::table('kelas')
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->pluck('slug')
            ->map(static fn (string $slug): string => strtolower($slug))
            ->flip()
            ->all();

        $kelasRows = DB::table('kelas')
            ->orderBy('id')
            ->get(['id', 'nama', 'tahun_ajaran_id', 'slug']);

        foreach ($kelasRows as $row) {
            if (! empty($row->slug)) {
                continue;
            }

            $base = Str::slug((string) $row->nama);
            if ($base === '' || ctype_digit($base)) {
                $base = 'kelas-'.($base !== '' ? $base : $row->id);
            }

            $candidate = $base;
            if (isset($usedSlugs[strtolower($candidate)])) {
                $ta = $tahunAjaranMap->get($row->tahun_ajaran_id);
                if ($ta) {
                    $taSuffix = Str::slug(str_replace('/', '-', $ta->tahun.'-'.$ta->semester));
                    if ($taSuffix !== '') {
                        $candidate = $base.'-'.$taSuffix;
                    }
                }
            }

            $finalSlug = $candidate;
            $counter = 2;
            while (isset($usedSlugs[strtolower($finalSlug)])) {
                $finalSlug = $candidate.'-'.$counter;
                $counter++;
            }

            $usedSlugs[strtolower($finalSlug)] = true;

            DB::table('kelas')
                ->where('id', $row->id)
                ->update(['slug' => $finalSlug]);
        }

        Schema::table('kelas', function (Blueprint $table) {
            $table->unique('slug', 'kelas_slug_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('kelas', 'slug')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropUnique('kelas_slug_unique');
                $table->dropColumn('slug');
            });
        }
    }
};
