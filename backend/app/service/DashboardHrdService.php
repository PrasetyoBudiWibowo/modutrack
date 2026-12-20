<?php

namespace App\Service;

use App\Service\Concerns\PeriodeKaryawan;
use Illuminate\Support\Facades\DB;

class DashboardHrdService
{
    use PeriodeKaryawan;

    private const BATAS_DIVISI     = 10;
    private const HARI_KONTRAK     = 60;
    private const BARIS_KONTRAK    = 10;

    private const NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** @return array{0:string,1:array} potongan WHERE dan isian parameternya */
    private function syarat(?string $kdPerusahaan): array
    {
        $sql   = "k.status = 'AKTIF' AND COALESCE(k.status_kerja, '') <> 'KELUAR'";
        $isian = [];

        if ($kdPerusahaan) {
            $sql    .= ' AND k.kd_perusahaan = ?';
            $isian[] = $kdPerusahaan;
        }

        return [$sql, $isian];
    }

    private function baris(string $sql, array $isian = []): array
    {
        return array_map(fn($r) => (array) $r, DB::select($sql, $isian));
    }

    public function ringkasan(?string $kdPerusahaan): array
    {
        [$w, $b] = $this->syarat($kdPerusahaan);

        $total = (int) ($this->baris("SELECT COUNT(*) AS n FROM master_karyawan k WHERE $w", $b)[0]['n'] ?? 0);

        $perusahaan = array_map(fn($r) => [
            'kd_perusahaan' => $r['kd_perusahaan'],
            'nama'          => $r['nama'] ?? 'Tanpa penempatan',
            'singkatan'     => $r['singkatan'] ?? null,
            'jumlah'        => (int) $r['n'],
        ], $this->baris(
            "SELECT k.kd_perusahaan, p.nama, p.singkatan, COUNT(*) AS n
                FROM master_karyawan k
                LEFT JOIN master_perusahaan p ON p.kd_perusahaan = k.kd_perusahaan
                WHERE $w
                GROUP BY k.kd_perusahaan, p.nama, p.singkatan
                ORDER BY n DESC, p.nama",
            $b,
        ));

        // Jenis kelamin
        $kelamin = ['L' => 0, 'P' => 0, '' => 0];
        foreach (
            $this->baris(
                "SELECT pr.jenis_kelamin AS kode, COUNT(*) AS n
                FROM master_karyawan k
                LEFT JOIN karyawan_profil pr ON pr.kd_karyawan = k.kd_karyawan
                WHERE $w
                GROUP BY pr.jenis_kelamin",
                $b,
            ) as $r
        ) {
            $kelamin[$r['kode'] ?? ''] = (int) $r['n'];
        }

        $jenisKelamin = [
            ['kode' => 'L', 'nama' => 'Laki-laki', 'jumlah' => $kelamin['L']],
            ['kode' => 'P', 'nama' => 'Perempuan', 'jumlah' => $kelamin['P']],
        ];
        if ($kelamin[''] > 0) {
            $jenisKelamin[] = ['kode' => '-', 'nama' => 'Belum diisi', 'jumlah' => $kelamin['']];
        }

        $divisi = [];
        $lain   = 0;
        $tanpa  = 0;
        foreach (
            $this->baris(
                "SELECT k.kd_divisi, dv.nama_divisi AS nama, pd.singkatan, COUNT(*) AS n
                FROM master_karyawan k
                LEFT JOIN master_divisi dv ON dv.kd_divisi = k.kd_divisi
                LEFT JOIN master_perusahaan pd ON pd.kd_perusahaan = dv.kd_perusahaan
                WHERE $w
                GROUP BY k.kd_divisi, dv.nama_divisi, pd.singkatan
                ORDER BY n DESC, dv.nama_divisi",
                $b,
            ) as $r
        ) {
            if ($r['kd_divisi'] === null) {
                $tanpa += (int) $r['n'];
            } elseif (count($divisi) < self::BATAS_DIVISI) {
                $divisi[] = [
                    'kd_divisi' => $r['kd_divisi'],
                    // tanpa filter perusahaan, divisi bernama sama di beberapa PT dibedakan dengan singkatan PT
                    'nama'      => $r['nama'] . (!$kdPerusahaan && $r['singkatan'] ? ' (' . $r['singkatan'] . ')' : ''),
                    'jumlah'    => (int) $r['n'],
                ];
            } else {
                $lain += (int) $r['n'];
            }
        }
        if ($lain > 0) {
            $divisi[] = ['kd_divisi' => null, 'nama' => 'Divisi lainnya', 'jumlah' => $lain];
        }
        if ($tanpa > 0) {
            $divisi[] = ['kd_divisi' => null, 'nama' => 'Tanpa divisi', 'jumlah' => $tanpa];
        }

        $jenisKontrak = array_map(fn($r) => [
            'kode'   => $r['kode'],
            'nama'   => $r['nama'] ?? 'Belum ada kontrak',
            'jumlah' => (int) $r['n'],
        ], $this->baris(
            "SELECT jk.kode, jk.nama, COUNT(*) AS n
                FROM master_karyawan k
                LEFT JOIN master_jenis_kontrak jk ON jk.kd_jenis_kontrak = k.kd_jenis_kontrak
                WHERE $w
                GROUP BY jk.kode, jk.nama
                ORDER BY n DESC, jk.nama",
            $b,
        ));

        // Kontrak yang sudah atau segera berakhir (yang sudah lewat tampil lebih dulu karena paling perlu tindakan)
        $hariIni = $this->hariIni();
        $batas   = $this->geser($hariIni, self::HARI_KONTRAK);

        $sebab = "$w AND k.tgl_akhir_kontrak IS NOT NULL AND k.tgl_akhir_kontrak <= ?";
        $bb    = array_merge($b, [$batas]);

        $jumlahKontrak = (int) ($this->baris("SELECT COUNT(*) AS n FROM master_karyawan k WHERE $sebab", $bb)[0]['n'] ?? 0);

        $kontrak = array_map(function ($r) use ($hariIni) {
            $sisa = (int) (new \DateTimeImmutable($hariIni))->diff(new \DateTimeImmutable($r['tgl_akhir_kontrak']))->format('%r%a');

            return [
                'kd_karyawan'       => $r['kd_karyawan'],
                'nomor_induk'       => $r['nomor_induk'],
                'nama_lengkap'      => $r['nama_lengkap'],
                'perusahaan'        => $r['singkatan'] ?? $r['perusahaan'],
                'jenis_kontrak'     => $r['jenis_kontrak'],
                'tgl_akhir_kontrak' => $r['tgl_akhir_kontrak'],
                'sisa_hari'         => $sisa,
            ];
        }, $this->baris(
            "SELECT k.kd_karyawan, k.nomor_induk, k.nama_lengkap, p.nama AS perusahaan, p.singkatan,
                    jk.nama AS jenis_kontrak, k.tgl_akhir_kontrak
                FROM master_karyawan k
                LEFT JOIN master_perusahaan p ON p.kd_perusahaan = k.kd_perusahaan
                LEFT JOIN master_jenis_kontrak jk ON jk.kd_jenis_kontrak = k.kd_jenis_kontrak
                WHERE $sebab
                ORDER BY k.tgl_akhir_kontrak ASC, k.nama_lengkap
                LIMIT " . self::BARIS_KONTRAK,
            $bb,
        ));

        $opsiPerusahaan = $this->baris(
            "SELECT kd_perusahaan, nama, singkatan FROM master_perusahaan WHERE status = 'AKTIF' ORDER BY nama",
        );

        return [
            'total'           => $total,
            'per_perusahaan'  => $perusahaan,
            'jenis_kelamin'   => $jenisKelamin,
            'per_divisi'      => $divisi,
            'jenis_kontrak'   => $jenisKontrak,
            'kontrak_berakhir' => [
                'hari'   => self::HARI_KONTRAK,
                'jumlah' => $jumlahKontrak,
                'daftar' => $kontrak,
            ],
            'opsi_perusahaan' => $opsiPerusahaan,
        ];
    }

    public function masuk(?string $kdPerusahaan, ?int $tahun): array
    {
        [$w, $b] = $this->syarat($kdPerusahaan);

        $tahunIni = (int) substr($this->hariIni(), 0, 4);
        $tahun  ??= $tahunIni;

        $perBulan = array_fill(1, 12, 0);
        foreach (
            $this->baris(
                "SELECT EXTRACT(MONTH FROM k.tgl_masuk_pertama)::int AS bulan, COUNT(*) AS n
                FROM master_karyawan k
                WHERE $w AND k.tgl_masuk_pertama >= ? AND k.tgl_masuk_pertama < ?
                GROUP BY 1",
                array_merge($b, [sprintf('%04d-01-01', $tahun), sprintf('%04d-01-01', $tahun + 1)]),
            ) as $r
        ) {
            $perBulan[(int) $r['bulan']] = (int) $r['n'];
        }

        [$wSemua] = $this->syarat(null);
        $awal = (int) ($this->baris(
            "SELECT MIN(EXTRACT(YEAR FROM k.tgl_masuk_pertama))::int AS t FROM master_karyawan k WHERE $wSemua",
        )[0]['t'] ?? $tahunIni);
        $awal = max(min($awal ?: $tahunIni, $tahun, $tahunIni), 1980);

        $tersedia = range(max($tahunIni, $tahun), $awal);

        $bulan = [];
        foreach ($perBulan as $nomor => $jumlah) {
            $bulan[] = ['bulan' => $nomor, 'nama' => self::NAMA_BULAN[$nomor - 1], 'jumlah' => $jumlah];
        }

        return [
            'tahun'          => $tahun,
            'tahun_tersedia' => $tersedia,
            'total'          => array_sum($perBulan),
            'bulan'          => $bulan,
        ];
    }
}
