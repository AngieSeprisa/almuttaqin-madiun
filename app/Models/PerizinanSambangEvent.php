<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use App\Support\PondokLokasi;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerizinanSambangEvent extends Model
{
    use HasFactory, NormalizesTextAttributes;

    public const MODE_PULANG  = 'pulang';
    public const MODE_KEMBALI = 'kembali';

    protected $table = 'perizinan_sambang_events';

    protected array $titleCaseAttributes = ['nama_event'];
    protected array $sentenceCaseAttributes = ['keterangan'];

    protected $fillable = [
        'nama_event',
        'keterangan',
        'lokasi_pondok',
        'tanggal_mulai',
        'tanggal_kembali',
        'mode_tap',
        'is_active',
        'waktu_mulai_tap',
        'waktu_selesai_tap',
        'device_ids',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai'     => 'date',
            'tanggal_kembali'   => 'date',
            'waktu_mulai_tap'   => 'datetime',
            'waktu_selesai_tap' => 'datetime',
            'is_active'         => 'boolean',
            'device_ids'        => 'array',
        ];
    }

    public function perizinans(): HasMany
    {
        return $this->hasMany(PerizinanSambang::class, 'event_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeForLokasiPondok($query, ?string $lokasi)
    {
        return PondokLokasi::applyRecordLokasiFilter($query, $lokasi, true);
    }

    public function getLokasiLabelAttribute(): string
    {
        return PondokLokasi::shortLabel($this->lokasi_pondok ?: PondokLokasi::SEMUA);
    }

    public function getModeLabelAttribute(): string
    {
        return $this->mode_tap === self::MODE_KEMBALI ? 'Tap Kembali' : 'Tap Pulang';
    }

    /**
     * Apakah event sedang menerima tap saat ini (status aktif + berada dalam rentang waktu tap bila diatur).
     */
    public function isCurrentlyAcceptingTap(?Carbon $now = null): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $curr = $now ?: Carbon::now('Asia/Jakarta');
        if ($this->waktu_mulai_tap && $curr->lt($this->waktu_mulai_tap)) {
            return false;
        }
        if ($this->waktu_selesai_tap && $curr->gt($this->waktu_selesai_tap)) {
            return false;
        }

        return true;
    }

    /**
     * Kirim sinyal refresh instan ke rfid_backend/presensi_daemon.py melalui /tmp/rfid_sesi_dirty.
     */
    public static function signalRfidDaemon(): void
    {
        try {
            $signalPath = '/tmp/rfid_sesi_dirty';
            if (is_dir('/tmp') && is_writable('/tmp')) {
                @file_put_contents($signalPath, (string) microtime(true));
            }
        } catch (\Throwable $e) {
            // Abaikan pada Windows / lingkungan tanpa /tmp Linux
        }
    }
}
