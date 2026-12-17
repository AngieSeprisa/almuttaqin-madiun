<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MataPelajaran extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['mata_pelajaran'];

    protected $table = 'mata_pelajarans';

    protected $fillable = [
        'lembaga_id',
        'kode',
        'mata_pelajaran',
        'nama_singkat',
        'is_mapel_lokal',
        'is_transkrip',
        // Alias backward compatibility:
        'kode_mapel',
        'nama_pelajaran',
    ];

    protected $casts = [
        'is_mapel_lokal' => 'boolean',
        'is_transkrip'   => 'boolean',
    ];

    /**
     * Relasi ke Lembaga yang menaungi mata pelajaran ini
     */
    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id');
    }

    /**
     * Scope filter per lembaga
     */
    public function scopeForLembaga($query, $lembagaId)
    {
        return $query->where('lembaga_id', $lembagaId);
    }

    /**
     * Scope filter per jenjang / kode sekolah (SMP, SMA, SD IT, RA, dll).
     */
    public function scopeForJenjang($query, string $jenjang)
    {
        $lembaga = Lembaga::resolveByKode($jenjang);
        if ($lembaga) {
            return $query->where('lembaga_id', $lembaga->id);
        }

        $kode = strtolower(trim($jenjang));
        return $query->whereHas('lembaga', function ($q) use ($kode) {
            $q->whereRaw('LOWER(kode) = ?', [$kode])
              ->orWhereRaw('LOWER(singkatan) = ?', [$kode]);
        });
    }

    /**
     * Scope aktif (kompatibilitas filter).
     */
    public function scopeActive($query)
    {
        return $query;
    }

    /**
     * Jenjang baku lembaga (SMP, SMA, SD IT, RA, dll).
     */
    public function getJenjangAttribute(): string
    {
        return $this->lembaga?->jenjang_key ?? 'SMP';
    }

    /**
     * Relasi ke Jadwal Pelajaran
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'subject_id');
    }

    /**
     * Accessor & Mutator alias: nama_pelajaran <-> mata_pelajaran
     */
    public function getNamaPelajaranAttribute(): ?string
    {
        return $this->attributes['mata_pelajaran'] ?? null;
    }

    public function setNamaPelajaranAttribute($value): void
    {
        $this->attributes['mata_pelajaran'] = $value;
    }

    /**
     * Accessor & Mutator alias: kode_mapel <-> kode
     */
    public function getKodeMapelAttribute(): ?string
    {
        return $this->attributes['kode'] ?? null;
    }

    public function setKodeMapelAttribute($value): void
    {
        $this->attributes['kode'] = $value;
    }

    /**
     * Label singkat untuk kolom Leger Nilai & Grafik (maks 20 karakter).
     */
    public function getShortLabelAttribute(): string
    {
        $custom = trim((string) ($this->nama_singkat ?? ''));
        if ($custom !== '') {
            return mb_substr($custom, 0, 20);
        }

        $nama = trim((string) ($this->mata_pelajaran ?? ''));
        if (mb_strlen($nama) <= 14) {
            return $nama;
        }

        $kode = trim((string) ($this->kode ?? ''));
        if ($kode !== '' && mb_strlen($kode) <= 12) {
            return $kode;
        }

        return mb_substr($nama, 0, 14);
    }
}
