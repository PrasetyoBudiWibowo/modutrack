<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\PasswordUserService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class PasswordUserController extends Controller
{
    use RespondsWithService;

    public function __construct(private PasswordUserService $service) {}

    private function decryptKdUser(?string $value): ?string
    {
        $kdUser = null;

        try {
            $kdUser = $value ? Crypt::decryptString($value) : null;
        } catch (DecryptException) {
            $kdUser = null;
        }

        return $kdUser;
    }

    public function updatePasswordSendiri(Request $request)
    {
        $response = $this->execute(
            $request,
            'GANTI-PASSWORD',
            [
                'password_lama'              => ['required', 'string', 'max:72'],
                'password_baru'              => ['required', 'string', 'max:72', 'confirmed'],
                'password_baru_confirmation' => ['required', 'string', 'max:72'],
            ],
            [
                'password_lama.required'  => 'Password lama tidak boleh kosong',
                'password_baru.required'  => 'Password baru tidak boleh kosong',
                'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok',
                'password_baru.max'       => 'Password maksimal 72 karakter',
            ],
            fn($validated, $actor) => $this->service->updatePasswordSendiri($actor, $validated),
        );

        return $response;
    }

    public function updatePasswordReset(Request $request)
    {
        $response = $this->execute(
            $request,
            'RESET-PASSWORD-USER',
            [
                'kd_user'  => ['required', 'string', 'max:1000'],
                'password' => ['nullable', 'string', 'max:72'],
            ],
            [
                'password.max' => 'Password maksimal 72 karakter',
            ],
            function ($validated, $actor) {
                $kdUser = $this->decryptKdUser($validated['kd_user']);

                if (!$kdUser) {
                    $hasil = ['status' => false, 'code' => 422, 'message' => 'User tidak valid'];

                    return $hasil;
                }

                $hasil = $this->service->updatePasswordReset($kdUser, $validated, $actor);

                return $hasil;
            },
        );

        return $response;
    }
}
