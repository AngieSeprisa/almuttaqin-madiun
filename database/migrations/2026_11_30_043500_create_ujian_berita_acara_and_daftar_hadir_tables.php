<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel ujian_berita_acaras dan ujian_daftar_hadirs untuk administrasi pelaksanaan ujian.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ujian_berita_acaras')) {
            Schema::create('ujian_berita_acaras', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
                $table->foreignId('lembaga_id')->nullable()->constrained('lembagas')->nullOnDelete();
                $table->foreignId('ujian_sesi_jam_id')->nullable()->constrained('ujian_sesi_jams')->nullOnDelete();
                $table->date('tanggal_pelaksanaan')->nullable();
                $table->string('jam_mulai', 10)->nullable();
                $table->string('jam_selesai', 10)->nullable();
                $table->string('ruang', 80)->nullable();
                $table->foreignId('pengawas_1_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('pengawas_1_nama', 150)->nullable();
                $table->foreignId('pengawas_2_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('pengawas_2_nama', 150)->nullable();
                $table->unsignedSmallInteger('jumlah_seharusnya')->default(0);
                $table->unsignedSmallInteger('jumlah_hadir')->default(0);
                $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
                $table->unsignedSmallInteger('jumlah_ljk_terkumpul')->default(0);
                $table->text('catatan_kejadian')->nullable();
                $table->string('status', 20)->default('draft');
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique('ujian_id');
            });
        }

        if (!Schema::hasTable('ujian_daftar_hadirs')) {
            Schema::create('ujian_daftar_hadirs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->string('nomor_ujian', 20)->nullable();
                $table->string('status', 20)->default('hadir'); // hadir, sakit, izin, alpa
                $table->string('keterangan', 255)->nullable();
                $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['ujian_id', 'siswa_id']);
                $table->index(['ujian_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ujian_daftar_hadirs');
        Schema::dropIfExists('ujian_berita_acaras');
    }
};
