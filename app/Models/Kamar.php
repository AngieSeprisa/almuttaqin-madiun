<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Kamar extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_kamar', 'wali_kamar', 'jabatan_wali_kamar'];

    protected $table = 'kamars';

    protected $fillable = [
        'lembaga_id',
        'lokasi_pondok',
        'nama_kamar',
        'kategori_asrama',
        'kapasitas',
        'wali_kamar',
        'wali_kamar_user_id',
        'jabatan_wali_kamar',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'kapasitas' => 'integer',
        'urutan'    => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke Lembaga (Pondok Pesantren).
     */
    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id');
    }

    /**
     * Relasi ke akun User Wali Kamar / Pamong.
     */
    public function waliKamarUser()
    {
        return $this->belongsTo(User::class, 'wali_kamar_user_id');
    }

    /**
     * Nama pamong/wali kamar efektif (prioritas: akun user tertaut -> teks wali_kamar).
     */
    public function getResolvedWaliNamaAttribute(): string
    {
        if ($this->relationLoaded('waliKamarUser') && $this->waliKamarUser) {
            return trim((string) $this->waliKamarUser->name);
        }
        if ($this->wali_kamar_user_id && ($u = $this->waliKamarUser()->first())) {
            return trim((string) $u->name);
        }

        return trim((string) ($this->wali_kamar ?? ''));
    }

    /**
     * Label jabatan tanda tangan pamong (contoh: "Pamong Kelas 7", default: "Pamong").
     */
    public function getResolvedWaliJabatanAttribute(): string
    {
        $jabatan = trim((string) ($this->jabatan_wali_kamar ?? ''));

        return $jabatan !== '' ? $jabatan : 'Pamong';
    }

    /**
     * Scope kamar yang aktif saja.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope kamar berdasarkan lokasi pondok ('pondok' atau 'rusun').
     */
    public function scopeForLokasiPondok($query, ?string $lokasi)
    {
        return \App\Support\PondokLokasi::applyRecordLokasiFilter($query, $lokasi, false);
    }

    /**
     * Label lokasi kamar ('Pondok' atau 'Rusun Santri').
     */
    public function getLokasiLabelAttribute(): string
    {
        return \App\Support\PondokLokasi::shortLabel($this->lokasi_pondok ?: \App\Support\PondokLokasi::PONDOK);
    }

    /**
     * Format tampilan kamar yang rapi (contoh: "Kamar Abu Bakar").
     */
    public function getDisplayNameAttribute(): string
    {
        $nama = trim((string) $this->nama_kamar);
        if (str_starts_with(mb_strtolower($nama), 'kamar ')) {
            return $nama;
        }

        return 'Kamar ' . $nama;
    }

    /**
     * Deteksi nama kamar placeholder kosong atau default "Reguler" polos (bukan "Kamar Reguler Putra/Putri").
     */
    public static function isPlaceholderKamar(?string $nama): bool
    {
        $clean = mb_strtolower(trim((string) $nama), 'UTF-8');
        if ($clean === '' || $clean === '-') {
            return true;
        }

        $clean = trim((string) preg_replace('/\s+/u', ' ', $clean));

        return in_array($clean, ['reguler', 'kamar reguler'], true);
    }

    /**
     * Gabungkan daftar kamar aktif dari tabel kamars dan kolom siswas.kamar yang ada
     * (mengecualikan kamar placeholder kosong / "Reguler" polos).
     * Opsional: saring sesuai lokasi pondok ('pondok' atau 'rusun').
     */
    public static function daftarNamaKamarAktif(?string $lokasiPondok = null): Collection
    {
        $normLokasi = \App\Support\PondokLokasi::normalize($lokasiPondok, true);
        if ($normLokasi === \App\Support\PondokLokasi::SEMUA) {
            $normLokasi = null;
        }

        $masterKamars = collect();
        if (Schema::hasTable('kamars')) {
            $q = self::where('is_active', true);
            if ($normLokasi !== null && Schema::hasColumn('kamars', 'lokasi_pondok')) {
                $q->where('lokasi_pondok', $normLokasi);
            }
            $masterKamars = $q->orderBy('urutan')
                ->orderBy('nama_kamar')
                ->pluck('nama_kamar');
        }

        $siswaKamars = collect();
        if (Schema::hasTable('siswas')) {
            $sq = Siswa::whereNotNull('kamar')
                ->where('kamar', '!=', '')
                ->where('kamar', '!=', '-');
            if ($normLokasi !== null) {
                \App\Support\PondokLokasi::applySiswaLokasiFilter($sq, $normLokasi);
            }
            $siswaKamars = $sq->distinct()
                ->orderBy('kamar')
                ->pluck('kamar');
        }

        $merged = collect();
        $seenKeys = [];

        foreach ($masterKamars->concat($siswaKamars) as $nama) {
            $clean = trim((string) $nama);
            if (self::isPlaceholderKamar($clean)) {
                continue;
            }

            // Bersihkan duplikasi kata "Kamar Kamar" jika ada
            $clean = preg_replace('/^(kamar\s+)+/iu', 'Kamar ', $clean);

            // Kunci perbandingan tanpa awalan "Kamar "
            $baseName = trim((string) preg_replace('/^kamar\s+/iu', '', $clean));
            $key = mb_strtolower($baseName);

            if ($key === '' || $key === 'reguler') {
                continue;
            }

            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = $clean;
                $merged->push($clean);
            } else {
                // Jika versi yang tersimpan belum berawalan "Kamar " dan varian baru berawalan "Kamar ",
                // gunakan varian berawalan "Kamar " agar seragam dan formal
                $existingVal = $seenKeys[$key];
                if (!str_starts_with(mb_strtolower($existingVal), 'kamar ') && str_starts_with(mb_strtolower($clean), 'kamar ')) {
                    $idx = $merged->search($existingVal);
                    if ($idx !== false) {
                        $merged[$idx] = $clean;
                    }
                    $seenKeys[$key] = $clean;
                }
            }
        }

        return $merged->sort(function ($a, $b) {
            return strnatcasecmp($a, $b);
        })->values();
    }
}

