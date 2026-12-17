<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EraporCatatanWali extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $sentenceCaseAttributes = ['catatan_wali', 'kokurikuler_deskripsi'];

    protected $table = 'erapor_catatan_walis';

    public const STATUS_KENAIKAN_OPTIONS = [
        'naik'        => 'Naik Kelas',
        'tinggal'     => 'Tinggal di Kelas',
        'lulus'       => 'Lulus',
        'tidak_lulus' => 'Tidak Lulus',
    ];

    protected $fillable = [
        'periode_id',
        'classroom_id',
        'siswa_id',
        'sakit',
        'izin',
        'tanpa_keterangan',
        'catatan_wali',
        'kokurikuler_deskripsi',
        'status_kenaikan',
        'tujuan_kelas',
        'updated_by',
    ];

    protected $casts = [
        'sakit'            => 'integer',
        'izin'             => 'integer',
        'tanpa_keterangan' => 'integer',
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

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getKeteranganKenaikanAttribute(): ?string
    {
        $tujuan = trim((string) ($this->tujuan_kelas ?? ''));

        return match ($this->status_kenaikan) {
            'naik'        => $tujuan !== '' ? "Naik ke kelas {$tujuan}" : 'Naik ke kelas berikutnya',
            'tinggal'     => $tujuan !== '' ? "Tinggal di kelas {$tujuan}" : 'Tinggal di kelas',
            'lulus'       => 'Lulus dari satuan pendidikan',
            'tidak_lulus' => 'Tidak Lulus',
            default       => null,
        };
    }
}
