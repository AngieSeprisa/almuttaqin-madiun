<?php

use App\Services\DatabaseTextNormalizationService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        app(DatabaseTextNormalizationService::class)->run(false);
    }

    public function down(): void
    {
        // Pembersihan kapitalisasi teks bersifat satu arah (idempoten).
    }
};
