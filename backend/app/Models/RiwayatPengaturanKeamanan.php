<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPengaturanKeamanan extends Model
{
    protected $table = 'riwayat_pengaturan_keamanan';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai_lama',
        'nilai_baru',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];
}
