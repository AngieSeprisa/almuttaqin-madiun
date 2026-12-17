<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterKelasPengajian extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_kelas'];

    protected $table = 'master_kelas_pengajians';

    protected $fillable = [
        'kode_kelas',
        'nama_kelas',
        'jenjang',
        'lokasi_pondok',
    ];

    /**
     * Scope kelas pengajian berdasarkan lokasi pondok ('pondok' atau 'rusun').
     */
    public function scopeForLokasiPondok($query, ?string $lokasi)
    {
        return \App\Support\PondokLokasi::applyRecordLokasiFilter($query, $lokasi, false);
    }

    /**
     * Label lokasi kelas pengajian.
     */
    public function getLokasiLabelAttribute(): string
    {
        return \App\Support\PondokLokasi::shortLabel($this->lokasi_pondok ?: \App\Support\PondokLokasi::PONDOK);
    }

    /**
     * Relasi santri yang tergabung dalam kelas pengajian ini.
     */
    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_pengajian_id');
    }

    /**
     * Daftar kelas pengajian standar.
     */
    public static function daftarStandar(): array
    {
        return [
            [
                'kode_kelas'    => 'KLS_LAMBATAN_SMP',
                'nama_kelas'    => 'Kelas Lambatan SMP',
                'jenjang'       => 'smp',
                'lokasi_pondok' => 'pondok',
            ],
            [
                'kode_kelas'    => 'KLS_CEPATAN_SMP',
                'nama_kelas'    => 'Kelas Cepatan SMP',
                'jenjang'       => 'smp',
                'lokasi_pondok' => 'pondok',
            ],
            [
                'kode_kelas'    => 'KLS_PEGON_SMP',
                'nama_kelas'    => 'Kelas Pegon Bacaan SMP',
                'jenjang'       => 'smp',
                'lokasi_pondok' => 'pondok',
            ],
            [
                'kode_kelas'    => 'KLS_REGULER',
                'nama_kelas'    => 'Kelas Reguler',
                'jenjang'       => 'reguler',
                'lokasi_pondok' => 'pondok',
            ],
        ];
    }

    /**
     * Daftar kelas pengajian standar khusus Rusun Santri (SMA).
     */
    public static function daftarStandarRusun(): array
    {
        return [
            [
                'kode_kelas'    => 'KLS_LAMBATAN_SMA',
                'nama_kelas'    => 'Kelas Lambatan SMA',
                'jenjang'       => 'sma',
                'lokasi_pondok' => 'rusun',
            ],
            [
                'kode_kelas'    => 'KLS_CEPATAN_SMA',
                'nama_kelas'    => 'Kelas Cepatan SMA',
                'jenjang'       => 'sma',
                'lokasi_pondok' => 'rusun',
            ],
            [
                'kode_kelas'    => 'KLS_PEGON_SMA',
                'nama_kelas'    => 'Kelas Pegon Bacaan SMA',
                'jenjang'       => 'sma',
                'lokasi_pondok' => 'rusun',
            ],
        ];
    }

    /**
     * Seed master kelas pengajian standar jika belum ada.
     * Default tanpa parameter tetap memuat 4 kelas standar Pondok (SMP & Reguler).
     */
    public static function seedStandar(?string $lokasi = null): int
    {
        $norm = \App\Support\PondokLokasi::normalize($lokasi, false);
        $list = $norm === \App\Support\PondokLokasi::RUSUN
            ? self::daftarStandarRusun()
            : self::daftarStandar();

        $added = 0;
        foreach ($list as $item) {
            $exists = self::where('kode_kelas', $item['kode_kelas'])
                ->orWhere('nama_kelas', $item['nama_kelas'])
                ->first();

            if (!$exists) {
                self::create($item);
                $added++;
            }
        }

        return $added;
    }
}

