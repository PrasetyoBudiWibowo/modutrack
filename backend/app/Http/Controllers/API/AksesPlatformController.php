<?php

namespace App\Http\Controllers\API;

use App\Helper\AppLogger;
use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\AksesPlatformService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

/** Saklar login per platform (web, android) untuk satu akun. Khusus super admin. */
class AksesPlatformController extends Controller
{
    use RespondsWithService;

    public function __construct(private AksesPlatformService $service) {}

    public function ubah(Request $request)
    {
        $nama = 'UBAH-AKSES-PLATFORM';
        $log  = AppLogger::getLogger($nama);

        $log->info('<=== MULAI PROSES ' . $nama . ' =====>');

        $response = $this->execute(
            $request,
            $nama,
            [
                'kd_user'             => ['required', 'string'],
                'boleh_login_web'     => ['required', 'boolean'],
                'boleh_login_android' => ['required', 'boolean'],
            ],
            [
                'kd_user.required'             => 'User harus dipilih',
                'boleh_login_web.required'     => 'Pilihan Web wajib diisi',
                'boleh_login_web.boolean'      => 'Pilihan Web tidak valid',
                'boleh_login_android.required' => 'Pilihan Android wajib diisi',
                'boleh_login_android.boolean'  => 'Pilihan Android tidak valid',
            ],
            function ($validated, $actor) use ($log) {
                $log->info('<=== LOLOS LANGKAH CEK KE-1 (VALIDASI INPUT) =====>');

                try {
                    $kdUser = Crypt::decryptString($validated['kd_user']);
                } catch (DecryptException) {
                    return ['status' => false, 'code' => 422, 'message' => 'User tidak valid'];
                }

                $hasil = $this->service->ubah($kdUser, $validated, $actor);

                $log->info('<=== PROSES DI SERVICE SELESAI =====>');

                return $hasil;
            },
        );

        $log->info('<=== ' . $nama . ' SELESAI =====>');

        return $response;
    }
}
