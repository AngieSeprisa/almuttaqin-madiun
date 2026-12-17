<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_kelas'];

    protected $fillable = [
        'lembaga_id',
        'jenjang',
        'nama_kelas',
        'tingkat',
        'wali_kelas_id',
        'fase',
        'kurikulum',
        'jenis_rombel',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'tingkat'   => 'integer',
        'urutan'    => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke Lembaga (SMP / SMA).
     */
    public function lembaga()
    {
        return $this->belongsTo(Lembaga::class, 'lembaga_id');
    }

    /**
     * Relasi ke Wali Kelas (User guru).
     */
    public function waliKelas()
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    /**
     * Fase Kurikulum Merdeka otomatis berdasarkan tingkat kelas.
     */
    public function getResolvedFaseAttribute(): string
    {
        if (!empty(trim((string) $this->fase))) {
            return strtoupper(trim((string) $this->fase));
        }

        return self::defaultFaseForTingkat((int) $this->tingkat);
    }

    public static function defaultFaseForTingkat(int $tingkat): string
    {
        return match (true) {
            $tingkat <= 2 => 'A',
            $tingkat <= 4 => 'B',
            $tingkat <= 6 => 'C',
            $tingkat <= 9 => 'D',
            $tingkat === 10 => 'E',
            default => 'F',
        };
    }

    /**
     * Relasi ke Jadwal Pelajaran di kelas ini.
     */
    public function schedules()
    {
        return $this->hasMany(Schedule::class, 'classroom_id');
    }

    /**
     * Scope filter per jenjang / kode lembaga (SMP, SMA, SD IT, RA, dll).
     */
    public function scopeForJenjang($query, string $jenjang)
    {
        $lembaga = Lembaga::resolveByKode($jenjang);
        $aliases = Lembaga::jenjangAliasesForRoom($jenjang);
        if (empty($aliases)) {
            $aliases = [strtoupper(trim($jenjang))];
        }
        $lowerAliases = array_values(array_unique(array_map('strtolower', $aliases)));

        return $query->where(function ($q) use ($lembaga, $lowerAliases) {
            $q->whereRaw('LOWER(TRIM(jenjang)) IN (' . implode(',', array_fill(0, count($lowerAliases), '?')) . ')', $lowerAliases);
            if ($lembaga) {
                $q->orWhere('lembaga_id', $lembaga->id);
            }
        });
    }

    /**
     * Scope kelas yang aktif saja.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Format tampilan kelas yang rapi (contoh: "Kelas 7A").
     */
    public function getDisplayNameAttribute(): string
    {
        return 'Kelas ' . $this->nama_kelas;
    }
}
