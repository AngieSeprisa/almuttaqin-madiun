<?php

namespace App\Services;

use App\Http\Controllers\RekapPondokController;
use App\Models\Classroom;
use App\Models\JurnalAbsensi;
use App\Models\Kamar;
use App\Models\Lembaga;
use App\Models\MasterSesi;
use App\Models\PerizinanHaid;
use App\Models\PerizinanSakit;
use App\Models\PerizinanSambang;
use App\Models\PondokJurnalAbsensi;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AnalisisKetertibanService
{
    /**
     * Poin per status absensi.
     */
    public const POIN_HADIR     = 1;
    public const POIN_TERLAMBAT = 0;
    public const POIN_IZIN      = 0;
    public const POIN_ALPA      = -1;

    /**
     * Status siswa non-aktif yang dikecualikan dari analisis ketertiban.
     */
    private const INACTIVE_STATUSES = [
        'keluar',
        'lulus',
        'alumni',
        'nonaktif',
        'ditolak',
        'mutasi',
    ];

    /**
     * Jenjang sekolah formal menengah (asrama / pondok + sekolah + pengajian).
     */
    private const BOARDING_FORMAL_KEYS = [
        'smp',
        'sma',
        'smk',
        'mts',
        'ma',
    ];

    /**
     * Jenjang murni pondok / reguler (sholat + pengajian).
     */
    private const REGULER_KEYS = [
        'reguler',
        'pondok',
        'tahfidz',
    ];

    /**
     * Standar alias lembaga formal agar siswa SD IT / RA tidak masuk ke Reguler.
     */
    private const STANDARD_FORMAL_KEYS = [
        'smp', 'sma', 'smk', 'sdit', 'sd', 'ra', 'tk', 'mi', 'mts', 'ma', 'paud',
    ];

    /**
     * Pemetaan statis komponen absensi berdasarkan jenjang/lembaga.
     * - Reguler: Sholat + Pengajian
     * - SMP / SMA / SMK: Sholat + Sekolah + Pengajian
     * - SD IT / RA / lembaga dasar lain: Sekolah saja
     *
     * @return array{sholat: bool, sekolah: bool, pengajian: bool}
     */
    public static function componentsForJenjang(string $jenjangKey): array
    {
        $norm = self::normalizeKey($jenjangKey);

        if (in_array($norm, self::REGULER_KEYS, true)) {
            return [
                'sholat'    => true,
                'sekolah'   => false,
                'pengajian' => true,
            ];
        }

        if (in_array($norm, self::BOARDING_FORMAL_KEYS, true)) {
            return [
                'sholat'    => true,
                'sekolah'   => true,
                'pengajian' => true,
            ];
        }

        return [
            'sholat'    => false,
            'sekolah'   => true,
            'pengajian' => false,
        ];
    }

    /**
     * Label ringkas komponen aktif untuk ditampilkan di UI & dokumen cetak.
     */
    public static function componentSummaryLabel(array $components): string
    {
        $labels = [];
        if (!empty($components['sholat'])) {
            $labels[] = 'Sholat (maks 5/hari)';
        }
        if (!empty($components['sekolah'])) {
            $labels[] = 'Sekolah (Jurnal Guru)';
        }
        if (!empty($components['pengajian'])) {
            $labels[] = 'Pengajian (Jurnal Mengaji)';
        }

        return implode(' + ', $labels);
    }

    /**
     * Bangun daftar tab jenjang yang dapat diakses pada room & user aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public function availableJenjangTabs(?User $user = null, ?string $activeRoom = null): array
    {
        $ctx = PondokLokasi::resolveContext($user, $activeRoom);
        $scopedFormal = $ctx['formal_lembaga'];

        if ($scopedFormal) {
            $jKey = $scopedFormal->jenjang_key;
            $components = self::componentsForJenjang($jKey);

            return [[
                'key'          => self::normalizeKey($scopedFormal->kode ?: $jKey),
                'label'        => $jKey,
                'jenjang_key'  => $jKey,
                'lembaga_kode' => strtolower((string) $scopedFormal->kode),
                'lembaga_nama' => $scopedFormal->nama ?: $jKey,
                'components'   => $components,
                'locked'       => true,
            ]];
        }

        $lokasiPondok = $ctx['lokasi_pondok']; // 'pondok', 'rusun', 'semua' (room pondok), atau null (room yayasan penuh)
        $tabs = [];
        $seen = [];

        // 1. Tab Reguler (Pondok) — tampil di Pondok, Semua Boarding, dan Yayasan (TIDAK tampil di Rusun Santri)
        if ($lokasiPondok !== PondokLokasi::RUSUN) {
            $pondokLembaga = Lembaga::where('kode', 'pondok')->first();
            $tabs[] = [
                'key'          => 'reguler',
                'label'        => 'Reguler',
                'jenjang_key'  => 'Reguler',
                'lembaga_kode' => 'pondok',
                'lembaga_nama' => $pondokLembaga?->nama ?: 'Pondok Pesantren Al Muttaqin (Reguler)',
                'components'   => self::componentsForJenjang('Reguler'),
                'locked'       => false,
            ];
            $seen['reguler'] = true;
        }

        // 2. Lembaga formal aktif sesuai konteks lokasi
        foreach (Lembaga::formalOptions() as $lemb) {
            $jKey = $lemb->jenjang_key;
            $tabKey = self::normalizeKey($lemb->kode ?: $jKey);
            if ($tabKey === '' || isset($seen[$tabKey])) {
                continue;
            }

            if ($lokasiPondok !== null) {
                $lembLokasi = PondokLokasi::lokasiForJenjang($jKey);
                if ($lokasiPondok === PondokLokasi::PONDOK && $lembLokasi !== PondokLokasi::PONDOK) {
                    continue;
                }
                if ($lokasiPondok === PondokLokasi::RUSUN && $lembLokasi !== PondokLokasi::RUSUN) {
                    continue;
                }
                if ($lokasiPondok === PondokLokasi::SEMUA && $lembLokasi === null) {
                    continue;
                }
            }

            $seen[$tabKey] = true;

            $tabs[] = [
                'key'          => $tabKey,
                'label'        => $jKey,
                'jenjang_key'  => $jKey,
                'lembaga_kode' => strtolower((string) $lemb->kode),
                'lembaga_nama' => $lemb->nama ?: $jKey,
                'components'   => self::componentsForJenjang($jKey),
                'locked'       => $lokasiPondok === PondokLokasi::RUSUN,
            ];
        }

        // Fallback minimal jika tabel lembagas belum berisi lembaga formal
        if ($lokasiPondok === PondokLokasi::RUSUN && empty($tabs)) {
            $tabs[] = [
                'key'          => 'sma',
                'label'        => 'SMA',
                'jenjang_key'  => 'SMA',
                'lembaga_kode' => 'sma',
                'lembaga_nama' => 'SMA Al Muttaqin (Rusun Santri)',
                'components'   => self::componentsForJenjang('SMA'),
                'locked'       => true,
            ];
        } elseif ($lokasiPondok === PondokLokasi::PONDOK && count($tabs) <= 1 && !isset($seen['smp'])) {
            $tabs[] = [
                'key'          => 'smp',
                'label'        => 'SMP',
                'jenjang_key'  => 'SMP',
                'lembaga_kode' => 'smp',
                'lembaga_nama' => 'SMP Al Muttaqin',
                'components'   => self::componentsForJenjang('SMP'),
                'locked'       => false,
            ];
        } elseif ($lokasiPondok === null && count($tabs) === 1) {
            foreach (['SMP', 'SMA'] as $fallbackKey) {
                $slug = strtolower($fallbackKey);
                $tabs[] = [
                    'key'          => $slug,
                    'label'        => $fallbackKey,
                    'jenjang_key'  => $fallbackKey,
                    'lembaga_kode' => $slug,
                    'lembaga_nama' => $fallbackKey . ' Al Muttaqin',
                    'components'   => self::componentsForJenjang($fallbackKey),
                    'locked'       => false,
                ];
            }
        }

        return $tabs;
    }

    /**
     * Resolve rentang tanggal berdasarkan preset periode (default: bulan_ini).
     *
     * @return array{periode: string, label: string, start: Carbon, end: Carbon, start_date: string, end_date: string}
     */
    public function resolvePeriod(?string $periode, ?string $startDateInput = null, ?string $endDateInput = null, ?Carbon $now = null): array
    {
        $now = ($now ? $now->copy() : Carbon::now());
        $periodeKey = strtolower(trim((string) $periode));
        if (!in_array($periodeKey, ['minggu_ini', 'bulan_ini', 'semester', 'kustom'], true)) {
            $periodeKey = 'bulan_ini';
        }

        if ($periodeKey === 'minggu_ini') {
            $start = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $end   = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $label = 'Minggu Ini (' . $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y') . ')';
        } elseif ($periodeKey === 'semester') {
            $month = (int) $now->month;
            $year  = (int) $now->year;
            if ($month >= 7) {
                $start = Carbon::create($year, 7, 1)->startOfDay();
                $end   = Carbon::create($year, 12, 31)->endOfDay();
                $label = "Semester Ganjil {$year}/" . ($year + 1);
            } else {
                $start = Carbon::create($year, 1, 1)->startOfDay();
                $end   = Carbon::create($year, 6, 30)->endOfDay();
                $label = 'Semester Genap ' . ($year - 1) . "/{$year}";
            }
        } elseif ($periodeKey === 'kustom') {
            try {
                $start = $startDateInput ? Carbon::parse($startDateInput)->startOfDay() : $now->copy()->startOfMonth()->startOfDay();
            } catch (\Throwable $e) {
                $start = $now->copy()->startOfMonth()->startOfDay();
            }
            try {
                $end = $endDateInput ? Carbon::parse($endDateInput)->endOfDay() : $now->copy()->endOfMonth()->endOfDay();
            } catch (\Throwable $e) {
                $end = $now->copy()->endOfMonth()->endOfDay();
            }

            if ($start->gt($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            // Batasi maksimal 366 hari agar query tetap ringan
            if ($start->diffInDays($end) > 366) {
                $start = $end->copy()->subDays(366)->startOfDay();
            }

            $label = $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y');
        } else {
            $start = $now->copy()->startOfMonth()->startOfDay();
            $end   = $now->copy()->endOfMonth()->endOfDay();
            $label = 'Bulan ' . $now->copy()->locale('id')->translatedFormat('F Y');
        }

        return [
            'periode'    => $periodeKey,
            'label'      => $label,
            'start'      => $start,
            'end'        => $end,
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
        ];
    }

    /**
     * Hitung data klasemen lengkap untuk satu jenjang & filter terpilih.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function buildKlasemen(array $filters = [], ?User $user = null, ?string $activeRoom = null, ?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : Carbon::now();
        $tabs = $this->availableJenjangTabs($user, $activeRoom);
        $isLockedRoom = count($tabs) === 1 && !empty($tabs[0]['locked']);

        $requestedJenjang = self::normalizeKey((string) ($filters['jenjang'] ?? ''));
        $activeTab = $tabs[0];
        if (!$isLockedRoom && $requestedJenjang !== '') {
            foreach ($tabs as $tab) {
                if (
                    $tab['key'] === $requestedJenjang
                    || self::normalizeKey($tab['jenjang_key']) === $requestedJenjang
                    || self::normalizeKey($tab['lembaga_kode']) === $requestedJenjang
                ) {
                    $activeTab = $tab;
                    break;
                }
            }
        }

        $period = $this->resolvePeriod(
            $filters['periode'] ?? 'bulan_ini',
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null,
            $now
        );

        $filterKelas  = trim((string) ($filters['kelas'] ?? ''));
        $filterKamar  = trim((string) ($filters['kamar'] ?? ''));
        $filterGender = strtoupper(trim((string) ($filters['gender'] ?? '')));
        $search       = trim((string) ($filters['search'] ?? ''));

        $components = $activeTab['components'];

        // Ambil semua siswa aktif pada jenjang terpilih
        $jenjangStudents = $this->getActiveStudentsForTab($activeTab);

        // Opsi dropdown Kelas & Kamar berdasarkan jenjang aktif
        $kelasOptions = $this->buildKelasOptions($activeTab, $jenjangStudents);
        $kamarOptions = $this->buildKamarOptions($jenjangStudents, $components);

        // Terapkan filter struktural (kelas, kamar, gender) sebelum scoring & ranking
        $cohortStudents = $jenjangStudents->filter(function (Siswa $siswa) use ($filterKelas, $filterKamar, $filterGender) {
            if ($filterKelas !== '' && strtolower($filterKelas) !== 'semua') {
                if (!RekapPondokController::matchKelas($siswa->kelas, $filterKelas)) {
                    return false;
                }
            }
            if ($filterKamar !== '' && strtolower($filterKamar) !== 'semua') {
                if (!RekapPondokController::matchKamar($siswa->kamar, $filterKamar)) {
                    return false;
                }
            }
            if (in_array($filterGender, ['L', 'P'], true)) {
                if (RekapPondokController::normalizeGender($siswa) !== $filterGender) {
                    return false;
                }
            }

            return true;
        })->values();

        // Hitung skor untuk seluruh siswa pada cohort (tanpa N+1)
        $evaluated = $this->evaluateStudents($cohortStudents, $components, $period['start'], $period['end'], $now, false);
        $rankedRows = $evaluated['rows'];

        // Urutkan klasemen tertinggi -> terendah sesuai aturan tie-breaker
        usort($rankedRows, [self::class, 'compareKlasemenRows']);

        // Tetapkan nomor peringkat & predikat
        $totalCohort = count($rankedRows);
        foreach ($rankedRows as $idx => &$row) {
            $row['peringkat'] = $idx + 1;
        }
        unset($row);

        // Podium Top 3 (hanya siswa yang sudah memiliki minimal 1 sesi, fallback 3 teratas)
        $activeWithData = array_values(array_filter($rankedRows, fn ($r) => $r['total_sesi'] > 0));
        $podiumTop3 = array_slice(!empty($activeWithData) ? $activeWithData : $rankedRows, 0, 3);

        // Daftar Perlu Pembinaan (poin terendah / alpha terbanyak)
        $pembinaanPool = array_values(array_filter($rankedRows, fn ($r) => $r['total_alpa'] > 0 || $r['total_poin'] < 0));
        usort($pembinaanPool, function (array $a, array $b) {
            if ($a['total_poin'] !== $b['total_poin']) {
                return $a['total_poin'] <=> $b['total_poin']; // Poin terendah dulu
            }
            if ($b['total_alpa'] !== $a['total_alpa']) {
                return $b['total_alpa'] <=> $a['total_alpa']; // Alpha terbanyak dulu
            }
            if ($a['total_hadir'] !== $b['total_hadir']) {
                return $a['total_hadir'] <=> $b['total_hadir'];
            }

            return strcasecmp($a['nama_bersih'], $b['nama_bersih']);
        });
        $perluPembinaan = array_slice($pembinaanPool, 0, 5);

        // Ringkasan Statistik Cohort
        $sumPoin = 0;
        $sumHadir = 0;
        $sumTerlambat = 0;
        $sumIzin = 0;
        $sumAlpa = 0;
        $sumSesi = 0;
        foreach ($rankedRows as $r) {
            $sumPoin      += $r['total_poin'];
            $sumHadir     += $r['total_hadir'];
            $sumTerlambat += $r['total_terlambat'];
            $sumIzin      += $r['total_izin'];
            $sumAlpa      += $r['total_alpa'];
            $sumSesi      += $r['total_sesi'];
        }

        $stats = [
            'total_siswa'             => $totalCohort,
            'rata_rata_poin'          => $totalCohort > 0 ? round($sumPoin / $totalCohort, 1) : 0,
            'poin_tertinggi'          => $totalCohort > 0 ? $rankedRows[0]['total_poin'] : 0,
            'poin_terendah'           => $totalCohort > 0 ? $rankedRows[$totalCohort - 1]['total_poin'] : 0,
            'total_hadir'             => $sumHadir,
            'total_terlambat'         => $sumTerlambat,
            'total_izin'              => $sumIzin,
            'total_alpa'              => $sumAlpa,
            'total_sesi_tercatat'     => $sumSesi,
            'jumlah_perlu_pembinaan'  => count($pembinaanPool),
            'tingkat_hadir_persen'    => $sumSesi > 0 ? round(($sumHadir / $sumSesi) * 100, 1) : 0,
            'slot_sholat_aktif'       => $evaluated['meta']['active_sholat_slot_count'],
            'jurnal_sekolah_terisi'   => $evaluated['meta']['jurnal_sekolah_count'],
            'jurnal_pengajian_terisi' => $evaluated['meta']['jurnal_pengajian_count'],
        ];

        // Terapkan filter pencarian teks SETELAH ranking agar peringkat asli siswa tetap terjaga
        $displayRows = $rankedRows;
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $displayRows = array_values(array_filter($rankedRows, function (array $r) use ($needle) {
                return str_contains(mb_strtolower($r['nama_lengkap']), $needle)
                    || str_contains(mb_strtolower($r['nama_bersih']), $needle)
                    || str_contains(mb_strtolower($r['nisn']), $needle)
                    || str_contains(mb_strtolower($r['kelas']), $needle)
                    || str_contains(mb_strtolower($r['kamar']), $needle);
            }));
        }

        return [
            'tabs'             => $tabs,
            'activeTab'        => $activeTab,
            'isLockedRoom'     => $isLockedRoom,
            'components'       => $components,
            'componentLabel'   => self::componentSummaryLabel($components),
            'period'           => $period,
            'kelasOptions'     => $kelasOptions,
            'kamarOptions'     => $kamarOptions,
            'filters'          => [
                'jenjang'    => $activeTab['key'],
                'periode'    => $period['periode'],
                'start_date' => $period['start_date'],
                'end_date'   => $period['end_date'],
                'kelas'      => $filterKelas,
                'kamar'      => $filterKamar,
                'gender'     => $filterGender,
                'search'     => $search,
            ],
            'stats'            => $stats,
            'podiumTop3'       => $podiumTop3,
            'perluPembinaan'   => $perluPembinaan,
            'rows'             => $displayRows,
            'allRankedRows'    => $rankedRows,
        ];
    }

    /**
     * Ambil rincian lengkap riwayat poin untuk 1 siswa (untuk Modal Detail).
     *
     * @return array<string, mixed>
     */
    public function getDetailSiswa(
        Siswa $siswa,
        string $jenjangKey,
        ?string $periode = 'bulan_ini',
        ?string $startDateInput = null,
        ?string $endDateInput = null,
        ?Carbon $now = null
    ): array {
        $now = $now ? $now->copy() : Carbon::now();
        $siswa->loadMissing(['pendaftaran', 'kelasPengajian']);

        $period = $this->resolvePeriod($periode, $startDateInput, $endDateInput, $now);
        $components = self::componentsForJenjang($jenjangKey);

        $evaluated = $this->evaluateStudents(
            collect([$siswa]),
            $components,
            $period['start'],
            $period['end'],
            $now,
            true
        );

        $row = $evaluated['rows'][0] ?? null;

        // Urutkan riwayat terbaru di atas, lalu urutan kategori (sholat -> sekolah -> pengajian)
        $riwayat = $row['riwayat'] ?? [];
        usort($riwayat, function (array $a, array $b) {
            if ($a['tanggal'] !== $b['tanggal']) {
                return strcmp($b['tanggal'], $a['tanggal']);
            }
            if ($a['sort_order'] !== $b['sort_order']) {
                return $b['sort_order'] <=> $a['sort_order'];
            }

            return 0;
        });

        return [
            'siswa' => [
                'id'           => $siswa->id,
                'nama_lengkap' => $siswa->nama_lengkap,
                'nama_bersih'  => RekapPondokController::cleanStudentName($siswa->nama_lengkap),
                'nisn'         => $siswa->pendaftaran?->nisn ?: ($siswa->nisn ?: '-'),
                'jenjang'      => $siswa->jenjang ?: ($siswa->pendaftaran?->jenjang ?: 'Reguler'),
                'kelas'        => $siswa->kelas ?: '-',
                'kamar'        => $siswa->kamar ?: '-',
                'gender'       => RekapPondokController::normalizeGender($siswa) ?: '-',
            ],
            'period'          => [
                'periode'    => $period['periode'],
                'label'      => $period['label'],
                'start_date' => $period['start_date'],
                'end_date'   => $period['end_date'],
            ],
            'components'      => $components,
            'component_label' => self::componentSummaryLabel($components),
            'summary'         => $row ? [
                'total_poin'         => $row['total_poin'],
                'poin_sholat'        => $row['poin_sholat'],
                'poin_sekolah'       => $row['poin_sekolah'],
                'poin_pengajian'     => $row['poin_pengajian'],
                'total_hadir'        => $row['total_hadir'],
                'total_terlambat'    => $row['total_terlambat'],
                'total_izin'         => $row['total_izin'],
                'total_alpa'         => $row['total_alpa'],
                'total_sesi'              => $row['total_sesi'],
                'tingkat_ketertiban'      => $row['tingkat_ketertiban'],
                'avg_sholat_offset_sec'   => $row['avg_sholat_offset_sec'],
                'avg_sholat_offset_label' => $row['avg_sholat_offset_label'],
                'avg_sholat_offset_title' => $row['avg_sholat_offset_title'],
                'predikat'                => $row['predikat'],
                'predikat_badge'          => $row['predikat_badge'],
                'sholat'                  => $row['sholat'],
                'sekolah'                 => $row['sekolah'],
                'pengajian'               => $row['pengajian'],
            ] : null,
            'riwayat'         => $riwayat,
        ];
    }

    /**
     * Evaluator inti berbasis batch query (tanpa N+1) untuk sekumpulan siswa.
     *
     * @param Collection<int, Siswa> $students
     * @param array{sholat: bool, sekolah: bool, pengajian: bool} $components
     * @return array{rows: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    private function evaluateStudents(
        Collection $students,
        array $components,
        Carbon $startDate,
        Carbon $endDate,
        Carbon $now,
        bool $includeRiwayat
    ): array {
        $studentIds = $students->pluck('id')->all();
        $startStr   = $startDate->toDateString();
        $endStr     = $endDate->toDateString();
        $todayStr   = $now->toDateString();

        // Tanggal akhir efektif untuk sholat tidak boleh melebihi hari ini
        $effectiveEndStr = $endStr < $todayStr ? $endStr : $todayStr;

        // ------------------------------------------------------------------
        // 1. BATCH DATA SHOLAT + PERIZINAN (hanya jika komponen sholat aktif)
        // ------------------------------------------------------------------
        $activeSholatSlots = [];       // [$dateStr][$slotKey] => true
        $sholatTapsByStudent = [];     // [$siswaId][$dateStr][$slotKey] => Presensi
        $evalDates = [];
        $izinIndex = [
            'sakit_by_id'     => [],
            'sakit_by_name'   => [],
            'sambang_by_id'   => [],
            'sambang_by_name' => [],
            'haid_by_id'      => [],
            'haid_by_name'    => [],
        ];

        $activeSholatSlotCount = 0;

        if (!empty($components['sholat']) && !empty($studentIds) && $startStr <= $effectiveEndStr) {
            $cursor = Carbon::parse($startStr);
            $limitDate = Carbon::parse($effectiveEndStr);
            while ($cursor->lte($limitDate)) {
                $evalDates[] = $cursor->toDateString();
                $cursor->addDay();
            }

            // Ambil tap sholat santri dengan kolom selektif agar hemat RAM di rentang semester
            $allSholatPresensis = Presensi::with('sesi:id,kode_sesi,nama_sesi,kategori,jam_mulai,jam_selesai')
                ->select(['id', 'entitas_id', 'sesi_id', 'waktu_tap', 'device_id', 'status_kehadiran'])
                ->where('tipe_entitas', 'santri')
                ->whereBetween('waktu_tap', [
                    $startDate->copy()->startOfDay()->toDateTimeString(),
                    Carbon::parse($effectiveEndStr)->endOfDay()->toDateTimeString(),
                ])
                ->orderBy('waktu_tap', 'asc')
                ->get();

            $studentIdLookup = array_flip($studentIds);

            foreach ($allSholatPresensis as $tap) {
                if (!$this->isSholatPresensi($tap)) {
                    continue;
                }

                $dStr = $tap->waktu_tap ? $tap->waktu_tap->toDateString() : null;
                if (!$dStr) {
                    continue;
                }

                $slotKey = RekapPondokController::detectSlotSholat($tap->sesi, $tap->waktu_tap);
                if (!$slotKey || !isset(RekapPondokController::SHOLAT_SLOTS[$slotKey])) {
                    continue;
                }

                // Tandai slot waktu ini aktif pada tanggal tersebut (hari efektif, bukan libur/RFID mati)
                if (!isset($activeSholatSlots[$dStr][$slotKey])) {
                    $activeSholatSlots[$dStr][$slotKey] = true;
                    $activeSholatSlotCount++;
                }

                // Simpan hanya milik siswa yang sedang dievaluasi
                if (!isset($studentIdLookup[$tap->entitas_id])) {
                    continue;
                }

                $existing = $sholatTapsByStudent[$tap->entitas_id][$dStr][$slotKey] ?? null;
                if (!$existing) {
                    $sholatTapsByStudent[$tap->entitas_id][$dStr][$slotKey] = $tap;
                } elseif ($tap->device_id === 'manual_admin') {
                    // Override manual pengurus selalu diprioritaskan
                    $sholatTapsByStudent[$tap->entitas_id][$dStr][$slotKey] = $tap;
                }
            }

            // Batch load perizinan (Sakit, Sambang, Haid) dengan half-open range sargable lalu indeks agar O(1) per santri
            $effectiveEndNextStr = Carbon::parse($effectiveEndStr)->addDay()->toDateString();
            $sakits = PerizinanSakit::where('tanggal_sakit', '<', $effectiveEndNextStr)
                ->where(function ($q) use ($startStr) {
                    $q->where('tanggal_sakit', '>=', $startStr)
                      ->orWhere('status', 'sakit');
                })
                ->get();
            foreach ($sakits as $sk) {
                if ($sk->siswa_id) {
                    $izinIndex['sakit_by_id'][$sk->siswa_id][] = $sk;
                }
                $nm = mb_strtolower(trim((string) $sk->nama));
                if ($nm !== '') {
                    $izinIndex['sakit_by_name'][$nm][] = $sk;
                }
            }

            $sambangs = PerizinanSambang::where('tanggal_mulai', '<', $effectiveEndNextStr)
                ->where('tanggal_kembali', '>=', $startStr)
                ->get();
            foreach ($sambangs as $sb) {
                if ($sb->siswa_id) {
                    $izinIndex['sambang_by_id'][$sb->siswa_id][] = $sb;
                }
                $nm = mb_strtolower(trim((string) $sb->nama));
                if ($nm !== '') {
                    $izinIndex['sambang_by_name'][$nm][] = $sb;
                }
            }

            $haids = PerizinanHaid::where('tanggal_mulai', '<', $effectiveEndNextStr)
                ->where(function ($q) use ($startStr) {
                    $q->whereNull('tanggal_selesai')
                      ->orWhere('tanggal_selesai', '>=', $startStr)
                      ->orWhere('status', 'sedang_haid');
                })
                ->get();
            foreach ($haids as $hd) {
                if ($hd->siswa_id) {
                    $izinIndex['haid_by_id'][$hd->siswa_id][] = $hd;
                }
                $nm = mb_strtolower(trim((string) $hd->nama));
                if ($nm !== '') {
                    $izinIndex['haid_by_name'][$nm][] = $hd;
                }
            }
        }

        // ------------------------------------------------------------------
        // 2. BATCH DATA ABSENSI SEKOLAH (dari Jurnal Mengajar yang diisi guru)
        // ------------------------------------------------------------------
        $sekolahByStudent = [];
        $uniqueJurnalSekolahIds = [];

        if (!empty($components['sekolah']) && !empty($studentIds)) {
            $sekolahRecords = JurnalAbsensi::query()
                ->select([
                    'jurnal_absensis.id',
                    'jurnal_absensis.jurnal_id',
                    'jurnal_absensis.siswa_id',
                    'jurnal_absensis.status',
                    'jurnal_absensis.keterangan',
                    'jurnals.tanggal as jurnal_tanggal',
                    'jurnals.mata_pelajaran',
                    'jurnals.jam_ke',
                    'jurnals.nama_guru',
                ])
                ->join('jurnals', 'jurnals.id', '=', 'jurnal_absensis.jurnal_id')
                ->whereIn('jurnal_absensis.siswa_id', $studentIds)
                ->whereDate('jurnals.tanggal', '>=', $startStr)
                ->whereDate('jurnals.tanggal', '<=', $endStr)
                ->orderBy('jurnals.tanggal', 'asc')
                ->orderBy('jurnals.id', 'asc')
                ->get();

            foreach ($sekolahRecords as $rec) {
                $sekolahByStudent[$rec->siswa_id][] = $rec;
                $uniqueJurnalSekolahIds[$rec->jurnal_id] = true;
            }
        }

        // ------------------------------------------------------------------
        // 3. BATCH DATA ABSENSI PENGAJIAN (dari Jurnal Mengaji yang diisi pengajar)
        // ------------------------------------------------------------------
        $pengajianByStudent = [];
        $uniqueJurnalPengajianIds = [];

        if (!empty($components['pengajian']) && !empty($studentIds)) {
            $pengajianRecords = PondokJurnalAbsensi::query()
                ->select([
                    'pondok_jurnal_absensis.id',
                    'pondok_jurnal_absensis.jurnal_mengaji_id',
                    'pondok_jurnal_absensis.siswa_id',
                    'pondok_jurnal_absensis.status',
                    'pondok_jurnal_absensis.keterangan',
                    'pondok_jurnal_mengajis.tanggal as jurnal_tanggal',
                    'pondok_jurnal_mengajis.sesi_pengajian',
                    'pondok_jurnal_mengajis.nama_pengajar',
                ])
                ->join('pondok_jurnal_mengajis', 'pondok_jurnal_mengajis.id', '=', 'pondok_jurnal_absensis.jurnal_mengaji_id')
                ->whereIn('pondok_jurnal_absensis.siswa_id', $studentIds)
                ->whereDate('pondok_jurnal_mengajis.tanggal', '>=', $startStr)
                ->whereDate('pondok_jurnal_mengajis.tanggal', '<=', $endStr)
                ->orderBy('pondok_jurnal_mengajis.tanggal', 'asc')
                ->orderBy('pondok_jurnal_mengajis.id', 'asc')
                ->get();

            foreach ($pengajianRecords as $rec) {
                $pengajianByStudent[$rec->siswa_id][] = $rec;
                $uniqueJurnalPengajianIds[$rec->jurnal_mengaji_id] = true;
            }
        }

        // ------------------------------------------------------------------
        // 4. AKUMULASI POIN PER SISWA
        // ------------------------------------------------------------------
        $slotOrderMap = [
            'subuh'   => 10,
            'dzuhur'  => 20,
            'ashar'   => 30,
            'maghrib' => 40,
            'isya'    => 50,
        ];

        $rows = [];

        foreach ($students as $siswa) {
            $sholatStat    = [
                'h'                => 0,
                't'                => 0,
                'i'                => 0,
                'a'                => 0,
                'poin'             => 0,
                'sesi'             => 0,
                'avg_offset_sec'   => null,
                'avg_offset_label' => null,
                'avg_offset_title' => null,
            ];
            $sekolahStat   = ['h' => 0, 't' => 0, 'i' => 0, 'a' => 0, 'poin' => 0, 'sesi' => 0];
            $pengajianStat = ['h' => 0, 't' => 0, 'i' => 0, 'a' => 0, 'poin' => 0, 'sesi' => 0];
            $sholatOffsetSumSec = 0.0;
            $sholatOffsetCount  = 0;
            $riwayat = [];

            // A. Evaluasi Sholat (maks 5 slot/hari)
            if (!empty($components['sholat'])) {
                foreach ($evalDates as $dStr) {
                    $tapsToday = $sholatTapsByStudent[$siswa->id][$dStr] ?? [];
                    $izinInfo  = null;
                    $izinChecked = false;

                    foreach (RekapPondokController::SHOLAT_SLOTS as $slotKey => $slotMeta) {
                        $tap = $tapsToday[$slotKey] ?? null;

                        if ($tap) {
                            $stK = strtolower(trim((string) $tap->status_kehadiran));
                            $jamTapStr = $tap->waktu_tap ? $tap->waktu_tap->format('H:i') : '-';

                            if ($stK === 'alpa' || $stK === 'alpha') {
                                $sholatStat['a']++;
                                $sholatStat['poin'] += self::POIN_ALPA;
                                $sholatStat['sesi']++;
                                $rStatus = 'alpa';
                                $rLabel  = 'Alpha';
                                $rPoin   = self::POIN_ALPA;
                                $rKet    = 'Dicatat tidak hadir oleh pengurus';
                            } elseif (in_array($stK, ['izin', 'sakit', 'haid'], true)) {
                                $sholatStat['i']++;
                                $sholatStat['poin'] += self::POIN_IZIN;
                                $sholatStat['sesi']++;
                                $rStatus = $stK;
                                $rLabel  = ucfirst($stK);
                                $rPoin   = self::POIN_IZIN;
                                $rKet    = $stK === 'haid' ? 'Udzur syar\'i (Haid)' : 'Izin resmi (' . ucfirst($stK) . ')';
                            } else {
                                $isLate = ($stK === 'terlambat');
                                $jamMulaiRef = ($tap->sesi && !empty($tap->sesi->jam_mulai))
                                    ? (string) $tap->sesi->jam_mulai
                                    : ($slotMeta['jam_mulai'] ?? null);
                                $jamMulaiDt = null;
                                if ($jamMulaiRef && $tap->waktu_tap) {
                                    try {
                                        $jamMulaiDt = Carbon::parse($dStr . ' ' . $jamMulaiRef);
                                        if (!$isLate && $tap->sesi && !empty($tap->sesi->jam_mulai)) {
                                            $toleransi = (int) ($tap->sesi->toleransi_menit ?? 15);
                                            if ($tap->waktu_tap->gt($jamMulaiDt->copy()->addMinutes($toleransi))) {
                                                $isLate = true;
                                            }
                                        }
                                    } catch (\Throwable $e) {
                                        $jamMulaiDt = null;
                                    }
                                }

                                // Hitung selisih waktu kedatangan (hanya tap RFID asli, bukan input manual pengurus)
                                if ($jamMulaiDt && $tap->waktu_tap && $tap->device_id !== 'manual_admin') {
                                    $offsetSec = (float) $jamMulaiDt->diffInSeconds($tap->waktu_tap, false);
                                    $sholatOffsetSumSec += $offsetSec;
                                    $sholatOffsetCount++;
                                }

                                if ($isLate) {
                                    $sholatStat['t']++;
                                    $sholatStat['poin'] += self::POIN_TERLAMBAT;
                                    $sholatStat['sesi']++;
                                    $rStatus = 'terlambat';
                                    $rLabel  = 'Terlambat';
                                    $rPoin   = self::POIN_TERLAMBAT;
                                    $rKet    = $tap->device_id === 'manual_admin'
                                        ? 'Dicatat terlambat oleh pengurus'
                                        : "Tap pukul {$jamTapStr} WIB (Terlambat)";
                                } else {
                                    $sholatStat['h']++;
                                    $sholatStat['poin'] += self::POIN_HADIR;
                                    $sholatStat['sesi']++;
                                    $rStatus = 'hadir';
                                    $rLabel  = 'Hadir';
                                    $rPoin   = self::POIN_HADIR;
                                    $rKet    = $tap->device_id === 'manual_admin'
                                        ? 'Dicatat hadir oleh pengurus'
                                        : "Tap pukul {$jamTapStr} WIB (Tepat Waktu)";
                                }
                            }

                            if ($includeRiwayat) {
                                $riwayat[] = [
                                    'tanggal'        => $dStr,
                                    'tanggal_label'  => Carbon::parse($dStr)->locale('id')->translatedFormat('d M Y'),
                                    'kategori'       => 'sholat',
                                    'kategori_label' => 'Sholat',
                                    'sesi'           => 'Sholat ' . $slotMeta['label'],
                                    'status'         => $rStatus,
                                    'status_label'   => $rLabel,
                                    'poin'           => $rPoin,
                                    'keterangan'     => $rKet,
                                    'sort_order'     => $slotOrderMap[$slotKey] ?? 10,
                                ];
                            }
                            continue;
                        }

                        // Tidak ada tap: HANYA evaluasi bila slot aktif pada hari itu DAN waktu slot sudah selesai
                        if (empty($activeSholatSlots[$dStr][$slotKey])) {
                            continue;
                        }

                        if (!$this->hasSholatSlotPassed($dStr, $slotMeta, $now)) {
                            continue;
                        }

                        if (!$izinChecked) {
                            $izinInfo = $this->findStudentIzinFast($siswa, $dStr, $izinIndex);
                            $izinChecked = true;
                        }

                        if ($izinInfo) {
                            $sholatStat['i']++;
                            $sholatStat['poin'] += self::POIN_IZIN;
                            $sholatStat['sesi']++;

                            if ($includeRiwayat) {
                                $riwayat[] = [
                                    'tanggal'        => $dStr,
                                    'tanggal_label'  => Carbon::parse($dStr)->locale('id')->translatedFormat('d M Y'),
                                    'kategori'       => 'sholat',
                                    'kategori_label' => 'Sholat',
                                    'sesi'           => 'Sholat ' . $slotMeta['label'],
                                    'status'         => $izinInfo['status'],
                                    'status_label'   => ucfirst($izinInfo['status']),
                                    'poin'           => self::POIN_IZIN,
                                    'keterangan'     => $izinInfo['label'],
                                    'sort_order'     => $slotOrderMap[$slotKey] ?? 10,
                                ];
                            }
                        } else {
                            $sholatStat['a']++;
                            $sholatStat['poin'] += self::POIN_ALPA;
                            $sholatStat['sesi']++;

                            if ($includeRiwayat) {
                                $riwayat[] = [
                                    'tanggal'        => $dStr,
                                    'tanggal_label'  => Carbon::parse($dStr)->locale('id')->translatedFormat('d M Y'),
                                    'kategori'       => 'sholat',
                                    'kategori_label' => 'Sholat',
                                    'sesi'           => 'Sholat ' . $slotMeta['label'],
                                    'status'         => 'alpa',
                                    'status_label'   => 'Tidak Absen',
                                    'poin'           => self::POIN_ALPA,
                                    'keterangan'     => 'Tidak absen sholat tanpa keterangan',
                                    'sort_order'     => $slotOrderMap[$slotKey] ?? 10,
                                ];
                            }
                        }
                    }
                }
            }

            // B. Evaluasi Absensi Sekolah (Jurnal Mengajar Guru)
            if (!empty($components['sekolah'])) {
                foreach (($sekolahByStudent[$siswa->id] ?? []) as $rec) {
                    $st = strtolower(trim((string) $rec->status));
                    [$bucket, $poin, $statusLabel] = $this->scoreAttendanceStatus($st);

                    $sekolahStat[$bucket]++;
                    $sekolahStat['poin'] += $poin;
                    $sekolahStat['sesi']++;

                    if ($includeRiwayat) {
                        $dStr = Carbon::parse($rec->jurnal_tanggal)->toDateString();
                        $jamInfo = trim((string) ($rec->jam_ke ?? ''));
                        $sesiText = trim((string) ($rec->mata_pelajaran ?: 'Pelajaran Sekolah'))
                            . ($jamInfo !== '' ? " ({$jamInfo})" : '');
                        $ket = trim((string) ($rec->keterangan ?? ''));
                        if ($ket === '' && !empty($rec->nama_guru)) {
                            $ket = 'Guru: ' . $rec->nama_guru;
                        }

                        $riwayat[] = [
                            'tanggal'        => $dStr,
                            'tanggal_label'  => Carbon::parse($dStr)->locale('id')->translatedFormat('d M Y'),
                            'kategori'       => 'sekolah',
                            'kategori_label' => 'Sekolah',
                            'sesi'           => $sesiText,
                            'status'         => $st ?: 'hadir',
                            'status_label'   => $statusLabel,
                            'poin'           => $poin,
                            'keterangan'     => $ket !== '' ? $ket : '-',
                            'sort_order'     => 60,
                        ];
                    }
                }
            }

            // C. Evaluasi Absensi Pengajian (Jurnal Mengaji Pengajar)
            if (!empty($components['pengajian'])) {
                foreach (($pengajianByStudent[$siswa->id] ?? []) as $rec) {
                    $st = strtolower(trim((string) $rec->status));
                    [$bucket, $poin, $statusLabel] = $this->scoreAttendanceStatus($st);

                    $pengajianStat[$bucket]++;
                    $pengajianStat['poin'] += $poin;
                    $pengajianStat['sesi']++;

                    if ($includeRiwayat) {
                        $dStr = Carbon::parse($rec->jurnal_tanggal)->toDateString();
                        $sesiLabel = $this->formatSesiPengajianLabel($rec->sesi_pengajian);
                        $ket = trim((string) ($rec->keterangan ?? ''));
                        if ($ket === '' && !empty($rec->nama_pengajar)) {
                            $ket = 'Pengajar: ' . $rec->nama_pengajar;
                        }

                        $riwayat[] = [
                            'tanggal'        => $dStr,
                            'tanggal_label'  => Carbon::parse($dStr)->locale('id')->translatedFormat('d M Y'),
                            'kategori'       => 'pengajian',
                            'kategori_label' => 'Pengajian',
                            'sesi'           => $sesiLabel,
                            'status'         => $st ?: 'hadir',
                            'status_label'   => $statusLabel,
                            'poin'           => $poin,
                            'keterangan'     => $ket !== '' ? $ket : '-',
                            'sort_order'     => 70,
                        ];
                    }
                }
            }

            $avgSholatOffsetSec = $sholatOffsetCount > 0
                ? round($sholatOffsetSumSec / $sholatOffsetCount, 1)
                : null;
            [$avgSholatOffsetLabel, $avgSholatOffsetTitle] = self::formatSholatOffset($avgSholatOffsetSec);
            $sholatStat['avg_offset_sec']   = $avgSholatOffsetSec;
            $sholatStat['avg_offset_label'] = $avgSholatOffsetLabel;
            $sholatStat['avg_offset_title'] = $avgSholatOffsetTitle;

            $totalHadir     = $sholatStat['h'] + $sekolahStat['h'] + $pengajianStat['h'];
            $totalTerlambat = $sholatStat['t'] + $sekolahStat['t'] + $pengajianStat['t'];
            $totalIzin      = $sholatStat['i'] + $sekolahStat['i'] + $pengajianStat['i'];
            $totalAlpa      = $sholatStat['a'] + $sekolahStat['a'] + $pengajianStat['a'];
            $totalSesi      = $sholatStat['sesi'] + $sekolahStat['sesi'] + $pengajianStat['sesi'];
            $totalPoin      = $sholatStat['poin'] + $sekolahStat['poin'] + $pengajianStat['poin'];
            $tingkatPersen  = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100, 1) : 0.0;

            [$predikat, $predikatBadge] = $this->determinePredikat($totalSesi, $totalPoin, $totalAlpa, $tingkatPersen);

            $row = [
                'siswa_id'                => $siswa->id,
                'nisn'                    => $siswa->pendaftaran?->nisn ?: ($siswa->nisn ?: '-'),
                'nama_lengkap'            => $siswa->nama_lengkap,
                'nama_bersih'             => RekapPondokController::cleanStudentName($siswa->nama_lengkap),
                'jenjang'                 => $siswa->jenjang ?: ($siswa->pendaftaran?->jenjang ?: 'Reguler'),
                'kelas'                   => $siswa->kelas ?: '-',
                'kamar'                   => $siswa->kamar ?: '-',
                'gender'                  => RekapPondokController::normalizeGender($siswa) ?: '-',
                'poin_sholat'             => $sholatStat['poin'],
                'poin_sekolah'            => $sekolahStat['poin'],
                'poin_pengajian'          => $pengajianStat['poin'],
                'total_poin'              => $totalPoin,
                'total_hadir'             => $totalHadir,
                'total_terlambat'         => $totalTerlambat,
                'total_izin'              => $totalIzin,
                'total_alpa'              => $totalAlpa,
                'total_sesi'              => $totalSesi,
                'tingkat_ketertiban'      => $tingkatPersen,
                'avg_sholat_offset_sec'   => $avgSholatOffsetSec,
                'avg_sholat_offset_label' => $avgSholatOffsetLabel,
                'avg_sholat_offset_title' => $avgSholatOffsetTitle,
                'predikat'                => $predikat,
                'predikat_badge'          => $predikatBadge,
                'sholat'                  => $sholatStat,
                'sekolah'                 => $sekolahStat,
                'pengajian'               => $pengajianStat,
                'peringkat'               => 0,
            ];

            if ($includeRiwayat) {
                $row['riwayat'] = $riwayat;
            }

            $rows[] = $row;
        }

        return [
            'rows' => $rows,
            'meta' => [
                'active_sholat_slot_count' => $activeSholatSlotCount,
                'jurnal_sekolah_count'     => count($uniqueJurnalSekolahIds),
                'jurnal_pengajian_count'   => count($uniqueJurnalPengajianIds),
            ],
        ];
    }

    /**
     * Format rata-rata selisih waktu kedatangan sholat terhadap jam_mulai sesi.
     * Negatif = datang lebih awal dari jadwal; positif = setelah jam mulai.
     *
     * @return array{0: ?string, 1: ?string} [labelSingkat, tooltipLengkap]
     */
    public static function formatSholatOffset(?float $avgSec): array
    {
        if ($avgSec === null) {
            return [null, null];
        }

        $rounded = (int) round($avgSec);
        $absSec  = abs($rounded);

        if ($absSec < 30) {
            return ['Tepat', 'Rata-rata tap tepat pada jam mulai sholat'];
        }

        $mins = intdiv($absSec, 60);
        $secs = $absSec % 60;
        $sign = $rounded < 0 ? '-' : '+';

        if ($mins > 0) {
            $short = $sign . (int) round($absSec / 60) . ' mnt';
            $detailDur = $secs > 0 ? "{$mins} mnt {$secs} dtk" : "{$mins} menit";
        } else {
            $short = $sign . $secs . ' dtk';
            $detailDur = "{$secs} detik";
        }

        $title = $rounded < 0
            ? "Rata-rata datang {$detailDur} lebih awal dari jam mulai sholat"
            : "Rata-rata tap {$detailDur} setelah jam mulai sholat";

        return [$short, $title];
    }

    /**
     * Comparator klasemen sesuai aturan tie-breaker:
     * 1. Total Poin tertinggi
     * 2. Jumlah Alpha (-1) paling sedikit
     * 3. Jumlah Hadir (+1) paling banyak
     * 4. Rata-rata kedatangan sholat paling awal (selisih waktu_tap - jam_mulai paling kecil)
     * 5. Jumlah Terlambat (0) paling sedikit
     * 6. Urutan abjad nama
     */
    public static function compareKlasemenRows(array $a, array $b): int
    {
        if ($b['total_poin'] !== $a['total_poin']) {
            return $b['total_poin'] <=> $a['total_poin'];
        }
        if ($a['total_alpa'] !== $b['total_alpa']) {
            return $a['total_alpa'] <=> $b['total_alpa'];
        }
        if ($b['total_hadir'] !== $a['total_hadir']) {
            return $b['total_hadir'] <=> $a['total_hadir'];
        }

        $offA = $a['avg_sholat_offset_sec'] ?? null;
        $offB = $b['avg_sholat_offset_sec'] ?? null;
        if ($offA !== null && $offB !== null && $offA !== $offB) {
            return $offA <=> $offB; // Lebih kecil (lebih awal) lebih tinggi
        }
        if ($offA !== null && $offB === null) {
            return -1;
        }
        if ($offA === null && $offB !== null) {
            return 1;
        }

        if ($a['total_terlambat'] !== $b['total_terlambat']) {
            return $a['total_terlambat'] <=> $b['total_terlambat'];
        }

        return strcasecmp((string) $a['nama_bersih'], (string) $b['nama_bersih']);
    }

    /**
     * Ambil seluruh siswa aktif untuk tab jenjang tertentu secara ketat.
     *
     * @param array<string, mixed> $tab
     * @return Collection<int, Siswa>
     */
    private function getActiveStudentsForTab(array $tab): Collection
    {
        $allActive = Siswa::with(['pendaftaran', 'kelasPengajian'])
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '')
                  ->orWhereRaw('LOWER(TRIM(status)) NOT IN (' . implode(',', array_fill(0, count(self::INACTIVE_STATUSES), '?')) . ')', self::INACTIVE_STATUSES);
            })
            ->orderBy('nama_lengkap')
            ->get();

        $tabKey = $tab['key'];

        if ($tabKey === 'reguler') {
            $formalCompactAliases = $this->allFormalCompactAliases();

            return $allActive->filter(function (Siswa $s) use ($formalCompactAliases) {
                $rawJ = trim((string) ($s->jenjang ?: ($s->pendaftaran?->jenjang ?: '')));
                $norm = self::normalizeKey($rawJ);

                if ($norm === '' || in_array($norm, self::REGULER_KEYS, true)) {
                    return true;
                }

                // Pastikan siswa lembaga formal (SMP, SMA, SD IT, RA, dll) TIDAK masuk Reguler
                if (isset($formalCompactAliases[$norm])) {
                    return false;
                }
                foreach (self::STANDARD_FORMAL_KEYS as $fk) {
                    if ($norm === $fk || str_starts_with($norm, $fk)) {
                        return false;
                    }
                }

                return str_contains($norm, 'reguler') || str_contains($norm, 'pondok');
            })->values();
        }

        // Formal school tab (SMP, SMA, SD IT, RA, dst.)
        $aliases = Lembaga::jenjangAliasesForRoom($tab['lembaga_kode'] ?: $tab['jenjang_key']);
        $compactTargets = [
            $tabKey => true,
            self::normalizeKey($tab['jenjang_key']) => true,
            self::normalizeKey($tab['lembaga_kode']) => true,
        ];
        foreach ($aliases as $al) {
            $c = self::normalizeKey($al);
            if ($c !== '') {
                $compactTargets[$c] = true;
            }
        }

        return $allActive->filter(function (Siswa $s) use ($compactTargets) {
            $candidates = [
                self::normalizeKey((string) $s->jenjang),
                self::normalizeKey((string) ($s->pendaftaran?->jenjang ?? '')),
            ];
            foreach ($candidates as $cand) {
                if ($cand !== '' && isset($compactTargets[$cand])) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * Kumpulan alias formal (normalized compact) agar filter Reguler akurat.
     *
     * @return array<string, bool>
     */
    private function allFormalCompactAliases(): array
    {
        $map = [];
        foreach (self::STANDARD_FORMAL_KEYS as $k) {
            $map[$k] = true;
        }
        foreach (Lembaga::formalOptions() as $lemb) {
            foreach (Lembaga::jenjangAliasesForRoom($lemb->kode) as $alias) {
                $c = self::normalizeKey($alias);
                if ($c !== '') {
                    $map[$c] = true;
                }
            }
        }

        return $map;
    }

    /**
     * Cek apakah catatan Presensi merupakan presensi Sholat (bukan Pengajian/Makan/Sekolah).
     */
    private function isSholatPresensi(Presensi $tap): bool
    {
        $sesi = $tap->sesi;
        if ($sesi) {
            $kat = strtolower(trim((string) $sesi->kategori));
            if ($kat !== '') {
                return $kat === 'sholat';
            }

            $kodeNama = strtolower(trim((string) $sesi->kode_sesi . ' ' . $sesi->nama_sesi));
            foreach (['pengajian', 'ngaji', 'makan', 'sekolah', 'apel', 'ekskul'] as $nonSholat) {
                if (str_contains($kodeNama, $nonSholat)) {
                    return false;
                }
            }
        }

        return RekapPondokController::detectSlotSholat($sesi, $tap->waktu_tap) !== null;
    }

    /**
     * Cek apakah slot sholat pada tanggal tertentu sudah selesai (lewat).
     */
    private function hasSholatSlotPassed(string $dateStr, array $slotMeta, Carbon $now): bool
    {
        $todayStr = $now->toDateString();
        if ($dateStr < $todayStr) {
            return true;
        }
        if ($dateStr > $todayStr) {
            return false;
        }

        $jamAkhir = $slotMeta['jam_akhir'] ?? '23:59';
        try {
            $slotEnd = Carbon::parse($dateStr . ' ' . $jamAkhir);
            return $now->gte($slotEnd);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Cek izin santri (Sakit / Sambang / Haid) pada tanggal tertentu dengan index O(1).
     *
     * @param array<string, array<mixed>> $izinIndex
     * @return array{status: string, label: string}|null
     */
    private function findStudentIzinFast(Siswa $siswa, string $dateStr, array $izinIndex): ?array
    {
        $sid = $siswa->id;
        $nmLower = mb_strtolower(trim((string) $siswa->nama_lengkap));

        // 1. Sakit
        $sakitPool = array_merge(
            $izinIndex['sakit_by_id'][$sid] ?? [],
            $izinIndex['sakit_by_name'][$nmLower] ?? []
        );
        foreach ($sakitPool as $sk) {
            if (!$sk->tanggal_sakit) {
                continue;
            }
            $tgl = $sk->tanggal_sakit->toDateString();
            if ($tgl === $dateStr || ($tgl <= $dateStr && $sk->status === 'sakit')) {
                return [
                    'status' => 'sakit',
                    'label'  => 'Sakit: ' . ($sk->sakit ?: ($sk->keterangan ?: 'Rawat/Istirahat')),
                ];
            }
        }

        // 2. Sambang / Pulang
        $sambangPool = array_merge(
            $izinIndex['sambang_by_id'][$sid] ?? [],
            $izinIndex['sambang_by_name'][$nmLower] ?? []
        );
        foreach ($sambangPool as $sb) {
            if (!$sb->tanggal_mulai || !$sb->tanggal_kembali) {
                continue;
            }
            $mulai = $sb->tanggal_mulai->toDateString();
            $kembali = $sb->tanggal_kembali->toDateString();
            if ($dateStr >= $mulai && $dateStr <= $kembali) {
                return [
                    'status' => 'izin',
                    'label'  => 'Izin: ' . ($sb->keterangan ?: 'Sambang / Pulang'),
                ];
            }
        }

        // 3. Haid (Udzur Syar'i)
        $haidPool = array_merge(
            $izinIndex['haid_by_id'][$sid] ?? [],
            $izinIndex['haid_by_name'][$nmLower] ?? []
        );
        foreach ($haidPool as $hd) {
            if ($hd->isActiveOn($dateStr)) {
                return [
                    'status' => 'haid',
                    'label'  => 'Udzur Syar\'i: Haid' . ($hd->keterangan ? ' (' . $hd->keterangan . ')' : ''),
                ];
            }
        }

        return null;
    }

    /**
     * Peta status jurnal sekolah/pengajian -> [bucket, poin, label].
     *
     * @return array{0: string, 1: int, 2: string}
     */
    private function scoreAttendanceStatus(string $status): array
    {
        return match ($status) {
            'hadir'         => ['h', self::POIN_HADIR, 'Hadir'],
            'terlambat'     => ['t', self::POIN_TERLAMBAT, 'Terlambat'],
            'izin'          => ['i', self::POIN_IZIN, 'Izin'],
            'sakit'         => ['i', self::POIN_IZIN, 'Sakit'],
            'haid'          => ['i', self::POIN_IZIN, 'Haid'],
            'alpa', 'alpha' => ['a', self::POIN_ALPA, 'Alpha'],
            default         => ['h', self::POIN_HADIR, ucfirst($status ?: 'Hadir')],
        };
    }

    /**
     * Tentukan predikat ketertiban siswa.
     *
     * @return array{0: string, 1: string}
     */
    private function determinePredikat(int $totalSesi, int $totalPoin, int $totalAlpa, float $tingkatPersen): array
    {
        if ($totalSesi === 0) {
            return ['Belum Ada Data', 'neutral'];
        }
        if ($totalPoin > 0 && $totalAlpa === 0 && $tingkatPersen >= 90.0) {
            return ['Sangat Tertib', 'emerald'];
        }
        if ($totalPoin > 0 && $tingkatPersen >= 75.0) {
            return ['Tertib', 'blue'];
        }
        if ($totalPoin >= 0) {
            return ['Cukup Tertib', 'amber'];
        }

        return ['Perlu Pembinaan', 'rose'];
    }

    /**
     * Format label sesi pengajian untuk modal detail.
     */
    private function formatSesiPengajianLabel(?string $sesi): string
    {
        $raw = trim((string) $sesi);
        if ($raw === '') {
            return 'Pengajian';
        }

        $map = [
            'bada_subuh'   => 'Pengajian Ba\'da Subuh',
            'pagi_1'       => 'Pengajian Pagi 1',
            'pagi_2'       => 'Pengajian Pagi 2',
            'siang'        => 'Pengajian Siang',
            'bada_maghrib' => 'Pengajian Ba\'da Maghrib',
            'malam'        => 'Pengajian Malam',
        ];

        $key = strtolower($raw);
        if (isset($map[$key])) {
            return $map[$key];
        }

        return 'Pengajian ' . ucwords(str_replace(['_', '-'], ' ', $raw));
    }

    /**
     * Opsi filter Kelas sesuai tab jenjang.
     *
     * @param array<string, mixed> $activeTab
     * @param Collection<int, Siswa> $students
     * @return array<int, string>
     */
    private function buildKelasOptions(array $activeTab, Collection $students): array
    {
        if ($activeTab['key'] === 'reguler') {
            return [];
        }

        $list = [];
        try {
            $list = Classroom::where('is_active', true)
                ->forJenjang($activeTab['lembaga_kode'] ?: $activeTab['jenjang_key'])
                ->orderBy('urutan')
                ->orderBy('nama_kelas')
                ->pluck('nama_kelas')
                ->filter()
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            $list = [];
        }

        foreach ($students as $s) {
            $k = trim((string) $s->kelas);
            if ($k !== '' && $k !== '-' && !in_array($k, $list, true)) {
                $list[] = $k;
            }
        }

        return $list;
    }

    /**
     * Opsi filter Kamar sesuai tab jenjang (tampil jika jenjang berasrama / punya data kamar).
     *
     * @param Collection<int, Siswa> $students
     * @param array{sholat: bool, sekolah: bool, pengajian: bool} $components
     * @return array<int, string>
     */
    private function buildKamarOptions(Collection $students, array $components): array
    {
        $fromStudents = $students->pluck('kamar')
            ->map(fn ($k) => trim((string) $k))
            ->filter(fn ($k) => $k !== '' && $k !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (!empty($fromStudents)) {
            return $fromStudents;
        }

        if (!empty($components['sholat'])) {
            try {
                if (class_exists(Kamar::class) && method_exists(Kamar::class, 'daftarNamaKamarAktif')) {
                    return Kamar::daftarNamaKamarAktif(PondokLokasi::activePondokScopeLokasi(auth()->user()))->all();
                }
            } catch (\Throwable $e) {
            }
        }

        return [];
    }

    /**
     * Normalisasi string kunci jenjang/lembaga (tanpa spasi/simbol, huruf kecil).
     */
    public static function normalizeKey(?string $value): string
    {
        return strtolower((string) preg_replace('/[\s_-]+/', '', trim((string) $value)));
    }
}
