<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\PercobaanLogin;
use Illuminate\Support\Facades\DB;

class PembersihanPercobaanLoginService
{
    private const BATAS_HARI_TERENDAH = 7;

    public function __construct(private PengaturanKeamananService $pengaturanKeamanan) {}

    public function hapusPercobaanLoginLama(): array
    {
        $log = AppLogger::getLogger('BERSIHKAN-PERCOBAAN-LOGIN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES BERSIHKAN PERCOBAAN LOGIN =====>");

            $batasHari = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_hari_simpan_percobaan');
            $batasHari = max($batasHari, self::BATAS_HARI_TERENDAH);

            $batasWaktu    = now()->subDays($batasHari);
            $jumlahDihapus = PercobaanLogin::where('percobaan_at', '<', $batasWaktu)->delete();

            DB::commit();

            $log->info("=== BERHASIL BERSIHKAN PERCOBAAN LOGIN === " . $jumlahDihapus . ' BARIS | LEBIH LAMA DARI ' . $batasHari . ' HARI');

            return [
                'status'  => true,
                'message' => 'Catatan percobaan login lama dihapus',
                'data'    => ['jumlah_dihapus' => $jumlahDihapus, 'batas_hari' => $batasHari],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('BERSIHKAN PERCOBAAN LOGIN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'message' => 'Terjadi kesalahan saat membersihkan catatan percobaan login'];
        }
    }
}
