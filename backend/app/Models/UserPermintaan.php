<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPermintaan extends Model
{
    protected $table = 'tbl_user_permintaan';

    protected $primaryKey = 'kd_permintaan';
    public $incrementing = false;
    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kd_permintaan',
        'kd_user',
        'kd_perusahaan',
        'kd_karyawan_penanggung_jawab',
        'alasan',
        'masa_berlaku_hari',
        'status',
        'dibuat_oleh_kd_user',
        'diputuskan_oleh_kd_user',
        'tgl_putusan',
        'waktu_putusan',
        'catatan_putusan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];
}
