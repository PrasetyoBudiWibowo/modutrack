<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KelolaPengaturanKeamananService;
use Illuminate\Http\Request;

class KelolaPengaturanKeamananController extends Controller
{
    use RespondsWithService;

    public function __construct(private KelolaPengaturanKeamananService $service) {}

    public function getDaftarPengaturanKeamanan(Request $request)
    {
        $response = $this->execute(
            $request,
            'DAFTAR-PENGATURAN-KEAMANAN',
            [],
            [],
            fn($validated, $actor) => $this->service->getDaftarPengaturanKeamanan(),
        );

        return $response;
    }

    public function updatePengaturanKeamanan(Request $request)
    {
        $response = $this->execute(
            $request,
            'UBAH-PENGATURAN-KEAMANAN',
            [
                'pengaturan'   => ['required', 'array', 'min:1', 'max:30'],
                'pengaturan.*' => ['required', 'string', 'max:50'],
            ],
            [
                'pengaturan.required'   => 'Tidak ada pengaturan yang dikirim',
                'pengaturan.*.required' => 'Nilai pengaturan tidak boleh kosong',
                'pengaturan.*.max'      => 'Nilai pengaturan terlalu panjang',
            ],
            fn($validated, $actor) => $this->service->updatePengaturanKeamanan($validated['pengaturan'], $actor),
        );

        return $response;
    }

    public function getRiwayatPengaturanKeamanan(Request $request)
    {
        $response = $this->execute(
            $request,
            'RIWAYAT-PENGATURAN-KEAMANAN',
            ['kunci' => ['nullable', 'string', 'max:60']],
            [],
            fn($validated, $actor) => $this->service->getRiwayatPengaturanKeamanan($validated['kunci'] ?? null),
        );

        return $response;
    }

    public function getPratinjauHitungUlangKadaluarsa(Request $request)
    {
        $response = $this->execute(
            $request,
            'PRATINJAU-HITUNG-ULANG-KADALUARSA',
            ['mode' => ['required', 'in:DARI_HARI_INI,DARI_TGL_GANTI']],
            ['mode.in' => 'Mode hitung ulang tidak valid'],
            fn($validated, $actor) => $this->service->getPratinjauHitungUlangKadaluarsa($validated['mode']),
        );

        return $response;
    }

    public function updateHitungUlangKadaluarsa(Request $request)
    {
        $response = $this->execute(
            $request,
            'HITUNG-ULANG-KADALUARSA-PASSWORD',
            ['mode' => ['required', 'in:DARI_HARI_INI,DARI_TGL_GANTI']],
            ['mode.in' => 'Mode hitung ulang tidak valid'],
            fn($validated, $actor) => $this->service->updateHitungUlangKadaluarsa($validated['mode'], $actor),
        );

        return $response;
    }
}
