<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatJabatan extends Model
{
    protected $table = 'riwayat_jabatan';
    protected $primaryKey = 'kd_riwayat_jabatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_jabatan',
        'kd_jabatan',
        'kd_jenis_riwayat',
        'nama_lama',
        'nama_baru',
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
        'nama_lama' => 'array',
        'nama_baru' => 'array',
    ];

    public function jenis()
    {
        return $this->belongsTo(MasterJenisRiwayatJabatan::class, 'kd_jenis_riwayat', 'kd_jenis_riwayat');
    }

    public function jabatan()
    {
        return $this->belongsTo(MasterJabatan::class, 'kd_jabatan', 'kd_jabatan');
    }
}
