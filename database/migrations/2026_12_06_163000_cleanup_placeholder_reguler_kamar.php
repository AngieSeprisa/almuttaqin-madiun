<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bersihkan kamar placeholder "Reguler" polos (bukan "Kamar Reguler Putra/Putri")
     * agar santri baru tanpa kamar berstatus Belum diplot (null) dan tidak mengotori dropdown kamar.
     */
    public function up(): void
    {
        if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'kamar')) {
            DB::table('siswas')
                ->whereRaw("LOWER(TRIM(COALESCE(kamar, ''))) IN ('reguler', 'kamar reguler', '-')")
                ->update(['kamar' => null]);
        }

        if (Schema::hasTable('kamars') && Schema::hasColumn('kamars', 'nama_kamar')) {
            DB::table('kamars')
                ->whereRaw("LOWER(TRIM(COALESCE(nama_kamar, ''))) IN ('reguler', 'kamar reguler', '-')")
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pembersihan data placeholder tidak perlu dikembalikan.
    }
};
