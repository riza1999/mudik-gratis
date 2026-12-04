<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Support\ArsipProgram;
use Illuminate\Console\Command;

/** Retensi data pribadi (UU PDP); dijadwalkan harian di routes/console.php. */
class AnonimkanProgram extends Command
{
    protected $signature = 'program:anonimkan';

    protected $description = 'Hapus data pribadi program yang sudah 90 hari lewat tanggal keberangkatan';

    public function handle(): int
    {
        $hasil = self::SUCCESS;
        // Program disiapkan dilewati: tidak punya data pribadi, dan tidak boleh terkunci sebagai arsip.
        Program::query()
            ->whereNotNull('diaktifkan_pada')
            ->whereNull('dianonimkan_pada')
            ->whereDate('tanggal_berangkat', '<=', now()->subDays(ArsipProgram::HARI_RETENSI)->toDateString())
            ->get()
            ->each(function (Program $program) use (&$hasil) {
                // Gagal di satu program tidak menahan yang lain; dicoba lagi besok.
                try {
                    ArsipProgram::anonimkan($program);
                    $this->info("{$program->namaDiLog()} dianonimkan.");
                } catch (\Throwable $e) {
                    report($e);
                    $this->error("{$program->namaDiLog()} gagal dianonimkan: {$e->getMessage()}");
                    $hasil = self::FAILURE;
                }
            });

        return $hasil;
    }
}
