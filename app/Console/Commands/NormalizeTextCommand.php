<?php

namespace App\Console\Commands;

use App\Services\DatabaseTextNormalizationService;
use Illuminate\Console\Command;

class NormalizeTextCommand extends Command
{
    protected $signature = 'app:normalize-text {--dry-run : Tampilkan pratinjau jumlah record tanpa mengubah database}';

    protected $description = 'Seragamkan kapitalisasi teks (Title Case untuk nama/judul dan Sentence Case untuk deskripsi/catatan) di seluruh tabel aplikasi.';

    public function handle(DatabaseTextNormalizationService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $this->info($dryRun
            ? 'Menjalankan pratinjau (--dry-run) penyeragaman kapitalisasi teks...'
            : 'Menjalankan penyeragaman kapitalisasi teks di seluruh database...');

        $summary = $service->run($dryRun);
        $total = 0;
        $rows = [];

        foreach ($summary as $table => $count) {
            if ($count > 0) {
                $rows[] = [$table, $count];
                $total += $count;
            }
        }

        if (empty($rows)) {
            $this->info('Semua data teks di database sudah seragam (0 baris perlu diperbarui).');

            return self::SUCCESS;
        }

        $this->table(['Tabel', $dryRun ? 'Akan Diperbarui' : 'Diperbarui'], $rows);
        $this->info(($dryRun ? 'Total akan diperbarui: ' : 'Total berhasil dirapikan: ') . "{$total} baris.");

        return self::SUCCESS;
    }
}
