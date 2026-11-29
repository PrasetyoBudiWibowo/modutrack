<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisRiwayatDepartemenSeeder extends Seeder
{
    private const JENIS = [
        ['kd' => 'JRDP-SISTEM-0001', 'kode' => 'DIBUAT',           'nama' => 'Dibuat',             'keterangan' => 'Departemen pertama kali dibuat'],
        ['kd' => 'JRDP-SISTEM-0002', 'kode' => 'UBAH_NAMA',        'nama' => 'Ubah nama',          'keterangan' => 'Nama departemen berubah'],
        ['kd' => 'JRDP-SISTEM-0003', 'kode' => 'UBAH_KODE',        'nama' => 'Ubah kode',          'keterangan' => 'Kode departemen berubah'],
        ['kd' => 'JRDP-SISTEM-0004', 'kode' => 'UBAH_KETERANGAN',  'nama' => 'Ubah keterangan',    'keterangan' => 'Keterangan departemen berubah'],
        ['kd' => 'JRDP-SISTEM-0005', 'kode' => 'PINDAH_INDUK',     'nama' => 'Pindah induk',       'keterangan' => 'Departemen dipindahkan ke bawah induk yang lain'],
        ['kd' => 'JRDP-SISTEM-0006', 'kode' => 'PINDAH_DIVISI',    'nama' => 'Pindah divisi',      'keterangan' => 'Departemen dipindahkan ke divisi yang lain'],
        ['kd' => 'JRDP-SISTEM-0007', 'kode' => 'NONAKTIF',         'nama' => 'Dinonaktifkan',      'keterangan' => 'Departemen dinonaktifkan'],
        ['kd' => 'JRDP-SISTEM-0008', 'kode' => 'AKTIFKAN',         'nama' => 'Diaktifkan kembali', 'keterangan' => 'Departemen diaktifkan kembali'],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::JENIS as $j) {
            $sudahAda = DB::table('master_jenis_riwayat_departemen')
                ->whereRaw('LOWER(kode) = ?', [strtolower($j['kode'])])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('master_jenis_riwayat_departemen')->insert([
                'kd_jenis_riwayat' => $j['kd'],
                'kode'             => $j['kode'],
                'nama'             => $j['nama'],
                'keterangan'       => $j['keterangan'],
                'otomatis'         => 'YA',
                'status'           => 'AKTIF',
                'tgl_input'        => $now->toDateString(),
                'waktu_input'      => $now->format('H:i:s'),
                'user_input'       => 'SYSTEM',
            ]);
        }
    }
}
