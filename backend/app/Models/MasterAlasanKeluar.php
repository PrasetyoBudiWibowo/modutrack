<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterAlasanKeluar extends Model
{
    protected $table = 'master_alasan_keluar';
    protected $primaryKey = 'kd_alasan_keluar';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_alasan_keluar',
        'kode',
        'nama',
        'keterangan',
        'bisa_dipekerjakan_lagi',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function statusKerja()
    {
        return $this->hasMany(KaryawanStatusKerja::class, 'kd_alasan_keluar', 'kd_alasan_keluar');
    }
}
