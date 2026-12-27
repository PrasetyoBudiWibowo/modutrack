<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanStatusKerjaService;
use Illuminate\Http\Request;

class KaryawanStatusKerjaController extends Controller
{
    use RespondsWithService;

    public function __construct(protected KaryawanStatusKerjaService $service) {}

    private function pesan(): array
    {
        return [
            'date_format'                => 'Format tanggal harus TTTT-BB-HH',
            'status_kerja.required'      => 'Status kerja harus dipilih',
            'status_kerja.in'            => 'Status kerja tidak valid',
            'tgl_mulai.required'         => 'Tanggal mulai wajib diisi',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai',
            'tgl_hari_terakhir.required' => 'Hari terakhir bekerja wajib diisi',
            'kd_alasan_keluar.required'  => 'Alasan keluar harus dipilih',
            'kd_alasan_keluar.exists'    => 'Alasan keluar tidak ditemukan',
            'alasan.required'            => 'Alasan wajib diisi',
            'alasan.min'                 => 'Alasan minimal 5 karakter',
        ];
    }

    public function index(Request $request, string $kd)
    {
        return $this->execute($request, 'riwayatStatusKerja', [], [], fn() => [
            'status' => true,
            'message' => 'Riwayat status kerja berhasil diambil',
            'data' => $this->service->riwayat($kd),
        ]);
    }

    public function ubah(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'ubahStatusKerja',
            [
                'status_kerja' => ['required', 'in:AKTIF,CUTI_PANJANG,SKORSING'],
                'tgl_mulai'    => ['required', 'date_format:Y-m-d'],
                'tgl_selesai'  => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tgl_mulai'],
                'nomor_surat'  => ['nullable', 'string', 'max:100'],
                'catatan'      => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->ubah($kd, $v, $actor),
        );
    }

    public function keluar(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'karyawanKeluar',
            [
                'tgl_hari_terakhir' => ['required', 'date_format:Y-m-d'],
                'kd_alasan_keluar'  => ['required', 'string', 'exists:master_alasan_keluar,kd_alasan_keluar'],
                'nomor_surat'       => ['nullable', 'string', 'max:100'],
                'catatan'           => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->keluar($kd, $v, $actor),
        );
    }

    public function batalkan(Request $request, string $kdStatus)
    {
        return $this->execute(
            $request,
            'batalkanStatusKerja',
            ['alasan' => ['required', 'string', 'min:5', 'max:500']],
            $this->pesan(),
            fn($v, $actor) => $this->service->batalkan($kdStatus, $v['alasan'], $actor),
        );
    }
}
