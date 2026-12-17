<?php

namespace App\Models;

use App\Models\Concerns\NormalizesTextAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pelanggaran extends Model
{
    use HasFactory, NormalizesTextAttributes;

    protected array $titleCaseAttributes = ['nama_siswa'];
    protected array $sentenceCaseAttributes = ['pelanggaran'];

    protected $table = 'pelanggarans';

    protected $fillable = [
        'siswa_id',
        'nama_siswa',
        'kelas',
        'pelanggaran',
        'created_by',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
