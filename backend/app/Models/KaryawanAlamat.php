<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanAlamat extends Model
{
    protected $table = 'karyawan_alamat';
    protected $primaryKey = 'kd_alamat';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_alamat',
        'kd_karyawan',
        'jenis',
        'alamat',
        'rt',
        'rw',
        'kode_pos',
        'kd_provinsi',
        'kd_kabupaten_kota',
        'kd_kecamatan',
        'mode_desa',
        'kd_village',
        'nama_desa_manual',
        'status',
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
