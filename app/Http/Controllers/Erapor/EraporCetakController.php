<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\EraporCatatanWali;
use App\Models\EraporNilai;
use App\Models\EraporNilaiEkskul;
use App\Models\EraporPeriode;
use App\Models\Siswa;
use App\Services\EraporContextService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EraporCetakController extends Controller
{
    public function __construct(protected EraporContextService $ctx)
    {
    }

    public function index(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];
        $authUser = $context['authUser'];
        $isAdmin = $context['isAdminErapor'];

        $classrooms = $isAdmin
            ? $this->ctx->classroomsForLembaga($lembaga)
            : $this->ctx->waliClassroomsForUser($authUser, $lembaga);

        // Jika guru bukan wali kelas tapi punya izin erapor_cetak, tampilkan seluruh kelas lembaga
        if ($classrooms->isEmpty() && $authUser->canDo('erapor_cetak', 'view')) {
            $classrooms = $this->ctx->classroomsForLembaga($lembaga);
        }

        $selectedClassroom = null;
        if ($request->filled('classroom_id')) {
            $selectedClassroom = $classrooms->firstWhere('id', (int) $request->input('classroom_id'));
        }
        if (!$selectedClassroom) {
            $selectedClassroom = $classrooms->first();
        }

        $students = collect();
        $pembelajarans = collect();
        $statusMapel = [];
        $studentSummary = [];

        if ($selectedClassroom) {
            $students = $this->ctx->studentsForClassroom($periode, $selectedClassroom);
            $pembelajarans = $this->ctx->orderedPembelajaransForClassroom($periode, $selectedClassroom, true);

            $pbIds = $pembelajarans->pluck('id')->all();
            $siswaIds = $students->pluck('id')->all();

            $allNilais = !empty($pbIds) && !empty($siswaIds)
                ? EraporNilai::whereIn('pembelajaran_id', $pbIds)->whereIn('siswa_id', $siswaIds)->get()
                : collect();

            $catatanMap = EraporCatatanWali::where('periode_id', $periode->id)
                ->whereIn('siswa_id', $siswaIds)
                ->get()
                ->keyBy('siswa_id');

            $ekskulCounts = EraporNilaiEkskul::where('periode_id', $periode->id)
                ->whereIn('siswa_id', $siswaIds)
                ->selectRaw('siswa_id, COUNT(*) as total')
                ->groupBy('siswa_id')
                ->pluck('total', 'siswa_id');

            foreach ($pembelajarans as $pb) {
                $pbNilais = $allNilais->where('pembelajaran_id', $pb->id);
                $sudahNilai = $pbNilais->whereNotNull('nilai_akhir')->count();
                $sudahDesc = $pbNilais->filter(fn ($n) => filled($n->deskripsi_optimal) || filled($n->deskripsi_perlu_peningkatan))->count();
                $statusMapel[] = [
                    'pembelajaran' => $pb,
                    'sudah_nilai'  => $sudahNilai,
                    'sudah_desc'   => $sudahDesc,
                    'total_siswa'  => $students->count(),
                ];
            }

            foreach ($students as $sw) {
                $swNilais = $allNilais->where('siswa_id', $sw->id)->whereNotNull('nilai_akhir');
                $avg = $swNilais->isNotEmpty() ? round((float) $swNilais->avg('nilai_akhir'), 1) : null;
                $cat = $catatanMap->get($sw->id);

                $studentSummary[$sw->id] = [
                    'mapel_dinilai' => $swNilais->count(),
                    'mapel_total'   => $pembelajarans->count(),
                    'rata_rata'     => $avg,
                    'ekskul_count'  => (int) ($ekskulCounts[$sw->id] ?? 0),
                    'has_catatan'   => $cat && filled($cat->catatan_wali),
                    'absen'         => $cat ? "{$cat->sakit}/{$cat->izin}/{$cat->tanpa_keterangan}" : '0/0/0',
                ];
            }
        }

        return view('erapor.cetak-index', array_merge($context, [
            'classrooms'        => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'students'          => $students,
            'pembelajarans'     => $pembelajarans,
            'statusMapel'       => $statusMapel,
            'studentSummary'    => $studentSummary,
            'settingCetak'      => $periode->resolvedSettingCetak(),
        ]));
    }

    /**
     * Download Leger Nilai Rapor Semester Ini (Excel).
     */
    public function legerExcel(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $classroom = Classroom::with('waliKelas')
            ->where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('classroom_id'))
            ->firstOrFail();

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        $pembelajarans = $this->ctx->orderedPembelajaransForClassroom($periode, $classroom, true);

        $pbIds = $pembelajarans->pluck('id')->all();
        $siswaIds = $students->pluck('id')->all();

        $nilaiLookup = [];
        if (!empty($pbIds) && !empty($siswaIds)) {
            $rows = EraporNilai::whereIn('pembelajaran_id', $pbIds)->whereIn('siswa_id', $siswaIds)->get();
            foreach ($rows as $r) {
                $nilaiLookup[$r->siswa_id][$r->pembelajaran_id] = $r->nilai_akhir;
            }
        }

        $catatanMap = EraporCatatanWali::where('periode_id', $periode->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        $ekskulMap = EraporNilaiEkskul::with('ekstrakurikuler')
            ->where('periode_id', $periode->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->groupBy('siswa_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leger ' . substr($classroom->nama_kelas, 0, 20));

        $headers = ['No', 'NIS', 'NISN', 'Nama Peserta Didik', 'L/P'];
        foreach ($pembelajarans as $pb) {
            $headers[] = $pb->mataPelajaran?->short_label ?? $pb->nama_rapor;
        }
        $headers = array_merge($headers, ['Jumlah', 'Rata-Rata', 'Sakit', 'Izin', 'Alpa', 'Ekstrakurikuler']);

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue('A1', 'LEGER NILAI RAPOR — ' . strtoupper($lembaga->nama));
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $waliNama = $classroom->waliKelas?->nama_bergelar ?? '-';
        $sheet->setCellValue('A2', "Kelas: {$classroom->nama_kelas} | Fase: {$classroom->resolved_fase} | Semester: {$periode->label} | Wali Kelas: {$waliNama}");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach ($headers as $cIdx => $label) {
            $col = Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$col}4", $label);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(26);

        $rowNum = 5;
        foreach ($students as $i => $sw) {
            $colIdx = 1;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $i + 1);
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, (string) ($sw->no_induk_tampil ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, (string) ($sw->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $sw->nama_lengkap);
            $jkShort = str_starts_with(strtolower((string) $sw->jenis_kelamin), 'p') ? 'P' : 'L';
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $jkShort);

            $sum = 0;
            $cnt = 0;
            foreach ($pembelajarans as $pb) {
                $val = $nilaiLookup[$sw->id][$pb->id] ?? null;
                $cell = Coordinate::stringFromColumnIndex($colIdx++) . $rowNum;
                if ($val !== null) {
                    $sheet->setCellValue($cell, $val);
                    $sum += $val;
                    $cnt++;
                } else {
                    $sheet->setCellValue($cell, '-');
                }
            }

            $avg = $cnt > 0 ? round($sum / $cnt, 2) : 0;
            $cat = $catatanMap->get($sw->id);
            $eksList = ($ekskulMap->get($sw->id) ?? collect())
                ->map(fn ($e) => ($e->ekstrakurikuler?->nama_ekskul ?? 'Ekskul') . ' (' . ($e->predikat ?: '-') . ')')
                ->implode('; ');

            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $sum);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $avg);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $cat?->sakit ?? 0);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $cat?->izin ?? 0);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $cat?->tanpa_keterangan ?? 0);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++) . $rowNum, $eksList ?: '-');

            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']]],
            ]);
            $rowNum++;
        }

        foreach (range(1, count($headers)) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }

        $safeKelas = preg_replace('/[^a-z0-9]+/i', '-', strtolower($classroom->nama_kelas));
        $safeTa = preg_replace('/[^a-z0-9]+/i', '-', $periode->tahun_ajaran . '-' . $periode->semester);
        $fileName = "leger-nilai-{$safeKelas}-{$safeTa}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Download Leger Semua Semester (Lintas Periode) untuk siswa kelas terpilih.
     */
    public function legerSemuaSemesterExcel(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $classroom = Classroom::where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('classroom_id'))
            ->firstOrFail();

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        $siswaIds = $students->pluck('id')->all();

        $allPeriodes = EraporPeriode::where('lembaga_id', $lembaga->id)
            ->orderBy('tahun_ajaran')
            ->orderBy('semester_ke')
            ->get();

        $allNilais = EraporNilai::with(['pembelajaran.mataPelajaran', 'periode'])
            ->whereIn('periode_id', $allPeriodes->pluck('id')->all())
            ->whereIn('siswa_id', $siswaIds)
            ->whereNotNull('nilai_akhir')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leger Semua Semester');

        $headers = ['No', 'NIS', 'NISN', 'Nama Peserta Didik'];
        foreach ($allPeriodes as $per) {
            $headers[] = 'Rata-Rata ' . $per->tahun_ajaran . ' ' . $per->semester;
        }
        $headers[] = 'Rata-Rata Keseluruhan';

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue('A1', 'LEGER REKAP SEMUA SEMESTER — ' . strtoupper($lembaga->nama) . ' (KELAS ' . $classroom->nama_kelas . ')');
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        foreach ($headers as $cIdx => $h) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($cIdx + 1) . '3', $h);
        }
        $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $r = 4;
        foreach ($students as $i => $sw) {
            $c = 1;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r, $i + 1);
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($c++) . $r, (string) ($sw->no_induk_tampil ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($c++) . $r, (string) ($sw->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r, $sw->nama_lengkap);

            $perAvgs = [];
            foreach ($allPeriodes as $per) {
                $vals = $allNilais->where('siswa_id', $sw->id)->where('periode_id', $per->id)->pluck('nilai_akhir');
                if ($vals->isNotEmpty()) {
                    $avg = round((float) $vals->avg(), 2);
                    $perAvgs[] = $avg;
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r, $avg);
                } else {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r, '-');
                }
            }

            $overall = !empty($perAvgs) ? round(array_sum($perAvgs) / count($perAvgs), 2) : 0;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($c++) . $r, $overall ?: '-');
            $r++;
        }

        foreach (range(1, count($headers)) as $cIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($cIdx))->setAutoSize(true);
        }

        $safeKelas = preg_replace('/[^a-z0-9]+/i', '-', strtolower($classroom->nama_kelas));
        $fileName = "leger-semua-semester-{$safeKelas}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Cetak Data Pelengkap Rapor (Sampul, Identitas Sekolah, Identitas Peserta Didik, Lembar Mutasi).
     */
    public function cetakPelengkap(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $classroom = Classroom::with('waliKelas')
            ->where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('classroom_id'))
            ->firstOrFail();

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        if ($request->filled('siswa_id')) {
            $students = $students->where('id', (int) $request->input('siswa_id'))->values();
        }
        if ($students->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada siswa yang dipilih untuk dicetak.');
        }

        $setting = $this->resolvePrintOverrides($request, $periode->resolvedSettingCetak());

        return view('erapor.cetak-pelengkap', [
            'lembaga'   => $lembaga,
            'periode'   => $periode,
            'classroom' => $classroom,
            'students'  => $students,
            'setting'   => $setting,
        ]);
    }

    /**
     * Cetak Nilai Rapor Resmi Format PPA 2025 (1 Kelas sekaligus atau Per Siswa).
     */
    public function cetakRapor(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $periode = $context['periode'];

        $classroom = Classroom::with('waliKelas')
            ->where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('classroom_id'))
            ->firstOrFail();

        $students = $this->ctx->studentsForClassroom($periode, $classroom);
        if ($request->filled('siswa_id')) {
            $students = $students->where('id', (int) $request->input('siswa_id'))->values();
        }
        if ($students->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada siswa yang dipilih untuk dicetak.');
        }

        $pembelajarans = $this->ctx->orderedPembelajaransForClassroom($periode, $classroom, true);
        $pbIds = $pembelajarans->pluck('id')->all();
        $siswaIds = $students->pluck('id')->all();

        $nilaisBySiswa = !empty($pbIds)
            ? EraporNilai::whereIn('pembelajaran_id', $pbIds)
                ->whereIn('siswa_id', $siswaIds)
                ->get()
                ->groupBy('siswa_id')
            : collect();

        $ekskulsBySiswa = EraporNilaiEkskul::with('ekstrakurikuler')
            ->where('periode_id', $periode->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->groupBy('siswa_id');

        $catatanBySiswa = EraporCatatanWali::where('periode_id', $periode->id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        $setting = $this->resolvePrintOverrides($request, $periode->resolvedSettingCetak());

        // Kelompokkan pembelajaran per kelompok rapor (Wajib, Pilihan, Muatan Lokal)
        $groupedPembelajarans = $pembelajarans->groupBy('kelompok_rapor');

        return view('erapor.cetak-rapor', [
            'lembaga'              => $lembaga,
            'periode'              => $periode,
            'classroom'            => $classroom,
            'students'             => $students,
            'pembelajarans'        => $pembelajarans,
            'groupedPembelajarans' => $groupedPembelajarans,
            'nilaisBySiswa'        => $nilaisBySiswa,
            'ekskulsBySiswa'       => $ekskulsBySiswa,
            'catatanBySiswa'       => $catatanBySiswa,
            'setting'              => $setting,
        ]);
    }

    protected function resolvePrintOverrides(Request $request, array $defaults): array
    {
        return [
            'kertas'        => in_array($request->get('kertas'), ['A4', 'F4'], true) ? $request->get('kertas') : ($defaults['kertas'] ?? 'A4'),
            'margin_top'    => $request->filled('margin_top') ? max(5, min(40, (int) $request->input('margin_top'))) : (int) ($defaults['margin_top'] ?? 15),
            'margin_right'  => $request->filled('margin_right') ? max(5, min(40, (int) $request->input('margin_right'))) : (int) ($defaults['margin_right'] ?? 15),
            'margin_bottom' => $request->filled('margin_bottom') ? max(5, min(40, (int) $request->input('margin_bottom'))) : (int) ($defaults['margin_bottom'] ?? 15),
            'margin_left'   => $request->filled('margin_left') ? max(5, min(40, (int) $request->input('margin_left'))) : (int) ($defaults['margin_left'] ?? 15),
            'tampilkan_ttd' => $request->has('tampilkan_ttd') ? $request->boolean('tampilkan_ttd') : (bool) ($defaults['tampilkan_ttd'] ?? true),
            'posisi_ttd_ks' => in_array($request->get('posisi_ttd_ks'), ['kiri', 'tengah', 'kanan'], true) ? $request->get('posisi_ttd_ks') : ($defaults['posisi_ttd_ks'] ?? 'tengah'),
            'nomor_halaman' => $request->filled('nomor_halaman') ? max(1, (int) $request->input('nomor_halaman')) : (int) ($defaults['nomor_halaman'] ?? 1),
        ];
    }
}
