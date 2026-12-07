<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporMapelMapping extends Model
{
    use HasFactory;

    protected $table = 'erapor_mapel_mappings';

    public const KELOMPOK_OPTIONS = [
        'Mata Pelajaran Wajib',
        'Mata Pelajaran Pilihan',
        'Muatan Lokal',
    ];

    protected $fillable = [
        'lembaga_id',
        'kurikulum',
        'tingkat',
        'mata_pelajaran_id',
        'nama_lokal_rapor',
        'kelompok',
        'urutan',
    ];

    protected $casts = [
        'tingkat' => 'integer',
        'urutan'  => 'integer',
    ];

    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }
}
