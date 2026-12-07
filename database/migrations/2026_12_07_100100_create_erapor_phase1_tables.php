<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Periode Semester, Kunci Input & Pengaturan Tanggal/Cetak Rapor
        if (!Schema::hasTable('erapor_periodes')) {
            Schema::create('erapor_periodes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lembaga_id')->constrained('lembagas')->cascadeOnDelete();
                $table->string('tahun_ajaran', 20); // Contoh: 2025/2026
                $table->string('semester', 20)->default('Ganjil'); // Ganjil / Genap
                $table->unsignedTinyInteger('semester_ke')->default(1); // 1 / 2
                $table->date('tanggal_mulai')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->boolean('is_active')->default(false);
                $table->boolean('is_input_open')->default(true);
                $table->string('tempat_rapor', 100)->nullable()->default('Madiun');
                $table->date('tanggal_rapor')->nullable();
                $table->string('label_kepala_sekolah', 60)->default('Kepala Sekolah');
                $table->string('label_nip', 20)->default('NIP');
                $table->boolean('ttd_validasi')->default(false);
                $table->json('setting_cetak')->nullable();
                $table->timestamps();

                $table->unique(['lembaga_id', 'tahun_ajaran', 'semester'], 'erapor_periodes_lembaga_ta_sem_unique');
                $table->index(['lembaga_id', 'is_active']);
            });
        }

        // 2. Snapshot Anggota Rombel per Periode (Menjaga histori kelas saat siswa naik kelas tahun depan)
        if (!Schema::hasTable('erapor_rombel_anggotas')) {
            Schema::create('erapor_rombel_anggotas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')->constrained('erapor_periodes')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('wali_kelas_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('nama_kelas_snapshot', 50);
                $table->integer('tingkat_snapshot')->default(7);
                $table->string('fase_snapshot', 10)->nullable();
                $table->timestamps();

                $table->unique(['periode_id', 'siswa_id'], 'erapor_rombel_periode_siswa_unique');
                $table->index(['periode_id', 'classroom_id']);
            });
        }

        // 3. Mapping Tampilan Mata Pelajaran di Rapor (Nama lokal, Kelompok, Urutan per Kurikulum & Tingkat)
        if (!Schema::hasTable('erapor_mapel_mappings')) {
            Schema::create('erapor_mapel_mappings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lembaga_id')->constrained('lembagas')->cascadeOnDelete();
                $table->string('kurikulum', 40)->default('Kurikulum Merdeka');
                $table->integer('tingkat')->default(7);
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
                $table->string('nama_lokal_rapor', 150)->nullable();
                $table->string('kelompok', 60)->default('Mata Pelajaran Wajib');
                $table->integer('urutan')->default(1);
                $table->timestamps();

                $table->unique(['lembaga_id', 'kurikulum', 'tingkat', 'mata_pelajaran_id'], 'erapor_mapel_mapping_unique');
            });
        }

        // 4. Data Pembelajaran (Pemetaan Kelas + Mapel + Guru Pengampu per Periode)
        if (!Schema::hasTable('erapor_pembelajarans')) {
            Schema::create('erapor_pembelajarans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')->constrained('erapor_periodes')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
                $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('tampil_di_rapor')->default(true);
                $table->integer('urutan')->default(0);
                $table->timestamps();

                $table->unique(['periode_id', 'classroom_id', 'mata_pelajaran_id'], 'erapor_pembelajaran_unique');
                $table->index(['periode_id', 'guru_id']);
            });
        }

        // 5. Tujuan Pembelajaran (TP) per Mapel, Tingkat, Fase & Semester
        if (!Schema::hasTable('erapor_tujuan_pembelajarans')) {
            Schema::create('erapor_tujuan_pembelajarans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lembaga_id')->constrained('lembagas')->cascadeOnDelete();
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
                $table->integer('tingkat')->default(7);
                $table->string('fase', 10)->default('D');
                $table->string('semester', 20)->default('Ganjil');
                $table->text('deskripsi');
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['lembaga_id', 'mata_pelajaran_id', 'tingkat', 'semester'], 'erapor_tp_lookup_idx');
            });
        }

        // 6. Nilai Akhir & Deskripsi Capaian Kompetensi Siswa
        if (!Schema::hasTable('erapor_nilais')) {
            Schema::create('erapor_nilais', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')->constrained('erapor_periodes')->cascadeOnDelete();
                $table->foreignId('pembelajaran_id')->constrained('erapor_pembelajarans')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->unsignedTinyInteger('nilai_akhir')->nullable(); // 0 - 100
                $table->json('tp_optimal_ids')->nullable();
                $table->json('tp_perlu_peningkatan_ids')->nullable();
                $table->text('deskripsi_optimal')->nullable();
                $table->text('deskripsi_perlu_peningkatan')->nullable();
                $table->boolean('is_deskripsi_manual')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['pembelajaran_id', 'siswa_id'], 'erapor_nilai_pembelajaran_siswa_unique');
                $table->index(['periode_id', 'siswa_id']);
            });
        }

        // 7. Penilaian Ekstrakurikuler per Periode
        if (!Schema::hasTable('erapor_nilai_ekskuls')) {
            Schema::create('erapor_nilai_ekskuls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')->constrained('erapor_periodes')->cascadeOnDelete();
                $table->foreignId('ekstrakurikuler_id')->constrained('ekstrakurikulers')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->string('predikat', 40)->nullable(); // Sangat Baik, Baik, Cukup, Kurang
                $table->text('deskripsi')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['periode_id', 'ekstrakurikuler_id', 'siswa_id'], 'erapor_ekskul_nilai_unique');
                $table->index(['periode_id', 'siswa_id']);
            });
        }

        // 8. Kelengkapan Wali Kelas (Ketidakhadiran, Catatan Wali, Kokurikuler ringkas & Kenaikan/Kelulusan)
        if (!Schema::hasTable('erapor_catatan_walis')) {
            Schema::create('erapor_catatan_walis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_id')->constrained('erapor_periodes')->cascadeOnDelete();
                $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->unsignedSmallInteger('sakit')->default(0);
                $table->unsignedSmallInteger('izin')->default(0);
                $table->unsignedSmallInteger('tanpa_keterangan')->default(0);
                $table->text('catatan_wali')->nullable();
                $table->text('kokurikuler_deskripsi')->nullable();
                $table->string('status_kenaikan', 40)->nullable(); // naik, tinggal, lulus, tidak_lulus
                $table->string('tujuan_kelas', 60)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['periode_id', 'siswa_id'], 'erapor_catatan_wali_periode_siswa_unique');
                $table->index(['periode_id', 'classroom_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erapor_catatan_walis');
        Schema::dropIfExists('erapor_nilai_ekskuls');
        Schema::dropIfExists('erapor_nilais');
        Schema::dropIfExists('erapor_tujuan_pembelajarans');
        Schema::dropIfExists('erapor_pembelajarans');
        Schema::dropIfExists('erapor_mapel_mappings');
        Schema::dropIfExists('erapor_rombel_anggotas');
        Schema::dropIfExists('erapor_periodes');
    }
};
