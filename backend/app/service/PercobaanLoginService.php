<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\PercobaanLogin;
use App\Models\tbl_user;
use App\Models\UserBlokir;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;

class PercobaanLoginService
{
    use GeneratesAuditData;

    public function __construct(private PengaturanKeamananService $pengaturanKeamanan) {}

    private function getBatasHitungGagal(string $userName)
    {
        $menitKunci  = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_menit_kunci');
        $awalJendela = now()->subMinutes($menitKunci);

        $loginBerhasilTerakhir = PercobaanLogin::where('user_name', $userName)
            ->where('hasil', 'BERHASIL')
            ->max('percobaan_at');

        $waktuBerhasil = $loginBerhasilTerakhir ? \Carbon\Carbon::parse($loginBerhasilTerakhir) : null;

        $batasHitung = $waktuBerhasil && $waktuBerhasil->greaterThan($awalJendela)
            ? $waktuBerhasil
            : $awalJendela;

        return $batasHitung;
    }

    public function getStatusKunciLogin(string $userName, string $alamatIp): array
    {
        $userName    = strtoupper($userName);
        $maksGagal   = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_maks_gagal');
        $menitKunci  = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_menit_kunci');
        $batasIpBeda = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_ip_beda_kunci_akun');
        $batasHitung = $this->getBatasHitungGagal($userName);

        $gagalAkun = PercobaanLogin::where('user_name', $userName)
            ->where('hasil', 'GAGAL')
            ->where('percobaan_at', '>', $batasHitung);

        $gagalIpIni = (clone $gagalAkun)->where('alamat_ip', $alamatIp);

        $jumlahGagalIpIni   = (clone $gagalIpIni)->count();
        $jumlahGagalAkun    = (clone $gagalAkun)->count();
        $jumlahIpBedaGagal  = (clone $gagalAkun)->distinct()->count('alamat_ip');

        $kunciIpIni = $jumlahGagalIpIni >= $maksGagal;
        $kunciAkun  = $jumlahGagalAkun >= $maksGagal && $jumlahIpBedaGagal >= $batasIpBeda;

        $statusKunci = ['dikunci' => false, 'sisa_menit' => 0];

        if ($kunciIpIni || $kunciAkun) {
            $gagalTerakhir = $kunciAkun
                ? (clone $gagalAkun)->max('percobaan_at')
                : (clone $gagalIpIni)->max('percobaan_at');

            $selesaiKunci = \Carbon\Carbon::parse($gagalTerakhir)->addMinutes($menitKunci);
            $sisaDetik    = max(0, now()->diffInSeconds($selesaiKunci, false));

            if ($sisaDetik > 0) {
                $statusKunci = [
                    'dikunci'    => true,
                    'sisa_menit' => (int) ceil($sisaDetik / 60),
                ];
            }
        }

        return $statusKunci;
    }

    public function createPercobaanLogin(string $userName, ?string $kdUser, string $alamatIp, string $hasil): array
    {
        $log = AppLogger::getLogger('PERCOBAAN-LOGIN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES CATAT PERCOBAAN LOGIN =====>");

            $userName = strtoupper($userName);

            PercobaanLogin::create([
                'user_name'    => $userName,
                'kd_user'      => $kdUser,
                'alamat_ip'    => $alamatIp,
                'hasil'        => $hasil,
                'percobaan_at' => now(),
            ] + $this->auditFieldsBaru($userName) + $this->deviceFields());

            DB::commit();

            $log->info("=== BERHASIL CATAT PERCOBAAN LOGIN ===");

            return ['status' => true];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('CATAT PERCOBAAN LOGIN GAGAL: ' . $e->getMessage());

            return ['status' => false];
        }
    }

    public function createPercobaanLoginGagal(string $userName, ?string $kdUser, string $alamatIp): array
    {
        $log = AppLogger::getLogger('PERCOBAAN-LOGIN');

        $this->createPercobaanLogin($userName, $kdUser, $alamatIp, 'GAGAL');

        $maksGagal    = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_maks_gagal');
        $batasHitung  = $this->getBatasHitungGagal(strtoupper($userName));
        $jumlahGagal  = PercobaanLogin::where('user_name', strtoupper($userName))
            ->where('alamat_ip', $alamatIp)
            ->where('hasil', 'GAGAL')
            ->where('percobaan_at', '>', $batasHitung)
            ->count();

        $baruSajaDikunci = $jumlahGagal === $maksGagal;

        if ($baruSajaDikunci) {
            $log->warning('LOGIN DIKUNCI: ' . strtoupper($userName) . ' | IP ' . $alamatIp);
            $this->createPercobaanLogin($userName, $kdUser, $alamatIp, 'DIKUNCI');
            $this->createSuspendOtomatisLogin($userName);
        }

        return ['status' => true, 'baru_dikunci' => $baruSajaDikunci];
    }

    private function createSuspendOtomatisLogin(string $userName): array
    {
        $log = AppLogger::getLogger('SUSPEND-OTOMATIS');

        $batasKunci = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_kunci_ke_suspend');

        if ($batasKunci <= 0) {
            return ['status' => true, 'disuspend' => false];
        }

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES SUSPEND OTOMATIS LOGIN =====>");

            $userName   = strtoupper($userName);
            $userTarget = tbl_user::whereRaw('UPPER(user_name) = ?', [$userName])->lockForUpdate()->first();

            if (!$userTarget || $userTarget->level_user_id == 1 || $userTarget->blokir === 'YA') {
                DB::rollBack();

                return ['status' => true, 'disuspend' => false];
            }

            $jumlahKunci24Jam = PercobaanLogin::where('user_name', $userName)
                ->where('hasil', 'DIKUNCI')
                ->where('percobaan_at', '>', now()->subDay())
                ->count();

            if ($jumlahKunci24Jam < $batasKunci) {
                DB::rollBack();

                return ['status' => true, 'disuspend' => false];
            }

            $menitSuspend = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('login_menit_suspend');

            UserBlokir::create([
                'kd_blokir'  => $this->nextCode(UserBlokir::class, 'kd_blokir', 'BLK'),
                'kd_user'    => $userTarget->kd_user,
                'jenis'      => 'SEMENTARA',
                'alasan'     => 'Suspend otomatis: terlalu banyak percobaan login gagal',
                'mulai_at'   => now(),
                'selesai_at' => now()->addMinutes($menitSuspend),
                'status'     => 'AKTIF',
            ] + $this->auditFields('SISTEM') + $this->deviceFields());

            $userTarget->update(['blokir' => 'YA']);
            $userTarget->tokens()->delete();

            DB::commit();

            $log->info("=== BERHASIL SUSPEND OTOMATIS LOGIN === " . $userName);

            return ['status' => true, 'disuspend' => true];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('SUSPEND OTOMATIS GAGAL: ' . $e->getMessage());

            return ['status' => false, 'disuspend' => false];
        }
    }
}
