<?php

namespace App\Console\Commands;

use App\Helper\AppLogger;
use App\Service\DraftKaryawanService;
use Illuminate\Console\Command;

class KaryawanBersihkanDraft extends Command
{
    protected $signature = 'karyawan:bersihkan-draft';

    protected $description = 'Mengosongkan draft karyawan yang lama tidak disentuh (isinya memuat data pribadi)';

    public function handle(DraftKaryawanService $draft): int
    {
        $jumlah = $draft->bersihkanKedaluwarsa();

        $this->info("Draft dikosongkan: $jumlah");

        if ($jumlah > 0) {
            AppLogger::getLogger('KaryawanBersihkanDraft')->info("karyawan:bersihkan-draft mengosongkan $jumlah draft");
        }

        return self::SUCCESS;
    }
}