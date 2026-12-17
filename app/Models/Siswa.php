<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use NormalizesTextAttributes;

    protected array $titleCaseAttributes = [
        'nama_lengkap',
        'kamar',
        'agama',
        'status_dalam_keluarga',
        'wali_nama',
        'wali_pekerjaan',
        'wali_alamat',
        'tujuan_mutasi',
    ];

    protected array $sentenceCaseAttributes = [
        'keterangan_status',
    ];

    protected $fillable = [
        'rfid_uid',
        'nis',
        'nama_lengkap',
        'jenjang',
        'kelas',
        'kamar',
        'jenis_kelamin',
        'foto_siswa',
        'agama',
        'status_dalam_keluarga',
        'telepon_siswa',
        'diterima_di_kelas',
        'tanggal_diterima',
        'wali_nama',
        'wali_pekerjaan',
        'wali_alamat',
        'wali_hp',
        'nomor_ijazah_nasional',
        'nomor_transkrip',
        'kelas_pengajian_id',
        'tanggal_masuk_pengajian',
        'status',
        'kategori_lulus',
        'tahun_lulus',
        'tanggal_lulus',
        'tanggal_mutasi',
        'tujuan_mutasi',
        'keterangan_status',
        'pendaftaran_id',
    ];

    protected $casts = [
        'tanggal_lulus'           => 'date',
        'tanggal_mutasi'          => 'date',
        'tanggal_diterima'        => 'date',
        'tanggal_masuk_pengajian' => 'date',
    ];

    /**
     * Accessor jenis kelamin dengan fallback ke formulir pendaftaran dan kamar
     */
    public function getJenisKelaminAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }
        if ($this->pendaftaran && !empty($this->pendaftaran->jenis_kelamin)) {
            return $this->pendaftaran->jenis_kelamin;
        }
        if (!empty($this->kamar)) {
            if (stripos($this->kamar, 'putri') !== false || stripos($this->kamar, 'banat') !== false) {
                return 'Perempuan';
            }
            if (stripos($this->kamar, 'putra') !== false || stripos($this->kamar, 'banin') !== false) {
                return 'Laki-laki';
            }
        }
        return null;
    }

    /**
     * Accessor alias gender -> jenis_kelamin
     */
    public function getGenderAttribute(): ?string
    {
        return $this->jenis_kelamin;
    }

    /**
     * Accessor NISN dengan fallback ke data formulir pendaftaran
     */
    public function getNisnAttribute(): ?string
    {
        return $this->attributes['nisn'] ?? $this->pendaftaran?->nisn ?? null;
    }

    /**
     * Accessor NIS custom siswa (terpisah dari nomor pendaftaran PSB/SPMB).
     */
    public function getNisAttribute($value): ?string
    {
        $val = trim((string) ($value ?? ''));
        if ($val !== '') {
            return $val;
        }

        $pNis = trim((string) ($this->pendaftaran?->nis ?? ''));

        return $pNis !== '' ? $pNis : null;
    }

    /**
     * Accessor Nomor Pendaftaran (PSB/SPMB) dari formulir pendaftaran.
     */
    public function getNoPendaftaranAttribute(): ?string
    {
        $val = trim((string) ($this->pendaftaran?->no_induk ?? ''));

        return $val !== '' ? $val : null;
    }

    /**
     * Accessor NIS / No. Induk siswa untuk tampilan rapor & dokumen:
     * prioritaskan NIS custom, fallback ke nomor pendaftaran jika NIS belum diisi.
     */
    public function getNoIndukTampilAttribute(): ?string
    {
        return $this->nis ?: $this->no_pendaftaran;
    }

    /**
     * URL pas foto siswa untuk pelengkap rapor, buku induk & transkrip.
     */
    public function getFotoSiswaUrlAttribute(): ?string
    {
        if (!empty($this->foto_siswa) && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->foto_siswa)) {
            return asset('storage/' . $this->foto_siswa);
        }

        return null;
    }

    /**
     * Agama siswa untuk cetak rapor (default Islam).
     */
    public function getAgamaTampilAttribute(): string
    {
        $agama = trim((string) ($this->agama ?? ''));
        if ($agama !== '') {
            return $agama;
        }

        return $this->pendaftaran?->ayah_agama ?: 'Islam';
    }

    /**
     * Relasi ke data Master Kelas Pengajian
     */
    public function kelasPengajian()
    {
        return $this->belongsTo(MasterKelasPengajian::class, 'kelas_pengajian_id');
    }

    /**
     * Relasi ke data formulir pendaftaran
     */
    public function pendaftaran()
    {
        return $this->belongsTo(Pendaftaran::class);
    }

    /**
     * Relasi ke riwayat perizinan sambang
     */
    public function perizinanSambang()
    {
        return $this->hasMany(PerizinanSambang::class);
    }

    /**
     * Relasi ke riwayat perizinan sakit
     */
    public function perizinanSakit()
    {
        return $this->hasMany(PerizinanSakit::class);
    }

    /**
     * Relasi ke data presensi santri via RFID
     */
    public function presensiSantri()
    {
        return $this->hasMany(PresensiSantri::class, 'siswa_id');
    }

    /**
     * Label kelas siswa yang siap ditampilkan
     */
    public function getKelasTampilAttribute(): string
    {
        $kelas = trim((string) ($this->kelas ?? ''));
        if ($kelas !== '') {
            return $kelas;
        }

        if ($this->relationLoaded('kelasPengajian') && $this->kelasPengajian) {
            return $this->kelasPengajian->nama_kelas;
        }

        $jenjang = trim((string) ($this->jenjang ?? ''));

        return $jenjang !== '' ? $jenjang : '-';
    }

    /**
     * Relasi ke data capaian materi pondok
     */
    public function capaianMateris()
    {
        return $this->hasMany(PondokCapaianMateri::class, 'siswa_id');
    }

    /**
     * Relasi ke data pelanggaran siswa
     */
    public function pelanggarans()
    {
        return $this->hasMany(Pelanggaran::class, 'siswa_id');
    }

    /**
     * Relasi ke data ekstrakurikuler yang diikuti
     */
    public function ekstrakurikulers()
    {
        return $this->belongsToMany(Ekstrakurikuler::class, 'ekstrakurikuler_siswas', 'siswa_id', 'ekstrakurikuler_id')
            ->withPivot(['id', 'peran', 'tanggal_bergabung', 'is_active'])
            ->withTimestamps();
    }

    /**
     * Scope siswa yang masih terdaftar aktif sebagai peserta didik
     * (mencakup status 'aktif', 'pulang' / izin sambang, 'sakit', atau null;
     * hanya mengecualikan siswa yang sudah 'lulus', 'mutasi', 'keluar', 'alumni', 'nonaktif', atau 'ditolak').
     */
    public function scopeMasihTerdaftar(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('siswas.status')
              ->orWhere('siswas.status', '')
              ->orWhereRaw("LOWER(TRIM(siswas.status)) NOT IN ('lulus', 'mutasi', 'keluar', 'alumni', 'nonaktif', 'ditolak')");
        });
    }

    /**
     * Lokasi asrama/pondok otomatis berdasarkan jenjang:
     * - SMA              -> 'rusun'
     * - SMP / Reguler    -> 'pondok'
     * - SD IT / RA / dll -> null (bukan santri asrama)
     */
    public function getLokasiPondokAttribute(): ?string
    {
        return \App\Support\PondokLokasi::lokasiForSiswa($this);
    }

    /**
     * Scope filter santri berdasarkan lokasi pondok ('pondok', 'rusun', atau 'semua' boarding).
     */
    public function scopeForLokasiPondok(Builder $query, ?string $lokasi): Builder
    {
        if ($lokasi === null || trim($lokasi) === '') {
            return $query;
        }

        return \App\Support\PondokLokasi::applySiswaLokasiFilter($query, $lokasi);
    }

    /**
     * Scope terpadu mengikuti konteks aktif (Sekolah Formal / Lokasi Pondok / Semua Boarding / Yayasan).
     */
    public function scopeForActiveContext(Builder $query, ?User $user = null, ?string $roomKode = null): Builder
    {
        return \App\Support\PondokLokasi::applySiswaQueryScope($query, $user, $roomKode);
    }

    /**
     * Scope filter santri/siswa berdasarkan room/lembaga yang aktif.
     * Room 'pondok' & 'yayasan' menampilkan semua santri,
     * sedangkan room lembaga formal (SMP, SMA, SD IT, RA, dll) hanya menyaring siswa lembaga tersebut.
     */
    public function scopeForLembaga(Builder $query, ?string $kodeLembaga): Builder
    {
        if (Lembaga::isGlobalRoom($kodeLembaga)) {
            return $query;
        }

        $aliases = Lembaga::jenjangAliasesForRoom($kodeLembaga);
        if (empty($aliases)) {
            $aliases = [strtoupper(trim((string) $kodeLembaga))];
        }
        $lowerAliases = array_values(array_unique(array_map('strtolower', $aliases)));

        return $query->where(function ($q) use ($lowerAliases) {
            $q->whereRaw('LOWER(TRIM(jenjang)) IN (' . implode(',', array_fill(0, count($lowerAliases), '?')) . ')', $lowerAliases)
              ->orWhereHas('pendaftaran', function ($p) use ($lowerAliases) {
                  $p->whereRaw('LOWER(TRIM(jenjang)) IN (' . implode(',', array_fill(0, count($lowerAliases), '?')) . ')', $lowerAliases);
              });
        });
    }

    /**
     * Memeriksa apakah data diri santri sudah lengkap.
     * Mengembalikan false jika belum memiliki formulir pendaftaran
     * atau masih ada data penting yang belum diisi.
     */
    public function isDataLengkap(): bool
    {
        // 1. Data dasar siswa
        if (empty(trim($this->nama_lengkap ?? '')) || empty(trim($this->kamar ?? '')) || empty(trim($this->jenjang ?? ''))) {
            return false;
        }

        // 2. Data formulir pendaftaran
        if (!$this->pendaftaran_id || !$this->pendaftaran) {
            return false;
        }

        $p = $this->pendaftaran;
        $essentialFields = [
            'nik',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'alamat_jalan',
            'ayah_nama',
            'ibu_nama',
            'pj_biaya_hp',
        ];

        foreach ($essentialFields as $field) {
            $val = trim((string)($p->{$field} ?? ''));
            if ($val === '' || $val === '-' || $val === '0') {
                return false;
            }
        }

        return true;
    }

    /**
     * Mendapatkan daftar nama field data diri yang masih kosong/kurang lengkap.
     */
    public function getFieldBelumLengkapAttribute(): array
    {
        $missing = [];

        if (empty(trim($this->nama_lengkap ?? ''))) $missing[] = 'Nama Lengkap';
        if (empty(trim($this->kamar ?? ''))) $missing[] = 'Kamar';
        if (empty(trim($this->jenjang ?? ''))) $missing[] = 'Jenjang';

        if (!$this->pendaftaran_id || !$this->pendaftaran) {
            $missing[] = 'Formulir Biodata';
            return $missing;
        }

        $p = $this->pendaftaran;
        $labelMap = [
            'nik' => 'NIK',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
            'alamat_jalan' => 'Alamat Jalan',
            'ayah_nama' => 'Nama Ayah',
            'ibu_nama' => 'Nama Ibu',
            'pj_biaya_hp' => 'No. HP/WA',
        ];

        foreach ($labelMap as $field => $label) {
            $val = trim((string)($p->{$field} ?? ''));
            if ($val === '' || $val === '-' || $val === '0') {
                $missing[] = $label;
            }
        }

        return $missing;
    }
}
