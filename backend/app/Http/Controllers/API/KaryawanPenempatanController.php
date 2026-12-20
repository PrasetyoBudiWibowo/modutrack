<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanPenempatanService;
use Illuminate\Http\Request;

class KaryawanPenempatanController extends Controller
{
    use RespondsWithService;

    public function __construct(protected KaryawanPenempatanService $service) {}

    private function aturanPenempatan(string $awalan = '', bool $denganSifat = false): array
    {
        $a = [
            'kd_perusahaan'       => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
            'kd_divisi'           => ['nullable', 'string', 'exists:master_divisi,kd_divisi'],
            'kd_departemen'       => ['nullable', 'string', 'exists:master_departemen,kd_departemen'],
            'kd_jabatan'          => ['required', 'string', 'exists:master_jabatan,kd_jabatan'],
            'kd_jenis_penempatan' => ['required', 'string', 'exists:master_jenis_penempatan,kd_jenis_penempatan'],
            'nomor_sk'            => ['nullable', 'string', 'max:100'],
            'tgl_sk'              => ['nullable', 'date_format:Y-m-d'],
            'alasan'              => ['nullable', 'string', 'max:500'],
        ];

        if ($denganSifat) {
            $a['sifat']       = ['nullable', 'in:UTAMA,TAMBAHAN'];
            $a['tgl_mulai']   = ['required', 'date_format:Y-m-d'];
            $a['tgl_selesai'] = ['nullable', 'date_format:Y-m-d'];
        }

        $hasil = [];
        foreach ($a as $k => $v) {
            $hasil[$awalan . $k] = $v;
        }

        return $hasil;
    }

    private function pesan(): array
    {
        return [
            'date_format'                             => 'Format tanggal harus TTTT-BB-HH',
            'penempatan.kd_perusahaan.required'       => 'Perusahaan penempatan harus dipilih',
            'penempatan.kd_jabatan.required'          => 'Jabatan harus dipilih',
            'penempatan.kd_jenis_penempatan.required' => 'Jenis penempatan harus dipilih',
            'kontrak.kd_perusahaan.required'          => 'Perusahaan kontrak harus dipilih',
            'kontrak.kd_jenis_kontrak.required'       => 'Jenis kontrak harus dipilih',
            'kd_perusahaan.required'                  => 'Perusahaan harus dipilih',
            'kd_jabatan.required'                     => 'Jabatan harus dipilih',
            'kd_jenis_penempatan.required'            => 'Jenis penempatan harus dipilih',
            'tgl_mulai.required'                      => 'Tanggal mulai wajib diisi',
            'tgl_selesai.required'                    => 'Tanggal selesai wajib diisi',
            'tgl_efektif.required'                    => 'Tanggal efektif wajib diisi',
            'alasan.min'                              => 'Alasan minimal 5 karakter',
            'alasan.required'                         => 'Alasan wajib diisi',
        ];
    }

    public function index(Request $request, string $kd)
    {
        return $this->execute($request, 'riwayatPenempatan', [], [], fn() => [
            'status' => true,
            'message' => 'Riwayat penempatan berhasil diambil',
            'data' => $this->service->riwayat($kd),
        ]);
    }

    public function store(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'tempatkanKaryawan',
            $this->aturanPenempatan('', true),
            $this->pesan(),
            fn($v, $actor) => $this->service->tempatkan($kd, $v, $actor),
        );
    }

    public function mutasi(Request $request, string $kd)
    {
        $aturan = $this->aturanPenempatan('', true);
        unset($aturan['sifat']);

        return $this->execute(
            $request,
            'mutasiKaryawan',
            $aturan,
            $this->pesan(),
            fn($v, $actor) => $this->service->mutasi($kd, $v, $actor),
        );
    }

    public function pindahPerusahaan(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'pindahPerusahaan',
            [
                'tgl_efektif' => ['required', 'date_format:Y-m-d'],

                'kontrak'                  => ['required', 'array'],
                'kontrak.kd_perusahaan'    => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan'],
                'kontrak.kd_jenis_kontrak' => ['required', 'string', 'exists:master_jenis_kontrak,kd_jenis_kontrak'],
                'kontrak.nomor_kontrak'    => ['nullable', 'string', 'max:100'],
                'kontrak.tgl_selesai'      => ['nullable', 'date_format:Y-m-d'],
                'kontrak.keterangan'       => ['nullable', 'string', 'max:500'],

                'penempatan' => ['required', 'array'],
            ] + $this->aturanPenempatan('penempatan.'),
            $this->pesan(),
            fn($v, $actor) => $this->service->pindahPerusahaan($kd, $v, $actor),
        );
    }

    public function tutup(Request $request, string $kdPenempatan)
    {
        return $this->execute(
            $request,
            'tutupPenempatan',
            [
                'tgl_selesai' => ['required', 'date_format:Y-m-d'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->tutup($kdPenempatan, $v['tgl_selesai'], $v['alasan'] ?? null, $actor),
        );
    }

    public function batalkan(Request $request, string $kdPenempatan)
    {
        return $this->execute(
            $request,
            'batalkanPenempatan',
            ['alasan' => ['required', 'string', 'min:5', 'max:500']],
            $this->pesan(),
            fn($v, $actor) => $this->service->batalkan($kdPenempatan, $v['alasan'], $actor),
        );
    }
}
