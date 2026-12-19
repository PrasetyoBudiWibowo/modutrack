<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanStatusKerja extends Model
{
    protected $table = 'karyawan_status_kerja';
    protected $primaryKey = 'kd_status_kerja';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_status_kerja',
        'kd_karyawan',
        'status_kerja',
        'tgl_mulai',
        'tgl_selesai',
        'kd_alasan_keluar',
        'nomor_surat',
        'catatan',
        'dibatalkan',
        'alasan_batal',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function alasanKeluar()
    {
        return $this->belongsTo(MasterAlasanKeluar::class, 'kd_alasan_keluar', 'kd_alasan_keluar');
    }
}
