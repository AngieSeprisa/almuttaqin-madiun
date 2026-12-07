<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporTujuanPembelajaran extends Model
{
    use HasFactory;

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
     * hapus awalan "Peserta didik dapat/mampu", awali huruf kecil, buang titik akhir ganda.
     */
    public static function normalizeDeskripsi(string $raw): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $raw));
        $text = preg_replace('/^(peserta\s+didik|siswa|murid)\s+(dapat|mampu|bisa)\s+/iu', '', $text);
        $text = rtrim(trim((string) $text), '. ;,');

        if ($text !== '') {
            $first = mb_substr($text, 0, 1, 'UTF-8');
            $rest = mb_substr($text, 1, null, 'UTF-8');
            // Pertahankan akronim huruf besar semua di awal kata (mis. "NKRI", "IPA", "UUD")
            if (!preg_match('/^[A-Z]{2,}/u', $text)) {
                $text = mb_strtolower($first, 'UTF-8') . $rest;
            }
        }

        return $text;
    }
}
