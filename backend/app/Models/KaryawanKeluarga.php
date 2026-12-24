<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanKeluarga extends Model
{
    protected $table = 'karyawan_keluarga';
    protected $primaryKey = 'kd_keluarga';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_keluarga',
        'kd_karyawan',
        'kd_hubungan',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tgl_lahir',
        'kd_pekerjaan',
        'no_hp',
        'tanggungan',
        'kontak_darurat',
        'kd_karyawan_terkait',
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

    public function hubungan()
    {
        return $this->belongsTo(MasterHubunganKeluarga::class, 'kd_hubungan', 'kd_hubungan');
    }

    public function pekerjaan()
    {
        return $this->belongsTo(MasterPekerjaan::class, 'kd_pekerjaan', 'kd_pekerjaan');
    }

    public function karyawanTerkait()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan_terkait', 'kd_karyawan');
    }
}
