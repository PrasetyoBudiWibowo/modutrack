<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PercobaanLogin extends Model
{
    protected $table = 'tbl_percobaan_login';
    protected $primaryKey = 'id_percobaan';
    public $timestamps = false;

    protected $fillable = [
        'user_name',
        'kd_user',
        'alamat_ip',
        'hasil',
        'percobaan_at',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = [
        'percobaan_at' => 'datetime',
    ];
}
