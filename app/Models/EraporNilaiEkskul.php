<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporNilaiEkskul extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $sentenceCaseAttributes = ['deskripsi'];

    protected $table = 'erapor_nilai_ekskuls';

    public const PREDIKAT_OPTIONS = [
        'Sangat Baik',
        'Baik',
        'Cukup',
        'Kurang',
    ];

    protected $fillable = [
        'periode_id',
        'ekstrakurikuler_id',
        'siswa_id',
        'predikat',
        'deskripsi',
        'updated_by',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(EraporPeriode::class, 'periode_id');
    }

    public function ekstrakurikuler(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'ekstrakurikuler_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
