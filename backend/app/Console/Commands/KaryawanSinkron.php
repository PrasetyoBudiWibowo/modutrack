<?php

namespace App\Console\Commands;

use App\Helper\AppLogger;
use App\Service\KaryawanAkunService;
use App\Service\KaryawanSinkronService;
use App\Service\PengaturanHrdService;
use Illuminate\Console\Command;

class KaryawanSinkron extends Command
{
    protected $signature = 'karyawan:sinkron';

    protected $description = 'Menyalin keadaan karyawan hari ini ke master_karyawan, lalu menonaktifkan akun karyawan yang sudah keluar';

    public function handle(
        KaryawanSinkronService $sinkron,
        KaryawanAkunService $akun,
        PengaturanHrdService $pengaturan,
    ): int {
        $log = AppLogger::getLogger('KaryawanSinkron');

        $hasil    = $sinkron->sinkronSemua();
        $nonaktif = $akun->nonaktifkanSemua();

        $gagal = $hasil['gagal'] + $nonaktif['gagal'];

        $this->info("Karyawan disinkronkan : {$hasil['diproses']}");
        $this->info("Akun dinonaktifkan    : {$nonaktif['dinonaktifkan']}");

        foreach ($gagal as $kd => $pesan) {
            $this->error("$kd : $pesan");
            $log->error("karyawan:sinkron gagal untuk $kd: $pesan");
        }

        $pengaturan->catatSinkronKaryawanSelesai();

        return $gagal === [] ? self::SUCCESS : self::FAILURE;
    }
}
