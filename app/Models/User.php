<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, NormalizesTextAttributes;

    protected array $titleCaseAttributes = [
        'name',
        'jabatan',
        'tempat_lahir',
        'mata_pelajaran',
        'pondok_materi',
        'alamat',
    ];

    protected array $sentenceCaseAttributes = [
        'pondok_catatan',
        'mapel_catatan',
        'approval_note',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'rfid_uid',
        'name',
        'gelar_depan',
        'gelar_belakang',
        'email',
        'foto',
        'ttd_path',
        'password',
        'role',
        'jabatan',
        'mata_pelajaran',
        'mapel_diajukan',
        'mapel_status',
        'mapel_catatan',
        'mapel_diajukan_at',
        'mapel_diverifikasi_at',
        'mapel_diverifikasi_by',
        'nip',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'telepon',
        'alamat',
        'primary_lembaga_id',
        'is_guru_sekolah',
        'is_guru_pondok',
        'lokasi_pondok',
        'pondok_kelas_ids',
        'pondok_materi',
        'pondok_catatan',
        'is_active',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_note',
        'can_approve_users',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'can_approve_users' => 'boolean',
            'is_guru_sekolah' => 'boolean',
            'is_guru_pondok' => 'boolean',
            'pondok_kelas_ids' => 'array',
            'must_change_password' => 'boolean',
            'approved_at' => 'datetime',
            'mapel_diajukan_at' => 'datetime',
            'mapel_diverifikasi_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke lembaga utama
     */
    public function primaryLembaga()
    {
        return $this->belongsTo(Lembaga::class, 'primary_lembaga_id');
    }

    /**
     * Relasi ke semua lembaga yang dapat diakses (bisa lebih dari satu)
     */
    public function lembagas()
    {
        return $this->belongsToMany(Lembaga::class, 'user_lembagas', 'user_id', 'lembaga_id');
    }

    /**
     * Relasi ke matriks hak akses menu
     */
    public function permissions()
    {
        return $this->hasMany(UserPermission::class);
    }

    /**
     * Relasi ke data presensi guru
     */
    public function presensiGurus()
    {
        return $this->hasMany(PresensiGuru::class);
    }

    /**
     * Relasi ke user yayasan yang memverifikasi mapel
     */
    public function mapelDiverifikasiBy()
    {
        return $this->belongsTo(User::class, 'mapel_diverifikasi_by');
    }

    /**
     * Relasi ke user yayasan yang menyetujui / menolak pendaftaran akun
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Normalisasi nama lengkap yang dijadikan ID login (rapikan spasi berlebih).
     */
    public static function normalizeLoginName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', trim($name)));
    }

    /**
     * Cek apakah sudah ada minimal satu akun Yayasan aktif yang ditunjuk sebagai Pengapprove Akun.
     */
    public static function hasDesignatedApprovers(): bool
    {
        return static::whereIn('role', ['yayasan', 'super_admin'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('approval_status', 'approved')->orWhereNull('approval_status');
            })
            ->where('can_approve_users', true)
            ->exists();
    }

    /**
     * Cek apakah user ini berhak menyetujui/menolak pendaftaran akun mandiri.
     * Jika belum ada satupun Pengapprove yang ditunjuk, seluruh akun Yayasan aktif menjadi fallback sementara.
     */
    public function canApproveUserRegistrations(): bool
    {
        if (!$this->isYayasan() || !$this->is_active || !$this->isApprovedAccount()) {
            return false;
        }

        if (static::hasDesignatedApprovers()) {
            return (bool) $this->can_approve_users;
        }

        return true;
    }

    /**
     * Jumlah pendaftaran akun baru yang sedang menunggu persetujuan.
     */
    public static function pendingRegistrationsCount(): int
    {
        return static::where('approval_status', 'pending')->count();
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isRejectedApproval(): bool
    {
        return $this->approval_status === 'rejected';
    }

    public function isApprovedAccount(): bool
    {
        return empty($this->approval_status) || $this->approval_status === 'approved';
    }

    /**
     * Daftar label field profil utama yang masih kosong pada akun pengguna.
     * (NIP/NUPTK, Email, dan Foto bersifat opsional agar pengguna tanpa NIP/email tidak terjebak.)
     *
     * @return array<int, string>
     */
    public function missingProfileFields(): array
    {
        $requiredFields = [
            'jabatan'       => 'Jabatan / Tugas',
            'jenis_kelamin' => 'Jenis Kelamin',
            'tempat_lahir'  => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'telepon'       => 'Nomor WhatsApp / HP',
            'alamat'        => 'Alamat Lengkap',
        ];

        $missing = [];
        foreach ($requiredFields as $column => $label) {
            $value = $this->{$column};
            if (is_string($value)) {
                $value = trim($value);
            }
            if ($value === null || $value === '' || $value === '-') {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Cek apakah seluruh data profil utama pengguna sudah dilengkapi.
     */
    public function isProfileComplete(): bool
    {
        return empty($this->missingProfileFields());
    }

    /**
     * Persentase kelengkapan profil utama (0-100).
     */
    public function profileCompletionPercent(): int
    {
        $total = 6;
        $missing = count($this->missingProfileFields());
        $filled = max(0, $total - $missing);

        return (int) round(($filled / $total) * 100);
    }

    /**
     * Temukan akun berdasarkan Nama Lengkap (ID login baru, case-insensitive) atau Email (kompatibilitas akun lama).
     */
    public static function findByLoginIdentifier(string $identifier): ?self
    {
        $raw = trim($identifier);
        if ($raw === '') {
            return null;
        }

        $normalized = static::normalizeLoginName($raw);
        $lowerRaw = mb_strtolower($raw, 'UTF-8');
        $lowerNorm = mb_strtolower($normalized, 'UTF-8');

        $findByEmail = function () use ($lowerRaw) {
            return static::whereNotNull('email')
                ->whereRaw('LOWER(email) = ?', [$lowerRaw])
                ->first();
        };

        $findByName = function () use ($lowerRaw, $lowerNorm) {
            return static::whereRaw('LOWER(TRIM(name)) = ?', [$lowerNorm])
                ->orWhereRaw('LOWER(TRIM(name)) = ?', [$lowerRaw])
                ->first();
        };

        if (str_contains($raw, '@')) {
            return $findByEmail() ?? $findByName();
        }

        return $findByName() ?? $findByEmail();
    }

    /**
     * Cek apakah user adalah pengurus yayasan / super admin
     */
    public function isYayasan(): bool
    {
        return in_array($this->role, ['yayasan', 'super_admin']);
    }

    /**
     * Cek apakah user memiliki akses ke kode lembaga tertentu
     */
    public function hasAccessToLembaga(string $kode): bool
    {
        if ($this->isYayasan()) {
            return true;
        }

        if ($this->primaryLembaga && $this->primaryLembaga->kode === $kode) {
            return true;
        }

        return $this->lembagas->contains('kode', $kode);
    }

    /**
     * Mengambil daftar lembaga yang dapat diakses user
     */
    public function accessibleLembagas()
    {
        if ($this->isYayasan()) {
            return Lembaga::where('is_active', true)->orderBy('urutan')->get();
        }

        $list = $this->lembagas()->where('is_active', true)->orderBy('urutan')->get();
        if ($list->isEmpty() && $this->primaryLembaga) {
            return collect([$this->primaryLembaga]);
        }

        return $list;
    }

    /**
     * Mendapatkan objek Lembaga yang sedang aktif di sesi user
     */
    public function currentLembaga(): ?Lembaga
    {
        $activeKode = session('active_lembaga');

        if ($activeKode && $this->hasAccessToLembaga($activeKode)) {
            $lembaga = Lembaga::where('kode', $activeKode)->where('is_active', true)->first();
            if ($lembaga) {
                return $lembaga;
            }
        }

        // Default ke lembaga pertama yang bisa diakses
        $accessible = $this->accessibleLembagas();
        if ($accessible->isNotEmpty()) {
            $first = $accessible->first();
            session(['active_lembaga' => $first->kode]);
            return $first;
        }

        return null;
    }

    /**
     * Relasi mata pelajaran yang diampu oleh guru ini
     */
    public function mataPelajaranPengampu()
    {
        return $this->hasMany(MataPelajaran::class, 'guru_id');
    }

    /**
     * Peta grup menu ke daftar kode submenu granular di dalamnya
     */
    public static function groupPermissionChildrenMap(): array
    {
        return [
            'data_warga'         => ['siswa', 'guru_warga', 'lulus_warga', 'mutasi_warga'],
            'sekolah'            => ['sekolah_jurnal', 'sekolah_rekap_jurnal', 'ekskul', 'jadwal_pelajaran', 'jadwal_saya'],
            'ujian'              => ['ujian_soal', 'ujian_ljk', 'ujian_sesi', 'ujian_berita_acara', 'ujian_koreksi', 'ujian_nilai'],
            'erapor'             => ['erapor_pengaturan', 'erapor_tp', 'erapor_nilai', 'erapor_ekskul', 'erapor_wali_kelas', 'erapor_cetak'],
            'pondok'             => ['materi_pondok', 'target_pengajian', 'jurnal_mengaji', 'capaian_materi', 'rapor_pondok'],
            'perpustakaan'       => ['daftar_buku', 'pinjam_buku'],
            'perizinan'          => ['perizinan_sambang', 'perizinan_sakit', 'perizinan_haid'],
            'pelanggaran'        => ['pelanggaran_input', 'pelanggaran_rekap'],
            'rekap_absensi'      => ['rekap_sholat', 'rekap_pengajian', 'rekap_sekolah', 'rekap_guru', 'rekap_ekskul'],
            'rekap_pondok'       => ['rekap_sholat', 'rekap_pengajian'],
            'analisis'           => ['analisis_ketertiban'],
            'data_master'        => ['master_jam', 'master_lembaga', 'master_import_siswa'],
            'pengaturan_absensi' => ['pengaturan_sesi', 'monitor_rfid'],
            'pengaturan_sekolah' => ['pengaturan_sesi', 'monitor_rfid', 'guru_sekolah', 'plotting_mapel', 'plotting_kelas', 'plotting_ekskul'],
            'pengaturan_pondok'  => ['plotting_kamar', 'plotting_wali_kamar', 'plotting_pengajian', 'kurikulum_pengajian', 'guru_pondok'],
            'master_kelas'       => ['plotting_kelas'],
        ];
    }

    /**
     * Peta kode submenu granular ke kode menu induk (legacy fallback)
     */
    public static function legacyParentPermissionMap(): array
    {
        return [
            'guru_warga'               => 'siswa',
            'lulus_warga'              => 'siswa',
            'mutasi_warga'             => 'siswa',
            'nfc'                      => 'siswa',
            'sekolah_jurnal'           => 'sekolah',
            'sekolah_rekap_jurnal'     => 'sekolah',
            'ujian'                    => 'sekolah',
            'ujian_soal'               => 'ujian',
            'ujian_ljk'                => 'ujian',
            'ujian_sesi'               => 'ujian',
            'ujian_berita_acara'       => 'ujian',
            'ujian_koreksi'            => 'ujian',
            'ujian_nilai'              => 'ujian',
            'erapor'                   => 'sekolah',
            'erapor_pengaturan'        => 'erapor',
            'erapor_tp'                => 'erapor',
            'erapor_nilai'             => 'erapor',
            'erapor_ekskul'            => 'erapor',
            'erapor_wali_kelas'        => 'erapor',
            'erapor_cetak'             => 'erapor',
            'ekskul'                   => 'sekolah',
            'jurnal_ekskul'            => 'ekskul',
            'jadwal_pelajaran'         => 'sekolah',
            'jadwal_saya'              => 'jadwal_pelajaran',
            'materi_pondok'            => 'pondok',
            'target_pengajian'         => 'pondok',
            'jurnal_mengaji'           => 'pondok',
            'capaian_materi'           => 'pondok',
            'rapor_pondok'             => 'pondok',
            'pelanggaran_input'        => 'pelanggaran',
            'pelanggaran_rekap'        => 'pelanggaran',
            'daftar_buku'              => 'perpustakaan',
            'pinjam_buku'              => 'perpustakaan',
            'rekap_sholat'             => 'rekap_absensi',
            'rekap_pengajian'          => 'rekap_absensi',
            'rekap_sekolah'            => 'sekolah',
            'rekap_guru'               => 'rekap_absensi',
            'rekap_ekskul'             => 'rekap_absensi',
            'analisis_ketertiban'      => 'analisis',
            'master_jam'               => 'data_master',
            'master_lembaga'           => 'data_master',
            'master_import_siswa'      => 'data_master',
            'master_kelas'             => 'plotting_kelas',
            'pengaturan_sesi'          => 'pengaturan_absensi',
            'monitor_rfid'             => 'pengaturan_absensi',
            'plotting_kelas_pengajian' => 'plotting_pengajian',
            'plotting_wali_kamar'      => 'plotting_kamar',
            'kurikulum_pengajian'      => 'plotting_pengajian',
        ];
    }

    /**
     * Cek hak akses granular per menu dan tindakan
     *
     * @param string $menuCode
     * @param string $action (view, create, edit, delete)
     */
    public function canDo(string $menuCode, string $action = 'view'): bool
    {
        // Yayasan / Super Admin memiliki hak penuh untuk semua menu
        if ($this->isYayasan()) {
            return true;
        }

        $field = 'can_' . $action;
        $perms = $this->permissions;

        // 1. Jika yang dicek adalah kode grup (misal: pondok, sekolah, perpustakaan, data_warga, rekap_absensi),
        //    prioritaskan evaluasi dari submenu anak yang sudah tersimpan di database
        $groupMap = self::groupPermissionChildrenMap();
        if (isset($groupMap[$menuCode])) {
            $childPerms = $perms->whereIn('menu_code', $groupMap[$menuCode]);
            if ($childPerms->isNotEmpty()) {
                return $childPerms->contains(fn ($p) => (bool) ($p->{$field} ?? false));
            }

            $explicitGroupPerm = $perms->firstWhere('menu_code', $menuCode);
            if ($explicitGroupPerm !== null) {
                return (bool) ($explicitGroupPerm->{$field} ?? false);
            }
        }

        // 2. Cek izin eksplisit pada menu_code terkait di tabel user_permissions
        $perm = $perms->firstWhere('menu_code', $menuCode);
        if ($perm !== null) {
            return (bool) ($perm->{$field} ?? false);
        }

        // 3. Cek fallback ke menu induk (legacy parent) bila akun belum memiliki baris submenu spesifik
        $parentMap = self::legacyParentPermissionMap();
        $visited = [$menuCode];
        $currentCode = $menuCode;
        while (isset($parentMap[$currentCode])) {
            $parentCode = $parentMap[$currentCode];
            if (in_array($parentCode, $visited, true)) {
                break;
            }
            $visited[] = $parentCode;

            $parentPerm = $perms->firstWhere('menu_code', $parentCode);
            if ($parentPerm !== null) {
                return (bool) ($parentPerm->{$field} ?? false);
            }
            $currentCode = $parentCode;
        }

        // 4. Jika akun sudah diatur menggunakan matriks hak akses granular, jangan gunakan default role
        $granularCodes = [
            'sekolah_jurnal', 'sekolah_rekap_jurnal', 'jadwal_saya', 'ujian',
            'ujian_soal', 'ujian_ljk', 'ujian_sesi', 'ujian_berita_acara', 'ujian_koreksi', 'ujian_nilai',
            'erapor', 'erapor_pengaturan', 'erapor_tp', 'erapor_nilai', 'erapor_ekskul', 'erapor_wali_kelas', 'erapor_cetak',
            'materi_pondok', 'target_pengajian', 'jurnal_mengaji', 'capaian_materi', 'rapor_pondok',
            'daftar_buku', 'pinjam_buku',
            'pelanggaran_input', 'pelanggaran_rekap',
            'guru_warga', 'lulus_warga', 'mutasi_warga', 'nfc',
            'rekap_sholat', 'rekap_pengajian', 'rekap_sekolah', 'rekap_guru', 'analisis_ketertiban',
            'pengaturan_sesi', 'monitor_rfid', 'plotting_pengajian', 'plotting_wali_kamar', 'kurikulum_pengajian', 'guru_pondok',
            'guru_sekolah', 'plotting_mapel', 'plotting_kelas', 'plotting_ekskul',
            'master_jam', 'master_lembaga', 'master_import_siswa', 'perizinan_haid',
        ];
        if ($perms->whereIn('menu_code', $granularCodes)->isNotEmpty()) {
            return false;
        }

        // 5. Fallback default berdasarkan role hanya untuk akun yang belum dikonfigurasi matriks granularnya
        if (in_array($this->role, ['admin_lembaga', 'guru']) && in_array($menuCode, [
            'sekolah', 'sekolah_jurnal', 'sekolah_rekap_jurnal', 'jadwal_pelajaran', 'jadwal_saya', 'ujian',
            'ujian_soal', 'ujian_ljk', 'ujian_sesi', 'ujian_berita_acara', 'ujian_koreksi', 'ujian_nilai',
            'erapor', 'erapor_tp', 'erapor_nilai', 'erapor_ekskul', 'erapor_wali_kelas', 'erapor_cetak',
            'ekskul', 'jurnal_ekskul', 'plotting_ekskul', 'rekap_ekskul', 'rekap_sekolah',
            'pelanggaran', 'pelanggaran_input', 'pelanggaran_rekap',
            'analisis', 'analisis_ketertiban'
        ], true)) {
            return true;
        }

        if ($this->role === 'admin_lembaga' && $menuCode === 'erapor_pengaturan') {
            return true;
        }

        if ($this->role === 'admin_lembaga' && $this->hasAccessToLembaga('pondok') && in_array($menuCode, [
            'pondok', 'materi_pondok', 'target_pengajian', 'jurnal_mengaji', 'capaian_materi', 'rapor_pondok',
            'pengaturan_pondok', 'plotting_kamar', 'plotting_wali_kamar', 'plotting_pengajian', 'plotting_kelas_pengajian', 'kurikulum_pengajian', 'guru_pondok',
            'rekap_pondok', 'rekap_sholat', 'rekap_pengajian', 'rekap_absensi', 'rekap_guru',
            'perizinan', 'perizinan_haid', 'perizinan_sambang', 'perizinan_sakit',
            'pelanggaran', 'pelanggaran_input', 'pelanggaran_rekap',
            'analisis', 'analisis_ketertiban'
        ], true)) {
            return true;
        }

        if (in_array($this->role, ['guru', 'musyrif']) && in_array($menuCode, [
            'pondok', 'materi_pondok', 'target_pengajian', 'jurnal_mengaji', 'capaian_materi', 'rapor_pondok',
            'perpustakaan', 'daftar_buku', 'pinjam_buku',
            'rekap_pondok', 'rekap_sholat', 'rekap_pengajian', 'rekap_absensi', 'rekap_guru',
            'perizinan', 'perizinan_haid', 'perizinan_sambang', 'perizinan_sakit',
            'pelanggaran', 'pelanggaran_input', 'pelanggaran_rekap',
            'analisis', 'analisis_ketertiban'
        ], true)) {
            return true;
        }

        if ($this->role === 'admin_lembaga' && in_array($menuCode, [
            'perpustakaan', 'daftar_buku', 'pinjam_buku',
            'presensi', 'rekap_absensi', 'rekap_sekolah', 'rekap_guru',
            'pengaturan_absensi', 'pengaturan_sekolah', 'pengaturan_sesi', 'monitor_rfid', 'guru_sekolah',
            'plotting_mapel', 'plotting_kelas', 'plotting_ekskul', 'ekskul', 'jurnal_ekskul', 'rekap_ekskul',
            'jadwal_pelajaran', 'jadwal_saya',
            'data_master', 'master_kelas', 'master_jam', 'master_lembaga', 'master_import_siswa',
            'pelanggaran', 'pelanggaran_input', 'pelanggaran_rekap',
            'analisis', 'analisis_ketertiban'
        ], true)) {
            return true;
        }

        return false;
    }

    /**
     * Relasi jadwal mengajar yang diampu guru ini.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'teacher_id');
    }

    /**
     * URL publik foto profil (null bila belum diunggah atau file tidak ada).
     */
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->foto)) {
            return asset('storage/' . $this->foto);
        }
        return null;
    }

    /**
     * URL publik gambar tanda tangan guru / wali kelas.
     */
    public function getTtdUrlAttribute(): ?string
    {
        if ($this->ttd_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->ttd_path)) {
            return asset('storage/' . $this->ttd_path);
        }
        return null;
    }

    /**
     * Nama lengkap guru disertai gelar depan & belakang untuk cetak rapor.
     */
    public function getNamaBergelarAttribute(): string
    {
        $depan = trim((string) ($this->gelar_depan ?? ''));
        $nama = trim((string) ($this->name ?? ''));
        $belakang = trim((string) ($this->gelar_belakang ?? ''));

        $full = $depan !== '' ? ($depan . ' ' . $nama) : $nama;
        if ($belakang !== '') {
            $full .= (str_starts_with($belakang, ',') ? '' : ', ') . $belakang;
        }

        return trim($full);
    }

    /**
     * Inisial nama pengguna (misal "Fulan Santri" => "FS", "Yayasan" => "YA" / "Y").
     */
    public function getInitialsAttribute(): string
    {
        $name = trim($this->name ?? '');
        if ($name === '') {
            return 'U';
        }
        $words = preg_split('/\s+/', $name);
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return strtoupper(mb_substr($name, 0, min(2, mb_strlen($name))));
    }

    /**
     * Daftar array mata pelajaran aktif yang diampu guru (mendukung 2 mapel atau lebih).
     */
    public function getDaftarMataPelajaranAttribute(): array
    {
        $raw = trim((string)($this->mata_pelajaran ?? ''));
        if (empty($raw)) return [];
        return array_values(array_filter(array_map('trim', preg_split('/[,|;]/', $raw))));
    }

    /**
     * Daftar array mata pelajaran yang diajukan guru (mendukung 2 mapel atau lebih).
     */
    public function getDaftarMapelDiajukanAttribute(): array
    {
        $raw = trim((string)($this->mapel_diajukan ?? ''));
        if (empty($raw)) return [];
        return array_values(array_filter(array_map('trim', preg_split('/[,|;]/', $raw))));
    }

    /**
     * Daftar array materi pondok yang diampu guru pondok.
     */
    public function getDaftarMateriPondokAttribute(): array
    {
        $raw = trim((string) ($this->pondok_materi ?? ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', preg_split('/[,|;]/', $raw))));
    }

    /**
     * Daftar array ID kelas pengajian yang diampu guru pondok (integer).
     */
    public function getDaftarKelasPengajianIdsAttribute(): array
    {
        $ids = $this->pondok_kelas_ids;
        if (!is_array($ids)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
    }

    /**
     * Lokasi pondok terkunci untuk akun ini ('pondok' atau 'rusun'); null jika Yayasan / lintas lokasi.
     */
    public function lockedPondokLokasi(): ?string
    {
        if ($this->isYayasan()) {
            return null;
        }

        $norm = \App\Support\PondokLokasi::normalize($this->lokasi_pondok, false);

        return in_array($norm, [\App\Support\PondokLokasi::PONDOK, \App\Support\PondokLokasi::RUSUN], true)
            ? $norm
            : null;
    }

    /**
     * Cek apakah akun ini diperbolehkan mengakses lokasi pondok tertentu ('pondok', 'rusun', atau 'semua').
     */
    public function canAccessPondokLokasi(string $lokasi): bool
    {
        if ($this->isYayasan()) {
            return true;
        }

        $locked = $this->lockedPondokLokasi();
        if ($locked === null) {
            return true;
        }

        $norm = \App\Support\PondokLokasi::normalize($lokasi, true);

        return $norm === $locked;
    }

    /**
     * Label lokasi pondok akun untuk tampilan tabel & profil.
     */
    public function getLokasiPondokLabelAttribute(): string
    {
        return \App\Support\PondokLokasi::shortLabel($this->lokasi_pondok);
    }

    /**
     * Scope guru/pengurus pondok sesuai lokasi aktif ('pondok' / 'rusun').
     * Akun lintas-lokasi (lokasi_pondok = null/'semua') tetap terlihat di kedua lokasi
     * kecuali diminta strictOnly = true.
     */
    public function scopeForLokasiPondok($query, ?string $lokasi, bool $includeSemua = true)
    {
        $norm = \App\Support\PondokLokasi::normalize($lokasi, true);
        if ($norm === null || $norm === \App\Support\PondokLokasi::SEMUA) {
            return $query;
        }

        if ($includeSemua) {
            return $query->where(function ($q) use ($norm) {
                $q->where('users.lokasi_pondok', $norm)
                  ->orWhereNull('users.lokasi_pondok')
                  ->orWhere('users.lokasi_pondok', '')
                  ->orWhere('users.lokasi_pondok', \App\Support\PondokLokasi::SEMUA);
            });
        }

        return $query->where('users.lokasi_pondok', $norm);
    }

    /**
     * Scope pengguna yang terafiliasi dengan lembaga tertentu (primary_lembaga_id atau user_lembagas).
     */
    public function scopeForLembagaModel($query, ?Lembaga $lembaga)
    {
        if (!$lembaga) {
            return $query;
        }

        return $query->where(function ($q) use ($lembaga) {
            $q->where('primary_lembaga_id', $lembaga->id)
              ->orWhereHas('lembagas', function ($l) use ($lembaga) {
                  $l->where('lembagas.id', $lembaga->id);
              });
        });
    }

    /**
     * Resolusi Lembaga Sekolah untuk Guru / Pegawai (SMP, SMA, SD IT, RA, atau lembaga formal lainnya).
     * Menentukan lembaga sekolah asal guru berdasarkan Mapel Diampu, Jabatan, Primary Lembaga, Akses Lembagas, atau Device Tap.
     */
    public function resolveSchoolLembaga(?string $deviceId = null): ?Lembaga
    {
        $formalSchools = Lembaga::formalOptions();
        $formalIds = $formalSchools->pluck('id')->all();

        // 1. Cek dari Mata Pelajaran yang diampu (Guru Sekolah)
        if ($this->is_guru_sekolah || !empty($this->mata_pelajaran) || $this->mapel_status === 'disetujui') {
            $mapelList = $this->daftar_mata_pelajaran;
            if (!empty($mapelList) && !empty($formalIds)) {
                $mapelRecords = \App\Models\MataPelajaran::with('lembaga')
                    ->whereIn('mata_pelajaran', $mapelList)
                    ->whereIn('lembaga_id', $formalIds)
                    ->get();

                $distinctLembagas = $mapelRecords->pluck('lembaga')->filter()->unique('id')->values();
                if ($distinctLembagas->count() === 1) {
                    return $distinctLembagas->first();
                }

                if ($distinctLembagas->count() > 1) {
                    // Jika mapel sama ada di beberapa sekolah (misal Matematika di SMP & SD IT),
                    // cocokkan dulu dengan jabatan, lalu primary_lembaga_id, lalu relasi lembagas user
                    $jabatanCheck = strtolower((string) ($this->jabatan ?? ''));
                    if ($jabatanCheck !== '') {
                        foreach ($distinctLembagas as $cand) {
                            $tokens = array_unique(array_filter([
                                strtolower(trim((string) $cand->kode)),
                                strtolower(trim((string) $cand->singkatan)),
                            ]));
                            foreach ($tokens as $tok) {
                                if (preg_match('/(?<![a-z0-9])' . preg_quote($tok, '/') . '(?![a-z0-9])/i', $jabatanCheck)) {
                                    return $cand;
                                }
                            }
                        }
                    }

                    $userFormalIds = $this->lembagas()->whereIn('lembagas.id', $formalIds)->pluck('lembagas.id')->all();
                    if ($this->primary_lembaga_id && in_array($this->primary_lembaga_id, $formalIds, true)) {
                        $primaryMatch = $distinctLembagas->firstWhere('id', $this->primary_lembaga_id);
                        if ($primaryMatch) {
                            return $primaryMatch;
                        }
                    }
                    $relMatch = $distinctLembagas->first(fn ($l) => in_array($l->id, $userFormalIds, true));
                    if ($relMatch) {
                        return $relMatch;
                    }

                    return $distinctLembagas->first();
                }
            }

            // Cek relasi langsung mataPelajaranPengampu jika kolom guru_id tersedia di tabel
            if (!empty($formalIds) && \Illuminate\Support\Facades\Schema::hasColumn('mata_pelajarans', 'guru_id')) {
                $mapelPengampu = \App\Models\MataPelajaran::with('lembaga')
                    ->where('guru_id', $this->id)
                    ->whereIn('lembaga_id', $formalIds)
                    ->first();
                if ($mapelPengampu && $mapelPengampu->lembaga) {
                    return $mapelPengampu->lembaga;
                }
            }
        }

        // 2. Cek dari Jabatan (misal "Operator SMP", "Guru SD IT", "Kepala RA", dll)
        // Gunakan batas kata agar kode pendek seperti "ra" tidak cocok dengan kata "operator"
        $jabatan = strtolower((string) ($this->jabatan ?? ''));
        if ($jabatan !== '') {
            foreach ($formalSchools as $fs) {
                $tokens = array_unique(array_filter([
                    strtolower(trim((string) $fs->kode)),
                    strtolower(trim((string) $fs->singkatan)),
                ]));
                foreach ($tokens as $tok) {
                    if (preg_match('/(?<![a-z0-9])' . preg_quote($tok, '/') . '(?![a-z0-9])/i', $jabatan)) {
                        return $fs;
                    }
                }
            }
        }

        // 3. Cek primaryLembaga jika merupakan lembaga formal
        if ($this->primaryLembaga && $this->primaryLembaga->isFormalSchool()) {
            return $this->primaryLembaga;
        }

        // 4. Cek relasi lembagas yang tergolong lembaga formal
        $sekolahLembagas = !empty($formalIds)
            ? $this->lembagas()->whereIn('lembagas.id', $formalIds)->get()
            : collect();

        if ($sekolahLembagas->count() === 1) {
            return $sekolahLembagas->first();
        }

        // 5. Cek dari device_id jika tap fisik dilakukan di alat khusus lembaga formal tertentu
        if ($deviceId) {
            $devId = strtolower($deviceId);
            foreach ($formalSchools as $fs) {
                $kode = strtolower(trim((string) $fs->kode));
                if ($kode !== '' && preg_match('/(?<![a-z0-9])' . preg_quote($kode, '/') . '(?![a-z0-9])/i', $devId)) {
                    return $fs;
                }
            }
        }

        // 6. Jika memiliki sekolahLembagas lebih dari 1 dan belum teridentifikasi, ambil yang pertama
        if ($sekolahLembagas->isNotEmpty()) {
            return $sekolahLembagas->first();
        }

        // 7. Fallback ke primaryLembaga atau lembaga pertama
        return $this->primaryLembaga ?: $this->lembagas()->first();
    }

}
