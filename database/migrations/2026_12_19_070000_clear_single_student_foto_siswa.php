<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('siswas')
            || !Schema::hasColumn('siswas', 'foto_siswa')
            || !Schema::hasTable('pendaftarans')
        ) {
            return;
        }

        $targets = DB::table('siswas')
            ->join('pendaftarans', 'siswas.pendaftaran_id', '=', 'pendaftarans.id')
            ->whereNotNull('siswas.foto_siswa')
            ->where('siswas.foto_siswa', '!=', '')
            ->whereRaw("LOWER(TRIM(COALESCE(pendaftarans.ayah_nama, ''))) = ?", ['winarno'])
            ->whereRaw("LOWER(TRIM(COALESCE(pendaftarans.ibu_nama, ''))) = ?", ['halimatun'])
            ->where(function ($q) {
                $q->whereRaw("REPLACE(REPLACE(TRIM(COALESCE(pendaftarans.ayah_hp, '')), ' ', ''), '-', '') LIKE ?", ['%85201007324%'])
                  ->orWhereRaw("REPLACE(REPLACE(TRIM(COALESCE(pendaftarans.ibu_hp, '')), ' ', ''), '-', '') LIKE ?", ['%85201007324%'])
                  ->orWhereRaw("REPLACE(REPLACE(TRIM(COALESCE(pendaftarans.pj_biaya_hp, '')), ' ', ''), '-', '') LIKE ?", ['%85201007324%']);
            })
            ->where(function ($q) {
                $q->where('pendaftarans.anak_ke', '2')
                  ->orWhere('pendaftarans.anak_ke', 2)
                  ->orWhereRaw("LOWER(REPLACE(TRIM(COALESCE(siswas.kelas, '')), ' ', '')) IN ('7a', 'viia')")
                  ->orWhereRaw("LOWER(REPLACE(TRIM(COALESCE(siswas.diterima_di_kelas, '')), ' ', '')) IN ('7a', 'viia')");
            })
            ->orderByRaw("CASE WHEN pendaftarans.anak_ke = 2 THEN 0 ELSE 1 END")
            ->select('siswas.id', 'siswas.foto_siswa')
            ->limit(1)
            ->get();

        foreach ($targets as $row) {
            try {
                if (!empty($row->foto_siswa) && Storage::disk('public')->exists($row->foto_siswa)) {
                    Storage::disk('public')->delete($row->foto_siswa);
                }
            } catch (\Throwable $e) {
                // Tetap lanjutkan mengosongkan foto_siswa di database
            }

            DB::table('siswas')
                ->where('id', $row->id)
                ->update([
                    'foto_siswa' => null,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Penghapusan foto bersifat one-time.
    }
};
