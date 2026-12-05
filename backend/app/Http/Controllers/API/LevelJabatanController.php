<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\LevelJabatanService;
use Illuminate\Http\Request;

class LevelJabatanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected LevelJabatanService $levelJabatanService) {}

    private function getAturanLevelJabatan(): array
    {
        return [
            'kode'       => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
            'nama'       => ['required', 'string', 'max:100'],
            'urutan'     => ['required', 'integer', 'min:1', 'max:99'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function getPesanLevelJabatan(): array
    {
        return [
            'kode.required'   => 'Kode level tidak boleh kosong',
            'kode.max'        => 'Kode level maksimal 30 karakter',
            'kode.regex'      => 'Kode level hanya boleh huruf, angka, dan tanda hubung',
            'nama.required'   => 'Nama level tidak boleh kosong',
            'nama.max'        => 'Nama level maksimal 100 karakter',
            'urutan.required' => 'Urutan level tidak boleh kosong',
            'urutan.integer'  => 'Urutan level harus berupa angka',
            'urutan.min'      => 'Urutan level minimal 1',
            'urutan.max'      => 'Urutan level maksimal 99',
            'keterangan.max'  => 'Keterangan maksimal 500 karakter',
        ];
    }

    public function getAllLevelJabatan(Request $request)
    {
        $response = $this->execute(
            $request,
            'DAFTAR-LEVEL-JABATAN',
            [],
            [],
            fn($validated, $actor) => [
                'status'  => true,
                'message' => 'Data level jabatan berhasil diambil',
                'data'    => $this->levelJabatanService->getAllLevelJabatan(),
            ],
        );

        return $response;
    }

    public function createLevelJabatan(Request $request)
    {
        $response = $this->execute(
            $request,
            'BUAT-LEVEL-JABATAN',
            $this->getAturanLevelJabatan(),
            $this->getPesanLevelJabatan(),
            fn($validated, $actor) => $this->levelJabatanService->createLevelJabatan($validated, $actor->user_name),
        );

        return $response;
    }

    public function updateLevelJabatan(Request $request, string $kdLevelJabatan)
    {
        $response = $this->execute(
            $request,
            'UBAH-LEVEL-JABATAN',
            $this->getAturanLevelJabatan(),
            $this->getPesanLevelJabatan(),
            fn($validated, $actor) => $this->levelJabatanService->updateLevelJabatan($kdLevelJabatan, $validated, $actor->user_name),
        );

        return $response;
    }

    public function toggleStatusLevelJabatan(Request $request, string $kdLevelJabatan)
    {
        $response = $this->execute(
            $request,
            'STATUS-LEVEL-JABATAN',
            [],
            [],
            fn($validated, $actor) => $this->levelJabatanService->toggleStatusLevelJabatan($kdLevelJabatan, $actor->user_name),
        );

        return $response;
    }
}
