<?php

namespace App\Support;

use App\Models\Lembaga;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pusat resolusi pemisahan lokasi asrama di bawah 1 lembaga Pondok:
 * - 'pondok' : Pondok Pesantren (santri SMP & Reguler)
 * - 'rusun'  : Rusun Santri (santri SMA)
 * - 'semua'  : Gabungan keduanya (khusus Yayasan / pengurus lintas lokasi)
 */
class PondokLokasi
{
    public const PONDOK = 'pondok';
    public const RUSUN  = 'rusun';
    public const SEMUA  = 'semua';

    /**
     * Normalisasi string lokasi pondok menjadi konstanta baku.
     */
    public static function normalize(?string $value, bool $allowSemua = true): ?string
    {
        $clean = strtolower(trim((string) $value));
        if ($clean === '') {
            return null;
        }

        if ($clean === self::PONDOK) {
            return self::PONDOK;
        }

        if (in_array($clean, [self::RUSUN, 'rusun_santri', 'rusun-santri', 'rusun santri'], true)) {
            return self::RUSUN;
        }

        if ($allowSemua && in_array($clean, [self::SEMUA, 'all', 'lintas'], true)) {
            return self::SEMUA;
        }

        return null;
    }

    /**
     * Daftar pilihan lokasi pondok untuk dropdown / radio UI.
     *
     * @return array<string, string>
     */
    public static function options(bool $includeSemua = true): array
    {
        $opts = [
            self::PONDOK => 'Pondok (SMP & Reguler)',
            self::RUSUN  => 'Rusun Santri (SMA)',
        ];

        if ($includeSemua) {
            $opts[self::SEMUA] = 'Semua Lokasi (Pondok & Rusun)';
        }

        return $opts;
    }

    /**
     * Label singkat untuk badge / pill.
     */
    public static function shortLabel(?string $lokasi): string
    {
        return match (self::normalize($lokasi, true)) {
            self::PONDOK => 'Pondok',
            self::RUSUN  => 'Rusun Santri',
            default      => 'Pondok & Rusun',
        };
    }

    /**
     * Label deskriptif lengkap.
     */
    public static function detailLabel(?string $lokasi): string
    {
        return match (self::normalize($lokasi, true)) {
            self::PONDOK => 'Pondok (SMP & Reguler)',
            self::RUSUN  => 'Rusun Santri (SMA)',
            default      => 'Semua Lokasi (Pondok & Rusun)',
        };
    }

    /**
     * Daftar alias jenjang SMP (lowercase).
     *
     * @return array<int, string>
     */
    public static function smpAliases(): array
    {
        $aliases = array_map('strtolower', Lembaga::jenjangAliasesForRoom('smp'));
        $aliases[] = 'smp';

        return array_values(array_unique(array_filter($aliases)));
    }

    /**
     * Daftar alias jenjang SMA (lowercase).
     *
     * @return array<int, string>
     */
    public static function smaAliases(): array
    {
        $aliases = array_map('strtolower', Lembaga::jenjangAliasesForRoom('sma'));
        $aliases[] = 'sma';

        return array_values(array_unique(array_filter($aliases)));
    }

    /**
     * Daftar alias jenjang Reguler / murni pondok (lowercase).
     *
     * @return array<int, string>
     */
    public static function regulerAliases(): array
    {
        return ['reguler', 'pondok', 'tahfidz'];
    }

    /**
     * Alias jenjang (lowercase) untuk sebuah lokasi pondok ('pondok', 'rusun', atau 'semua' boarding).
     *
     * @return array<int, string>
     */
    public static function jenjangAliasesForLokasi(string $lokasi): array
    {
        return match (self::normalize($lokasi, true)) {
            self::PONDOK => array_values(array_unique(array_merge(self::smpAliases(), self::regulerAliases()))),
            self::RUSUN  => self::smaAliases(),
            default      => array_values(array_unique(array_merge(self::smpAliases(), self::regulerAliases(), self::smaAliases()))),
        };
    }

    /**
     * Penentuan lokasi pondok otomatis murni berdasarkan jenjang:
     * - SMA              -> 'rusun'
     * - SMP / Reguler / kosong -> 'pondok'
     * - SD IT / RA / dll -> null (bukan santri asrama)
     */
    public static function lokasiForJenjang(?string $jenjang): ?string
    {
        $clean = strtolower(trim((string) $jenjang));
        if ($clean === '') {
            return self::PONDOK;
        }

        if (
            in_array($clean, self::smaAliases(), true)
            || preg_match('/(?<![a-z0-9])sma(?![a-z0-9])/i', $clean)
        ) {
            return self::RUSUN;
        }

        if (
            in_array($clean, self::smpAliases(), true)
            || in_array($clean, self::regulerAliases(), true)
            || preg_match('/(?<![a-z0-9])smp(?![a-z0-9])/i', $clean)
        ) {
            return self::PONDOK;
        }

        return null;
    }

    /**
     * Penentuan lokasi pondok milik seorang Siswa.
     */
    public static function lokasiForSiswa(Siswa $siswa): ?string
    {
        $raw = trim((string) ($siswa->jenjang ?? ''));
        if ($raw === '' && $siswa->pendaftaran) {
            $raw = trim((string) ($siswa->pendaftaran->jenjang ?? ''));
        }

        return self::lokasiForJenjang($raw);
    }

    /**
     * Penentuan lokasi pondok milik seorang Pendaftar.
     */
    public static function lokasiForPendaftaran(Pendaftaran $pendaftaran): ?string
    {
        return self::lokasiForJenjang($pendaftaran->jenjang);
    }

    /**
     * Resolusi konteks ruang kerja (room + lokasi pondok) secara terpusat.
     *
     * @return array{
     *   room_kode: string,
     *   room_type: string,
     *   formal_lembaga: ?Lembaga,
     *   lokasi_pondok: ?string,
     *   single_lokasi: ?string,
     *   related_lokasi: ?string,
     *   is_locked_lokasi: bool,
     *   can_switch_lokasi: bool,
     *   display_label: string,
     *   detail_label: string,
     *   brand_title: ?string,
     *   mobile_title: ?string
     * }
     */
    public static function resolveContext(?User $user = null, ?string $roomKode = null): array
    {
        $authUser = $user ?? auth()->user();

        $activeRoom = $roomKode;
        if ($activeRoom === null && session()->isStarted()) {
            $activeRoom = session('active_lembaga') ?? session('active_room');
        }

        if ($authUser && !$authUser->isYayasan()) {
            if (!$activeRoom || !$authUser->hasAccessToLembaga((string) $activeRoom)) {
                $activeRoom = $authUser->currentLembaga()?->kode;
            }
        }

        $cleanRoom = strtolower(trim((string) $activeRoom));
        $formalLembaga = null;

        if ($cleanRoom === '' || $cleanRoom === 'yayasan') {
            $roomType = 'yayasan';
            $cleanRoom = 'yayasan';
        } elseif ($cleanRoom === 'pondok') {
            $roomType = 'pondok';
        } else {
            $formalLembaga = Lembaga::resolveByKode($cleanRoom);
            if ($formalLembaga && $formalLembaga->isFormalSchool()) {
                $roomType = 'formal';
                $cleanRoom = strtolower((string) $formalLembaga->kode);
            } else {
                $formalLembaga = null;
                $roomType = 'yayasan';
                $cleanRoom = 'yayasan';
            }
        }

        $lockedLokasi = ($authUser && !$authUser->isYayasan()) ? $authUser->lockedPondokLokasi() : null;
        $sessionLokasi = session()->isStarted() ? self::normalize(session('active_lokasi_pondok'), true) : null;

        $effectiveLokasi = null;
        $relatedLokasi = null;

        if ($roomType === 'pondok') {
            if ($lockedLokasi !== null) {
                $effectiveLokasi = $lockedLokasi;
            } elseif (in_array($sessionLokasi, [self::PONDOK, self::RUSUN], true)) {
                $effectiveLokasi = $sessionLokasi;
            } else {
                $effectiveLokasi = self::SEMUA;
            }
            $relatedLokasi = $effectiveLokasi;
        } elseif ($roomType === 'yayasan') {
            if (in_array($sessionLokasi, [self::PONDOK, self::RUSUN], true)) {
                $effectiveLokasi = $sessionLokasi;
                $relatedLokasi = $sessionLokasi;
            } else {
                $effectiveLokasi = null;
                $relatedLokasi = self::SEMUA;
            }
        } else {
            // Room sekolah formal (SMP, SMA, SD IT, RA, dll.)
            $effectiveLokasi = null;
            $relatedLokasi = $formalLembaga ? self::lokasiForJenjang($formalLembaga->jenjang_key) : null;
        }

        $singleLokasi = in_array($effectiveLokasi, [self::PONDOK, self::RUSUN], true) ? $effectiveLokasi : null;

        $canSwitchLokasi = false;
        if ($authUser && $lockedLokasi === null) {
            if ($roomType === 'pondok') {
                $canSwitchLokasi = true;
            } elseif ($roomType === 'yayasan' && $authUser->isYayasan()) {
                $canSwitchLokasi = true;
            }
        }

        $brandTitle = null;
        $mobileTitle = null;
        if ($roomType === 'pondok' && $singleLokasi === self::RUSUN) {
            $brandTitle = 'RUSUN SANTRI AL MUTTAQIN';
            $mobileTitle = 'Rusun Santri';
        }

        $displayLabel = match (true) {
            $roomType === 'formal' && $formalLembaga !== null => $formalLembaga->nama_singkat,
            $singleLokasi === self::PONDOK                    => 'Pondok',
            $singleLokasi === self::RUSUN                     => 'Rusun Santri',
            $roomType === 'pondok'                            => 'Pondok & Rusun',
            default                                           => 'Yayasan',
        };

        $detailLabel = match (true) {
            $roomType === 'formal' && $formalLembaga !== null => $formalLembaga->nama,
            $singleLokasi !== null                            => self::detailLabel($singleLokasi),
            $roomType === 'pondok'                            => 'Semua Lokasi (Pondok & Rusun)',
            default                                           => 'Seluruh Yayasan',
        };

        return [
            'room_kode'         => $cleanRoom,
            'room_type'         => $roomType,
            'formal_lembaga'    => $formalLembaga,
            'lokasi_pondok'     => $effectiveLokasi,
            'single_lokasi'     => $singleLokasi,
            'related_lokasi'    => $relatedLokasi,
            'is_locked_lokasi'  => $lockedLokasi !== null,
            'can_switch_lokasi' => $canSwitchLokasi,
            'display_label'     => $displayLabel,
            'detail_label'      => $detailLabel,
            'brand_title'       => $brandTitle,
            'mobile_title'      => $mobileTitle,
        ];
    }

    /**
     * Kembalikan lokasi tunggal aktif ('pondok' atau 'rusun') bila konteks saat ini
     * sedang terkunci atau terfilter ke 1 lokasi pondok; null bila gabungan / formal.
     */
    public static function activeSingleLokasi(?User $user = null, ?string $roomKode = null): ?string
    {
        return self::resolveContext($user, $roomKode)['single_lokasi'];
    }

    /**
     * Kembalikan lokasi efektif untuk modul pondok:
     * - di room pondok / yayasan berfilter -> 'pondok' atau 'rusun'
     * - di room formal SMP -> 'pondok', formal SMA -> 'rusun'
     * - di room yayasan tanpa filter / pondok semua -> null (tampilkan semua)
     */
    public static function activePondokScopeLokasi(?User $user = null, ?string $roomKode = null): ?string
    {
        $ctx = self::resolveContext($user, $roomKode);

        if ($ctx['single_lokasi'] !== null) {
            return $ctx['single_lokasi'];
        }

        if ($ctx['room_type'] === 'formal') {
            return $ctx['related_lokasi'];
        }

        return null;
    }

    /**
     * Daftar opsi jenjang yang diizinkan pada dropdown & validasi sesuai konteks aktif.
     *
     * @return array<int, string>
     */
    public static function allowedJenjangOptions(?User $user = null, ?string $roomKode = null): array
    {
        $ctx = self::resolveContext($user, $roomKode);

        if ($ctx['room_type'] === 'formal' && $ctx['formal_lembaga']) {
            return [$ctx['formal_lembaga']->jenjang_key];
        }

        $smpKey = Lembaga::resolveByKode('smp')?->jenjang_key ?? 'SMP';
        $smaKey = Lembaga::resolveByKode('sma')?->jenjang_key ?? 'SMA';

        if ($ctx['single_lokasi'] === self::PONDOK) {
            return ['Reguler', $smpKey];
        }

        if ($ctx['single_lokasi'] === self::RUSUN) {
            return [$smaKey];
        }

        if ($ctx['room_type'] === 'pondok') {
            return ['Reguler', $smpKey, $smaKey];
        }

        return Lembaga::allJenjangOptions(true);
    }

    /**
     * Jenjang default saat membuat siswa/pendaftar baru sesuai konteks aktif.
     */
    public static function defaultJenjang(?User $user = null, ?string $roomKode = null): string
    {
        $ctx = self::resolveContext($user, $roomKode);

        if ($ctx['room_type'] === 'formal' && $ctx['formal_lembaga']) {
            return $ctx['formal_lembaga']->jenjang_key;
        }

        if ($ctx['single_lokasi'] === self::RUSUN) {
            return Lembaga::resolveByKode('sma')?->jenjang_key ?? 'SMA';
        }

        return 'Reguler';
    }

    /**
     * Terapkan kondisi SQL pencocokan jenjang terhadap sebuah kolom agar konsisten
     * dengan lokasiForJenjang() termasuk nama lengkap seperti "SMP AL MUTTAQIN" / "SMA AL MUTTAQIN".
     */
    public static function applyJenjangColumnFilter(Builder $query, string $column, string $lokasi, bool $includeEmpty = false): Builder
    {
        $norm = self::normalize($lokasi, true) ?? self::SEMUA;
        $expr = "LOWER(TRIM(COALESCE({$column}, '')))";
        $aliases = self::jenjangAliasesForLokasi($norm);
        $ph = implode(',', array_fill(0, count($aliases), '?'));

        return $query->where(function (Builder $q) use ($expr, $aliases, $ph, $norm, $includeEmpty) {
            $q->whereRaw("{$expr} IN ({$ph})", $aliases);

            if ($includeEmpty && $norm !== self::RUSUN) {
                $q->orWhereRaw("{$expr} = ''");
            }

            if ($norm === self::RUSUN || $norm === self::SEMUA) {
                $q->orWhereRaw("{$expr} LIKE ?", ['sma %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% sma'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% sma %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['sma-%']);
            }

            if ($norm === self::PONDOK || $norm === self::SEMUA) {
                $q->orWhereRaw("{$expr} LIKE ?", ['smp %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% smp'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% smp %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['smp-%'])
                  ->orWhereRaw("{$expr} LIKE ?", ['reguler %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% reguler'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% reguler %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['tahfidz %'])
                  ->orWhereRaw("{$expr} LIKE ?", ['% tahfidz']);
            }
        });
    }

    /**
     * Terapkan filter lokasi pondok ('pondok', 'rusun', atau 'semua' boarding) pada query Siswa.
     */
    public static function applySiswaLokasiFilter(Builder $query, string $lokasi): Builder
    {
        $norm = self::normalize($lokasi, true) ?? self::SEMUA;
        $table = $query->getModel()->getTable();

        if ($norm === self::RUSUN) {
            return $query->where(function (Builder $q) use ($table, $norm) {
                self::applyJenjangColumnFilter($q, "{$table}.jenjang", $norm, false)
                  ->orWhere(function (Builder $sub) use ($table, $norm) {
                      $sub->whereRaw("TRIM(COALESCE({$table}.jenjang, '')) = ''")
                          ->whereHas('pendaftaran', function (Builder $p) use ($norm) {
                              self::applyJenjangColumnFilter($p, 'jenjang', $norm, false);
                          });
                  });
            });
        }

        return $query->where(function (Builder $q) use ($table, $norm) {
            self::applyJenjangColumnFilter($q, "{$table}.jenjang", $norm, false)
              ->orWhere(function (Builder $sub) use ($table, $norm) {
                  $sub->whereRaw("TRIM(COALESCE({$table}.jenjang, '')) = ''")
                      ->where(function (Builder $pWrap) use ($norm) {
                          $pWrap->whereDoesntHave('pendaftaran')
                                ->orWhereHas('pendaftaran', function (Builder $p) use ($norm) {
                                    self::applyJenjangColumnFilter($p, 'jenjang', $norm, true);
                                });
                      });
              });
        });
    }

    /**
     * Terapkan filter konteks aktif (Formal / Pondok Lokasi / Semua Boarding / Yayasan) ke query Siswa.
     */
    public static function applySiswaQueryScope(Builder $query, ?User $user = null, ?string $roomKode = null): Builder
    {
        $ctx = self::resolveContext($user, $roomKode);

        if ($ctx['room_type'] === 'formal' && $ctx['formal_lembaga']) {
            return $query->forLembaga($ctx['formal_lembaga']->kode);
        }

        if ($ctx['lokasi_pondok'] !== null) {
            return self::applySiswaLokasiFilter($query, $ctx['lokasi_pondok']);
        }

        return $query;
    }

    /**
     * Terapkan filter lokasi pondok pada query Pendaftaran.
     */
    public static function applyPendaftaranLokasiFilter(Builder $query, string $lokasi): Builder
    {
        $norm = self::normalize($lokasi, true) ?? self::SEMUA;
        $table = $query->getModel()->getTable();

        return self::applyJenjangColumnFilter($query, "{$table}.jenjang", $norm, $norm !== self::RUSUN);
    }

    /**
     * Terapkan filter konteks aktif ke query Pendaftaran.
     */
    public static function applyPendaftaranQueryScope(Builder $query, ?User $user = null, ?string $roomKode = null): Builder
    {
        $ctx = self::resolveContext($user, $roomKode);

        if ($ctx['room_type'] === 'formal' && $ctx['formal_lembaga']) {
            return $query->forLembaga($ctx['formal_lembaga']->kode);
        }

        if ($ctx['lokasi_pondok'] !== null) {
            return self::applyPendaftaranLokasiFilter($query, $ctx['lokasi_pondok']);
        }

        return $query;
    }

    /**
     * Cek apakah seorang Siswa termasuk dalam konteks room & lokasi aktif.
     */
    public static function siswaMatchesActiveScope(Siswa $siswa, ?User $user = null, ?string $roomKode = null): bool
    {
        $q = Siswa::query()->whereKey($siswa->id);
        self::applySiswaQueryScope($q, $user, $roomKode);

        return $q->exists();
    }

    /**
     * Guard 403 bila Siswa berada di luar lembaga / lokasi pondok aktif.
     */
    public static function ensureSiswaAllowed(?Siswa $siswa, ?User $user = null, string $message = 'Anda tidak memiliki akses ke data santri di luar lokasi/lembaga Anda.'): void
    {
        if (!$siswa || !self::siswaMatchesActiveScope($siswa, $user)) {
            abort(403, $message);
        }
    }

    /**
     * Guard 403 bila Pendaftaran berada di luar lembaga / lokasi pondok aktif.
     */
    public static function ensurePendaftaranAllowed(Pendaftaran $pendaftaran, ?User $user = null, string $message = 'Anda tidak memiliki akses ke data pendaftaran di luar lokasi/lembaga Anda.'): void
    {
        $q = Pendaftaran::query()->whereKey($pendaftaran->id);
        self::applyPendaftaranQueryScope($q, $user);

        if (!$q->exists()) {
            abort(403, $message);
        }
    }

    /**
     * Guard 403 untuk entitas berbasis lokasi pondok (Kamar, Kelas Pengajian, Perangkat, Sesi).
     */
    public static function ensureRecordLokasiAllowed(?string $recordLokasi, ?User $user = null, string $entityLabel = 'data', bool $allowSemua = true): void
    {
        $ctx = self::resolveContext($user);
        $activeSingle = $ctx['single_lokasi'];

        if ($activeSingle === null) {
            if ($ctx['room_type'] === 'formal' && $ctx['related_lokasi'] !== null) {
                $activeSingle = $ctx['related_lokasi'];
            } else {
                return;
            }
        }

        $cleanRec = self::normalize($recordLokasi, true);
        if ($cleanRec === self::SEMUA && $allowSemua) {
            return;
        }

        if ($cleanRec !== $activeSingle) {
            abort(403, "Anda tidak memiliki akses untuk mengelola {$entityLabel} milik lokasi pondok lain.");
        }
    }

    /**
     * Terapkan filter konteks lokasi pada query model yang memiliki kolom lokasi_pondok
     * (Kamar, MasterKelasPengajian, MasterDevice, MasterSesi).
     */
    public static function applyRecordLokasiFilter(Builder $query, ?string $lokasi, bool $includeSemua = false): Builder
    {
        $norm = self::normalize($lokasi, true);
        if ($norm === null || $norm === self::SEMUA) {
            return $query;
        }

        $table = $query->getModel()->getTable();

        if ($includeSemua) {
            return $query->where(function (Builder $q) use ($table, $norm) {
                $q->where("{$table}.lokasi_pondok", $norm)
                  ->orWhere("{$table}.lokasi_pondok", self::SEMUA);
            });
        }

        return $query->where("{$table}.lokasi_pondok", $norm);
    }
}
