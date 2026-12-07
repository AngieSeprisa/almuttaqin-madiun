<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EraporPembelajaran extends Model
{
    use HasFactory;

    protected $table = 'erapor_pembelajarans';

    protected $fillable = [
        'periode_id',
        'classroom_id',
        'mata_pelajaran_id',
        'guru_id',
        'tampil_di_rapor',
        'urutan',
    ];

    protected $casts = [
        'tampil_di_rapor' => 'boolean',
        'urutan'          => 'integer',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(EraporPeriode::class, 'periode_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(EraporNilai::class, 'pembelajaran_id');
    }
}
