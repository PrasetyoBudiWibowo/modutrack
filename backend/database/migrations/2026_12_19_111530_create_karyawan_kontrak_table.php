<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karyawan_kontrak', function (Blueprint $table) {
            $table->string('kd_kontrak')->primary();
            $table->string('kd_karyawan');
            $table->string('kd_perusahaan');
            $table->string('kd_jenis_kontrak');
            $table->string('nomor_kontrak', 100)->nullable();
            $table->unsignedSmallInteger('perpanjangan_ke')->default(0);
            $table->string('kd_kontrak_sebelumnya')->nullable();
            $table->string('kd_kontrak_awal')->nullable();

            // Wajib terisi untuk jenis yang wajib_tanggal = YA (dijaga service); kosong hanya untuk PKWTT
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            // Tanggal berlaku untuk urutan dan pembatas tumpang tindih.
            // Kontrak berwaktu: sama dengan tgl_mulai. Tanpa tanggal: tanggal pengangkatan.
            $table->date('tgl_efektif');
            $table->date('tgl_selesai_rencana')->nullable();

            $table->string('sebab_berakhir', 30)->nullable();
            $table->text('alasan_berakhir')->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('dibatalkan', ['YA', 'TIDAK'])->default('TIDAK');
            $table->text('alasan_batal')->nullable();

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_karyawan')->references('kd_karyawan')->on('master_karyawan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_perusahaan')->references('kd_perusahaan')->on('master_perusahaan')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_jenis_kontrak')->references('kd_jenis_kontrak')->on('master_jenis_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');

            $table->index(['kd_karyawan', 'tgl_efektif']);
            $table->index('kd_perusahaan');
            $table->index('kd_jenis_kontrak');
        });

        Schema::table('karyawan_kontrak', function (Blueprint $table) {
            $table->foreign('kd_kontrak_sebelumnya')->references('kd_kontrak')->on('karyawan_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('kd_kontrak_awal')->references('kd_kontrak')->on('karyawan_kontrak')
                ->onUpdate('cascade')->onDelete('restrict');
        });

        DB::statement('ALTER TABLE karyawan_kontrak ADD CONSTRAINT karyawan_kontrak_rantai_bukan_diri_sendiri
            CHECK ((kd_kontrak_sebelumnya IS NULL OR kd_kontrak_sebelumnya <> kd_kontrak)
                AND (kd_kontrak_awal IS NULL OR kd_kontrak_awal <> kd_kontrak))');

        // Tanggal selesai hanya boleh ada jika tanggal mulai ada
        DB::statement('ALTER TABLE karyawan_kontrak ADD CONSTRAINT karyawan_kontrak_tanggal_wajar
            CHECK ((tgl_selesai IS NULL OR tgl_mulai IS NOT NULL)
                AND (tgl_mulai IS NULL OR tgl_selesai IS NULL OR tgl_selesai >= tgl_mulai)
                AND (tgl_selesai IS NULL OR tgl_selesai >= tgl_efektif))');

        DB::statement("ALTER TABLE karyawan_kontrak ADD CONSTRAINT karyawan_kontrak_sebab_berakhir_valid
            CHECK (sebab_berakhir IS NULL
                OR (tgl_selesai IS NOT NULL
                    AND sebab_berakhir IN ('HABIS_MASA', 'DIPERPANJANG', 'DIPUTUS', 'MUTASI', 'DIANGKAT_TETAP')))");

        DB::statement("ALTER TABLE karyawan_kontrak ADD CONSTRAINT karyawan_kontrak_alasan_batal_wajib
            CHECK (dibatalkan = 'TIDAK' OR alasan_batal IS NOT NULL)");

        DB::statement("CREATE UNIQUE INDEX karyawan_kontrak_nomor_unique
            ON karyawan_kontrak (kd_perusahaan, LOWER(nomor_kontrak))
            WHERE nomor_kontrak IS NOT NULL AND dibatalkan = 'TIDAK'");

        DB::statement("ALTER TABLE karyawan_kontrak ADD CONSTRAINT karyawan_kontrak_tidak_tumpang_tindih
            EXCLUDE USING gist (
                kd_karyawan WITH =,
                daterange(tgl_efektif, tgl_selesai, '[]') WITH &&
            ) WHERE (dibatalkan = 'TIDAK')");
    }

    public function down(): void
    {
        Schema::dropIfExists('karyawan_kontrak');
    }
};
