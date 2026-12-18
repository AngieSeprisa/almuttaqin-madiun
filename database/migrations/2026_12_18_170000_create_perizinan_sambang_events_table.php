<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('perizinan_sambang_events')) {
            Schema::create('perizinan_sambang_events', function (Blueprint $table) {
                $table->id();
                $table->string('nama_event', 150);
                $table->string('keterangan', 500);
                $table->string('lokasi_pondok', 20)->default('semua')->index(); // pondok | rusun | semua
                $table->date('tanggal_mulai');
                $table->date('tanggal_kembali');
                $table->string('mode_tap', 20)->default('pulang'); // pulang | kembali
                $table->boolean('is_active')->default(true)->index();
                $table->dateTime('waktu_mulai_tap')->nullable();
                $table->dateTime('waktu_selesai_tap')->nullable();
                $table->json('device_ids')->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('perizinan_sambangs')) {
            Schema::table('perizinan_sambangs', function (Blueprint $table) {
                if (!Schema::hasColumn('perizinan_sambangs', 'event_id')) {
                    $table->foreignId('event_id')
                        ->nullable()
                        ->after('siswa_id')
                        ->constrained('perizinan_sambang_events')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('perizinan_sambangs', 'tap_pulang_at')) {
                    $table->dateTime('tap_pulang_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('perizinan_sambangs', 'tap_kembali_at')) {
                    $table->dateTime('tap_kembali_at')->nullable()->after('tap_pulang_at');
                }
                if (!Schema::hasColumn('perizinan_sambangs', 'tap_source')) {
                    $table->string('tap_source', 30)->nullable()->after('tap_kembali_at');
                }
                if (!Schema::hasColumn('perizinan_sambangs', 'tap_device_id')) {
                    $table->string('tap_device_id', 80)->nullable()->after('tap_source');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('perizinan_sambangs')) {
            Schema::table('perizinan_sambangs', function (Blueprint $table) {
                foreach (['tap_device_id', 'tap_source', 'tap_kembali_at', 'tap_pulang_at'] as $col) {
                    if (Schema::hasColumn('perizinan_sambangs', $col)) {
                        $table->dropColumn($col);
                    }
                }
                if (Schema::hasColumn('perizinan_sambangs', 'event_id')) {
                    $table->dropConstrainedForeignId('event_id');
                }
            });
        }

        Schema::dropIfExists('perizinan_sambang_events');
    }
};
