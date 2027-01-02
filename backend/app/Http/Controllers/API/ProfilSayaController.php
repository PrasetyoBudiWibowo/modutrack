<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\Controller;
use App\Service\ProfilSayaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilSayaController extends Controller
{
    public function __construct(protected ProfilSayaService $service) {}

    public function profil(Request $request)
    {
        $log = AppLogger::getLogger('profilSaya');

        try {
            $user = $request->user();
            $log->info('<=== MULAI PROSES profilSaya =====>', ['kd_user' => $user->kd_user, 'user_name' => $user->user_name]);
            $log->info('<=== LOLOS LANGKAH CEK KE-1 (user login valid) =====>');

            $data = $this->service->profil($user);

            $log->info('<=== PROSES DI SERVICE SELESAI =====>');
            $log->info('<=== profilSaya SELESAI =====>');

            return response()->json([
                'status'  => true,
                'message' => 'Profil berhasil diambil',
                'data'    => $data,
            ]);
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }

    public function foto(Request $request)
    {
        $log = AppLogger::getLogger('fotoSaya');

        try {
            $user = $request->user();
            $log->info('<=== MULAI PROSES fotoSaya =====>', ['kd_user' => $user->kd_user, 'user_name' => $user->user_name]);
            $log->info('<=== LOLOS LANGKAH CEK KE-1 (user login valid) =====>');

            $berkas = $this->service->lokasiFoto($user);

            $log->info('<=== PROSES DI SERVICE SELESAI =====>');

            if ($berkas === null) {
                return response()->json(['status' => false, 'message' => 'Foto tidak ditemukan'], 404);
            }

            $log->info('<=== fotoSaya SELESAI =====>');

            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk($berkas['disk']);

            return $disk->response($berkas['path'], $berkas['nama'], [
                'Content-Type'           => $berkas['mime'],
                'Cache-Control'          => 'private, max-age=600',
                'X-Content-Type-Options' => 'nosniff',
            ], 'inline');
        } catch (\Throwable $th) {
            $log->error($th->getMessage());

            return response()->json(['status' => false, 'message' => 'Terjadi kesalahan pada server'], 500);
        }
    }
}
