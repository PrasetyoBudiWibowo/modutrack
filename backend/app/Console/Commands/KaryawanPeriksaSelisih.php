<?php

namespace App\Console\Commands;

use App\Service\KaryawanSinkronService;
use Illuminate\Console\Command;

class KaryawanPeriksaSelisih extends Command
{
    protected $signature = 'karyawan:periksa-selisih';

    protected $description = 'Memeriksa apakah salinan di master_karyawan sama dengan riwayat (tidak mengubah data)';

    public function handle(KaryawanSinkronService $sinkron): int
    {
        $selisih = $sinkron->periksaSelisih();

        if ($selisih === []) {
            $this->info('Semua salinan sinkron.');

            return self::SUCCESS;
        }

        $this->warn(count($selisih) . ' karyawan berbeda dari riwayatnya. Jalankan: php artisan karyawan:sinkron');
        $this->table(
            ['Kode', 'No. induk', 'Nama', 'Penempatan (salinan)', 'Penempatan (riwayat)', 'Status (salinan)', 'Status (riwayat)'],
            array_map(fn($r) => [$r->kd_karyawan, $r->nomor_induk, $r->nama_lengkap, $r->salinan_penempatan, $r->riwayat_penempatan, $r->salinan_status_kerja, $r->riwayat_status_kerja], $selisih),
        );

        return self::FAILURE;
    }
}
