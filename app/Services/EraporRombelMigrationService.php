<?php

namespace App\Services;

use App\Http\Controllers\PlottingKelasController;
use App\Models\Classroom;
use App\Models\EraporCatatanWali;
use App\Models\EraporNilai;
use App\Models\EraporPembelajaran;
use App\Models\EraporPeriode;
use App\Models\EraporRombelAnggota;
use App\Models\Lembaga;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EraporRombelMigrationService
{
    /**
     * Pindahkan nilai mapel, catatan wali kelas, dan snapshot rombel periode aktif
     * bagi sekumpulan siswa yang dipindah ke rombel tujuan ($targetClassroom).
     *
     * Periode lama (is_active = false) TIDAK disentuh agar arsip rapor semester sebelumnya tetap utuh.
     *
     * @param  array<int, int>  $siswaIds
     * @return array{migrated_nilai: int, migrated_catatan: int, created_pembelajaran: int, synced_snapshot: int}
     */
    public function migrateStudentsToClassroom(
        EraporPeriode $periode,
        Classroom $targetClassroom,
        array $siswaIds,
        bool $updateSnapshotIfActive = true
    ): array {
        $siswaIds = array_values(array_unique(array_filter(array_map('intval', $siswaIds), fn ($id) => $id > 0)));
        if (empty($siswaIds)) {
            return [
                'migrated_nilai'       => 0,
                'migrated_catatan'     => 0,
                'created_pembelajaran' => 0,
                'synced_snapshot'      => 0,
            ];
        }

        return DB::transaction(function () use ($periode, $targetClassroom, $siswaIds, $updateSnapshotIfActive) {
            $migratedNilai = 0;
            $createdPembelajaran = 0;

            // 1. Pindahkan seluruh EraporNilai siswa pada periode ini yang masih berada di rombel lain
            $nilais = EraporNilai::with('pembelajaran')
                ->where('periode_id', $periode->id)
                ->whereIn('siswa_id', $siswaIds)
                ->get();

            $targetPbByMapel = EraporPembelajaran::where('periode_id', $periode->id)
                ->where('classroom_id', $targetClassroom->id)
                ->get()
                ->keyBy('mata_pelajaran_id');

            foreach ($nilais as $nilai) {
                $srcPb = $nilai->pembelajaran;
                if (!$srcPb || (int) $srcPb->classroom_id === (int) $targetClassroom->id) {
                    continue;
                }

                $mapelId = (int) $srcPb->mata_pelajaran_id;
                $targetPb = $targetPbByMapel->get($mapelId);

                // Jika rombel tujuan belum punya EraporPembelajaran untuk mapel ini, buatkan otomatis
                // dengan mewarisi guru pengampu & pengaturan tampil rapor dari pembelajaran asal.
                if (!$targetPb) {
                    $targetPb = EraporPembelajaran::firstOrCreate(
                        [
                            'periode_id'        => $periode->id,
                            'classroom_id'      => $targetClassroom->id,
                            'mata_pelajaran_id' => $mapelId,
                        ],
                        [
                            'guru_id'         => $srcPb->guru_id,
                            'tampil_di_rapor' => (bool) $srcPb->tampil_di_rapor,
                            'urutan'          => (int) ($srcPb->urutan ?? 0),
                        ]
                    );
                    if ($targetPb->wasRecentlyCreated) {
                        $createdPembelajaran++;
                    }
                    $targetPbByMapel->put($mapelId, $targetPb);
                }

                // Cek apakah di rombel tujuan sudah ada baris nilai untuk siswa + mapel ini
                $existingTarget = EraporNilai::where('pembelajaran_id', $targetPb->id)
                    ->where('siswa_id', $nilai->siswa_id)
                    ->first();

                if (!$existingTarget) {
                    $nilai->update(['pembelajaran_id' => $targetPb->id]);
                    $migratedNilai++;
                    continue;
                }

                // Jika baris di rombel tujuan kosong sementara baris lama berisi nilai/deskripsi, pindahkan isinya
                $targetIsEmpty = $existingTarget->nilai_akhir === null
                    && blank($existingTarget->deskripsi_optimal)
                    && blank($existingTarget->deskripsi_perlu_peningkatan);
                $sourceHasData = $nilai->nilai_akhir !== null
                    || filled($nilai->deskripsi_optimal)
                    || filled($nilai->deskripsi_perlu_peningkatan);

                if ($targetIsEmpty && $sourceHasData) {
                    $existingTarget->update([
                        'nilai_akhir'                 => $nilai->nilai_akhir,
                        'tp_optimal_ids'              => $nilai->tp_optimal_ids,
                        'tp_perlu_peningkatan_ids'    => $nilai->tp_perlu_peningkatan_ids,
                        'deskripsi_optimal'           => $nilai->deskripsi_optimal,
                        'deskripsi_perlu_peningkatan' => $nilai->deskripsi_perlu_peningkatan,
                        'is_deskripsi_manual'         => $nilai->is_deskripsi_manual,
                        'updated_by'                  => $nilai->updated_by,
                    ]);
                    $nilai->delete();
                    $migratedNilai++;
                }
            }

            // 2. Pindahkan classroom_id pada Kelengkapan Wali Kelas (Sakit, Izin, Alpa, Catatan, Kokurikuler, Kenaikan)
            $migratedCatatan = EraporCatatanWali::where('periode_id', $periode->id)
                ->whereIn('siswa_id', $siswaIds)
                ->where('classroom_id', '!=', $targetClassroom->id)
                ->update(['classroom_id' => $targetClassroom->id]);

            // 3. Perbarui Snapshot Anggota Rombel periode ini bila snapshot sudah aktif dipakai
            $syncedSnapshot = 0;
            if ($updateSnapshotIfActive && EraporRombelAnggota::where('periode_id', $periode->id)->exists()) {
                foreach ($siswaIds as $sid) {
                    EraporRombelAnggota::updateOrCreate(
                        [
                            'periode_id' => $periode->id,
                            'siswa_id'   => $sid,
                        ],
                        [
                            'classroom_id'        => $targetClassroom->id,
                            'wali_kelas_id'       => $targetClassroom->wali_kelas_id,
                            'nama_kelas_snapshot' => $targetClassroom->nama_kelas,
                            'tingkat_snapshot'    => (int) $targetClassroom->tingkat,
                            'fase_snapshot'       => $targetClassroom->resolved_fase,
                        ]
                    );
                    $syncedSnapshot++;
                }
            }

            return [
                'migrated_nilai'       => $migratedNilai,
                'migrated_catatan'     => $migratedCatatan,
                'created_pembelajaran' => $createdPembelajaran,
                'synced_snapshot'      => $syncedSnapshot,
            ];
        });
    }

    /**
     * Resolusi rombel tujuan & periode aktif berdasarkan nama kelas pada sebuah lembaga formal,
     * lalu migrasi data e-Rapor siswa ke rombel tersebut.
     *
     * @param  array<int, int>  $siswaIds
     * @return array{migrated_nilai: int, migrated_catatan: int, created_pembelajaran: int, synced_snapshot: int}
     */
    public function migrateStudentsToClassroomName(
        Lembaga $lembaga,
        array $siswaIds,
        string $targetKelasName,
        ?EraporPeriode $periode = null
    ): array {
        $empty = [
            'migrated_nilai'       => 0,
            'migrated_catatan'     => 0,
            'created_pembelajaran' => 0,
            'synced_snapshot'      => 0,
        ];

        $targetKelasName = trim($targetKelasName);
        if ($targetKelasName === '' || empty($siswaIds)) {
            return $empty;
        }

        $targetClassroom = Classroom::where('lembaga_id', $lembaga->id)
            ->get()
            ->first(fn (Classroom $c) => PlottingKelasController::isSameClass($c->nama_kelas, $targetKelasName));

        if (!$targetClassroom) {
            return $empty;
        }

        $activePeriode = $periode ?: EraporPeriode::where('lembaga_id', $lembaga->id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        if (!$activePeriode) {
            return $empty;
        }

        return $this->migrateStudentsToClassroom($activePeriode, $targetClassroom, $siswaIds, true);
    }

    /**
     * Migrasi sekumpulan model Siswa yang mungkin berasal dari lembaga formal tertentu
     * (menentukan lembaga formal secara otomatis bila room global / Yayasan).
     *
     * @param  Collection<int, Siswa>  $siswas
     * @return array{migrated_nilai: int, migrated_catatan: int, created_pembelajaran: int, synced_snapshot: int}
     */
    public function migrateStudentsCollectionToKelas(
        Collection $siswas,
        string $targetKelasName,
        ?Lembaga $preferredLembaga = null
    ): array {
        $totals = [
            'migrated_nilai'       => 0,
            'migrated_catatan'     => 0,
            'created_pembelajaran' => 0,
            'synced_snapshot'      => 0,
        ];

        if ($siswas->isEmpty() || trim($targetKelasName) === '') {
            return $totals;
        }

        if ($preferredLembaga && $preferredLembaga->isFormalSchool()) {
            return $this->migrateStudentsToClassroomName(
                $preferredLembaga,
                $siswas->pluck('id')->all(),
                $targetKelasName
            );
        }

        $formalLembagas = Lembaga::formalOptions();
        $grouped = [];

        foreach ($siswas as $sw) {
            $lem = $this->resolveFormalLembagaForSiswa($sw, $formalLembagas);
            if ($lem) {
                $grouped[$lem->id]['lembaga'] = $lem;
                $grouped[$lem->id]['ids'][] = $sw->id;
            }
        }

        foreach ($grouped as $bucket) {
            $res = $this->migrateStudentsToClassroomName($bucket['lembaga'], $bucket['ids'], $targetKelasName);
            $totals['migrated_nilai'] += $res['migrated_nilai'];
            $totals['migrated_catatan'] += $res['migrated_catatan'];
            $totals['created_pembelajaran'] += $res['created_pembelajaran'];
            $totals['synced_snapshot'] += $res['synced_snapshot'];
        }

        return $totals;
    }

    /**
     * Perbarui label nama & tingkat pada snapshot periode aktif saat ruang kelas diganti namanya.
     */
    public function syncRenamedClassroomSnapshots(Classroom $classroom): void
    {
        $activePeriodeIds = EraporPeriode::where('lembaga_id', $classroom->lembaga_id)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        if (empty($activePeriodeIds)) {
            return;
        }

        EraporRombelAnggota::whereIn('periode_id', $activePeriodeIds)
            ->where('classroom_id', $classroom->id)
            ->update([
                'nama_kelas_snapshot' => $classroom->nama_kelas,
                'tingkat_snapshot'    => (int) $classroom->tingkat,
                'fase_snapshot'       => $classroom->resolved_fase,
            ]);
    }

    /**
     * Hitung jumlah data nilai & catatan wali e-Rapor yang masih melekat pada sebuah ruang kelas
     * untuk mencegah penghapusan kelas yang berisiko memicu cascade delete nilai rapor.
     *
     * @return array{nilai_count: int, catatan_count: int}
     */
    public function classroomEraporUsage(Classroom $classroom): array
    {
        $pbIds = EraporPembelajaran::where('classroom_id', $classroom->id)->pluck('id')->all();
        $nilaiCount = !empty($pbIds)
            ? EraporNilai::whereIn('pembelajaran_id', $pbIds)->count()
            : 0;
        $catatanCount = EraporCatatanWali::where('classroom_id', $classroom->id)->count();

        return [
            'nilai_count'   => $nilaiCount,
            'catatan_count' => $catatanCount,
        ];
    }

    /**
     * Temukan lembaga formal milik siswa berdasarkan kolom jenjang / pendaftaran.
     *
     * @param  Collection<int, Lembaga>  $formalLembagas
     */
    protected function resolveFormalLembagaForSiswa(Siswa $siswa, Collection $formalLembagas): ?Lembaga
    {
        $raw = strtolower(trim((string) ($siswa->jenjang ?: ($siswa->pendaftaran?->jenjang ?? ''))));
        if ($raw === '' || $raw === 'reguler') {
            return null;
        }

        foreach ($formalLembagas as $lem) {
            $aliases = array_map('strtolower', Lembaga::jenjangAliasesForRoom($lem->kode));
            if ($raw === strtolower((string) $lem->kode) || in_array($raw, $aliases, true)) {
                return $lem;
            }
        }

        return null;
    }
}
