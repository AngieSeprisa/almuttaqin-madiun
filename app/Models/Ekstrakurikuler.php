<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_ekskul', 'nama_pembina', 'tempat'];
    protected array $sentenceCaseAttributes = ['deskripsi'];

    protected $table = 'ekstrakurikulers';

    protected $fillable = [
        'lembaga_id',
        'pembina_id',
        'nama_ekskul',
        'kode',
        'jenjang',
        'is_wajib',
        'nama_pembina',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'tempat',
        'deskripsi',
        'is_active',
    ];

    protected $casts = [
        'is_wajib'  => 'boolean',
        'is_active' => 'boolean',
    ];

    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(EkstrakurikulerSiswa::class, 'ekstrakurikuler_id');
    }

    public function siswas(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'ekstrakurikuler_siswas', 'ekstrakurikuler_id', 'siswa_id')
            ->withPivot(['id', 'peran', 'tanggal_bergabung', 'is_active'])
            ->withTimestamps();
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(JurnalEkskul::class, 'ekstrakurikuler_id');
    }

    /**
     * Query peserta ekstrakurikuler secara dinamis:
     * - Jika is_wajib = true: seluruh siswa aktif (masihTerdaftar & non-reguler) pada lembaga/jenjang terkait.
     * - Jika is_wajib = false: siswa aktif yang terdaftar di tabel pivot ekstrakurikuler_siswas.
     */
    public function resolvedSiswaQuery(?Lembaga $lembaga = null): Builder
    {
        $query = Siswa::query()->masihTerdaftar();

        if ($this->is_wajib) {
            $query->whereRaw("LOWER(COALESCE(siswas.jenjang, '')) != ?", ['reguler']);

            $targetLembaga = ($lembaga && !Lembaga::isGlobalRoom($lembaga->kode)) ? $lembaga : null;
            if (!$targetLembaga && strcasecmp((string) $this->jenjang, 'ALL') !== 0 && $this->lembaga_id) {
                $targetLembaga = $this->relationLoaded('lembaga')
                    ? $this->lembaga
                    : Lembaga::find($this->lembaga_id);
            }

            if ($targetLembaga && !Lembaga::isGlobalRoom($targetLembaga->kode)) {
                $query->forLembaga($targetLembaga->kode);
            } elseif (strcasecmp((string) $this->jenjang, 'ALL') !== 0 && trim((string) $this->jenjang) !== '') {
                $query->forLembaga(strtolower(trim((string) $this->jenjang)));
            }

            return $query;
        }

        $ekskulId = $this->id;
        $query->whereHas('ekstrakurikulers', function (Builder $q) use ($ekskulId) {
            $q->where('ekstrakurikulers.id', $ekskulId)
              ->where(function (Builder $p) {
                  $p->whereNull('ekstrakurikuler_siswas.is_active')
                    ->orWhere('ekstrakurikuler_siswas.is_active', true);
              });
        });

        if ($lembaga && !Lembaga::isGlobalRoom($lembaga->kode)) {
            $query->forLembaga($lembaga->kode);
        }

        return $query;
    }

    /**
     * Format jam mulai - selesai untuk display
     */
    public function getWaktuLatihanAttribute(): string
    {
        if ($this->jam_mulai && $this->jam_selesai) {
            $mulai = substr((string) $this->jam_mulai, 0, 5);
            $selesai = substr((string) $this->jam_selesai, 0, 5);
            return "{$mulai} - {$selesai} WIB";
        }
        return '-';
    }
}

