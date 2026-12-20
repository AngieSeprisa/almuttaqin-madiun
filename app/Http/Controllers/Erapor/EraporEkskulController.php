<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\EraporNilaiEkskul;
use App\Services\EraporContextService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EraporEkskulController extends Controller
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

        $ekskulQuery = Ekstrakurikuler::with('pembina')
            ->where('is_active', true)
            ->where(function ($q) use ($lembaga) {
                $q->where('lembaga_id', $lembaga->id)
                  ->orWhereRaw("UPPER(COALESCE(jenjang, '')) = 'ALL'");
            });

        $waliClasses = $this->ctx->waliClassroomsForUser($authUser, $lembaga);
        $isWaliKelas = !$isAdmin && $waliClasses->isNotEmpty();

        // Pembina hanya melihat ekskul binaannya, kecuali Admin atau Wali Kelas
        if (!$isAdmin && !$isWaliKelas) {
            $ekskulQuery->where('pembina_id', $authUser->id);
        }

        $ekskuls = $ekskulQuery->orderByDesc('is_wajib')->orderBy('nama_ekskul')->get();

        $selectedEkskul = null;
        if ($request->filled('ekstrakurikuler_id')) {
            $selectedEkskul = $ekskuls->firstWhere('id', (int) $request->input('ekstrakurikuler_id'));
        }
        if (!$selectedEkskul) {
            $selectedEkskul = $ekskuls->first();
        }

        $classrooms = $this->ctx->classroomsForLembaga($lembaga);
        $filterKelas = trim((string) $request->get('kelas', ''));

        $members = collect();
        $nilaiMap = collect();

        if ($selectedEkskul) {
            $memberQuery = $selectedEkskul->resolvedSiswaQuery($lembaga)
                ->with('pendaftaran');

            if ($filterKelas !== '') {
                $memberQuery->where('siswas.kelas', $filterKelas);
            } elseif ($isWaliKelas && (int) $selectedEkskul->pembina_id !== (int) $authUser->id) {
                // Jika user bukan pembina ekskul ini tapi Wali Kelas, tampilkan hanya siswa di kelas binaannya
                $waliClassNames = $waliClasses->pluck('nama_kelas')->all();
                $memberQuery->whereIn('siswas.kelas', $waliClassNames);
            }

            $members = $memberQuery->orderBy('siswas.kelas')->orderBy('siswas.nama_lengkap')->get();

            $nilaiMap = EraporNilaiEkskul::where('periode_id', $periode->id)
                ->where('ekstrakurikuler_id', $selectedEkskul->id)
                ->get()
                ->keyBy('siswa_id');
        }

        $canEdit = $isAdmin || $periode->is_input_open;

        return view('erapor.ekskul', array_merge($context, [
            'ekskuls'        => $ekskuls,
            'selectedEkskul' => $selectedEkskul,
            'classrooms'     => $classrooms,
            'filterKelas'    => $filterKelas,
            'members'        => $members,
            'nilaiMap'       => $nilaiMap,
            'canEdit'        => $canEdit,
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
            'ekstrakurikuler_id' => 'required|exists:ekstrakurikulers,id',
            'rows'               => 'required|array',
        ]);

        $ekskul = Ekstrakurikuler::where(function ($q) use ($context) {
            $q->where('lembaga_id', $context['lembaga']->id)
              ->orWhere(function ($sub) use ($context) {
                  $sub->whereNull('lembaga_id')
                      ->whereRaw("UPPER(TRIM(COALESCE(jenjang, ''))) IN (?, 'ALL')", [strtoupper($context['lembaga']->kode)]);
              });
        })->whereKey($validated['ekstrakurikuler_id'])->firstOrFail();

        $isPembina = (int) $ekskul->pembina_id === (int) $authUser->id;
        $hasWaliClass = !$isAdmin && !$isPembina
            && \App\Models\Classroom::where('lembaga_id', $context['lembaga']->id)
                ->where('wali_kelas_id', $authUser->id)
                ->exists();
        if (!$isAdmin && !$isPembina && !$hasWaliClass) {
            abort(403, 'Anda tidak memiliki izin mengisi nilai ekstrakurikuler ini.');
        }

        $allowedSiswaIds = $ekskul->resolvedSiswaQuery($context['lembaga'])->pluck('siswas.id')->flip();
        $saved = 0;

        foreach ($validated['rows'] as $siswaId => $row) {
            $siswaId = (int) $siswaId;
            if (!$allowedSiswaIds->has($siswaId)) {
                continue;
            }
            $predikat = trim((string) ($row['predikat'] ?? ''));
            $deskripsi = trim((string) ($row['deskripsi'] ?? ''));

            if ($predikat === '' && $deskripsi === '') {
                continue;
            }
            if ($predikat !== '' && !in_array($predikat, EraporNilaiEkskul::PREDIKAT_OPTIONS, true)) {
                $predikat = 'Baik';
            }

            EraporNilaiEkskul::updateOrCreate(
                [
                    'periode_id'         => $periode->id,
                    'ekstrakurikuler_id' => $ekskul->id,
                    'siswa_id'           => $siswaId,
                ],
                [
                    'predikat'   => $predikat ?: null,
                    'deskripsi'  => $deskripsi ?: null,
                    'updated_by' => $authUser->id,
                ]
            );
            $saved++;
        }

        $redirectParams = [
            'lembaga_id'         => $context['lembaga']->id,
            'ekstrakurikuler_id' => $ekskul->id,
        ];
        if ($request->filled('kelas')) {
            $redirectParams['kelas'] = trim((string) $request->input('kelas'));
        }

        return redirect()->route('erapor.ekskul.index', $redirectParams)
            ->with('success', "Nilai ekstrakurikuler {$ekskul->nama_ekskul} untuk {$saved} siswa berhasil disimpan.");
    }

    public function destroy(Request $request, EraporNilaiEkskul $nilaiEkskul)
    {
        $context = $this->ctx->resolveContext($request);
        if ((int) $nilaiEkskul->periode_id !== (int) $context['periode']->id) {
            abort(403);
        }
        $authUser = $context['authUser'] ?? auth()->user();
        $isAdmin = $context['isAdminErapor'];
        if (!$isAdmin && !$context['periode']->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai sedang ditutup.');
        }
        $ekskul = $nilaiEkskul->ekstrakurikuler;
        $isPembina = $ekskul && (int) $ekskul->pembina_id === (int) $authUser->id;
        $isWali = !$isAdmin && !$isPembina && \App\Models\Classroom::where('lembaga_id', $context['lembaga']->id)
            ->where('wali_kelas_id', $authUser->id)
            ->exists();
        if (!$isAdmin && !$isPembina && !$isWali) {
            abort(403, 'Anda tidak memiliki izin menghapus nilai ekstrakurikuler ini.');
        }

        $ekskulId = $nilaiEkskul->ekstrakurikuler_id;
        $nilaiEkskul->delete();

        $redirectParams = [
            'lembaga_id'         => $context['lembaga']->id,
            'ekstrakurikuler_id' => $ekskulId,
        ];
        if ($request->filled('kelas')) {
            $redirectParams['kelas'] = trim((string) $request->input('kelas'));
        }

        return redirect()->route('erapor.ekskul.index', $redirectParams)
            ->with('success', 'Nilai ekstrakurikuler siswa berhasil dihapus.');
    }

    public function downloadTemplate(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $periode = $context['periode'];
        $ekskul = Ekstrakurikuler::where(function ($q) use ($context) {
            $q->where('lembaga_id', $context['lembaga']->id)
              ->orWhere(function ($sub) use ($context) {
                  $sub->whereNull('lembaga_id')
                      ->whereRaw("UPPER(TRIM(COALESCE(jenjang, ''))) IN (?, 'ALL')", [strtoupper($context['lembaga']->kode)]);
              });
        })->whereKey((int) $request->input('ekstrakurikuler_id'))->firstOrFail();

        $memberQuery = $ekskul->resolvedSiswaQuery($context['lembaga'])
            ->with('pendaftaran');
        if ($request->filled('kelas')) {
            $memberQuery->where('siswas.kelas', trim((string) $request->input('kelas')));
        }
        $members = $memberQuery
            ->orderBy('siswas.kelas')
            ->orderBy('siswas.nama_lengkap')
            ->get();

        $nilaiMap = EraporNilaiEkskul::where('periode_id', $periode->id)
            ->where('ekstrakurikuler_id', $ekskul->id)
            ->get()
            ->keyBy('siswa_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai Ekskul');

        $sheet->setCellValue('A1', 'FORMAT INPUT NILAI EKSTRAKURIKULER: ' . strtoupper($ekskul->nama_ekskul));
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->setCellValue('A2', 'Predikat: Sangat Baik / Baik / Cukup / Kurang | Semester: ' . $periode->label);
        $sheet->mergeCells('A2:G2');

        $headers = ['No', 'ID Siswa', 'NISN', 'Nama Siswa', 'Kelas', 'Predikat', 'Keterangan / Deskripsi'];
        foreach ($headers as $idx => $h) {
            $col = chr(65 + $idx);
            $sheet->setCellValue("{$col}4", $h);
        }
        $sheet->getStyle('A4:G4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD97706']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $r = 5;
        foreach ($members as $i => $m) {
            $ex = $nilaiMap->get($m->id);
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->setCellValue("B{$r}", $m->id);
            $sheet->setCellValueExplicit("C{$r}", (string) ($m->nisn ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("D{$r}", $m->nama_lengkap);
            $sheet->setCellValue("E{$r}", $m->kelas);
            $sheet->setCellValue("F{$r}", $ex?->predikat ?? '');
            $sheet->setCellValue("G{$r}", $ex?->deskripsi ?? '');
            $r++;
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('G')->setWidth(55);

        $fileName = 'format-ekskul-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($ekskul->nama_ekskul)) . '.xlsx';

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
        if (!$context['isAdminErapor'] && !$periode->is_input_open) {
            return redirect()->back()->with('error', 'Akses input nilai semester ini sedang ditutup.');
        }

        $validated = $request->validate([
            'ekstrakurikuler_id' => 'required|exists:ekstrakurikulers,id',
            'file'               => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $ekskul = Ekstrakurikuler::where(function ($q) use ($context) {
            $q->where('lembaga_id', $context['lembaga']->id)
              ->orWhere(function ($sub) use ($context) {
                  $sub->whereNull('lembaga_id')
                      ->whereRaw("UPPER(TRIM(COALESCE(jenjang, ''))) IN (?, 'ALL')", [strtoupper($context['lembaga']->kode)]);
              });
        })->whereKey($validated['ekstrakurikuler_id'])->firstOrFail();

        $authUser = $context['authUser'] ?? auth()->user();
        $isAdmin = $context['isAdminErapor'];
        $isPembina = (int) $ekskul->pembina_id === (int) $authUser->id;
        $isWali = !$isAdmin && !$isPembina && \App\Models\Classroom::where('lembaga_id', $context['lembaga']->id)
            ->where('wali_kelas_id', $authUser->id)
            ->exists();
        if (!$isAdmin && !$isPembina && !$isWali) {
            abort(403, 'Anda tidak memiliki izin mengimpor nilai ekstrakurikuler ini.');
        }

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'File Excel tidak dapat dibaca: ' . $e->getMessage());
        }

        $members = $ekskul->resolvedSiswaQuery($context['lembaga'])->with('pendaftaran')->get();
        $byId = $members->keyBy('id');
        $byNisn = [];
        $byNama = [];
        foreach ($members as $m) {
            $nisn = trim((string) ($m->nisn ?? ''));
            if ($nisn !== '') {
                $byNisn[$nisn] = $m;
            }
            $namaKey = mb_strtolower(trim((string) ($m->nama_lengkap ?? '')));
            if ($namaKey !== '') {
                $byNama[$namaKey] = $m;
            }
        }
        $imported = 0;

        for ($i = 4; $i < count($rows); $i++) {
            $row = $rows[$i];
            $idCell = (int) ($row[1] ?? 0);
            $nisnCell = trim((string) ($row[2] ?? ''));
            $namaCell = mb_strtolower(trim((string) ($row[3] ?? '')));

            $member = $byId->get($idCell)
                ?? ($nisnCell !== '' ? ($byNisn[$nisnCell] ?? null) : null)
                ?? ($namaCell !== '' ? ($byNama[$namaCell] ?? null) : null);

            if (!$member) {
                continue;
            }

            $predikatRaw = trim((string) ($row[5] ?? ''));
            $deskripsi = trim((string) ($row[6] ?? ''));
            if ($predikatRaw === '' && $deskripsi === '') {
                continue;
            }

            $predikatNorm = $this->normalizePredikat($predikatRaw);

            EraporNilaiEkskul::updateOrCreate(
                [
                    'periode_id'         => $periode->id,
                    'ekstrakurikuler_id' => $ekskul->id,
                    'siswa_id'           => $member->id,
                ],
                [
                    'predikat'   => $predikatNorm,
                    'deskripsi'  => $deskripsi !== '' ? mb_substr($deskripsi, 0, 1500) : null,
                    'updated_by' => $context['authUser']->id,
                ]
            );
            $imported++;
        }

        $redirectParams = [
            'lembaga_id'         => $context['lembaga']->id,
            'ekstrakurikuler_id' => $ekskul->id,
        ];
        if ($request->filled('kelas')) {
            $redirectParams['kelas'] = trim((string) $request->input('kelas'));
        }

        return redirect()->route('erapor.ekskul.index', $redirectParams)
            ->with('success', "{$imported} nilai ekstrakurikuler berhasil diimpor dari Excel.");
    }

    protected function normalizePredikat(string $raw): ?string
    {
        $val = mb_strtolower(trim($raw));
        if ($val === '') {
            return null;
        }
        if ($val === 'sb' || $val === 'a' || str_contains($val, 'sangat baik') || str_contains($val, 'sangat')) {
            return 'Sangat Baik';
        }
        if ($val === 'c' || str_contains($val, 'cukup')) {
            return 'Cukup';
        }
        if ($val === 'k' || $val === 'd' || str_contains($val, 'kurang')) {
            return 'Kurang';
        }
        if ($val === 'b' || str_contains($val, 'baik')) {
            return 'Baik';
        }

        return 'Baik';
    }
}
