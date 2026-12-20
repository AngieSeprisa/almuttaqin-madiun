<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Lembaga;
use App\Models\MasterDevice;
use App\Models\MasterSesi;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\User;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiDashboardController extends Controller
{
    /**
     * Tampilan Utama Dashboard Monitoring Real-Time Multi-Lokasi (NFC / RFID).
     */
    public function index(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');
        $authUser = auth()->user();
        $pondokCtx = PondokLokasi::resolveContext($authUser);
        $scopedFormal = $pondokCtx['formal_lembaga'];
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($authUser);

        $defaultTab = $scopedFormal ? 'sekolah' : 'pondok';
        $initialTab = in_array($request->get('tab'), ['pondok', 'sekolah', 'pegawai'], true)
            ? $request->get('tab')
            : $defaultTab;

        // 1. Ambil Sesi yang sedang aktif saat ini sesuai tab awal & lokasi pondok
        $sesiQuery = MasterSesi::query();
        if ($activeLokasi !== null) {
            $sesiQuery->forLokasiPondok($activeLokasi);
        }
        if ($initialTab === 'pegawai') {
            $sesiQuery->where('kategori', 'pegawai');
        } elseif ($initialTab === 'sekolah') {
            $sesiQuery->where('kategori', 'sekolah');
        } else {
            $sesiQuery->whereNotIn('kategori', ['pegawai', 'sekolah']);
        }

        $activeSesi = (clone $sesiQuery)->where('jam_mulai', '<=', $currentTime)
            ->where('jam_selesai', '>=', $currentTime)
            ->first();

        // Jika tidak ada yang sedang aktif persis jam sekarang, ambil sesi terdekat berikutnya dalam kategori
        if (!$activeSesi) {
            $activeSesi = (clone $sesiQuery)->where('jam_mulai', '>=', $currentTime)
                ->orderBy('jam_mulai', 'asc')
                ->first() ?: (clone $sesiQuery)->first();
        }

        // Fallback global dalam lingkup lokasi jika kategori belum memiliki master_sesis
        if (!$activeSesi) {
            $fbSesi = MasterSesi::forLokasiPondok($activeLokasi);
            $activeSesi = (clone $fbSesi)->where('jam_mulai', '<=', $currentTime)
                ->where('jam_selesai', '>=', $currentTime)
                ->first() ?: $fbSesi->first();
        }

        $allSesis = MasterSesi::forLokasiPondok($activeLokasi)->orderBy('jam_mulai')->get();
        $allDevices = MasterDevice::forLokasiPondok($activeLokasi)->where('status_aktif', true)->get();
        $totalDevicesCount = MasterDevice::forLokasiPondok($activeLokasi)->count();

        // 2. Daftar Kamar untuk Filter Pondok sesuai lokasi aktif
        $kamars = Kamar::daftarNamaKamarAktif($activeLokasi);

        return view('dashboard-presensi', compact(
            'activeSesi',
            'allSesis',
            'allDevices',
            'totalDevicesCount',
            'kamars',
            'initialTab'
        ));
    }

    /**
     * Endpoint API JSON untuk Real-Time Polling (Alpine.js Feed & Summary).
     */
    public function data(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $currentTime = $now->format('H:i:s');
        $today = $now->toDateString();

        $tab = $request->get('tab', 'pondok'); // 'pondok', 'sekolah', 'pegawai'
        $sesiId = $request->get('sesi_id');
        $kamar = $request->get('kamar', 'Reguler');

        $authUser = auth()->user();
        $pondokCtx = PondokLokasi::resolveContext($authUser);
        $scopedFormal = $pondokCtx['formal_lembaga'];
        $activeLokasi = PondokLokasi::activePondokScopeLokasi($authUser);
        $todayStart = Carbon::parse($today)->startOfDay()->toDateTimeString();
        $todayEnd = Carbon::parse($today)->endOfDay()->toDateTimeString();

        // Tentukan sesi (discope ke lokasi pondok aktif bila ada)
        if ($sesiId) {
            $sesi = MasterSesi::forLokasiPondok($activeLokasi)->find($sesiId);
        } else {
            $sesiQuery = MasterSesi::forLokasiPondok($activeLokasi);
            if ($tab === 'pegawai') {
                $sesiQuery->where('kategori', 'pegawai');
            } elseif ($tab === 'sekolah') {
                $sesiQuery->where('kategori', 'sekolah');
            } else {
                $sesiQuery->whereNotIn('kategori', ['pegawai', 'sekolah']);
            }

            $sesi = (clone $sesiQuery)->where('jam_mulai', '<=', $currentTime)
                ->where('jam_selesai', '>=', $currentTime)
                ->first();

            if (!$sesi) {
                $sesi = (clone $sesiQuery)->where('jam_mulai', '>=', $currentTime)
                    ->orderBy('jam_mulai', 'asc')
                    ->first() ?: (clone $sesiQuery)->first();
            }

            if (!$sesi) {
                $sesi = MasterSesi::forLokasiPondok($activeLokasi)
                    ->where('jam_mulai', '<=', $currentTime)
                    ->where('jam_selesai', '>=', $currentTime)
                    ->first() ?: MasterSesi::forLokasiPondok($activeLokasi)->first();
            }
        }

        // Live Feed 12 Tap Terakhir (discope ke room formal maupun lokasi pondok bila aktif)
        $liveFeedsQuery = Presensi::with(['sesi', 'siswa', 'user'])
            ->whereBetween('waktu_tap', [$todayStart, $todayEnd]);

        if ($scopedFormal || $pondokCtx['lokasi_pondok'] !== null) {
            $scopedSiswaIds = Siswa::forActiveContext($authUser)->pluck('id')->all();
            $scopedUserQuery = User::query();
            if ($scopedFormal) {
                $scopedUserQuery->forLembagaModel($scopedFormal);
            } elseif ($activeLokasi !== null) {
                $scopedUserQuery->forLokasiPondok($activeLokasi, true);
            }
            $scopedUserIds = $scopedUserQuery->pluck('id')->all();
            $liveFeedsQuery->where(function ($q) use ($scopedSiswaIds, $scopedUserIds) {
                $q->where(function ($s) use ($scopedSiswaIds) {
                    $s->where('tipe_entitas', 'santri')
                      ->whereIn('entitas_id', empty($scopedSiswaIds) ? [0] : $scopedSiswaIds);
                })->orWhere(function ($u) use ($scopedUserIds) {
                    $u->where('tipe_entitas', 'guru_pegawai')
                      ->whereIn('entitas_id', empty($scopedUserIds) ? [0] : $scopedUserIds);
                });
            });
        }

        $liveFeeds = $liveFeedsQuery
            ->latest('waktu_tap')
            ->take(12)
            ->get()
            ->map(function ($p) {
                $sesiLabel = $p->sesi?->nama_sesi ?? '-';
                if ($p->tipe_entitas === 'guru_pegawai') {
                    if ($p->status_kehadiran === 'pulang' || str_contains(strtoupper((string) $p->sesi?->kode_sesi), 'PULANG')) {
                        $sesiLabel = 'PULANG';
                    } elseif ($p->status_kehadiran === 'hadir' || $p->status_kehadiran === 'terlambat' || str_contains(strtoupper((string) $p->sesi?->kode_sesi), 'MASUK')) {
                        $sesiLabel = 'MASUK';
                    }
                }
                return [
                    'id' => $p->id,
                    'nama' => $p->tipe_entitas === 'santri' ? ($p->siswa?->nama_lengkap ?? 'Santri') : ($p->user?->name ?? 'Pegawai'),
                    'kamar_or_role' => $p->tipe_entitas === 'santri' ? ($p->siswa?->kamar ?? 'Reguler') : 'Guru/Pegawai',
                    'sesi' => $sesiLabel,
                    'waktu' => Carbon::parse($p->waktu_tap)->format('H:i:s'),
                    'status' => $p->status_kehadiran,
                    'tipe' => $p->tipe_entitas,
                ];
            });

        // Hitung Target & Kehadiran Berdasarkan Tab
        $totalTarget = 0;
        $hadirList = collect();
        $waitingList = collect();

        if ($tab === 'pondok') {
            $querySantri = Siswa::where('status', 'aktif');
            if ($scopedFormal) {
                $querySantri->forLembaga($scopedFormal->kode);
            } else {
                $querySantri->forLokasiPondok($activeLokasi ?: PondokLokasi::SEMUA);
            }
            if ($kamar && $kamar !== 'all') {
                $querySantri->where('kamar', $kamar);
            }
            $targetEntities = $querySantri->orderBy('nama_lengkap')->get();
            $totalTarget = $targetEntities->count();

            $presensiMap = Presensi::whereBetween('waktu_tap', [$todayStart, $todayEnd])
                ->when($sesi, fn($q) => $q->where('sesi_id', $sesi->id))
                ->where('tipe_entitas', 'santri')
                ->get()
                ->keyBy('entitas_id');

            $hadirIds = $presensiMap->keys()->toArray();

            $hadirList = $targetEntities->whereIn('id', $hadirIds)->map(function ($s) use ($presensiMap) {
                $tap = $presensiMap->get($s->id);
                return [
                    'id' => $s->id,
                    'nama' => $s->nama_lengkap,
                    'sub' => 'Kamar: ' . ($s->kamar ?: '-'),
                    'rfid_uid' => $s->rfid_uid ?: '-',
                    'waktu_tap' => $tap ? Carbon::parse($tap->waktu_tap)->format('H:i:s') : null,
                    'status_kehadiran' => $tap?->status_kehadiran ?? 'tepat_waktu',
                    'is_hadir' => true,
                ];
            })->values();

            $waitingList = $targetEntities->whereNotIn('id', $hadirIds)->map(fn($s) => [
                'id' => $s->id,
                'nama' => $s->nama_lengkap,
                'sub' => 'Kamar: ' . ($s->kamar ?: '-'),
                'rfid_uid' => $s->rfid_uid ?: 'Belum ada kartu',
                'waktu_tap' => null,
                'status_kehadiran' => null,
                'is_hadir' => false,
            ])->values();

        } elseif ($tab === 'sekolah') {
            $sekolahQuery = Siswa::where('status', 'aktif');
            if ($scopedFormal) {
                $sekolahQuery->forLembaga($scopedFormal->kode);
            } elseif ($activeLokasi !== null) {
                $sekolahQuery->forLokasiPondok($activeLokasi)
                    ->whereNotNull('jenjang')
                    ->whereRaw('LOWER(TRIM(jenjang)) != ?', ['reguler']);
            } else {
                $sekolahQuery->whereNotNull('jenjang')
                    ->whereRaw('LOWER(TRIM(jenjang)) != ?', ['reguler']);
            }
            $targetEntities = $sekolahQuery->orderBy('nama_lengkap')->get();
            $totalTarget = $targetEntities->count();

            $presensiMap = Presensi::whereBetween('waktu_tap', [$todayStart, $todayEnd])
                ->when($sesi, fn($q) => $q->where('sesi_id', $sesi->id))
                ->where('tipe_entitas', 'santri')
                ->get()
                ->keyBy('entitas_id');

            $hadirIds = $presensiMap->keys()->toArray();

            $hadirList = $targetEntities->whereIn('id', $hadirIds)->map(function ($s) use ($presensiMap) {
                $tap = $presensiMap->get($s->id);
                $infoKelas = trim(strtoupper((string) $s->jenjang) . ($s->kelas ? ' • Kelas ' . $s->kelas : ''));
                return [
                    'id' => $s->id,
                    'nama' => $s->nama_lengkap,
                    'sub' => $infoKelas ?: 'Siswa Sekolah',
                    'rfid_uid' => $s->rfid_uid ?: '-',
                    'waktu_tap' => $tap ? Carbon::parse($tap->waktu_tap)->format('H:i:s') : null,
                    'status_kehadiran' => $tap?->status_kehadiran ?? 'tepat_waktu',
                    'is_hadir' => true,
                ];
            })->values();

            $waitingList = $targetEntities->whereNotIn('id', $hadirIds)->map(function ($s) {
                $infoKelas = trim(strtoupper((string) $s->jenjang) . ($s->kelas ? ' • Kelas ' . $s->kelas : ''));
                return [
                    'id' => $s->id,
                    'nama' => $s->nama_lengkap,
                    'sub' => $infoKelas ?: 'Siswa Sekolah',
                    'rfid_uid' => $s->rfid_uid ?: 'Belum ada kartu',
                    'waktu_tap' => null,
                    'status_kehadiran' => null,
                    'is_hadir' => false,
                ];
            })->values();

        } else { // 'pegawai'
            $pegawaiQuery = User::with('primaryLembaga');
            if ($scopedFormal) {
                $pegawaiQuery->forLembagaModel($scopedFormal);
            } elseif ($activeLokasi !== null) {
                $pegawaiQuery->forLokasiPondok($activeLokasi, true);
            }
            $targetEntities = $pegawaiQuery->orderBy('name')->get();
            $totalTarget = $targetEntities->count();

            // Cek apakah sesi aktif merupakan sesi pulang
            $isSesiPulang = $sesi && (
                str_contains(strtoupper((string) $sesi->kode_sesi), 'PULANG') ||
                str_contains(strtoupper((string) $sesi->nama_sesi), 'PULANG')
            );

            // Presensi Guru harian dari tabel presensi_gurus (half-open range sargable untuk MySQL & SQLite)
            $tomorrowStr = Carbon::parse($today)->addDay()->toDateString();
            $presensiGurus = \App\Models\PresensiGuru::where('tanggal', '>=', $today)
                ->where('tanggal', '<', $tomorrowStr)
                ->get()
                ->keyBy('user_id');

            // Log tap presensis untuk fallback/tambahan (eager-load sesi agar tidak N+1)
            $presensiMap = Presensi::with('sesi')
                ->whereBetween('waktu_tap', [$todayStart, $todayEnd])
                ->where('tipe_entitas', 'guru_pegawai')
                ->get()
                ->groupBy('entitas_id');

            $hadirList = collect();
            $waitingList = collect();

            foreach ($targetEntities as $u) {
                $pGuru = $presensiGurus->get($u->id);
                $userTaps = $presensiMap->get($u->id, collect());

                $jamMasuk = null;
                $jamPulang = null;

                if ($pGuru && $pGuru->jam_masuk) {
                    $jamMasuk = strlen((string) $pGuru->jam_masuk) > 8
                        ? Carbon::parse($pGuru->jam_masuk)->format('H:i:s')
                        : substr((string) $pGuru->jam_masuk, 0, 8);
                }
                if ($pGuru && $pGuru->jam_pulang) {
                    $jamPulang = strlen((string) $pGuru->jam_pulang) > 8
                        ? Carbon::parse($pGuru->jam_pulang)->format('H:i:s')
                        : substr((string) $pGuru->jam_pulang, 0, 8);
                }

                // Fallback jika belum tersimpan di presensi_gurus namun ada di presensis
                if (!$jamMasuk) {
                    $tapMasuk = $userTaps->first(function ($t) {
                        return $t->status_kehadiran !== 'pulang' &&
                            !str_contains(strtoupper((string) $t->sesi?->kode_sesi), 'PULANG');
                    });
                    if ($tapMasuk) {
                        $jamMasuk = Carbon::parse($tapMasuk->waktu_tap)->format('H:i:s');
                    }
                }

                if (!$jamPulang) {
                    $tapPulang = $userTaps->first(function ($t) {
                        return $t->status_kehadiran === 'pulang' ||
                            str_contains(strtoupper((string) $t->sesi?->kode_sesi), 'PULANG');
                    });
                    if ($tapPulang) {
                        $jamPulang = Carbon::parse($tapPulang->waktu_tap)->format('H:i:s');
                    }
                }

                // Tentukan status kehadiran
                $statusKehadiran = null;
                if ($jamPulang) {
                    $statusKehadiran = 'pulang';
                } elseif ($pGuru?->status === 'terlambat' || $userTaps->contains('status_kehadiran', 'terlambat')) {
                    $statusKehadiran = 'terlambat';
                } elseif ($jamMasuk) {
                    $statusKehadiran = 'hadir';
                }

                // Status hadir pada sesi saat ini:
                // Jika sedang sesi PULANG, dikatakan hadir bila sudah tap pulang
                // Jika sesi MASUK/lainnya, dikatakan hadir bila sudah tap masuk
                $isHadir = $isSesiPulang ? !empty($jamPulang) : !empty($jamMasuk);
                $waktuTapTampil = $isSesiPulang ? ($jamPulang ?: $jamMasuk) : ($jamMasuk ?: $jamPulang);
                $roleOrLembaga = $u->jabatan ?: ($u->primaryLembaga?->singkatan ?? 'Yayasan');

                $payload = [
                    'id' => $u->id,
                    'nama' => $u->name,
                    'sub' => $roleOrLembaga,
                    'rfid_uid' => $u->rfid_uid ?: '-',
                    'waktu_tap' => $waktuTapTampil,
                    'jam_masuk' => $jamMasuk,
                    'jam_pulang' => $jamPulang,
                    'status_kehadiran' => $statusKehadiran,
                    'is_hadir' => $isHadir,
                    'is_pulang' => !empty($jamPulang),
                ];

                if ($isHadir) {
                    $hadirList->push($payload);
                } else {
                    $waitingList->push($payload);
                }
            }
        }

        return response()->json([
            'currentTime' => $now->format('H:i:s'),
            'currentDate' => $now->translatedFormat('l, d F Y'),
            'sesiAktif' => [
                'id' => $sesi?->id,
                'kode' => $sesi?->kode_sesi,
                'nama' => $sesi?->nama_sesi ?? 'Tidak Ada Sesi Terjadwal',
                'jam_mulai' => $sesi?->jam_mulai,
                'jam_selesai' => $sesi?->jam_selesai,
                'kategori' => $sesi?->kategori,
            ],
            'isSesiPulang' => $tab === 'pegawai' && $sesi && (
                str_contains(strtoupper((string) $sesi->kode_sesi), 'PULANG') ||
                str_contains(strtoupper((string) $sesi->nama_sesi), 'PULANG')
            ),
            'summary' => [
                'totalTarget' => $totalTarget,
                'sudahHadir' => $hadirList->count(),
                'belumHadir' => $waitingList->count(),
                'persentase' => $totalTarget > 0 ? round(($hadirList->count() / $totalTarget) * 100) : 0,
            ],
            'liveFeeds' => $liveFeeds,
            'waitingList' => $waitingList,
            'hadirList' => $hadirList,
        ]);
    }
}
