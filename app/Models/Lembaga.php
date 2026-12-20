<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Lembaga extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
        'singkatan',
        'prefix_registrasi',
        'kategori',
        'alamat',
        'logo',
        'telepon',
        'email',
        'npsn',
        'nss',
        'kelurahan',
        'kecamatan',
        'kab_kota',
        'provinsi',
        'kode_pos',
        'website',
        'kepala_sekolah_nama',
        'kepala_sekolah_nip',
        'kepala_sekolah_status',
        'label_nip',
        'logo_pemda',
        'ttd_kepala_sekolah',
        'gambar_kop',
        'icon',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    /**
     * User yang terafiliasi dengan lembaga ini.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_lembagas', 'lembaga_id', 'user_id');
    }

    /**
     * URL logo khusus lembaga atau fallback ke logo bawaan.
     */
    public function getLogoUrlAttribute(): string
    {
        if (!empty($this->logo) && Storage::disk('public')->exists($this->logo)) {
            return asset('storage/' . $this->logo);
        }

        if ($this->kode === 'smp' && file_exists(public_path('images/logo-smp.png'))) {
            return asset('images/logo-smp.png');
        }

        if ($this->kode === 'sma' && file_exists(public_path('images/logo-sma.png'))) {
            return asset('images/logo-sma.png');
        }

        if ($this->kode === 'pondok' && file_exists(public_path('images/logo-pondok.png'))) {
            return asset('images/logo-pondok.png');
        }

        return asset('images/logo.png');
    }

    /**
     * URL logo ringan (128px) khusus UI sidebar & topbar agar pemuatan halaman jauh lebih cepat,
     * sambil tetap menjaga logo resolusi penuh untuk cetak PDF/Rapor.
     */
    public function getLogoUiUrlAttribute(): string
    {
        if (!empty($this->logo) && Storage::disk('public')->exists($this->logo)) {
            return asset('storage/' . $this->logo);
        }

        if ($this->kode === 'smp' && file_exists(public_path('images/ui/logo-smp.png'))) {
            return asset('images/ui/logo-smp.png');
        }

        if ($this->kode === 'sma' && file_exists(public_path('images/ui/logo-sma.png'))) {
            return asset('images/ui/logo-sma.png');
        }

        if ($this->kode === 'pondok' && file_exists(public_path('images/ui/logo-pondok.png'))) {
            return asset('images/ui/logo-pondok.png');
        }

        if (file_exists(public_path('images/ui/logo.png'))) {
            return asset('images/ui/logo.png');
        }

        return $this->logo_url;
    }

    /**
     * URL Logo Pemda (opsional untuk sampul rapor).
     */
    public function getLogoPemdaUrlAttribute(): ?string
    {
        if (!empty($this->logo_pemda) && Storage::disk('public')->exists($this->logo_pemda)) {
            return asset('storage/' . $this->logo_pemda);
        }

        return null;
    }

    /**
     * URL gambar TTD + Stempel Kepala Sekolah (PNG transparan).
     */
    public function getTtdKepalaSekolahUrlAttribute(): ?string
    {
        if (!empty($this->ttd_kepala_sekolah) && Storage::disk('public')->exists($this->ttd_kepala_sekolah)) {
            return asset('storage/' . $this->ttd_kepala_sekolah);
        }

        return null;
    }

    /**
     * URL gambar Kop Sekolah (untuk Transkrip / dokumen resmi).
     */
    public function getGambarKopUrlAttribute(): ?string
    {
        if (!empty($this->gambar_kop) && Storage::disk('public')->exists($this->gambar_kop)) {
            return asset('storage/' . $this->gambar_kop);
        }

        return null;
    }

    /**
     * Cek apakah kode room merupakan ruang global (Yayasan / Pondok).
     */
    public static function isGlobalRoom(?string $kode): bool
    {
        $clean = strtolower(trim((string) $kode));

        return $clean === '' || in_array($clean, ['yayasan', 'pondok'], true);
    }

    /**
     * Cek apakah lembaga ini termasuk lembaga pendidikan formal (SMP, SMA, SD IT, RA, dll).
     */
    public function isFormalSchool(): bool
    {
        $kode = strtolower(trim((string) $this->kode));
        if (in_array($kode, ['yayasan', 'pondok'], true)) {
            return false;
        }

        return in_array(strtolower(trim((string) $this->kategori)), ['formal', 'sekolah'], true)
            || in_array($kode, ['smp', 'sma', 'smk', 'sdit', 'sd', 'ra', 'tk', 'mi', 'mts', 'ma'], true);
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearRequestCache());
        static::deleted(fn () => static::clearRequestCache());
    }

    /**
     * Bersihkan cache daftar lembaga dalam request/container aktif.
     */
    public static function clearRequestCache(): void
    {
        if (function_exists('app') && app()->bound('cache.lembagas.active')) {
            app()->forgetInstance('cache.lembagas.active');
        }
        if (function_exists('app') && app()->bound('cache.lembagas.aliases')) {
            app()->forgetInstance('cache.lembagas.aliases');
        }
    }

    /**
     * Daftar seluruh lembaga aktif yang di-memoize per-request di service container
     * agar lookup PondokLokasi / resolveByKode tidak memicu ribuan query berulang.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function activeAll()
    {
        if (function_exists('app') && app()->bound('cache.lembagas.active')) {
            return app()->make('cache.lembagas.active');
        }

        $items = static::where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if (function_exists('app')) {
            app()->instance('cache.lembagas.active', $items);
        }

        return $items;
    }

    /**
     * Daftar lembaga formal aktif yang terdaftar (SMP, SMA, SD IT, RA, dll).
     */
    public static function formalOptions()
    {
        return static::activeAll()
            ->filter(fn (self $l) => $l->isFormalSchool())
            ->values();
    }

    /**
     * Temukan lembaga aktif berdasarkan kode atau singkatan secara case-insensitive.
     */
    public static function resolveByKode(?string $kode): ?self
    {
        $clean = strtolower(trim((string) $kode));
        if ($clean === '') {
            return null;
        }

        $compact = preg_replace('/[\s_-]+/', '', $clean);

        return static::activeAll()->first(function (self $l) use ($clean, $compact) {
            $lKode = strtolower(trim((string) $l->kode));
            $lSingkat = strtolower(trim((string) $l->singkatan));
            $lKodeCompact = preg_replace('/[\s_-]+/', '', $lKode);
            $lSingkatCompact = preg_replace('/[\s_-]+/', '', $lSingkat);

            return $lKode === $clean
                || $lSingkat === $clean
                || ($compact !== '' && ($lKodeCompact === $compact || $lSingkatCompact === $compact));
        });
    }

    /**
     * Ambil seluruh alias penulisan jenjang untuk suatu kode room (misal 'sdit' => ['SD IT', 'SDIT', 'sdit', 'sd it']).
     */
    public static function jenjangAliasesForRoom(?string $kodeLembaga): array
    {
        $clean = trim((string) $kodeLembaga);
        if ($clean === '' || static::isGlobalRoom($clean)) {
            return [];
        }

        $cacheKey = strtolower($clean);
        $cache = (function_exists('app') && app()->bound('cache.lembagas.aliases'))
            ? app()->make('cache.lembagas.aliases')
            : [];
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $lembaga = static::resolveByKode($clean);
        $rawList = [$clean, strtoupper($clean), strtolower($clean)];

        if ($lembaga) {
            foreach ([$lembaga->kode, $lembaga->singkatan, $lembaga->jenjang_key, $lembaga->nama] as $val) {
                $v = trim((string) $val);
                if ($v !== '') {
                    $rawList[] = $v;
                    $rawList[] = strtoupper($v);
                    $rawList[] = strtolower($v);
                    $noSpace = preg_replace('/\s+/', '', $v);
                    if ($noSpace !== '') {
                        $rawList[] = $noSpace;
                        $rawList[] = strtoupper($noSpace);
                        $rawList[] = strtolower($noSpace);
                    }
                }
            }
        }

        $result = array_values(array_unique(array_filter($rawList, fn ($v) => trim((string) $v) !== '')));
        if (function_exists('app')) {
            $cache[$cacheKey] = $result;
            app()->instance('cache.lembagas.aliases', $cache);
        }

        return $result;
    }

    /**
     * Jenjang baku untuk kode room aktif (misal 'sdit' => 'SD IT', 'ra' => 'RA', 'smp' => 'SMP').
     */
    public static function defaultJenjangForRoom(?string $kodeLembaga): string
    {
        if (static::isGlobalRoom($kodeLembaga)) {
            return 'Reguler';
        }

        $lembaga = static::resolveByKode($kodeLembaga);
        if ($lembaga) {
            return $lembaga->jenjang_key;
        }

        return strtoupper(trim((string) $kodeLembaga)) ?: 'Reguler';
    }

    /**
     * Daftar seluruh opsi jenjang aktif di sistem (Reguler + seluruh lembaga formal terdaftar).
     */
    public static function allJenjangOptions(bool $includeReguler = true): array
    {
        $list = $includeReguler ? ['Reguler'] : [];
        foreach (static::formalOptions() as $lemb) {
            $key = $lemb->jenjang_key;
            if ($key !== '' && !in_array($key, $list, true)) {
                $list[] = $key;
            }
        }

        if (count($list) <= ($includeReguler ? 1 : 0)) {
            $list = array_values(array_unique(array_merge($list, ['SMP', 'SMA'])));
        }

        return $list;
    }

    /**
     * Dapatkan model Lembaga yang sedang aktif dan divalidasi terhadap hak akses user.
     * Mengembalikan null jika room aktif adalah global ('yayasan' atau 'pondok').
     */
    public static function activeScopedFormal(?User $user = null, ?string $roomKode = null): ?self
    {
        $authUser = $user ?? auth()->user();
        $activeKode = $roomKode ?? session('active_lembaga');

        if ($authUser && !$authUser->isYayasan()) {
            if (!$activeKode || !$authUser->hasAccessToLembaga($activeKode)) {
                $current = $authUser->currentLembaga();
                $activeKode = $current?->kode;
            }
        }

        if (static::isGlobalRoom($activeKode)) {
            return null;
        }

        return static::resolveByKode($activeKode);
    }

    /**
     * Daftar ID lembaga formal yang boleh diakses user pada konteks aktif.
     * - Mengembalikan null HANYA jika user adalah Yayasan di ruang global (bebas lintas lembaga).
     * - Jika room formal aktif (mis. SMP), mengembalikan [id_smp].
     * - Jika user non-Yayasan pindah ke ruang 'pondok', tetap dibatasi hanya ke lembaga formal miliknya (atau [] jika tidak punya).
     *
     * @return int[]|null
     */
    public static function allowedFormalIdsForUser(?User $user = null, ?string $roomKode = null): ?array
    {
        $authUser = $user ?? auth()->user();
        $scopedFormal = static::activeScopedFormal($authUser, $roomKode);
        if ($scopedFormal) {
            return [(int) $scopedFormal->id];
        }

        if (!$authUser || $authUser->isYayasan()) {
            return null;
        }

        return $authUser->accessibleLembagas()
            ->filter(fn (self $l) => $l->isFormalSchool())
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Daftar kode lembaga formal yang boleh diakses user (null = bebas / Yayasan di ruang global).
     *
     * @return string[]|null
     */
    public static function allowedFormalKodesForUser(?User $user = null, ?string $roomKode = null): ?array
    {
        $authUser = $user ?? auth()->user();
        $scopedFormal = static::activeScopedFormal($authUser, $roomKode);
        if ($scopedFormal) {
            return [$scopedFormal->kode];
        }

        if (!$authUser || $authUser->isYayasan()) {
            return null;
        }

        return $authUser->accessibleLembagas()
            ->filter(fn (self $l) => $l->isFormalSchool())
            ->pluck('kode')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Awalan (prefix) nomor registrasi SPMB untuk lembaga ini.
     * Menggunakan prefix_registrasi kustom jika diisi, atau fallback dari singkatan/kode.
     */
    public function registrationPrefix(): string
    {
        $custom = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($this->prefix_registrasi ?? '')));
        if ($custom !== '') {
            return substr($custom, 0, 20);
        }

        $fallback = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->jenjang_key));

        return substr($fallback, 0, 12) ?: 'SANTRI';
    }

    /**
     * Kunci jenjang standar untuk lembaga ini (misal: SMP, SMA, SMK).
     */
    public function getJenjangKeyAttribute(): string
    {
        $key = trim((string) ($this->singkatan ?: strtoupper((string) $this->kode)));

        return $key !== '' ? $key : strtoupper((string) $this->kode);
    }

    /**
     * Temukan model Lembaga sesuai jenjang pendaftaran (dinamis dari tabel lembagas).
     */
    public static function resolveForJenjang(?string $jenjang): ?self
    {
        $clean = trim((string) $jenjang);
        $lower = strtolower($clean);

        if ($lower === 'reguler' || $lower === 'pondok') {
            return static::where('kode', 'pondok')->first()
                ?? static::where('kode', 'yayasan')->first();
        }

        if ($clean !== '') {
            $matched = static::whereRaw('LOWER(kode) = ?', [$lower])
                ->orWhereRaw('LOWER(singkatan) = ?', [$lower])
                ->orWhereRaw('LOWER(nama) = ?', [$lower])
                ->first();

            if ($matched) {
                return $matched;
            }
        }

        return static::where('kode', 'yayasan')->first();
    }

    /**
     * Data KOP surat siap pakai sesuai jenjang / lembaga masing-masing.
     */
    public static function kopForJenjang(?string $jenjang): array
    {
        $lembaga = static::resolveForJenjang($jenjang);
        $yayasan = ($lembaga && $lembaga->kode === 'yayasan')
            ? $lembaga
            : static::where('kode', 'yayasan')->first();

        $defaultAlamat = 'Jln. Nogososro No. 26 Josenan Taman Kota Madiun Jawa Timur Kode Pos : 63134';
        $defaultTelepon = '+6285785028124';
        $defaultEmail = 'ponpesalmuttaqin001@gmail.com';
        $defaultYayasanHeader = 'YAYASAN PONDOK PESANTREN MUTTAQIN JOSENAN MADIUN';

        $isYayasanSelf = !$lembaga || strtolower((string) $lembaga->kode) === 'yayasan';
        $yayasanHeader = $isYayasanSelf ? null : $defaultYayasanHeader;

        $rawNama = $lembaga
            ? strtoupper(trim((string) $lembaga->nama))
            : $defaultYayasanHeader;

        $namaLines = static::formatKopNamaLines($rawNama);

        $alamat = ($lembaga && filled($lembaga->alamat))
            ? $lembaga->alamat
            : (($yayasan && filled($yayasan->alamat)) ? $yayasan->alamat : $defaultAlamat);

        $telepon = ($lembaga && filled($lembaga->telepon))
            ? $lembaga->telepon
            : (($yayasan && filled($yayasan->telepon)) ? $yayasan->telepon : $defaultTelepon);

        $email = ($lembaga && filled($lembaga->email))
            ? $lembaga->email
            : (($yayasan && filled($yayasan->email)) ? $yayasan->email : $defaultEmail);

        $logoUrl = $lembaga ? $lembaga->logo_url : asset('images/logo.png');

        return [
            'lembaga'      => $lembaga,
            'yayasan_nama' => $yayasanHeader,
            'nama'         => $rawNama,
            'nama_lines'   => $namaLines,
            'alamat'       => $alamat,
            'telepon'      => $telepon,
            'email'        => $email,
            'logo_url'     => $logoUrl,
        ];
    }

    /**
     * Data header Stiker Identitas Santri khusus Pondok (logo, nama, alamat, telepon sesuai lembaga Pondok).
     * Nama dipecah menjadi baris atas (mis. "PONDOK PESANTREN") dan baris bawah besar (mis. "AL MUTTAQIN").
     */
    public static function identitasStikerData(): array
    {
        $kop = static::kopForJenjang('Reguler');

        $raw = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($kop['nama'] ?? ''))));
        $atas = 'PONDOK PESANTREN';
        $bawah = $raw !== '' ? $raw : 'AL MUTTAQIN';

        if (preg_match('/^(?:YAYASAN\s+)?(?:PONDOK PESANTREN|PONPES)\s+(.+)$/', $raw, $m)) {
            $bawah = trim($m[1]);
        } elseif (count($kop['nama_lines'] ?? []) >= 2) {
            $atas = trim((string) $kop['nama_lines'][0]);
            $bawah = trim(implode(' ', array_slice($kop['nama_lines'], 1)));
        }

        return [
            'logo_url' => $kop['logo_url'],
            'atas'     => $atas,
            'bawah'    => $bawah,
            'alamat'   => strtoupper(trim((string) ($kop['alamat'] ?? ''))),
            'telepon'  => trim((string) ($kop['telepon'] ?? '')),
        ];
    }

    /**
     * Format nama lembaga pada KOP surat menjadi 1-2 baris proporsional.
     */
    protected static function formatKopNamaLines(string $rawNama): array
    {
        $normalized = preg_replace('/\s+/', ' ', strtoupper(trim($rawNama)));

        $expansions = [
            'SMP AL MUTTAQIN'                => ['SEKOLAH MENENGAH PERTAMA', 'AL MUTTAQIN'],
            'SMA AL MUTTAQIN'                => ['SEKOLAH MENENGAH ATAS', 'AL MUTTAQIN'],
            'SMK AL MUTTAQIN'                => ['SEKOLAH MENENGAH KEJURUAN', 'AL MUTTAQIN'],
            'SD IT AL MUTTAQIN'              => ['SEKOLAH DASAR ISLAM TERPADU', 'AL MUTTAQIN'],
            'SDIT AL MUTTAQIN'               => ['SEKOLAH DASAR ISLAM TERPADU', 'AL MUTTAQIN'],
            'RA AL MUTTAQIN'                 => ['RAUDHATUL ATHFAL', 'AL MUTTAQIN'],
            'PONDOK PESANTREN AL MUTTAQIN'   => ['PONDOK PESANTREN', 'AL MUTTAQIN'],
        ];

        if (isset($expansions[$normalized])) {
            return $expansions[$normalized];
        }

        // Bila admin menulis nama panjang berakhiran "AL MUTTAQIN", pecah rapi sebelum "AL MUTTAQIN"
        if (str_ends_with($normalized, ' AL MUTTAQIN') && strlen($normalized) > 22) {
            $prefix = trim(substr($normalized, 0, -strlen(' AL MUTTAQIN')));
            if ($prefix !== '') {
                return [$prefix, 'AL MUTTAQIN'];
            }
        }

        return [$normalized];
    }

    /**
     * Pengaturan absensi lembaga.
     */
    public function pengaturanAbsensi()
    {
        return $this->hasOne(PengaturanAbsensi::class);
    }

    /**
     * Relasi mata pelajaran yang diajarkan di lembaga ini.
     */
    public function mataPelajarans()
    {
        return $this->hasMany(MataPelajaran::class);
    }

    /**
     * Dapatkan atau buat pengaturan absensi default untuk lembaga ini.
     */
    public function getOrCreatePengaturanAbsensi(): PengaturanAbsensi
    {
        return $this->pengaturanAbsensi ?? $this->pengaturanAbsensi()->create([
            'jam_masuk'                  => '07:00:00',
            'toleransi_terlambat_menit'  => 15,
            'jam_pulang'                 => '15:30:00',
            'latitude'                   => -7.327434,
            'longitude'                  => 108.220761,
            'radius_meter'               => 100,
            'is_active'                  => true,
            'qr_secret_key'              => bin2hex(random_bytes(16)),
        ]);
    }

    /**
     * Teks judul lembaga untuk sidebar & switch lembaga.
     */
    public function getBrandTitleAttribute(): string
    {
        if (filled($this->nama)) {
            return strtoupper(trim((string) $this->nama));
        }

        return match (strtolower((string) $this->kode)) {
            'smp'     => 'SMP AL MUTTAQIN',
            'sma'     => 'SMA AL MUTTAQIN',
            'yayasan' => 'YAYASAN PONDOK PESANTREN MUTTAQIN',
            default   => strtoupper(trim((string) ($this->singkatan ?: $this->kode ?: 'PONDOK PESANTREN AL MUTTAQIN'))),
        };
    }

    /**
     * Propagasi perubahan singkatan / kode lembaga ke seluruh modul yang menyimpan label jenjang
     * (Link Penerimaan SPMB, Gelombang, Pendaftaran, Siswa, Kelas, Ekskul, Jam Pelajaran).
     */
    public static function propagateRename(self $lembaga, array $oldAliases, string $newJenjangKey): void
    {
        $newKey = trim($newJenjangKey);
        if ($newKey === '') {
            return;
        }

        $oldLower = array_values(array_unique(array_filter(array_map(
            fn ($v) => strtolower(trim((string) $v)),
            $oldAliases
        ))));
        if (empty($oldLower)) {
            return;
        }

        $matchesOld = function ($value) use ($oldLower): bool {
            return in_array(strtolower(trim((string) $value)), $oldLower, true);
        };

        $replaceAssocKeys = function (?array $map) use ($matchesOld, $newKey): ?array {
            if (!is_array($map)) {
                return $map;
            }
            $updated = [];
            foreach ($map as $k => $v) {
                $targetKey = $matchesOld($k) ? $newKey : $k;
                if (!array_key_exists($targetKey, $updated) || filled($v)) {
                    $updated[$targetKey] = $v;
                }
            }
            return $updated;
        };

        // 1. Update PenerimaanSantri & PenerimaanGelombang
        if (\Illuminate\Support\Facades\Schema::hasTable('penerimaan_santris')) {
            $events = PenerimaanSantri::with('gelombangs')->get();
            foreach ($events as $event) {
                $dirty = false;

                $rawList = is_array($event->jenjangs) && !empty($event->jenjangs)
                    ? $event->jenjangs
                    : array_values(array_filter(array_map('trim', explode(',', (string) $event->jenjang))));

                $newList = [];
                foreach ($rawList as $item) {
                    if ($matchesOld($item)) {
                        $newList[] = $newKey;
                        if ($item !== $newKey) {
                            $dirty = true;
                        }
                    } else {
                        $newList[] = $item;
                    }
                }
                $newList = array_values(array_unique($newList));

                $newWa = $replaceAssocKeys($event->kontak_wa_per_jenjang);
                $newLok = $replaceAssocKeys($event->lokasi_seleksi_per_jenjang);

                if ($newWa !== $event->kontak_wa_per_jenjang || $newLok !== $event->lokasi_seleksi_per_jenjang) {
                    $dirty = true;
                }

                if ($dirty) {
                    $event->update([
                        'jenjangs'                   => $newList,
                        'jenjang'                    => strcasecmp(trim((string) $event->jenjang), 'Semua') === 0 ? 'Semua' : implode(', ', $newList),
                        'kontak_wa_per_jenjang'      => $newWa,
                        'lokasi_seleksi_per_jenjang' => $newLok,
                    ]);
                }

                foreach ($event->gelombangs as $gel) {
                    $newKuota = $replaceAssocKeys($gel->kuota_per_jenjang);
                    if ($newKuota !== $gel->kuota_per_jenjang) {
                        $gel->update(['kuota_per_jenjang' => $newKuota]);
                    }
                }
            }
        }

        // 2. Update tabel pendaftarans, siswas, time_slots (berdasarkan alias lama)
        foreach (['pendaftarans', 'siswas', 'time_slots'] as $tableName) {
            if (\Illuminate\Support\Facades\Schema::hasTable($tableName) && \Illuminate\Support\Facades\Schema::hasColumn($tableName, 'jenjang')) {
                \Illuminate\Support\Facades\DB::table($tableName)
                    ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(jenjang))'), $oldLower)
                    ->update(['jenjang' => $newKey]);
            }
        }

        // 3. Update classrooms & ekstrakurikulers berdasarkan lembaga_id
        if (\Illuminate\Support\Facades\Schema::hasTable('classrooms')) {
            Classroom::where('lembaga_id', $lembaga->id)->update(['jenjang' => $newKey]);
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('ekstrakurikulers')) {
            Ekstrakurikuler::where('lembaga_id', $lembaga->id)
                ->whereRaw("UPPER(COALESCE(jenjang, '')) != 'ALL'")
                ->update(['jenjang' => $newKey]);
        }
    }

    /**
     * Nama singkat lembaga untuk tampilan filter & ringkas (Yayasan, Pondok, SMA, SMP).
     */
    public function getNamaSingkatAttribute(): string
    {
        return match (strtolower($this->kode)) {
            'yayasan' => 'Yayasan',
            'pondok'  => 'Pondok',
            'sma'     => 'SMA',
            'smp'     => 'SMP',
            default   => $this->singkatan ?: $this->nama,
        };
    }

    /**
     * Label nama lembaga yang rapi dan konsisten untuk topbar atas mobile.
     * Semua cabang RA (Kota, Gemarang, Caruban, Joho, dll.) tampil seragam "RA Al Muttaqin",
     * sedangkan dropdown pindah lembaga & sidebar desktop tetap menampilkan nama lengkap cabang.
     */
    public function getMobileTopbarTitleAttribute(): string
    {
        $kode = strtolower(trim((string) $this->kode));
        $nama = strtolower(trim((string) $this->nama));
        $singkatan = strtolower(trim((string) $this->singkatan));
        $combined = trim($nama . ' ' . $singkatan);

        if ($kode === 'yayasan' || str_contains($nama, 'yayasan')) {
            return 'Yayasan Muttaqin';
        }

        if ($kode === 'pondok' || str_contains($nama, 'pondok') || str_contains($nama, 'pesantren')) {
            return 'Pondok Al Muttaqin';
        }

        if ($kode === 'sma' || preg_match('/\bsma\b/i', $combined)) {
            return 'SMA Al Muttaqin';
        }

        if ($kode === 'smp' || preg_match('/\bsmp\b/i', $combined)) {
            return 'SMP Al Muttaqin';
        }

        if (
            in_array($kode, ['sdit', 'sd_it', 'sd-it'], true)
            || preg_match('/\bsd\s*it\b/i', $combined)
        ) {
            return 'SD IT Al Muttaqin';
        }

        if (
            $kode === 'ra'
            || str_starts_with($kode, 'ra_')
            || str_starts_with($kode, 'ra-')
            || preg_match('/^ra\b|\bra\b/i', $combined)
        ) {
            return 'RA Al Muttaqin';
        }

        return trim((string) ($this->nama ?: $this->singkatan ?: 'Al Muttaqin'));
    }
}

