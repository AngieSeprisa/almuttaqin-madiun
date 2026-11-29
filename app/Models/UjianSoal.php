<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSoal extends Model
{
    use HasFactory;

    protected $table = 'ujian_soal';

    protected $fillable = [
        'ujian_id',
        'tipe_soal',
        'nomor_soal',
        'pertanyaan',
        'opsi_a',
        'gambar_opsi_a',
        'opsi_b',
        'gambar_opsi_b',
        'opsi_c',
        'gambar_opsi_c',
        'opsi_d',
        'gambar_opsi_d',
        'opsi_e',
        'gambar_opsi_e',
        'kunci_jawaban',
        'skor_maks',
        'pedoman_jawaban',
        'timer_detik',
        'gambar',
        'gambar_tambahan',
    ];

    protected $casts = [
        'nomor_soal'      => 'integer',
        'timer_detik'     => 'integer',
        'skor_maks'       => 'decimal:2',
        'gambar_tambahan' => 'array',
    ];

    protected $appends = [
        'gambar_urls',
        'opsi_gambar_urls',
    ];

    public function isEssay(): bool
    {
        return ($this->tipe_soal ?? 'pg') === 'essay';
    }

    public function ujian()
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    /**
     * Daftar URL gambar pertanyaan (gambar utama + gambar tambahan bila 1 soal memiliki >1 gambar)
     */
    public function getGambarUrlsAttribute(): array
    {
        $paths = [];
        if (!empty($this->gambar)) {
            $paths[] = $this->gambar;
        }
        if (is_array($this->gambar_tambahan)) {
            foreach ($this->gambar_tambahan as $extra) {
                if (is_string($extra) && trim($extra) !== '') {
                    $paths[] = $extra;
                }
            }
        }

        return array_values(array_map(
            fn (string $p) => str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, 'data:')
                ? $p
                : asset('storage/' . ltrim($p, '/')),
            array_unique($paths)
        ));
    }

    /**
     * Peta URL gambar per opsi A-E (null jika opsi tidak bergambar)
     */
    public function getOpsiGambarUrlsAttribute(): array
    {
        $result = [];
        foreach (['A' => 'gambar_opsi_a', 'B' => 'gambar_opsi_b', 'C' => 'gambar_opsi_c', 'D' => 'gambar_opsi_d', 'E' => 'gambar_opsi_e'] as $letter => $col) {
            $p = $this->{$col};
            if (!empty($p)) {
                $result[$letter] = str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, 'data:')
                    ? $p
                    : asset('storage/' . ltrim($p, '/'));
            } else {
                $result[$letter] = null;
            }
        }

        return $result;
    }

    /**
     * Dapatkan daftar opsi pilihan non-empty
     */
    public function getDaftarOpsiAttribute(): array
    {
        $opsi = [
            'A' => $this->opsi_a,
            'B' => $this->opsi_b,
            'C' => $this->opsi_c,
            'D' => $this->opsi_d,
        ];

        if (!empty($this->opsi_e)) {
            $opsi['E'] = $this->opsi_e;
        }

        return $opsi;
    }
}

