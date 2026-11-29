<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterDepartemen extends Model
{
    protected $table = 'master_departemen';
    protected $primaryKey = 'kd_departemen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_departemen',
        'kd_perusahaan',
        'kd_divisi',
        'kd_induk',
        'kode',
        'nama_departemen',
        'keterangan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function perusahaan()
    {
        return $this->belongsTo(MasterPerusahaan::class, 'kd_perusahaan', 'kd_perusahaan');
    }

    public function divisi()
    {
        return $this->belongsTo(MasterDivisi::class, 'kd_divisi', 'kd_divisi');
    }

    public function induk()
    {
        return $this->belongsTo(MasterDepartemen::class, 'kd_induk', 'kd_departemen');
    }

    public function anak()
    {
        return $this->hasMany(MasterDepartemen::class, 'kd_induk', 'kd_departemen');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatDepartemen::class, 'kd_departemen', 'kd_departemen');
    }
}
