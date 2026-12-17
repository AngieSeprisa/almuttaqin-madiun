<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianDaftarHadir extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $sentenceCaseAttributes = ['keterangan'];

    protected $table = 'ujian_daftar_hadirs';

    public const STATUSES = ['hadir', 'sakit', 'izin', 'alpa'];

    protected $fillable = [
        'ujian_id',
        'siswa_id',
        'nomor_ujian',
        'status',
        'keterangan',
        'dicatat_oleh',
    ];

    public function ujian()
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function getStatusLabelAttribute(): string
    {
        return match (strtolower((string) $this->status)) {
            'hadir' => 'Hadir',
            'sakit' => 'Sakit',
            'izin'  => 'Izin',
            'alpa'  => 'Alpa',
            default => 'Hadir',
        };
    }
}
