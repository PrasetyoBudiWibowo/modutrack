<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJenisPenempatan extends Model
{
    protected $table = 'master_jenis_penempatan';
    protected $primaryKey = 'kd_jenis_penempatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_jenis_penempatan',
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

    public function penempatan()
    {
        return $this->hasMany(KaryawanPenempatan::class, 'kd_jenis_penempatan', 'kd_jenis_penempatan');
    }
}
