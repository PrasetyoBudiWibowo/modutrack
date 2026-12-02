<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPassword extends Model
{
    protected $table = 'riwayat_password';
    protected $primaryKey = 'id_riwayat_password';
    public $timestamps = false;

    protected $fillable = [
        'kd_user',
        'password_hash',
        'alasan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $hidden = [
        'password_hash',
    ];
}
