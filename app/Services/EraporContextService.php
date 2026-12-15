<?php

namespace App\Services;

use App\Http\Controllers\PlottingKelasController;
use App\Models\Classroom;
use App\Models\EraporMapelMapping;
use App\Models\EraporPembelajaran;
use App\Models\EraporPeriode;
use App\Models\EraporRombelAnggota;
use App\Models\Lembaga;
use App\Models\MataPelajaran;
use App\Models\Schedule;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class EraporContextService
{
    /**
     * Resolusi konteks Lembaga Formal + Periode Semester e-Rapor sesuai hak akses pengguna.
     *
     * @return array{
     *   authUser: User,
     *   isYayasan: bool,
     *   isAdminErapor: bool,
     *   lembagas: Collection<int, Lembaga>,
     *   lembaga: Lembaga,
     *   periodes: Collection<int, EraporPeriode>,
     *   periode: EraporPeriode
     * }
     */
    public function resolveContext(Request $request, ?User $user = null): array
    {
        /** @var User|null $authUser */
        $authUser = $user ?? auth()->user();
        if (!$authUser) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        $isYayasan = $authUser->isYayasan();
        $scopedFormal = Lembaga::activeScopedFormal($authUser);

        if ($isYayasan) {
            $lembagas = Lembaga::formalOptions();
        } elseif ($scopedFormal) {
            $lembagas = collect([$scopedFormal]);
        } else {
            $lembagas = $authUser->accessibleLembagas()
                ->filter(fn (Lembaga $l) => $l->isFormalSchool())
                ->values();
        }

        if ($lembagas->isEmpty()) {
            abort(403, 'Modul e-Rapor hanya tersedia untuk lembaga sekolah formal (SMP, SMA, SD IT, dll).');
        }

        $selectedLembaga = null;
        if ($isYayasan) {
            if ($request->filled('lembaga_id')) {
                $selectedLembaga = $lembagas->firstWhere('id', (int) $request->input('lembaga_id'));
            } elseif ($request->filled('lembaga')) {
                $resolved = Lembaga::resolveByKode((string) $request->input('lembaga'));
                if ($resolved) {
                    $selectedLembaga = $lembagas->firstWhere('id', $resolved->id);
                }
            } elseif ($scopedFormal) {
                $selectedLembaga = $lembagas->firstWhere('id', $scopedFormal->id);
            }
            if (!$selectedLembaga) {
                $selectedLembaga = $lembagas->firstWhere('kode', 'smp') ?: $lembagas->first();
            }
        } else {
            $selectedLembaga = $scopedFormal
                ?: ($lembagas->firstWhere('id', $authUser->primary_lembaga_id) ?: $lembagas->first());

            if (!$scopedFormal && $request->filled('lembaga_id')) {
                $cand = $lembagas->firstWhere('id', (int) $request->input('lembaga_id'));
                if ($cand) {
                    $selectedLembaga = $cand;
                }
            }
        }

        $sessionKey = 'erapor_periode_' . $selectedLembaga->id;
        $requestedPeriodeId = $request->filled('periode_id')
            ? (int) $request->input('periode_id')
            : (session()->has($sessionKey) ? (int) session($sessionKey) : null);

        $periode = EraporPeriode::resolveActiveForLembaga($selectedLembaga, $requestedPeriodeId);
        session([$sessionKey => $periode->id]);

        $periodes = EraporPeriode::where('lembaga_id', $selectedLembaga->id)
            ->orderByDesc('tahun_ajaran')
            ->orderByDesc('semester_ke')
            ->orderByDesc('id')
            ->get();

        return [
            'authUser'      => $authUser,
            'isYayasan'     => $isYayasan,
            'isAdminErapor' => $this->isAdminErapor($authUser),
            'lembagas'      => $lembagas,
            'lembaga'       => $selectedLembaga,
            'periodes'      => $periodes,
            'periode'       => $periode,
        ];
    }

    /**
     * Cek apakah user adalah Admin e-Rapor (Yayasan, Admin Lembaga, atau memiliki hak edit erapor_pengaturan).
     */
    public function isAdminErapor(User $user): bool
    {
        return $user->isYayasan()
            || $user->role === 'admin_lembaga'
            || $user->canDo('erapor_pengaturan', 'edit');
    }

    /**
     * Daftar guru sekolah aktif untuk lembaga tertentu.
     */
    public function teachersForLembaga(Lembaga $lembaga): Collection
    {
        return User::forLembagaModel($lembaga)
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', true);
            })
            ->where(function ($q) {
                $q->where('is_guru_sekolah', true)
                  ->orWhereIn('role', ['guru', 'admin_lembaga']);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Daftar kelas aktif untuk lembaga tertentu.
     */
    public function classroomsForLembaga(Lembaga $lembaga): Collection
    {
        return Classroom::with('waliKelas')
            ->where('lembaga_id', $lembaga->id)
            ->where('is_active', true)
            ->orderBy('tingkat')
            ->orderBy('urutan')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Daftar kelas yang dapat dikelola sebagai Wali Kelas oleh user (Admin melihat semua kelas).
     */
    public function waliClassroomsForUser(User $user, Lembaga $lembaga): Collection
    {
        $all = $this->classroomsForLembaga($lembaga);
        if ($this->isAdminErapor($user)) {
            return $all;
        }

        $assigned = $all->where('wali_kelas_id', $user->id)->values();

        return $assigned->isNotEmpty() ? $assigned : collect();
    }

    /**
     * Daftar siswa di sebuah rombel pada periode tertentu.
     * Mengutamakan snapshot `erapor_rombel_anggotas` agar riwayat lintas semester tetap utuh.
     *
     * @return Collection<int, Siswa>
     */
    public function studentsForClassroom(EraporPeriode $periode, Classroom $classroom): Collection
    {
        $snapshots = EraporRombelAnggota::with(['siswa.pendaftaran'])
            ->where('periode_id', $periode->id)
            ->where('classroom_id', $classroom->id)
            ->get();

        if ($snapshots->isNotEmpty()) {
            return $snapshots->pluck('siswa')
                ->filter()
                ->sortBy(fn (Siswa $s) => mb_strtolower((string) $s->nama_lengkap))
                ->values();
        }

        // Fallback untuk periode aktif yang belum disinkron snapshot-nya
        // Tetap sertakan siswa yang sedang pulang / izin / sakit (hanya kecualikan lulus & mutasi)
        $lembaga = $periode->lembaga ?: Lembaga::find($periode->lembaga_id);
        $siswaQuery = Siswa::with('pendaftaran')
            ->masihTerdaftar();

        if ($lembaga) {
            $siswaQuery->forLembaga($lembaga->kode);
        }

        return $siswaQuery->orderBy('nama_lengkap')
            ->get()
            ->filter(fn (Siswa $s) => PlottingKelasController::isSameClass($s->kelas, $classroom->nama_kelas))
            ->values();
    }

    /**
     * Sinkronisasi snapshot anggota rombel dari data `siswas` aktif ke `erapor_rombel_anggotas`.
     */
    public function syncRombelSnapshot(EraporPeriode $periode, ?Classroom $onlyClassroom = null): int
    {
        $lembaga = $periode->lembaga ?: Lembaga::findOrFail($periode->lembaga_id);
        $classrooms = $onlyClassroom
            ? collect([$onlyClassroom])
            : $this->classroomsForLembaga($lembaga);

        $allSiswas = Siswa::masihTerdaftar()
            ->forLembaga($lembaga->kode)
            ->get();

        $migrationService = app(EraporRombelMigrationService::class);
        $count = 0;
        foreach ($classrooms as $classroom) {
            $matched = $allSiswas->filter(fn (Siswa $s) => PlottingKelasController::isSameClass($s->kelas, $classroom->nama_kelas));
            $matchedIds = [];
            foreach ($matched as $siswa) {
                EraporRombelAnggota::updateOrCreate(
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
                $matchedIds[] = $siswa->id;
                $count++;
            }

            if (!empty($matchedIds)) {
                $migrationService->migrateStudentsToClassroom($periode, $classroom, $matchedIds, false);
            }
        }

        return $count;
    }

    /**
     * Sinkronisasi otomatis Data Pembelajaran (Kelas + Mapel + Guru) dari modul Jadwal Pelajaran (`schedules`).
     */
    public function syncPembelajaranFromSchedules(EraporPeriode $periode): int
    {
        $classroomIds = Classroom::where('lembaga_id', $periode->lembaga_id)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        if (empty($classroomIds)) {
            return 0;
        }

        $semAliases = $periode->isGenap()
            ? ['Genap', 'genap', '2']
            : ['Ganjil', 'ganjil', 'Gasal', 'gasal', '1'];

        $schedules = Schedule::whereIn('classroom_id', $classroomIds)
            ->where('tahun_ajaran', $periode->tahun_ajaran)
            ->whereIn('semester', $semAliases)
            ->get(['classroom_id', 'subject_id', 'teacher_id']);

        // Fallback: jika jadwal belum dipisahkan per tahun ajaran yg sama, ambil jadwal aktif terbaru di kelas tersebut
        if ($schedules->isEmpty()) {
            $schedules = Schedule::whereIn('classroom_id', $classroomIds)
                ->get(['classroom_id', 'subject_id', 'teacher_id']);
        }

        $uniquePairs = [];
        foreach ($schedules as $sch) {
            if (!$sch->classroom_id || !$sch->subject_id) {
                continue;
            }
            $key = $sch->classroom_id . ':' . $sch->subject_id;
            if (!isset($uniquePairs[$key])) {
                $uniquePairs[$key] = [
                    'classroom_id'      => $sch->classroom_id,
                    'mata_pelajaran_id' => $sch->subject_id,
                    'guru_id'           => $sch->teacher_id,
                ];
            }
        }

        $synced = 0;
        foreach ($uniquePairs as $idx => $pair) {
            // Pastikan mata pelajaran masih ada di tabel mata_pelajarans
            if (!MataPelajaran::whereKey($pair['mata_pelajaran_id'])->exists()) {
                continue;
            }

            $existing = EraporPembelajaran::where('periode_id', $periode->id)
                ->where('classroom_id', $pair['classroom_id'])
                ->where('mata_pelajaran_id', $pair['mata_pelajaran_id'])
                ->first();

            if ($existing) {
                if (!$existing->guru_id && $pair['guru_id']) {
                    $existing->update(['guru_id' => $pair['guru_id']]);
                    $synced++;
                }
            } else {
                EraporPembelajaran::create([
                    'periode_id'        => $periode->id,
                    'classroom_id'      => $pair['classroom_id'],
                    'mata_pelajaran_id' => $pair['mata_pelajaran_id'],
                    'guru_id'           => $pair['guru_id'],
                    'tampil_di_rapor'   => true,
                    'urutan'            => $synced + 1,
                ]);
                $synced++;
            }
        }

        return $synced;
    }

    /**
     * Ambil daftar Pembelajaran untuk 1 kelas dengan pengurutan & nama lokal dari Mapping Mapel Rapor.
     */
    public function orderedPembelajaransForClassroom(
        EraporPeriode $periode,
        Classroom $classroom,
        bool $onlyTampilDiRapor = true
    ): Collection {
        $query = EraporPembelajaran::with(['mataPelajaran', 'guru'])
            ->where('periode_id', $periode->id)
            ->where('classroom_id', $classroom->id);

        if ($onlyTampilDiRapor) {
            $query->where('tampil_di_rapor', true);
        }

        $pembelajarans = $query->get();

        $kurikulum = $classroom->kurikulum ?: 'Kurikulum Merdeka';
        $mappings = EraporMapelMapping::where('lembaga_id', $periode->lembaga_id)
            ->where('kurikulum', $kurikulum)
            ->where('tingkat', (int) $classroom->tingkat)
            ->get()
            ->keyBy('mata_pelajaran_id');

        $kelompokRank = [
            'Mata Pelajaran Wajib'   => 1,
            'Mata Pelajaran Pilihan' => 2,
            'Muatan Lokal'           => 3,
        ];

        return $pembelajarans->map(function (EraporPembelajaran $pb) use ($mappings, $kelompokRank) {
            $map = $mappings->get($pb->mata_pelajaran_id);
            $pb->nama_rapor = ($map && filled($map->nama_lokal_rapor))
                ? $map->nama_lokal_rapor
                : ($pb->mataPelajaran?->mata_pelajaran ?? '-');
            $pb->kelompok_rapor = $map?->kelompok
                ?: ($pb->mataPelajaran?->is_mapel_lokal ? 'Muatan Lokal' : 'Mata Pelajaran Wajib');
            $pb->urutan_rapor = $map?->urutan ?? ($pb->urutan ?: 999);
            $pb->kelompok_rank = $kelompokRank[$pb->kelompok_rapor] ?? 99;
            return $pb;
        })->sortBy([
            ['kelompok_rank', 'asc'],
            ['urutan_rapor', 'asc'],
            fn (EraporPembelajaran $a, EraporPembelajaran $b) => strcmp((string) $a->nama_rapor, (string) $b->nama_rapor),
        ])->values();
    }

    /**
     * Daftar opsi tingkat kelas berdasarkan lembaga (SMP: 7-9, SMA: 10-12, SD IT: 1-6, dst.).
     *
     * @return array<int, int>
     */
    public function tingkatOptionsForLembaga(Lembaga $lembaga): array
    {
        $kode = strtolower(trim((string) $lembaga->kode));
        if ($kode === 'smp') {
            return [7, 8, 9];
        }
        if ($kode === 'sma' || $kode === 'smk') {
            return [10, 11, 12];
        }
        if (in_array($kode, ['sdit', 'sd', 'mi'], true)) {
            return [1, 2, 3, 4, 5, 6];
        }

        $existing = Classroom::where('lembaga_id', $lembaga->id)
            ->distinct()
            ->orderBy('tingkat')
            ->pluck('tingkat')
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()
            ->all();

        return !empty($existing) ? $existing : [7, 8, 9];
    }
}
