<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\EraporPembelajaran;
use App\Models\EraporTujuanPembelajaran;
use App\Models\MataPelajaran;
use App\Services\EraporContextService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EraporTpController extends Controller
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

        $tingkatOptions = $this->ctx->tingkatOptionsForLembaga($lembaga);

        // Daftar mapel yang dapat dikelola user (Admin: semua mapel lembaga; Guru: mapel yang diampunya)
        $allMapels = MataPelajaran::where('lembaga_id', $lembaga->id)->orderBy('mata_pelajaran')->get();
        if ($isAdmin) {
            $mapels = $allMapels;
        } else {
            $taughtIds = EraporPembelajaran::where('periode_id', $periode->id)
                ->where('guru_id', $authUser->id)
                ->pluck('mata_pelajaran_id')
                ->unique()
                ->all();
            $mapels = !empty($taughtIds)
                ? $allMapels->whereIn('id', $taughtIds)->values()
                : $allMapels;
        }

        $selectedMapelId = $request->filled('mata_pelajaran_id')
            ? (int) $request->input('mata_pelajaran_id')
            : ($mapels->first()?->id);

        $selectedTingkat = $request->filled('tingkat')
            ? (int) $request->input('tingkat')
            : ($tingkatOptions[0] ?? 7);

        $selectedSemester = in_array($request->get('semester'), ['Ganjil', 'Genap'], true)
            ? $request->get('semester')
            : $periode->semester;

        $tps = EraporTujuanPembelajaran::with(['mataPelajaran', 'creator'])
            ->where('lembaga_id', $lembaga->id)
            ->when($selectedMapelId, fn ($q) => $q->where('mata_pelajaran_id', $selectedMapelId))
            ->where('tingkat', $selectedTingkat)
            ->where('semester', $selectedSemester)
            ->orderBy('id')
            ->get();

        return view('erapor.tp', array_merge($context, [
            'mapels'           => $mapels,
            'tingkatOptions'   => $tingkatOptions,
            'selectedMapelId'  => $selectedMapelId,
            'selectedTingkat'  => $selectedTingkat,
            'selectedSemester' => $selectedSemester,
            'selectedFase'     => Classroom::defaultFaseForTingkat($selectedTingkat),
            'tps'              => $tps,
        ]));
    }

    public function store(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'mata_pelajaran_id' => 'required|exists:mata_pelajarans,id',
            'tingkat'           => 'required|integer|min:1|max:12',
            'semester'          => 'required|in:Ganjil,Genap',
            'deskripsi_list'    => 'required|string|min:5',
        ]);

        MataPelajaran::where('lembaga_id', $lembaga->id)->whereKey($validated['mata_pelajaran_id'])->firstOrFail();

        $fase = Classroom::defaultFaseForTingkat((int) $validated['tingkat']);
        $lines = preg_split('/\r\n|\r|\n/', $validated['deskripsi_list']);
        $added = 0;

        foreach ($lines as $line) {
            $clean = EraporTujuanPembelajaran::normalizeDeskripsi((string) $line);
            if ($clean === '') {
                continue;
            }
            EraporTujuanPembelajaran::create([
                'lembaga_id'        => $lembaga->id,
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
                'tingkat'           => (int) $validated['tingkat'],
                'fase'              => $fase,
                'semester'          => $validated['semester'],
                'deskripsi'         => $clean,
                'is_active'         => true,
                'created_by'        => $context['authUser']->id,
            ]);
            $added++;
        }

        return redirect()->route('erapor.tp.index', [
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            'tingkat'           => $validated['tingkat'],
            'semester'          => $validated['semester'],
        ])->with('success', "{$added} Tujuan Pembelajaran berhasil disimpan (otomatis diformat sesuai aturan Kemendikdasmen).");
    }

    public function update(Request $request, EraporTujuanPembelajaran $tp)
    {
        $context = $this->ctx->resolveContext($request);
        if ((int) $tp->lembaga_id !== (int) $context['lembaga']->id) {
            abort(403);
        }

        $validated = $request->validate([
            'deskripsi' => 'required|string|min:5|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $tp->update([
            'deskripsi' => EraporTujuanPembelajaran::normalizeDeskripsi($validated['deskripsi']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->back()->with('success', 'Tujuan Pembelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, EraporTujuanPembelajaran $tp)
    {
        $context = $this->ctx->resolveContext($request);
        if ((int) $tp->lembaga_id !== (int) $context['lembaga']->id) {
            abort(403);
        }

        $tp->delete();

        return redirect()->back()->with('success', 'Tujuan Pembelajaran berhasil dihapus.');
    }

    public function downloadTemplate(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];
        $mapel = MataPelajaran::where('lembaga_id', $lembaga->id)
            ->whereKey((int) $request->input('mata_pelajaran_id'))
            ->first();

        $tingkat = (int) $request->input('tingkat', 7);
        $semester = in_array($request->get('semester'), ['Ganjil', 'Genap'], true)
            ? $request->get('semester')
            : $context['periode']->semester;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template TP');

        $sheet->setCellValue('A1', 'TEMPLATE IMPORT TUJUAN PEMBELAJARAN (TP) — e-Rapor ' . $lembaga->nama);
        $sheet->mergeCells('A1:C1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A2', 'Mapel: ' . ($mapel?->mata_pelajaran ?? '-') . " | Tingkat: {$tingkat} | Semester: {$semester}");
        $sheet->mergeCells('A2:C2');
        $sheet->setCellValue('A3', 'Petunjuk: Tulis TP mulai baris 5 tanpa awalan "Peserta didik dapat", awali huruf kecil (maks ~150 karakter per TP).');
        $sheet->mergeCells('A3:C3');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9.5);

        $sheet->setCellValue('A4', 'No');
        $sheet->setCellValue('B4', 'Deskripsi Tujuan Pembelajaran (Diawali huruf kecil)');
        $sheet->setCellValue('C4', 'Status (Aktif / Nonaktif)');
        $sheet->getStyle('A4:C4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A5', 1);
        $sheet->setCellValue('B5', 'memahami konsep bilangan bulat serta menerapkannya dalam pemecahan masalah sehari-hari');
        $sheet->setCellValue('C5', 'Aktif');

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(85);
        $sheet->getColumnDimension('C')->setWidth(22);

        $fileName = 'template-tp-' . ($mapel ? preg_replace('/[^a-z0-9]+/i', '-', strtolower($mapel->mata_pelajaran)) : 'mapel') . "-kelas{$tingkat}-{$semester}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'mata_pelajaran_id' => 'required|exists:mata_pelajarans,id',
            'tingkat'           => 'required|integer|min:1|max:12',
            'semester'          => 'required|in:Ganjil,Genap',
            'file'              => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        MataPelajaran::where('lembaga_id', $lembaga->id)->whereKey($validated['mata_pelajaran_id'])->firstOrFail();

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $fase = Classroom::defaultFaseForTingkat((int) $validated['tingkat']);
        $imported = 0;

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex < 5) {
                continue;
            }
            $rawDesc = trim((string) ($row['B'] ?? ''));
            if ($rawDesc === '') {
                continue;
            }
            $cleanDesc = EraporTujuanPembelajaran::normalizeDeskripsi($rawDesc);
            if ($cleanDesc === '') {
                continue;
            }

            $statusStr = strtolower(trim((string) ($row['C'] ?? 'aktif')));
            $isActive = !in_array($statusStr, ['nonaktif', 'tidak aktif', '0', 'false', 'tidak'], true);

            EraporTujuanPembelajaran::create([
                'lembaga_id'        => $lembaga->id,
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
                'tingkat'           => (int) $validated['tingkat'],
                'fase'              => $fase,
                'semester'          => $validated['semester'],
                'deskripsi'         => $cleanDesc,
                'is_active'         => $isActive,
                'created_by'        => $context['authUser']->id,
            ]);
            $imported++;
        }

        return redirect()->route('erapor.tp.index', [
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            'tingkat'           => $validated['tingkat'],
            'semester'          => $validated['semester'],
        ])->with('success', "{$imported} Tujuan Pembelajaran berhasil diimpor dari Excel.");
    }
}
