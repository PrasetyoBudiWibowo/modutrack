<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LevelUserSeeder extends Seeder
{
    private const LEVEL = [
        1 => 'SUPER_ADMIN',
        2 => 'ADMIN',
        3 => 'STAFF',
        4 => 'RECEPTIONIST',
        5 => 'SECURITY',
    ];

    public function run(): void
    {
        foreach (self::LEVEL as $id => $nama) {
            DB::table('tbl_level_user')->insertOrIgnore([
                'id'         => $id,
                'level_user' => $nama,
            ]);
        }

        DB::statement(
            "SELECT setval(pg_get_serial_sequence('tbl_level_user', 'id'), (SELECT MAX(id) FROM tbl_level_user))"
        );
    }
}
