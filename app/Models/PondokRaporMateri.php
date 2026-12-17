<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PondokRaporMateri extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_materi'];
    protected array $sentenceCaseAttributes = ['keterangan_custom'];

    protected $table = 'pondok_rapor_materis';

    protected $fillable = [
        'pondok_rapor_id',
        'kurikulum_id',
        'urutan',
        'nama_materi',
        'jumlah_halaman',
        'halaman_terisi',
        'keterangan_custom',
    ];

    protected function casts(): array
    {
        return [
            'urutan'         => 'integer',
            'jumlah_halaman' => 'integer',
            'halaman_terisi' => 'integer',
        ];
    }

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(PondokRapor::class, 'pondok_rapor_id');
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(PondokRaporKurikulum::class, 'kurikulum_id');
    }

    /**
     * Format otomatis kolom Keterangan pada Rapor Pondok:
     * - Jika keterangan_custom diisi -> pakai keterangan_custom
     * - 0 halaman terisi             -> "Belum dikaji"
     * - >= jumlah_halaman (100%)     -> "Khatam"
     * - Sebagian                     -> "{halaman_terisi} dari {jumlah_halaman} halaman terisi"
     */
    public static function formatKeterangan(int $halamanTerisi, int $jumlahHalaman, ?string $custom = null): string
    {
        $cleanCustom = trim((string) ($custom ?? ''));
        if ($cleanCustom !== '') {
            return $cleanCustom;
        }

        $terisi = max(0, $halamanTerisi);
        $total = max(0, $jumlahHalaman);

        if ($terisi <= 0) {
            return 'Belum dikaji';
        }

        if ($total > 0 && $terisi >= $total) {
            return 'Khatam';
        }

        if ($total > 0) {
            return "{$terisi} dari {$total} halaman terisi";
        }

        return "{$terisi} halaman terisi";
    }

    public function getKeteranganTampilAttribute(): string
    {
        return self::formatKeterangan(
            (int) $this->halaman_terisi,
            (int) $this->jumlah_halaman,
            $this->keterangan_custom
        );
    }

    public function getStatusKodeAttribute(): string
    {
        $terisi = max(0, (int) $this->halaman_terisi);
        $total = max(0, (int) $this->jumlah_halaman);

        if ($terisi <= 0) {
            return 'belum';
        }
        if ($total > 0 && $terisi >= $total) {
            return 'khatam';
        }

        return 'sedang';
    }
}
