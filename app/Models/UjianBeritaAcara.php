<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianBeritaAcara extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['ruang', 'pengawas_1_nama', 'pengawas_2_nama'];
    protected array $sentenceCaseAttributes = ['catatan_kejadian'];

    protected $table = 'ujian_berita_acaras';

    protected $fillable = [
        'ujian_id',
        'lembaga_id',
        'ujian_sesi_jam_id',
        'tanggal_pelaksanaan',
        'jam_mulai',
        'jam_selesai',
        'ruang',
        'pengawas_1_id',
        'pengawas_1_nama',
        'pengawas_2_id',
        'pengawas_2_nama',
        'jumlah_seharusnya',
        'jumlah_hadir',
        'jumlah_tidak_hadir',
        'jumlah_ljk_terkumpul',
        'catatan_kejadian',
        'status',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_pelaksanaan'  => 'date',
        'jumlah_seharusnya'    => 'integer',
        'jumlah_hadir'         => 'integer',
        'jumlah_tidak_hadir'   => 'integer',
        'jumlah_ljk_terkumpul' => 'integer',
    ];

    public function ujian()
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id');
    }

    public function sesiJam()
    {
        return $this->belongsTo(UjianSesiJam::class, 'ujian_sesi_jam_id');
    }

    public function pengawas1()
    {
        return $this->belongsTo(User::class, 'pengawas_1_id');
    }

    public function pengawas2()
    {
        return $this->belongsTo(User::class, 'pengawas_2_id');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getPengawas1DisplayAttribute(): string
    {
        return trim((string) ($this->pengawas_1_nama ?: $this->pengawas1?->name ?: ''));
    }

    public function getPengawas2DisplayAttribute(): string
    {
        return trim((string) ($this->pengawas_2_nama ?: $this->pengawas2?->name ?: ''));
    }

    public static function defaultCatatan(): string
    {
        return 'Pelaksanaan ujian berjalan dengan tertib, aman, dan lancar.';
    }
}
