<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Helper\PlatformAkses;
use App\Http\Controllers\Controller;
use App\Service\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function login(Request $request)
    {
        $log = AppLogger::getLogger('VALIDASI-LOGIN');

        try {
            $validator = Validator::make(Arr::only($request->post(), ['user_name', 'password']), [
                'user_name' => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'max:100'],
                'password'  => ['required', 'string', 'max:255'],
            ], [
                'user_name.required' => 'User name tidak boleh kosong',
                'user_name.regex'    => 'User name hanya boleh mengandung huruf dan spasi',
                'password.required'  => 'Password tidak boleh kosong',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'fail',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $platform = PlatformAkses::dariHeader($request->header('X-Platform'));

            if ($platform === null) {
                return response()->json([
                    'status'  => 'fail',
                    'message' => 'Platform tidak dikenal',
                ], 422);
            }

            $hasilLogin = $this->authService->login($validator->validated(), $request->ip(), $platform);

            if (!$hasilLogin['status']) {
                return response()->json([
                    'status'  => 'fail',
                    'message' => $hasilLogin['message'],
                ], $hasilLogin['code'] ?? 401);
            }

            return response()->json([
                'status'   => 'success',
                'message'  => 'Login berhasil',
                'token'    => $hasilLogin['token'],
                'platform' => $hasilLogin['platform'],
                'user'     => $hasilLogin['data'],
            ]);
        } catch (\Throwable $e) {
            $log->error('VALIDASI LOGIN GAGAL: ' . $e->getMessage());

            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function checkSession(Request $request)
    {
        $log = AppLogger::getLogger('CEK-SESI');

        try {
            $user = $request->user();

            if (!$user) {
                return response()->json(['status' => 'unauthenticated'], 401);
            }

            $hasilSesi = $this->authService->getStatusSesiLogin($user);

            if (!$hasilSesi['status']) {
                return response()->json([
                    'status'  => 'unauthenticated',
                    'message' => $hasilSesi['message'],
                ], 401);
            }

            return response()->json([
                'status'   => 'authenticated',
                'user'     => $hasilSesi['data'],
                'inactive' => $hasilSesi['data']['tidak_aktif_detik'],
            ]);
        } catch (\Throwable $e) {
            $log->error('CEK SESI GAGAL: ' . $e->getMessage());

            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function logout(Request $request)
    {
        $hasilLogout = $this->authService->logout($request->user());

        if (!$hasilLogout['status']) {
            return response()->json(['status' => 'error', 'message' => $hasilLogout['message']], $hasilLogout['code'] ?? 500);
        }

        return response()->json(['status' => 'success', 'message' => $hasilLogout['message']]);
    }
}
