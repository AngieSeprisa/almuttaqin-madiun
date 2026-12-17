<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EraporPeriode extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['tempat_rapor', 'label_kepala_sekolah'];

    protected $table = 'erapor_periodes';

    protected $fillable = [
        'lembaga_id',
        'tahun_ajaran',
        'semester',
        'semester_ke',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
        'is_input_open',
        'tempat_rapor',
        'tanggal_rapor',
        'label_kepala_sekolah',
        'label_nip',
        'ttd_validasi',
        'setting_cetak',
    ];

    protected $casts = [
        'semester_ke'     => 'integer',
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'is_active'       => 'boolean',
        'is_input_open'   => 'boolean',
        'tanggal_rapor'   => 'date',
        'ttd_validasi'    => 'boolean',
        'setting_cetak'   => 'array',
    ];

    public const DEFAULT_SETTING_CETAK = [
        'kertas'           => 'A4', // A4 atau F4
        'margin_top'       => 15,
        'margin_right'     => 15,
        'margin_bottom'    => 15,
        'margin_left'      => 15,
        'tampilkan_ttd'    => true,
        'posisi_ttd_ks'    => 'tengah', // tengah, kanan, kiri
        'nomor_halaman'    => 1,
    ];

    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    public function rombelAnggotas(): HasMany
    {
        return $this->hasMany(EraporRombelAnggota::class, 'periode_id');
    }

    public function pembelajarans(): HasMany
    {
        return $this->hasMany(EraporPembelajaran::class, 'periode_id');
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(EraporNilai::class, 'periode_id');
    }

    public function nilaiEkskuls(): HasMany
    {
        return $this->hasMany(EraporNilaiEkskul::class, 'periode_id');
    }

    public function catatanWalis(): HasMany
    {
        return $this->hasMany(EraporCatatanWali::class, 'periode_id');
    }

    public function getLabelAttribute(): string
    {
        return $this->tahun_ajaran . ' — ' . $this->semester;
    }

    public function isGenap(): bool
    {
        return strtolower(trim((string) $this->semester)) === 'genap' || (int) $this->semester_ke === 2;
    }

    public function resolvedSettingCetak(): array
    {
        return array_merge(self::DEFAULT_SETTING_CETAK, is_array($this->setting_cetak) ? $this->setting_cetak : []);
    }

    /**
     * Dapatkan atau buat periode aktif default untuk sebuah lembaga.
     */
    public static function resolveActiveForLembaga(Lembaga $lembaga, ?int $requestedPeriodeId = null): self
    {
        if ($requestedPeriodeId) {
            $found = static::where('lembaga_id', $lembaga->id)->whereKey($requestedPeriodeId)->first();
            if ($found) {
                return $found;
            }
        }

        $active = static::where('lembaga_id', $lembaga->id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        if ($active) {
            return $active;
        }

        $latest = static::where('lembaga_id', $lembaga->id)->orderByDesc('id')->first();
        if ($latest) {
            $latest->update(['is_active' => true]);
            return $latest;
        }

        // Auto-create periode default berdasarkan tanggal berjalan
        $now = now();
        $month = (int) $now->format('n');
        $year = (int) $now->format('Y');
        if ($month >= 7) {
            $tahunAjaran = $year . '/' . ($year + 1);
            $semester = 'Ganjil';
            $semesterKe = 1;
            $mulai = $year . '-07-01';
            $selesai = $year . '-12-31';
            $tglRapor = $year . '-12-20';
        } else {
            $tahunAjaran = ($year - 1) . '/' . $year;
            $semester = 'Genap';
            $semesterKe = 2;
            $mulai = $year . '-01-01';
            $selesai = $year . '-06-30';
            $tglRapor = $year . '-06-20';
        }

        return static::create([
            'lembaga_id'           => $lembaga->id,
            'tahun_ajaran'         => $tahunAjaran,
            'semester'             => $semester,
            'semester_ke'          => $semesterKe,
            'tanggal_mulai'        => $mulai,
            'tanggal_selesai'      => $selesai,
            'is_active'            => true,
            'is_input_open'        => true,
            'tempat_rapor'         => 'Madiun',
            'tanggal_rapor'        => $tglRapor,
            'label_kepala_sekolah' => $lembaga->kepala_sekolah_status ?: 'Kepala Sekolah',
            'label_nip'            => $lembaga->label_nip ?: 'NIP',
            'ttd_validasi'         => false,
            'setting_cetak'        => self::DEFAULT_SETTING_CETAK,
        ]);
    }
}
