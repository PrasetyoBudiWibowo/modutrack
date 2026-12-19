<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanProfil extends Model
{
    protected $table = 'karyawan_profil';
    protected $primaryKey = 'kd_karyawan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_karyawan',
        'jenis_kelamin',
        'tempat_lahir',
        'tgl_lahir',
        'agama',
        'status_pernikahan',
        'golongan_darah',
        'kewarganegaraan',
        'email_pribadi',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}
