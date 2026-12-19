<?php

namespace Database\Seeders;

class BankSeeder extends ReferensiKaryawanSeederDasar
{

    private const DATA = [
        ['kd' => 'BNK-SISTEM-0001', 'kode' => 'BCA',        'nama' => 'Bank Central Asia (BCA)',      'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0002', 'kode' => 'BRI',        'nama' => 'Bank Rakyat Indonesia (BRI)',  'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0003', 'kode' => 'BNI',        'nama' => 'Bank Negara Indonesia (BNI)',  'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0004', 'kode' => 'MANDIRI',    'nama' => 'Bank Mandiri',                 'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0005', 'kode' => 'BTN',        'nama' => 'Bank Tabungan Negara (BTN)',   'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0006', 'kode' => 'BSI',        'nama' => 'Bank Syariah Indonesia (BSI)', 'keterangan' => null],
        ['kd' => 'BNK-SISTEM-0007', 'kode' => 'CIMB_NIAGA', 'nama' => 'CIMB Niaga',                   'keterangan' => null],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_bank', 'kd_bank', self::DATA);
    }
}
