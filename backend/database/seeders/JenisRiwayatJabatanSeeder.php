<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisRiwayatJabatanSeeder extends Seeder
{
    private const JENIS = [
        ['kd' => 'JRJB-SISTEM-0001', 'kode' => 'DIBUAT',          'nama' => 'Dibuat',             'keterangan' => 'Jabatan pertama kali dibuat'],
        ['kd' => 'JRJB-SISTEM-0002', 'kode' => 'UBAH_NAMA',       'nama' => 'Ubah nama',          'keterangan' => 'Nama jabatan berubah'],
        ['kd' => 'JRJB-SISTEM-0003', 'kode' => 'UBAH_KODE',       'nama' => 'Ubah kode',          'keterangan' => 'Kode jabatan berubah'],
        ['kd' => 'JRJB-SISTEM-0004', 'kode' => 'UBAH_KETERANGAN', 'nama' => 'Ubah keterangan',    'keterangan' => 'Keterangan jabatan berubah'],
        ['kd' => 'JRJB-SISTEM-0005', 'kode' => 'UBAH_LEVEL',      'nama' => 'Ubah level',         'keterangan' => 'Level jabatan berubah'],
        ['kd' => 'JRJB-SISTEM-0006', 'kode' => 'PINDAH_INDUK',    'nama' => 'Pindah atasan',      'keterangan' => 'Jabatan dipindahkan ke bawah atasan yang lain'],
        ['kd' => 'JRJB-SISTEM-0007', 'kode' => 'NONAKTIF',        'nama' => 'Dinonaktifkan',      'keterangan' => 'Jabatan dinonaktifkan'],
        ['kd' => 'JRJB-SISTEM-0008', 'kode' => 'AKTIFKAN',        'nama' => 'Diaktifkan kembali', 'keterangan' => 'Jabatan diaktifkan kembali'],
        ['kd' => 'JRJB-SISTEM-0009', 'kode' => 'UBAH_DEPARTEMEN', 'nama' => 'Ubah departemen',    'keterangan' => 'Departemen tempat jabatan berada berubah'],
        ['kd' => 'JRJB-SISTEM-0010', 'kode' => 'UBAH_DIVISI',      'nama' => 'Ubah divisi',        'keterangan' => 'Divisi tempat jabatan berada berubah'],
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::JENIS as $j) {
            $sudahAda = DB::table('master_jenis_riwayat_jabatan')
                ->whereRaw('LOWER(kode) = ?', [strtolower($j['kode'])])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            DB::table('master_jenis_riwayat_jabatan')->insert([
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
