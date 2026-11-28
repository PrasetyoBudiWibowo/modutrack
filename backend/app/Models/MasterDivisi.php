<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterDivisi extends Model
{
    protected $table = 'master_divisi';
    protected $primaryKey = 'kd_divisi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_divisi',
        'kd_perusahaan',
        'kd_induk',
        'kode',
        'nama_divisi',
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

    public function induk()
    {
        return $this->belongsTo(MasterDivisi::class, 'kd_induk', 'kd_divisi');
    }

    public function anak()
    {
        return $this->hasMany(MasterDivisi::class, 'kd_induk', 'kd_divisi');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatDivisi::class, 'kd_divisi', 'kd_divisi');
    }
}
