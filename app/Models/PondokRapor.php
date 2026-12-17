<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use App\Support\Terbilang;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PondokRapor extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_kelas_tampil', 'pamong_nama', 'pamong_jabatan'];
    protected array $sentenceCaseAttributes = ['catatan_pamong'];

    protected $table = 'pondok_rapors';

    protected $fillable = [
        'periode_id',
        'siswa_id',
        'kelas_pengajian_id',
        'nama_kelas_tampil',
        'tanggal_masuk',
        'nilai_bacaan',
        'nilai_hafalan',
        'nilai_makna_keterangan',
        'catatan_pamong',
        'pamong_nama',
        'pamong_jabatan',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk'          => 'date',
            'nilai_bacaan'           => 'integer',
            'nilai_hafalan'          => 'integer',
            'nilai_makna_keterangan' => 'integer',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PondokRaporPeriode::class, 'periode_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kelasPengajian(): BelongsTo
    {
        return $this->belongsTo(MasterKelasPengajian::class, 'kelas_pengajian_id');
    }

    public function materis(): HasMany
    {
        return $this->hasMany(PondokRaporMateri::class, 'pondok_rapor_id')->orderBy('urutan')->orderBy('id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getTerbilangBacaanAttribute(): string
    {
        return Terbilang::convert($this->nilai_bacaan);
    }

    public function getTerbilangHafalanAttribute(): string
    {
        return Terbilang::convert($this->nilai_hafalan);
    }

    public function getTerbilangMaknaKeteranganAttribute(): string
    {
        return Terbilang::convert($this->nilai_makna_keterangan);
    }
}
