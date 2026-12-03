<?php

namespace App\Console\Commands;

use App\Helper\AppLogger;
use App\Models\tbl_level_user;
use App\Models\tbl_user;
use App\Service\KebijakanPasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class BuatSuperAdminCommand extends Command
{
    private const LEVEL_SUPER_ADMIN_ID = 1;

    private const BATAS_JUMLAH_SUPER_ADMIN = 2;

    protected $signature = 'user:buat-super-admin {user_name : User name super admin (huruf dan spasi saja)}';

    protected $description = 'Buat akun super admin awal (maksimal 2 akun, hanya bisa dijalankan dari server)';

    private function generateKdUser(): string
    {
        $prefix = 'USR-' . now('Asia/Jakarta')->format('Ym') . '-';

        $userTerakhir = tbl_user::where('kd_user', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_user', 'DESC')
            ->first();

        $nomorBaru = $userTerakhir ? intval(substr($userTerakhir->kd_user, -4)) + 1 : 0;
        $kdUser = $prefix . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);

        return $kdUser;
    }

    public function handle(KebijakanPasswordService $kebijakanPassword): int
    {
        $log = AppLogger::getLogger('BUAT-SUPER-ADMIN');

        try {
            $log->info("<=== MULAI PROSES BUAT SUPER ADMIN =====>");

            $userName = strtoupper(trim((string) $this->argument('user_name')));

            $validatorUserName = Validator::make(['user_name' => $userName], [
                'user_name' => ['required', 'string', 'regex:/^[A-Z\s]+$/', 'max:100', 'unique:tbl_user,user_name'],
            ], [
                'user_name.regex'  => 'User name hanya boleh huruf dan spasi',
                'user_name.unique' => 'User name sudah dipakai',
            ]);

            if ($validatorUserName->fails()) {
                $this->error($validatorUserName->errors()->first());

                return self::FAILURE;
            }

            $jumlahSuperAdmin = tbl_user::where('level_user_id', self::LEVEL_SUPER_ADMIN_ID)->count();

            if ($jumlahSuperAdmin >= self::BATAS_JUMLAH_SUPER_ADMIN) {
                $this->error('Jumlah super admin sudah mencapai batas (' . self::BATAS_JUMLAH_SUPER_ADMIN . ' akun).');
                $log->warning('BUAT SUPER ADMIN DITOLAK: batas jumlah tercapai');

                return self::FAILURE;
            }

            $passwordBaru       = (string) $this->secret('Password (tidak tampil saat diketik)');
            $passwordKonfirmasi = (string) $this->secret('Ulangi password');

            if ($passwordBaru !== $passwordKonfirmasi) {
                $this->error('Konfirmasi password tidak sama.');

                return self::FAILURE;
            }

            $validatorPassword = Validator::make(['password' => $passwordBaru], [
                'password' => ['required', 'string', 'max:255', Password::min(8)->mixedCase()->numbers()->symbols()],
            ], [
                'password.min'     => 'Password minimal 8 karakter',
                'password.mixed'   => 'Password harus mengandung huruf besar dan huruf kecil',
                'password.numbers' => 'Password harus mengandung angka',
                'password.symbols' => 'Password harus mengandung karakter khusus',
            ]);

            if ($validatorPassword->fails()) {
                $this->error($validatorPassword->errors()->first());

                return self::FAILURE;
            }

            DB::beginTransaction();

            $levelSuperAdmin = tbl_level_user::find(self::LEVEL_SUPER_ADMIN_ID);

            if (!$levelSuperAdmin) {
                tbl_level_user::create([
                    'id'         => self::LEVEL_SUPER_ADMIN_ID,
                    'level_user' => 'SUPER ADMIN',
                ]);
            }

            $sekarang = now('Asia/Jakarta');

            tbl_user::create([
                'kd_user'                 => $this->generateKdUser(),
                'user_name'               => $userName,
                'password'                => Hash::make($passwordBaru),
                'wajib_ganti_password'    => 'TIDAK',
                'tgl_ganti_password'      => $sekarang->toDateString(),
                'tgl_kadaluarsa_password' => $kebijakanPassword->getTglKadaluarsaPassword(),
                'status_user'             => 'ACTIVE',
                'blokir'                  => 'TIDAK',
                'level_user_id'           => self::LEVEL_SUPER_ADMIN_ID,
                'tgl_input'               => $sekarang->toDateString(),
                'waktu_input'             => $sekarang->format('H:i:s'),
            ]);

            DB::commit();

            $log->info("=== BERHASIL BUAT SUPER ADMIN === " . $userName);

            $this->info('Super admin "' . $userName . '" berhasil dibuat. Total super admin: ' . ($jumlahSuperAdmin + 1) . ' dari ' . self::BATAS_JUMLAH_SUPER_ADMIN . '.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('BUAT SUPER ADMIN GAGAL: ' . $e->getMessage());

            $this->error('Terjadi kesalahan, lihat backend/logs/app.log');

            return self::FAILURE;
        }
    }
}
