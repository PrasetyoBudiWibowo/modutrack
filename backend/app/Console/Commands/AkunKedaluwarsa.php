<?php

namespace App\Console\Commands;

use App\Service\UserPermintaanService;
use Illuminate\Console\Command;

class AkunKedaluwarsa extends Command
{
    protected $signature = 'akun:kedaluwarsa {--tanggal= : Tanggal acuan TTTT-BB-HH (untuk uji; bawaan: hari ini)}';

    protected $description = 'Menonaktifkan akun manual yang masa berlakunya sudah lewat dan mengakhiri sesinya';

    public function handle(UserPermintaanService $service): int
    {
        $tanggal = $this->option('tanggal');

        if ($tanggal !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            $this->error('Format --tanggal harus TTTT-BB-HH');

            return self::INVALID;
        }

        $hasil = $service->nonaktifkanKedaluwarsa($tanggal ?: null);

        $this->info("Akun dinonaktifkan : {$hasil['dinonaktifkan']}");

        foreach ($hasil['gagal'] as $kd => $pesan) {
            $this->error("$kd : $pesan");
        }

        return $hasil['gagal'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
