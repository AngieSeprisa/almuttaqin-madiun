<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Identitas lengkap sekolah, kepala sekolah & gambar rapor pada tabel lembagas
        if (Schema::hasTable('lembagas')) {
            Schema::table('lembagas', function (Blueprint $table) {
                if (!Schema::hasColumn('lembagas', 'npsn')) {
                    $table->string('npsn', 30)->nullable()->after('email');
                }
                if (!Schema::hasColumn('lembagas', 'nss')) {
                    $table->string('nss', 30)->nullable()->after('npsn');
                }
                if (!Schema::hasColumn('lembagas', 'kelurahan')) {
                    $table->string('kelurahan', 100)->nullable()->after('nss');
                }
                if (!Schema::hasColumn('lembagas', 'kecamatan')) {
                    $table->string('kecamatan', 100)->nullable()->after('kelurahan');
                }
                if (!Schema::hasColumn('lembagas', 'kab_kota')) {
                    $table->string('kab_kota', 100)->nullable()->after('kecamatan');
                }
                if (!Schema::hasColumn('lembagas', 'provinsi')) {
                    $table->string('provinsi', 100)->nullable()->after('kab_kota');
                }
                if (!Schema::hasColumn('lembagas', 'kode_pos')) {
                    $table->string('kode_pos', 15)->nullable()->after('provinsi');
                }
                if (!Schema::hasColumn('lembagas', 'website')) {
                    $table->string('website', 150)->nullable()->after('kode_pos');
                }
                if (!Schema::hasColumn('lembagas', 'kepala_sekolah_nama')) {
                    $table->string('kepala_sekolah_nama', 150)->nullable()->after('website');
                }
                if (!Schema::hasColumn('lembagas', 'kepala_sekolah_nip')) {
                    $table->string('kepala_sekolah_nip', 60)->nullable()->after('kepala_sekolah_nama');
                }
                if (!Schema::hasColumn('lembagas', 'kepala_sekolah_status')) {
                    $table->string('kepala_sekolah_status', 60)->nullable()->default('Kepala Sekolah')->after('kepala_sekolah_nip');
                }
                if (!Schema::hasColumn('lembagas', 'label_nip')) {
                    $table->string('label_nip', 20)->nullable()->default('NIP')->after('kepala_sekolah_status');
                }
                if (!Schema::hasColumn('lembagas', 'logo_pemda')) {
                    $table->string('logo_pemda', 255)->nullable()->after('label_nip');
                }
                if (!Schema::hasColumn('lembagas', 'ttd_kepala_sekolah')) {
                    $table->string('ttd_kepala_sekolah', 255)->nullable()->after('logo_pemda');
                }
                if (!Schema::hasColumn('lembagas', 'gambar_kop')) {
                    $table->string('gambar_kop', 255)->nullable()->after('ttd_kepala_sekolah');
                }
            });
        }

        // 2. Gelar & gambar TTD guru / wali kelas pada tabel users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'gelar_depan')) {
                    $table->string('gelar_depan', 40)->nullable()->after('name');
                }
                if (!Schema::hasColumn('users', 'gelar_belakang')) {
                    $table->string('gelar_belakang', 60)->nullable()->after('gelar_depan');
                }
                if (!Schema::hasColumn('users', 'ttd_path')) {
                    $table->string('ttd_path', 255)->nullable()->after('foto');
                }
            });
        }

        // 3. Wali kelas, fase & kurikulum pada tabel classrooms
        if (Schema::hasTable('classrooms')) {
            Schema::table('classrooms', function (Blueprint $table) {
                if (!Schema::hasColumn('classrooms', 'wali_kelas_id')) {
                    $table->foreignId('wali_kelas_id')->nullable()->after('tingkat')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('classrooms', 'fase')) {
                    $table->string('fase', 10)->nullable()->after('wali_kelas_id');
                }
                if (!Schema::hasColumn('classrooms', 'kurikulum')) {
                    $table->string('kurikulum', 40)->default('Kurikulum Merdeka')->after('fase');
                }
                if (!Schema::hasColumn('classrooms', 'jenis_rombel')) {
                    $table->string('jenis_rombel', 30)->default('Reguler')->after('kurikulum');
                }
            });
        }

        // 4. Nama singkat & flag transkrip / mulok pada tabel mata_pelajarans
        if (Schema::hasTable('mata_pelajarans')) {
            Schema::table('mata_pelajarans', function (Blueprint $table) {
                if (!Schema::hasColumn('mata_pelajarans', 'nama_singkat')) {
                    $table->string('nama_singkat', 25)->nullable()->after('mata_pelajaran');
                }
                if (!Schema::hasColumn('mata_pelajarans', 'is_mapel_lokal')) {
                    $table->boolean('is_mapel_lokal')->default(false)->after('nama_singkat');
                }
                if (!Schema::hasColumn('mata_pelajarans', 'is_transkrip')) {
                    $table->boolean('is_transkrip')->default(true)->after('is_mapel_lokal');
                }
            });
        }

        // 5. Biodata pelengkap rapor, pas foto, wali & nomor ijazah/transkrip pada tabel siswas
        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                if (!Schema::hasColumn('siswas', 'foto_siswa')) {
                    $table->string('foto_siswa', 255)->nullable()->after('jenis_kelamin');
                }
                if (!Schema::hasColumn('siswas', 'agama')) {
                    $table->string('agama', 30)->nullable()->default('Islam')->after('foto_siswa');
                }
                if (!Schema::hasColumn('siswas', 'status_dalam_keluarga')) {
                    $table->string('status_dalam_keluarga', 50)->nullable()->default('Anak Kandung')->after('agama');
                }
                if (!Schema::hasColumn('siswas', 'telepon_siswa')) {
                    $table->string('telepon_siswa', 30)->nullable()->after('status_dalam_keluarga');
                }
                if (!Schema::hasColumn('siswas', 'diterima_di_kelas')) {
                    $table->string('diterima_di_kelas', 30)->nullable()->after('telepon_siswa');
                }
                if (!Schema::hasColumn('siswas', 'tanggal_diterima')) {
                    $table->date('tanggal_diterima')->nullable()->after('diterima_di_kelas');
                }
                if (!Schema::hasColumn('siswas', 'wali_nama')) {
                    $table->string('wali_nama', 150)->nullable()->after('tanggal_diterima');
                }
                if (!Schema::hasColumn('siswas', 'wali_pekerjaan')) {
                    $table->string('wali_pekerjaan', 100)->nullable()->after('wali_nama');
                }
                if (!Schema::hasColumn('siswas', 'wali_alamat')) {
                    $table->text('wali_alamat')->nullable()->after('wali_pekerjaan');
                }
                if (!Schema::hasColumn('siswas', 'wali_hp')) {
                    $table->string('wali_hp', 30)->nullable()->after('wali_alamat');
                }
                if (!Schema::hasColumn('siswas', 'nomor_ijazah_nasional')) {
                    $table->string('nomor_ijazah_nasional', 60)->nullable()->after('wali_hp');
                }
                if (!Schema::hasColumn('siswas', 'nomor_transkrip')) {
                    $table->string('nomor_transkrip', 60)->nullable()->after('nomor_ijazah_nasional');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('siswas')) {
            Schema::table('siswas', function (Blueprint $table) {
                $cols = array_filter([
                    'foto_siswa', 'agama', 'status_dalam_keluarga', 'telepon_siswa',
                    'diterima_di_kelas', 'tanggal_diterima', 'wali_nama', 'wali_pekerjaan',
                    'wali_alamat', 'wali_hp', 'nomor_ijazah_nasional', 'nomor_transkrip',
                ], fn ($c) => Schema::hasColumn('siswas', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('mata_pelajarans')) {
            Schema::table('mata_pelajarans', function (Blueprint $table) {
                $cols = array_filter(['nama_singkat', 'is_mapel_lokal', 'is_transkrip'], fn ($c) => Schema::hasColumn('mata_pelajarans', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('classrooms')) {
            Schema::table('classrooms', function (Blueprint $table) {
                if (Schema::hasColumn('classrooms', 'wali_kelas_id')) {
                    try {
                        $table->dropConstrainedForeignId('wali_kelas_id');
                    } catch (\Throwable $e) {
                        $table->dropColumn('wali_kelas_id');
                    }
                }
                $cols = array_filter(['fase', 'kurikulum', 'jenis_rombel'], fn ($c) => Schema::hasColumn('classrooms', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(['gelar_depan', 'gelar_belakang', 'ttd_path'], fn ($c) => Schema::hasColumn('users', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('lembagas')) {
            Schema::table('lembagas', function (Blueprint $table) {
                $cols = array_filter([
                    'npsn', 'nss', 'kelurahan', 'kecamatan', 'kab_kota', 'provinsi', 'kode_pos',
                    'website', 'kepala_sekolah_nama', 'kepala_sekolah_nip', 'kepala_sekolah_status',
                    'label_nip', 'logo_pemda', 'ttd_kepala_sekolah', 'gambar_kop',
                ], fn ($c) => Schema::hasColumn('lembagas', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
