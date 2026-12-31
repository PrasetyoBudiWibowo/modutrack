<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanQueryService;
use App\Service\KaryawanService;
use Illuminate\Http\Request;

class KaryawanController extends Controller
{
    use RespondsWithService;

    public function __construct(
        protected KaryawanService $service,
        protected KaryawanQueryService $query,
    ) {}

    private function aturanForm(bool $baru): array
    {
        $wajib = $baru ? 'required' : 'sometimes';

        return [
            'nomor_induk'             => [$wajib, 'string', 'max:40', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'nama_lengkap'            => [$wajib, 'string', 'max:150'],
            'nama_panggilan'          => ['nullable', 'string', 'max:60'],
            'gelar_depan'             => ['nullable', 'string', 'max:30'],
            'gelar_belakang'          => ['nullable', 'string', 'max:30'],
            'no_hp'                   => ['nullable', 'string', 'max:25'],
            'tgl_masuk_pertama'       => ['nullable', 'date_format:Y-m-d'],
            'keterangan'              => ['nullable', 'string', 'max:500'],

            // profil dan identitas hanya dipakai saat membuat karyawan baru
            'jenis_kelamin'           => ['nullable', 'in:L,P'],
            'tempat_lahir'            => ['nullable', 'string', 'max:100'],
            'tgl_lahir'               => ['nullable', 'date_format:Y-m-d'],
            'agama'                   => ['nullable', 'string', 'max:30'],
            'status_pernikahan'       => ['nullable', 'string', 'max:30'],
            'golongan_darah'          => ['nullable', 'in:A,B,AB,O'],
            'kewarganegaraan'         => ['nullable', 'string', 'max:50'],
            'email_pribadi'           => ['nullable', 'email', 'max:150'],
            'no_ktp'                  => ['nullable', 'string', 'max:30'],
            'no_kk'                   => ['nullable', 'string', 'max:30'],
            'no_npwp'                 => ['nullable', 'string', 'max:30'],
            'no_bpjs_kesehatan'       => ['nullable', 'string', 'max:30'],
            'no_bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],
            'no_paspor'               => ['nullable', 'string', 'max:20'],
            'masa_berlaku_paspor'     => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    private function pesanForm(): array
    {
        return [
            'nomor_induk.required'  => 'Nomor induk tidak boleh kosong',
            'nomor_induk.regex'     => 'Nomor induk hanya boleh huruf, angka, titik, garis miring, dan strip',
            'nama_lengkap.required' => 'Nama lengkap tidak boleh kosong',
            'date_format'           => 'Format tanggal harus TTTT-BB-HH',
            'email_pribadi.email'   => 'Format email tidak valid',
            'jenis_kelamin.in'      => 'Jenis kelamin harus L atau P',
            'golongan_darah.in'     => 'Golongan darah harus A, B, AB, atau O',
            'nama_lengkap.string' => 'Nama lengkap tidak boleh kosong',
            'nomor_induk.string'  => 'Nomor induk tidak boleh kosong',
        ];
    }

    public function index(Request $request)
    {
        return $this->execute(
            $request,
            'daftarKaryawan',
            [
                'q'                      => ['nullable', 'string', 'max:100'],
                'kd_perusahaan'          => ['nullable', 'string', 'max:50'],
                'status_kerja'           => ['nullable', 'in:AKTIF,CUTI_PANJANG,SKORSING,KELUAR'],
                'kd_jenis_kontrak'       => ['nullable', 'string', 'max:50'],
                'kontrak_berakhir_dalam' => ['nullable', 'integer', 'min:1', 'max:365'],
                'page'                   => ['nullable', 'integer', 'min:1'],
                'per_page'               => ['nullable', 'integer', 'min:1', 'max:100'],
            ],
            [],
            fn($v) => ['status' => true, 'message' => 'Data karyawan berhasil diambil', 'data' => $this->query->daftar($v)],
        );
    }

    public function show(Request $request, string $kd)
    {
        return $this->execute($request, 'detailKaryawan', [], [], function () use ($kd) {
            $data = $this->query->detail($kd);

            return $data === null
                ? ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan']
                : ['status' => true, 'message' => 'Data karyawan berhasil diambil', 'data' => $data];
        });
    }

    public function riwayatPerubahan(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'riwayatPerubahanKaryawan',
            [
                'bagian'   => ['nullable', 'in:KARYAWAN,PROFIL,IDENTITAS,ALAMAT,KELUARGA,REKENING,PENDIDIKAN,PENGALAMAN,DOKUMEN,KONTRAK,PENEMPATAN,ATASAN,STATUS_KERJA,AKUN'],
                'page'     => ['nullable', 'integer', 'min:1'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ],
            [],
            fn($v) => [
                'status'  => true,
                'message' => 'Riwayat berhasil diambil',
                'data'    => $this->query->riwayatPerubahan($kd, $v['bagian'] ?? null, (int) ($v['page'] ?? 1), (int) ($v['per_page'] ?? 50)),
            ],
        );
    }

    public function opsi(Request $request)
    {
        return $this->execute($request, 'opsiKaryawan', [], [], fn() => [
            'status' => true,
            'message' => 'Pilihan berhasil diambil',
            'data' => $this->query->opsi(),
        ]);
    }

    public function opsiStruktur(Request $request)
    {
        return $this->execute(
            $request,
            'opsiStrukturKaryawan',
            ['kd_perusahaan' => ['required', 'string', 'exists:master_perusahaan,kd_perusahaan']],
            ['kd_perusahaan.required' => 'Perusahaan harus dipilih', 'kd_perusahaan.exists' => 'Perusahaan tidak ditemukan'],
            fn($v) => ['status' => true, 'message' => 'Pilihan berhasil diambil', 'data' => $this->query->opsiStruktur($v['kd_perusahaan'])],
        );
    }

    public function store(Request $request)
    {
        return $this->execute(
            $request,
            'buatKaryawan',
            $this->aturanForm(true),
            $this->pesanForm(),
            fn($v, $actor) => $this->service->buat($v, $actor),
        );
    }

    public function update(Request $request, string $kd)
    {
        $aturan = array_intersect_key($this->aturanForm(false), array_flip([
            'nomor_induk',
            'nama_lengkap',
            'nama_panggilan',
            'gelar_depan',
            'gelar_belakang',
            'no_hp',
            'tgl_masuk_pertama',
            'keterangan',
        ]));

        return $this->execute(
            $request,
            'ubahKaryawan',
            $aturan,
            $this->pesanForm(),
            fn($v, $actor) => $this->service->ubahDataUmum($kd, $v, $actor),
        );
    }
}
