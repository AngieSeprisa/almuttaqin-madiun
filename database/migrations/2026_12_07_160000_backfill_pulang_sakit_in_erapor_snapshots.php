<?php

use App\Http\Controllers\PlottingKelasController;
use App\Models\Classroom;
use App\Models\EraporPeriode;
use App\Models\EraporRombelAnggota;
use App\Models\Lembaga;
use App\Models\Siswa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erapor_periodes') || !Schema::hasTable('erapor_rombel_anggotas')) {
            return;
        }

        // Jika snapshot rombel pada periode aktif sudah sempat dibuat sebelum perbaikan filter status,
        // lengkapi otomatis siswa berstatus 'pulang' / 'sakit' yang sebelumnya terlewat tanpa menimpa data yang sudah ada.
        $activePeriodes = EraporPeriode::where('is_active', true)->get();

        foreach ($activePeriodes as $periode) {
            if (!EraporRombelAnggota::where('periode_id', $periode->id)->exists()) {
                continue;
            }

            $lembaga = Lembaga::find($periode->lembaga_id);
            if (!$lembaga) {
                continue;
            }

            $classrooms = Classroom::where('lembaga_id', $lembaga->id)
                ->where('is_active', true)
                ->get();

            $allSiswas = Siswa::masihTerdaftar()
                ->forLembaga($lembaga->kode)
                ->get();

            foreach ($classrooms as $classroom) {
                $matched = $allSiswas->filter(fn (Siswa $s) => PlottingKelasController::isSameClass($s->kelas, $classroom->nama_kelas));
                foreach ($matched as $siswa) {
                    EraporRombelAnggota::firstOrCreate(
                        [
                            'periode_id' => $periode->id,
                            'siswa_id'   => $siswa->id,
                        ],
                        [
                            'classroom_id'        => $classroom->id,
                            'wali_kelas_id'       => $classroom->wali_kelas_id,
                            'nama_kelas_snapshot' => $classroom->nama_kelas,
                            'tingkat_snapshot'    => (int) $classroom->tingkat,
                            'fase_snapshot'       => $classroom->resolved_fase,
                        ]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak perlu rollback karena hanya melengkapi siswa aktif/pulang/sakit yang terlewat di snapshot.
    }
};
