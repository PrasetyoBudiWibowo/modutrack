<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPekerjaan extends Model
{
    protected $table = 'master_pekerjaan';
    protected $primaryKey = 'kd_pekerjaan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_pekerjaan',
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
        return $this->hasMany(KaryawanKeluarga::class, 'kd_pekerjaan', 'kd_pekerjaan');
    }
}
