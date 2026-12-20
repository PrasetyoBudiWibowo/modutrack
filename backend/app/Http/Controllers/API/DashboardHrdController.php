<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\DashboardHrdService;
use Illuminate\Http\Request;

class DashboardHrdController extends Controller
{
    use RespondsWithService;

    public function __construct(protected DashboardHrdService $service) {}

    private function pesan(): array
    {
        return [
            'kd_perusahaan.string' => 'Perusahaan tidak valid',
            'kd_perusahaan.exists' => 'Perusahaan tidak ditemukan',
            'tahun.integer'        => 'Tahun tidak valid',
            'tahun.between'        => 'Tahun tidak valid',
        ];
    }

    public function ringkasan(Request $request)
    {
        return $this->execute(
            $request,
            'dashboardHrdRingkasan',
            ['kd_perusahaan' => ['nullable', 'string', 'exists:master_perusahaan,kd_perusahaan']],
            $this->pesan(),
            fn($v, $actor) => [
                'status'  => true,
                'message' => 'Ringkasan berhasil diambil',
                'data'    => $this->service->ringkasan($v['kd_perusahaan'] ?? null),
            ],
        );
    }

    public function masuk(Request $request)
    {
        return $this->execute(
            $request,
            'dashboardHrdMasuk',
            [
                'kd_perusahaan' => ['nullable', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'tahun'         => ['nullable', 'integer', 'between:1980,2100'],
            ],
            $this->pesan(),
            fn($v, $actor) => [
                'status'  => true,
                'message' => 'Data karyawan masuk berhasil diambil',
                'data'    => $this->service->masuk($v['kd_perusahaan'] ?? null, isset($v['tahun']) ? (int) $v['tahun'] : null),
            ],
        );
    }
}
