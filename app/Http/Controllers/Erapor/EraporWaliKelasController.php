<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\EraporCatatanWali;
use App\Services\EraporAbsensiSyncService;
use App\Services\EraporContextService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
            $studentIds = $students->pluck('id')->all();
            $catatanMap = !empty($studentIds)
                ? EraporCatatanWali::where('periode_id', $periode->id)
                    ->whereIn('siswa_id', $studentIds)
                    ->get()
                    ->keyBy('siswa_id')
                : collect();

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

    /**
     * Download Format Excel Kelengkapan Wali Kelas (Sakit, Izin, Alpa, Catatan Wali, Kokurikuler, & Kenaikan jika Genap).
     */
    public function downloadTemplate(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        $classroom = Classroom::where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('classroom_id'))
            ->firstOrFail();

        if (!$isAdmin && (int) $classroom->wali_kelas_id !== (int) $authUser->id) {
            abort(403, 'Anda bukan Wali Kelas untuk rombel ini.');
        }

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        $studentIds = $students->pluck('id')->all();
        $catatanMap = !empty($studentIds)
            ? EraporCatatanWali::where('periode_id', $periode->id)
                ->whereIn('siswa_id', $studentIds)
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $isGenap = $periode->isGenap();
        $headers = [
            'No',
            'ID Siswa',
            'NISN',
            'Nama Siswa',
            'Sakit',
            'Izin',
            'Alpa',
            'Catatan Wali Kelas',
            'Deskripsi Kokurikuler (Opsional)',
        ];
        if ($isGenap) {
            $headers[] = 'Status Kenaikan';
            $headers[] = 'Tujuan Kelas';
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kelengkapan Wali Kelas');

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue('A1', 'FORMAT INPUT / IMPORT KELENGKAPAN WALI KELAS — KELAS ' . strtoupper((string) $classroom->nama_kelas));
        $petunjuk = "Semester: {$periode->label} | Petunjuk: Isi Sakit/Izin/Alpa (angka), Catatan Wali Kelas, dan Deskripsi Kokurikuler. Kolom yang dikosongkan tidak menghapus data lama.";
        if ($isGenap) {
            $petunjuk .= ' Status Kenaikan: Naik Kelas / Tinggal di Kelas / Lulus / Tidak Lulus.';
        }
        $sheet->setCellValue('A2', $petunjuk);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9.5);

        foreach ($headers as $cIdx => $h) {
            $col = Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$col}4", $h);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F2C59']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(28);

        $rowNum = 5;
        foreach ($students as $i => $sw) {
            $cat = $catatanMap->get($sw->id);
            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValue("B{$rowNum}", $sw->id);
            $sheet->setCellValueExplicit("C{$rowNum}", (string) ($sw->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("D{$rowNum}", $sw->nama_lengkap);
            $sheet->setCellValue("E{$rowNum}", $cat?->sakit ?? 0);
            $sheet->setCellValue("F{$rowNum}", $cat?->izin ?? 0);
            $sheet->setCellValue("G{$rowNum}", $cat?->tanpa_keterangan ?? 0);
            $sheet->setCellValue("H{$rowNum}", (string) ($cat?->catatan_wali ?? ''));
            $sheet->setCellValue("I{$rowNum}", (string) ($cat?->kokurikuler_deskripsi ?? ''));

            if ($isGenap) {
                $statusLabel = $cat?->status_kenaikan
                    ? (EraporCatatanWali::STATUS_KENAIKAN_OPTIONS[$cat->status_kenaikan] ?? $cat->status_kenaikan)
                    : '';
                $sheet->setCellValue("J{$rowNum}", $statusLabel);
                $sheet->setCellValue("K{$rowNum}", (string) ($cat?->tujuan_kelas ?? ''));
            }
            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("H5:I{$lastDataRow}")
                ->getAlignment()
                ->setWrapText(true)
                ->setVertical(Alignment::VERTICAL_TOP);
            $sheet->getStyle("E5:G{$lastDataRow}")
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (range(1, count($headers)) as $cIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($cIdx);
            if ($cIdx === 8 || $cIdx === 9) {
                $sheet->getColumnDimension($colLetter)->setWidth(42);
            } elseif ($cIdx === 5 || $cIdx === 6 || $cIdx === 7) {
                $sheet->getColumnDimension($colLetter)->setWidth(10);
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        $safeKelas = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $classroom->nama_kelas));
        $fileName = "format-wali-kelas-{$safeKelas}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import Kelengkapan Wali Kelas dari Excel (Sakit, Izin, Alpa, Catatan Wali, Kokurikuler, & Kenaikan).
     */
    public function import(Request $request)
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
            'file'         => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $classroom = Classroom::where('lembaga_id', $lembaga->id)
            ->whereKey($validated['classroom_id'])
            ->firstOrFail();

        if (!$isAdmin && (int) $classroom->wali_kelas_id !== (int) $authUser->id) {
            abort(403, 'Anda bukan Wali Kelas untuk rombel ini.');
        }

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())
                ->getSheet(0)
                ->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $headerRow = $rows[3] ?? [];
        $colMap = [
            'sakit'       => 4,
            'izin'        => 5,
            'alpa'        => 6,
            'catatan'     => 7,
            'kokurikuler' => 8,
            'status'      => 9,
            'tujuan'      => 10,
        ];

        foreach ($headerRow as $idx => $label) {
            $lbl = mb_strtolower(trim((string) $label));
            if ($lbl === '') {
                continue;
            }
            if (str_contains($lbl, 'sakit')) {
                $colMap['sakit'] = $idx;
            } elseif (str_contains($lbl, 'izin')) {
                $colMap['izin'] = $idx;
            } elseif (str_contains($lbl, 'alpa') || str_contains($lbl, 'alpha') || str_contains($lbl, 'tanpa keterangan')) {
                $colMap['alpa'] = $idx;
            } elseif (str_contains($lbl, 'catatan')) {
                $colMap['catatan'] = $idx;
            } elseif (str_contains($lbl, 'kokurikuler') || str_contains($lbl, 'profil')) {
                $colMap['kokurikuler'] = $idx;
            } elseif (str_contains($lbl, 'kenaikan') || str_contains($lbl, 'kelulusan')) {
                $colMap['status'] = $idx;
            } elseif (str_contains($lbl, 'tujuan')) {
                $colMap['tujuan'] = $idx;
            }
        }

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        $byId = $students->keyBy('id');
        $byNisn = [];
        $byNama = [];
        foreach ($students as $sw) {
            $nisn = trim((string) ($sw->nisn ?? ''));
            if ($nisn !== '') {
                $byNisn[$nisn] = $sw;
            }
            $namaKey = mb_strtolower(trim((string) ($sw->nama_lengkap ?? '')));
            if ($namaKey !== '') {
                $byNama[$namaKey] = $sw;
            }
        }

        $existingMap = $students->isNotEmpty()
            ? EraporCatatanWali::where('periode_id', $periode->id)
                ->whereIn('siswa_id', $students->pluck('id')->all())
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $isGenap = $periode->isGenap();
        $imported = 0;

        for ($i = 4; $i < count($rows); $i++) {
            $row = $rows[$i];
            $idCell = (int) ($row[1] ?? 0);
            $nisnCell = trim((string) ($row[2] ?? ''));
            $namaCell = mb_strtolower(trim((string) ($row[3] ?? '')));

            $student = $byId->get($idCell)
                ?? ($nisnCell !== '' ? ($byNisn[$nisnCell] ?? null) : null)
                ?? ($namaCell !== '' ? ($byNama[$namaCell] ?? null) : null);

            if (!$student) {
                continue;
            }

            $rawSakit = $row[$colMap['sakit']] ?? null;
            $rawIzin = $row[$colMap['izin']] ?? null;
            $rawAlpa = $row[$colMap['alpa']] ?? null;
            $rawCatatan = trim((string) ($row[$colMap['catatan']] ?? ''));
            $rawKoku = trim((string) ($row[$colMap['kokurikuler']] ?? ''));
            $rawStatus = $isGenap ? trim((string) ($row[$colMap['status']] ?? '')) : '';
            $rawTujuan = $isGenap ? trim((string) ($row[$colMap['tujuan']] ?? '')) : '';

            $hasSakit = $rawSakit !== null && trim((string) $rawSakit) !== '';
            $hasIzin = $rawIzin !== null && trim((string) $rawIzin) !== '';
            $hasAlpa = $rawAlpa !== null && trim((string) $rawAlpa) !== '';

            if (!$hasSakit && !$hasIzin && !$hasAlpa && $rawCatatan === '' && $rawKoku === '' && $rawStatus === '' && $rawTujuan === '') {
                continue;
            }

            $existing = $existingMap->get($student->id);

            $statusKenaikan = $existing?->status_kenaikan;
            if ($isGenap && $rawStatus !== '') {
                $norm = $this->normalizeStatusKenaikan($rawStatus);
                if ($norm !== null) {
                    $statusKenaikan = $norm;
                }
            }

            EraporCatatanWali::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'siswa_id'   => $student->id,
                ],
                [
                    'classroom_id'          => $classroom->id,
                    'sakit'                 => $hasSakit ? max(0, (int) round((float) $rawSakit)) : ($existing?->sakit ?? 0),
                    'izin'                  => $hasIzin ? max(0, (int) round((float) $rawIzin)) : ($existing?->izin ?? 0),
                    'tanpa_keterangan'      => $hasAlpa ? max(0, (int) round((float) $rawAlpa)) : ($existing?->tanpa_keterangan ?? 0),
                    'catatan_wali'          => $rawCatatan !== '' ? mb_substr($rawCatatan, 0, 2000) : $existing?->catatan_wali,
                    'kokurikuler_deskripsi' => $rawKoku !== '' ? mb_substr($rawKoku, 0, 2000) : $existing?->kokurikuler_deskripsi,
                    'status_kenaikan'       => $statusKenaikan,
                    'tujuan_kelas'          => ($isGenap && $rawTujuan !== '') ? mb_substr($rawTujuan, 0, 100) : $existing?->tujuan_kelas,
                    'updated_by'            => $authUser->id,
                ]
            );
            $imported++;
        }

        return redirect()->route('erapor.wali-kelas.index', [
            'lembaga_id'   => $lembaga->id,
            'classroom_id' => $classroom->id,
        ])->with('success', "Data kelengkapan wali kelas untuk {$imported} siswa berhasil diimpor dari Excel.");
    }

    protected function normalizeStatusKenaikan(string $raw): ?string
    {
        $val = mb_strtolower(trim($raw));
        if ($val === '') {
            return null;
        }
        if (array_key_exists($val, EraporCatatanWali::STATUS_KENAIKAN_OPTIONS)) {
            return $val;
        }
        if (str_contains($val, 'tidak lulus') || $val === 'tl') {
            return 'tidak_lulus';
        }
        if (str_contains($val, 'lulus')) {
            return 'lulus';
        }
        if (str_contains($val, 'tinggal') || str_contains($val, 'tidak naik')) {
            return 'tinggal';
        }
        if (str_contains($val, 'naik')) {
            return 'naik';
        }

        return null;
    }
}
