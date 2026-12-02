<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_percobaan_login', function (Blueprint $table) {
            $table->bigIncrements('id_percobaan');
            $table->string('user_name', 100);
            $table->string('kd_user')->nullable();
            $table->string('alamat_ip', 64);
            $table->enum('hasil', ['GAGAL', 'BERHASIL', 'DIKUNCI']);
            $table->timestamp('percobaan_at');

            $table->date('tgl_input');
            $table->time('waktu_input');
            $table->string('user_input');
            $table->text('alamat_device')->nullable();
            $table->string('type_device')->nullable();
            $table->string('device')->nullable();

            $table->index(['user_name', 'percobaan_at']);
            $table->index(['alamat_ip', 'percobaan_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_percobaan_login');
    }
};
