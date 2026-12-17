<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use App\Support\PondokLokasi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PondokRaporPeriode extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['tempat_rapor'];

    protected $table = 'pondok_rapor_periodes';

    protected $fillable = [
        'lokasi_pondok',
        'tahun_ajaran',
        'semester',
        'tempat_rapor',
        'tanggal_rapor',
        'tampilkan_watermark',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rapor'       => 'date',
            'tampilkan_watermark' => 'boolean',
            'is_active'           => 'boolean',
        ];
    }

    public function rapors(): HasMany
    {
        return $this->hasMany(PondokRapor::class, 'periode_id');
    }

    public function getLabelAttribute(): string
    {
        return "{$this->tahun_ajaran} — {$this->semester}";
    }

    public function getTanggalRaporFormattedAttribute(): string
    {
        $tempat = trim((string) ($this->tempat_rapor ?: 'Madiun'));
        $tgl = $this->tanggal_rapor ? $this->tanggal_rapor->translatedFormat('d F Y') : now()->translatedFormat('d F Y');

        return "{$tempat}, {$tgl}";
    }

    /**
     * Ambil periode aktif untuk lokasi tertentu (atau global 'semua'), otomatis membuat default jika belum ada.
     */
    public static function resolveActive(?string $lokasi = null): self
    {
        $norm = PondokLokasi::normalize($lokasi, true) ?: PondokLokasi::SEMUA;

        $active = self::where('is_active', true)
            ->where(function ($q) use ($norm) {
                $q->where('lokasi_pondok', $norm)
                  ->orWhere('lokasi_pondok', PondokLokasi::SEMUA);
            })
            ->orderByRaw("CASE WHEN lokasi_pondok = ? THEN 0 ELSE 1 END", [$norm])
            ->orderByDesc('id')
            ->first();

        if ($active) {
            return $active;
        }

        $any = self::where(function ($q) use ($norm) {
            $q->where('lokasi_pondok', $norm)
              ->orWhere('lokasi_pondok', PondokLokasi::SEMUA);
        })->orderByDesc('id')->first();

        if ($any) {
            $any->update(['is_active' => true]);

            return $any->fresh();
        }

        $now = now();
        $year = (int) $now->year;
        $isGanjil = (int) $now->month >= 7;
        $tahunAjaran = $isGanjil ? "{$year}/" . ($year + 1) : ($year - 1) . "/{$year}";

        return self::create([
            'lokasi_pondok'       => PondokLokasi::SEMUA,
            'tahun_ajaran'        => $tahunAjaran,
            'semester'            => $isGanjil ? 'Ganjil' : 'Genap',
            'tempat_rapor'        => 'Madiun',
            'tanggal_rapor'       => $now->toDateString(),
            'tampilkan_watermark' => true,
            'is_active'           => true,
        ]);
    }
}
