<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Jurnal;
use App\Models\JurnalAbsensi;
use App\Models\Lembaga;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TimeSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SekolahController extends Controller
{
    /**
     * Dapatkan semua variasi penulisan nama kelas yang ekuivalen (Romawi, Angka, dengan/tanpa spasi, atau prefix 'Kelas')
     */
    public static function getEquivalentClassNames(?string $namaKelas): array
    {
        if (!$namaKelas) {
            return [];
        }

        $raw = trim($namaKelas);
        $clean = trim(str_ireplace('kelas', '', $raw));

        $variants = [
            $raw,
            $clean,
            'Kelas ' . $clean,
            str_replace(' ', '', $clean),
        ];

        // Format Romawi
        $roman = PlottingKelasController::toRomanDisplay($clean);
        $cleanRoman = trim(str_ireplace('kelas', '', $roman));
        $variants[] = $roman;
        $variants[] = $cleanRoman;
        $variants[] = 'Kelas ' . $cleanRoman;
        $variants[] = str_replace(' ', '', $cleanRoman);

        // Format Angka Arab (7, 8, 9, 10, 11, 12)
        $map = [
            'VIII' => '8', 'VII' => '7', 'XII' => '12',
            'XI' => '11', 'IX' => '9', 'X' => '10',
        ];
        $arabic = preg_replace_callback('/(VIII|VII|XII|XI|IX|X)/i', fn($m) => $map[strtoupper($m[1])] ?? $m[1], $cleanRoman);
        $cleanArabic = trim(str_ireplace('kelas', '', $arabic));
        $variants[] = $arabic;
        $variants[] = $cleanArabic;
        $variants[] = 'Kelas ' . $cleanArabic;
        $variants[] = str_replace(' ', '', $cleanArabic);

        // Cek juga dari data yang tersimpan nyata di database siswas & jurnals
        try {
            $dbClasses = DB::table('siswas')
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->distinct()
                ->pluck('kelas');

            foreach ($dbClasses as $dbc) {
                if (PlottingKelasController::isSameClass($dbc, $namaKelas)) {
                    $variants[] = $dbc;
                }
            }

            $jurnalClasses = DB::table('jurnals')
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->distinct()
                ->pluck('kelas');

            foreach ($jurnalClasses as $jc) {
                if (PlottingKelasController::isSameClass($jc, $namaKelas)) {
                    $variants[] = $jc;
                }
            }
        } catch (\Throwable $e) {
        }

        return array_values(array_unique(array_filter($variants)));
    }

    /**
     * Daftar kelas berdasarkan jenjang (sinkron dengan tabel classrooms & siswas yang aktif, fallback kelas standar)
     */
    public static function daftarKelas(?string $activeRoom = null): array
    {
        $scoped = Lembaga::activeScopedFormal(auth()->user(), $activeRoom);
        $room = strtolower(trim((string) ($scoped?->kode ?? $activeRoom ?? session('active_lembaga', ''))));
        $isGlobal = Lembaga::isGlobalRoom($room);
        $classes = [];

        // 1. Ambil dari master ruang kelas (Classroom)
        try {
            $query = Classroom::query()->where('is_active', true);
            if ($scoped) {
                $query->forJenjang($scoped->kode);
            } elseif (!$isGlobal) {
                $query->forJenjang($room);
            }
            $classes = $query->orderBy('urutan')->orderBy('nama_kelas')->pluck('nama_kelas')->toArray();
        } catch (\Throwable $e) {
            $classes = [];
        }

        // 2. Ambil juga dari kelas yang sudah ditempati siswa aktif non-reguler
        try {
            $siswaQuery = Siswa::where('status', 'aktif')
                ->whereNotNull('kelas')
                ->where('kelas', '!=', '')
                ->where('kelas', '!=', '-')
                ->whereRaw('LOWER(jenjang) != ?', ['reguler']);

            if ($scoped) {
                $siswaQuery->forLembaga($scoped->kode);
            } elseif (!$isGlobal) {
                $siswaQuery->forLembaga($room);
            }
            $siswaClasses = $siswaQuery->distinct()->pluck('kelas')->toArray();
            foreach ($siswaClasses as $sc) {
                $exists = false;
                foreach ($classes as $c) {
                    if (PlottingKelasController::isSameClass($c, $sc)) {
                        $exists = true;
                        break;
                    }
                }
                if (!$exists) {
                    $classes[] = $sc;
                }
            }
        } catch (\Throwable $e) {
        }

        // 3. Fallback kelas standar sesuai lembaga (TIDAK menyuntikkan kelas SMP/SMA ke SD IT / RA)
        $smpStandar = ['VII A', 'VII B', 'VIII A', 'VIII B', 'IX A', 'IX B'];
        $smaStandar = ['X A', 'X B', 'XI A', 'XI B', 'XII A', 'XII B'];
        $sditStandar = ['1 A', '2 A', '3 A', '4 A', '5 A', '6 A'];
        $raStandar = ['RA A', 'RA B'];

        if (!$isGlobal) {
            $standardPool = match (true) {
                $room === 'smp' => $smpStandar,
                $room === 'sma' => $smaStandar,
                in_array($room, ['sdit', 'sd'], true) => $sditStandar,
                in_array($room, ['ra', 'tk'], true) => $raStandar,
                default => [],
            };

            if (empty($classes)) {
                return $standardPool;
            }

            foreach ($standardPool as $std) {
                $matched = false;
                foreach ($classes as $c) {
                    if (PlottingKelasController::isSameClass($c, $std)) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    $classes[] = $std;
                }
            }

            return array_values(array_unique($classes));
        }

        if (empty($classes)) {
            return array_merge($smpStandar, $smaStandar);
        }

        foreach (array_merge($smpStandar, $smaStandar) as $std) {
            $matched = false;
            foreach ($classes as $c) {
                if (PlottingKelasController::isSameClass($c, $std)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                $classes[] = $std;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * Hitung semester & tahun pelajaran otomatis berdasarkan tanggal
     */
    public static function hitungPeriodeAkademik(?string $tanggal = null): array
    {
        $date = $tanggal ? Carbon::parse($tanggal) : Carbon::today();
        $month = (int) $date->format('n');
        $year = (int) $date->format('Y');

        $hariList = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];

        $hari = $hariList[$date->format('l')] ?? $date->translatedFormat('l');

        if ($month >= 7) {
            $semester = 'Semester Ganjil';
            $tahunPelajaran = $year . '/' . ($year + 1);
        } else {
            $semester = 'Semester Genap';
            $tahunPelajaran = ($year - 1) . '/' . $year;
        }

        return [
            'hari'            => $hari,
            'tanggal'         => $date->format('Y-m-d'),
            'semester'        => $semester,
            'tahun_pelajaran' => $tahunPelajaran,
        ];
    }

    /**
     * Submenu 1: Form Input Jurnal Pembelajaran
     */
    public function jurnal(Request $request)
    {
        $authUser = auth()->user();
        $requestedRoom = $request->filled('lembaga') ? (string) $request->get('lembaga') : null;

        // Non-Yayasan tidak bisa menerobos room lembaga lain melalui ?lembaga=...
        if ($authUser && !$authUser->isYayasan()) {
            $effectiveRoom = ($requestedRoom && $authUser->hasAccessToLembaga($requestedRoom))
                ? $requestedRoom
                : session('active_lembaga');
            $targetLembaga = Lembaga::activeScopedFormal($authUser, $effectiveRoom);
        } else {
            $targetLembaga = Lembaga::activeScopedFormal($authUser, $requestedRoom ?? session('active_lembaga'));
        }

        $activeRoom = $targetLembaga
            ? $targetLembaga->kode
            : (session('active_lembaga') ?: $authUser?->currentLembaga()?->kode);

        $periode = self::hitungPeriodeAkademik();
        $kelasList = self::daftarKelas($activeRoom);

        // Ambil seluruh lembaga formal aktif secara dinamis (SMP, SMA, SD IT, RA, dll)
        $sekolahLembagas = Lembaga::formalOptions();

        if (!$targetLembaga && $authUser && $authUser->primary_lembaga_id) {
            $primaryMatch = $sekolahLembagas->firstWhere('id', $authUser->primary_lembaga_id);
            if ($primaryMatch) {
                $targetLembaga = $primaryMatch;
            }
        }

        // Ambil daftar guru resmi yang terdaftar di menu Guru Sekolah sesuai lembaga aktif
        $guruQuery = User::with(['primaryLembaga', 'lembagas'])
            ->where(function ($q) {
                $q->whereNull('is_active')->orWhere('is_active', true);
            })
            ->where(function ($q) {
                $q->where('is_guru_sekolah', true)
                  ->orWhere('mapel_status', 'disetujui');
            })
            ->where('mapel_status', '!=', 'ditolak');

        if ($targetLembaga) {
            $guruQuery->forLembagaModel($targetLembaga);
        } elseif ($sekolahLembagas->isNotEmpty()) {
            $sekolahIds = $sekolahLembagas->pluck('id')->all();
            $guruQuery->where(function ($q) use ($sekolahIds) {
                $q->whereIn('primary_lembaga_id', $sekolahIds)
                  ->orWhereHas('lembagas', function ($l) use ($sekolahIds) {
                      $l->whereIn('lembagas.id', $sekolahIds);
                  });
            });
        }

        $gurus = $guruQuery->orderBy('name')->get();

        // Ambil siswa aktif non-reguler yang memiliki kelas, strictly discope ke room lembaga aktif
        $siswaQuery = Siswa::where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', 'aktif')
                  ->orWhere('status', 'Aktif');
            })
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->where('kelas', '!=', '-')
            ->where(function ($q) {
                $q->whereNull('jenjang')
                  ->orWhereRaw('LOWER(jenjang) != ?', ['reguler']);
            });

        if ($targetLembaga) {
            $siswaQuery->forLembaga($targetLembaga->kode);
        } elseif ($activeRoom) {
            $siswaQuery->forLembaga($activeRoom);
        }

        $siswas = $siswaQuery->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'kelas', 'jenjang']);

        $siswasByKelas = [];
        foreach ($kelasList as $k) {
            $matched = $siswas->filter(function ($s) use ($k) {
                return PlottingKelasController::isSameClass($s->kelas, $k);
            })->values();

            // Store by original list key
            $siswasByKelas[$k] = $matched;

            // Store by all possible aliases
            $cleanK = trim(str_ireplace('kelas', '', $k));
            $siswasByKelas[$cleanK] = $matched;

            $roman = PlottingKelasController::toRomanDisplay($cleanK);
            $siswasByKelas[$roman] = $matched;
            $siswasByKelas['Kelas ' . $roman] = $matched;
            $siswasByKelas[str_replace(' ', '', $roman)] = $matched;

            $mapArab = [
                'VII' => '7', 'VIII' => '8', 'IX' => '9',
                'X' => '10', 'XI' => '11', 'XII' => '12',
            ];
            $arabic = preg_replace_callback('/\b(VII|VIII|IX|X|XI|XII)\b/i', fn($m) => $mapArab[strtoupper($m[1])] ?? $m[1], $roman);
            $cleanArabic = trim(str_ireplace('kelas', '', $arabic));
            $siswasByKelas[$cleanArabic] = $matched;
            $siswasByKelas['Kelas ' . $cleanArabic] = $matched;
            $siswasByKelas[str_replace(' ', '', $cleanArabic)] = $matched;
        }

        // Tambahkan juga key langsung dari data kelas siswa yang ada
        foreach ($siswas as $s) {
            if (!empty($s->kelas) && !isset($siswasByKelas[$s->kelas])) {
                $siswasByKelas[$s->kelas] = $siswas->filter(function ($other) use ($s) {
                    return PlottingKelasController::isSameClass($other->kelas, $s->kelas);
                })->values();
            }
        }

        return view('sekolah.jurnal', compact(
            'periode',
            'kelasList',
            'gurus',
            'siswasByKelas',
            'activeRoom'
        ));
    }

    /**
     * Simpan data Jurnal Pembelajaran & Detail Absensi Siswa
     */
    public function storeJurnal(Request $request)
    {
        $validated = $request->validate([
            'kelas'           => 'required|string|max:50',
            'semester'        => 'required|string|max:50',
            'tahun_pelajaran' => 'required|string|max:50',
            'hari'            => 'required|string|max:50',
            'tanggal'         => 'required|date',
            'guru_id'         => 'required|exists:users,id',
            'mata_pelajaran'  => 'required|string|max:100',
            'jam_ke'          => 'required|string|max:50',
            'materi'          => 'required|string',
            'catatan'         => 'nullable|string',
            'absensi'         => 'required|array',
            'absensi.*.status' => 'required|in:hadir,terlambat,sakit,izin,alpa',
        ], [
            'kelas.required'          => 'Silakan pilih kelas terlebih dahulu.',
            'guru_id.required'       => 'Silakan pilih guru pengajar.',
            'mata_pelajaran.required' => 'Mata pelajaran wajib diisi.',
            'jam_ke.required'         => 'Jam pelajaran wajib diisi.',
            'materi.required'         => 'Materi pembelajaran wajib diisi.',
            'absensi.required'        => 'Data absensi siswa wajib tersedia.',
        ]);

        $guru = User::findOrFail($validated['guru_id']);
        $scopedFormal = Lembaga::activeScopedFormal(auth()->user());
        $activeRoom = $scopedFormal ? $scopedFormal->kode : session('active_lembaga');

        // Tentukan lembaga untuk jurnal (prioritas room formal aktif)
        $lembagaId = $scopedFormal?->id;
        if (!$lembagaId && $activeRoom && !Lembaga::isGlobalRoom($activeRoom)) {
            $lembagaId = Lembaga::resolveByKode($activeRoom)?->id;
        }
        if (!$lembagaId && !empty($validated['kelas'])) {
            $lembagaId = Classroom::where('nama_kelas', trim($validated['kelas']))->value('lembaga_id');
        }
        if (!$lembagaId && !empty($validated['kelas'])) {
            $kelasClean = strtoupper(trim($validated['kelas']));
            if (str_contains($kelasClean, 'X') || str_contains($kelasClean, 'XI') || str_contains($kelasClean, 'XII') || preg_match('/\b(10|11|12)\b/', $kelasClean)) {
                $lembagaId = Lembaga::where(fn($q) => $q->where('kode', 'sma')->orWhere('singkatan', 'SMA'))->value('id');
            } elseif (str_contains($kelasClean, 'VII') || str_contains($kelasClean, 'VIII') || str_contains($kelasClean, 'IX') || preg_match('/\b(7|8|9)\b/', $kelasClean)) {
                $lembagaId = Lembaga::where(fn($q) => $q->where('kode', 'smp')->orWhere('singkatan', 'SMP'))->value('id');
            }
        }
        if (!$lembagaId) {
            $lembagaId = $guru->primary_lembaga_id ?? $guru->lembagas()->first()?->id;
        }

        // Hitung rekap absensi
        $totalHadir     = 0;
        $totalTerlambat = 0;
        $totalSakit     = 0;
        $totalIzin      = 0;
        $totalAlpa      = 0;
        $absensiData = $request->input('absensi', []);

        foreach ($absensiData as $item) {
            $st = $item['status'] ?? 'hadir';
            match ($st) {
                'hadir'     => $totalHadir++,
                'terlambat' => $totalTerlambat++,
                'sakit'     => $totalSakit++,
                'izin'      => $totalIzin++,
                'alpa'      => $totalAlpa++,
                default     => $totalHadir++,
            };
        }

        $totalSiswa = count($absensiData);

        DB::beginTransaction();
        try {
            $jurnal = Jurnal::create([
                'lembaga_id'      => $lembagaId,
                'guru_id'         => $guru->id,
                'nama_guru'       => $guru->name,
                'kelas'           => $validated['kelas'],
                'semester'        => $validated['semester'],
                'tahun_pelajaran' => $validated['tahun_pelajaran'],
                'hari'            => $validated['hari'],
                'tanggal'         => $validated['tanggal'],
                'mata_pelajaran'  => $validated['mata_pelajaran'],
                'jam_ke'          => $validated['jam_ke'],
                'materi'          => $validated['materi'],
                'catatan'         => $validated['catatan'] ?? null,
                'total_siswa'     => $totalSiswa,
                'total_hadir'     => $totalHadir,
                'total_terlambat' => $totalTerlambat,
                'total_sakit'     => $totalSakit,
                'total_izin'      => $totalIzin,
                'total_alpa'      => $totalAlpa,
            ]);

            $numericIds = array_values(array_unique(array_map('intval', array_filter(array_keys($absensiData), 'is_numeric'))));
            $validSiswaQuery = Siswa::query()->whereIn('id', $numericIds);
            $targetLembaga = $scopedFormal ?: ($lembagaId ? Lembaga::activeAll()->firstWhere('id', (int) $lembagaId) : null);
            if ($targetLembaga && !Lembaga::isGlobalRoom($targetLembaga->kode)) {
                $validSiswaQuery->forLembaga($targetLembaga->kode);
            }
            $validSiswaMap = !empty($numericIds)
                ? $validSiswaQuery->pluck('nama_lengkap', 'id')->all()
                : [];

            $absensiInsertRows = [];
            $nowTs = now();
            foreach ($absensiData as $siswaId => $item) {
                $validId = (is_numeric($siswaId) && array_key_exists((int) $siswaId, $validSiswaMap))
                    ? (int) $siswaId
                    : null;
                $nama = trim((string) ($item['nama'] ?? ''));
                if ($nama === '') {
                    $nama = $validId !== null ? $validSiswaMap[$validId] : 'Siswa #' . $siswaId;
                }

                $absensiInsertRows[] = [
                    'jurnal_id'  => $jurnal->id,
                    'siswa_id'   => $validId,
                    'nama_siswa' => $nama,
                    'status'     => $item['status'] ?? 'hadir',
                    'keterangan' => $item['keterangan'] ?? null,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];
            }
            if (!empty($absensiInsertRows)) {
                JurnalAbsensi::insert($absensiInsertRows);
            }

            DB::commit();

            return redirect()->route('sekolah.rekap-jurnal')
                ->with('success', 'Jurnal pembelajaran kelas ' . $jurnal->kelas . ' berhasil disimpan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menyimpan jurnal: ' . $e->getMessage());
        }
    }

    /**
     * Submenu 2: Rekap Jurnal Pembelajaran
     */
    public function rekapJurnal(Request $request)
    {
        $scopedFormal = Lembaga::activeScopedFormal(auth()->user());
        $activeRoom = $scopedFormal ? $scopedFormal->kode : session('active_lembaga');
        $kelasList = self::daftarKelas($activeRoom);

        $query = Jurnal::with(['guru', 'lembaga', 'absensis.siswa']);

        // Filter lembaga secara ketat sesuai room aktif
        if ($scopedFormal) {
            $query->where('lembaga_id', $scopedFormal->id);
        } elseif ($activeRoom && !Lembaga::isGlobalRoom($activeRoom)) {
            $query->whereHas('lembaga', function ($q) use ($activeRoom) {
                $q->where('kode', $activeRoom);
            });
        }

        // Filter Kelas (fleksibel mendukung varian Romawi, Angka, dan spasi)
        if ($request->filled('kelas')) {
            $matchingKelas = self::getEquivalentClassNames($request->kelas);
            $query->whereIn('kelas', $matchingKelas);
        }

        // Filter Tanggal
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        // Filter Semester
        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        // Pencarian (Materi, Guru, Mata Pelajaran)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('materi', 'like', "%{$search}%")
                  ->orWhere('nama_guru', 'like', "%{$search}%")
                  ->orWhere('mata_pelajaran', 'like', "%{$search}%")
                  ->orWhere('catatan', 'like', "%{$search}%");
            });
        }

        $jurnals = \App\Support\TablePagination::paginate($query->latest('tanggal')->latest('id'), $request);

        try {
            $timeSlots = TimeSlot::active()->kbm()->orderBy('urutan')->get();
        } catch (\Throwable $e) {
            $timeSlots = collect();
        }

        return view('sekolah.rekap_jurnal', compact(
            'jurnals',
            'kelasList',
            'activeRoom',
            'timeSlots'
        ));
    }

    /**
     * Format metadata tampilan kartu Rekap Jurnal Pembelajaran
     */
    public static function formatJurnalCardMeta(Jurnal $item, $timeSlots = null): array
    {
        // 1. Baris 1: Mata Pelajaran (Title Case / ucwords + akronim kurikulum tetap rapi)
        $rawMapel = trim((string) ($item->mata_pelajaran ?? ''));
        if ($rawMapel === '') {
            $mapelTitle = '-';
        } else {
            $mapelTitle = ucwords(mb_strtolower($rawMapel, 'UTF-8'), " \t\r\n\f\v-/(.");
            $acronyms = [
                'Ipa'  => 'IPA',
                'Ips'  => 'IPS',
                'Pai'  => 'PAI',
                'Pjok' => 'PJOK',
                'Pkn'  => 'PKn',
                'Ppkn' => 'PPKn',
                'Tik'  => 'TIK',
                'Mtk'  => 'MTK',
                'Bk'   => 'BK',
                'Btq'  => 'BTQ',
                'Sbdp' => 'SBdP',
            ];
            foreach ($acronyms as $from => $to) {
                $mapelTitle = preg_replace('/\b' . preg_quote($from, '/') . '\b/u', $to, $mapelTitle);
            }
        }

        // 2. Kelas & Hari/Tanggal
        $cleanKelas = preg_replace('/^kelas\s+/iu', '', trim((string) ($item->kelas ?? '')));
        $kelasLabel = $cleanKelas !== '' ? 'Kelas ' . $cleanKelas : 'Kelas -';

        $carbonDate = Carbon::parse($item->tanggal);
        $hariMap = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];
        $rawHari = trim((string) ($item->hari ?? ''));
        $hariNama = $rawHari !== ''
            ? ucwords(mb_strtolower($rawHari, 'UTF-8'))
            : ($hariMap[$carbonDate->format('l')] ?? $carbonDate->format('l'));
        $hariTanggalLabel = $hariNama . ', ' . $carbonDate->format('d/m/Y');

        // 3. Jam Ke & Rentang Jam Dinding (contoh: "Jam ke 1–2" & "07.30–08.50")
        $rawJam = trim((string) ($item->jam_ke ?? ''));
        $waktuDindingLabel = '';
        $jamWithoutClock = $rawJam;

        if (preg_match('/(\d{1,2})[:.](\d{2})\s*(?:[-–—]|s\/?d|sampai)\s*(\d{1,2})[:.](\d{2})/iu', $rawJam, $mClock)) {
            $waktuDindingLabel = sprintf(
                '%02d.%02d–%02d.%02d',
                (int) $mClock[1],
                (int) $mClock[2],
                (int) $mClock[3],
                (int) $mClock[4]
            );
            $jamWithoutClock = preg_replace('/\(\s*\d{1,2}[:.]\d{2}.*?\)/u', '', $jamWithoutClock);
            $jamWithoutClock = trim(preg_replace('/\d{1,2}[:.]\d{2}\s*(?:[-–—]|s\/?d|sampai)\s*\d{1,2}[:.]\d{2}/iu', '', $jamWithoutClock));
        }

        $startJam = null;
        $endJam = null;
        $jamKeLabel = '';

        if (preg_match('/\b(\d{1,2})\s*(?:[-–—]|s\/?d|sampai|,|&)\s*(\d{1,2})\b/iu', $jamWithoutClock, $mRange)) {
            $startJam = (int) $mRange[1];
            $endJam = (int) $mRange[2];
            $jamKeLabel = ($startJam === $endJam)
                ? "Jam ke {$startJam}"
                : "Jam ke {$startJam}–{$endJam}";
        } elseif (preg_match('/\b(\d{1,2})\b/u', $jamWithoutClock, $mSingle)) {
            $startJam = (int) $mSingle[1];
            $endJam = $startJam;
            $jamKeLabel = "Jam ke {$startJam}";
        } elseif ($jamWithoutClock !== '') {
            $trimmedJam = trim($jamWithoutClock, " -–—()");
            if ($trimmedJam !== '') {
                $jamKeLabel = stripos($trimmedJam, 'jam') === 0
                    ? preg_replace('/^jam\s+(?!ke\b)/iu', 'Jam ke ', $trimmedJam)
                    : $trimmedJam;
            }
        }

        if ($waktuDindingLabel === '' && $startJam !== null && $startJam >= 1 && $endJam !== null && $endJam >= $startJam) {
            $slots = $timeSlots ? collect($timeSlots) : collect();
            if ($slots->isNotEmpty()) {
                $jenjang = $item->lembaga
                    ? strtoupper(trim((string) $item->lembaga->jenjang_key))
                    : (preg_match('/\b(10|11|12|X|XI|XII)\b/i', $cleanKelas) ? 'SMA' : 'SMP');

                $jenjangSlots = $slots->filter(function ($s) use ($jenjang) {
                    $sj = strtoupper(trim((string) ($s->jenjang ?? '')));
                    return $sj === $jenjang || $sj === 'SEMUA' || $sj === '';
                });

                $daySlots = $jenjangSlots->filter(fn ($s) => mb_strtolower(trim((string) $s->hari)) === mb_strtolower($hariNama));
                if ($daySlots->isEmpty()) {
                    $daySlots = $jenjangSlots->filter(fn ($s) => mb_strtolower(trim((string) $s->hari)) === 'senin');
                }
                if ($daySlots->isEmpty()) {
                    $daySlots = $jenjangSlots;
                }

                $slotStart = $daySlots->first(fn ($s) => (int) $s->jam_ke === $startJam);
                $slotEnd   = $daySlots->first(fn ($s) => (int) $s->jam_ke === $endJam);

                if ($slotStart && $slotEnd && !empty($slotStart->waktu_mulai) && !empty($slotEnd->waktu_selesai)) {
                    $wMulai   = str_replace(':', '.', substr((string) $slotStart->waktu_mulai, 0, 5));
                    $wSelesai = str_replace(':', '.', substr((string) $slotEnd->waktu_selesai, 0, 5));
                    $waktuDindingLabel = $wMulai . '–' . $wSelesai;
                }
            }

            // Fallback standar 40 menit mulai pukul 07.30 jika master time_slots kosong / belum mencakup jam tersebut
            if ($waktuDindingLabel === '' && $endJam <= 16) {
                $startMin = 450 + (($startJam - 1) * 40);
                $endMin   = 450 + ($endJam * 40);
                $waktuDindingLabel = sprintf(
                    '%02d.%02d–%02d.%02d',
                    intdiv($startMin, 60),
                    $startMin % 60,
                    intdiv($endMin, 60),
                    $endMin % 60
                );
            }
        }

        $totalSiswa = (int) ($item->total_siswa ?? 0);
        $totalHadir = (int) ($item->total_hadir ?? 0);
        $totalAbsen = (int) ($item->total_terlambat ?? 0) + (int) ($item->total_sakit ?? 0) + (int) ($item->total_izin ?? 0) + (int) ($item->total_alpa ?? 0);
        $isHadirLengkap = $totalSiswa > 0 && $totalHadir >= $totalSiswa && $totalAbsen === 0;

        return [
            'mapel_title'         => $mapelTitle,
            'kelas_label'         => $kelasLabel,
            'jam_ke_label'        => $jamKeLabel,
            'hari_tanggal_label'  => $hariTanggalLabel,
            'waktu_dinding_label' => $waktuDindingLabel,
            'baris_2'             => $jamKeLabel !== '' ? "{$kelasLabel} • {$jamKeLabel}" : $kelasLabel,
            'baris_3'             => $waktuDindingLabel !== '' ? "{$hariTanggalLabel} • {$waktuDindingLabel}" : $hariTanggalLabel,
            'is_hadir_lengkap'    => $isHadirLengkap,
            'badge_text'          => ($isHadirLengkap ? '✓ ' : 'H: ') . $totalHadir . '/' . $totalSiswa,
        ];
    }

    /**
     * Hapus data Jurnal
     */
    public function destroyJurnal(Jurnal $jurnal)
    {
        $allowedFormalIds = Lembaga::allowedFormalIdsForUser(auth()->user());
        if ($allowedFormalIds !== null && !in_array((int) $jurnal->lembaga_id, $allowedFormalIds, true)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus jurnal lembaga lain.');
        }

        $kelas = $jurnal->kelas;
        $jurnal->delete();

        return redirect()->route('sekolah.rekap-jurnal')
            ->with('success', 'Data jurnal kelas ' . $kelas . ' berhasil dihapus.');
    }

    /**
     * Helper untuk memformat kode singkat mata pelajaran
     */
    public static function formatKodeMapel(?string $mataPelajaran): string
    {
        if (!$mataPelajaran) {
            return '-';
        }

        $raw = trim($mataPelajaran);
        if ($raw === '') {
            return '-';
        }

        // Cek jika terdapat singkatan dalam tanda kurung, misal "Ilmu Pengetahuan Alam (IPA)" -> IPA
        if (preg_match('/\(([^)]+)\)/', $raw, $m)) {
            $val = strtoupper(trim($m[1]));
            if ($val === 'PPKN') return 'PP';
            if ($val === 'PJOK') return 'PJOK';
            if (strlen($val) >= 2 && strlen($val) <= 5) {
                return $val;
            }
        }

        // Normalisasi teks untuk pencarian case-insensitive dan variasi penulisan (& / dan / tanda baca)
        $normalized = strtolower($raw);
        $normalized = str_replace(['&', '/', '+'], ' dan ', $normalized);
        $normalized = preg_replace('/[.,\-_()]+/', ' ', $normalized);
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized));

        $lookupMap = [
            // Matematika
            'matematika'                                     => 'MTK',
            'matematika wajib'                              => 'MTK',
            'matematika peminatan'                          => 'MTKP',
            'mtk'                                            => 'MTK',
            'mat'                                            => 'MTK',

            // Bahasa Indonesia
            'bahasa indonesia'                               => 'BIN',
            'bahasa indonesia wajib'                         => 'BIN',
            'bahasa indonesia peminatan'                     => 'BIN',
            'bin'                                            => 'BIN',
            'ind'                                            => 'BIN',

            // Bahasa Inggris
            'bahasa inggris'                                 => 'BIG',
            'bahasa inggris lanjut'                          => 'BIG',
            'bahasa inggris wajib'                           => 'BIG',
            'big'                                            => 'BIG',
            'ing'                                            => 'BIG',

            // IPA & Cabang
            'ilmu pengetahuan alam'                          => 'IPA',
            'ipa'                                            => 'IPA',
            'fisika'                                         => 'FIS',
            'fis'                                            => 'FIS',
            'kimia'                                          => 'KIM',
            'kim'                                            => 'KIM',
            'biologi'                                        => 'BIO',
            'bio'                                            => 'BIO',

            // IPS & Cabang
            'ilmu pengetahuan sosial'                        => 'IPS',
            'ips'                                            => 'IPS',
            'ekonomi'                                        => 'EKO',
            'ekonomi dan akuntansi'                          => 'EKO',
            'eko'                                            => 'EKO',
            'sosiologi'                                      => 'SOS',
            'sos'                                            => 'SOS',
            'geografi'                                       => 'GEO',
            'geo'                                            => 'GEO',
            'sejarah'                                        => 'SEJ',
            'sejarah indonesia'                              => 'SEJ',
            'sej'                                            => 'SEJ',

            // Pendidikan Pancasila / PKn
            'pendidikan pancasila'                           => 'PP',
            'pendidikan pancasila dan kewarganegaraan'       => 'PP',
            'pendidikan kewarganegaraan'                     => 'PP',
            'pkn'                                            => 'PP',
            'ppkn'                                           => 'PP',
            'pp'                                             => 'PP',

            // PJOK
            'pendidikan jasmani olahraga dan kesehatan'      => 'PJOK',
            'pendidikan jasmani olahraga kesehatan'          => 'PJOK',
            'pendidikan jasmani dan kesehatan'               => 'PJOK',
            'pendidikan jasmani'                             => 'PJOK',
            'penjasorkes'                                    => 'PJOK',
            'penjas'                                         => 'PJOK',
            'pjok'                                           => 'PJOK',
            'pjk'                                            => 'PJOK',

            // Seni Budaya & Prakarya
            'seni budaya'                                    => 'SBDP',
            'seni budaya dan prakarya'                       => 'SBDP',
            'seni budaya dan keterampilan'                   => 'SBDP',
            'sbdp'                                           => 'SBDP',
            'snb'                                            => 'SBDP',
            'seni musik'                                     => 'SM',
            'seni rupa'                                      => 'SR',
            'seni tari'                                      => 'ST',
            'prakarya'                                       => 'PKY',
            'prakarya dan kewirausahaan'                     => 'PKWU',
            'pkwu'                                           => 'PKWU',

            // Informatika / TIK
            'informatika'                                    => 'TIK',
            'teknologi informasi dan komunikasi'             => 'TIK',
            'tik'                                            => 'TIK',
            'inf'                                            => 'TIK',

            // Agama & Bahasa Keagamaan
            'pendidikan agama islam'                         => 'PAI',
            'pendidikan agama islam dan budi pekerti'        => 'PAI',
            'pendidikan agama dan budi pekerti'              => 'PAI',
            'pendidikan agama'                               => 'PAI',
            'pai'                                            => 'PAI',
            'bahasa arab'                                    => 'ARB',
            'arab'                                           => 'ARB',
            'arb'                                            => 'ARB',
            'bahasa jawa'                                    => 'JAWA',
            'jawa'                                           => 'JAWA',
            'bimbingan konseling'                            => 'BK',
            'bimbingan dan konseling'                        => 'BK',
            'bk'                                             => 'BK',
            'asad'                                           => 'ASAD',
            'al quran'                                       => 'QUR',
            'al quran hadist'                                => 'QUR',
            'fiqih'                                          => 'FIQ',
            'akidah akhlak'                                  => 'AKI',
            'sejarah kebudayaan islam'                       => 'SKI',
            'ski'                                            => 'SKI',
        ];

        if (isset($lookupMap[$normalized])) {
            return $lookupMap[$normalized];
        }

        // Cek pencarian substring untuk frasa yang sangat spesifik
        if (str_contains($normalized, 'jasmani') || str_contains($normalized, 'olahraga')) {
            return 'PJOK';
        }
        if (str_contains($normalized, 'pancasila') || str_contains($normalized, 'kewarganegaraan')) {
            return 'PP';
        }
        if (str_contains($normalized, 'seni budaya')) {
            return 'SBDP';
        }
        if (str_contains($normalized, 'informatika')) {
            return 'TIK';
        }
        if (str_contains($normalized, 'bahasa indonesia')) {
            return 'BIN';
        }
        if (str_contains($normalized, 'bahasa inggris')) {
            return 'BIG';
        }
        if (str_contains($normalized, 'agama islam')) {
            return 'PAI';
        }
        if (str_contains($normalized, 'pengetahuan alam')) {
            return 'IPA';
        }
        if (str_contains($normalized, 'pengetahuan sosial')) {
            return 'IPS';
        }
        if (str_contains($normalized, 'matematika')) {
            return 'MTK';
        }

        // Cek database MataPelajaran (baik nama maupun kode)
        $mp = MataPelajaran::whereRaw('LOWER(mata_pelajaran) = ?', [$normalized])
            ->orWhereRaw('LOWER(kode) = ?', [$normalized])
            ->orWhere('mata_pelajaran', 'like', "%{$raw}%")
            ->first();

        if ($mp && !empty($mp->kode)) {
            $kode = strtoupper($mp->kode);
            if (str_contains($kode, '-')) {
                $parts = explode('-', $kode);
                $clean = strtolower(end($parts));
                if (isset($lookupMap[$clean])) return $lookupMap[$clean];
                return strtoupper($clean);
            }
            return $kode;
        }

        // Jika string pendek (misal: "BK", "TIK", "IPA")
        if (strlen($raw) <= 4 && !str_contains($raw, ' ')) {
            return strtoupper($raw);
        }

        // Inisial dari kata-kata penting (abaikan kata hubung)
        $words = preg_split('/\s+/', $raw);
        $stopWords = ['dan', '&', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'tentang'];
        $initials = '';
        foreach ($words as $w) {
            $wClean = strtolower(trim($w));
            if (!in_array($wClean, $stopWords) && !empty($wClean)) {
                $initials .= substr($wClean, 0, 1);
            }
        }

        if (strlen($initials) >= 2) {
            return strtoupper(substr($initials, 0, 4));
        }

        return strtoupper(substr($raw, 0, 3));
    }

    /**
     * Submenu: Rekap Absensi Siswa Sekolah
     */
    public function rekapAbsensi(Request $request)
    {
        $scopedFormal = Lembaga::activeScopedFormal(auth()->user());
        $activeRoom = $scopedFormal ? $scopedFormal->kode : session('active_lembaga');
        $kelasList = self::daftarKelas($activeRoom);

        // Pilih kelas default jika belum ada filter
        $selectedKelas = $request->get('kelas', $kelasList[0] ?? null);

        // Filter Periode: default Harian (hari ini); bila bulan dikirim eksplisit tanpa rentang -> Bulanan (backward-compat)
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

        // Filter bulan & tahun
        $bulan = $request->has('bulan')
            ? ($request->filled('bulan') ? (int) $request->bulan : null)
            : (int) $anchorDate->month;

        $tahun = $request->filled('tahun') ? (int) $request->tahun : (int) $anchorDate->year;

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

        // Query Jurnal untuk kelas terpilih, strictly discope ke room lembaga aktif
        $jurnalQuery = Jurnal::with(['guru', 'lembaga']);
        if ($scopedFormal) {
            $jurnalQuery->where('lembaga_id', $scopedFormal->id);
        } elseif ($activeRoom && !Lembaga::isGlobalRoom($activeRoom)) {
            $jurnalQuery->whereHas('lembaga', fn ($q) => $q->where('kode', $activeRoom));
        }
        if ($selectedKelas) {
            $matchingKelas = self::getEquivalentClassNames($selectedKelas);
            $jurnalQuery->whereIn('kelas', $matchingKelas);
        }
        if ($rentang === 'harian' || $rentang === 'mingguan') {
            $jurnalQuery->where('tanggal', '>=', $startDate->toDateString())
                ->where('tanggal', '<', $endDate->copy()->addDay()->toDateString());
        } else {
            if ($bulan) {
                $jurnalQuery->whereMonth('tanggal', $bulan);
            }
            if ($tahun) {
                $jurnalQuery->whereYear('tanggal', $tahun);
            }
        }

        $jurnals = $jurnalQuery->orderBy('tanggal', 'asc')
            ->orderBy('jam_ke', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $totalPertemuan = $jurnals->count();
        $jurnalIds = $jurnals->pluck('id');

        // Format kode mapel dan tanggal untuk tiap jurnal
        foreach ($jurnals as $jurnal) {
            $jurnal->kode_mapel = self::formatKodeMapel($jurnal->mata_pelajaran);
            $jurnal->tgl_nomor  = Carbon::parse($jurnal->tanggal)->format('d');
            $jurnal->tgl_full   = Carbon::parse($jurnal->tanggal)->translatedFormat('d M Y');
        }

        // Kelompokkan tanggal untuk header bertingkat
        $tanggalGroups = [];
        foreach ($jurnals as $jurnal) {
            $tgl = $jurnal->tgl_nomor;
            if (!isset($tanggalGroups[$tgl])) {
                $tanggalGroups[$tgl] = [
                    'tanggal' => $tgl,
                    'count'   => 0,
                    'jurnals' => [],
                ];
            }
            $tanggalGroups[$tgl]['count']++;
            $tanggalGroups[$tgl]['jurnals'][] = $jurnal;
        }

        // Ambil data siswa di kelas terpilih (hanya siswa aktif non-reguler sesuai room lembaga aktif)
        $siswaQuery = Siswa::with('pendaftaran')->where('status', 'aktif')
            ->whereRaw('LOWER(jenjang) != ?', ['reguler'])
            ->forLembaga($activeRoom);
        if ($selectedKelas) {
            $matchingKelas = self::getEquivalentClassNames($selectedKelas);
            $siswaQuery->whereIn('kelas', $matchingKelas);
        }

        if ($request->filled('search')) {
            $siswaQuery->where('nama_lengkap', 'like', '%' . $request->search . '%');
        }

        $siswas = $siswaQuery->orderBy('nama_lengkap')->get();

        // Ambil data absensi siswa untuk seluruh jurnal yang terpilih
        $allAbsensis = JurnalAbsensi::whereIn('jurnal_id', $jurnalIds)->get();

        $absensiMatrix = [];
        foreach ($allAbsensis as $abs) {
            $absensiMatrix[$abs->siswa_id][$abs->jurnal_id] = [
                'status'     => strtolower($abs->status),
                'keterangan' => $abs->keterangan ?? '',
            ];
        }

        // Susun rekap per siswa
        $rekapSiswa = [];
        $totalSemuaHadir     = 0;
        $totalSemuaTerlambat = 0;
        $totalSemuaSakit     = 0;
        $totalSemuaIzin      = 0;
        $totalSemuaAlpa      = 0;

        foreach ($siswas as $siswa) {
            $hadir     = 0;
            $sakit     = 0;
            $izin      = 0;
            $alpa      = 0;
            $terlambat = 0;

            $pertemuanAbsensi = [];
            $riwayatDetail = [];

            foreach ($jurnals as $jurnal) {
                $record = $absensiMatrix[$siswa->id][$jurnal->id] ?? null;
                $status = $record['status'] ?? null;
                $ket    = $record['keterangan'] ?? '';

                if ($status === 'hadir') {
                    $hadir++;
                } elseif ($status === 'terlambat') {
                    $terlambat++;
                } elseif ($status === 'sakit') {
                    $sakit++;
                } elseif ($status === 'izin') {
                    $izin++;
                } elseif ($status === 'alpa') {
                    $alpa++;
                }

                $pertemuanAbsensi[$jurnal->id] = $status;

                $riwayatDetail[] = [
                    'jurnal_id'      => $jurnal->id,
                    'tanggal'        => $jurnal->tgl_full,
                    'tanggal_nomor'  => $jurnal->tgl_nomor,
                    'jam_ke'         => $jurnal->jam_ke,
                    'mata_pelajaran' => $jurnal->mata_pelajaran,
                    'kode_mapel'     => $jurnal->kode_mapel,
                    'guru'           => $jurnal->nama_guru,
                    'materi'         => $jurnal->materi,
                    'status'         => $status,
                    'keterangan'     => $ket,
                ];
            }

            $persen = $totalPertemuan > 0 ? round(($hadir / $totalPertemuan) * 100, 1) : 0;

            $totalSemuaHadir     += $hadir;
            $totalSemuaTerlambat += $terlambat;
            $totalSemuaSakit     += $sakit;
            $totalSemuaIzin      += $izin;
            $totalSemuaAlpa      += $alpa;

            $nisn = $siswa->pendaftaran?->nisn ?? $siswa->nisn ?? '-';

            $rekapSiswa[] = (object) [
                'siswa'             => $siswa,
                'nisn'              => $nisn,
                'pertemuan'         => $totalPertemuan,
                'pertemuan_absensi' => $pertemuanAbsensi,
                'hadir'             => $hadir,
                'terlambat'         => $terlambat,
                'sakit'             => $sakit,
                'izin'              => $izin,
                'alpa'              => $alpa,
                'persentase'        => $persen,
                'riwayat'           => $riwayatDetail,
            ];
        }

        return view('sekolah.rekap_absensi', compact(
            'kelasList',
            'selectedKelas',
            'totalPertemuan',
            'jurnals',
            'tanggalGroups',
            'rekapSiswa',
            'totalSemuaHadir',
            'totalSemuaTerlambat',
            'totalSemuaSakit',
            'totalSemuaIzin',
            'totalSemuaAlpa',
            'rentang',
            'tanggal',
            'periodeLabel',
            'bulan',
            'tahun',
            'activeRoom'
        ));
    }

    /**
     * Endpoint API AJAX: Ambil data anggota kelas langsung terhubung dengan Plotting Kelas
     */
    public function getAnggotaKelas(Request $request, string $kelas)
    {
        $scopedFormal = Lembaga::activeScopedFormal(auth()->user());
        $activeRoom = $scopedFormal ? $scopedFormal->kode : session('active_lembaga');
        $kelasDecoded = urldecode($kelas);
        $cleanKelas = trim(str_ireplace('kelas', '', $kelasDecoded));

        $allSiswa = Siswa::where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', 'aktif')
                  ->orWhere('status', 'Aktif');
            })
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->where('kelas', '!=', '-')
            ->where(function ($q) {
                $q->whereNull('jenjang')
                  ->orWhereRaw('LOWER(jenjang) != ?', ['reguler']);
            })
            ->forLembaga($activeRoom)
            ->with('pendaftaran')
            ->orderBy('nama_lengkap')
            ->get();

        $anggota = $allSiswa->filter(function ($s) use ($cleanKelas, $kelasDecoded) {
            return PlottingKelasController::isSameClass($s->kelas, $kelasDecoded)
                || PlottingKelasController::isSameClass($s->kelas, $cleanKelas);
        })->values()->map(function ($s) {
            return [
                'id'           => $s->id,
                'nama_lengkap' => $s->nama_lengkap,
                'nisn'         => $s->pendaftaran?->nisn ?? $s->nisn ?? '-',
                'kelas'        => $s->kelas,
                'jenjang'      => $s->jenjang,
            ];
        });

        return response()->json([
            'success' => true,
            'kelas'   => $kelasDecoded,
            'total'   => $anggota->count(),
            'anggota' => $anggota,
        ]);
    }
}
