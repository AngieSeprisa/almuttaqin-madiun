<?php

namespace App\Http\Controllers;

use App\Models\Lembaga;
use App\Models\Siswa;
use App\Services\AnalisisKetertibanService;
use App\Support\PondokLokasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AnalisisKetertibanController extends Controller
{
    public function __construct(
        private readonly AnalisisKetertibanService $service
    ) {
    }

    /**
     * Halaman utama Analisis -> Ketertiban Siswa.
     */
    public function index(Request $request)
    {
        $data = $this->service->buildKlasemen(
            $request->only(['jenjang', 'periode', 'start_date', 'end_date', 'kelas', 'kamar', 'gender', 'search']),
            $request->user(),
            session('active_lembaga')
        );

        return view('analisis.ketertiban', $data);
    }

    /**
     * Endpoint JSON untuk Modal Detail Riwayat Poin per Siswa.
     */
    public function detail(Request $request, Siswa $siswa): JsonResponse
    {
        $authUser = $request->user();
        $ctx = PondokLokasi::resolveContext($authUser, session('active_lembaga'));
        $scopedFormal = $ctx['formal_lembaga'];

        if ($scopedFormal || $ctx['lokasi_pondok'] !== null) {
            PondokLokasi::ensureSiswaAllowed($siswa, $authUser, 'Anda tidak memiliki akses melihat detail siswa lembaga/lokasi lain.');
        }

        if ($scopedFormal) {
            $jenjangKey = $scopedFormal->jenjang_key;
        } elseif ($ctx['single_lokasi'] === PondokLokasi::RUSUN) {
            $jenjangKey = 'SMA';
        } else {
            $requestedJenjang = trim((string) $request->query('jenjang', ''));
            $jenjangKey = $requestedJenjang !== ''
                ? $requestedJenjang
                : ($siswa->jenjang ?: ($siswa->pendaftaran?->jenjang ?: 'Reguler'));
        }

        $payload = $this->service->getDetailSiswa(
            $siswa,
            $jenjangKey,
            $request->query('periode', 'bulan_ini'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        return response()->json([
            'success' => true,
            'data'    => $payload,
        ]);
    }

    /**
     * Ekspor Klasemen Ketertiban Siswa ke file Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $data = $this->service->buildKlasemen(
            $request->only(['jenjang', 'periode', 'start_date', 'end_date', 'kelas', 'kamar', 'gender', 'search']),
            $request->user(),
            session('active_lembaga')
        );

        $activeTab  = $data['activeTab'];
        $components = $data['components'];
        $period     = $data['period'];
        $rows       = $data['rows'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Klasemen Ketertiban');

        // Susun kolom dinamis sesuai komponen jenjang aktif
        $headers = ['Peringkat', 'NISN', 'Nama Siswa'];
        if ($activeTab['key'] !== 'reguler') {
            $headers[] = 'Kelas';
        }
        if (!empty($components['sholat'])) {
            $headers[] = 'Kamar';
            $headers[] = 'Poin Sholat';
            $headers[] = 'Rata-Rata Datang Sholat';
        }
        if (!empty($components['sekolah'])) {
            $headers[] = 'Poin Sekolah';
        }
        if (!empty($components['pengajian'])) {
            $headers[] = 'Poin Pengajian';
        }
        $headers = array_merge($headers, ['Hadir (+1)', 'Telat (0)', 'Izin/Sakit/Haid (0)', 'Alpha (-1)', 'Total Poin', 'Tingkat Hadir (%)', 'Predikat']);

        $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));

        // Judul Laporan
        $sheet->setCellValue('A1', 'KLASEMEN ANALISIS KETERTIBAN SISWA — ' . strtoupper((string) $activeTab['label']));
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF0F172A');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Lembaga: ' . $activeTab['lembaga_nama'] . ' | Periode: ' . $period['label'] . ' (' . $period['start_date'] . ' s.d. ' . $period['end_date'] . ')');
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setARGB('FF475569');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', 'Komponen Penilaian: ' . $data['componentLabel'] . ' | Skema: Hadir (+1), Terlambat (0), Semua Izin (0), Alpha (-1)');
        $sheet->mergeCells("A3:{$lastColLetter}3");
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9.5)->getColor()->setARGB('FF64748B');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Baris Header Tabel
        $headerRow = 5;
        foreach ($headers as $colIdx => $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $label);
        }

        $headerRange = "A{$headerRow}:{$lastColLetter}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F172A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCBD5E1']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(26);

        // Data Rows
        $rowNum = $headerRow + 1;
        foreach ($rows as $item) {
            $values = [
                $item['peringkat'],
                (string) $item['nisn'],
                $item['nama_bersih'],
            ];
            if ($activeTab['key'] !== 'reguler') {
                $values[] = $item['kelas'];
            }
            if (!empty($components['sholat'])) {
                $values[] = $item['kamar'];
                $values[] = $item['poin_sholat'];
                $values[] = $item['avg_sholat_offset_label'] ?: '-';
            }
            if (!empty($components['sekolah'])) {
                $values[] = $item['poin_sekolah'];
            }
            if (!empty($components['pengajian'])) {
                $values[] = $item['poin_pengajian'];
            }
            $values[] = $item['total_hadir'];
            $values[] = $item['total_terlambat'];
            $values[] = $item['total_izin'];
            $values[] = $item['total_alpa'];
            $values[] = $item['total_poin'];
            $values[] = $item['tingkat_ketertiban'] . '%';
            $values[] = $item['predikat'];

            foreach ($values as $cIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                if ($cIdx === 1) {
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
                }
            }

            $rowRange = "A{$rowNum}:{$lastColLetter}{$rowNum}";
            $sheet->getStyle($rowRange)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE2E8F0']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);

            // Zebra & highlight podium / negatif
            if ($item['peringkat'] <= 3 && $item['total_sesi'] > 0) {
                $sheet->getStyle($rowRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0FDF4');
            } elseif ($item['total_poin'] < 0) {
                $sheet->getStyle($rowRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF2F2');
            } elseif ($rowNum % 2 === 1) {
                $sheet->getStyle($rowRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
            }

            // Center angka & peringkat
            $sheet->getStyle("A{$rowNum}:B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$rowNum}:{$lastColLetter}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($rowNum)->setRowHeight(21);

            $rowNum++;
        }

        // Auto width
        foreach (range(1, count($headers)) as $colIdx) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $safeSlug = preg_replace('/[^a-z0-9_-]/i', '-', strtolower((string) $activeTab['key']));
        $fileName = sprintf('klasemen-ketertiban-%s-%s_%s.xlsx', $safeSlug, $period['start_date'], $period['end_date']);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Halaman Cetak PDF (A4) Klasemen Ketertiban Siswa berkop resmi sesuai jenjang.
     */
    public function cetakPdf(Request $request)
    {
        $data = $this->service->buildKlasemen(
            $request->only(['jenjang', 'periode', 'start_date', 'end_date', 'kelas', 'kamar', 'gender', 'search']),
            $request->user(),
            session('active_lembaga')
        );

        $kop = Lembaga::kopForJenjang($data['activeTab']['jenjang_key']);
        $data['kop'] = $kop;

        return view('analisis.ketertiban-cetak', $data);
    }
}
