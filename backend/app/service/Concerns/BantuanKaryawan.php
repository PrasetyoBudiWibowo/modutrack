<?php

namespace App\Service\Concerns;

use App\Models\MasterJenisRiwayatKaryawan;
use App\Models\MasterKaryawan;
use App\Models\RiwayatKaryawan;

/**
 * Bantuan bersama service karyawan. Kelas pemakai juga harus memakai
 * RunsInTransaction dan GeneratesAuditData (method di bawah berasal dari keduanya).
 *
 * @method void   pastikan(mixed $kondisi, string $pesan, int $kode = 422)
 * @method string nextCode(string $model, string $column, string $prefix)
 * @method array  auditFieldsBaru(string $userName)
 * @method array  deviceFields()
 */
trait BantuanKaryawan
{

    protected function ambilKaryawanTerkunci(string $kdKaryawan): MasterKaryawan
    {
        $karyawan = MasterKaryawan::lockForUpdate()->find($kdKaryawan);

        $this->pastikan($karyawan && $karyawan->status === 'AKTIF', 'Karyawan tidak ditemukan atau tidak aktif', 404);

        return $karyawan;
    }

    protected function catatRiwayatKaryawan(
        string $kdKaryawan,
        string $kodeJenis,
        string $bagian,
        ?string $kdRujukan,
        ?array $lama,
        ?array $baru,
        string $tglBerlaku,
        ?string $alasan,
        $actor,
    ): void {
        $jenis = MasterJenisRiwayatKaryawan::whereRaw('LOWER(kode) = ?', [strtolower($kodeJenis)])
            ->where('status', 'AKTIF')
            ->first();

        $this->pastikan(
            $jenis,
            "Jenis riwayat bawaan \"$kodeJenis\" belum tersedia. Jalankan seeder JenisRiwayatKaryawanSeeder",
            500,
        );

        RiwayatKaryawan::create([
            'kd_riwayat_karyawan' => $this->nextCode(RiwayatKaryawan::class, 'kd_riwayat_karyawan', 'RWK'),
            'kd_karyawan'         => $kdKaryawan,
            'kd_jenis_riwayat'    => $jenis->kd_jenis_riwayat,
            'bagian'              => $bagian,
            'kd_rujukan'          => $kdRujukan,
            'nilai_lama'          => $lama,
            'nilai_baru'          => $baru,
            'tgl_berlaku'         => $tglBerlaku,
            'alasan'              => $alasan,
        ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
    }

    /** Menyamarkan nilai sensitif untuk catatan riwayat: semua karakter jadi *, kecuali 4 terakhir. */
    protected function samarkan(?string $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $panjang = mb_strlen($nilai);

        return $panjang <= 4
            ? str_repeat('*', $panjang)
            : str_repeat('*', $panjang - 4) . mb_substr($nilai, -4);
    }

    /** Hanya kolom yang berubah. Hasil: [nilaiLama, nilaiBaru], atau null bila tidak ada yang berubah. */
    protected function selisihNilai(array $lama, array $baru, array $kolom): ?array
    {
        $a = [];
        $b = [];

        foreach ($kolom as $k) {
            $x = $lama[$k] ?? null;
            $y = $baru[$k] ?? null;

            if ($x !== $y) {
                $a[$k] = $x;
                $b[$k] = $y;
            }
        }

        return $a ? [$a, $b] : null;
    }
}
