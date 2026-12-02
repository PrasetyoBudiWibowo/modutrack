<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\UserBaruService;
use Illuminate\Http\Request;

class UserBaruController extends Controller
{
    use RespondsWithService;

    public function __construct(private UserBaruService $service) {}

    public function createUserBaru(Request $request)
    {
        $response = $this->execute(
            $request,
            'BUAT-USER-BARU',
            [
                'user_name'     => ['required', 'string', 'regex:/^[A-Za-z\s]+$/', 'max:100'],
                'level_user_id' => ['required', 'integer', 'not_in:1', 'exists:tbl_level_user,id'],
                'email'         => ['nullable', 'email', 'max:150'],
                'password'      => ['nullable', 'string', 'max:72'],
            ],
            [
                'user_name.required'     => 'User name tidak boleh kosong',
                'user_name.regex'        => 'User name hanya boleh mengandung huruf dan spasi',
                'level_user_id.required' => 'Level user harus dipilih',
                'level_user_id.not_in'   => 'Level super admin tidak dapat diberikan dari halaman ini',
                'level_user_id.exists'   => 'Level user tidak ditemukan',
                'email.email'            => 'Format email tidak valid',
                'password.max'           => 'Password maksimal 72 karakter',
            ],
            fn($validated, $actor) => $this->service->createUserBaru($validated, $actor),
        );

        return $response;
    }
}
