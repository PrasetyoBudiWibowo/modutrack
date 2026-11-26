<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS master_perusahaan_satu_akar');
    }

    public function down(): void
    {
        DB::statement('CREATE UNIQUE INDEX master_perusahaan_satu_akar ON master_perusahaan ((true)) WHERE kd_induk IS NULL');
    }
};
