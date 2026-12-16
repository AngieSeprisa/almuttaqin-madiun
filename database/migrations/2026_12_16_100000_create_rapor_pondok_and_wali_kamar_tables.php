<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom wali_kamar_user_id & jabatan_wali_kamar pada tabel kamars
        if (Schema::hasTable('kamars')) {
            Schema::table('kamars', function (Blueprint $table) {
                if (!Schema::hasColumn('kamars', 'wali_kamar_user_id')) {
                    $table->foreignId('wali_kamar_user_id')
                        ->nullable()
                        ->after('wali_kamar')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('kamars', 'jabatan_wali_kamar')) {
                    $table->string('jabatan_wali_kamar', 100)
                        ->nullable()
                        ->after('wali_kamar_user_id');
                }
            });
        }

        // 2. Tambah kolom tanggal_masuk_pengajian pada tabel siswas
        if (Schema::hasTable('siswas') && !Schema::hasColumn('siswas', 'tanggal_masuk_pengajian')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->date('tanggal_masuk_pengajian')
                    ->nullable()
                    ->after('kelas_pengajian_id');
            });
        }

        // 3. Tabel periode Rapor Pondok
        if (!Schema::hasTable('pondok_rapor_periodes')) {
            Schema::create('pondok_rapor_periodes', function (Blueprint $table) {
                $table->id();
                $table->string('lokasi_pondok', 20)->default('semua')->index();
                $table->string('tahun_ajaran', 20);
                $table->string('semester', 20); // Ganjil / Genap
                $table->string('tempat_rapor', 100)->default('Madiun');
                $table->date('tanggal_rapor')->nullable();
                $table->boolean('tampilkan_watermark')->default(true);
                $table->boolean('is_active')->default(false)->index();
                $table->timestamps();
            });
        }

        // 4. Tabel kurikulum materi makna per kelas pengajian
        if (!Schema::hasTable('pondok_rapor_kurikulums')) {
            Schema::create('pondok_rapor_kurikulums', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_pengajian_id')
                    ->constrained('master_kelas_pengajians')
                    ->cascadeOnDelete();
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->foreignId('pondok_materi_id')
                    ->nullable()
                    ->constrained('pondok_materis')
                    ->nullOnDelete();
                $table->string('nama_materi_tampil', 180);
                $table->unsignedSmallInteger('jumlah_halaman')->default(0);
                $table->string('sumber_capaian', 30)->default('manual'); // quran_juz_range | hadist | manual
                $table->unsignedTinyInteger('juz_awal')->nullable();
                $table->unsignedTinyInteger('juz_akhir')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['kelas_pengajian_id', 'urutan'], 'prk_kelas_urutan_idx');
            });
        }

        // 5. Tabel header Rapor Pondok per santri per periode
        if (!Schema::hasTable('pondok_rapors')) {
            Schema::create('pondok_rapors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')
                    ->constrained('pondok_rapor_periodes')
                    ->cascadeOnDelete();
                $table->foreignId('siswa_id')
                    ->constrained('siswas')
                    ->cascadeOnDelete();
                $table->foreignId('kelas_pengajian_id')
                    ->nullable()
                    ->constrained('master_kelas_pengajians')
                    ->nullOnDelete();
                $table->string('nama_kelas_tampil', 100)->nullable();
                $table->date('tanggal_masuk')->nullable();
                $table->unsignedTinyInteger('nilai_bacaan')->nullable();
                $table->unsignedTinyInteger('nilai_hafalan')->nullable();
                $table->unsignedTinyInteger('nilai_makna_keterangan')->nullable();
                $table->text('catatan_pamong')->nullable();
                $table->string('pamong_nama', 150)->nullable();
                $table->string('pamong_jabatan', 100)->nullable();
                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();

                $table->unique(['periode_id', 'siswa_id'], 'pondok_rapors_periode_siswa_unique');
            });
        }

        // 6. Tabel detail baris 1. Materi Makna per rapor santri
        if (!Schema::hasTable('pondok_rapor_materis')) {
            Schema::create('pondok_rapor_materis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pondok_rapor_id')
                    ->constrained('pondok_rapors')
                    ->cascadeOnDelete();
                $table->foreignId('kurikulum_id')
                    ->nullable()
                    ->constrained('pondok_rapor_kurikulums')
                    ->nullOnDelete();
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->string('nama_materi', 180);
                $table->unsignedSmallInteger('jumlah_halaman')->default(0);
                $table->unsignedSmallInteger('halaman_terisi')->default(0);
                $table->string('keterangan_custom', 150)->nullable();
                $table->timestamps();

                $table->index(['pondok_rapor_id', 'urutan'], 'prm_rapor_urutan_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pondok_rapor_materis');
        Schema::dropIfExists('pondok_rapors');
        Schema::dropIfExists('pondok_rapor_kurikulums');
        Schema::dropIfExists('pondok_rapor_periodes');

        if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'tanggal_masuk_pengajian')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->dropColumn('tanggal_masuk_pengajian');
            });
        }

        if (Schema::hasTable('kamars')) {
            Schema::table('kamars', function (Blueprint $table) {
                if (Schema::hasColumn('kamars', 'jabatan_wali_kamar')) {
                    $table->dropColumn('jabatan_wali_kamar');
                }
                if (Schema::hasColumn('kamars', 'wali_kamar_user_id')) {
                    $table->dropConstrainedForeignId('wali_kamar_user_id');
                }
            });
        }
    }
};
