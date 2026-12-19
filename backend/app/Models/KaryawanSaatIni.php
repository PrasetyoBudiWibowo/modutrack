<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanSaatIni extends Model
{
    protected $table = 'v_karyawan_saat_ini';
    protected $primaryKey = 'kd_karyawan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}
