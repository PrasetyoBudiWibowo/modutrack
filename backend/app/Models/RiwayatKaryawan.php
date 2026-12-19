<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatKaryawan extends Model
{
    protected $table = 'riwayat_karyawan';
    protected $primaryKey = 'kd_riwayat_karyawan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_karyawan',
        'kd_karyawan',
        'kd_jenis_riwayat',
        'bagian',
        'kd_rujukan',
        'nilai_lama',
        'nilai_baru',
        'tgl_berlaku',
        'alasan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = [
        'nilai_lama' => 'array',
        'nilai_baru' => 'array',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function jenis()
    {
        return $this->belongsTo(MasterJenisRiwayatKaryawan::class, 'kd_jenis_riwayat', 'kd_jenis_riwayat');
    }
}
