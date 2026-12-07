<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporRombelAnggota extends Model
{
    use HasFactory;

    protected $table = 'erapor_rombel_anggotas';

    protected $fillable = [
        'periode_id',
        'classroom_id',
        'siswa_id',
        'wali_kelas_id',
        'nama_kelas_snapshot',
        'tingkat_snapshot',
        'fase_snapshot',
    ];

    protected $casts = [
        'tingkat_snapshot' => 'integer',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(EraporPeriode::class, 'periode_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }
}
