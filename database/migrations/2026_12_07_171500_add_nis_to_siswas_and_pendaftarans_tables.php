<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('siswas') && !Schema::hasColumn('siswas', 'nis')) {
            Schema::table('siswas', function (Blueprint $table) {
                $col = $table->string('nis', 50)->nullable()->index();
                if (Schema::hasColumn('siswas', 'rfid_uid')) {
                    $col->after('rfid_uid');
                }
            });
        }

        if (Schema::hasTable('pendaftarans') && !Schema::hasColumn('pendaftarans', 'nis')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $col = $table->string('nis', 50)->nullable()->index();
                if (Schema::hasColumn('pendaftarans', 'no_induk')) {
                    $col->after('no_induk');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'nis')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->dropIndex(['nis']);
                $table->dropColumn('nis');
            });
        }

        if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'nis')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->dropIndex(['nis']);
                $table->dropColumn('nis');
            });
        }
    }
};
