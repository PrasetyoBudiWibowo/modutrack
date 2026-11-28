<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisRiwayatDivisiSeeder extends Seeder
{
    private const JENIS = [
        ['kd' => 'JRD-SISTEM-0001', 'kode' => 'DIBUAT',           'nama' => 'Dibuat',             'keterangan' => 'Divisi pertama kali dibuat'],
        ['kd' => 'JRD-SISTEM-0002', 'kode' => 'UBAH_NAMA',        'nama' => 'Ubah nama',          'keterangan' => 'Nama divisi berubah'],
        ['kd' => 'JRD-SISTEM-0003', 'kode' => 'UBAH_KODE',        'nama' => 'Ubah kode',          'keterangan' => 'Kode divisi berubah'],
        ['kd' => 'JRD-SISTEM-0004', 'kode' => 'UBAH_KETERANGAN',  'nama' => 'Ubah keterangan',    'keterangan' => 'Keterangan divisi berubah'],
        ['kd' => 'JRD-SISTEM-0005', 'kode' => 'PINDAH_INDUK',     'nama' => 'Pindah induk',       'keterangan' => 'Divisi dipindahkan ke bawah induk yang lain'],
        ['kd' => 'JRD-SISTEM-0006', 'kode' => 'NONAKTIF',         'nama' => 'Dinonaktifkan',      'keterangan' => 'Divisi dinonaktifkan'],
        ['kd' => 'JRD-SISTEM-0007', 'kode' => 'AKTIFKAN',         'nama' => 'Diaktifkan kembali', 'keterangan' => 'Divisi diaktifkan kembali'],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::JENIS as $j) {
            $sudahAda = DB::table('master_jenis_riwayat_divisi')
                ->whereRaw('LOWER(kode) = ?', [strtolower($j['kode'])])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('master_jenis_riwayat_divisi')->insert([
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
