<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Model;

class PresensiSantri extends Model
{
    use NormalizesTextAttributes;

    protected array $sentenceCaseAttributes = ['keterangan'];
    protected $table = 'presensi_santris';

    protected $fillable = [
        'siswa_id',
        'rfid_uid',
        'device_id',
        'tanggal',
        'waktu',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
