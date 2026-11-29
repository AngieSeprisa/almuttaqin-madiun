<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah dukungan gambar tambahan pada pertanyaan serta gambar pada masing-masing opsi A-E.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ujian_soal')) {
            return;
        }

        Schema::table('ujian_soal', function (Blueprint $table) {
            if (!Schema::hasColumn('ujian_soal', 'gambar_tambahan')) {
                $table->json('gambar_tambahan')->nullable()->after('gambar');
            }
            if (!Schema::hasColumn('ujian_soal', 'gambar_opsi_a')) {
                $table->string('gambar_opsi_a', 255)->nullable()->after('opsi_a');
            }
            if (!Schema::hasColumn('ujian_soal', 'gambar_opsi_b')) {
                $table->string('gambar_opsi_b', 255)->nullable()->after('opsi_b');
            }
            if (!Schema::hasColumn('ujian_soal', 'gambar_opsi_c')) {
                $table->string('gambar_opsi_c', 255)->nullable()->after('opsi_c');
            }
            if (!Schema::hasColumn('ujian_soal', 'gambar_opsi_d')) {
                $table->string('gambar_opsi_d', 255)->nullable()->after('opsi_d');
            }
            if (!Schema::hasColumn('ujian_soal', 'gambar_opsi_e')) {
                $table->string('gambar_opsi_e', 255)->nullable()->after('opsi_e');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ujian_soal')) {
            return;
        }

        Schema::table('ujian_soal', function (Blueprint $table) {
            $cols = array_filter([
                'gambar_tambahan',
                'gambar_opsi_a',
                'gambar_opsi_b',
                'gambar_opsi_c',
                'gambar_opsi_d',
                'gambar_opsi_e',
            ], fn ($c) => Schema::hasColumn('ujian_soal', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
