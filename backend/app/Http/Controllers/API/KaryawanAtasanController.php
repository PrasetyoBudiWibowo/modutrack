<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Models\KaryawanAtasan;
use App\Models\MasterKaryawan;
use App\Service\KaryawanAtasanService;
use App\Service\KaryawanQueryService;
use Illuminate\Http\Request;

class KaryawanAtasanController extends Controller
{
    use RespondsWithService;

    public function __construct(
        protected KaryawanAtasanService $service,
        protected KaryawanQueryService $query,
    ) {}

    private function pesan(): array
    {
        return [
            'date_format'          => 'Format tanggal harus TTTT-BB-HH',
            'kd_atasan.required'   => 'Atasan harus dipilih',
            'kd_atasan.exists'     => 'Atasan tidak ditemukan',
            'tgl_mulai.required'   => 'Tanggal mulai wajib diisi',
            'tgl_selesai.required' => 'Tanggal selesai wajib diisi',
            'alasan.required'      => 'Alasan wajib diisi',
            'alasan.min'           => 'Alasan minimal 5 karakter',
            'cari.required'        => 'Ketik nama atau nomor induk untuk mencari',
            'cari.min'             => 'Ketik minimal 2 huruf',
        ];
    }

    public function index(Request $request, string $kd)
    {
        return $this->execute($request, 'riwayatAtasan', [], [], fn() => [
            'status'  => true,
            'message' => 'Riwayat atasan berhasil diambil',
            'data'    => KaryawanAtasan::with('atasan:kd_karyawan,nomor_induk,nama_lengkap')
                ->where('kd_karyawan', $kd)
                ->orderByDesc('tgl_mulai')
                ->get(),
        ]);
    }

    public function usulan(Request $request, string $kd)
    {
        return $this->execute($request, 'usulanAtasan', [], [], fn() => MasterKaryawan::whereKey($kd)->exists()
            ? $this->service->usulan($kd) + ['message' => 'Usulan atasan berhasil diambil']
            : ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan']);
    }

    public function cari(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'cariAtasan',
            ['cari' => ['required', 'string', 'min:2', 'max:100']],
            $this->pesan(),
            fn($v) => ['status' => true, 'message' => 'Pencarian berhasil', 'data' => $this->query->opsiAtasan($kd, $v['cari'])],
        );
    }

    public function store(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'tetapkanAtasan',
            [
                'kd_atasan' => ['required', 'string', 'exists:master_karyawan,kd_karyawan'],
                'tgl_mulai' => ['required', 'date_format:Y-m-d'],
                'sumber'    => ['nullable', 'in:USULAN_POHON,MANUAL'],
                'alasan'    => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->tetapkan($kd, $v, $actor),
        );
    }

    public function tutup(Request $request, string $kdAtasan)
    {
        return $this->execute(
            $request,
            'tutupAtasan',
            [
                'tgl_selesai' => ['required', 'date_format:Y-m-d'],
                'alasan'      => ['nullable', 'string', 'max:500'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->service->tutup($kdAtasan, $v['tgl_selesai'], $v['alasan'] ?? null, $actor),
        );
    }

    public function batalkan(Request $request, string $kdAtasan)
    {
        return $this->execute(
            $request,
            'batalkanAtasan',
            ['alasan' => ['required', 'string', 'min:5', 'max:500']],
            $this->pesan(),
            fn($v, $actor) => $this->service->batalkan($kdAtasan, $v['alasan'], $actor),
        );
    }
}
