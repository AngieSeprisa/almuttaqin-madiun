<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('jurnals') && !Schema::hasColumn('jurnals', 'total_terlambat')) {
            Schema::table('jurnals', function (Blueprint $table) {
                $table->integer('total_terlambat')->default(0)->after('total_hadir');
            });
        }

        if (Schema::hasTable('jurnal_absensis') && Schema::hasColumn('jurnal_absensis', 'status')) {
            Schema::table('jurnal_absensis', function (Blueprint $table) {
                $table->string('status', 30)->default('hadir')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('jurnals') && Schema::hasColumn('jurnals', 'total_terlambat')) {
            Schema::table('jurnals', function (Blueprint $table) {
                $table->dropColumn('total_terlambat');
            });
        }
    }
};
