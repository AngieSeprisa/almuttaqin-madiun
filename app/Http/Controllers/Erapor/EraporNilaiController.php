<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\EraporNilai;
use App\Models\EraporPembelajaran;
use App\Models\EraporTujuanPembelajaran;
use App\Models\Ujian;
use App\Models\UjianHasil;
use App\Services\EraporContextService;
use App\Services\EraporDeskripsiService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EraporNilaiController extends Controller
{
    public function __construct(
        protected EraporContextService $ctx,
        protected EraporDeskripsiService $deskripsiService
    ) {
    }

    public function index(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        $pbQuery = EraporPembelajaran::with(['classroom', 'mataPelajaran', 'guru'])
            ->where('periode_id', $periode->id)
            ->where('tampil_di_rapor', true);

        if (!$isAdmin) {
            $pbQuery->where('guru_id', $authUser->id);
        }

        $pembelajarans = $pbQuery->orderBy('classroom_id')->orderBy('urutan')->orderBy('id')->get();

        $availableClassrooms = $pembelajarans
            ->pluck('classroom')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($c) => sprintf('%05d-%s', (int) ($c->urutan ?? 9999), (string) ($c->nama_kelas ?? '')))
            ->values();

        $selectedPb = null;
        if ($request->filled('pembelajaran_id')) {
            $selectedPb = $pembelajarans->firstWhere('id', (int) $request->input('pembelajaran_id'));
        } elseif ($request->filled('classroom_id')) {
            $reqClassId = (int) $request->input('classroom_id');
            $inClass = $pembelajarans->where('classroom_id', $reqClassId)->values();
            if ($request->filled('mata_pelajaran_id')) {
                $selectedPb = $inClass->firstWhere('mata_pelajaran_id', (int) $request->input('mata_pelajaran_id'));
            }
            if (!$selectedPb) {
                $selectedPb = $inClass->first();
            }
        }
        if (!$selectedPb) {
            $selectedPb = $pembelajarans->first();
        }

        $selectedClassroomId = $selectedPb?->classroom_id;
        $classPembelajarans = $selectedClassroomId
            ? $pembelajarans->where('classroom_id', $selectedClassroomId)->values()
            : collect();

        $students = collect();
        $tps = collect();
        $nilais = collect();
        $ujianRefs = [];

        if ($selectedPb && $selectedPb->classroom) {
            $students = $this->ctx->studentsForClassroom($periode, $selectedPb->classroom);
            $tps = EraporTujuanPembelajaran::where('lembaga_id', $lembaga->id)
                ->where('mata_pelajaran_id', $selectedPb->mata_pelajaran_id)
                ->where('tingkat', (int) $selectedPb->classroom->tingkat)
                ->where('semester', $periode->semester)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            $nilais = EraporNilai::where('pembelajaran_id', $selectedPb->id)
                ->get()
                ->keyBy('siswa_id');

            // Referensi Nilai Ujian (dari modul Ujian OMR/Essay untuk kelas & mapel yang sama)
            $ujianIds = Ujian::where('kelas_id', $selectedPb->classroom_id)
                ->where('mapel_id', $selectedPb->mata_pelajaran_id)
                ->when($periode->tanggal_mulai && $periode->tanggal_selesai, function ($q) use ($periode) {
                    $q->whereBetween('tanggal_ujian', [
                        $periode->tanggal_mulai->toDateString(),
                        $periode->tanggal_selesai->toDateString(),
                    ]);
                })
                ->pluck('id')
                ->all();

            if (!empty($ujianIds)) {
                $avgRows = UjianHasil::whereIn('ujian_id', $ujianIds)
                    ->whereIn('siswa_id', $students->pluck('id')->all())
                    ->selectRaw('siswa_id, AVG(nilai_akhir) as rata_nilai, COUNT(*) as jml_ujian')
                    ->groupBy('siswa_id')
                    ->get();

                foreach ($avgRows as $ar) {
                    $ujianRefs[(int) $ar->siswa_id] = [
                        'rata' => (int) round((float) $ar->rata_nilai),
                        'jml'  => (int) $ar->jml_ujian,
                    ];
                }
            }
        }

        $canEdit = $isAdmin || $periode->is_input_open;

        return view('erapor.nilai', array_merge($context, [
            'pembelajarans'       => $pembelajarans,
            'availableClassrooms' => $availableClassrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'classPembelajarans'  => $classPembelajarans,
            'selectedPb'          => $selectedPb,
            'students'            => $students,
            'tps'                 => $tps,
            'nilais'              => $nilais,
            'ujianRefs'           => $ujianRefs,
            'canEdit'             => $canEdit,
        ]));
    }

    public function save(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai semester ini sedang ditutup oleh Admin e-Rapor.');
        }

        $validated = $request->validate([
            'pembelajaran_id' => 'required|exists:erapor_pembelajarans,id',
            'rows'            => 'required|array',
        ]);

        $pb = EraporPembelajaran::with(['classroom', 'mataPelajaran'])
            ->where('periode_id', $periode->id)
            ->whereKey($validated['pembelajaran_id'])
            ->firstOrFail();

        if (!$isAdmin && (int) $pb->guru_id !== (int) $authUser->id) {
            abort(403, 'Anda bukan guru pengampu untuk pembelajaran ini.');
        }

        $tpMap = EraporTujuanPembelajaran::where('lembaga_id', $context['lembaga']->id)
            ->where('mata_pelajaran_id', $pb->mata_pelajaran_id)
            ->where('tingkat', (int) $pb->classroom->tingkat)
            ->where('semester', $periode->semester)
            ->where('is_active', true)
            ->pluck('deskripsi', 'id')
            ->all();

        $allowedSiswaIds = $this->ctx->studentsForClassroom($periode, $pb->classroom)->pluck('id')->flip();
        $saved = 0;

        foreach ($validated['rows'] as $siswaId => $row) {
            $siswaId = (int) $siswaId;
            if (!isset($allowedSiswaIds[$siswaId])) {
                continue;
            }

            $rawNilai = $row['nilai_akhir'] ?? null;
            $nilaiAkhir = ($rawNilai !== null && $rawNilai !== '') ? max(0, min(100, (int) round((float) $rawNilai))) : null;

            $optIds = array_values(array_unique(array_filter(
                array_map('intval', (array) ($row['tp_optimal'] ?? [])),
                fn ($id) => isset($tpMap[$id])
            )));

            // Pastikan TP yang sama tidak masuk di optimal & perlu peningkatan sekaligus
            $perluIds = array_values(array_unique(array_filter(
                array_map('intval', (array) ($row['tp_perlu'] ?? [])),
                fn ($id) => isset($tpMap[$id]) && !in_array($id, $optIds, true)
            )));

            $existing = EraporNilai::where('pembelajaran_id', $pb->id)
                ->where('siswa_id', $siswaId)
                ->first();

            // Jika seluruhnya kosong dan belum ada record, skip
            if ($nilaiAkhir === null && empty($optIds) && empty($perluIds) && !$existing) {
                continue;
            }

            $optTexts = array_map(fn ($id) => $tpMap[$id], $optIds);
            $perluTexts = array_map(fn ($id) => $tpMap[$id], $perluIds);
            $generated = $this->deskripsiService->generate($optTexts, $perluTexts);

            $keepManual = $existing && $existing->is_deskripsi_manual && !$request->boolean('regenerate_deskripsi');
            $descOpt = $keepManual ? $existing->deskripsi_optimal : $generated['deskripsi_optimal'];
            $descPerlu = $keepManual ? $existing->deskripsi_perlu_peningkatan : $generated['deskripsi_perlu_peningkatan'];

            // Jika guru memilih TP baru untuk siswa yang sebelumnya manual kosong, tetap generate
            if ($keepManual && empty($descOpt) && !empty($generated['deskripsi_optimal'])) {
                $descOpt = $generated['deskripsi_optimal'];
            }
            if ($keepManual && empty($descPerlu) && !empty($generated['deskripsi_perlu_peningkatan'])) {
                $descPerlu = $generated['deskripsi_perlu_peningkatan'];
            }

            EraporNilai::updateOrCreate(
                [
                    'pembelajaran_id' => $pb->id,
                    'siswa_id'        => $siswaId,
                ],
                [
                    'periode_id'                  => $periode->id,
                    'nilai_akhir'                 => $nilaiAkhir,
                    'tp_optimal_ids'              => $optIds,
                    'tp_perlu_peningkatan_ids'    => $perluIds,
                    'deskripsi_optimal'           => $descOpt,
                    'deskripsi_perlu_peningkatan' => $descPerlu,
                    'is_deskripsi_manual'         => $keepManual,
                    'updated_by'                  => $authUser->id,
                ]
            );
            $saved++;
        }

        return redirect()->route('erapor.nilai.index', ['pembelajaran_id' => $pb->id])
            ->with('success', "Nilai & deskripsi untuk {$saved} siswa berhasil disimpan.");
    }

    public function updateDeskripsi(Request $request, EraporNilai $nilai)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if ((int) $nilai->periode_id !== (int) $periode->id) {
            abort(403);
        }
        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai semester ini sedang ditutup oleh Admin e-Rapor.');
        }

        $pb = $nilai->pembelajaran;
        if (!$pb) {
            abort(404, 'Data pembelajaran tidak ditemukan.');
        }
        if (!$isAdmin && (int) $pb->guru_id !== (int) $authUser->id) {
            abort(403);
        }

        $validated = $request->validate([
            'deskripsi_optimal'           => 'nullable|string|max:1500',
            'deskripsi_perlu_peningkatan' => 'nullable|string|max:1500',
        ]);

        $nilai->update([
            'deskripsi_optimal'           => trim((string) ($validated['deskripsi_optimal'] ?? '')) ?: null,
            'deskripsi_perlu_peningkatan' => trim((string) ($validated['deskripsi_perlu_peningkatan'] ?? '')) ?: null,
            'is_deskripsi_manual'         => true,
            'updated_by'                  => $authUser->id,
        ]);

        return redirect()->route('erapor.nilai.index', ['pembelajaran_id' => $pb->id])
            ->with('success', 'Edit deskripsi manual berhasil disimpan.');
    }

    public function destroy(Request $request, EraporNilai $nilai)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if ((int) $nilai->periode_id !== (int) $periode->id) {
            abort(403);
        }
        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai sedang ditutup.');
        }
        if (!$isAdmin && (int) $nilai->pembelajaran?->guru_id !== (int) $authUser->id) {
            abort(403);
        }

        $pbId = $nilai->pembelajaran_id;
        $nilai->delete();

        return redirect()->route('erapor.nilai.index', ['pembelajaran_id' => $pbId])
            ->with('success', 'Nilai rapor siswa berhasil dihapus.');
    }

    public function downloadTemplate(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $pb = EraporPembelajaran::with(['classroom', 'mataPelajaran'])
            ->where('periode_id', $periode->id)
            ->whereKey((int) $request->input('pembelajaran_id'))
            ->firstOrFail();

        $authUser = $context['authUser'] ?? auth()->user();
        if (!$context['isAdminErapor'] && (int) $pb->guru_id !== (int) $authUser->id) {
            abort(403, 'Anda tidak memiliki akses ke pembelajaran mata pelajaran guru lain.');
        }

        $students = $this->ctx->studentsForClassroom($periode, $pb->classroom);
        $tps = EraporTujuanPembelajaran::where('lembaga_id', $context['lembaga']->id)
            ->where('mata_pelajaran_id', $pb->mata_pelajaran_id)
            ->where('tingkat', (int) $pb->classroom->tingkat)
            ->where('semester', $periode->semester)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $existingNilais = EraporNilai::where('pembelajaran_id', $pb->id)->get()->keyBy('siswa_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import Nilai Rapor');

        $sheet->setCellValue('A1', 'FORMAT INPUT / IMPORT NILAI & DESKRIPSI RAPOR — ' . strtoupper((string) $pb->mataPelajaran?->mata_pelajaran));
        $sheet->setCellValue('A2', "Kelas: {$pb->classroom->nama_kelas} | Semester: {$periode->label} | Petunjuk: Isi Nilai (0-100), kode TP (T = Optimal, R = Perlu Peningkatan), atau langsung isi kolom Deskripsi Tercapai Optimal & Deskripsi Perlu Peningkatan (opsional).");

        $headers = ['No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Nilai Akhir (0-100)'];
        foreach ($tps as $idx => $tp) {
            $headers[] = 'TP ' . ($idx + 1) . ' [#' . $tp->id . ']';
        }
        $descOptColIndex = count($headers) + 1;
        $headers[] = 'Deskripsi Tercapai Optimal (Opsional)';
        $descPerluColIndex = count($headers) + 1;
        $headers[] = 'Deskripsi Perlu Peningkatan (Opsional)';

        foreach ($headers as $cIdx => $h) {
            $col = Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$col}4", $h);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9.5);
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(28);

        $descOptColLetter = Coordinate::stringFromColumnIndex($descOptColIndex);
        $descPerluColLetter = Coordinate::stringFromColumnIndex($descPerluColIndex);

        $rowNum = 5;
        foreach ($students as $i => $siswa) {
            $ex = $existingNilais->get($siswa->id);
            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValue("B{$rowNum}", $siswa->id);
            $sheet->setCellValueExplicit("C{$rowNum}", (string) ($siswa->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("D{$rowNum}", $siswa->nama_lengkap);
            if ($ex && $ex->nilai_akhir !== null) {
                $sheet->setCellValue("E{$rowNum}", $ex->nilai_akhir);
            }

            $optSet = array_flip((array) ($ex?->tp_optimal_ids ?? []));
            $perluSet = array_flip((array) ($ex?->tp_perlu_peningkatan_ids ?? []));

            foreach ($tps as $tIdx => $tp) {
                $col = Coordinate::stringFromColumnIndex(6 + $tIdx);
                if (isset($optSet[$tp->id])) {
                    $sheet->setCellValue("{$col}{$rowNum}", 'T');
                } elseif (isset($perluSet[$tp->id])) {
                    $sheet->setCellValue("{$col}{$rowNum}", 'R');
                }
            }

            if ($ex && filled($ex->deskripsi_optimal)) {
                $sheet->setCellValue("{$descOptColLetter}{$rowNum}", (string) $ex->deskripsi_optimal);
            }
            if ($ex && filled($ex->deskripsi_perlu_peningkatan)) {
                $sheet->setCellValue("{$descPerluColLetter}{$rowNum}", (string) $ex->deskripsi_perlu_peningkatan);
            }

            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("{$descOptColLetter}5:{$descPerluColLetter}{$lastDataRow}")
                ->getAlignment()
                ->setWrapText(true)
                ->setVertical(Alignment::VERTICAL_TOP);
        }

        // Sheet 2: Daftar Referensi TP agar guru tahu isi TP 1, TP 2, dst.
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Daftar TP');
        $refSheet->setCellValue('A1', 'Kode');
        $refSheet->setCellValue('B1', 'ID TP');
        $refSheet->setCellValue('C1', 'Deskripsi Tujuan Pembelajaran');
        $refSheet->getStyle('A1:C1')->getFont()->setBold(true);
        foreach ($tps as $tIdx => $tp) {
            $r = $tIdx + 2;
            $refSheet->setCellValue("A{$r}", 'TP ' . ($tIdx + 1));
            $refSheet->setCellValue("B{$r}", $tp->id);
            $refSheet->setCellValue("C{$r}", $tp->deskripsi);
        }
        $refSheet->getColumnDimension('C')->setWidth(90);

        foreach (range(1, count($headers)) as $cIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($cIdx);
            if ($cIdx === $descOptColIndex || $cIdx === $descPerluColIndex) {
                $sheet->getColumnDimension($colLetter)->setWidth(44);
            } else {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }
        }

        $safeMapel = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $pb->mataPelajaran?->mata_pelajaran));
        $safeKelas = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $pb->classroom->nama_kelas));
        $fileName = "format-nilai-{$safeMapel}-{$safeKelas}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        if (!$isAdmin && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai semester ini sedang ditutup oleh Admin e-Rapor.');
        }

        $validated = $request->validate([
            'pembelajaran_id' => 'required|exists:erapor_pembelajarans,id',
            'file'            => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $pb = EraporPembelajaran::with(['classroom', 'mataPelajaran'])
            ->where('periode_id', $periode->id)
            ->whereKey($validated['pembelajaran_id'])
            ->firstOrFail();

        if (!$isAdmin && (int) $pb->guru_id !== (int) $authUser->id) {
            abort(403);
        }

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getSheet(0);
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $headerRow = $rows[3] ?? [];
        $tpColMap = []; // colIdx => tpId
        $nilaiColIdx = 4;
        $descOptColIdx = null;
        $descPerluColIdx = null;

        $tpTexts = EraporTujuanPembelajaran::where('lembaga_id', $context['lembaga']->id)
            ->where('mata_pelajaran_id', $pb->mata_pelajaran_id)
            ->where('tingkat', (int) $pb->classroom->tingkat)
            ->where('semester', $periode->semester)
            ->pluck('deskripsi', 'id')
            ->all();

        foreach ($headerRow as $colIdx => $label) {
            $labelStr = trim((string) $label);
            if ($labelStr === '') {
                continue;
            }
            if ($colIdx >= 5 && preg_match('/\[#(\d+)\]/', $labelStr, $m)) {
                $tpId = (int) $m[1];
                if (isset($tpTexts[$tpId])) {
                    $tpColMap[$colIdx] = $tpId;
                }
                continue;
            }
            if ($colIdx >= 3 && preg_match('/^nilai\b/i', $labelStr)) {
                $nilaiColIdx = $colIdx;
                continue;
            }
            if ($colIdx >= 5 && preg_match('/deskripsi/i', $labelStr)) {
                if (preg_match('/perlu|peningkatan|bimbingan|kurang/i', $labelStr)) {
                    $descPerluColIdx = $colIdx;
                } elseif (preg_match('/optimal|tercapai|kelebihan|baik|kompetensi/i', $labelStr) || $descOptColIdx === null) {
                    $descOptColIdx = $colIdx;
                }
            }
        }

        $students = $this->ctx->studentsForClassroom($periode, $pb->classroom);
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

        $existingNilais = EraporNilai::where('pembelajaran_id', $pb->id)->get()->keyBy('siswa_id');

        $imported = 0;
        $manualDescCount = 0;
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

            $existing = $existingNilais->get($student->id);

            $rawNilai = $row[$nilaiColIdx] ?? null;
            $hasNilaiInput = $rawNilai !== null && trim((string) $rawNilai) !== '';

            $excelDescOpt = $descOptColIdx !== null ? mb_substr(trim((string) ($row[$descOptColIdx] ?? '')), 0, 1500) : '';
            $excelDescPerlu = $descPerluColIdx !== null ? mb_substr(trim((string) ($row[$descPerluColIdx] ?? '')), 0, 1500) : '';
            $hasExcelDesc = ($excelDescOpt !== '' || $excelDescPerlu !== '');

            $optIds = [];
            $perluIds = [];
            foreach ($tpColMap as $cIdx => $tpId) {
                $code = strtoupper(trim((string) ($row[$cIdx] ?? '')));
                if ($code === 'T' || $code === '1') {
                    $optIds[] = $tpId;
                } elseif ($code === 'R' || $code === '0') {
                    $perluIds[] = $tpId;
                }
            }
            $optIds = array_values(array_unique($optIds));
            $perluIds = array_values(array_diff(array_unique($perluIds), $optIds));

            if (!$hasNilaiInput && !$hasExcelDesc && empty($optIds) && empty($perluIds)) {
                continue;
            }

            $nilaiAkhir = $hasNilaiInput
                ? max(0, min(100, (int) round((float) $rawNilai)))
                : $existing?->nilai_akhir;

            $generated = $this->deskripsiService->generate(
                array_map(fn ($id) => $tpTexts[$id], $optIds),
                array_map(fn ($id) => $tpTexts[$id], $perluIds)
            );

            $oldOptIds = array_values((array) ($existing?->tp_optimal_ids ?? []));
            $oldPerluIds = array_values((array) ($existing?->tp_perlu_peningkatan_ids ?? []));
            $tpChanged = ($oldOptIds !== $optIds) || ($oldPerluIds !== $perluIds);

            $excelMatchesOldAuto = $existing
                && !$existing->is_deskripsi_manual
                && trim((string) ($existing->deskripsi_optimal ?? '')) === $excelDescOpt
                && trim((string) ($existing->deskripsi_perlu_peningkatan ?? '')) === $excelDescPerlu;

            if ($hasExcelDesc && !($excelMatchesOldAuto && $tpChanged)) {
                $descOpt = $excelDescOpt !== '' ? $excelDescOpt : ($generated['deskripsi_optimal'] ?? null);
                $descPerlu = $excelDescPerlu !== '' ? $excelDescPerlu : ($generated['deskripsi_perlu_peningkatan'] ?? null);
                $isManual = true;
                $manualDescCount++;
            } else {
                $descOpt = $generated['deskripsi_optimal'];
                $descPerlu = $generated['deskripsi_perlu_peningkatan'];
                $isManual = false;
            }

            EraporNilai::updateOrCreate(
                [
                    'pembelajaran_id' => $pb->id,
                    'siswa_id'        => $student->id,
                ],
                [
                    'periode_id'                  => $periode->id,
                    'nilai_akhir'                 => $nilaiAkhir,
                    'tp_optimal_ids'              => $optIds,
                    'tp_perlu_peningkatan_ids'    => $perluIds,
                    'deskripsi_optimal'           => $descOpt,
                    'deskripsi_perlu_peningkatan' => $descPerlu,
                    'is_deskripsi_manual'         => $isManual,
                    'updated_by'                  => $authUser->id,
                ]
            );
            $imported++;
        }

        $msg = $manualDescCount > 0
            ? "{$imported} nilai siswa berhasil diimpor dari Excel ({$manualDescCount} menggunakan deskripsi teks dari Excel)."
            : "{$imported} nilai siswa berhasil diimpor dari Excel beserta deskripsi otomatisnya.";

        return redirect()->route('erapor.nilai.index', [
            'lembaga_id'      => $context['lembaga']->id,
            'pembelajaran_id' => $pb->id,
        ])->with('success', $msg);
    }

    /**
     * Export Excel Kompatibel Import e-Rapor Kemendikdasmen (Opsi A — jembatan Dapodik lokal).
     */
    public function exportKemendikdasmen(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $pb = EraporPembelajaran::with(['classroom', 'mataPelajaran', 'guru'])
            ->where('periode_id', $periode->id)
            ->whereKey((int) $request->input('pembelajaran_id'))
            ->firstOrFail();

        $authUser = $context['authUser'] ?? auth()->user();
        if (!$context['isAdminErapor'] && (int) $pb->guru_id !== (int) $authUser->id) {
            abort(403, 'Anda tidak memiliki akses mengekspor nilai pembelajaran guru lain.');
        }

        $students = $this->ctx->studentsForClassroom($periode, $pb->classroom);
        $nilais = EraporNilai::where('pembelajaran_id', $pb->id)->get()->keyBy('siswa_id');
        $tps = EraporTujuanPembelajaran::where('lembaga_id', $context['lembaga']->id)
            ->where('mata_pelajaran_id', $pb->mata_pelajaran_id)
            ->where('tingkat', (int) $pb->classroom->tingkat)
            ->where('semester', $periode->semester)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Export eRapor Kemendikdasmen');

        $sheet->setCellValue('A1', 'EXPORT NILAI RAPOR (KOMPATIBEL e-RAPOR KEMENDIKDASMEN / DAPODIK)');
        $sheet->setCellValue('A2', "Sekolah: {$context['lembaga']->nama} | Kelas: {$pb->classroom->nama_kelas} | Mapel: {$pb->mataPelajaran?->mata_pelajaran} | Semester: {$periode->label}");

        $headers = [
            'No', 'NIS', 'NISN', 'Nama Peserta Didik', 'Nilai Rapor',
            'Deskripsi Tercapai Optimal', 'Deskripsi Perlu Peningkatan',
        ];
        foreach ($tps as $idx => $tp) {
            $headers[] = 'TP ' . ($idx + 1) . ' (T/R)';
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        foreach ($headers as $cIdx => $h) {
            $col = Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$col}4", $h);
        }

        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF047857']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 5;
        foreach ($students as $i => $sw) {
            $n = $nilais->get($sw->id);
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->setCellValueExplicit("B{$r}", (string) ($sw->no_induk_tampil ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$r}", (string) ($sw->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $sw->nama_lengkap);
            $sheet->setCellValue("E{$r}", $n?->nilai_akhir ?? '');
            $sheet->setCellValue("F{$r}", $n?->deskripsi_optimal ?? '');
            $sheet->setCellValue("G{$r}", $n?->deskripsi_perlu_peningkatan ?? '');

            $optSet = array_flip((array) ($n?->tp_optimal_ids ?? []));
            $perluSet = array_flip((array) ($n?->tp_perlu_peningkatan_ids ?? []));
            foreach ($tps as $tIdx => $tp) {
                $col = Coordinate::stringFromColumnIndex(8 + $tIdx);
                $sheet->setCellValue("{$col}{$r}", isset($optSet[$tp->id]) ? 'T' : (isset($perluSet[$tp->id]) ? 'R' : ''));
            }
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']]],
            ]);
            $r++;
        }

        foreach (range(1, count($headers)) as $cIdx) {
            $col = Coordinate::stringFromColumnIndex($cIdx);
            if (in_array($cIdx, [6, 7], true)) {
                $sheet->getColumnDimension($col)->setWidth(45);
            } else {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $safeMapel = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $pb->mataPelajaran?->mata_pelajaran));
        $safeKelas = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) $pb->classroom->nama_kelas));
        $fileName = "export-kemendikdasmen-{$safeMapel}-{$safeKelas}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
