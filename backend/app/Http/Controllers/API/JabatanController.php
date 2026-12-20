<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\JabatanService;
use Illuminate\Http\Request;

class JabatanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected JabatanService $jabatanService) {}

    private function getPesanJabatan(): array
    {
        return [
            'kd_perusahaan.required'    => 'Perusahaan harus dipilih',
            'kd_perusahaan.exists'      => 'Perusahaan tidak ditemukan',
            'kd_level_jabatan.required' => 'Level jabatan harus dipilih',
            'kd_level_jabatan.exists'   => 'Level jabatan tidak ditemukan',
            'kd_induk.exists'           => 'Atasan tidak ditemukan',
            'kd_divisi.exists'          => 'Divisi tidak ditemukan',
            'kd_departemen.exists'      => 'Departemen tidak ditemukan',
            'kode.required'             => 'Kode jabatan tidak boleh kosong',
            'kode.max'                  => 'Kode jabatan maksimal 30 karakter',
            'kode.regex'                => 'Kode jabatan hanya boleh huruf, angka, dan tanda hubung',
            'nama_jabatan.required'     => 'Nama jabatan tidak boleh kosong',
            'nama_jabatan.max'          => 'Nama jabatan maksimal 150 karakter',
            'keterangan.max'            => 'Keterangan maksimal 500 karakter',
            'tgl_berlaku.required'      => 'Tanggal berlaku harus diisi',
            'tgl_berlaku.date'          => 'Tanggal berlaku tidak valid',
            'alasan.max'                => 'Alasan maksimal 500 karakter',
        ];
    }

    public function getAllJabatan(Request $request)
    {
        $response = $this->execute(
            $request,
            'DAFTAR-JABATAN',
            ['kd_perusahaan' => ['nullable', 'string']],
            [],
            fn($validated, $actor) => [
                'status'  => true,
                'message' => 'Data jabatan berhasil diambil',
                'data'    => $this->jabatanService->getAllJabatan($validated['kd_perusahaan'] ?? null),
            ],
        );

        return $response;
    }

    public function getOpsiPerusahaan(Request $request)
    {
        $response = $this->execute(
            $request,
            'OPSI-PERUSAHAAN-JABATAN',
            [],
            [],
            fn($validated, $actor) => [
                'status'  => true,
                'message' => 'Data perusahaan berhasil diambil',
                'data'    => $this->jabatanService->getOpsiPerusahaan(),
            ],
        );

        return $response;
    }

    public function getOpsiLevel(Request $request)
    {
        $response = $this->execute(
            $request,
            'OPSI-LEVEL-JABATAN',
            [],
            [],
            fn($validated, $actor) => [
                'status'  => true,
                'message' => 'Data level jabatan berhasil diambil',
                'data'    => $this->jabatanService->getOpsiLevel(),
            ],
        );

        return $response;
    }

    public function getOpsiDepartemen(Request $request)
    {
        $response = $this->execute(
            $request,
            'OPSI-DEPARTEMEN-JABATAN',
            ['kd_perusahaan' => ['nullable', 'string']],
            [],
            fn($validated, $actor) => [
                'status'  => true,
                'message' => 'Data divisi dan departemen berhasil diambil',
                'data'    => $this->jabatanService->getOpsiDepartemen($validated['kd_perusahaan'] ?? null),
            ],
        );

        return $response;
    }

    public function getRiwayatJabatan(Request $request, string $kdJabatan)
    {
        $response = $this->execute(
            $request,
            'RIWAYAT-JABATAN',
            [],
            [],
            function ($validated, $actor) use ($kdJabatan) {
                $data = $this->jabatanService->getRiwayatJabatan($kdJabatan);

                if ($data === null) {
                    return ['status' => false, 'code' => 404, 'message' => 'Jabatan tidak ditemukan'];
                }

                return ['status' => true, 'message' => 'Riwayat jabatan berhasil diambil', 'data' => $data];
            },
        );

        return $response;
    }

    public function createJabatan(Request $request)
    {
        $response = $this->execute(
            $request,
            'BUAT-JABATAN',
            [
                'kd_perusahaan'    => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'kd_level_jabatan' => ['required', 'string', 'exists:master_level_jabatan,kd_level_jabatan'],
                'kd_induk'         => ['nullable', 'string', 'exists:master_jabatan,kd_jabatan'],
                'kd_divisi'        => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'kd_departemen'    => ['nullable', 'string', 'exists:master_departemen,kd_departemen'],
                'kode'             => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_jabatan'     => ['required', 'string', 'max:150'],
                'keterangan'       => ['nullable', 'string', 'max:500'],
            ],
            $this->getPesanJabatan(),
            fn($validated, $actor) => $this->jabatanService->createJabatan($validated, $actor->user_name),
        );

        return $response;
    }

    public function updateJabatan(Request $request, string $kdJabatan)
    {
        $response = $this->execute(
            $request,
            'UBAH-JABATAN',
            [
                'kd_level_jabatan' => ['required', 'string', 'exists:master_level_jabatan,kd_level_jabatan'],
                'kd_divisi'        => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
                'kd_departemen'    => ['nullable', 'string', 'exists:master_departemen,kd_departemen'],
                'kode'             => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
                'nama_jabatan'     => ['required', 'string', 'max:150'],
                'keterangan'       => ['nullable', 'string', 'max:500'],
                'tgl_berlaku'      => ['nullable', 'date'],
                'alasan'           => ['nullable', 'string', 'max:500'],
            ],
            $this->getPesanJabatan(),
            fn($validated, $actor) => $this->jabatanService->updateJabatan($kdJabatan, $validated, $actor->user_name),
        );

        return $response;
    }

    public function updateIndukJabatan(Request $request, string $kdJabatan)
    {
        $response = $this->execute(
            $request,
            'PINDAH-ATASAN-JABATAN',
            [
                'kd_induk'    => ['nullable', 'string', 'exists:master_jabatan,kd_jabatan'],
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ],
            $this->getPesanJabatan(),
            fn($validated, $actor) => $this->jabatanService->updateIndukJabatan($kdJabatan, $validated, $actor->user_name),
        );

        return $response;
    }

    public function toggleStatusJabatan(Request $request, string $kdJabatan)
    {
        $response = $this->execute(
            $request,
            'STATUS-JABATAN',
            [
                'tgl_berlaku' => ['required', 'date'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ],
            $this->getPesanJabatan(),
            fn($validated, $actor) => $this->jabatanService->toggleStatusJabatan($kdJabatan, $validated, $actor->user_name),
        );

        return $response;
    }
}
