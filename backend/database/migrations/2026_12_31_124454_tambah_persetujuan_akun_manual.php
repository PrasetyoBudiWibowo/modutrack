<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Akun manual (tanpa karyawan) dibuat sebagai permintaan, aktif setelah disetujui orang lain,
     * dan punya masa berlaku. Akun yang sudah ada tidak berubah: berlaku_sampai kosong = tanpa batas.
     */
    public function up(): void
    {
        Schema::table('tbl_user', function (Blueprint $table) {
            $table->date('berlaku_sampai')->nullable()->after('asal_akun');
        });

        Schema::create('tbl_user_permintaan', function (Blueprint $table) {
            $table->string('kd_permintaan', 50)->primary();
            $table->string('kd_user', 50)->unique();
            $table->string('kd_perusahaan');
            $table->string('kd_karyawan_penanggung_jawab');
            $table->text('alasan');
            $table->unsignedSmallInteger('masa_berlaku_hari');
            $table->string('status', 10)->default('MENUNGGU');

            $table->string('dibuat_oleh_kd_user', 50);
            $table->string('diputuskan_oleh_kd_user', 50)->nullable();
            $table->date('tgl_putusan')->nullable();
            $table->time('waktu_putusan')->nullable();
            $table->text('catatan_putusan')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_karyawan_penanggung_jawab')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('dibuat_oleh_kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('diputuskan_oleh_kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['status', 'kd_permintaan']);
            $table->index('dibuat_oleh_kd_user');
        });

        DB::statement("ALTER TABLE tbl_user_permintaan ADD CONSTRAINT tbl_user_permintaan_status_valid
            CHECK (status IN ('MENUNGGU', 'DISETUJUI', 'DITOLAK'))");

        DB::statement('ALTER TABLE tbl_user_permintaan ADD CONSTRAINT tbl_user_permintaan_masa_berlaku_wajar
            CHECK (masa_berlaku_hari BETWEEN 1 AND 365)');

        // Pembuat dan pemutus harus orang yang berbeda (maker-checker), dijaga juga di database
        DB::statement('ALTER TABLE tbl_user_permintaan ADD CONSTRAINT tbl_user_permintaan_beda_orang
            CHECK (diputuskan_oleh_kd_user IS NULL OR diputuskan_oleh_kd_user <> dibuat_oleh_kd_user)');

        DB::statement("ALTER TABLE tbl_user_permintaan ADD CONSTRAINT tbl_user_permintaan_putusan_lengkap
            CHECK ((status = 'MENUNGGU' AND diputuskan_oleh_kd_user IS NULL)
                OR (status <> 'MENUNGGU' AND diputuskan_oleh_kd_user IS NOT NULL AND tgl_putusan IS NOT NULL))");

        DB::statement("ALTER TABLE tbl_user_permintaan ADD CONSTRAINT tbl_user_permintaan_tolak_beralasan
            CHECK (status <> 'DITOLAK' OR catatan_putusan IS NOT NULL)");

        // Fungsi tolak_hapus_data_akun() dibuat oleh migrasi asal_akun dan bukti
        DB::unprepared('CREATE TRIGGER tbl_user_permintaan_tolak_hapus BEFORE DELETE ON tbl_user_permintaan
            FOR EACH ROW EXECUTE FUNCTION tolak_hapus_data_akun()');
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_user_permintaan');

        Schema::table('tbl_user', function (Blueprint $table) {
            $table->dropColumn('berlaku_sampai');
        });
    }
};
