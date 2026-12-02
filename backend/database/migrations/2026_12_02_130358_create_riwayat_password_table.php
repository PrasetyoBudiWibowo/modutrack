<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_password', function (Blueprint $table) {
            $table->bigIncrements('id_riwayat_password');
            $table->string('kd_user', 50);
            $table->string('password_hash', 255);
            $table->enum('alasan', ['BUAT', 'GANTI', 'RESET']);

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->foreign('kd_user')->references('kd_user')->on('tbl_user')
                ->onUpdate('cascade')->onDelete('cascade');

            $table->index(['kd_user', 'id_riwayat_password']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_password');
    }
};
