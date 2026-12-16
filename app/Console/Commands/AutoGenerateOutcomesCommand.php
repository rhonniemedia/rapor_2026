<?php

namespace App\Console\Commands;

use App\Services\Rapor\AutoGenerateOutcomesService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoGenerateOutcomesCommand extends Command
{
    protected $signature = 'rapor:auto-generate-outcomes';

    protected $description = 'Otomatis mengisi deskripsi capaian yang masih kosong untuk Nilai Akhir, Kokurikuler, dan Ekstrakurikuler pada semester aktif.';

    public function handle(AutoGenerateOutcomesService $service): int
    {
        $result = $service->runForActiveSemester();

        if (! $result['semester']) {
            $this->warn('Tidak ada semester aktif ditemukan. Proses dilewati.');
            return self::SUCCESS;
        }

        $summary = sprintf(
            '[AutoGenerateOutcomes] Semester: %s | Nilai Akhir: %d, Kokurikuler: %d, Ekstrakurikuler: %d',
            $result['semester'],
            $result['grades'],
            $result['cocurricular'],
            $result['extracurricular']
        );

        $this->info($summary);
        Log::info($summary);

        return self::SUCCESS;
    }
}
