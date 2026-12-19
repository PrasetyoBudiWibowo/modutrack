<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanAtasan extends Model
{
    protected $table = 'karyawan_atasan';
    protected $primaryKey = 'kd_karyawan_atasan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_karyawan_atasan',
        'kd_karyawan',
        'kd_atasan',
        'sumber',
        'tgl_mulai',
        'tgl_selesai',
        'alasan',
        'dibatalkan',
        'alasan_batal',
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
    public function atasan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_atasan', 'kd_karyawan');
    }
}
