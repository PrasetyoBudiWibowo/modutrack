<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\tbl_level_user;
use App\Models\tbl_user;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserBaruService
{
    public function __construct(
        private KebijakanPasswordService $kebijakanPassword,
        private PengaturanKeamananService $pengaturanKeamanan,
    ) {}

    private function generateKdUserBaru(): string
    {
        $prefix = 'USR-' . now('Asia/Jakarta')->format('Ym') . '-';

        $userTerakhir = tbl_user::where('kd_user', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_user', 'DESC')
            ->first();

        $nomorBaru = $userTerakhir ? intval(substr($userTerakhir->kd_user, -4)) + 1 : 0;
        $kdUserBaru = $prefix . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);

        return $kdUserBaru;
    }

    public function createUserBaru(array $data, $actor): array
    {
        $log = AppLogger::getLogger('BUAT-USER-BARU');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES BUAT USER BARU =====>");

            $userName = strtoupper(trim($data['user_name']));
            $levelId  = (int) $data['level_user_id'];

            if ($levelId === 1) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Level super admin tidak dapat diberikan dari halaman ini'];
            }

            $levelAda = tbl_level_user::where('id', $levelId)->exists();

            if (!$levelAda) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Level user tidak ditemukan'];
            }

            $userNameSudahAda = tbl_user::whereRaw('UPPER(user_name) = ?', [$userName])->exists();

            if ($userNameSudahAda) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'User name sudah digunakan'];
            }

            $passwordDiberikan = !empty($data['password']);
            $passwordUser      = $passwordDiberikan ? $data['password'] : $this->kebijakanPassword->getPasswordAcak();

            $pesanKebijakan = $this->kebijakanPassword->cekKebijakanPassword($passwordUser, $userName);

            if ($pesanKebijakan) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => $pesanKebijakan];
            }

            $wajibGanti   = $this->pengaturanKeamanan->getNilaiYaTidakPengaturanKeamanan('sandi_wajib_ganti_pertama');
            $hashPassword = Hash::make($passwordUser);
            $sekarang     = now('Asia/Jakarta');
            $kdUserBaru   = $this->generateKdUserBaru();

            tbl_user::create([
                'kd_user'                 => $kdUserBaru,
                'user_name'               => $userName,
                'email'                   => $data['email'] ?? null,
                'password'                => $hashPassword,
                'wajib_ganti_password'    => $wajibGanti ? 'YA' : 'TIDAK',
                'tgl_ganti_password'      => $sekarang->toDateString(),
                'tgl_kadaluarsa_password' => $wajibGanti ? null : $this->kebijakanPassword->getTglKadaluarsaPassword(),
                'status_user'             => 'ACTIVE',
                'blokir'                  => 'TIDAK',
                'level_user_id'           => $levelId,
                'tgl_input'               => $sekarang->toDateString(),
                'waktu_input'             => $sekarang->format('H:i:s'),
            ]);

            $this->kebijakanPassword->createRiwayatPassword($kdUserBaru, $hashPassword, 'BUAT', $actor->user_name);

            DB::commit();

            $log->info("=== BERHASIL BUAT USER BARU === " . $userName . ' | OLEH ' . $actor->user_name);

            return [
                'status'  => true,
                'message' => 'User berhasil dibuat',
                'data'    => [
                    'user_name'            => $userName,
                    'password_sementara'   => $passwordDiberikan ? null : $passwordUser,
                    'wajib_ganti_password' => $wajibGanti,
                ],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('BUAT USER BARU GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat membuat user'];
        }
    }
}
