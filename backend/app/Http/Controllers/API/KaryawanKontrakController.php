<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanKontrakService;
use Illuminate\Http\Request;

class KaryawanKontrakController extends Controller
{
    use RespondsWithService;

    public function __construct(protected KaryawanKontrakService $service) {}

    private const TANGGAL = ['nullable', 'date_format:Y-m-d'];

    private function pesan(): array
    {
        return [
            'date_format'               => 'Format tanggal harus TTTT-BB-HH',
            'kd_perusahaan.required'    => 'Perusahaan harus dipilih',
            'kd_perusahaan.exists'      => 'Perusahaan tidak ditemukan',
            'kd_jenis_kontrak.required' => 'Jenis kontrak harus dipilih',
            'kd_jenis_kontrak.exists'   => 'Jenis kontrak tidak ditemukan',
            'tgl_efektif.required'      => 'Tanggal wajib diisi',
            'tgl_selesai.required'      => 'Tanggal selesai wajib diisi',
            'sebab_berakhir.required'   => 'Sebab berakhir harus dipilih',
            'sebab_berakhir.in'         => 'Sebab berakhir tidak valid',
            'alasan.required'           => 'Alasan wajib diisi',
            'alasan.min'                => 'Alasan minimal 5 karakter',
        ];
    }

    public function index(Request $request, string $kd)
    {
        return $this->execute($request, 'riwayatKontrak', [], [], fn() => [
            'status' => true,
            'message' => 'Riwayat kontrak berhasil diambil',
            'data' => $this->service->riwayat($kd),
        ]);
    }

    public function store(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'buatKontrak',
            [
                'kd_perusahaan'    => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'kd_jenis_kontrak' => ['required', 'string', 'exists:master_jenis_kontrak,kd_jenis_kontrak'],
                'nomor_kontrak'    => ['nullable', 'string', 'max:100'],
                'tgl_mulai'        => self::TANGGAL,
                'tgl_selesai'      => self::TANGGAL,
                'tgl_efektif'      => self::TANGGAL,
                'keterangan'       => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->buat($kd, $v, $actor),
        );
    }

    public function perpanjang(Request $request, string $kdKontrak)
    {
        return $this->execute(
            $request,
            'perpanjangKontrak',
            [
                'kd_jenis_kontrak' => ['nullable', 'string', 'exists:master_jenis_kontrak,kd_jenis_kontrak'],
                'nomor_kontrak'    => ['nullable', 'string', 'max:100'],
                'tgl_mulai'        => self::TANGGAL,
                'tgl_selesai'      => ['required', 'date_format:Y-m-d'],
                'keterangan'       => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->perpanjang($kdKontrak, $v, $actor),
        );
    }

    public function angkatTetap(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'angkatTetap',
            [
                'kd_jenis_kontrak' => ['required', 'string', 'exists:master_jenis_kontrak,kd_jenis_kontrak'],
                'tgl_efektif'      => ['required', 'date_format:Y-m-d'],
                'nomor_kontrak'    => ['nullable', 'string', 'max:100'],
                'keterangan'       => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->angkatTetap($kd, $v, $actor),
        );
    }

    public function akhiri(Request $request, string $kdKontrak)
    {
        return $this->execute(
            $request,
            'akhiriKontrak',
            [
                'tgl_selesai'     => ['required', 'date_format:Y-m-d'],
                'sebab_berakhir'  => ['required', 'in:HABIS_MASA,DIPUTUS,MUTASI'],
                'alasan_berakhir' => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->akhiri($kdKontrak, $v, $actor),
        );
    }

    public function batalkan(Request $request, string $kdKontrak)
    {
        return $this->execute(
            $request,
            'batalkanKontrak',
            ['alasan' => ['required', 'string', 'min:5', 'max:500']],
            $this->pesan(),
            fn($v, $actor) => $this->service->batalkan($kdKontrak, $v['alasan'], $actor),
        );
    }
}
