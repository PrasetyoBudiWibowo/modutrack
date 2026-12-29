<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->string('asal_akun', 10)->default('MANUAL')->after('level_user_id');
        });

        DB::statement("ALTER TABLE tbl_user ADD CONSTRAINT tbl_user_asal_akun_valid
            CHECK (asal_akun IN ('KARYAWAN', 'MANUAL'))");

        DB::statement("UPDATE tbl_user SET asal_akun = 'KARYAWAN'
            WHERE kd_user IN (SELECT kd_user FROM master_karyawan WHERE kd_user IS NOT NULL)");

        Schema::create('tbl_user_bukti', function (Blueprint $table) {
            $table->string('kd_bukti', 50)->primary();
            $table->string('kd_user', 50);
            $table->string('nama_file_asli', 255);
            $table->string('path', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran_byte');
            $table->string('sha256', 64);

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->index('kd_user');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION tolak_hapus_data_akun() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Data % tidak boleh dihapus. Nonaktifkan atau blokir akun.', TG_TABLE_NAME;
            END;
            $$ LANGUAGE plpgsql;
            SQL);

        DB::unprepared('CREATE TRIGGER tbl_user_tolak_hapus BEFORE DELETE ON tbl_user
            FOR EACH ROW EXECUTE FUNCTION tolak_hapus_data_akun()');

        DB::unprepared('CREATE TRIGGER tbl_user_bukti_tolak_hapus BEFORE DELETE ON tbl_user_bukti
            FOR EACH ROW EXECUTE FUNCTION tolak_hapus_data_akun()');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS tbl_user_bukti_tolak_hapus ON tbl_user_bukti');
        DB::unprepared('DROP TRIGGER IF EXISTS tbl_user_tolak_hapus ON tbl_user');
        DB::unprepared('DROP FUNCTION IF EXISTS tolak_hapus_data_akun()');

        Schema::dropIfExists('tbl_user_bukti');

        DB::statement('ALTER TABLE tbl_user DROP CONSTRAINT IF EXISTS tbl_user_asal_akun_valid');

        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn('asal_akun');
        });
    }
};
