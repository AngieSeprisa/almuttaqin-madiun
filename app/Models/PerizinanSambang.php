<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PerizinanSambang extends Model
{
    use NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama', 'kamar'];
    protected array $sentenceCaseAttributes = ['keterangan'];
    protected $fillable = [
        'siswa_id',
        'event_id',
        'nama',
        'kamar',
        'tanggal_mulai',
        'tanggal_kembali',
        'keterangan',
        'status',
        'tap_pulang_at',
        'tap_kembali_at',
        'tap_source',
        'tap_device_id',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_kembali' => 'date',
        'tap_pulang_at'   => 'datetime',
        'tap_kembali_at'  => 'datetime',
    ];

    /**
     * Relasi ke data siswa
     */
    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    /**
     * Relasi ke Event Perizinan Massal (jika berasal dari event)
     */
    public function event()
    {
        return $this->belongsTo(PerizinanSambangEvent::class, 'event_id');
    }

    /**
     * Helper untuk cek apakah sambang melewati batas estimasi kembali
     */
    public function getEffectiveStatusAttribute()
    {
        if ($this->status === 'sambang' && $this->tanggal_kembali && $this->tanggal_kembali->isPast() && !$this->tanggal_kembali->isToday()) {
            return 'melewati_batas';
        }
        return $this->status;
    }
}
