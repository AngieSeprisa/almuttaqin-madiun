<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Model;

class PerizinanSakit extends Model
{
    use NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama', 'kamar'];
    protected array $sentenceCaseAttributes = ['sakit', 'keterangan'];
    protected $fillable = [
        'siswa_id',
        'nama',
        'kamar',
        'tanggal_sakit',
        'sakit',
        'keterangan',
        'status',
    ];

    protected $casts = [
        'tanggal_sakit' => 'date',
    ];

    /**
     * Relasi ke data siswa
     */
    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
