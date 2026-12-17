<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporNilai extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $sentenceCaseAttributes = ['deskripsi_optimal', 'deskripsi_perlu_peningkatan'];

    protected $table = 'erapor_nilais';

    protected $fillable = [
        'periode_id',
        'pembelajaran_id',
        'siswa_id',
        'nilai_akhir',
        'tp_optimal_ids',
        'tp_perlu_peningkatan_ids',
        'deskripsi_optimal',
        'deskripsi_perlu_peningkatan',
        'is_deskripsi_manual',
        'updated_by',
    ];

    protected $casts = [
        'nilai_akhir'              => 'integer',
        'tp_optimal_ids'           => 'array',
        'tp_perlu_peningkatan_ids' => 'array',
        'is_deskripsi_manual'      => 'boolean',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(EraporPeriode::class, 'periode_id');
    }

    public function pembelajaran(): BelongsTo
    {
        return $this->belongsTo(EraporPembelajaran::class, 'pembelajaran_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Gabungan deskripsi capaian kompetensi untuk tampil di rapor.
     */
    public function getDeskripsiGabunganAttribute(): string
    {
        $parts = array_values(array_filter([
            trim((string) ($this->deskripsi_optimal ?? '')),
            trim((string) ($this->deskripsi_perlu_peningkatan ?? '')),
        ]));

        return implode("\n", $parts);
    }
}
