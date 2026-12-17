<?php

namespace App\Models;

use App\Support\TextNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporTujuanPembelajaran extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if (is_string($model->deskripsi) && trim($model->deskripsi) !== '') {
                $model->deskripsi = self::normalizeDeskripsi($model->deskripsi);
            }
        });
    }

    protected $table = 'erapor_tujuan_pembelajarans';

    protected $fillable = [
        'lembaga_id',
        'mata_pelajaran_id',
        'tingkat',
        'fase',
        'semester',
        'deskripsi',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'tingkat'   => 'integer',
        'is_active' => 'boolean',
    ];

    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Normalisasi teks TP sesuai Panduan e-Rapor SMP v2025.2:
     * hapus awalan "Peserta didik dapat/mampu", awali huruf kecil, buang titik akhir ganda,
     * serta turunkan teks ALL CAPS sambil mempertahankan akronim (NKRI, IPA, UUD, dll.).
     */
    public static function normalizeDeskripsi(string $raw): string
    {
        return TextNormalizer::tpClause($raw);
    }
}
