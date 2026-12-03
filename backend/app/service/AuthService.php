<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\tbl_history_login;
use App\Models\tbl_user;
use App\Service\Concerns\GeneratesAuditData;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    use GeneratesAuditData;

    private const PESAN_LOGIN_SALAH = 'User name atau password salah';

    // Hash pembanding agar waktu respon sama saat user tidak ditemukan
    private const HASH_PEMBANDING = '$2y$12$wEddRUa7e4fdBrTIEO0HnOfUFr4mjsWnZx07qBPfKFwwevCBR7oV2';

    public function __construct(
        private UserManagementService $userManagement,
        private PercobaanLoginService $percobaanLogin,
        private SesiService $sesiService,
        private PengaturanKeamananService $pengaturanKeamanan,
        private KebijakanPasswordService $kebijakanPassword,
    ) {}

    private function generateKdHistoryLogin(): string
    {
        $prefix = 'HSL-' . Carbon::now()->format('Ym') . '-';

        $historyTerakhir = tbl_history_login::where('kd_history_login', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_history_login', 'DESC')
            ->first();

        $nomorBaru = $historyTerakhir ? intval(substr($historyTerakhir->kd_history_login, -4)) + 1 : 0;
        $kdHistoryLogin = $prefix . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);

        return $kdHistoryLogin;
    }

    private function createHistoryLogin(tbl_user $user): tbl_history_login
    {
        $sekarang = Carbon::now('Asia/Jakarta');

        $historyLogin = tbl_history_login::create([
            'kd_history_login' => $this->generateKdHistoryLogin(),
            'kd_user'          => $user->kd_user,
            'user_name'        => $user->user_name,
            'tgl_login'        => $sekarang->toDateString(),
            'waktu_login'      => $sekarang->format('H:i:s'),
        ] + $this->deviceFields());

        return $historyLogin;
    }

    public function login(array $data, string $alamatIp): array
    {
        $log = AppLogger::getLogger('LOGIN');

        try {
            $log->info("<=== MULAI PROSES LOGIN =====>");

            $statusKunci = $this->percobaanLogin->getStatusKunciLogin($data['user_name'], $alamatIp);

            if ($statusKunci['dikunci']) {
                $log->warning('LOGIN DITOLAK (DIKUNCI): ' . strtoupper($data['user_name']) . ' | IP ' . $alamatIp);

                return [
                    'status'  => false,
                    'code'    => 429,
                    'message' => 'Terlalu banyak percobaan login. Coba lagi dalam ' . $statusKunci['sisa_menit'] . ' menit.',
                ];
            }

            $user = tbl_user::where('user_name', $data['user_name'])->first();

            $hashDipakai   = $user ? $user->password : self::HASH_PEMBANDING;
            $passwordBenar = Hash::check($data['password'], $hashDipakai);

            if (!$user || !$passwordBenar) {
                $this->percobaanLogin->createPercobaanLoginGagal($data['user_name'], $user?->kd_user, $alamatIp);
                $log->warning('LOGIN GAGAL: ' . strtoupper($data['user_name']) . ' | IP ' . $alamatIp);

                return ['status' => false, 'code' => 401, 'message' => self::PESAN_LOGIN_SALAH];
            }

            $this->userManagement->syncExpired($user->kd_user);
            $user->refresh();

            if ($user->status_user !== 'ACTIVE') {
                return [
                    'status'  => false,
                    'code'    => 403,
                    'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
                ];
            }

            if ($user->blokir === 'YA') {
                return [
                    'status'  => false,
                    'code'    => 403,
                    'message' => $this->userManagement->blockMessage($user->kd_user),
                ];
            }

            DB::beginTransaction();

            $historyLogin = $this->createHistoryLogin($user);

            $user->update([
                'tgl_login_terakhir'   => $historyLogin->tgl_login,
                'waktu_login_terakhir' => $historyLogin->waktu_login,
            ]);

            DB::commit();

            $this->percobaanLogin->createPercobaanLogin($user->user_name, $user->kd_user, $alamatIp, 'BERHASIL');

            $passwordKadaluarsa = $this->kebijakanPassword->cekPasswordKadaluarsa($user);

            $tokenLogin = $this->sesiService->createTokenSesi($user);

            $log->info("=== BERHASIL LOGIN === " . $user->user_name);

            return [
                'status' => true,
                'token'  => $tokenLogin,
                'data'   => [
                    'user_name'            => $user->user_name,
                    'level_user_id'        => $user->level_user_id,
                    'img_user'             => $user->img_user,
                    'format_img_user'      => $user->format_img_user,
                    'wajib_ganti_password' => $user->wajib_ganti_password === 'YA' || $passwordKadaluarsa,
                    'password_kadaluarsa'  => $passwordKadaluarsa,
                    'level_user'           => [['level_user' => $user->level->level_user]],
                ],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('LOGIN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan pada server'];
        }
    }

    public function getStatusSesiLogin($user): array
    {
        $token      = $user->currentAccessToken();
        $statusSesi = $this->sesiService->getStatusSesi($user, $token);

        if (!$statusSesi['valid']) {
            $user->tokens()->delete();

            $hasil = ['status' => false, 'code' => 401, 'message' => $statusSesi['message']];

            return $hasil;
        }

        $passwordKadaluarsa = $this->kebijakanPassword->cekPasswordKadaluarsa($user);

        $hasil = [
            'status' => true,
            'data'   => [
                'user_name'            => $user->user_name,
                'level_user_id'        => $user->level_user_id,
                'level_user'           => $user->level->level_user ?? null,
                'img_user'             => $user->img_user,
                'format_img_user'      => $user->format_img_user,
                'status_user'          => $user->status_user,
                'blokir'               => $user->blokir,
                'wajib_ganti_password' => $user->wajib_ganti_password === 'YA' || $passwordKadaluarsa,
                'password_kadaluarsa'  => $passwordKadaluarsa,
                'tidak_aktif_detik'    => $statusSesi['tidak_aktif_detik'],
            ],
        ];

        return $hasil;
    }

    public function logout($user): array
    {
        $log = AppLogger::getLogger('LOGOUT');

        try {
            $user->tokens()->delete();
            $log->info("=== BERHASIL LOGOUT === " . $user->user_name);

            return ['status' => true, 'message' => 'Logout berhasil'];
        } catch (\Throwable $e) {
            $log->error('LOGOUT GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan pada server'];
        }
    }

    public function validateUser(Request $request)
    {
        $authUser = $request->user();

        if (!$authUser) {
            return ['status' => false, 'code' => 401, 'message' => 'User tidak terautentikasi'];
        }

        $token = $authUser->currentAccessToken();
        if (!$token) {
            return ['status' => false, 'code' => 401, 'message' => 'Token tidak valid'];
        }

        try {
            $kdUserDekripsi = Crypt::decryptString($request->kd_user);
        } catch (DecryptException $e) {
            return ['status' => false, 'code' => 400, 'message' => 'KD User tidak valid'];
        }

        if ($kdUserDekripsi !== $authUser->kd_user) {
            return ['status' => false, 'code' => 403, 'message' => 'User tidak valid'];
        }

        $user = tbl_user::where('kd_user', $kdUserDekripsi)->first();

        if (!$user) {
            return ['status' => false, 'code' => 404, 'message' => 'User tidak ditemukan'];
        }

        if ($user->status_user !== 'ACTIVE') {
            return ['status' => false, 'code' => 403, 'message' => 'User tidak aktif'];
        }

        if ($user->blokir === 'YA') {
            return ['status' => false, 'code' => 403, 'message' => 'User diblokir'];
        }

        return ['status' => true, 'user' => $user, 'token' => $token];
    }
}
