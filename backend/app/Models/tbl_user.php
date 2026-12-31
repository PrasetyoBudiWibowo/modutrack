<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class tbl_user extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'tbl_user';

    protected $primaryKey = 'kd_user';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kd_user',
        'user_name',
        'password',
        'wajib_ganti_password',
        'tgl_ganti_password',
        'tgl_kadaluarsa_password',
        'status_user',
        'blokir',
        'level_user_id',
        'asal_akun',
        'boleh_login_web',
        'boleh_login_android',
        'berlaku_sampai',
        'tgl_input',
        'waktu_input',
        'email',
        'tgl_login_terakhir',
        'waktu_login_terakhir',
    ];

    protected $hidden = [
        'password',
    ];

    public function level()
    {
        return $this->belongsTo(tbl_level_user::class, 'level_user_id', 'id');
    }
}
