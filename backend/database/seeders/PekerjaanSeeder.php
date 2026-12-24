<?php

namespace Database\Seeders;

class PekerjaanSeeder extends ReferensiKaryawanSeederDasar
{
    private const DATA = [
        ['kd' => 'PKJ-SISTEM-0001', 'kode' => 'BELUM_BEKERJA', 'nama' => 'BELUM / TIDAK BEKERJA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0002', 'kode' => 'IRT', 'nama' => 'MENGURUS RUMAH TANGGA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0003', 'kode' => 'PELAJAR_MAHASISWA', 'nama' => 'PELAJAR / MAHASISWA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0004', 'kode' => 'PENSIUNAN', 'nama' => 'PENSIUNAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0005', 'kode' => 'PNS', 'nama' => 'PEGAWAI NEGERI SIPIL (PNS)', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0006', 'kode' => 'TNI', 'nama' => 'TENTARA NASIONAL INDONESIA (TNI)', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0007', 'kode' => 'POLRI', 'nama' => 'KEPOLISIAN (POLRI)', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0008', 'kode' => 'SWASTA', 'nama' => 'KARYAWAN SWASTA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0009', 'kode' => 'BUMN', 'nama' => 'KARYAWAN BUMN / BUMD', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0010', 'kode' => 'HONORER', 'nama' => 'KARYAWAN HONORER', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0011', 'kode' => 'WIRASWASTA', 'nama' => 'WIRASWASTA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0012', 'kode' => 'PENGUSAHA', 'nama' => 'PENGUSAHA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0013', 'kode' => 'PEDAGANG', 'nama' => 'PEDAGANG', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0014', 'kode' => 'PETANI', 'nama' => 'PETANI / PEKEBUN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0015', 'kode' => 'PETERNAK', 'nama' => 'PETERNAK', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0016', 'kode' => 'NELAYAN', 'nama' => 'NELAYAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0017', 'kode' => 'BURUH_HARIAN', 'nama' => 'BURUH HARIAN LEPAS', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0018', 'kode' => 'BURUH_PABRIK', 'nama' => 'BURUH PABRIK', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0019', 'kode' => 'BURUH_TANI', 'nama' => 'BURUH TANI', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0020', 'kode' => 'ART', 'nama' => 'PEMBANTU RUMAH TANGGA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0021', 'kode' => 'TUKANG', 'nama' => 'TUKANG', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0022', 'kode' => 'SOPIR', 'nama' => 'SOPIR', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0023', 'kode' => 'OJEK_ONLINE', 'nama' => 'PENGEMUDI OJEK / TAKSI ONLINE', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0024', 'kode' => 'GURU', 'nama' => 'GURU', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0025', 'kode' => 'DOSEN', 'nama' => 'DOSEN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0026', 'kode' => 'DOKTER', 'nama' => 'DOKTER', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0027', 'kode' => 'PERAWAT', 'nama' => 'PERAWAT', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0028', 'kode' => 'BIDAN', 'nama' => 'BIDAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0029', 'kode' => 'APOTEKER', 'nama' => 'APOTEKER', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0030', 'kode' => 'PENGACARA', 'nama' => 'PENGACARA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0031', 'kode' => 'NOTARIS', 'nama' => 'NOTARIS', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0032', 'kode' => 'AKUNTAN', 'nama' => 'AKUNTAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0033', 'kode' => 'ARSITEK', 'nama' => 'ARSITEK', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0034', 'kode' => 'INSINYUR', 'nama' => 'INSINYUR', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0035', 'kode' => 'KONSULTAN', 'nama' => 'KONSULTAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0036', 'kode' => 'SENIMAN', 'nama' => 'SENIMAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0037', 'kode' => 'WARTAWAN', 'nama' => 'WARTAWAN', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0038', 'kode' => 'PERANGKAT_DESA', 'nama' => 'PERANGKAT DESA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0039', 'kode' => 'TOKOH_AGAMA', 'nama' => 'TOKOH AGAMA', 'keterangan' => null],
        ['kd' => 'PKJ-SISTEM-0040', 'kode' => 'LAINNYA', 'nama' => 'LAINNYA', 'keterangan' => null],
    ];

    public function run(): void
    {
        $this->isiReferensi('master_pekerjaan', 'kd_pekerjaan', self::DATA);
    }
}
