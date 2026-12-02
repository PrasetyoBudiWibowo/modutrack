<?php

namespace App\Http\Middleware;

use App\Service\SesiService;
use Closure;
use Illuminate\Http\Request;

class EnsureSessionActive
{
    private const RUTE_BOLEH_SAAT_WAJIB_GANTI = [
        'api/ganti-password',
        'api/logout',
        'api/check-session',
    ];

    public function __construct(private SesiService $sesiService) {}

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Unauthenticated'], 401);
        }

        if ($user->status_user !== 'ACTIVE' || $user->blokir === 'YA') {
            $user->tokens()->delete();

            return response()->json([
                'status'  => false,
                'message' => 'Akun Anda dinonaktifkan atau diblokir',
            ], 401);
        }

        $token      = $user->currentAccessToken();
        $statusSesi = $this->sesiService->getStatusSesi($user, $token);

        if (!$statusSesi['valid']) {
            $user->tokens()->delete();

            return response()->json(['status' => false, 'message' => $statusSesi['message']], 401);
        }

        if ($user->wajib_ganti_password === 'YA' && !$request->is(self::RUTE_BOLEH_SAAT_WAJIB_GANTI)) {
            return response()->json([
                'status'  => false,
                'code'    => 'WAJIB_GANTI_PASSWORD',
                'message' => 'Anda wajib mengganti password terlebih dahulu',
            ], 403);
        }

        $this->sesiService->updateAktivitasSesi($token);

        return $next($request);
    }
}
