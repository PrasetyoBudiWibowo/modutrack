<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJenjangPendidikan extends Model
{
    protected $table = 'master_jenjang_pendidikan';
    protected $primaryKey = 'kd_jenjang';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_jenjang',
        'kode',
        'nama',
        'keterangan',
        'urutan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function pendidikan()
    {
        return $this->hasMany(KaryawanPendidikan::class, 'kd_jenjang', 'kd_jenjang');
    }
}
