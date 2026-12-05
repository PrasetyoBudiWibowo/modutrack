<?php

namespace App\Console\Commands;

use App\Service\PembersihanPercobaanLoginService;
use Illuminate\Console\Command;

class BersihkanPercobaanLoginCommand extends Command
{
    protected $signature = 'login:bersihkan-percobaan';

    protected $description = 'Hapus catatan percobaan login yang lebih lama dari batas simpan di menu Keamanan';

    public function handle(PembersihanPercobaanLoginService $pembersihan): int
    {
        $hasil = $pembersihan->hapusPercobaanLoginLama();

        $kodeKeluar = self::SUCCESS;

        if ($hasil['status']) {
            $this->info($hasil['data']['jumlah_dihapus'] . ' catatan lebih lama dari ' . $hasil['data']['batas_hari'] . ' hari dihapus.');
        } else {
            $this->error($hasil['message'] . ', lihat backend/logs/app.log');
            $kodeKeluar = self::FAILURE;
        }

        return $kodeKeluar;
    }
}
