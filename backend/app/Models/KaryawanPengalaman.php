<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanPengalaman extends Model
{
    protected $table = 'karyawan_pengalaman';
    protected $primaryKey = 'kd_pengalaman';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_pengalaman',
        'kd_karyawan',
        'nama_perusahaan',
        'jabatan',
        'tgl_mulai',
        'tgl_selesai',
        'alasan_keluar',
        'keterangan',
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
