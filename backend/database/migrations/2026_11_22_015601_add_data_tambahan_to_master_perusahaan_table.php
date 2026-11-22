<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_perusahaan', function (Blueprint $table) {
            $table->string('nib', 20)->nullable();
            $table->string('kbli', 10)->nullable();
            $table->string('no_sk_kemenkumham', 60)->nullable();
            $table->enum('status_pkp', ['YA', 'TIDAK'])->nullable();
            $table->string('nitku', 25)->nullable();
            $table->string('kode_bpjs_tk', 30)->nullable();
            $table->string('kode_bpjs_kesehatan', 30)->nullable();
            $table->string('zona_waktu', 4)->default('WIB');
            $table->string('website', 150)->nullable();
            $table->string('nama_penanggung_jawab', 150)->nullable();
            $table->string('jabatan_penanggung_jawab', 100)->nullable();
        });

        DB::statement('ALTER TABLE master_perusahaan DROP CONSTRAINT master_perusahaan_legal_konsisten');
        DB::statement("ALTER TABLE master_perusahaan ADD CONSTRAINT master_perusahaan_legal_konsisten
            CHECK (badan_hukum_sendiri = 'YA' OR (
                nama_badan_hukum IS NULL AND npwp IS NULL AND no_akta IS NULL
                AND nib IS NULL AND kbli IS NULL AND no_sk_kemenkumham IS NULL AND status_pkp IS NULL
            ))");

        DB::statement("ALTER TABLE master_perusahaan ADD CONSTRAINT master_perusahaan_zona_waktu
            CHECK (zona_waktu IN ('WIB', 'WITA', 'WIT'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE master_perusahaan DROP CONSTRAINT master_perusahaan_zona_waktu');
        DB::statement('ALTER TABLE master_perusahaan DROP CONSTRAINT master_perusahaan_legal_konsisten');
        DB::statement("ALTER TABLE master_perusahaan ADD CONSTRAINT master_perusahaan_legal_konsisten
            CHECK (badan_hukum_sendiri = 'YA' OR (nama_badan_hukum IS NULL AND npwp IS NULL AND no_akta IS NULL))");

        Schema::table('master_perusahaan', function (Blueprint $table) {
            $table->dropColumn([
                'nib',
                'kbli',
                'no_sk_kemenkumham',
                'status_pkp',
                'nitku',
                'kode_bpjs_tk',
                'kode_bpjs_kesehatan',
                'zona_waktu',
                'website',
                'nama_penanggung_jawab',
                'jabatan_penanggung_jawab',
            ]);
        });
    }
};
