<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\PercobaanLogin;
use App\Models\tbl_user;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordUserService
{
    public function __construct(private KebijakanPasswordService $kebijakanPassword) {}

    public function updatePasswordSendiri($authUser, array $data): array
    {
        $log = AppLogger::getLogger('GANTI-PASSWORD');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES GANTI PASSWORD SENDIRI =====>");

            $user = tbl_user::where('kd_user', $authUser->kd_user)->lockForUpdate()->first();

            if (!$user) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'User tidak ditemukan'];
            }

            if (!Hash::check($data['password_lama'], $user->password)) {
                DB::rollBack();
                $log->warning('GANTI PASSWORD DITOLAK (PASSWORD LAMA SALAH): ' . $user->user_name);

                return ['status' => false, 'code' => 422, 'message' => 'Password lama salah'];
            }

            if ($data['password_lama'] === $data['password_baru']) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Password baru tidak boleh sama dengan password lama'];
            }

            $pesanKebijakan = $this->kebijakanPassword->cekKebijakanPassword($data['password_baru'], $user->user_name);

            if ($pesanKebijakan) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => $pesanKebijakan];
            }

            if ($this->kebijakanPassword->cekPasswordPernahDipakai($user, $data['password_baru'])) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Password ini pernah dipakai sebelumnya, pilih password yang berbeda'];
            }

            $hashBaru = Hash::make($data['password_baru']);

            $user->update([
                'password'                => $hashBaru,
                'wajib_ganti_password'    => 'TIDAK',
                'tgl_ganti_password'      => now('Asia/Jakarta')->toDateString(),
                'tgl_kadaluarsa_password' => $this->kebijakanPassword->getTglKadaluarsaPassword(),
            ]);

            $this->kebijakanPassword->createRiwayatPassword($user->kd_user, $hashBaru, 'GANTI', $user->user_name);

            $tokenSaatIni = $authUser->currentAccessToken();

            $user->tokens()
                ->when($tokenSaatIni, fn($query) => $query->where('id', '!=', $tokenSaatIni->id))
                ->delete();

            DB::commit();

            $log->info("=== BERHASIL GANTI PASSWORD SENDIRI === " . $user->user_name);

            return ['status' => true, 'message' => 'Password berhasil diganti'];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('GANTI PASSWORD GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengganti password'];
        }
    }

    public function updatePasswordReset(string $kdUser, array $data, $actor): array
    {
        $log = AppLogger::getLogger('RESET-PASSWORD-USER');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES RESET PASSWORD USER =====>");

            $target = tbl_user::where('kd_user', $kdUser)->lockForUpdate()->first();

            if (!$target) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'User tidak ditemukan'];
            }

            if ($target->kd_user === $actor->kd_user) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Gunakan menu ganti password untuk akun Anda sendiri'];
            }

            if ((int) $target->level_user_id === 1) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Password super admin tidak dapat direset dari halaman ini'];
            }

            $passwordDiberikan = !empty($data['password']);
            $passwordSementara = $passwordDiberikan ? $data['password'] : $this->kebijakanPassword->getPasswordAcak();

            if ($passwordDiberikan) {
                $pesanKebijakan = $this->kebijakanPassword->cekKebijakanPassword($passwordSementara, $target->user_name);

                if ($pesanKebijakan) {
                    DB::rollBack();

                    return ['status' => false, 'code' => 422, 'message' => $pesanKebijakan];
                }

                if ($this->kebijakanPassword->cekPasswordPernahDipakai($target, $passwordSementara)) {
                    DB::rollBack();

                    return ['status' => false, 'code' => 422, 'message' => 'Password ini pernah dipakai user tersebut, pilih password yang berbeda'];
                }
            }

            $hashBaru = Hash::make($passwordSementara);

            $target->update([
                'password'                => $hashBaru,
                'wajib_ganti_password'    => 'YA',
                'tgl_ganti_password'      => null,
                'tgl_kadaluarsa_password' => null,
            ]);

            $this->kebijakanPassword->createRiwayatPassword($target->kd_user, $hashBaru, 'RESET', $actor->user_name);

            $target->tokens()->delete();

            PercobaanLogin::where('user_name', strtoupper($target->user_name))
                ->whereIn('hasil', ['GAGAL', 'DIKUNCI'])
                ->delete();

            DB::commit();

            $log->info("=== BERHASIL RESET PASSWORD USER === " . $target->user_name . ' | OLEH ' . $actor->user_name);

            return [
                'status'  => true,
                'message' => 'Password berhasil direset. User wajib menggantinya saat login.',
                'data'    => [
                    'user_name'          => $target->user_name,
                    'password_sementara' => $passwordDiberikan ? null : $passwordSementara,
                ],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('RESET PASSWORD USER GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mereset password'];
        }
    }
}
