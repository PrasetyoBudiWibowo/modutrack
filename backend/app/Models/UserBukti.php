<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBukti extends Model
{
    protected $table = 'tbl_user_bukti';

    protected $primaryKey = 'kd_bukti';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kd_bukti',
        'kd_user',
        'nama_file_asli',
        'path',
        'mime',
        'ukuran_byte',
        'sha256',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];
}
