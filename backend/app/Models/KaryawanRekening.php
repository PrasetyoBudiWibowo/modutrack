<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanRekening extends Model
{
    protected $table = 'karyawan_rekening';
    protected $primaryKey = 'kd_rekening';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_rekening',
        'kd_karyawan',
        'kd_bank',
        'no_rekening',
        'atas_nama',
        'cabang_bank',
        'utama',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = ['no_rekening' => 'encrypted'];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }

    public function bank()
    {
        return $this->belongsTo(MasterBank::class, 'kd_bank', 'kd_bank');
    }
}
