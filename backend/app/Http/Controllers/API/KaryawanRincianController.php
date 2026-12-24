<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespondsWithService;
use App\Http\Controllers\Controller;
use App\Service\KaryawanProfilService;
use App\Service\KaryawanRincianService;
use Illuminate\Http\Request;

/**
 * Data pribadi karyawan: profil, identitas, dan data berulang
 * (alamat, keluarga, rekening, pendidikan, pengalaman).
 */
class KaryawanRincianController extends Controller
{
    use RespondsWithService;

    public function __construct(
        protected KaryawanProfilService $profil,
        protected KaryawanRincianService $rincian,
    ) {}

    private const TANGGAL = ['nullable', 'date_format:Y-m-d'];

    private function pesan(): array
    {
        return [
            'date_format'                    => 'Format tanggal harus TTTT-BB-HH',
            'in'                             => 'Pilihan tidak valid',
            'max'                            => 'Isian terlalu panjang',
            'integer'                        => 'Isian harus berupa angka',
            'between'                        => 'Angka di luar batas yang diizinkan',
            'string'                         => 'Isian tidak valid',
            'email'                          => 'Format email tidak valid',
            'jenis.required'                 => 'Jenis alamat harus dipilih',
            'alamat.required'                => 'Alamat wajib diisi',
            'kd_hubungan.required'           => 'Hubungan keluarga harus dipilih',
            'nama.required'                  => 'Nama wajib diisi',
            'kd_bank.required'               => 'Bank harus dipilih',
            'no_rekening.required'           => 'Nomor rekening wajib diisi',
            'atas_nama.required'             => 'Atas nama wajib diisi',
            'kd_jenjang.required'            => 'Jenjang pendidikan harus dipilih',
            'nama_institusi.required'        => 'Nama institusi wajib diisi',
            'nama_perusahaan.required'       => 'Nama perusahaan wajib diisi',
            'level.required'                 => 'Level wilayah wajib diisi',
            'induk.required_unless'          => 'Pilih wilayah di atasnya terlebih dahulu',
            'alasan.max'                     => 'Alasan maksimal 500 karakter',
        ];
    }

    public function profil(Request $request, string $kd)
    {
        return $this->execute($request, 'profilKaryawan', [], [], function () use ($kd) {
            $data = $this->profil->ambilProfil($kd);

            return $data === null
                ? ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan']
                : ['status' => true, 'message' => 'Profil berhasil diambil', 'data' => $data];
        });
    }

    public function ubahProfil(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'ubahProfilKaryawan',
            [
                'jenis_kelamin'     => ['sometimes', 'nullable', 'in:L,P'],
                'tempat_lahir'      => ['sometimes', 'nullable', 'string', 'max:100'],
                'tgl_lahir'         => ['sometimes', 'nullable', 'date_format:Y-m-d'],
                'agama'             => ['sometimes', 'nullable', 'string', 'max:30'],
                'status_pernikahan' => ['sometimes', 'nullable', 'string', 'max:30'],
                'golongan_darah'    => ['sometimes', 'nullable', 'in:A,B,AB,O'],
                'kewarganegaraan'   => ['sometimes', 'nullable', 'string', 'max:60'],
                'email_pribadi'     => ['sometimes', 'nullable', 'email', 'max:150'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->profil->ubahProfil($kd, $v, $actor),
        );
    }

    public function identitas(Request $request, string $kd)
    {
        return $this->execute($request, 'identitasKaryawan', [], [], function () use ($kd) {
            $data = $this->profil->ambilIdentitas($kd);

            return $data === null
                ? ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan']
                : ['status' => true, 'message' => 'Identitas berhasil diambil', 'data' => $data];
        });
    }

    public function ubahIdentitas(Request $request, string $kd)
    {
        return $this->execute(
            $request,
            'ubahIdentitasKaryawan',
            [
                'no_ktp'                  => ['sometimes', 'nullable', 'string', 'max:30'],
                'no_kk'                   => ['sometimes', 'nullable', 'string', 'max:30'],
                'no_npwp'                 => ['sometimes', 'nullable', 'string', 'max:30'],
                'no_bpjs_kesehatan'       => ['sometimes', 'nullable', 'string', 'max:30'],
                'no_bpjs_ketenagakerjaan' => ['sometimes', 'nullable', 'string', 'max:30'],
                'no_paspor'               => ['sometimes', 'nullable', 'string', 'max:20'],
                'masa_berlaku_paspor'     => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            ],
            $this->pesan(),
            fn($v, $actor) => $this->profil->ubahIdentitas($kd, $v, $actor),
        );
    }

    private function aturan(string $bagian, bool $baru): array
    {
        $w = $baru ? 'required' : 'sometimes';
        $n = ['sometimes', 'nullable'];
        $tahun = array_merge($n, ['integer', 'between:1950,2100']);

        return match ($bagian) {
            'alamat' => ($baru ? ['jenis' => ['required', 'in:KTP,DOMISILI,LAINNYA']] : []) + [
                'alamat'            => [$w, 'string', 'max:500'],
                'rt'                => array_merge($n, ['string', 'max:5']),
                'rw'                => array_merge($n, ['string', 'max:5']),
                'kode_pos'          => array_merge($n, ['string', 'max:10']),
                'kd_provinsi'       => array_merge($n, ['string', 'max:50']),
                'kd_kabupaten_kota' => array_merge($n, ['string', 'max:50']),
                'kd_kecamatan'      => array_merge($n, ['string', 'max:50']),
                'mode_desa'         => array_merge($n, ['in:PILIH,MANUAL']),
                'kd_village'        => array_merge($n, ['string', 'max:50']),
                'nama_desa_manual'  => array_merge($n, ['string', 'max:150']),
            ],
            'keluarga' => [
                'kd_hubungan'         => [$w, 'string', 'max:50'],
                'nama'                => [$w, 'string', 'max:150'],
                'jenis_kelamin'       => array_merge($n, ['in:L,P']),
                'tempat_lahir'        => array_merge($n, ['string', 'max:100']),
                'tgl_lahir'           => array_merge($n, ['date_format:Y-m-d']),
                'kd_pekerjaan'        => array_merge($n, ['string', 'max:50']),
                'no_hp'               => array_merge($n, ['string', 'max:30']),
                'tanggungan'          => array_merge($n, ['in:YA,TIDAK']),
                'kontak_darurat'      => array_merge($n, ['in:YA,TIDAK']),
                'kd_karyawan_terkait' => array_merge($n, ['string', 'max:50']),
            ],
            'rekening' => [
                'kd_bank'     => [$w, 'string', 'max:50'],
                'no_rekening' => [$w, 'string', 'max:40'],
                'atas_nama'   => [$w, 'string', 'max:150'],
                'cabang_bank' => array_merge($n, ['string', 'max:150']),
                'utama'       => array_merge($n, ['in:YA,TIDAK']),
            ],
            'pendidikan' => [
                'kd_jenjang'     => [$w, 'string', 'max:50'],
                'nama_institusi' => [$w, 'string', 'max:200'],
                'jurusan'        => array_merge($n, ['string', 'max:150']),
                'tahun_masuk'    => $tahun,
                'tahun_lulus'    => $tahun,
                'nilai_akhir'    => array_merge($n, ['string', 'max:20']),
                'no_ijazah'      => array_merge($n, ['string', 'max:100']),
            ],
            'pengalaman' => [
                'nama_perusahaan' => [$w, 'string', 'max:200'],
                'jabatan'         => array_merge($n, ['string', 'max:150']),
                'tgl_mulai'       => array_merge($n, ['date_format:Y-m-d']),
                'tgl_selesai'     => array_merge($n, ['date_format:Y-m-d']),
                'alasan_keluar'   => array_merge($n, ['string', 'max:1000']),
                'keterangan'      => array_merge($n, ['string', 'max:1000']),
            ],
        };
    }

    public function index(Request $request, string $kd, string $bagian)
    {
        return $this->execute(
            $request,
            'daftar' . ucfirst($bagian),
            ['semua' => ['nullable', 'boolean']],
            [],
            function ($v) use ($kd, $bagian) {
                $data = $this->rincian->daftar($bagian, $kd, (bool) ($v['semua'] ?? false));

                return $data === null
                    ? ['status' => false, 'code' => 404, 'message' => 'Karyawan tidak ditemukan']
                    : ['status' => true, 'message' => 'Data berhasil diambil', 'data' => $data];
            },
        );
    }

    public function store(Request $request, string $kd, string $bagian)
    {
        return $this->execute(
            $request,
            'tambah' . ucfirst($bagian),
            $this->aturan($bagian, true),
            $this->pesan(),
            fn($v, $actor) => $this->rincian->tambah($bagian, $kd, $v, $actor),
        );
    }

    public function update(Request $request, string $bagian, string $kdBaris)
    {
        return $this->execute(
            $request,
            'ubah' . ucfirst($bagian),
            $this->aturan($bagian, false),
            $this->pesan(),
            fn($v, $actor) => $this->rincian->ubah($bagian, $kdBaris, $v, $actor),
        );
    }

    public function nonaktifkan(Request $request, string $bagian, string $kdBaris)
    {
        return $this->execute(
            $request,
            'hapus' . ucfirst($bagian),
            ['alasan' => ['nullable', 'string', 'max:500']],
            $this->pesan(),
            fn($v, $actor) => $this->rincian->nonaktifkan($bagian, $kdBaris, $v['alasan'] ?? null, $actor),
        );
    }

    public function opsi(Request $request)
    {
        return $this->execute($request, 'opsiDataPribadi', [], [], fn() => [
            'status' => true,
            'message' => 'Pilihan berhasil diambil',
            'data' => $this->rincian->opsi(),
        ]);
    }

    public function opsiWilayah(Request $request)
    {
        return $this->execute(
            $request,
            'opsiWilayahKaryawan',
            [
                'level' => ['required', 'in:provinsi,kota,kecamatan,desa'],
                'induk' => ['required_unless:level,provinsi,kota', 'nullable', 'string', 'max:50'],
            ],
            $this->pesan(),
            fn($v) => [
                'status'  => true,
                'message' => 'Data wilayah berhasil diambil',
                'data'    => $this->rincian->opsiWilayah($v['level'], $v['induk'] ?? null),
            ],
        );
    }
}
