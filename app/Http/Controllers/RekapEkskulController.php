<?php

namespace App\Http\Controllers;

use App\Models\Ekstrakurikuler;
use App\Models\JurnalEkskul;
use App\Models\JurnalEkskulAbsensi;
use App\Models\Lembaga;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekapEkskulController extends Controller
{
    /**
     * Halaman Rekap Absensi & Jurnal Ekstrakurikuler
     */
    public function index(Request $request)
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if (!$authUser->isYayasan() && !$authUser->canDo('rekap_ekskul', 'view') && !$authUser->canDo('rekap_absensi', 'view') && !$authUser->canDo('sekolah', 'view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka Rekap Ekstrakurikuler.');
        }

        $isYayasan = $authUser->isYayasan();
        $scopedFormal = Lembaga::activeScopedFormal($authUser);

        // Lembaga sekolah formal dinamis (SMP, SMA, SD IT, RA, dll)
        if ($isYayasan) {
            $sekolahLembagas = Lembaga::formalOptions();
        } elseif ($scopedFormal) {
            $sekolahLembagas = collect([$scopedFormal]);
        } else {
            $sekolahLembagas = $authUser->accessibleLembagas()
                ->filter(fn (Lembaga $l) => $l->isFormalSchool())
                ->values();
        }

        $selectedLembaga = null;
        if ($isYayasan) {
            $reqKode = trim((string) $request->get('lembaga', ''));
            if ($reqKode !== '') {
                $resolved = Lembaga::resolveByKode($reqKode);
                if ($resolved) {
                    $selectedLembaga = $sekolahLembagas->firstWhere('id', $resolved->id);
                }
            }
            if (!$selectedLembaga && $scopedFormal) {
                $selectedLembaga = $sekolahLembagas->firstWhere('id', $scopedFormal->id);
            }
            if (!$selectedLembaga) {
                $selectedLembaga = $sekolahLembagas->firstWhere('kode', 'smp') ?: $sekolahLembagas->first();
            }
        } else {
            $selectedLembaga = $scopedFormal
                ?: ($sekolahLembagas->firstWhere('id', $authUser->primary_lembaga_id) ?: $sekolahLembagas->first());
        }

        if (!$selectedLembaga) {
            abort(403, 'Anda tidak memiliki akses ke lembaga sekolah formal.');
        }

        $kodeLembaga = strtolower($selectedLembaga->kode);
        $jenjang = $selectedLembaga->jenjang_key;
        $aliasesLower = array_map('strtolower', Lembaga::jenjangAliasesForRoom($selectedLembaga->kode));

        // Ambil daftar ekskul khusus lembaga terpilih
        $ekskuls = Ekstrakurikuler::where(function ($q) use ($selectedLembaga, $aliasesLower) {
                $q->where('lembaga_id', $selectedLembaga->id)
                  ->orWhere('jenjang', 'ALL');
                if (!empty($aliasesLower)) {
                    $q->orWhereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(jenjang))'), $aliasesLower);
                }
            })
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', true);
            })
            ->orderByDesc('is_wajib')
            ->orderBy('nama_ekskul')
            ->get();

        // Fallback lintas sekolah HANYA untuk Yayasan di room global
        if ($ekskuls->isEmpty() && $isYayasan && !$scopedFormal && !$request->filled('lembaga')) {
            $fallbackEkskuls = Ekstrakurikuler::where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', true);
                })
                ->orderByDesc('is_wajib')
                ->orderBy('nama_ekskul')
                ->get();
            if ($fallbackEkskuls->isNotEmpty()) {
                $firstMatch = $fallbackEkskuls->first(fn ($e) => $e->lembaga_id && $sekolahLembagas->contains('id', $e->lembaga_id));
                if ($firstMatch) {
                    $selectedLembaga = $sekolahLembagas->firstWhere('id', $firstMatch->lembaga_id);
                    $kodeLembaga = strtolower($selectedLembaga->kode);
                    $jenjang = $selectedLembaga->jenjang_key;
                    $aliasesLower = array_map('strtolower', Lembaga::jenjangAliasesForRoom($selectedLembaga->kode));
                    $ekskuls = $fallbackEkskuls->filter(fn ($e) => $e->lembaga_id == $selectedLembaga->id || $e->jenjang === 'ALL' || in_array(strtolower(trim((string) $e->jenjang)), $aliasesLower, true))->values();
                } else {
                    $ekskuls = $fallbackEkskuls;
                }
            }
        }

        $selectedEkskulId = $request->get('ekskul_id');
        $selectedEkskul = null;
        if ($selectedEkskulId) {
            $selectedEkskul = $ekskuls->firstWhere('id', $selectedEkskulId);
        }
        if (!$selectedEkskul && $ekskuls->isNotEmpty()) {
            $selectedEkskul = $ekskuls->first();
        }

        // Filter Periode: default Harian (hari ini); bila bulan/tahun dikirim eksplisit tanpa rentang -> Bulanan
        $tz = config('app.timezone') ?: 'Asia/Jakarta';
        $todayStr = Carbon::now($tz)->toDateString();

        $rentangInput = strtolower(trim((string) $request->get('rentang', '')));
        if (in_array($rentangInput, ['harian', 'mingguan', 'bulanan'], true)) {
            $rentang = $rentangInput;
        } elseif ($request->has('bulan') || $request->filled('tahun')) {
            $rentang = 'bulanan';
        } else {
            $rentang = 'harian';
        }

        $tanggal = trim((string) $request->get('tanggal', ''));
        if ($tanggal === '') {
            $tanggal = $todayStr;
        }
        try {
            $anchorDate = Carbon::parse($tanggal, $tz);
        } catch (\Throwable $e) {
            $anchorDate = Carbon::now($tz);
        }
        $tanggal = $anchorDate->toDateString();

        $bulan = $request->has('bulan')
            ? ($request->filled('bulan') ? (int) $request->get('bulan') : null)
            : (int) $anchorDate->month;
        $tahun = (int) $request->get('tahun', $anchorDate->year);

        if ($rentang === 'harian') {
            $startDate = (clone $anchorDate)->startOfDay();
            $endDate = (clone $anchorDate)->endOfDay();
            $periodeLabel = $startDate->locale('id')->isoFormat('dddd, D MMMM Y');
        } elseif ($rentang === 'mingguan') {
            $startDate = (clone $anchorDate)->startOfWeek(Carbon::MONDAY)->startOfDay();
            $endDate = (clone $anchorDate)->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $periodeLabel = $startDate->locale('id')->isoFormat('D MMM') . ' – ' . $endDate->locale('id')->isoFormat('D MMM Y');
        } else {
            $startDate = $bulan ? Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth() : null;
            $endDate = $startDate ? (clone $startDate)->endOfMonth() : null;
            $periodeLabel = $startDate
                ? $startDate->locale('id')->isoFormat('MMMM Y')
                : ('Semua Bulan ' . $tahun);
        }

        $jurnals = collect();
        $matriksSiswa = collect();
        $totalPertemuan = 0;
        $totalHadir = 0;
        $totalSakit = 0;
        $totalIzin  = 0;
        $totalAlpa  = 0;
        $persentaseKehadiran = 0;

        if ($selectedEkskul) {
            // Ambil seluruh jurnal pertemuan pada ekskul dan periode filter
            $jurnalQuery = JurnalEkskul::where('ekstrakurikuler_id', $selectedEkskul->id);
            if ($rentang === 'harian' || $rentang === 'mingguan') {
                $jurnalQuery->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()]);
            } else {
                if ($bulan) {
                    $jurnalQuery->whereMonth('tanggal', $bulan);
                }
                if ($tahun) {
                    $jurnalQuery->whereYear('tanggal', $tahun);
                }
            }

            $jurnals = $jurnalQuery->orderBy('tanggal', 'asc')->get();
            $totalPertemuan = $jurnals->count();

            // Ambil daftar seluruh siswa yang tergabung di ekskul ini (ekskul wajib otomatis seluruh siswa aktif lembaga)
            $anggotaSiswa = $selectedEkskul->resolvedSiswaQuery($selectedLembaga)
                ->with('pendaftaran')
                ->orderBy('kelas')
                ->orderBy('nama_lengkap')
                ->get();

            // Ambil seluruh data absensi pada jurnal-jurnal tersebut
            $jurnalIds = $jurnals->pluck('id')->all();
            $allAbsensis = JurnalEkskulAbsensi::whereIn('jurnal_ekskul_id', $jurnalIds)->get();

            $absensiMap = [];
            foreach ($allAbsensis as $ab) {
                $absensiMap[$ab->siswa_id][$ab->jurnal_ekskul_id] = [
                    'status'     => strtolower(trim((string) $ab->status)),
                    'keterangan' => trim((string) ($ab->keterangan ?? '')),
                ];
            }

            // Susun matriks & rincian per siswa
            foreach ($anggotaSiswa as $siswa) {
                $h = 0;
                $t = 0;
                $s = 0;
                $i = 0;
                $a = 0;
                $pertemuanStatus = [];
                $riwayat = [];

                foreach ($jurnals as $j) {
                    $rec = $absensiMap[$siswa->id][$j->id] ?? null;
                    $st = $rec['status'] ?? null;
                    $ket = $rec['keterangan'] ?? '';
                    $pertemuanStatus[$j->id] = $st;

                    $code = '-';
                    $stLabel = 'Belum Diabsen';
                    if ($st === 'hadir') {
                        $h++;
                        $code = 'H';
                        $stLabel = 'Hadir';
                    } elseif ($st === 'terlambat') {
                        $t++;
                        $code = 'T';
                        $stLabel = 'Terlambat';
                    } elseif ($st === 'sakit') {
                        $s++;
                        $code = 'S';
                        $stLabel = 'Sakit';
                    } elseif ($st === 'izin') {
                        $i++;
                        $code = 'I';
                        $stLabel = 'Izin';
                    } elseif ($st === 'alpa') {
                        $a++;
                        $code = 'A';
                        $stLabel = 'Alfa';
                    }

                    $riwayat[] = [
                        'tanggal'    => Carbon::parse($j->tanggal)->locale('id')->isoFormat('dddd, D MMM Y'),
                        'materi'     => trim((string) ($j->materi ?: 'Pertemuan Ekstrakurikuler')),
                        'code'       => $code,
                        'status'     => $stLabel,
                        'keterangan' => $ket,
                    ];
                }

                $totalHadir += $h;
                $totalSakit += $s;
                $totalIzin  += $i;
                $totalAlpa  += $a;

                $persen = $totalPertemuan > 0 ? round(($h / $totalPertemuan) * 100, 1) : 0;

                $matriksSiswa->push([
                    'id'               => $siswa->id,
                    'nisn'             => $siswa->pendaftaran?->nisn ?: ($siswa->nisn ?: '-'),
                    'nama'             => $siswa->nama_lengkap,
                    'kelas'            => $siswa->kelas ?? '-',
                    'pertemuan'        => $pertemuanStatus,
                    'riwayat'          => $riwayat,
                    'total_h'          => $h,
                    'total_t'          => $t,
                    'total_s'          => $s,
                    'total_i'          => $i,
                    'total_izin_sakit' => $i + $s,
                    'total_a'          => $a,
                    'persen_hadir'     => $persen,
                ]);
            }

            $totalAllAttendance = $totalHadir + $totalSakit + $totalIzin + $totalAlpa;
            if ($totalAllAttendance > 0) {
                $persentaseKehadiran = round(($totalHadir / $totalAllAttendance) * 100, 1);
            }
        }

        return view('rekap-absensi.ekskul', compact(
            'selectedLembaga',
            'kodeLembaga',
            'isYayasan',
            'sekolahLembagas',
            'jenjang',
            'ekskuls',
            'selectedEkskul',
            'jurnals',
            'matriksSiswa',
            'totalPertemuan',
            'totalHadir',
            'totalSakit',
            'totalIzin',
            'totalAlpa',
            'persentaseKehadiran',
            'rentang',
            'tanggal',
            'periodeLabel',
            'bulan',
            'tahun'
        ));
    }
}

