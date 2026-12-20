<?php

namespace App\Http\Controllers\Erapor;

use App\Http\Controllers\Controller;
use App\Models\EraporCatatanWali;
use App\Models\EraporMapelMapping;
use App\Models\EraporNilai;
use App\Models\EraporNilaiEkskul;
use App\Models\EraporPembelajaran;
use App\Models\EraporPeriode;
use App\Models\EraporRombelAnggota;
use App\Models\EraporTujuanPembelajaran;
use App\Services\EraporContextService;
use Illuminate\Http\Request;

class EraporDashboardController extends Controller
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

        $classrooms = $this->ctx->classroomsForLembaga($lembaga);
        $pembelajarans = EraporPembelajaran::with(['classroom', 'mataPelajaran', 'guru'])
            ->where('periode_id', $periode->id)
            ->where('tampil_di_rapor', true)
            ->get();

        $snapshotCount = EraporRombelAnggota::where('periode_id', $periode->id)->count();
        $mappingCount = EraporMapelMapping::where('lembaga_id', $lembaga->id)->count();
        $tpCount = EraporTujuanPembelajaran::where('lembaga_id', $lembaga->id)
            ->where('semester', $periode->semester)
            ->where('is_active', true)
            ->count();
        $nilaiCount = EraporNilai::where('periode_id', $periode->id)->whereNotNull('nilai_akhir')->count();
        $ekskulNilaiCount = EraporNilaiEkskul::where('periode_id', $periode->id)->whereNotNull('predikat')->count();
        $catatanCount = EraporCatatanWali::where('periode_id', $periode->id)->count();

        $waliAssignedCount = $classrooms->whereNotNull('wali_kelas_id')->count();

        // Checklist status persiapan e-Rapor (mirip Checklist Status Kerja di Panduan e-Rapor SMP v2025.2)
        $checklist = [
            [
                'label' => 'Identitas Sekolah & Kepala Sekolah',
                'done'  => filled($lembaga->kepala_sekolah_nama) && filled($lembaga->npsn),
                'info'  => filled($lembaga->kepala_sekolah_nama)
                    ? $lembaga->kepala_sekolah_nama . ($lembaga->npsn ? " (NPSN {$lembaga->npsn})" : '')
                    : 'Belum dilengkapi (NPSN & Kepala Sekolah)',
                'url'   => route('erapor.referensi.index', ['tab' => 'sekolah']),
            ],
            [
                'label' => 'Tanggal Rapor & Pengaturan Cetak',
                'done'  => filled($periode->tanggal_rapor) && filled($periode->tempat_rapor),
                'info'  => $periode->tanggal_rapor
                    ? ($periode->tempat_rapor . ', ' . $periode->tanggal_rapor->translatedFormat('d F Y'))
                    : 'Tanggal rapor belum diatur',
                'url'   => route('erapor.referensi.index', ['tab' => 'periode']),
            ],
            [
                'label' => 'Wali Kelas & Snapshot Anggota Rombel',
                'done'  => $classrooms->isNotEmpty() && $waliAssignedCount > 0 && $snapshotCount > 0,
                'info'  => "{$waliAssignedCount}/{$classrooms->count()} kelas ada wali kelas • {$snapshotCount} siswa tersnapshot",
                'url'   => route('erapor.referensi.index', ['tab' => 'rombel']),
            ],
            [
                'label' => 'Mapping Urutan & Kelompok Mapel Rapor',
                'done'  => $mappingCount > 0,
                'info'  => $mappingCount > 0 ? "{$mappingCount} mapping mapel terdaftar" : 'Belum diatur (memakai urutan standar)',
                'url'   => route('erapor.referensi.index', ['tab' => 'mapel']),
            ],
            [
                'label' => 'Data Pembelajaran (Kelas + Mapel + Guru)',
                'done'  => $pembelajarans->isNotEmpty(),
                'info'  => $pembelajarans->count() . ' pembelajaran aktif semester ini',
                'url'   => route('erapor.referensi.index', ['tab' => 'pembelajaran']),
            ],
            [
                'label' => 'Tujuan Pembelajaran (TP)',
                'done'  => $tpCount > 0,
                'info'  => $tpCount . ' TP aktif pada semester ' . $periode->semester,
                'url'   => route('erapor.tp.index'),
            ],
            [
                'label' => 'Input Nilai Rapor & Deskripsi',
                'done'  => $nilaiCount > 0,
                'info'  => $nilaiCount . ' entri nilai rapor tersimpan',
                'url'   => route('erapor.nilai.index'),
            ],
            [
                'label' => 'Kelengkapan Wali Kelas & Ekstrakurikuler',
                'done'  => $catatanCount > 0,
                'info'  => "{$catatanCount} catatan/absensi siswa • {$ekskulNilaiCount} nilai ekskul",
                'url'   => route('erapor.wali-kelas.index'),
            ],
        ];

        $doneCount = collect($checklist)->where('done', true)->count();
        $progressPercent = count($checklist) > 0 ? (int) round(($doneCount / count($checklist)) * 100) : 0;

        // Ringkasan Progres Penilaian per Kelas
        $nilaiCountsByPembelajaran = EraporNilai::where('periode_id', $periode->id)
            ->whereNotNull('nilai_akhir')
            ->selectRaw('pembelajaran_id, COUNT(*) as total')
            ->groupBy('pembelajaran_id')
            ->pluck('total', 'pembelajaran_id');

        $catatanCountsByClassroom = EraporCatatanWali::where('periode_id', $periode->id)
            ->selectRaw('classroom_id, COUNT(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        $classProgress = [];
        foreach ($classrooms as $cls) {
            $students = $this->ctx->studentsForClassroom($periode, $cls);
            $studentCount = $students->count();
            $clsPbs = $pembelajarans->where('classroom_id', $cls->id);
            $pbTotal = $clsPbs->count();
            $pbComplete = 0;

            foreach ($clsPbs as $pb) {
                $filled = (int) ($nilaiCountsByPembelajaran[$pb->id] ?? 0);
                if ($studentCount > 0 && $filled >= $studentCount) {
                    $pbComplete++;
                }
            }

            $catatanFilled = (int) ($catatanCountsByClassroom[$cls->id] ?? 0);

            $classProgress[] = [
                'classroom'      => $cls,
                'student_count'  => $studentCount,
                'pb_total'       => $pbTotal,
                'pb_complete'    => $pbComplete,
                'catatan_filled' => $catatanFilled,
                'percent'        => $pbTotal > 0 ? (int) round(($pbComplete / $pbTotal) * 100) : 0,
            ];
        }

        // Info tugas guru login saat ini
        $myPembelajaransCount = $pembelajarans->where('guru_id', $authUser->id)->count();
        $myWaliClasses = $classrooms->where('wali_kelas_id', $authUser->id)->values();

        return view('erapor.index', array_merge($context, [
            'checklist'            => $checklist,
            'progressPercent'      => $progressPercent,
            'doneCount'            => $doneCount,
            'classProgress'        => $classProgress,
            'stats'                => [
                'kelas'         => $classrooms->count(),
                'pembelajaran'  => $pembelajarans->count(),
                'tp'            => $tpCount,
                'nilai'         => $nilaiCount,
                'ekskul_nilai'  => $ekskulNilaiCount,
                'catatan_wali'  => $catatanCount,
            ],
            'myPembelajaransCount' => $myPembelajaransCount,
            'myWaliClasses'        => $myWaliClasses,
            'isAdmin'              => $isAdmin,
        ]));
    }

    public function switchPeriode(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        $lembaga = $context['lembaga'];

        $validated = $request->validate([
            'periode_id' => 'required|integer|exists:erapor_periodes,id',
        ]);

        $target = EraporPeriode::where('lembaga_id', $lembaga->id)
            ->whereKey($validated['periode_id'])
            ->firstOrFail();

        session(['erapor_periode_' . $lembaga->id => $target->id]);

        return redirect()->back()->with('success', 'Konteks semester e-Rapor diganti ke ' . $target->label . '.');
    }

    public function toggleInputAccess(Request $request)
    {
        $context = $this->ctx->resolveContext($request);
        if (!$context['isAdminErapor']) {
            abort(403, 'Hanya Admin e-Rapor yang dapat membuka atau menutup akses input nilai.');
        }

        $periode = $context['periode'];
        $periode->update([
            'is_input_open' => !$periode->is_input_open,
        ]);

        $statusLabel = $periode->is_input_open ? 'DIBUKA' : 'DITUTUP';

        return redirect()->back()->with('success', "Akses input nilai semester {$periode->label} berhasil {$statusLabel}.");
    }
}
