<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterLevelJabatan extends Model
{
    protected $table = 'master_level_jabatan';
    protected $primaryKey = 'kd_level_jabatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_level_jabatan',
        'kode',
        'nama',
        'urutan',
        'keterangan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];
}
