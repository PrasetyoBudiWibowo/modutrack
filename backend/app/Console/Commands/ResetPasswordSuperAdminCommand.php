<?php

namespace App\Console\Commands;

use App\Helper\AppLogger;
use App\Models\PercobaanLogin;
use App\Models\tbl_user;
use App\Models\UserBlokir;
use App\Service\KebijakanPasswordService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetPasswordSuperAdminCommand extends Command
{
    protected $signature = 'user:reset-password-super-admin {user_name : User name super admin}';

    protected $description = 'Reset darurat password super admin (hanya bisa dijalankan dari server)';

    public function handle(KebijakanPasswordService $kebijakanPassword): int
    {
        $log = AppLogger::getLogger('RESET-PASSWORD-SUPER-ADMIN');

        $userName = (string) $this->argument('user_name');

        try {
            $log->info("<=== MULAI PROSES RESET DARURAT PASSWORD SUPER ADMIN =====>");

            $superAdmin = tbl_user::where('user_name', $userName)
                ->where('level_user_id', 1)
                ->first();

            if (!$superAdmin) {
                $this->error('Super admin dengan user name tersebut tidak ditemukan.');
                $log->warning('RESET DARURAT DITOLAK: user tidak ditemukan / bukan super admin: ' . $userName);

                return self::FAILURE;
            }

            $passwordBaru      = (string) $this->secret('Password baru (tidak tampil saat diketik)');
            $passwordKonfirmasi = (string) $this->secret('Ulangi password baru');

            if ($passwordBaru !== $passwordKonfirmasi) {
                $this->error('Konfirmasi password tidak sama.');

                return self::FAILURE;
            }

            $validator = Validator::make(['password' => $passwordBaru], [
                'password' => ['required', 'string', 'max:255', Password::min(8)->mixedCase()->numbers()->symbols()],
            ], [
                'password.min'      => 'Password minimal 8 karakter',
                'password.mixed'    => 'Password harus mengandung huruf besar dan huruf kecil',
                'password.numbers'  => 'Password harus mengandung angka',
                'password.symbols'  => 'Password harus mengandung karakter khusus',
            ]);

            if ($validator->fails()) {
                $this->error($validator->errors()->first());

                return self::FAILURE;
            }

            DB::beginTransaction();

            $superAdmin->update([
                'password'                => Hash::make($passwordBaru),
                'status_user'             => 'ACTIVE',
                'blokir'                  => 'TIDAK',
                'tgl_ganti_password'      => now('Asia/Jakarta')->toDateString(),
                'tgl_kadaluarsa_password' => $kebijakanPassword->getTglKadaluarsaPassword(),
            ]);

            UserBlokir::where('kd_user', $superAdmin->kd_user)
                ->where('status', 'AKTIF')
                ->update([
                    'status'       => 'DICABUT',
                    'dicabut_at'   => now(),
                    'dicabut_oleh' => 'ARTISAN',
                    'alasan_cabut' => 'Reset darurat super admin lewat server',
                ]);

            PercobaanLogin::where('user_name', strtoupper($superAdmin->user_name))
                ->whereIn('hasil', ['GAGAL', 'DIKUNCI'])
                ->delete();

            $superAdmin->tokens()->delete();

            DB::commit();

            $log->info("=== BERHASIL RESET DARURAT PASSWORD SUPER ADMIN === " . $superAdmin->user_name);

            $this->info('Password super admin berhasil direset. Semua sesi lama dihapus, kunci login dan blokir dibersihkan.');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('RESET DARURAT PASSWORD SUPER ADMIN GAGAL: ' . $e->getMessage());

            $this->error('Terjadi kesalahan, lihat backend/logs/app.log');

            return self::FAILURE;
        }
    }
}
