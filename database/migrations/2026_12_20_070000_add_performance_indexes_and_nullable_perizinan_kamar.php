<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) {
                return;
            }
        }

        try {
            $existing = collect(Schema::getIndexes($table))
                ->pluck('name')
                ->map(fn ($n) => strtolower((string) $n))
                ->all();
            if (in_array(strtolower($indexName), $existing, true)) {
                return;
            }
        } catch (\Throwable $e) {
            // Fallback lanjut coba tambah index dengan try/catch di bawah
        }

        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            // Abaikan bila indeks sudah ada pada server MySQL
        }
    }

    public function up(): void
    {
        // 1. Izinkan kolom kamar bernilai NULL pada perizinan_sambangs & perizinan_sakits
        //    agar santri yang belum diplot kamar / siswa formal tidak error 1048 di MySQL strict mode
        if (Schema::hasTable('perizinan_sambangs') && Schema::hasColumn('perizinan_sambangs', 'kamar')) {
            Schema::table('perizinan_sambangs', function (Blueprint $table) {
                $table->string('kamar')->nullable()->change();
            });
        }

        if (Schema::hasTable('perizinan_sakits') && Schema::hasColumn('perizinan_sakits', 'kamar')) {
            Schema::table('perizinan_sakits', function (Blueprint $table) {
                $table->string('kamar')->nullable()->change();
            });
        }

        // 2. Indeks komposit performa tinggi untuk query rekap, dashboard live, & filter
        $this->addIndexIfMissing('presensis', ['tipe_entitas', 'waktu_tap'], 'idx_presensis_tipe_waktu');
        $this->addIndexIfMissing('presensis', ['tipe_entitas', 'entitas_id', 'waktu_tap'], 'idx_presensis_tipe_ent_waktu');
        $this->addIndexIfMissing('presensis', ['waktu_tap'], 'idx_presensis_waktu');
        $this->addIndexIfMissing('presensis', ['device_id'], 'idx_presensis_device');

        $this->addIndexIfMissing('siswas', ['status', 'jenjang'], 'idx_siswas_status_jenjang');
        $this->addIndexIfMissing('siswas', ['kelas'], 'idx_siswas_kelas');
        $this->addIndexIfMissing('siswas', ['kamar'], 'idx_siswas_kamar');
        $this->addIndexIfMissing('siswas', ['nama_lengkap'], 'idx_siswas_nama');

        $this->addIndexIfMissing('perizinan_sambangs', ['status', 'tanggal_kembali'], 'idx_sambang_status_kembali');
        $this->addIndexIfMissing('perizinan_sambangs', ['tanggal_mulai', 'tanggal_kembali'], 'idx_sambang_rentang');
        $this->addIndexIfMissing('perizinan_sambangs', ['siswa_id', 'status'], 'idx_sambang_siswa_status');

        $this->addIndexIfMissing('perizinan_sakits', ['status', 'tanggal_sakit'], 'idx_sakit_status_tgl');
        $this->addIndexIfMissing('perizinan_sakits', ['siswa_id', 'status'], 'idx_sakit_siswa_status');

        $this->addIndexIfMissing('jurnals', ['lembaga_id', 'tanggal'], 'idx_jurnals_lemb_tgl');
        $this->addIndexIfMissing('jurnals', ['tanggal'], 'idx_jurnals_tgl');
        $this->addIndexIfMissing('jurnals', ['kelas', 'tanggal'], 'idx_jurnals_kelas_tgl');

        $this->addIndexIfMissing('jurnal_absensis', ['siswa_id', 'status'], 'idx_jabs_siswa_status');
        $this->addIndexIfMissing('jurnal_absensis', ['jurnal_id', 'siswa_id'], 'idx_jabs_jurnal_siswa');

        $this->addIndexIfMissing('pendaftarans', ['status_pendaftaran'], 'idx_pend_status');
        $this->addIndexIfMissing('pendaftarans', ['jenjang'], 'idx_pend_jenjang');
        $this->addIndexIfMissing('pendaftarans', ['penerimaan_santri_id', 'status_pendaftaran'], 'idx_pend_event_status');
        $this->addIndexIfMissing('pendaftarans', ['no_induk'], 'idx_pend_no_induk');

        $this->addIndexIfMissing('pondok_jurnal_mengajis', ['kelas_pengajian_id', 'tanggal'], 'idx_pjm_kelas_tgl');
        $this->addIndexIfMissing('pondok_jurnal_mengajis', ['kelas_pengajian_id', 'pondok_materi_id', 'tanggal'], 'idx_pjm_kelas_materi_tgl');

        $this->addIndexIfMissing('jurnal_ekskuls', ['lembaga_id', 'tanggal'], 'idx_jekskul_lemb_tgl');
        $this->addIndexIfMissing('jurnal_ekskuls', ['ekstrakurikuler_id', 'tanggal'], 'idx_jekskul_ekskul_tgl');
    }

    public function down(): void
    {
        // Indeks performa dan nullable kamar aman dipertahankan saat rollback parsial
    }
};
