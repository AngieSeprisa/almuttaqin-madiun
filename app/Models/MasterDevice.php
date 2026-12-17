<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Model;

class MasterDevice extends Model
{
    use NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_lokasi'];
    protected $table = 'master_devices';

    protected $fillable = [
        'device_id',
        'nama_lokasi',
        'kategori_area',
        'lokasi_pondok',
        'ip_address',
        'status_aktif',
        'last_seen_at',
    ];

    public function scopeForLokasiPondok($query, ?string $lokasi)
    {
        return \App\Support\PondokLokasi::applyRecordLokasiFilter($query, $lokasi, true);
    }

    protected $casts = [
        'status_aktif' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function sesis()
    {
        return $this->hasMany(MasterSesi::class, 'device_id_target', 'device_id');
    }

    public function presensis()
    {
        return $this->hasMany(Presensi::class, 'device_id', 'device_id');
    }
}
