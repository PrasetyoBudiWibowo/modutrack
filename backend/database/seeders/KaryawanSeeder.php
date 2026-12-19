<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class KaryawanSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            JenisKontrakSeeder::class,
            JenisPenempatanSeeder::class,
            AlasanKeluarSeeder::class,
            KategoriBerkasSeeder::class,
            HubunganKeluargaSeeder::class,
            JenjangPendidikanSeeder::class,
            BankSeeder::class,
            JenisRiwayatKaryawanSeeder::class,
            PengaturanHrdSeeder::class,
        ]);
    }
}
