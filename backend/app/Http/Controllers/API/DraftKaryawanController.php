<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\DraftKaryawanService;
use Illuminate\Http\Request;

/** Draft pengisian karyawan baru. Setiap draft hanya bisa diakses pemiliknya. */
class DraftKaryawanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected DraftKaryawanService $service) {}

    private function pesan(): array
    {
        return [
            'data.required'    => 'Isian draft tidak boleh kosong',
            'data.array'       => 'Isian draft tidak valid',
            'versi.required'   => 'Versi draft wajib dikirim',
            'versi.integer'    => 'Versi draft tidak valid',
            'versi.min'        => 'Versi draft tidak valid',
            'langkah.integer'  => 'Langkah tidak valid',
            'langkah.between'  => 'Langkah tidak valid',
        ];
    }

    public function index(Request $request)
    {
        return $this->execute($request, 'daftarDraftKaryawan', [], [], fn($v, $actor) => [
            'status' => true,
            'message' => 'Draft berhasil diambil',
            'data' => $this->service->daftar($actor),
        ]);
    }

    public function store(Request $request)
    {
        return $this->execute($request, 'buatDraftKaryawan', [], [], fn($v, $actor) => $this->service->buat($actor));
    }

    public function show(Request $request, string $kd)
    {
        return $this->execute($request, 'bukaDraftKaryawan', [], [], function ($v, $actor) use ($kd) {
            $data = $this->service->ambil($kd, $actor);

            return $data === null
                ? ['status' => false, 'code' => 404, 'message' => 'Draft tidak ditemukan']
                : ['status' => true, 'message' => 'Draft berhasil diambil', 'data' => $data];
        });
    }

    public function update(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'simpanDraftKaryawan',
            [
                'data'    => ['required', 'array'],
                'versi'   => ['required', 'integer', 'min:1'],
                'langkah' => ['nullable', 'integer', 'between:1,9'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->simpan($kd, $v['data'], (int) $v['versi'], isset($v['langkah']) ? (int) $v['langkah'] : null, $actor),
        );
    }

    public function periksa(Request $request, string $kd)
    {
        return $this->execute($request, 'periksaDraftKaryawan', [], [], fn($v, $actor) => $this->service->periksa($kd, $actor));
    }

    public function simpan(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'simpanFinalDraftKaryawan',
            ['versi' => ['required', 'integer', 'min:1']],
            $this->pesan(),
            fn($v, $actor) => $this->service->simpanFinal($kd, (int) $v['versi'], $actor),
        );
    }

    public function buang(Request $request, string $kd)
    {
        return $this->execute($request, 'buangDraftKaryawan', [], [], fn($v, $actor) => $this->service->buang($kd, $actor));
    }
}