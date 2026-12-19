<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterHubunganKeluarga extends Model
{
    protected $table = 'master_hubungan_keluarga';
    protected $primaryKey = 'kd_hubungan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_hubungan',
        'kode',
        'nama',
        'keterangan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function keluarga()
    {
        return $this->hasMany(KaryawanKeluarga::class, 'kd_hubungan', 'kd_hubungan');
    }
}
