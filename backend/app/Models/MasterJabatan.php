<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJabatan extends Model
{
    protected $table = 'master_jabatan';
    protected $primaryKey = 'kd_jabatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_jabatan',
        'kd_perusahaan',
        'kd_level_jabatan',
        'kd_induk',
        'kd_divisi',
        'kd_departemen',
        'kode',
        'nama_jabatan',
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

    public function level()
    {
        return $this->belongsTo(MasterLevelJabatan::class, 'kd_level_jabatan', 'kd_level_jabatan');
    }

    public function divisi()
    {
        return $this->belongsTo(MasterDivisi::class, 'kd_divisi', 'kd_divisi');
    }

    public function departemen()
    {
        return $this->belongsTo(MasterDepartemen::class, 'kd_departemen', 'kd_departemen');
    }

    public function induk()
    {
        return $this->belongsTo(MasterJabatan::class, 'kd_induk', 'kd_jabatan');
    }

    public function bawahan()
    {
        return $this->hasMany(MasterJabatan::class, 'kd_induk', 'kd_jabatan');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatJabatan::class, 'kd_jabatan', 'kd_jabatan');
    }
}
