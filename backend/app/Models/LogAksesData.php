<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAksesData extends Model
{
    protected $table = 'log_akses_data';
    protected $primaryKey = 'kd_log_akses';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_log_akses',
        'kd_user',
        'kd_karyawan',
        'jenis_data',
        'aksi',
        'kd_rujukan',
        'keterangan',
        'tgl_akses',
        'waktu_akses',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function user()
    {
        return $this->belongsTo(tbl_user::class, 'kd_user', 'kd_user');
    }
    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}
