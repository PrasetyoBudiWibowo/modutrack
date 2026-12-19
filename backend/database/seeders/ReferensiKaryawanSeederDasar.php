<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

abstract class ReferensiKaryawanSeederDasar extends Seeder
{
    /**
     * @param string $tabel     nama tabel referensi
     * @param string $kolomKode nama kolom primary key (mis. kd_jenis_kontrak)
     * @param array  $data      daftar baris; kunci 'kd' menjadi primary key, kunci lain = nama kolom
     */
    protected function isiReferensi(string $tabel, string $kolomKode, array $data): void
    {
        $now = now();

        foreach ($data as $baris) {
            $kd = $baris['kd'];
            unset($baris['kd']);

            $sudahAda = DB::table($tabel)
                ->whereRaw('LOWER(kode) = ?', [strtolower($baris['kode'])])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table($tabel)->insert(array_merge(
                [$kolomKode => $kd],
                $baris,
                [
                    'status'      => 'AKTIF',
                    'tgl_input'   => $now->toDateString(),
                    'waktu_input' => $now->format('H:i:s'),
                    'user_input'  => 'SYSTEM',
                ]
            ));
        }
    }
}
