<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\EraporCatatanWali;
use App\Services\EraporAbsensiSyncService;
use App\Services\EraporContextService;
use Illuminate\Http\Request;

class EraporWaliKelasController extends Controller
{
    public function __construct(
        protected EraporContextService $ctx,
        protected EraporAbsensiSyncService $absensiSync
    ) {
    }

    public function index(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        $classrooms = $this->ctx->waliClassroomsForUser($authUser, $lembaga);
        $selectedClassroom = null;
        if ($request->filled('classroom_id')) {
            $selectedClassroom = $classrooms->firstWhere('id', (int) $request->input('classroom_id'));
        }
        if (!$selectedClassroom) {
            $selectedClassroom = $classrooms->first();
        }

        $students = collect();
        $catatanMap = collect();
        $suggestedNextClass = '';

        if ($selectedClassroom) {
            $students = $this->ctx->studentsForClassroom($periode, $selectedClassroom);
            $catatanMap = EraporCatatanWali::where('periode_id', $periode->id)
                ->where('classroom_id', $selectedClassroom->id)
                ->get()
                ->keyBy('siswa_id');

            $tingkat = (int) $selectedClassroom->tingkat;
            $suggestedNextClass = match ($tingkat) {
                7 => 'VIII (Delapan)',
                8 => 'IX (Sembilan)',
                10 => 'XI (Sebelas)',
                11 => 'XII (Dua Belas)',
                1, 2, 3, 4, 5 => (string) ($tingkat + 1),
                default => '',
            };
        }

        $canEdit = $isAdmin || $periode->is_input_open;

        return view('erapor.wali-kelas', array_merge($context, [
            'classrooms'         => $classrooms,
            'selectedClassroom'  => $selectedClassroom,
            'students'           => $students,
            'catatanMap'         => $catatanMap,
            'suggestedNextClass' => $suggestedNextClass,
            'canEdit'            => $canEdit,
        ]));
    }

    public function save(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input kelengkapan wali kelas sedang ditutup oleh Admin e-Rapor.');
        }

        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'rows'         => 'required|array',
        ]);

        $classroom = Classroom::where('lembaga_id', $lembaga->id)
            ->whereKey($validated['classroom_id'])
            ->firstOrFail();

        if (!$isAdmin && (int) $classroom->wali_kelas_id !== (int) $authUser->id) {
            abort(403, 'Anda bukan Wali Kelas untuk rombel ini.');
        }

        $allowedIds = $this->ctx->studentsForClassroom($periode, $classroom)->pluck('id')->flip();
        $saved = 0;

        foreach ($validated['rows'] as $siswaId => $row) {
            $siswaId = (int) $siswaId;
            if (!isset($allowedIds[$siswaId])) {
                continue;
            }

            $statusKenaikan = trim((string) ($row['status_kenaikan'] ?? ''));
            if ($statusKenaikan !== '' && !array_key_exists($statusKenaikan, EraporCatatanWali::STATUS_KENAIKAN_OPTIONS)) {
                $statusKenaikan = '';
            }

            EraporCatatanWali::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'siswa_id'   => $siswaId,
                ],
                [
                    'classroom_id'          => $classroom->id,
                    'sakit'                 => max(0, (int) ($row['sakit'] ?? 0)),
                    'izin'                  => max(0, (int) ($row['izin'] ?? 0)),
                    'tanpa_keterangan'      => max(0, (int) ($row['tanpa_keterangan'] ?? 0)),
                    'catatan_wali'          => trim((string) ($row['catatan_wali'] ?? '')) ?: null,
                    'kokurikuler_deskripsi' => trim((string) ($row['kokurikuler_deskripsi'] ?? '')) ?: null,
                    'status_kenaikan'       => $statusKenaikan ?: null,
                    'tujuan_kelas'          => trim((string) ($row['tujuan_kelas'] ?? '')) ?: null,
                    'updated_by'            => $authUser->id,
                ]
            );
            $saved++;
        }

        return redirect()->route('erapor.wali-kelas.index', [
            'lembaga_id'   => $lembaga->id,
            'classroom_id' => $classroom->id,
        ])->with('success', "Data kehadiran, catatan wali kelas & kenaikan untuk {$saved} siswa berhasil disimpan.");
    }

    /**
     * Tarik otomatis rekap ketidakhadiran (Sakit, Izin, Tanpa Keterangan) dari Rekap Absensi Sekolah (`jurnal_absensis`).
     */
    public function syncAbsensi(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input sedang ditutup oleh Admin e-Rapor.');
        }

        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
        ]);

        $classroom = Classroom::where('lembaga_id', $lembaga->id)
            ->whereKey($validated['classroom_id'])
            ->firstOrFail();

        if (!$isAdmin && (int) $classroom->wali_kelas_id !== (int) $authUser->id) {
            abort(403, 'Anda bukan Wali Kelas untuk rombel ini.');
        }

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        $counts = $this->absensiSync->countAttendanceForClassroom(
            $periode,
            $classroom,
            $students->pluck('id')->all()
        );

        foreach ($students as $siswa) {
            $c = $counts[$siswa->id] ?? ['sakit' => 0, 'izin' => 0, 'tanpa_keterangan' => 0];
            $existing = EraporCatatanWali::firstOrNew([
                'periode_id' => $periode->id,
                'siswa_id'   => $siswa->id,
            ]);
            $existing->classroom_id = $classroom->id;
            $existing->sakit = $c['sakit'];
            $existing->izin = $c['izin'];
            $existing->tanpa_keterangan = $c['tanpa_keterangan'];
            $existing->updated_by = $authUser->id;
            $existing->save();
        }

        return redirect()->route('erapor.wali-kelas.index', [
            'lembaga_id'   => $lembaga->id,
            'classroom_id' => $classroom->id,
        ])->with('success', 'Rekap Sakit/Izin/Alpa semester berhasil ditarik otomatis dari Jurnal & Absensi Sekolah (masih bisa Anda sesuaikan manual).');
    }
}
